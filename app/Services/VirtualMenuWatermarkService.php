<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class VirtualMenuWatermarkService
{
    /**
     * Lee la configuración actual de la marca de agua del afiche.
     */
    public function settings(): array
    {
        $position = (string) Setting::get('menu_virtual_watermark_position', 'center');
        if (! in_array($position, ['center', 'tile', 'top-left', 'top-right', 'bottom-left', 'bottom-right'], true)) {
            $position = 'center';
        }

        return [
            'image' => (string) Setting::get('menu_virtual_watermark_image', ''),
            'position' => $position,
            'opacity' => max(5, min(90, (int) Setting::get('menu_virtual_watermark_opacity', '15'))),
            'size' => max(10, min(100, (int) Setting::get('menu_virtual_watermark_size', '45'))),
        ];
    }

    /**
     * Guarda la configuración de la marca de agua del afiche.
     */
    public function saveSettings(array $options): void
    {
        $position = (string) ($options['position'] ?? 'center');
        if (! in_array($position, ['center', 'tile', 'top-left', 'top-right', 'bottom-left', 'bottom-right'], true)) {
            $position = 'center';
        }

        Setting::set('menu_virtual_watermark_image', trim((string) ($options['image'] ?? '')));
        Setting::set('menu_virtual_watermark_position', $position);
        Setting::set('menu_virtual_watermark_opacity', (string) max(5, min(90, (int) ($options['opacity'] ?? 15))));
        Setting::set('menu_virtual_watermark_size', (string) max(10, min(100, (int) ($options['size'] ?? 45))));
    }

    /**
     * Dibuja la marca de agua configurada sobre el fondo del afiche.
     */
    public function apply(\GdImage $im): void
    {
        $settings = $this->settings();
        $path = $settings['image'];
        if ($path === '' || ! Storage::disk('public')->exists($path)) {
            return;
        }

        $source = $this->loadSource(storage_path('app/public/'.$path));
        if (! $source) {
            return;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $target = $this->targetDimensions($width, $height, $settings['size']);
        $opacity = $settings['opacity'] / 100;
        $position = $settings['position'];
        $sourceW = $width;
        $sourceH = $height;

        if ($position === 'tile') {
            $this->drawTiled($im, $source, $target[0], $target[1], $opacity);
        } else {
            $layer = $this->scaledLayer($source, $sourceW, $sourceH, $target[0], $target[1], $opacity);
            $this->drawAt($im, $layer, $position);
            imagedestroy($layer);
        }

        imagedestroy($source);
    }

    private function loadSource(string $file): ?\GdImage
    {
        if (! is_file($file)) {
            return null;
        }
        $contents = @file_get_contents($file);
        if ($contents === false) {
            return null;
        }
        $image = @imagecreatefromstring($contents);

        return $image ?: null;
    }

    private function targetDimensions(int $sourceW, int $sourceH, int $sizePercent): array
    {
        $targetW = max(40, (int) round(VirtualMenuImageService::WIDTH * $sizePercent / 100));
        $targetW = min(VirtualMenuImageService::WIDTH, $targetW);
        $targetH = max(20, (int) round($targetW * ($sourceH / $sourceW)));
        $targetH = min(VirtualMenuImageService::HEIGHT, $targetH);

        return [$targetW, $targetH];
    }

    private function scaledLayer(\GdImage $source, int $sourceW, int $sourceH, int $targetW, int $targetH, float $opacity): \GdImage
    {
        $layer = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($layer, false);
        imagesavealpha($layer, true);
        $transparent = imagecolorallocatealpha($layer, 0, 0, 0, 127);
        imagefilledrectangle($layer, 0, 0, $targetW, $targetH, $transparent);
        imagecopyresampled($layer, $source, 0, 0, 0, 0, $targetW, $targetH, $sourceW, $sourceH);
        $this->applyOpacity($layer, $opacity);

        return $layer;
    }

    private function applyOpacity(\GdImage $layer, float $opacity): void
    {
        $width = imagesx($layer);
        $height = imagesy($layer);
        $opacity = max(0.0, min(1.0, $opacity));

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $rgba = imagecolorat($layer, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha >= 127) {
                    continue;
                }
                $newAlpha = 127 - (int) round((127 - $alpha) * $opacity);
                $newColor = ($newAlpha << 24) | ($rgba & 0xFFFFFF);
                imagesetpixel($layer, $x, $y, $newColor);
            }
        }
    }

    private function drawAt(\GdImage $im, \GdImage $layer, string $position): void
    {
        $w = imagesx($layer);
        $h = imagesy($layer);
        $margin = 70;

        if ($position === 'top-left') {
            $x = $margin;
            $y = $margin;
        } elseif ($position === 'top-right') {
            $x = VirtualMenuImageService::WIDTH - $w - $margin;
            $y = $margin;
        } elseif ($position === 'bottom-left') {
            $x = $margin;
            $y = VirtualMenuImageService::HEIGHT - $h - $margin;
        } elseif ($position === 'bottom-right') {
            $x = VirtualMenuImageService::WIDTH - $w - $margin;
            $y = VirtualMenuImageService::HEIGHT - $h - $margin;
        } else {
            $x = (int) round((VirtualMenuImageService::WIDTH - $w) / 2);
            $y = (int) round((VirtualMenuImageService::HEIGHT - $h) / 2);
        }

        imagealphablending($im, true);
        imagecopy($im, $layer, max(0, $x), max(0, $y), 0, 0, $w, $h);
    }

    private function drawTiled(\GdImage $im, \GdImage $source, int $targetW, int $targetH, float $opacity): void
    {
        $layer = $this->scaledLayer($source, imagesx($source), imagesy($source), $targetW, $targetH, $opacity);
        $gapX = 70;
        $gapY = 60;
        $stepX = $targetW + $gapX;
        $stepY = $targetH + $gapY;
        $row = 0;

        for ($y = -$targetH + 30; $y < VirtualMenuImageService::HEIGHT; $y += $stepY) {
            $offset = ($row % 2 === 0) ? 0 : (int) round($stepX / 2);
            for ($x = -$targetW + $offset + 20; $x < VirtualMenuImageService::WIDTH; $x += $stepX) {
                imagecopy($im, $layer, $x, $y, 0, 0, $targetW, $targetH);
            }
            $row++;
        }

        imagedestroy($layer);
    }
}
