<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Picqer\Barcode\BarcodeGeneratorPNG;

class ProductLabelService
{
    public const MODE_ROLL_1 = 'rollo_1';
    public const MODE_ROLL_2 = 'rollo_2';
    public const MODE_A4 = 'a4';

    // Ancho del rollo térmico de dos columnas (etiquetas de 50 x 25 mm muy usadas en Perú).
    public const ROLL_2_WIDTH_MM = 110.0;
    public const ROLL_2_GAP_MM = 4.0;
    public const A4_WIDTH_MM = 210.0;
    public const A4_HEIGHT_MM = 297.0;
    public const A4_MARGIN_MM = 6.0;
    public const A4_GAP_MM = 3.0;
    public const MAX_LABELS = 2000;

    // Medidas estándar y parámetros de impresión de cada etiqueta.
    public const SIZES = [
        '32x25' => [
            'nombre' => '32 x 25 mm',
            'pulgadas' => '1.3" x 0.75"',
            'uso' => 'Artículos pequeños, cosméticos, útiles escolares o abarrotes chicos.',
            'datos' => 'Código de barras corto y precio.',
            'width' => 32.0,
            'height' => 25.0,
            'padding' => 1.2,
            'desc_pt' => 5.4,
            'price_pt' => 7.2,
            'barcode_height' => 7.6,
            'code_pt' => 4.0,
            'desc_lines' => 2,
            'price_width' => 38,
        ],
        '33x19' => [
            'nombre' => '33 x 19 mm',
            'pulgadas' => '1.3" x 0.75"',
            'uso' => 'Etiquetas compactas para productos pequeños.',
            'datos' => 'Descripción breve, código de barras y precio.',
            'width' => 33.0,
            'height' => 19.0,
            'padding' => 0.9,
            'desc_pt' => 4.8,
            'price_pt' => 6.2,
            'barcode_height' => 5.8,
            'code_pt' => 3.8,
            'desc_lines' => 1,
            'price_width' => 38,
        ],
        '50x25' => [
            'nombre' => '50 x 25 mm',
            'pulgadas' => '2" x 1"',
            'uso' => 'Estándar general para retail, ferretería, minimarkets y farmacias.',
            'datos' => 'Nombre del producto, código de barras y precio.',
            'width' => 50.0,
            'height' => 25.0,
            'padding' => 1.5,
            'desc_pt' => 6.3,
            'price_pt' => 9.0,
            'barcode_height' => 8.8,
            'code_pt' => 4.8,
            'desc_lines' => 2,
            'price_width' => 42,
        ],
        '50x30' => [
            'nombre' => '50 x 30 mm',
            'pulgadas' => '2" x 1.2"',
            'uso' => 'Productos que requieren un texto descriptivo un poco más largo.',
            'datos' => 'Nombre en 2 líneas, código de barras y precio.',
            'width' => 50.0,
            'height' => 30.0,
            'padding' => 1.8,
            'desc_pt' => 6.6,
            'price_pt' => 9.5,
            'barcode_height' => 10.5,
            'code_pt' => 5.0,
            'desc_lines' => 2,
            'price_width' => 42,
        ],
        '57x32' => [
            'nombre' => '57 x 32 mm',
            'pulgadas' => '2" x 1.2"',
            'uso' => 'Productos con descripción más larga.',
            'datos' => 'Nombre en 2 líneas, código de barras y precio grande.',
            'width' => 57.0,
            'height' => 32.0,
            'padding' => 2.0,
            'desc_pt' => 7.0,
            'price_pt' => 10.0,
            'barcode_height' => 11.5,
            'code_pt' => 5.2,
            'desc_lines' => 2,
            'price_width' => 40,
        ],
        '58x40' => [
            'nombre' => '58 x 40 mm',
            'pulgadas' => '2.3" x 1.5"',
            'uso' => 'Balanzas de supermercado, frutas, carnes, embutidos o ropa.',
            'datos' => 'Descripción amplia, código de barras y precio.',
            'width' => 58.0,
            'height' => 40.0,
            'padding' => 2.2,
            'desc_pt' => 8.0,
            'price_pt' => 11.0,
            'barcode_height' => 13.0,
            'code_pt' => 5.5,
            'desc_lines' => 3,
            'price_width' => 40,
        ],
        '60x40' => [
            'nombre' => '60 x 40 mm',
            'pulgadas' => '2.3" x 1.5"',
            'uso' => 'Balanzas de supermercado o ropa.',
            'datos' => 'Descripción, código de barras y precio.',
            'width' => 60.0,
            'height' => 40.0,
            'padding' => 2.4,
            'desc_pt' => 8.2,
            'price_pt' => 11.5,
            'barcode_height' => 13.5,
            'code_pt' => 5.6,
            'desc_lines' => 3,
            'price_width' => 40,
        ],
        '100x50' => [
            'nombre' => '100 x 50 mm',
            'pulgadas' => '4" x 2"',
            'uso' => 'Cajas de almacén, logística o carteles promocionales.',
            'datos' => 'Descripción amplia, código de barras y precio grande.',
            'width' => 100.0,
            'height' => 50.0,
            'padding' => 3.0,
            'desc_pt' => 10.5,
            'price_pt' => 15.0,
            'barcode_height' => 15.0,
            'code_pt' => 6.5,
            'desc_lines' => 3,
            'price_width' => 36,
        ],
    ];

    public const MODES = [
        self::MODE_ROLL_1 => [
            'nombre' => 'Rollo térmico · 1 etiqueta por página',
            'ayuda' => 'Cada etiqueta sale del tamaño exacto elegido, lista para impresora térmica.',
        ],
        self::MODE_ROLL_2 => [
            'nombre' => 'Rollo térmico · 2 columnas (110 mm)',
            'ayuda' => 'Dos etiquetas por fila en rollo de 110 mm (ideal para etiquetas de hasta 50 mm de ancho, como 50 x 25 mm).',
        ],
        self::MODE_A4 => [
            'nombre' => 'Hoja A4 · cuadrícula',
            'ayuda' => 'Distribuye varias etiquetas por fila en una hoja A4 para imprimir y recortar.',
        ],
    ];

    private array $barcodeCache = [];

    public function sizes(): array
    {
        return self::SIZES;
    }

    public function modes(): array
    {
        return self::MODES;
    }

    public function getSize(string $key): array
    {
        if (!isset(self::SIZES[$key])) {
            throw new \InvalidArgumentException('Medida de etiqueta no válida.');
        }

        return self::SIZES[$key];
    }

    // Indica si la medida permite dos columnas en un rollo térmico de 110 mm.
    public function supportsTwoColumns(array $size): bool
    {
        return (2 * (float) $size['width']) <= (self::ROLL_2_WIDTH_MM - 2 * 3.0 - self::ROLL_2_GAP_MM);
    }

    public function validateConfiguration(string $mode, string $sizeKey): array
    {
        if (!array_key_exists($mode, self::MODES)) {
            throw new \InvalidArgumentException('Formato de impresión no válido.');
        }

        $size = $this->getSize($sizeKey);

        if ($mode === self::MODE_ROLL_2 && !$this->supportsTwoColumns($size)) {
            throw new \InvalidArgumentException('La medida ' . $size['nombre'] . ' no permite dos columnas en un rollo de 110 mm. Use una etiqueta de hasta 50 mm de ancho o elija otra opción de impresión.');
        }

        return $size;
    }

    // Aplica el modo edición: escala texto/código y agrega un texto extra ajustado a la medida.
    public function resolveEdition(array $size, array $options = []): array
    {
        $scaleText = max(0.5, min(1.5, (float) ($options['escala_texto'] ?? 1)));
        $scaleCode = max(0.5, min(1.5, (float) ($options['escala_codigo'] ?? 1)));
        $extra = trim((string) ($options['texto_extra'] ?? ''));
        $extra = trim(preg_replace('/\s+/u', ' ', $extra) ?? $extra);

        $padding = (float) $size['padding'];
        $contentHeight = max(1.0, (float) $size['height'] - 2 * $padding);
        $descPt = round((float) $size['desc_pt'] * $scaleText, 2);
        $pricePt = round((float) $size['price_pt'] * $scaleText, 2);
        $codeHeight = (float) $size['code_pt'] * 0.352778;
        $lineHeight = max(0.5, $descPt * 0.352778 * 1.08);
        $extraPt = $extra !== '' ? round(max(3.5, $descPt * 0.85), 2) : 0.0;
        $extraHeight = $extra !== '' ? ($extraPt * 0.352778 * 1.12 + 0.2) : 0.0;

        // Reserva al menos una línea de descripción y el texto extra antes de agrandar el código.
        $minDescHeight = $lineHeight + $extraHeight + 0.25;
        $maxBarcodeHeight = max(2.0, $contentHeight - $minDescHeight - $codeHeight - 0.4);
        $barcodeHeight = max(2.0, min(round((float) $size['barcode_height'] * $scaleCode, 2), $maxBarcodeHeight));
        $bottomHeight = $barcodeHeight + $codeHeight + 0.4;
        $descHeight = max($minDescHeight, $contentHeight - $bottomHeight);
        $availableForDesc = max(0.0, $descHeight - $extraHeight - 0.15);
        $maxLinesByHeight = max(1, (int) floor($availableForDesc / $lineHeight));
        $descLines = max(1, min((int) $size['desc_lines'], $maxLinesByHeight));

        return array_merge($size, [
            'desc_pt' => $descPt,
            'price_pt' => $pricePt,
            'barcode_height' => $barcodeHeight,
            'desc_lines' => $descLines,
            'extra_text' => $extra !== '' ? $this->fitSingleLine($extra, $size, $extraPt) : '',
            'extra_pt' => $extraPt,
        ]);
    }

    // Diseño por defecto de la etiqueta para el editor gráfico (coordenadas en mm).
    public function defaultLayout(array $size): array
    {
        $pad = (float) $size['padding'];
        $contentWidth = max(1.0, (float) $size['width'] - 2 * $pad);
        $contentHeight = max(1.0, (float) $size['height'] - 2 * $pad);
        $descPt = (float) $size['desc_pt'];
        $pricePt = (float) $size['price_pt'];
        $codePt = (float) $size['code_pt'];
        $codeHeight = $codePt * 0.352778;
        $barcodeHeight = (float) $size['barcode_height'];
        $bottomHeight = $barcodeHeight + $codeHeight + 0.4;
        $descHeight = max(1.5, $contentHeight - $bottomHeight);
        $priceWidth = $contentWidth * ((int) ($size['price_width'] ?? 40)) / 100;
        $barcodeWidth = $contentWidth - $priceWidth;
        $priceHeight = max(2.0, min($bottomHeight, $pricePt * 0.352778 * 1.2));
        $extraPt = round(max(3.5, $descPt * 0.85), 2);
        $extraHeight = max(2.0, $extraPt * 0.352778 * 1.12 + 0.2);

        return [
            'descripcion' => [
                'x' => round($pad, 2),
                'y' => round($pad, 2),
                'w' => round($contentWidth, 2),
                'h' => round($descHeight, 2),
                'font_size' => $descPt,
                'bold' => true,
                'align' => 'left',
                'visible' => true,
            ],
            'precio' => [
                'x' => round($pad, 2),
                'y' => round($pad + $contentHeight - $priceHeight, 2),
                'w' => round($priceWidth, 2),
                'h' => round($priceHeight, 2),
                'font_size' => $pricePt,
                'bold' => true,
                'align' => 'left',
                'visible' => true,
            ],
            'codigo' => [
                'x' => round($pad + $priceWidth, 2),
                'y' => round($pad + $descHeight, 2),
                'w' => round($barcodeWidth, 2),
                'h' => round($bottomHeight, 2),
                'font_size' => $codePt,
                'bold' => false,
                'align' => 'center',
                'visible' => true,
            ],
            'extra' => [
                'x' => round($pad, 2),
                'y' => round($pad + max(0, $descHeight - $extraHeight), 2),
                'w' => round($contentWidth, 2),
                'h' => round($extraHeight, 2),
                'font_size' => $extraPt,
                'bold' => false,
                'align' => 'left',
                'visible' => false,
                'text' => '',
            ],
        ];
    }

    // Normaliza y limita el diseño recibido del editor gráfico a los bordes de la etiqueta.
    public function normalizeLayout(array $layout, array $size): array
    {
        $defaults = $this->defaultLayout($size);
        $normalized = [];
        $labelWidth = (float) $size['width'];
        $labelHeight = (float) $size['height'];

        foreach (['descripcion', 'precio', 'codigo', 'extra'] as $key) {
            $base = $defaults[$key];
            $input = is_array($layout[$key] ?? null) ? $layout[$key] : [];
            $minW = $key === 'codigo' ? 8.0 : 5.0;
            $minH = $key === 'codigo' ? 4.0 : 2.0;

            $w = $this->clampNumber($input['w'] ?? $base['w'], $minW, $labelWidth);
            $h = $this->clampNumber($input['h'] ?? $base['h'], $minH, $labelHeight);
            $x = $this->clampNumber($input['x'] ?? $base['x'], 0, max(0, $labelWidth - $w));
            $y = $this->clampNumber($input['y'] ?? $base['y'], 0, max(0, $labelHeight - $h));
            $fontSize = $this->clampNumber($input['font_size'] ?? $base['font_size'], 3, 30);
            $align = in_array(($input['align'] ?? $base['align']), ['left', 'center', 'right'], true)
                ? ($input['align'] ?? $base['align'])
                : $base['align'];
            $text = trim((string) ($input['text'] ?? $base['text'] ?? ''));
            $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
            $text = mb_substr($text, 0, 80, 'UTF-8');

            $normalized[$key] = [
                'x' => round($x, 2),
                'y' => round($y, 2),
                'w' => round($w, 2),
                'h' => round($h, 2),
                'font_size' => round($fontSize, 2),
                'bold' => (bool) ($input['bold'] ?? $base['bold']),
                'align' => $align,
                'visible' => $key === 'extra'
                    ? (bool) ($input['visible'] ?? $base['visible']) && $text !== ''
                    : (bool) ($input['visible'] ?? $base['visible']),
                'text' => $key === 'extra' ? $text : '',
            ];
        }

        return $normalized;
    }

    private function clampNumber($value, float $min, float $max): float
    {
        return max($min, min($max, (float) $value));
    }

    // Código de barras de ejemplo para la vista previa del editor gráfico.
    public function previewBarcodeDataUri(string $value = '7501234567890'): ?string
    {
        return $this->barcodeDataUri($value);
    }

    // Ajusta texto a una caja del editor gráfico según ancho, alto y tamaño de letra.
    public function fitTextInBox(string $text, array $element, ?int $forceMaxLines = null): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($text === '') {
            return '';
        }

        $width = max(1.0, (float) ($element['w'] ?? 10));
        $height = max(1.0, (float) ($element['h'] ?? 4));
        $fontSize = max(3.0, (float) ($element['font_size'] ?? 6));
        $charWidthMm = max(0.7, $fontSize * 0.352778 * 0.56);
        $maxChars = max(4, (int) floor($width / $charWidthMm));
        $lineFactor = $forceMaxLines === 1 ? 1.0 : 1.08;
        $lineHeight = max(0.5, $fontSize * 0.352778 * $lineFactor);
        $maxLines = max(1, $forceMaxLines ?? (int) floor($height / $lineHeight));

        $lines = $this->wrapUtf8($text, $maxChars);
        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lastIndex = count($lines) - 1;
            $lastLine = rtrim($lines[$lastIndex]);
            if (mb_strlen($lastLine, 'UTF-8') >= $maxChars) {
                $lastLine = mb_substr($lastLine, 0, max(0, $maxChars - 1), 'UTF-8');
            }
            $lines[$lastIndex] = rtrim($lastLine) . '…';
        }

        return implode("\n", $lines);
    }

    // Recorta un texto a una línea según el ancho y tamaño de letra de la caja.
    private function fitSingleLineWidth(string $text, float $width, float $fontPt): string
    {
        $width = max(1.0, $width);
        $fontPt = max(3.0, $fontPt);
        $charWidthMm = max(0.7, $fontPt * 0.352778 * 0.56);
        $maxChars = max(4, (int) floor($width / $charWidthMm));

        if (mb_strlen($text, 'UTF-8') > $maxChars) {
            $text = rtrim(mb_substr($text, 0, max(0, $maxChars - 1), 'UTF-8')) . '…';
        }

        return $text;
    }

    // Recorta un texto adicional a una sola línea según el ancho disponible.
    private function fitSingleLine(string $text, array $size, float $fontPt): string
    {
        $availableWidth = max(6.0, (float) $size['width'] - 2 * (float) $size['padding']);
        $charWidthMm = max(0.7, $fontPt * 0.352778 * 0.56);
        $maxChars = max(6, (int) floor($availableWidth / $charWidthMm));

        if (mb_strlen($text, 'UTF-8') > $maxChars) {
            $text = rtrim(mb_substr($text, 0, max(0, $maxChars - 1), 'UTF-8')) . '…';
        }

        return $text;
    }

    // Construye la lista de etiquetas repetidas según las copias por producto.
    public function buildLabels(Collection $products, array $copies, array $size, array $edition = []): array
    {
        if (!empty($edition)) {
            $size = $this->resolveEdition($size, $edition);
        }

        $labels = [];

        foreach ($products as $product) {
            $quantity = max(1, min(500, (int) ($copies[$product->id] ?? $copies[(string) $product->id] ?? 1)));
            $barcodeText = trim((string) ($product->codigo_barras ?: $product->codigo));
            $barcodeImage = $this->barcodeDataUri($barcodeText);

            $label = [
                'product_id' => $product->id,
                'codigo' => (string) $product->codigo,
                'descripcion' => $this->fitDescription((string) $product->descripcion, $size),
                'descripcion_raw' => (string) $product->descripcion,
                'precio' => 'S/ ' . number_format((float) $product->precio, 2),
                'barcode_text' => $barcodeText,
                'barcode_image' => $barcodeImage,
                'texto_extra' => $size['extra_text'] ?? '',
            ];

            for ($i = 0; $i < $quantity; $i++) {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    // Genera el PDF (etiquetas en rollo o A4) y devuelve el binario y el total.
    public function generatePdf(Collection $products, array $copies, string $sizeKey, string $mode, array $edition = [], ?array $layout = null): array
    {
        $size = $this->resolveEdition($this->validateConfiguration($mode, $sizeKey), $edition);
        $totalLabels = 0;
        foreach ($products as $product) {
            $totalLabels += max(1, min(500, (int) ($copies[$product->id] ?? $copies[(string) $product->id] ?? 1)));
        }

        if ($totalLabels > self::MAX_LABELS) {
            throw new \InvalidArgumentException('Solo se pueden generar hasta ' . self::MAX_LABELS . ' etiquetas por vez.');
        }

        $labels = $this->buildLabels($products, $copies, $size);

        if (empty($labels)) {
            throw new \InvalidArgumentException('Seleccione al menos un producto para generar etiquetas.');
        }

        if ($layout !== null) {
            return $this->generatePdfWithLayout($labels, $size, $sizeKey, $mode, $this->normalizeLayout($layout, $size));
        }

        $pdfConfig = [
            'mode' => 'utf-8',
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_header' => 0,
            'margin_footer' => 0,
            'default_font' => 'dejavusans',
        ];

        $rows = [];
        $cols = 1;
        $rollMargin = 0.0;

        if ($mode === self::MODE_ROLL_1) {
            $pdfConfig['format'] = [$size['width'], $size['height']];
            $rows = array_map(fn ($label) => [$label], $labels);
        } elseif ($mode === self::MODE_ROLL_2) {
            $pdfConfig['format'] = [self::ROLL_2_WIDTH_MM, $size['height']];
            $rows = array_chunk($labels, 2);
            $rollMargin = max(1.0, (self::ROLL_2_WIDTH_MM - 2 * $size['width'] - self::ROLL_2_GAP_MM) / 2);
        } else {
            $pdfConfig['format'] = 'A4';
            $pdfConfig['margin_left'] = self::A4_MARGIN_MM;
            $pdfConfig['margin_right'] = self::A4_MARGIN_MM;
            $pdfConfig['margin_top'] = self::A4_MARGIN_MM;
            $pdfConfig['margin_bottom'] = self::A4_MARGIN_MM;
            $cols = max(1, (int) floor((self::A4_WIDTH_MM - 2 * self::A4_MARGIN_MM + self::A4_GAP_MM) / ($size['width'] + self::A4_GAP_MM)));
            $rows = array_chunk($labels, $cols);
        }

        $pdf = new \Mpdf\Mpdf($pdfConfig);
        $html = view('products.labels.pdf', [
            'rows' => $rows,
            'labelsCount' => count($labels),
            'sizeKey' => $sizeKey,
            'size' => $size,
            'mode' => $mode,
            'cols' => $cols,
            'rollMargin' => $rollMargin,
            'gap' => self::ROLL_2_GAP_MM,
            'a4Gap' => self::A4_GAP_MM,
        ])->render();

        $pdf->WriteHTML($html);

        return [
            'pdf' => $pdf->Output('etiquetas.pdf', 'S'),
            'labels_count' => count($labels),
        ];
    }

    // Genera el PDF usando las posiciones/medidas personalizadas del editor gráfico.
    private function generatePdfWithLayout(array $labels, array $size, string $sizeKey, string $mode, array $layout): array
    {
        $extraText = !empty($layout['extra']['visible'])
            ? $this->fitTextInBox((string) ($layout['extra']['text'] ?? ''), $layout['extra'])
            : '';

        foreach ($labels as &$label) {
            $label['descripcion_custom'] = $this->fitTextInBox(
                (string) ($label['descripcion_raw'] ?? $label['descripcion']),
                $layout['descripcion']
            );
            $label['precio_custom'] = $this->fitTextInBox($label['precio'], $layout['precio'], 1);
            $label['extra_custom'] = $extraText;
            $label['barcode_text_custom'] = $this->fitSingleLineWidth(
                $label['barcode_text'],
                (float) $layout['codigo']['w'],
                (float) $layout['codigo']['font_size']
            );
        }
        unset($label);

        $pdfConfig = [
            'mode' => 'utf-8',
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'margin_header' => 0,
            'margin_footer' => 0,
            'default_font' => 'dejavusans',
        ];

        $pages = [];

        if ($mode === self::MODE_ROLL_1) {
            $pdfConfig['format'] = [$size['width'], $size['height']];
            foreach ($labels as $label) {
                $pages[] = [['label' => $label, 'offset_x' => 0.0, 'offset_y' => 0.0]];
            }
        } elseif ($mode === self::MODE_ROLL_2) {
            $pdfConfig['format'] = [self::ROLL_2_WIDTH_MM, $size['height']];
            $margin = max(1.0, (self::ROLL_2_WIDTH_MM - 2 * $size['width'] - self::ROLL_2_GAP_MM) / 2);
            foreach (array_chunk($labels, 2) as $row) {
                $page = [['label' => $row[0], 'offset_x' => $margin, 'offset_y' => 0.0]];
                if (isset($row[1])) {
                    $page[] = [
                        'label' => $row[1],
                        'offset_x' => $margin + $size['width'] + self::ROLL_2_GAP_MM,
                        'offset_y' => 0.0,
                    ];
                }
                $pages[] = $page;
            }
        } else {
            $pdfConfig['format'] = 'A4';
            $cols = max(1, (int) floor((self::A4_WIDTH_MM - 2 * self::A4_MARGIN_MM + self::A4_GAP_MM) / ($size['width'] + self::A4_GAP_MM)));
            $rowsPerPage = max(1, (int) floor((self::A4_HEIGHT_MM - 2 * self::A4_MARGIN_MM + self::A4_GAP_MM) / ($size['height'] + self::A4_GAP_MM)));
            $gridWidth = $cols * $size['width'] + max(0, $cols - 1) * self::A4_GAP_MM;
            $leftMargin = max(0, ((self::A4_WIDTH_MM - 2 * self::A4_MARGIN_MM) - $gridWidth) / 2);
            $perPage = $cols * $rowsPerPage;

            foreach (array_chunk($labels, $perPage) as $pageLabels) {
                $page = [];
                foreach ($pageLabels as $index => $label) {
                    $row = (int) floor($index / $cols);
                    $col = $index % $cols;
                    $page[] = [
                        'label' => $label,
                        'offset_x' => self::A4_MARGIN_MM + $leftMargin + $col * ($size['width'] + self::A4_GAP_MM),
                        'offset_y' => self::A4_MARGIN_MM + $row * ($size['height'] + self::A4_GAP_MM),
                    ];
                }
                $pages[] = $page;
            }
        }

        $pdf = new \Mpdf\Mpdf($pdfConfig);
        foreach ($pages as $pageIndex => $page) {
            if ($pageIndex > 0) {
                $pdf->AddPage();
            }
            $html = view('products.labels.pdf_custom', [
                'page' => $page,
                'size' => $size,
                'mode' => $mode,
                'layout' => $layout,
            ])->render();
            $pdf->WriteHTML($html);
        }

        return [
            'pdf' => $pdf->Output('etiquetas.pdf', 'S'),
            'labels_count' => count($labels),
        ];
    }

    // Ajusta la descripción en máximo de líneas según el tamaño de etiqueta.
    public function fitDescription(string $text, array $size): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($text === '') {
            return '';
        }

        $availableWidth = max(6.0, (float) $size['width'] - 2 * (float) $size['padding']);
        $charWidthMm = max(0.75, (float) $size['desc_pt'] * 0.352778 * 0.56);
        $maxChars = max(7, (int) floor($availableWidth / $charWidthMm));
        $maxLines = max(1, (int) $size['desc_lines']);

        $lines = $this->wrapUtf8($text, $maxChars);

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
            $lastIndex = count($lines) - 1;
            $lastLine = rtrim($lines[$lastIndex]);

            if (mb_strlen($lastLine, 'UTF-8') >= $maxChars) {
                $lastLine = mb_substr($lastLine, 0, max(0, $maxChars - 1), 'UTF-8');
            }

            $lines[$lastIndex] = rtrim($lastLine) . '…';
        }

        return implode("\n", $lines);
    }

    // Envuelve texto UTF-8 por palabras respetando el ancho máximo de caracteres.
    private function wrapUtf8(string $text, int $maxChars): array
    {
        $words = preg_split('/\s+/u', $text) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            while (mb_strlen($word, 'UTF-8') > $maxChars) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                $lines[] = mb_substr($word, 0, $maxChars, 'UTF-8');
                $word = mb_substr($word, $maxChars, null, 'UTF-8');
            }

            if ($word === '') {
                continue;
            }

            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if (mb_strlen($candidate, 'UTF-8') <= $maxChars) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                }
                $current = $word;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    // Genera el código de barras Code 128 como PNG embebido (data URI).
    private function barcodeDataUri(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (array_key_exists($value, $this->barcodeCache)) {
            return $this->barcodeCache[$value];
        }

        $asciiValue = preg_replace('/[^\x20-\x7E]/', '', $value) ?? '';
        if ($asciiValue === '') {
            $this->logBarcodeWarning('El código "' . $value . '" contiene caracteres no compatibles con Code 128.');
            return $this->barcodeCache[$value] = null;
        }

        if (!extension_loaded('gd') && !extension_loaded('imagick')) {
            $this->logBarcodeWarning('No se puede generar el código de barras: faltan las extensiones GD/Imagick.');
            return $this->barcodeCache[$value] = null;
        }

        try {
            $generator = new BarcodeGeneratorPNG();
            $png = $generator->getBarcode($asciiValue, $generator::TYPE_CODE_128, 4, 80, [0, 0, 0]);
            return $this->barcodeCache[$value] = 'data:image/png;base64,' . base64_encode($png);
        } catch (\Throwable $e) {
            $this->logBarcodeWarning('No se pudo generar el código de barras "' . $value . '": ' . $e->getMessage());
            return $this->barcodeCache[$value] = null;
        }
    }

    // Registra advertencia de código de barras sin romper la generación de etiquetas.
    private function logBarcodeWarning(string $message): void
    {
        if (!function_exists('logger')) {
            return;
        }

        try {
            logger()->warning($message);
        } catch (\Throwable $e) {
            // Si el logger no está disponible, la etiqueta se genera igualmente.
        }
    }
}
