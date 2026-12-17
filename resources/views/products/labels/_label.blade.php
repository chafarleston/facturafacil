@php
    $pad = (float) $size['padding'];
    $priceWidth = (int) ($size['price_width'] ?? 40);
    $barcodeWidth = 100 - $priceWidth;
    $border = !empty($bordered) ? 0.2 : 0.0;
    $outerWidth = (float) $size['width'] - 2 * $border;
    $outerHeight = (float) $size['height'] - 2 * $border;
    $contentWidth = max(1.0, $outerWidth - 2 * $pad);
    $contentHeight = max(1.0, $outerHeight - 2 * $pad);
    $codeHeight = (float) $size['code_pt'] * 0.352778;
    $bottomHeight = (float) $size['barcode_height'] + $codeHeight + 0.4;
    $descHeight = max(1.5, $contentHeight - $bottomHeight);
    $barcodeCellWidth = $contentWidth * $barcodeWidth / 100;
    $priceCellWidth = $contentWidth * $priceWidth / 100;
    $mm = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.') . 'mm';
    $extraText = $label['texto_extra'] ?? '';
@endphp
{{-- Etiqueta con dimensiones explícitas en divs: mPDF no respeta height en tablas. --}}
<div class="product-label {{ !empty($bordered) ? 'bordered' : '' }}"
     style="width:{{ $mm($outerWidth) }}; height:{{ $mm($outerHeight) }}; background:#ffffff; color:#000000; overflow:hidden; {{ !empty($bordered) ? 'border:0.2mm solid #b7b7b7;' : '' }} font-family:dejavusans, sans-serif;">
    <div class="label-inner"
         style="width:{{ $mm($contentWidth) }}; height:{{ $mm($contentHeight) }}; padding:{{ $mm($pad) }}; overflow:hidden;">
        <div class="label-desc"
             style="width:{{ $mm($contentWidth) }}; height:{{ $mm($descHeight) }}; font-size:{{ $size['desc_pt'] }}pt; font-weight:bold; line-height:1.08; overflow:hidden;">
            <div class="label-desc-main">{!! nl2br(e($label['descripcion'])) !!}</div>
            @if($extraText !== '')
                <div class="label-extra"
                     style="font-size:{{ $size['extra_pt'] ?? 0 }}pt; font-weight:normal; line-height:1.12; margin-top:0.2mm; overflow:hidden; white-space:nowrap;">
                    {{ $extraText }}
                </div>
            @endif
        </div>
        <table class="label-bottom" cellpadding="0" cellspacing="0"
               style="width:{{ $mm($contentWidth) }}; border-collapse:collapse; table-layout:fixed; margin:0; padding:0;">
            <tr>
                <td class="label-price"
                    style="width:{{ $mm($priceCellWidth) }}; padding:0; border:0; vertical-align:bottom; font-size:{{ $size['price_pt'] }}pt; font-weight:bold; line-height:1; white-space:nowrap;">
                    {{ $label['precio'] }}
                </td>
                <td class="label-barcode"
                    style="width:{{ $mm($barcodeCellWidth) }}; padding:0; border:0; vertical-align:bottom; text-align:right;">
                    @if(!empty($label['barcode_image']))
                        <img src="{{ $label['barcode_image'] }}"
                             alt="{{ $label['barcode_text'] }}"
                             style="width:{{ $mm($barcodeCellWidth) }}; height:{{ $mm($size['barcode_height']) }}; display:block; margin:0;">
                    @else
                        <div style="width:{{ $mm($barcodeCellWidth) }}; height:{{ $mm($size['barcode_height']) }}; line-height:{{ $mm($size['barcode_height']) }}; font-size:{{ $size['code_pt'] }}pt; color:#555555;">SIN CÓDIGO</div>
                    @endif
                    <div class="label-code"
                         style="font-size:{{ $size['code_pt'] }}pt; line-height:1; margin-top:0.2mm; text-align:center; white-space:nowrap;">
                        {{ $label['barcode_text'] }}
                    </div>
                </td>
            </tr>
        </table>
    </div>
</div>
