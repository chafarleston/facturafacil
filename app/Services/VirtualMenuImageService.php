<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;

class VirtualMenuImageService
{
    private const WIDTH = 1200;
    private const HEIGHT = 1700;

    private string $serifBold;
    private string $serif;
    private string $sansBold;
    private string $sans;

    public function __construct()
    {
        $bold = $this->findFont([
            'georgiab.ttf', 'GEORGIA_B.TTF', 'DejaVuSerif-Bold.ttf',
            'LiberationSerif-Bold.ttf', 'timesbd.ttf', 'arialbd.ttf', 'ARIALBD.TTF',
        ]);
        $regular = $this->findFont([
            'georgia.ttf', 'GEORGIA.TTF', 'DejaVuSerif.ttf',
            'LiberationSerif-Regular.ttf', 'times.ttf', 'arial.ttf', 'ARIAL.TTF',
        ]);
        $sansBold = $this->findFont([
            'arialbd.ttf', 'ARIALBD.TTF', 'segoeuib.ttf',
            'DejaVuSans-Bold.ttf', 'LiberationSans-Bold.ttf',
        ]);
        $sans = $this->findFont([
            'arial.ttf', 'ARIAL.TTF', 'segoeui.ttf',
            'DejaVuSans.ttf', 'LiberationSans-Regular.ttf',
        ]);

        if (! $regular || ! $sans) {
            throw new \RuntimeException('No se encontró una fuente TTF para generar la imagen del menú.');
        }

        $this->serifBold = $bold ?? $regular;
        $this->serif = $regular;
        $this->sansBold = $sansBold ?? $sans;
        $this->sans = $sans;
    }

    /**
     * Genera el afiche del menú virtual (JPEG) con los datos configurados.
     */
    public function render(?Company $company = null): string
    {
        $company = $company ?: Company::getMainCompany();
        $data = app(VirtualMenuDataService::class)->data();
        $branding = $company ? app(WebBrandingService::class)->for($company) : [];

        $companyName = trim((string) ($branding['company_name'] ?? ($company->nombre_comercial ?: $company->razon_social ?? '')));
        if ($companyName === '') {
            $companyName = 'Menú del Día';
        }

        $primaryHex = $branding['primary_color'] ?? '#8b1e3f';
        $primary = $this->parseHex($primaryHex, [139, 30, 63]);

        $im = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagealphablending($im, true);

        $bgColor = imagecolorallocate($im, 248, 245, 239);
        imagefilledrectangle($im, 0, 0, self::WIDTH, self::HEIGHT, $bgColor);

        $colors = [
            'primary' => imagecolorallocate($im, $primary[0], $primary[1], $primary[2]),
            'dark' => imagecolorallocate($im, 43, 37, 35),
            'muted' => imagecolorallocate($im, 110, 98, 92),
            'line' => imagecolorallocate($im, ...$this->blend($primary, [248, 245, 239], 0.35)),
            'frame' => imagecolorallocate($im, ...$this->blend($primary, [248, 245, 239], 0.55)),
        ];

        // Marco decorativo doble.
        imagerectangle($im, 28, 28, self::WIDTH - 28, self::HEIGHT - 28, $colors['frame']);
        imagerectangle($im, 40, 40, self::WIDTH - 40, self::HEIGHT - 40, $colors['line']);

        $logo = $this->loadLogo($company);
        $sections = $this->buildSections($data);

        // Busca la escala más grande que quepa para aprovechar el afiche.
        $scale = 1.4;
        do {
            $layout = $this->layout($companyName, $logo, $sections, $company, $colors, $scale);
            if ($layout['height'] <= self::HEIGHT - 54) {
                break;
            }
            $scale -= 0.05;
        } while ($scale > 0.5);

        foreach ($layout['ops'] as $op) {
            if ($op['type'] === 'image') {
                imagecopyresampled(
                    $im,
                    $op['resource'],
                    $op['x'], $op['y'], 0, 0,
                    $op['w'], $op['h'],
                    $op['srcW'], $op['srcH']
                );
            } elseif ($op['type'] === 'line') {
                imagesetthickness($im, $op['thickness'] ?? 1);
                imageline($im, $op['x1'], $op['y'], $op['x2'], $op['y'], $op['color']);
                imagesetthickness($im, 1);
            } elseif ($op['type'] === 'text') {
                if (! empty($op['spacing'])) {
                    $this->drawSpacedText($im, $op['text'], $op['size'], $op['y'], $op['color'], $op['font'], $op['spacing']);
                } else {
                    $w = $this->textWidth($op['size'], $op['font'], $op['text']);
                    $x = (int) round((self::WIDTH - $w) / 2);
                    imagettftext($im, $op['size'], 0, $x, $op['y'], $op['color'], $op['font'], $op['text']);
                }
            } elseif ($op['type'] === 'item') {
                $this->drawItem($im, $op, $colors['dark'], $colors['primary']);
            }
        }

        ob_start();
        imagejpeg($im, null, 90);
        $binary = (string) ob_get_clean();
        imagedestroy($im);

        return $binary;
    }

    /**
     * Arma las secciones visibles del afiche a partir de la configuración.
     */
    private function buildSections(array $data): array
    {
        $sections = [];

        $seconds = array_map(fn ($s) => trim((string) ($s['name'] ?? '')), $data['seconds'] ?? []);
        $seconds = array_values(array_filter($seconds, fn ($name) => $name !== ''));
        if ($seconds) {
            $sections[] = [
                'title' => 'ENTRADAS',
                'items' => array_map(fn ($name) => ['name' => $name, 'price' => null], $seconds),
            ];
        }

        $menus = [];
        foreach ($data['menus'] ?? [] as $menu) {
            $name = trim((string) ($menu['main_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $price = (float) ($menu['price'] ?? 0);
            $menus[] = ['name' => $name, 'price' => $price > 0 ? $price : null];
        }
        if ($menus) {
            $sections[] = [
                'title' => 'MENÚS',
                'items' => $menus,
            ];
        }

        $recommended = [];
        foreach ($data['recommended'] ?? [] as $item) {
            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $price = (float) ($item['price'] ?? 0);
            $recommended[] = ['name' => $name, 'price' => $price > 0 ? $price : null];
        }
        if ($recommended) {
            $sections[] = [
                'title' => 'RECOMENDACIÓN',
                'items' => $recommended,
            ];
        }

        return $sections;
    }

    /**
     * Calcula posiciones y tamaños; reduce la escala del contenido si no cabe.
     */
    private function layout(string $companyName, ?array $logo, array $sections, ?Company $company, array $colors, float $scale): array
    {
        $ops = [];
        $y = 62;

        if ($logo) {
            $ops[] = [
                'type' => 'image',
                'resource' => $logo['resource'],
                'x' => (int) round((self::WIDTH - $logo['w']) / 2),
                'y' => $y,
                'w' => $logo['w'],
                'h' => $logo['h'],
                'srcW' => $logo['srcW'],
                'srcH' => $logo['srcH'],
            ];
            $y += $logo['h'] + 10;
        }

        $companyText = $this->upper($companyName);
        $nameSize = $this->fitSpacedSize($companyText, $logo ? 38 : 62, $this->serifBold, 2, self::WIDTH - 180);
        $ops[] = [
            'type' => 'text',
            'text' => $companyText,
            'size' => $nameSize,
            'y' => $y + $nameSize,
            'font' => $this->serifBold,
            'color' => $colors['dark'],
            'spacing' => 2,
        ];
        $y += (int) round($nameSize * 1.35) + 8;

        $titleSize = $this->fitSpacedSize('MENÚ DEL DÍA', 78, $this->serifBold, 4, self::WIDTH - 160);
        $ops[] = [
            'type' => 'text',
            'text' => 'MENÚ DEL DÍA',
            'size' => $titleSize,
            'y' => $y + $titleSize,
            'font' => $this->serifBold,
            'color' => $colors['primary'],
            'spacing' => 4,
        ];
        $y += (int) round($titleSize * 1.3) + 4;

        $ops[] = ['type' => 'line', 'x1' => 110, 'x2' => self::WIDTH - 110, 'y' => $y + 14, 'color' => $colors['line'], 'thickness' => 2];
        $y += 42;

        $maxWidth = self::WIDTH - 220;
        $itemSize = max(17, (int) round(31 * $scale));
        $sectionSize = max(21, (int) round(39 * $scale));
        $sectionGap = max(12, (int) round(30 * $scale));
        $itemLineHeight = (int) round($itemSize * 1.36);
        $itemGap = max(4, (int) round(9 * $scale));

        if (! $sections) {
            $ops[] = [
                'type' => 'text',
                'text' => 'Pronto publicaremos nuestras combinaciones.',
                'size' => 30,
                'y' => $y + 30,
                'font' => $this->serif,
                'color' => $colors['muted'],
            ];
            $y += 70;
        }

        foreach ($sections as $sIdx => $section) {
            $y += $sIdx === 0 ? 0 : $sectionGap;

            $ops[] = [
                'type' => 'text',
                'text' => $section['title'] . ':',
                'size' => $sectionSize,
                'y' => $y + $sectionSize,
                'font' => $this->serifBold,
                'color' => $colors['primary'],
                'spacing' => 2,
            ];
            $y += (int) round($sectionSize * 1.35) + 6;

            $ops[] = ['type' => 'line', 'x1' => 260, 'x2' => self::WIDTH - 260, 'y' => $y, 'color' => $colors['line'], 'thickness' => 1];
            $y += 16;

            foreach ($section['items'] as $item) {
                $priceStr = $item['price'] !== null ? 'S/ ' . number_format((float) $item['price'], 2) : '';
                $priceWidth = $priceStr !== ''
                    ? $this->textWidth($itemSize, $this->serifBold, $priceStr) + 22
                    : 0;
                $nameMaxWidth = $maxWidth - $priceWidth;
                $lines = $this->wrapText($item['name'], $this->serif, $itemSize, $nameMaxWidth);

                if ($priceStr === '' || count($lines) > 1) {
                    foreach ($lines as $line) {
                        $ops[] = [
                            'type' => 'text',
                            'text' => $line,
                            'size' => $itemSize,
                            'y' => $y + $itemSize,
                            'font' => $this->serif,
                            'color' => $colors['dark'],
                        ];
                        $y += $itemLineHeight;
                    }
                    if ($priceStr !== '') {
                        $priceSize = max(15, $itemSize - 4);
                        $ops[] = [
                            'type' => 'text',
                            'text' => $priceStr,
                            'size' => $priceSize,
                            'y' => $y + $priceSize,
                            'font' => $this->serifBold,
                            'color' => $colors['primary'],
                        ];
                        $y += (int) round($priceSize * 1.35);
                    }
                } else {
                    $ops[] = [
                        'type' => 'item',
                        'name' => $lines[0],
                        'price' => $priceStr,
                        'size' => $itemSize,
                        'y' => $y,
                        'lineHeight' => $itemLineHeight,
                    ];
                    $y += $itemLineHeight;
                }

                $y += $itemGap;
            }

            $y -= $itemGap;
        }

        $phone = trim((string) ($company->telefono ?? ''));
        $address = trim((string) ($company->direccion ?? ''));

        if ($phone !== '' || $address !== '') {
            $y += 18;
            $ops[] = ['type' => 'line', 'x1' => 120, 'x2' => self::WIDTH - 120, 'y' => $y, 'color' => $colors['line'], 'thickness' => 2];
            $y += 30;

            if ($phone !== '') {
                $ops[] = [
                    'type' => 'text',
                    'text' => 'DELIVERY: ' . $phone,
                    'size' => 34,
                    'y' => $y + 34,
                    'font' => $this->sansBold,
                    'color' => $colors['dark'],
                ];
                $y += 52;
            }

            if ($address !== '') {
                $addrLines = $this->wrapText($address, $this->serif, 32, self::WIDTH - 220);
                foreach ($addrLines as $line) {
                    $ops[] = [
                        'type' => 'text',
                        'text' => $line,
                        'size' => 32,
                        'y' => $y + 32,
                        'font' => $this->serif,
                        'color' => $colors['dark'],
                    ];
                    $y += 42;
                }
            }
        }

        $y += 36;

        return ['ops' => $ops, 'height' => $y];
    }

    /**
     * Dibuja un ítem con nombre centrado y precio destacado a la derecha.
     */
    private function drawItem(\GdImage $im, array $op, int $darkColor, int $primaryColor): void
    {
        $size = $op['size'];
        $name = $op['name'];
        $price = $op['price'];

        $nameW = $this->textWidth($size, $this->serif, $name);
        $priceW = $this->textWidth($size, $this->serifBold, $price);
        $gap = 22;

        $totalW = $nameW + $gap + $priceW;
        $x = (int) round((self::WIDTH - $totalW) / 2);
        $baseline = $op['y'] + $size;

        imagettftext($im, $size, 0, $x, $baseline, $darkColor, $this->serif, $name);
        imagettftext($im, $size, 0, $x + $nameW + $gap, $baseline, $primaryColor, $this->serifBold, $price);
    }

    /**
     * Dibuja texto centrado con espaciado entre letras (estilo afiche).
     */
    private function drawSpacedText(\GdImage $im, string $text, int $size, int $baseline, int $color, string $font, int $spacing): void
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $widths = [];
        $total = 0;
        foreach ($chars as $char) {
            $w = $this->textWidth($size, $font, $char);
            $widths[] = $w;
            $total += $w;
        }
        $total += max(0, count($chars) - 1) * $spacing;

        $x = (int) round((self::WIDTH - $total) / 2);
        foreach ($chars as $i => $char) {
            imagettftext($im, $size, 0, $x, $baseline, $color, $font, $char);
            $x += $widths[$i] + $spacing;
        }
    }

    private function textWidth(int $size, string $font, string $text): int
    {
        $bbox = imagettfbbox($size, 0, $font, $text);

        return $bbox[2] - $bbox[0];
    }

    /**
     * Ancho total de un texto con espaciado entre letras.
     */
    private function spacedWidth(string $text, int $size, string $font, int $spacing): int
    {
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $total = 0;
        foreach ($chars as $char) {
            $total += $this->textWidth($size, $font, $char);
        }

        return $total + max(0, count($chars) - 1) * $spacing;
    }

    /**
     * Reduce el tamaño de fuente hasta que el texto con espaciado entre en el ancho.
     */
    private function fitSpacedSize(string $text, int $size, string $font, int $spacing, int $maxWidth): int
    {
        while ($size > 18 && $this->spacedWidth($text, $size, $font, $spacing) > $maxWidth) {
            $size -= 2;
        }

        return $size;
    }

    private function wrapText(string $text, string $font, int $size, int $maxWidth): array
    {
        $text = trim($text);
        if ($text === '') {
            return [];
        }

        $words = preg_split('/\s+/u', $text) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $test = $current === '' ? $word : $current . ' ' . $word;
            if ($this->textWidth($size, $font, $test) > $maxWidth && $current !== '') {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $test;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private function upper(string $text): string
    {
        return function_exists('mb_strtoupper')
            ? mb_strtoupper($text, 'UTF-8')
            : strtoupper($text);
    }

    private function parseHex(string $hex, array $fallback): array
    {
        $hex = ltrim(trim($hex), '#');
        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return $fallback;
        }

        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    /**
     * Mezcla un color con otro según el peso (0 = base, 1 = mezcla).
     */
    private function blend(array $base, array $mixWith, float $weight): array
    {
        $out = [];
        for ($i = 0; $i < 3; $i++) {
            $out[] = (int) round($base[$i] * (1 - $weight) + $mixWith[$i] * $weight);
        }

        return $out;
    }

    /**
     * Busca y carga el logo local de la empresa (o el logo web).
     */
    private function loadLogo(?Company $company): ?array
    {
        $candidates = [];
        if ($company?->logo) {
            $candidates[] = $company->logo;
        }
        $webLogo = Setting::web('logo', '');
        if ($webLogo) {
            $candidates[] = $webLogo;
        }

        foreach ($candidates as $path) {
            $path = trim((string) $path);
            if ($path === '') {
                continue;
            }

            $locations = [
                storage_path('app/public/' . $path),
                public_path('storage/' . $path),
                public_path($path),
            ];

            foreach ($locations as $file) {
                if (! is_file($file)) {
                    continue;
                }
                $contents = @file_get_contents($file);
                if ($contents === false) {
                    continue;
                }
                $img = @imagecreatefromstring($contents);
                if (! $img) {
                    continue;
                }

                $srcW = imagesx($img);
                $srcH = imagesy($img);
                $maxW = 340;
                $maxH = 150;
                $ratio = min($maxW / $srcW, $maxH / $srcH, 1);
                $w = max(1, (int) round($srcW * $ratio));
                $h = max(1, (int) round($srcH * $ratio));

                return [
                    'resource' => $img,
                    'srcW' => $srcW,
                    'srcH' => $srcH,
                    'w' => $w,
                    'h' => $h,
                ];
            }
        }

        return null;
    }

    private function findFont(array $names): ?string
    {
        $dirs = [
            rtrim((string) (getenv('WINDIR') ?: 'C:\\Windows'), '\\') . '\\Fonts\\',
            '/usr/share/fonts/truetype/dejavu/',
            '/usr/share/fonts/truetype/liberation/',
            '/usr/share/fonts/truetype/msttcorefonts/',
            '/Library/Fonts/',
            '/System/Library/Fonts/',
        ];

        foreach ($names as $name) {
            foreach ($dirs as $dir) {
                if (is_file($dir . $name)) {
                    return $dir . $name;
                }
            }
        }

        return null;
    }
}
