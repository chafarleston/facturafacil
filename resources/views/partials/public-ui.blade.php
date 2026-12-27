<style>
    :root {
        --ui-focus: #0b57d0;
        --ui-focus-offset: 3px;
        --ui-whatsapp: #0b7a3e;
        --ui-whatsapp-hover: #096330;
        --ui-whatsapp-border: rgba(255, 255, 255, .35);
        --ui-whatsapp-shadow: 0 6px 18px rgba(0, 0, 0, .24);
        --ui-surface: #ffffff;
        --ui-gallery-overlay: rgba(0, 0, 0, .68);
        --ui-shadow-support: rgba(0, 0, 0, .08);
        --ui-disabled-opacity: .6;
        --ui-placeholder: #5b6675;
    }

    /* Estado visible de foco para navegación con teclado (prioridad sobre Bootstrap). */
    :where(a, button, input, select, textarea, [tabindex]):focus-visible {
        outline: 3px solid var(--ui-focus) !important;
        outline-offset: var(--ui-focus-offset) !important;
        border-radius: 4px;
    }

    /* Respuesta táctil al pulsar controles. */
    :where(a, button, .btn, [role="button"], input[type="submit"], input[type="button"]):active {
        transform: translateY(1px);
        filter: brightness(.96);
    }

    .btn:hover,
    button:hover {
        filter: brightness(.96);
    }

    /* Controles deshabilitados legibles y no interactivos. */
    :where(button, input, select, textarea, .btn, [aria-disabled="true"]):disabled,
    :where(button, input, select, textarea, .btn)[aria-disabled="true"] {
        opacity: var(--ui-disabled-opacity);
        cursor: not-allowed;
        pointer-events: none;
    }

    /* Botón flotante de WhatsApp con contraste AA. */
    .wa-float {
        background: var(--ui-whatsapp) !important;
        color: var(--ui-surface) !important;
        border: 1px solid var(--ui-whatsapp-border);
        box-shadow: var(--ui-whatsapp-shadow);
    }

    .wa-float:hover {
        background: var(--ui-whatsapp-hover) !important;
        color: var(--ui-surface) !important;
    }

    input::placeholder,
    textarea::placeholder {
        color: var(--ui-placeholder);
        opacity: 1;
    }

    /* Cifras tabulares reutilizables. */
    .tabular-nums {
        font-variant-numeric: tabular-nums;
    }

    /* Contenedores y espaciado responsivo del sitio público. */
    .content-container {
        margin-inline: auto;
    }

    .section-heading-center {
        text-align: center;
    }

    .site-nav-spacing { margin-bottom: .5rem; }
    .site-rule-spacing { margin-left: auto; margin-right: auto; }
    .site-footer-cta { margin-top: 1rem; }

    @media (min-width: 992px) {
        .site-nav-spacing { margin-bottom: 0; }
        .site-rule-spacing { margin-left: 0; margin-right: 0; }
        .site-footer-cta { margin-top: 0; }
    }

    /* Cifras alineadas en precios, totales, contadores y teclado numérico. */
    :where(
        strong,
        table,
        .num,
        .editorial-num,
        .product-price,
        [class*="price"],
        [class*="total"],
        [class*="amount"],
        [class*="count"],
        .order-number,
        .kb-key,
        #modalQtyDisplay,
        .item-row span:last-child,
        .fs-3.fw-bold
    ) {
        font-variant-numeric: tabular-nums;
    }

    @media (prefers-reduced-motion: reduce) {
        *,
        *::before,
        *::after {
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: .01ms !important;
            scroll-behavior: auto !important;
        }
    }
</style>
