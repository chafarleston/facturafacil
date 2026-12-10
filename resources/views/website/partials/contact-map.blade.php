@if(!empty($web['address']))
{{-- Mapa visible; se carga de forma diferida al llegar a la sección de contacto. --}}
<iframe src="https://www.google.com/maps?q={{ urlencode($web['address']) }}&output=embed"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"
        title="Ubicación"></iframe>
@endif
