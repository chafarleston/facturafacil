@php
    $virtualMenus = $virtualMenus ?? [];
    $virtualSeconds = $virtualSeconds ?? [];
    $virtualRecommended = $virtualRecommended ?? [];
    $virtualMenuImage = $virtualMenuImage ?? null;
    $virtualMenuImageOnly = $virtualMenuImageOnly ?? false;
    $virtualTheme = $web['template'] ?? 'modern';
    $virtualPrimary = $web['primary_color'] ?: '#e94560';
    $virtualSecondary = $web['secondary_color'] ?: '#3a1c4a';
    $virtualFont = $web['font'] ?: 'Poppins';
@endphp

@if(count($virtualMenus) || count($virtualSeconds) || count($virtualRecommended) || !empty($virtualMenuImage))
<section id="menu-virtual" class="vm-section" data-vm-theme="{{ $virtualTheme }}" style="--vm-primary: var(--primary); --vm-secondary: var(--secondary); --vm-font: '{{ $virtualFont }}', sans-serif;">
    <style>
        /* Paleta local: valores únicos referenciados por los tokens del menú virtual. */
        :root {
            --palette-vm-1: #fafafc;
            --palette-vm-2: #f7f8fa;
            --palette-vm-3: #1d1e2c;
            --palette-vm-4: #6b7280;
            --palette-vm-5: #e5e7eb;
            --palette-vm-6: rgba(20, 25, 40, .06);
            --palette-vm-7: #f8f5ef;
            --palette-vm-8: #faf7f1;
            --palette-vm-9: #241f19;
            --palette-vm-10: #7b7164;
            --palette-vm-11: #e7dfd2;
            --palette-vm-12: rgba(60, 45, 20, .05);
            --palette-vm-13: #fafafa;
            --palette-vm-14: #111111;
            --palette-vm-15: #666666;
            --palette-vm-16: #e5e5e5;
            --palette-vm-17: #f3ede2;
            --palette-vm-18: #fbf7f0;
            --palette-vm-19: #2f2a22;
            --palette-vm-20: #7b6f5e;
            --palette-vm-21: #d8cdbc;
            --palette-vm-22: rgba(60, 45, 20, .06);
            --palette-vm-23: #0b0d12;
            --palette-vm-24: #151923;
            --palette-vm-25: #11151e;
            --palette-vm-26: #e9e9f2;
            --palette-vm-27: #9aa3b2;
            --palette-vm-28: #242a38;
            --palette-vm-29: rgba(0, 0, 0, .28);
            --palette-vm-30: #fffaf2;
            --palette-vm-31: #fff4e6;
            --palette-vm-32: #12332e;
            --palette-vm-33: #6b7f7a;
            --palette-vm-34: #f0e2cc;
            --palette-vm-35: rgba(255, 122, 89, .10);
            --palette-vm-36: #fff8ee;
            --palette-vm-37: #fffdf8;
            --palette-vm-38: #fff0d8;
            --palette-vm-39: #3f1710;
            --palette-vm-40: #8a5a45;
            --palette-vm-41: #e6c9a0;
            --palette-vm-42: rgba(139, 0, 0, .10);
        }

        #menu-virtual.vm-section {
            --vm-bg: var(--palette-vm-1);
            --vm-surface: var(--ui-surface);
            --vm-surface-2: var(--palette-vm-2);
            --vm-text: var(--palette-vm-3);
            --vm-muted: var(--palette-vm-4);
            --vm-border: var(--palette-vm-5);
            --vm-radius: 18px;
            --vm-radius-sm: 10px;
            --vm-shadow: 0 10px 30px var(--palette-vm-6);
            position: relative;
            padding: 70px 0;
            background: var(--vm-bg);
            color: var(--vm-text);
            font-family: var(--vm-font);
            scroll-margin-top: 80px;
        }

        .vm-section::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--vm-primary), var(--vm-secondary));
        }

        .vm-section[data-vm-theme="elegant"] {
            --vm-bg: var(--palette-vm-7);
            --vm-surface-2: var(--palette-vm-8);
            --vm-text: var(--palette-vm-9);
            --vm-muted: var(--palette-vm-10);
            --vm-border: var(--palette-vm-11);
            --vm-radius: 3px;
            --vm-radius-sm: 2px;
            --vm-shadow: 0 8px 20px var(--palette-vm-12);
        }

        .vm-section[data-vm-theme="minimal"] {
            --vm-bg: var(--ui-surface);
            --vm-surface-2: var(--palette-vm-13);
            --vm-text: var(--palette-vm-14);
            --vm-muted: var(--palette-vm-15);
            --vm-border: var(--palette-vm-16);
            --vm-radius: 0;
            --vm-radius-sm: 0;
            --vm-shadow: none;
        }

        .vm-section[data-vm-theme="classic"] {
            --vm-bg: var(--palette-vm-17);
            --vm-surface-2: var(--palette-vm-18);
            --vm-text: var(--palette-vm-19);
            --vm-muted: var(--palette-vm-20);
            --vm-border: var(--palette-vm-21);
            --vm-radius: 0;
            --vm-radius-sm: 0;
            --vm-shadow: 0 8px 20px var(--palette-vm-22);
        }

        .vm-section[data-vm-theme="dark"] {
            --vm-bg: var(--palette-vm-23);
            --vm-surface: var(--palette-vm-24);
            --vm-surface-2: var(--palette-vm-25);
            --vm-text: var(--palette-vm-26);
            --vm-muted: var(--palette-vm-27);
            --vm-border: var(--palette-vm-28);
            --vm-radius: 18px;
            --vm-radius-sm: 12px;
            --vm-shadow: 0 14px 36px var(--palette-vm-29);
        }

        .vm-section[data-vm-theme="tropical"] {
            --vm-bg: var(--palette-vm-30);
            --vm-surface-2: var(--palette-vm-31);
            --vm-text: var(--palette-vm-32);
            --vm-muted: var(--palette-vm-33);
            --vm-border: var(--palette-vm-34);
            --vm-radius: 24px;
            --vm-radius-sm: 16px;
            --vm-shadow: 0 10px 26px var(--palette-vm-35);
        }

        .vm-section[data-vm-theme="chifa"] {
            --vm-bg: var(--palette-vm-36);
            --vm-surface: var(--palette-vm-37);
            --vm-surface-2: var(--palette-vm-38);
            --vm-text: var(--palette-vm-39);
            --vm-muted: var(--palette-vm-40);
            --vm-border: var(--palette-vm-41);
            --vm-radius: 8px;
            --vm-radius-sm: 6px;
            --vm-shadow: 0 10px 26px var(--palette-vm-42);
        }

        .vm-head {
            max-width: 680px;
            margin: 0 auto 28px;
            text-align: center;
        }

        .vm-eyebrow {
            margin-bottom: 6px;
            background-color: var(--vm-bg); color: var(--vm-primary);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        .vm-title {
            margin: 0;
            background-color: var(--vm-bg); color: var(--vm-text);
            font-size: clamp(1.7rem, 3vw, 2.5rem);
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -.02em;
        }

        .vm-subtitle {
            max-width: 560px;
            margin: 10px auto 0;
            background-color: var(--vm-bg); color: var(--vm-muted);
            font-size: 14px;
            line-height: 1.6;
        }

        .vm-subhead {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 26px 0 12px;
        }

        .vm-subhead:first-of-type {
            margin-top: 0;
        }

        .vm-subhead h3 {
            margin: 0;
            background-color: var(--vm-bg); color: var(--vm-text);
            font-size: 18px;
            font-weight: 800;
        }

        .vm-subhead span {
            flex-shrink: 0;
            padding: 5px 10px;
            border: 1px solid var(--vm-border);
            border-radius: 999px;
            background: var(--vm-surface);
            color: var(--vm-muted);
            font-size: 11px;
            font-weight: 700;
        }

        .vm-menu-image {
            margin: 0 auto 26px;
            padding: 14px;
            border: 1px solid var(--vm-border);
            border-radius: var(--vm-radius);
            background: var(--vm-surface);
            box-shadow: var(--vm-shadow);
            text-align: center;
        }

        .vm-menu-image img {
            display: block;
            width: 100%;
            max-width: 760px;
            height: auto;
            margin: 0 auto;
            border-radius: var(--vm-radius-sm);
        }

        .vm-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .vm-card {
            display: flex;
            flex-direction: column;
            overflow: hidden;
            border: 1px solid var(--vm-border);
            border-radius: var(--vm-radius);
            background: var(--vm-surface);
            box-shadow: var(--vm-shadow);
        }

        .vm-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 12px 16px;
            border-bottom: 1px solid var(--vm-border);
            background: var(--vm-surface-2);
        }

        .vm-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 28px;
            padding: 5px 12px;
            border-radius: 999px;
            background: var(--vm-primary);
            color: var(--ui-surface);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .6px;
            text-transform: uppercase;
        }

        .vm-card-body {
            display: flex;
            flex: 1;
            flex-direction: column;
            gap: 12px;
            padding: 16px;
        }

        .vm-item {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .vm-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            border: 1px solid var(--vm-border);
            border-radius: var(--vm-radius-sm);
            background: var(--vm-surface-2);
            color: var(--vm-primary);
            font-size: 18px;
        }

        .vm-item-body { min-width: 0; }

        .vm-role {
            display: block;
            margin-bottom: 2px;
            background-color: var(--vm-surface); color: var(--vm-primary);
            font-size: 9px;
            font-weight: 800;
            letter-spacing: 1.5px;
            text-transform: uppercase;
        }

        .vm-name {
            background-color: var(--vm-surface); color: var(--vm-text);
            font-size: 16px;
            font-weight: 700;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }

        .vm-card-foot {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 13px 16px;
            border-top: 1px solid var(--vm-border);
            background: var(--vm-surface-2);
        }

        .vm-card-foot span {
            background-color: var(--vm-surface); color: var(--vm-muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .3px;
            text-transform: uppercase;
        }

        .vm-card-foot strong {
            background-color: var(--vm-surface); color: var(--vm-primary);
            font-size: 19px;
            font-weight: 800;
            white-space: nowrap;
        }

        @media (min-width: 768px) {
            .vm-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }

        @media (min-width: 1080px) {
            .vm-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 575px) {
            #menu-virtual.vm-section { padding: 50px 0; }
            .vm-title { font-size: 1.7rem; }
            .vm-subhead h3 { font-size: 16px; }
            .vm-card-head,
            .vm-card-foot { padding-left: 14px; padding-right: 14px; }
            .vm-card-body { padding: 14px; }
            .vm-icon { width: 42px; height: 42px; font-size: 16px; }
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
        }
    </style>

    <div class="container">
        <div class="vm-head">
            <div class="vm-eyebrow">Menú Virtual</div>
            <h2 class="vm-title">Nuestros menús</h2>
            <p class="vm-subtitle">Consulta nuestros menús, entradas y recomendaciones disponibles.</p>
        </div>

        @php
            $showVirtualText = empty($virtualMenuImage) || empty($virtualMenuImageOnly);
        @endphp

        @if(!empty($virtualMenuImage))
            <div class="vm-menu-image">
                <img src="{{ $virtualMenuImage }}" alt="Menú de {{ $web['company_name'] ?? '' }}">
            </div>
        @endif

        @if($showVirtualText)
        @if(count($virtualMenus))
            <div class="vm-subhead">
                <h3>Menús</h3>
                <span>{{ count($virtualMenus) }} {{ count($virtualMenus) === 1 ? 'opción' : 'opciones' }}</span>
            </div>
            <div class="vm-grid">
                @foreach($virtualMenus as $menu)
                    <article class="vm-card">
                        <div class="vm-card-head">
                            <span class="vm-number">Menú {{ $menu['number'] }}</span>
                        </div>
                        <div class="vm-card-body">
                            <div class="vm-item">
                                <span class="vm-icon"><i class="ph-duotone ph-fork-knife"></i></span>
                                <div class="vm-item-body">
                                    <span class="vm-role">Menú</span>
                                    <div class="vm-name">{{ $menu['main_name'] }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="vm-card-foot">
                            <span>Precio del menú</span>
                            <strong>S/ {{ number_format($menu['price'], 2) }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if(count($virtualSeconds))
            <div class="vm-subhead">
                <h3>Entrada</h3>
                <span>{{ count($virtualSeconds) }} {{ count($virtualSeconds) === 1 ? 'opción' : 'opciones' }}</span>
            </div>
            <div class="vm-grid">
                @foreach($virtualSeconds as $second)
                    <article class="vm-card">
                        <div class="vm-card-head">
                            <span class="vm-number">Entrada {{ $second['number'] }}</span>
                        </div>
                        <div class="vm-card-body">
                            <div class="vm-item">
                                <span class="vm-icon"><i class="ph-duotone ph-bowl-food"></i></span>
                                <div class="vm-item-body">
                                    <span class="vm-role">Entrada</span>
                                    <div class="vm-name">{{ $second['name'] }}</div>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if(count($virtualRecommended))
            <div class="vm-subhead">
                <h3>Menú Recomendación</h3>
                <span>{{ count($virtualRecommended) }} {{ count($virtualRecommended) === 1 ? 'opción' : 'opciones' }}</span>
            </div>
            <div class="vm-grid">
                @foreach($virtualRecommended as $item)
                    <article class="vm-card">
                        <div class="vm-card-head">
                            <span class="vm-number">Recomendación {{ $item['number'] }}</span>
                        </div>
                        <div class="vm-card-body">
                            <div class="vm-item">
                                <span class="vm-icon"><i class="ph-duotone ph-star"></i></span>
                                <div class="vm-item-body">
                                    <span class="vm-role">Recomendación</span>
                                    <div class="vm-name">{{ $item['name'] }}</div>
                                </div>
                            </div>
                        </div>
                        <div class="vm-card-foot">
                            <span>Precio recomendado</span>
                            <strong>S/ {{ number_format($item['price'], 2) }}</strong>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
        @endif
    </div>
</section>
@endif
