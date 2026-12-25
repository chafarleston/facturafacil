@if($web['show_autopedido'] ?? true)
<a href="/autopedido" class="virtual-order-cta" aria-label="Pedir en línea">
    <i class="ph-duotone ph-shopping-bag"></i> Pedir en línea
</a>
<style>
    :root {
        --cta-text: {{ $web['cta_text'] ?? '#111827' }};
        --palette-cta-1: rgba(0,0,0,.25);
        --palette-cta-2: #e94560;
    }
    .virtual-order-cta {
        position: fixed; left: 20px; bottom: 22px; z-index: 1040;
        display: inline-flex; align-items: center; gap: 8px;
        background-color: var(--primary); color: var(--cta-text);
        padding: 14px 20px; border-radius: 30px; font-weight: 700;
        text-decoration: none; box-shadow: 0 8px 22px var(--palette-cta-1);
        transition: transform .2s, filter .2s;
    }
    .virtual-order-cta:hover { background-color: var(--primary); color: var(--cta-text); transform: translateY(-2px); filter: brightness(.94); }
    @media (max-width: 576px) {
        .virtual-order-cta { padding: 12px 16px; font-size: 14px; left: 14px; bottom: 16px; }
    }
</style>
@endif
