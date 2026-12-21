<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Setting;

class VirtualMenuEditorService
{
    public function __construct(private VirtualMenuImageService $image, private VirtualMenuLayoutNormalizer $normalizer) {}

    /**
     * Datos de geometría/estado para el editor gráfico del afiche.
     */
    public function editorData(?Company $company = null, ?string $styleOverride = null, ?array $layout = null): array
    {
        $context = app(VirtualMenuContextService::class)->resolve($company, $styleOverride);
        $company = $context['company'];
        $data = $context['data'];
        $branding = $context['branding'];
        $companyName = $context['companyName'];
        $style = $context['style'];
        $dark = in_array($style, ['moderno', 'oscuro'], true);
        $primary = $this->image->parseHex($branding['primary_color'] ?? '#e94560', [233, 69, 96]);

        return [
            'canvas' => ['width' => VirtualMenuImageService::WIDTH, 'height' => VirtualMenuImageService::HEIGHT],
            'blocks' => $this->editorBlocks($company, $companyName, $data),
            'layout' => $this->normalizer->normalizeDesign($layout ?? Setting::virtualMenuImageLayout()),
            'style' => $style,
            'is_dark' => $dark,
        ] + $this->editorColors($dark, $primary);
    }

    private function editorBlocks(?Company $company, string $companyName, array $data): array
    {
        $boxes = $this->measureBlocks($this->defaultOps($company, $companyName, $data));
        $labels = [
            'company' => 'Logo + empresa',
            'title' => 'Título',
            'entradas' => 'Entradas',
            'menus' => 'Menús',
            'recomendacion' => 'Recomendación',
            'footer' => 'Delivery y dirección',
        ];

        $blocks = [];
        foreach ($labels as $key => $label) {
            if (isset($boxes[$key])) {
                $blocks[$key] = ['label' => $label] + $boxes[$key];
            }
        }

        return $blocks;
    }

    private function defaultOps(?Company $company, string $companyName, array $data): array
    {
        $logo = $this->image->loadLogo($company);
        $sections = $this->image->buildSections($data);
        $dummyColors = array_fill_keys([
            'text', 'muted', 'heading', 'price', 'line', 'frame',
            'card', 'card_border', 'logo_bg', 'logo_border',
        ], 0);

        $scale = 1.4;
        do {
            $result = $this->image->layout($companyName, $logo, $sections, $company, $dummyColors, $scale, []);
            if ($result['height'] <= VirtualMenuImageService::HEIGHT - 54) {
                break;
            }
            $scale -= 0.05;
        } while ($scale > 0.5);

        if ($logo && isset($logo['resource']) && $logo['resource'] instanceof \GdImage) {
            @imagedestroy($logo['resource']);
        }

        return $result['ops'];
    }

    private function editorColors(bool $dark, array $primary): array
    {
        $textColor = $dark ? [255, 252, 247] : [43, 37, 35];
        $mutedColor = $dark ? [222, 216, 232] : [110, 98, 92];
        $headingColor = $dark ? [255, 255, 255] : $this->image->blend($primary, [0, 0, 0], 0.08);
        $priceColor = $dark
            ? $this->image->blend($primary, [255, 255, 255], 0.62)
            : $this->image->blend($primary, [0, 0, 0], 0.05);

        return [
            'text_color' => $this->rgbToHex($textColor),
            'heading_color' => $this->rgbToHex($headingColor),
            'price_color' => $this->rgbToHex($priceColor),
            'muted_color' => $this->rgbToHex($mutedColor),
        ];
    }

    private function measureBlocks(array $ops): array
    {
        $groups = [];
        foreach ($ops as $op) {
            $group = $op['group'] ?? null;
            $box = $group ? $this->opBounds($op) : null;
            if ($box === null) {
                continue;
            }
            $this->mergeBounds($groups, $group, $box);
        }

        $result = [];
        foreach ($groups as $key => $group) {
            $x1 = max(0.0, $group['x1'] - 6);
            $y1 = max(0.0, $group['y1'] - 6);
            $x2 = min((float) VirtualMenuImageService::WIDTH, $group['x2'] + 6);
            $y2 = min((float) VirtualMenuImageService::HEIGHT, $group['y2'] + 6);
            $result[$key] = [
                'x' => round($x1, 1),
                'y' => round($y1, 1),
                'w' => round($x2 - $x1, 1),
                'h' => round($y2 - $y1, 1),
            ];
        }

        return $result;
    }

    private function opBounds(array $op): ?array
    {
        if ($op['type'] === 'panel') {
            return [(float) $op['x1'], (float) $op['y1'], (float) $op['x2'], (float) $op['y2']];
        }
        if ($op['type'] === 'line') {
            return [min((float) $op['x1'], (float) $op['x2']), (float) $op['y'] - 2, max((float) $op['x1'], (float) $op['x2']), (float) $op['y'] + 2];
        }
        if ($op['type'] === 'image') {
            return [(float) $op['x'], (float) $op['y'], (float) $op['x'] + (float) $op['w'], (float) $op['y'] + (float) $op['h']];
        }
        if ($op['type'] === 'text') {
            return $this->textOpBounds($op);
        }
        if ($op['type'] === 'item') {
            return $this->itemOpBounds($op);
        }

        return null;
    }

    private function textOpBounds(array $op): array
    {
        $width = ! empty($op['spacing'])
            ? $this->image->spacedWidth((string) $op['text'], (int) $op['size'], (string) $op['font'], (int) $op['spacing'])
            : $this->image->textWidth((int) $op['size'], (string) $op['font'], (string) $op['text']);
        $left = ((VirtualMenuImageService::WIDTH - $width) / 2) + (float) ($op['x_offset'] ?? 0);

        return [$left, (float) $op['y'] - (float) $op['size'], $left + $width, (float) $op['y'] + ((float) $op['size'] * 0.22)];
    }

    private function itemOpBounds(array $op): array
    {
        $size = (int) $op['size'];
        $totalW = $this->image->textWidth($size, $this->image->serif, (string) $op['name'])
            + 22
            + $this->image->textWidth($size, $this->image->serifBold, (string) $op['price']);
        $left = ((VirtualMenuImageService::WIDTH - $totalW) / 2) + (float) ($op['x_offset'] ?? 0);

        return [$left, (float) $op['y'], $left + $totalW, (float) $op['y'] + ((float) $size * 1.25)];
    }

    private function mergeBounds(array &$groups, string $group, array $box): void
    {
        if (! isset($groups[$group])) {
            $groups[$group] = ['x1' => $box[0], 'y1' => $box[1], 'x2' => $box[2], 'y2' => $box[3]];

            return;
        }
        $groups[$group]['x1'] = min($groups[$group]['x1'], $box[0]);
        $groups[$group]['y1'] = min($groups[$group]['y1'], $box[1]);
        $groups[$group]['x2'] = max($groups[$group]['x2'], $box[2]);
        $groups[$group]['y2'] = max($groups[$group]['y2'], $box[3]);
    }

    private function rgbToHex(array $rgb): string
    {
        return sprintf(
            '#%02x%02x%02x',
            max(0, min(255, (int) $rgb[0])),
            max(0, min(255, (int) $rgb[1])),
            max(0, min(255, (int) $rgb[2]))
        );
    }
}
