@php
    $pad = number_format((float) $size['padding'], 2, '.', '');
    $priceWidth = (int) ($size['price_width'] ?? 40);
    $barcodeWidth = 100 - $priceWidth;
@endphp
<table class="product-label {{ !empty($bordered) ? 'bordered' : '' }}"
       cellpadding="0" cellspacing="0"
       style="width:{{ $size['width'] }}mm; height:{{ $size['height'] }}mm; border-collapse:collapse; table-layout:fixed; background:#ffffff; color:#000000; font-family:dejavusans, sans-serif; font-size:{{ $size['desc_pt'] }}pt;">
    <tr>
        <td colspan="2" class="label-desc"
            style="padding:{{ $pad }}mm {{ $pad }}mm 0 {{ $pad }}mm; vertical-align:top; font-size:{{ $size['desc_pt'] }}pt; font-weight:bold; line-height:1.08; overflow:hidden;">
            {!! nl2br(e($label['descripcion'])) !!}
        </td>
    </tr>
    <tr>
        <td class="label-price"
            style="width:{{ $priceWidth }}%; padding:0 0 {{ $pad }}mm {{ $pad }}mm; vertical-align:bottom; font-size:{{ $size['price_pt'] }}pt; font-weight:bold; line-height:1; white-space:nowrap;">
            {{ $label['precio'] }}
        </td>
        <td class="label-barcode"
            style="width:{{ $barcodeWidth }}%; padding:0 {{ $pad }}mm {{ $pad }}mm 0; vertical-align:bottom; text-align:right;">
            @if(!empty($label['barcode_image']))
                <img src="{{ $label['barcode_image'] }}"
                     alt="{{ $label['barcode_text'] }}"
                     style="width:100%; height:{{ $size['barcode_height'] }}mm; display:block; margin:0;">
            @else
                <div style="width:100%; height:{{ $size['barcode_height'] }}mm; line-height:{{ $size['barcode_height'] }}mm; font-size:{{ $size['code_pt'] }}pt; color:#555555;">SIN CÓDIGO</div>
            @endif
            <div class="label-code"
                 style="font-size:{{ $size['code_pt'] }}pt; line-height:1; margin-top:0.2mm; text-align:center; white-space:nowrap;">
                {{ $label['barcode_text'] }}
            </div>
        </td>
    </tr>
</table>
