<?php

namespace App\Services;


class SocialPreviewImageService
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    /**
     * Genera la imagen de vista previa (Open Graph) para enlaces compartidos.
     */
    public function render(string $type = 'home'): string
    {
        $context = app(SocialPreviewContextService::class)->resolve();
        $background = app(SocialPreviewBackgroundService::class);

        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagealphablending($image, true);
        $background->paint($image, $context['primary'], $context['secondary']);
        $fonts = $this->fonts();
        $logo = $background->logo($context['company'], $context['web']);
        $copy = app(SocialPreviewContextService::class)->copyFor($type);

        $this->drawContent($image, $fonts, $copy, $logo, $context['company_name'], $context['primary']);

        ob_start();
        imagejpeg($image, null, 88);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return $binary;
    }

    private function drawContent(\GdImage $image, array $fonts, array $copy, ?array $logo, string $companyName, array $primary): void
    {
        $background = app(SocialPreviewBackgroundService::class);
        $title = $this->fitTitle($companyName, $fonts['title'], self::WIDTH - 160);
        $subtitleLines = array_slice($this->wrapLines($copy['subtitle'], $fonts['regular'], 27, self::WIDTH - 220), 0, 2);
        $titleLineHeight = (int) round($title['size'] * 1.22);
        $logoCardHeight = $logo ? $logo['h'] + 28 : 0;
        $totalHeight = ($logo ? $logoCardHeight + 26 : 0)
            + 62
            + (count($title['lines']) * $titleLineHeight)
            + 14
            + (count($subtitleLines) * 38);
        $y = max(34, (int) round((self::HEIGHT - $totalHeight) / 2));

        if ($logo) {
            $this->drawLogo($image, $logo, $y, $primary);
            $y += $logoCardHeight + 26;
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $soft = imagecolorallocate($image, 232, 228, 240);
        $accent = $background->mixColor($primary, [255, 255, 255], 0.62);
        $accentColor = imagecolorallocate($image, $accent[0], $accent[1], $accent[2]);

        $this->drawCentered($image, $this->upper($copy['eyebrow']), $fonts['bold'], 23, $y + 23, $accentColor);
        $y += 62;

        foreach ($title['lines'] as $line) {
            $this->drawCentered($image, $line, $fonts['title'], $title['size'], $y + $title['size'], $white);
            $y += $titleLineHeight;
        }

        $y += 14;
        foreach ($subtitleLines as $line) {
            $this->drawCentered($image, $line, $fonts['regular'], 27, $y + 27, $soft);
            $y += 38;
        }

        $footer = $this->upper((string) config('app.name', 'Realcomputer POS'));
        $this->drawCentered($image, $footer, $fonts['bold'], 18, self::HEIGHT - 30, $soft);

        if ($logo && isset($logo['resource']) && $logo['resource'] instanceof \GdImage) {
            imagedestroy($logo['resource']);
        }
    }

    private function drawLogo(\GdImage $image, array $logo, int $y, array $primary): void
    {
        $cardW = $logo['w'] + 56;
        $cardH = $logo['h'] + 28;
        $left = (int) round((self::WIDTH - $cardW) / 2);
        $borderColor = imagecolorallocate($image, $primary[0], $primary[1], $primary[2]);
        $white = imagecolorallocate($image, 255, 255, 255);

        $this->roundedRect($image, $left - 3, $y - 3, $left + $cardW + 3, $y + $cardH + 3, 22, $borderColor);
        $this->roundedRect($image, $left, $y, $left + $cardW, $y + $cardH, 20, $white);

        $logoX = (int) round((self::WIDTH - $logo['w']) / 2);
        imagecopyresampled(
            $image,
            $logo['resource'],
            $logoX,
            $y + 14,
            0,
            0,
            $logo['w'],
            $logo['h'],
            $logo['srcW'],
            $logo['srcH']
        );
    }

    private function roundedRect(\GdImage $image, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        $r = min($radius, (int) floor(($x2 - $x1) / 2), (int) floor(($y2 - $y1) / 2));
        imagefilledrectangle($image, $x1 + $r, $y1, $x2 - $r, $y2, $color);
        imagefilledrectangle($image, $x1, $y1 + $r, $x2, $y2 - $r, $color);
        imagefilledellipse($image, $x1 + $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($image, $x2 - $r, $y1 + $r, $r * 2, $r * 2, $color);
        imagefilledellipse($image, $x1 + $r, $y2 - $r, $r * 2, $r * 2, $color);
        imagefilledellipse($image, $x2 - $r, $y2 - $r, $r * 2, $r * 2, $color);
    }

    private function fonts(): array
    {
        $title = $this->findFont([
            'georgiab.ttf', 'GEORGIA_B.TTF', 'DejaVuSerif-Bold.ttf',
            'LiberationSerif-Bold.ttf', 'timesbd.ttf',
        ]);
        $bold = $this->findFont([
            'arialbd.ttf', 'ARIALBD.TTF', 'segoeuib.ttf',
            'DejaVuSans-Bold.ttf', 'LiberationSans-Bold.ttf',
        ]);
        $regular = $this->findFont([
            'arial.ttf', 'ARIAL.TTF', 'segoeui.ttf',
            'DejaVuSans.ttf', 'LiberationSans-Regular.ttf',
        ]);

        if (! $regular) {
            throw new \RuntimeException('No se encontró una fuente TTF para la vista previa.');
        }

        return [
            'title' => $title ?? $bold ?? $regular,
            'bold' => $bold ?? $regular,
            'regular' => $regular,
        ];
    }

    private function findFont(array $names): ?string
    {
        $directories = [
            rtrim((string) (getenv('WINDIR') ?: 'C:\\Windows'), '\\').'\\Fonts',
            '/usr/share/fonts/truetype/dejavu',
            '/usr/share/fonts/truetype/liberation',
            '/usr/share/fonts/truetype/msttcorefonts',
            '/Library/Fonts',
            '/System/Library/Fonts',
        ];

        foreach ($directories as $directory) {
            foreach ($names as $name) {
                $file = rtrim($directory, '/\\').DIRECTORY_SEPARATOR.$name;
                if (is_file($file)) {
                    return $file;
                }
            }
        }

        return null;
    }

    private function fitTitle(string $text, string $font, int $maxWidth): array
    {
        $size = 64;
        while ($size > 36 && $this->measure($text, $font, $size) > $maxWidth) {
            $size -= 2;
        }
        if ($this->measure($text, $font, $size) <= $maxWidth) {
            return ['size' => $size, 'lines' => [$text]];
        }

        return ['size' => 40, 'lines' => array_slice($this->wrapLines($text, $font, 40, $maxWidth), 0, 2)];
    }

    private function wrapLines(string $text, string $font, int $size, int $maxWidth): array
    {
        $words = preg_split('/\s+/u', trim($text)) ?: [];
        $lines = [];
        $buffer = [];
        foreach ($words as $word) {
            $trial = implode(' ', array_merge($buffer, [$word]));
            if ($buffer && $this->measure($trial, $font, $size) > $maxWidth) {
                $lines[] = implode(' ', $buffer);
                $buffer = [$word];
            } else {
                $buffer[] = $word;
            }
        }
        if ($buffer) {
            $lines[] = implode(' ', $buffer);
        }

        return $lines;
    }

    private function drawCentered(\GdImage $image, string $text, string $font, int $size, int $baseline, int $color): void
    {
        $width = $this->measure($text, $font, $size);
        $x = (int) round((self::WIDTH - $width) / 2);
        imagettftext($image, $size, 0, $x, $baseline, $color, $font, $text);
    }

    private function measure(string $text, string $font, int $size): int
    {
        $box = imagettfbbox($size, 0, $font, $text);

        return (int) ($box[2] - $box[0]);
    }

    private function upper(string $text): string
    {
        return function_exists('mb_strtoupper') ? mb_strtoupper($text, 'UTF-8') : strtoupper($text);
    }
}
