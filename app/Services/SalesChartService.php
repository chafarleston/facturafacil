<?php

namespace App\Services;

/**
 * Genera gráficos PNG (GD) para el reporte de ventas.
 * Se usan en PDF y Excel porque esos formatos no ejecutan JavaScript.
 */
class SalesChartService
{
    private array $palette = [
        [13, 110, 253],
        [25, 135, 84],
        [255, 193, 7],
        [220, 53, 69],
        [23, 162, 184],
        [111, 66, 193],
        [253, 126, 20],
        [108, 117, 125],
    ];

    public function render(array $chartData): array
    {
        return [
            'diario' => $this->barChart($chartData['diario'] ?? [], 'Ventas por dia'),
            'tipos' => $this->pieChart($chartData['tipos'] ?? [], 'Por tipo de documento'),
            'pagos' => $this->barChart($chartData['pagos'] ?? [], 'Por metodo de pago'),
        ];
    }

    public function cleanup(array $charts): void
    {
        foreach ($charts as $chart) {
            if (!empty($chart['path']) && file_exists($chart['path'])) {
                @unlink($chart['path']);
            }
        }
    }

    private function barChart(array $items, string $title): array
    {
        $width = 900;
        $height = 320;
        $img = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $white);
        $dark = imagecolorallocate($img, 33, 37, 41);
        $gray = imagecolorallocate($img, 220, 220, 220);

        imagestring($img, 5, 20, 12, $title, $dark);

        $total = array_sum(array_map(fn ($item) => (float) ($item['total'] ?? 0), $items));

        if (empty($items) || $total <= 0) {
            imagestring($img, 4, 20, 160, 'Sin datos para el rango seleccionado', $dark);

            return $this->save($img, $width, $height);
        }

        $max = max(array_map(fn ($item) => (float) ($item['total'] ?? 0), $items));
        $left = 70;
        $right = 20;
        $top = 50;
        $bottom = 45;
        $plotW = $width - $left - $right;
        $plotH = $height - $top - $bottom;
        $count = count($items);
        $slot = $plotW / max(1, $count);
        $barW = max(2, (int) ($slot * 0.62));

        // Líneas guía y etiquetas del eje Y.
        for ($i = 0; $i <= 4; $i++) {
            $y = (int) ($top + ($plotH * $i / 4));
            imageline($img, $left, $y, $width - $right, $y, $gray);
            $value = $max * (4 - $i) / 4;
            imagestring($img, 2, 8, max(0, $y - 6), number_format($value, 0), $dark);
        }

        $labelEvery = (int) ceil($count / 14);

        foreach ($items as $index => $item) {
            $value = (float) ($item['total'] ?? 0);
            $barH = $max > 0 ? (int) round($plotH * $value / $max) : 0;
            $x = (int) ($left + $slot * $index + ($slot - $barW) / 2);
            $y = $top + $plotH - $barH;

            imagefilledrectangle($img, $x, $y, $x + $barW, $top + $plotH, $this->color($img, $index));

            if ($index % $labelEvery === 0) {
                $label = (string) ($item['label'] ?? '');
                $textW = imagefontwidth(2) * strlen($label);
                imagestring($img, 2, max(0, $x + (int) (($barW - $textW) / 2)), $top + $plotH + 8, $label, $dark);
            }
        }

        imageline($img, $left, $top, $left, $top + $plotH, $dark);
        imageline($img, $left, $top + $plotH, $width - $right, $top + $plotH, $dark);

        return $this->save($img, $width, $height);
    }

    private function pieChart(array $items, string $title): array
    {
        $width = 600;
        $height = 340;
        $img = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        imagefill($img, 0, 0, $white);
        $dark = imagecolorallocate($img, 33, 37, 41);

        imagestring($img, 5, 20, 12, $title, $dark);

        $items = array_values(array_filter($items, fn ($item) => (float) ($item['total'] ?? 0) > 0));
        $total = array_sum(array_map(fn ($item) => (float) $item['total'], $items));

        if ($total <= 0) {
            imagestring($img, 4, 20, 160, 'Sin datos para el rango seleccionado', $dark);

            return $this->save($img, $width, $height);
        }

        $cx = 170;
        $cy = 185;
        $radius = 115;
        $start = 0;

        foreach ($items as $index => $item) {
            $angle = (int) round(360 * ((float) $item['total'] / $total));
            $end = $start + $angle;
            imagefilledarc(
                $img,
                $cx,
                $cy,
                $radius * 2,
                $radius * 2,
                $start,
                $end,
                $this->color($img, $index),
                IMG_ARC_PIE
            );
            $start = $end;
        }

        // Centro blanco para efecto de dona.
        imagefilledellipse($img, $cx, $cy, 120, 120, $white);

        $y = 80;
        foreach ($items as $index => $item) {
            $color = $this->color($img, $index);
            imagefilledrectangle($img, 340, $y, 356, $y + 12, $color);
            $label = substr((string) $item['label'], 0, 22) . ' - S/ ' . number_format((float) $item['total'], 2);
            imagestring($img, 3, 364, $y, $label, $dark);
            $y += 24;
        }

        return $this->save($img, $width, $height);
    }

    private function color($img, int $index)
    {
        [$r, $g, $b] = $this->palette[$index % count($this->palette)];

        return imagecolorallocate($img, $r, $g, $b);
    }

    private function save($img, int $width, int $height): array
    {
        $path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR . 'chart_' . bin2hex(random_bytes(8)) . '.png';

        imagepng($img, $path);
        imagedestroy($img);

        return ['path' => $path, 'width' => $width, 'height' => $height];
    }
}
