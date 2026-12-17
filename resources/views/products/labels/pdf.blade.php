<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiquetas de productos</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #000000;
            font-family: dejavusans, sans-serif;
        }
        .product-label {
            overflow: hidden;
        }
        .label-desc {
            overflow: hidden;
            word-wrap: break-word;
        }
        .label-price,
        .label-barcode {
            border: 0;
        }
        .label-code {
            overflow: hidden;
        }
        .roll-page {
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        .a4-row {
            margin: 0;
            padding: 0;
        }
    </style>
</head>
<body>
@if($mode === \App\Services\ProductLabelService::MODE_A4)
    @php
        // Cuadrícula en filas con divs flotantes: mPDF ignora height en tablas/celdas.
        $gridWidth = $cols * $size['width'] + max(0, $cols - 1) * $a4Gap;
        $availableWidth = \App\Services\ProductLabelService::A4_WIDTH_MM - 2 * \App\Services\ProductLabelService::A4_MARGIN_MM;
        $availableHeight = \App\Services\ProductLabelService::A4_HEIGHT_MM - 2 * \App\Services\ProductLabelService::A4_MARGIN_MM;
        $rowsPerPage = max(1, (int) floor(($availableHeight + $a4Gap) / ($size['height'] + $a4Gap)));
        $leftMargin = max(0, ($availableWidth - $gridWidth) / 2);
    @endphp
    @foreach($rows as $rowIndex => $row)
        @php
            // Evita que mPDF duplique filas flotantes y corta limpio por página.
            $newPage = $rowIndex > 0 && ($rowIndex % $rowsPerPage === 0);
            $lastOnPage = $rowIndex === count($rows) - 1 || (($rowIndex + 1) % $rowsPerPage === 0);
        @endphp
        <div class="a4-row"
             style="width:{{ $gridWidth }}mm; height:{{ $size['height'] }}mm; margin-left:{{ $leftMargin }}mm; margin-bottom:{{ !$lastOnPage ? $a4Gap : 0 }}mm; @if($newPage) page-break-before:always; @endif">
            @foreach($row as $label)
                <div style="float:left; width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm;">
                    @include('products.labels._label', [
                        'label' => $label,
                        'size' => $size,
                        'bordered' => true,
                        'mode' => $mode,
                    ])
                </div>
                @if(!$loop->last)
                    <div style="float:left; width:{{ $a4Gap }}mm; height:1mm;"></div>
                @endif
            @endforeach
        </div>
    @endforeach
@elseif($mode === \App\Services\ProductLabelService::MODE_ROLL_2)
    @foreach($rows as $rowIndex => $row)
        <div class="roll-page"
             style="width:{{ \App\Services\ProductLabelService::ROLL_2_WIDTH_MM }}mm; height:{{ $size['height'] }}mm; @if($rowIndex < count($rows) - 1) page-break-after:always; @endif">
            <div style="float:left; width:{{ $rollMargin }}mm; height:1mm;"></div>
            <div style="float:left; width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm;">
                @include('products.labels._label', [
                    'label' => $row[0],
                    'size' => $size,
                    'bordered' => false,
                    'mode' => $mode,
                ])
            </div>
            <div style="float:left; width:{{ $gap }}mm; height:1mm;"></div>
            @if(isset($row[1]))
                <div style="float:left; width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm;">
                    @include('products.labels._label', [
                        'label' => $row[1],
                        'size' => $size,
                        'bordered' => false,
                        'mode' => $mode,
                    ])
                </div>
            @endif
        </div>
    @endforeach
@else
    @foreach($rows as $rowIndex => $row)
        <div class="roll-page"
             style="width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm; @if($rowIndex < count($rows) - 1) page-break-after:always; @endif">
            @include('products.labels._label', [
                'label' => $row[0],
                'size' => $size,
                'bordered' => false,
                'mode' => $mode,
            ])
        </div>
    @endforeach
@endif
</body>
</html>
