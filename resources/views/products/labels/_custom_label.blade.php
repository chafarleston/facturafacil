@php
    $mm = fn ($value) => rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.') . 'mm';
    $extraVisible = !empty($layout['extra']['visible']) && ($label['extra_custom'] ?? '') !== '';
    $barcode = $layout['codigo'];
    $codeHeight = (float) $barcode['font_size'] * 0.352778 * 1.1;
    $barcodeImageHeight = max(1.0, (float) $barcode['h'] - $codeHeight);
@endphp
@if($mode === \App\Services\ProductLabelService::MODE_A4)
    {{-- Guía de corte para hoja A4. --}}
    <div style="position:absolute; left:{{ $mm($offsetX) }}; top:{{ $mm($offsetY) }}; width:{{ $mm($size['width']) }}; height:{{ $mm($size['height']) }}; border:0.2mm solid #b7b7b7;"></div>
@endif

@if(!empty($layout['descripcion']['visible']))
    @php $el = $layout['descripcion']; @endphp
    <div style="position:absolute; left:{{ $mm($offsetX + $el['x']) }}; top:{{ $mm($offsetY + $el['y']) }}; width:{{ $mm($el['w']) }}; height:{{ $mm($el['h']) }}; font-size:{{ $el['font_size'] }}pt; font-weight:{{ !empty($el['bold']) ? 'bold' : 'normal' }}; text-align:{{ $el['align'] }}; line-height:1.08; overflow:hidden;">
        {!! nl2br(e($label['descripcion_custom'] ?? $label['descripcion'])) !!}
    </div>
@endif

@if(!empty($layout['precio']['visible']))
    @php $el = $layout['precio']; @endphp
    <div style="position:absolute; left:{{ $mm($offsetX + $el['x']) }}; top:{{ $mm($offsetY + $el['y']) }}; width:{{ $mm($el['w']) }}; height:{{ $mm($el['h']) }}; font-size:{{ $el['font_size'] }}pt; font-weight:{{ !empty($el['bold']) ? 'bold' : 'normal' }}; text-align:{{ $el['align'] }}; line-height:1; white-space:nowrap; overflow:hidden;">
        {{ $label['precio_custom'] ?? $label['precio'] }}
    </div>
@endif

@if($extraVisible)
    @php $el = $layout['extra']; @endphp
    <div style="position:absolute; left:{{ $mm($offsetX + $el['x']) }}; top:{{ $mm($offsetY + $el['y']) }}; width:{{ $mm($el['w']) }}; height:{{ $mm($el['h']) }}; font-size:{{ $el['font_size'] }}pt; font-weight:{{ !empty($el['bold']) ? 'bold' : 'normal' }}; text-align:{{ $el['align'] }}; line-height:1.08; overflow:hidden;">
        {!! nl2br(e($label['extra_custom'])) !!}
    </div>
@endif

@if(!empty($barcode['visible']))
    <div style="position:absolute; left:{{ $mm($offsetX + $barcode['x']) }}; top:{{ $mm($offsetY + $barcode['y']) }}; width:{{ $mm($barcode['w']) }}; height:{{ $mm($barcode['h']) }}; text-align:{{ $barcode['align'] }}; overflow:hidden;">
        @if(!empty($label['barcode_image']))
            <img src="{{ $label['barcode_image'] }}" alt="{{ $label['barcode_text'] }}"
                 style="width:{{ $mm($barcode['w']) }}; height:{{ $mm($barcodeImageHeight) }}; display:block; margin:0;">
        @else
            <div style="width:{{ $mm($barcode['w']) }}; height:{{ $mm($barcodeImageHeight) }}; line-height:{{ $mm($barcodeImageHeight) }}; font-size:{{ $barcode['font_size'] }}pt; color:#555555;">SIN CÓDIGO</div>
        @endif
        <div style="width:100%; font-size:{{ $barcode['font_size'] }}pt; line-height:1.1; margin-top:0.2mm; text-align:{{ $barcode['align'] }}; white-space:nowrap; overflow:hidden;">
            {{ $label['barcode_text_custom'] ?? $label['barcode_text'] }}
        </div>
    </div>
@endif
