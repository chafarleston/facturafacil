<?php

namespace App\Services;

class VirtualMenuLayoutNormalizer
{
    private const BLOCK_KEYS = ['company', 'title', 'entradas', 'menus', 'recomendacion', 'footer'];

    /**
     * Normaliza el diseño recibido del editor gráfico del afiche.
     */
    public function normalizeDesign(?array $layout): array
    {
        $layout = is_array($layout) ? $layout : [];

        return [
            'version' => 1,
            'blocks' => $this->normalizeBlocks($layout),
            'extras' => $this->normalizeExtras($layout),
        ];
    }

    private function normalizeBlocks(array $layout): array
    {
        $blocks = [];
        foreach (self::BLOCK_KEYS as $key) {
            $input = is_array($layout['blocks'][$key] ?? null) ? $layout['blocks'][$key] : [];
            $blocks[$key] = [
                'dx' => round(max(-900.0, min(900.0, (float) ($input['dx'] ?? 0))), 1),
                'dy' => round(max(-1600.0, min(1600.0, (float) ($input['dy'] ?? 0))), 1),
            ];
        }

        return $blocks;
    }

    private function normalizeExtras(array $layout): array
    {
        $rawExtras = is_array($layout['extras'] ?? null) ? $layout['extras'] : [];
        $extras = [];
        $usedIds = [];
        foreach (array_slice($rawExtras, 0, 12) as $index => $extra) {
            if (! is_array($extra)) {
                continue;
            }
            $item = $this->normalizeExtra($extra, $index, $usedIds);
            if ($item !== null) {
                $extras[] = $item;
            }
        }

        return $extras;
    }

    private function normalizeExtra(array $extra, int $index, array &$usedIds): ?array
    {
        $text = trim(preg_replace('/\s+/u', ' ', (string) ($extra['text'] ?? '')) ?? '');
        if ($text === '') {
            return null;
        }
        $text = mb_substr($text, 0, 160, 'UTF-8');

        $id = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($extra['id'] ?? '')) ?: 'extra_'.$index;
        if (in_array($id, $usedIds, true)) {
            $id .= '_'.$index;
        }
        $usedIds[] = $id;

        $w = max(80.0, min((float) VirtualMenuImageService::WIDTH, (float) ($extra['w'] ?? 800)));
        $h = max(30.0, min((float) VirtualMenuImageService::HEIGHT, (float) ($extra['h'] ?? 70)));

        return [
            'id' => $id,
            'text' => $text,
            'x' => round(max(0.0, min(VirtualMenuImageService::WIDTH - $w, (float) ($extra['x'] ?? 200))), 1),
            'y' => round(max(0.0, min(VirtualMenuImageService::HEIGHT - $h, (float) ($extra['y'] ?? 200))), 1),
            'w' => round($w, 1),
            'h' => round($h, 1),
            'font_size' => round(max(12.0, min(110.0, (float) ($extra['font_size'] ?? 40))), 1),
            'bold' => (bool) ($extra['bold'] ?? false),
            'align' => $this->choice($extra['align'] ?? null, ['left', 'center', 'right'], 'center'),
            'color' => $this->choice($extra['color'] ?? null, ['auto', 'accent', 'price'], 'auto'),
            'visible' => ($extra['visible'] ?? true) !== false,
        ];
    }

    private function choice($value, array $allowed, string $fallback): string
    {
        return in_array($value, $allowed, true) ? (string) $value : $fallback;
    }
}
