@if(!empty($web['address']))
{{-- El mapa se carga solo al hacer clic para evitar peticiones externas y errores si no hay internet. --}}
<div class="d-flex align-items-center justify-content-center h-100 text-center p-4"
     data-map-embed="{{ 'https://www.google.com/maps?q=' . urlencode($web['address']) . '&output=embed' }}"
     style="min-height:300px; background:linear-gradient(135deg,#f6f6fa,#eceef5);">
    <div>
        <i class="ph-duotone ph-map-pin" style="font-size:2.5rem; color:var(--primary,#e94560);"></i>
        <div class="small text-muted mt-2 mb-3">{{ $web['address'] }}</div>
        <button type="button" class="btn btn-sm js-load-map" style="background:var(--primary,#e94560); color:#fff; border:0;">
            Ver mapa
        </button>
    </div>
</div>
@endif
