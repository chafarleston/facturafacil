<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

class VirtualMenuImageService
{
    public const STYLES = ['moderno', 'clasico', 'trama', 'formas', 'oscuro'];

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
     * Genera el afiche del menú virtual (JPEG) con los datos y estilo configurados.
     */
    public function render(?Company $company = null, ?string $styleOverride = null): string
    {
        $company = $company ?: Company::getMainCompany();
        $data = app(VirtualMenuDataService::class)->data();
        $branding = $company ? app(WebBrandingService::class)->for($company) : [];

        $companyName = trim((string) ($branding['company_name'] ?? ($company->nombre_comercial ?: $company->razon_social ?? '')));
        if ($companyName === '') {
            $companyName = 'Menú del Día';
        }

        $primary = $this->parseHex($branding['primary_color'] ?? '#e94560', [233, 69, 96]);
        $secondary = $this->parseHex($branding['secondary_color'] ?? '#3a1c4a', [58, 28, 74]);
        $style = ($styleOverride !== null && in_array($styleOverride, self::STYLES, true))
            ? $styleOverride
            : Setting::virtualMenuImageStyle();
        $dark = in_array($style, ['moderno', 'oscuro'], true);

        $backgroundPath = Setting::virtualMenuGeneratedBackground();
        $backgroundFile = ($backgroundPath !== '' && Storage::disk('public')->exists($backgroundPath))
            ? storage_path('app/public/' . $backgroundPath)
            : null;

        $im = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imagealphablending($im, true);

        $this->drawBackground($im, $style, $primary, $secondary, $dark, $backgroundFile);
        $colors = $this->allocatePalette($im, $primary, $dark);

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
            if ($op['type'] === 'panel') {
                $this->drawPanel($im, $op);
            } elseif ($op['type'] === 'image') {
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
                $this->drawItem($im, $op, $colors['text'], $colors['price']);
            }
        }

        ob_start();
        imagejpeg($im, null, 90);
        $binary = (string) ob_get_clean();
        imagedestroy($im);

        return $binary;
    }

    /**
     * Dibuja el fondo según el estilo elegido o la imagen personalizada.
     */
    private function drawBackground(\GdImage $im, string $style, array $primary, array $secondary, bool $dark, ?string $backgroundFile): void
    {
        if ($backgroundFile && is_file($backgroundFile)) {
            if ($this->drawCoverImage($im, $backgroundFile)) {
                // Capa de color para mantener legible el texto sobre cualquier fondo.
                $overlay = $dark
                    ? imagecolorallocatealpha($im, 12, 10, 20, 44)
                    : imagecolorallocatealpha($im, 255, 255, 255, 24);
                imagefilledrectangle($im, 0, 0, self::WIDTH, self::HEIGHT, $overlay);

                $tint = imagecolorallocatealpha(
                    $im,
                    $primary[0], $primary[1], $primary[2],
                    $dark ? 114 : 118
                );
                imagefilledrectangle($im, 0, 0, self::WIDTH, self::HEIGHT, $tint);

                return;
            }
        }

        switch ($style) {
            case 'moderno':
                $top = $this->blend($primary, [12, 10, 20], 0.32);
                $bottom = $this->blend($primary, [8, 6, 12], 0.72);
                $this->drawVerticalGradient($im, $top, $bottom);

                // Formas translúcidas modernas.
                $this->filledCircle($im, 1080, 130, 340, [255, 255, 255], 118);
                $this->filledCircle($im, 1120, 270, 190, $this->blend($secondary, [255, 255, 255], 0.35), 114);
                $this->filledCircle($im, 80, 1580, 310, $this->blend($secondary, [255, 255, 255], 0.2), 116);
                $this->filledCircle($im, 140, 1500, 150, $this->blend($primary, [255, 255, 255], 0.45), 110);
                $this->ring($im, 1110, 360, 140, 8, [255, 255, 255], 104);
                $this->ring($im, 110, 1450, 120, 6, [255, 255, 255], 104);
                break;

            case 'oscuro':
                $top = [24, 20, 36];
                $bottom = [9, 8, 14];
                $this->drawVerticalGradient($im, $top, $bottom);

                $this->filledCircle($im, 1060, 100, 300, $primary, 108);
                $this->filledCircle($im, 1150, 240, 150, $this->blend($primary, [255, 255, 255], 0.25), 114);
                $this->filledCircle($im, 90, 1610, 300, $secondary, 114);
                $this->ring($im, 1080, 1410, 190, 3, $this->blend($primary, [255, 255, 255], 0.45), 106);
                $this->ring($im, 120, 160, 110, 2, $this->blend($secondary, [255, 255, 255], 0.4), 106);
                break;

            case 'trama':
                $base = $this->blend($primary, [255, 255, 255], 0.9);
                imagefilledrectangle($im, 0, 0, self::WIDTH, self::HEIGHT, imagecolorallocate($im, ...$base));

                // Bandas diagonales suaves.
                $band1 = $this->alphaColor($im, $this->blend($primary, [255, 255, 255], 0.35), 116);
                $band2 = $this->alphaColor($im, $this->blend($secondary, [255, 255, 255], 0.45), 118);
                imagefilledpolygon($im, [0, 0, 520, 0, 180, 1700, 0, 1700], $band1);
                imagefilledpolygon($im, [700, 0, 900, 0, 560, 1700, 360, 1700], $band2);
                imagefilledpolygon($im, [1080, 0, 1200, 0, 1200, 1700, 860, 1700], $band1);

                // Trama de puntos alternados.
                $dotPrimary = $this->alphaColor($im, $primary, 104);
                $dotSecondary = $this->alphaColor($im, $secondary, 108);
                $row = 0;
                for ($y = 60; $y < self::HEIGHT - 30; $y += 78) {
                    $offset = ($row % 2 === 0) ? 0 : 39;
                    for ($x = 50 + $offset; $x < self::WIDTH - 30; $x += 78) {
                        $color = (($x + $y) % 3 === 0) ? $dotSecondary : $dotPrimary;
                        imagefilledellipse($im, $x, $y, 9, 9, $color);
                    }
                    $row++;
                }
                break;

            case 'formas':
                $this->drawVerticalGradient($im, [255, 255, 255], $this->blend($primary, [255, 255, 255], 0.82));

                $this->filledCircle($im, 1080, 180, 360, $primary, 100);
                $this->filledCircle($im, 1160, 340, 200, $this->blend($secondary, [255, 255, 255], 0.15), 108);
                $this->filledCircle($im, 70, 1540, 340, $secondary, 108);
                $this->filledCircle($im, 150, 1440, 170, $this->blend($primary, [255, 255, 255], 0.25), 104);
                $this->ring($im, 1120, 1500, 210, 10, $this->blend($primary, [255, 255, 255], 0.1), 102);
                $this->ring($im, 130, 170, 130, 8, $this->blend($secondary, [255, 255, 255], 0.1), 102);
                break;

            default:
                // Clásico elegante con toques de color.
                imagefilledrectangle($im, 0, 0, self::WIDTH, self::HEIGHT, imagecolorallocate($im, 248, 245, 239));
                $this->filledCircle($im, 1140, 90, 260, $primary, 116);
                $this->filledCircle($im, 1170, 190, 140, $this->blend($secondary, [255, 255, 255], 0.3), 118);
                $this->filledCircle($im, 60, 1600, 250, $secondary, 118);
                $this->ring($im, 1120, 1520, 160, 5, $this->blend($primary, [255, 255, 255], 0.2), 108);
                break;
        }
    }

    /**
     * Gradiente vertical entre dos colores.
     */
    private function drawVerticalGradient(\GdImage $im, array $top, array $bottom): void
    {
        $step = 4;
        for ($y = 0; $y < self::HEIGHT; $y += $step) {
            $t = min(1, $y / (self::HEIGHT - 1));
            $color = imagecolorallocate(
                $im,
                (int) round($top[0] + ($bottom[0] - $top[0]) * $t),
                (int) round($top[1] + ($bottom[1] - $top[1]) * $t),
                (int) round($top[2] + ($bottom[2] - $top[2]) * $t)
            );
            imagefilledrectangle($im, 0, $y, self::WIDTH, $y + $step, $color);
        }
    }

    /**
     * Círculo translúcido.
     */
    private function filledCircle(\GdImage $im, int $cx, int $cy, int $diameter, array $rgb, int $alpha): void
    {
        $color = $this->alphaColor($im, $rgb, $alpha);
        imagefilledellipse($im, $cx, $cy, $diameter, $diameter, $color);
    }

    /**
     * Anillo translúcido.
     */
    private function ring(\GdImage $im, int $cx, int $cy, int $diameter, int $thickness, array $rgb, int $alpha): void
    {
        $color = $this->alphaColor($im, $rgb, $alpha);
        imagesetthickness($im, $thickness);
        imageellipse($im, $cx, $cy, $diameter, $diameter, $color);
        imagesetthickness($im, 1);
    }

    /**
     * Reserva un color con transparencia a partir de un arreglo RGB.
     */
    private function alphaColor(\GdImage $im, array $rgb, int $alpha): int
    {
        return imagecolorallocatealpha($im, $rgb[0], $rgb[1], $rgb[2], $alpha);
    }

    /**
     * Dibuja una imagen de fondo cubriendo todo el lienzo (tipo cover).
     */
    private function drawCoverImage(\GdImage $im, string $file): bool
    {
        $contents = @file_get_contents($file);
        if ($contents === false) {
            return false;
        }
        $src = @imagecreatefromstring($contents);
        if (! $src) {
            return false;
        }

        $srcW = imagesx($src);
        $srcH = imagesy($src);
        if ($srcW <= 0 || $srcH <= 0) {
            imagedestroy($src);

            return false;
        }

        $scale = max(self::WIDTH / $srcW, self::HEIGHT / $srcH);
        $cropW = (int) round(self::WIDTH / $scale);
        $cropH = (int) round(self::HEIGHT / $scale);
        $srcX = (int) max(0, round(($srcW - $cropW) / 2));
        $srcY = (int) max(0, round(($srcH - $cropH) / 2));

        imagecopyresampled($im, $src, 0, 0, $srcX, $srcY, self::WIDTH, self::HEIGHT, $cropW, $cropH);
        imagedestroy($src);

        return true;
    }

    /**
     * Reserva los colores de texto, líneas y tarjetas según el estilo.
     */
    private function allocatePalette(\GdImage $im, array $primary, bool $dark): array
    {
        if ($dark) {
            return [
                'text' => imagecolorallocate($im, 255, 252, 247),
                'muted' => imagecolorallocate($im, 222, 216, 232),
                'heading' => imagecolorallocate($im, 255, 255, 255),
                'price' => imagecolorallocate($im, ...$this->blend($primary, [255, 255, 255], 0.62)),
                'line' => $this->alphaColor($im, [255, 255, 255], 95),
                'frame' => $this->alphaColor($im, [255, 255, 255], 105),
                'card' => $this->alphaColor($im, [255, 255, 255], 112),
                'card_border' => $this->alphaColor($im, [255, 255, 255], 92),
                'logo_bg' => $this->alphaColor($im, [255, 255, 255], 8),
                'logo_border' => $this->alphaColor($im, [255, 255, 255], 100),
            ];
        }

        return [
            'text' => imagecolorallocate($im, 43, 37, 35),
            'muted' => imagecolorallocate($im, 110, 98, 92),
            'heading' => imagecolorallocate($im, ...$this->blend($primary, [0, 0, 0], 0.08)),
            'price' => imagecolorallocate($im, ...$this->blend($primary, [0, 0, 0], 0.05)),
            'line' => $this->alphaColor($im, $this->blend($primary, [255, 255, 255], 0.45), 92),
            'frame' => $this->alphaColor($im, $this->blend($primary, [255, 255, 255], 0.35), 94),
            'card' => $this->alphaColor($im, [255, 255, 255], 36),
            'card_border' => $this->alphaColor($im, $this->blend($primary, [255, 255, 255], 0.45), 105),
            'logo_bg' => $this->alphaColor($im, [255, 255, 255], 6),
            'logo_border' => $this->alphaColor($im, $this->blend($primary, [255, 255, 255], 0.4), 96),
        ];
    }

    /**
     * Dibuja una tarjeta redondeada (relleno y borde).
     */
    private function drawPanel(\GdImage $im, array $op): void
    {
        $radius = $op['radius'] ?? 24;
        if (! empty($op['border'])) {
            $this->roundedRect($im, $op['x1'] - 2, $op['y1'] - 2, $op['x2'] + 2, $op['y2'] + 2, $radius + 2, $op['border']);
        }
        $this->roundedRect($im, $op['x1'], $op['y1'], $op['x2'], $op['y2'], $radius, $op['fill']);
    }

    /**
     * Rectángulo redondeado relleno.
     */
    private function roundedRect(\GdImage $im, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        if ($x2 <= $x1 || $y2 <= $y1) {
            return;
        }
        $r = max(0, min($radius, (int) floor(($x2 - $x1) / 2), (int) floor(($y2 - $y1) / 2)));
        if ($r === 0) {
            imagefilledrectangle($im, $x1, $y1, $x2, $y2, $color);

            return;
        }

        // Polígono con esquinas redondeadas (un solo relleno para no duplicar transparencia).
        $points = [];
        $corners = [
            [$x1 + $r, $y1 + $r, 180, 270],
            [$x2 - $r, $y1 + $r, 270, 360],
            [$x2 - $r, $y2 - $r, 0, 90],
            [$x1 + $r, $y2 - $r, 90, 180],
        ];
        foreach ($corners as $corner) {
            for ($a = $corner[2]; $a <= $corner[3]; $a += 10) {
                $rad = deg2rad($a);
                $points[] = (int) round($corner[0] + $r * cos($rad));
                $points[] = (int) round($corner[1] + $r * sin($rad));
            }
        }
        imagefilledpolygon($im, $points, $color);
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
     * Calcula posiciones, tarjetas y tamaños; reduce la escala si no cabe.
     */
    private function layout(string $companyName, ?array $logo, array $sections, ?Company $company, array $colors, float $scale): array
    {
        $ops = [];
        $y = 60;

        if ($logo) {
            $cardX1 = (int) round((self::WIDTH - $logo['w']) / 2) - 26;
            $cardX2 = (int) round((self::WIDTH + $logo['w']) / 2) + 26;
            $ops[] = [
                'type' => 'panel',
                'x1' => $cardX1,
                'x2' => $cardX2,
                'y1' => $y - 18,
                'y2' => $y + $logo['h'] + 18,
                'radius' => 26,
                'fill' => $colors['logo_bg'],
                'border' => $colors['logo_border'],
            ];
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
            $y += $logo['h'] + 24;
        }

        $companyText = $this->upper($companyName);
        $nameSize = $this->fitSpacedSize($companyText, $logo ? 36 : 60, $this->serifBold, 2, self::WIDTH - 190);
        $ops[] = [
            'type' => 'text',
            'text' => $companyText,
            'size' => $nameSize,
            'y' => $y + $nameSize,
            'font' => $this->serifBold,
            'color' => $colors['text'],
            'spacing' => 2,
        ];
        $y += (int) round($nameSize * 1.35) + 6;

        $titleSize = $this->fitSpacedSize('MENÚ DEL DÍA', 76, $this->serifBold, 4, self::WIDTH - 170);
        $ops[] = [
            'type' => 'text',
            'text' => 'MENÚ DEL DÍA',
            'size' => $titleSize,
            'y' => $y + $titleSize,
            'font' => $this->serifBold,
            'color' => $colors['heading'],
            'spacing' => 4,
        ];
        $y += (int) round($titleSize * 1.28) + 2;

        // Barra de acento central.
        $ops[] = [
            'type' => 'panel',
            'x1' => self::WIDTH / 2 - 70,
            'x2' => self::WIDTH / 2 + 70,
            'y1' => $y + 8,
            'y2' => $y + 15,
            'radius' => 4,
            'fill' => $colors['heading'],
        ];
        $y += 44;

        $maxWidth = self::WIDTH - 260;
        $itemSize = max(17, (int) round(30 * $scale));
        $sectionSize = max(21, (int) round(37 * $scale));
        $sectionGap = max(16, (int) round(24 * $scale));
        $itemLineHeight = (int) round($itemSize * 1.36);
        $itemGap = max(4, (int) round(8 * $scale));

        if (! $sections) {
            $ops[] = [
                'type' => 'text',
                'text' => 'Pronto publicaremos nuestras combinaciones.',
                'size' => 30,
                'y' => $y + 60,
                'font' => $this->serif,
                'color' => $colors['muted'],
            ];
            $y += 120;
        }

        foreach ($sections as $sIdx => $section) {
            $y += $sIdx === 0 ? 4 : $sectionGap;
            $panelIndex = count($ops);
            $panelTop = $y - 18;

            $ops[] = [
                'type' => 'text',
                'text' => $section['title'] . ':',
                'size' => $sectionSize,
                'y' => $y + $sectionSize,
                'font' => $this->serifBold,
                'color' => $colors['heading'],
                'spacing' => 2,
            ];
            $y += (int) round($sectionSize * 1.35) + 6;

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
                            'color' => $colors['text'],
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
                            'color' => $colors['price'],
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
                    ];
                    $y += $itemLineHeight;
                }

                $y += $itemGap;
            }

            $y -= $itemGap;

            // Tarjeta translúcida detrás de la sección.
            array_splice($ops, $panelIndex, 0, [[
                'type' => 'panel',
                'x1' => 70,
                'x2' => self::WIDTH - 70,
                'y1' => $panelTop,
                'y2' => $y + 18,
                'radius' => 28,
                'fill' => $colors['card'],
                'border' => $colors['card_border'],
            ]]);
            $y += 26;
        }

        $phone = trim((string) ($company->telefono ?? ''));
        $address = trim((string) ($company->direccion ?? ''));

        if ($phone !== '' || $address !== '') {
            $y += 6;
            $ops[] = ['type' => 'line', 'x1' => 130, 'x2' => self::WIDTH - 130, 'y' => $y, 'color' => $colors['line'], 'thickness' => 2];
            $y += 30;

            if ($phone !== '') {
                $ops[] = [
                    'type' => 'text',
                    'text' => 'DELIVERY: ' . $phone,
                    'size' => 34,
                    'y' => $y + 34,
                    'font' => $this->sansBold,
                    'color' => $colors['text'],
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
                        'color' => $colors['muted'],
                    ];
                    $y += 42;
                }
            }
        }

        $y += 34;

        return ['ops' => $ops, 'height' => $y];
    }

    /**
     * Dibuja un ítem con nombre y precio destacado en la misma línea.
     */
    private function drawItem(\GdImage $im, array $op, int $textColor, int $priceColor): void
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

        imagettftext($im, $size, 0, $x, $baseline, $textColor, $this->serif, $name);
        imagettftext($im, $size, 0, $x + $nameW + $gap, $baseline, $priceColor, $this->serifBold, $price);
    }

    /**
     * Dibuja texto centrado con espaciado entre letras.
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
                $maxW = 320;
                $maxH = 140;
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
