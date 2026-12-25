<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;

class SocialPreviewBackgroundService
{
    /**
     * Pinta el fondo de la tarjeta (portada, degradado y formas decorativas).
     */
    public function paint(\GdImage $image, array $primary, array $secondary): void
    {
        $hero = trim((string) Setting::web('hero_image', ''));
        $heroFile = $hero !== '' ? storage_path('app/public/'.$hero) : null;
        if ($heroFile && is_file($heroFile) && $this->drawCover($image, $heroFile)) {
            $shade = imagecolorallocatealpha($image, 10, 8, 20, 56);
            imagefilledrectangle($image, 0, 0, SocialPreviewImageService::WIDTH, SocialPreviewImageService::HEIGHT, $shade);
            $tint = imagecolorallocatealpha($image, $primary[0], $primary[1], $primary[2], 104);
            imagefilledrectangle($image, 0, 0, SocialPreviewImageService::WIDTH, SocialPreviewImageService::HEIGHT, $tint);
        } else {
            $top = $this->mixColor($primary, [18, 12, 30], 0.22);
            $bottom = $this->mixColor($secondary, [10, 8, 18], 0.32);
            for ($line = 0; $line < SocialPreviewImageService::HEIGHT; $line += 2) {
                $ratio = $line / (SocialPreviewImageService::HEIGHT - 1);
                $color = imagecolorallocate(
                    $image,
                    (int) round($top[0] + (($bottom[0] - $top[0]) * $ratio)),
                    (int) round($top[1] + (($bottom[1] - $top[1]) * $ratio)),
                    (int) round($top[2] + (($bottom[2] - $top[2]) * $ratio))
                );
                imagefilledrectangle($image, 0, $line, SocialPreviewImageService::WIDTH, $line + 2, $color);
            }
        }

        // Formas decorativas suaves.
        $shape = imagecolorallocatealpha($image, 255, 255, 255, 116);
        imagefilledellipse($image, 1080, 80, 290, 290, $shape);
        imagefilledellipse($image, 80, 570, 230, 230, $shape);
        $accent = $this->mixColor($primary, [255, 255, 255], 0.45);
        $accentShape = imagecolorallocatealpha($image, $accent[0], $accent[1], $accent[2], 114);
        imagefilledellipse($image, 1130, 520, 150, 150, $accentShape);
        imagesetthickness($image, 4);
        imageellipse($image, 140, 120, 130, 130, $shape);
        imagesetthickness($image, 1);
    }

    /**
     * Carga el logo local de la web o de la empresa para la tarjeta.
     */
    public function logo(Company $company, array $web): ?array
    {
        $candidates = array_filter([
            trim((string) ($web['logo'] ?? '')),
            trim((string) ($company->logo ?? '')),
        ]);

        foreach ($candidates as $path) {
            $locations = [
                storage_path('app/public/'.$path),
                public_path('storage/'.$path),
                public_path($path),
            ];
            foreach ($locations as $file) {
                if (! is_file($file)) {
                    continue;
                }
                $contents = @file_get_contents($file);
                $source = $contents !== false ? @imagecreatefromstring($contents) : false;
                if (! $source) {
                    continue;
                }
                $sourceW = imagesx($source);
                $sourceH = imagesy($source);
                $ratio = min(280 / $sourceW, 110 / $sourceH, 1);

                return [
                    'resource' => $source,
                    'srcW' => $sourceW,
                    'srcH' => $sourceH,
                    'w' => max(1, (int) round($sourceW * $ratio)),
                    'h' => max(1, (int) round($sourceH * $ratio)),
                ];
            }
        }

        return null;
    }

    public function hexColor(string $hex, array $fallback): array
    {
        $hex = ltrim(trim($hex), '#');
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return $fallback;
        }

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    public function mixColor(array $base, array $other, float $weight): array
    {
        return [
            (int) round($base[0] + (($other[0] - $base[0]) * $weight)),
            (int) round($base[1] + (($other[1] - $base[1]) * $weight)),
            (int) round($base[2] + (($other[2] - $base[2]) * $weight)),
        ];
    }

    private function drawCover(\GdImage $image, string $file): bool
    {
        $contents = @file_get_contents($file);
        if ($contents === false) {
            return false;
        }
        $source = @imagecreatefromstring($contents);
        if (! $source) {
            return false;
        }

        $sourceW = imagesx($source);
        $sourceH = imagesy($source);
        $scale = max(SocialPreviewImageService::WIDTH / $sourceW, SocialPreviewImageService::HEIGHT / $sourceH);
        $scaledW = (int) ceil($sourceW * $scale);
        $scaledH = (int) ceil($sourceH * $scale);

        $scaled = imagecreatetruecolor($scaledW, $scaledH);
        imagecopyresampled($scaled, $source, 0, 0, 0, 0, $scaledW, $scaledH, $sourceW, $sourceH);
        imagecopy(
            $image,
            $scaled,
            (int) floor((SocialPreviewImageService::WIDTH - $scaledW) / 2),
            (int) floor((SocialPreviewImageService::HEIGHT - $scaledH) / 2),
            0,
            0,
            $scaledW,
            $scaledH
        );
        imagedestroy($scaled);
        imagedestroy($source);

        return true;
    }
}
