<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Etiquetas de productos</title>
    <style>
        @page { margin: 0; }
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #000000;
            font-family: dejavusans, sans-serif;
        }
        .product-label {
            box-sizing: border-box;
            overflow: hidden;
        }
        .product-label.bordered {
            border: 0.2mm solid #b7b7b7;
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
            border-collapse: collapse;
            margin: 0 auto;
            page-break-inside: avoid;
        }
        .a4-cell {
            padding: 0;
            vertical-align: top;
        }
    </style>
</head>
<body>
@if($mode === \App\Services\ProductLabelService::MODE_A4)
    @php
        $gridWidth = $cols * $size['width'] + max(0, $cols - 1) * $a4Gap;
    @endphp
    @foreach($rows as $rowIndex => $row)
        <table class="a4-row" align="center"
               style="width:{{ $gridWidth }}mm; margin-bottom:{{ $rowIndex < count($rows) - 1 ? $a4Gap : 0 }}mm;">
            <tr>
                @for($i = 0; $i < $cols; $i++)
                    <td class="a4-cell"
                        style="width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm; padding:0;">
                        @if(isset($row[$i]))
                            @include('products.labels._label', [
                                'label' => $row[$i],
                                'size' => $size,
                                'bordered' => true,
                                'mode' => $mode,
                            ])
                        @endif
                    </td>
                    @if($i < $cols - 1)
                        <td style="width:{{ $a4Gap }}mm; padding:0;"></td>
                    @endif
                @endfor
            </tr>
        </table>
    @endforeach
@elseif($mode === \App\Services\ProductLabelService::MODE_ROLL_2)
    @foreach($rows as $rowIndex => $row)
        <div class="roll-page" @if($rowIndex < count($rows) - 1) style="page-break-after: always;" @endif>
            <table cellpadding="0" cellspacing="0"
                   style="width:{{ \App\Services\ProductLabelService::ROLL_2_WIDTH_MM }}mm; height:{{ $size['height'] }}mm; border-collapse:collapse; table-layout:fixed;">
                <tr>
                    <td style="width:{{ $rollMargin }}mm; padding:0;"></td>
                    <td style="width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm; padding:0; vertical-align:top;">
                        @include('products.labels._label', [
                            'label' => $row[0],
                            'size' => $size,
                            'bordered' => false,
                            'mode' => $mode,
                        ])
                    </td>
                    <td style="width:{{ $gap }}mm; padding:0;"></td>
                    <td style="width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm; padding:0; vertical-align:top;">
                        @if(isset($row[1]))
                            @include('products.labels._label', [
                                'label' => $row[1],
                                'size' => $size,
                                'bordered' => false,
                                'mode' => $mode,
                            ])
                        @endif
                    </td>
                    <td style="width:{{ max(0, \App\Services\ProductLabelService::ROLL_2_WIDTH_MM - 2 * $rollMargin - 2 * $size['width'] - $gap) }}mm; padding:0;"></td>
                </tr>
            </table>
        </div>
    @endforeach
@else
    @foreach($rows as $rowIndex => $row)
        <div class="roll-page" @if($rowIndex < count($rows) - 1) style="page-break-after: always;" @endif>
            <table cellpadding="0" cellspacing="0"
                   style="width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm; border-collapse:collapse; table-layout:fixed;">
                <tr>
                    <td style="width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm; padding:0; vertical-align:top;">
                        @include('products.labels._label', [
                            'label' => $row[0],
                            'size' => $size,
                            'bordered' => false,
                            'mode' => $mode,
                        ])
                    </td>
                </tr>
            </table>
        </div>
    @endforeach
@endif
</body>
</html>
