@php
    $font = $web['font'] ?: 'Poppins';
    $waNumber = preg_replace('/\D+/', '', $web['whatsapp'] ?? '');
    $brandName = $company->nombre_comercial ?: $company->razon_social;
    $heroImg = $web['hero_image'] ? asset('storage/' . $web['hero_image']) : null;
    $aboutImg = $web['about_image'] ? asset('storage/' . $web['about_image']) : null;
    $galleryImgs = $gallery->pluck('imagen_url')->filter()->take(4)->values();
    $heroInline = $heroImg
        ? "background-image: linear-gradient(135deg, rgba(10,10,20,.62), rgba(10,10,20,.62)), url('{$heroImg}');"
        : '';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    @include('website.partials.head-assets')

    <style>
        /* Paleta local: valores únicos referenciados por los tokens del tema. */
        :root {
            --palette-shell-1: #11131b;
            --palette-shell-2: #c9ccd8;
            --palette-shell-3: rgba(255,255,255,.1);
            --palette-shell-4: rgba(0,0,0,.28);
            --palette-shell-5: rgba(20,25,40,.16);
            --palette-shell-6: rgba(0,0,0,.12);
            --palette-shell-7: rgba(0,0,0,.34);
            --palette-shell-8: rgba(255,255,255,.8);
            --palette-shell-9: rgba(0,0,0,.14);
            --palette-shell-10: rgba(0,0,0,.36);
            --palette-shell-11: rgba(0,0,0,.55);
            --palette-shell-12: rgba(0,0,0,.05);
            --palette-shell-13: rgba(8,10,18,.35);
            --palette-shell-14: rgba(8,10,18,.72);
            --palette-shell-15: rgba(255,255,255,.9);
            --palette-shell-16: rgba(255,255,255,.85);
            --palette-shell-17: #f6f6fa;
            --palette-shell-18: #eceef5;
            --palette-shell-19: #a3a6b4;
        }

        @include('partials.web-theme-vars')
        body.site {
            --ink: var(--text);
            --paper: var(--bg);
            --soft: var(--surface-2);
            --line: var(--border);
            background: var(--bg);
            color: var(--text);
            overflow-x: hidden;
        }
        * { font-family: '{{ $font }}', 'Poppins Fallback', sans-serif; }
        html { scroll-behavior: smooth; }
        section { scroll-margin-top: 84px; }
        a { color: inherit; }
        .site-nav { background: var(--surface); backdrop-filter: blur(10px); border-bottom: 1px solid var(--border); }
        .site-nav .navbar-brand img { height: 44px; width: auto; margin-right: 10px; }
        .site-nav .nav-link { color: var(--text); font-weight: 400; }
        .site-nav .nav-link:hover { color: var(--primary); }
        .btn-brand { background: var(--primary); border: 2px solid var(--primary); color: var(--ui-surface); font-weight: 700; border-radius: 999px; }
        .btn-brand:hover { color: var(--ui-surface); filter: brightness(.93); }
        .btn-ghost { border: 2px solid var(--primary); color: var(--primary); font-weight: 700; border-radius: 999px; }
        .btn-ghost:hover { background: var(--primary); color: var(--ui-surface); }
        .btn-light-soft { background: var(--surface); border: 1px solid var(--border); border-radius: 999px; font-weight: 700; }
        .eyebrow { color: var(--primary); font-size: .78rem; font-weight: 800; letter-spacing: 2.4px; text-transform: uppercase; }
        .display { font-weight: 800; line-height: 1.05; letter-spacing: -.02em; font-size: clamp(2.2rem, 5vw, 4rem); }
        .section { padding: 72px 0; }
        .section-head { max-width: 680px; }
        .section-head.center { margin: 0 auto; text-align: center; }
        .section-title { font-weight: 800; font-size: clamp(1.6rem, 3vw, 2.4rem); letter-spacing: -.02em; }
        .section-sub { color: var(--muted); font-size: 1.02rem; line-height: 1.7; }
        .card-shape { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; height: 100%; box-shadow: var(--shadow-sm); }
        .product-item.reveal, .gallery-item.reveal, .feature-item.reveal { opacity: 0; transform: translateY(24px); transition: opacity .6s ease, transform .6s ease; }
        .reveal.visible { opacity: 1 !important; transform: none !important; }
        .product-media { background: var(--soft); }
        .product-media img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .product-media .placeholder { display: flex; align-items: center; justify-content: center; height: 100%; min-height: 180px; color: var(--muted); font-size: 2.4rem; background: linear-gradient(135deg,var(--surface-2),var(--border)); }
        .product-cat { font-size: .7rem; font-weight: 800; letter-spacing: 1.5px; text-transform: uppercase; color: var(--primary); }
        .product-name { font-weight: 700; line-height: 1.3; }
        .product-price { color: var(--primary); font-weight: 800; font-size: 1.15rem; }
        .filter-btn { border: 1px solid var(--border); background: var(--surface); color: var(--text); border-radius: 999px; padding: 7px 16px; font-size: .9rem; margin: 0 6px 8px 0; font-weight: 400; }
        .filter-btn.active, .filter-btn:hover { background: var(--primary); border-color: var(--primary); color: var(--ui-surface); }
        .gallery-item { border-radius: 16px; overflow: hidden; cursor: pointer; position: relative; background: var(--surface-2); }
        .gallery-item img { width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
        .gallery-item:hover img { transform: scale(1.06); }
        .gallery-item::after { content: '\f00e'; font-family: 'Font Awesome 6 Free'; font-weight: 800; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: var(--ui-surface); font-size: 1.5rem; background: var(--ui-gallery-overlay); opacity: 0; transition: opacity .25s; }
        .gallery-item:hover::after { opacity: 1; }
        .contact-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 26px; height: 100%; box-shadow: var(--shadow-sm); }
        .contact-card i { color: var(--primary); width: 28px; font-size: 1.15rem; }
        .contact-card a { text-decoration: none; }
        .contact-card a:hover { color: var(--primary); }
        .map-wrap { border-radius: var(--radius); overflow: hidden; min-height: 300px; border: 1px solid var(--border); }
        .map-wrap iframe { width: 100%; height: 100%; min-height: 300px; border: 0; }
        footer.site-footer { background: var(--palette-shell-1); color: var(--palette-shell-2); }
        footer.site-footer h6 { color: var(--ui-surface); background-color: var(--palette-shell-1); }
        .footer-brand { color: var(--ui-surface); background-color: var(--palette-shell-1); }
        footer.site-footer a { color: var(--palette-shell-2); text-decoration: none; }
        footer.site-footer a:hover { color: var(--ui-surface); }
        .social-link { width: 38px; height: 38px; border-radius: 50%; background: var(--palette-shell-3); display: inline-flex; align-items: center; justify-content: center; }
        .wa-float { position: fixed; right: 20px; bottom: 22px; z-index: 1040; width: 56px; height: 56px; border-radius: 50%; background: var(--ui-whatsapp); color: var(--ui-surface); font-size: 28px; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 22px var(--palette-shell-4); }
        .wa-float:hover { background: var(--ui-whatsapp-hover); color: var(--ui-surface); transform: scale(1.06); }
        .to-top { position: fixed; right: 24px; bottom: 90px; z-index: 1039; width: 42px; height: 42px; border-radius: 50%; border: none; background: var(--primary); color: var(--ui-surface); display: none; }
        .to-top.show { display: block; }
        .feature-grid { display: grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap: 18px; }
        .product-grid { display: grid; gap: 18px; }
        .gallery-grid { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 14px; }
        .layout-hero-full .product-grid { grid-template-columns: repeat(4, minmax(0,1fr)); }
        .layout-hero-full .gallery-grid { grid-template-columns: repeat(4, minmax(0,1fr)); }
        .layout-bento .gallery-grid { grid-template-columns: repeat(12, 1fr); }
        .layout-bento .gallery-grid .gallery-item:nth-child(5n+1) { grid-column: span 5; }
        .layout-bento .gallery-grid .gallery-item:nth-child(5n+2),
        .layout-bento .gallery-grid .gallery-item:nth-child(5n+3) { grid-column: span 3; }
        .layout-bento .gallery-grid .gallery-item:nth-child(5n+4),
        .layout-bento .gallery-grid .gallery-item:nth-child(5n+5) { grid-column: span 4; }
        .layout-split .gallery-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
        .layout-editorial .gallery-grid { grid-template-columns: repeat(12, 1fr); }
        .layout-editorial .gallery-grid .gallery-item:nth-child(5n+1) { grid-column: span 7; }
        .layout-editorial .gallery-grid .gallery-item:nth-child(5n+2) { grid-column: span 5; }
        .layout-editorial .gallery-grid .gallery-item:nth-child(5n+3),
        .layout-editorial .gallery-grid .gallery-item:nth-child(5n+4),
        .layout-editorial .gallery-grid .gallery-item:nth-child(5n+5) { grid-column: span 4; }
        .feature-item { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 26px; height: 100%; }
        .feature-icon { width: 58px; height: 58px; border-radius: 16px; display: flex; align-items: center; justify-content: center; color: var(--ui-surface); font-size: 1.4rem; background-color: var(--primary); background-image: linear-gradient(135deg, var(--primary), var(--secondary)); margin-bottom: 16px; }
        .about-grid { display: grid; grid-template-columns: 1fr 1.1fr; gap: 46px; align-items: center; }
        .about-media img { width: 100%; border-radius: var(--radius); object-fit: cover; box-shadow: 0 22px 54px var(--palette-shell-5), 0 1px 2px var(--ui-shadow-support); }
        .about-copy { white-space: pre-line; color: var(--text); line-height: 1.9; }

        /* ===== Bento grid ===== */
        .layout-bento .bento-hero { display: grid; grid-template-columns: repeat(12, 1fr); gap: 16px; padding: 34px 0 10px; }
        .layout-bento .bento-tile { border-radius: 26px; padding: 28px; background: var(--surface); border: 1px solid var(--border); box-shadow: var(--shadow-sm); }
        .layout-bento .bento-main { grid-column: span 7; display: flex; flex-direction: column; justify-content: center; min-height: 300px; }
        .layout-bento .bento-visual { grid-column: span 5; min-height: 300px; background-size: cover; background-position: center; position: relative; padding: 0; overflow: hidden; }
        .layout-bento .bento-visual::after { content: ''; position: absolute; inset: 0; background: linear-gradient(140deg, var(--palette-shell-6), var(--palette-shell-7)); }
        .layout-bento .bento-visual .tag { position: absolute; z-index: 1; left: 18px; bottom: 18px; background: var(--surface); color: var(--text); border-radius: 999px; padding: 8px 14px; font-weight: 700; font-size: .82rem; }
        .layout-bento .bento-stat { grid-column: span 2; text-align: center; display: flex; flex-direction: column; justify-content: center; }
        .layout-bento .bento-stat strong { font-size: 2rem; font-weight: 800; color: var(--primary); }
        .layout-bento .bento-stat span { font-size: .74rem; text-transform: uppercase; letter-spacing: 1.5px; color: var(--muted); font-weight: 700; }
        .layout-bento .bento-note { grid-column: span 4; background-color: var(--primary); background-image: linear-gradient(135deg, var(--primary), var(--secondary)); color: var(--ui-surface); display: flex; flex-direction: column; justify-content: center; }
        .layout-bento .bento-note .eyebrow { color: var(--palette-shell-8); }
        .layout-bento .grid-bento { display: grid; grid-template-columns: repeat(12, 1fr); gap: 16px; }
        .layout-bento .grid-bento .product-item:nth-child(7n+1) { grid-column: span 6; }
        .layout-bento .grid-bento .product-item:nth-child(7n+2),
        .layout-bento .grid-bento .product-item:nth-child(7n+3) { grid-column: span 3; }
        .layout-bento .grid-bento .product-item:nth-child(7n+4),
        .layout-bento .grid-bento .product-item:nth-child(7n+5),
        .layout-bento .grid-bento .product-item:nth-child(7n+6),
        .layout-bento .grid-bento .product-item:nth-child(7n+7) { grid-column: span 3; }
        .layout-bento .grid-bento .product-item:nth-child(7n+1) .product-media { min-height: 260px; }

        /* ===== Split screen ===== */
        .layout-split .hero-split { display: grid; grid-template-columns: 1fr 1fr; min-height: 84vh; }
        .layout-split .split-copy { display: flex; align-items: center; padding: 70px 0; background: var(--soft); }
        .layout-split .split-copy .inner { padding: 0 clamp(20px, 5vw, 70px); }
        .layout-split .split-visual { position: relative; background-size: cover; background-position: center; min-height: 420px; }
        .layout-split .split-visual::after { content: ''; position: absolute; inset: 0; background: linear-gradient(135deg, var(--palette-shell-9), var(--palette-shell-10)); }
        .layout-split .split-visual .badge-float { position: absolute; z-index: 1; right: 24px; bottom: 24px; background: var(--surface); border-radius: 18px; padding: 14px 18px; font-weight: 700; box-shadow: var(--shadow-sm); }
        .layout-split .split-stats { display: flex; gap: 30px; margin-top: 30px; }
        .layout-split .split-stats strong { display: block; font-size: 1.7rem; font-weight: 800; color: var(--primary); }
        .layout-split .split-stats span { font-size: .75rem; text-transform: uppercase; letter-spacing: 1.4px; color: var(--muted); font-weight: 700; }
        .layout-split .grid-split { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 18px; }
        .layout-split .grid-split .product-item { display: flex; }
        .layout-split .grid-split .card-shape { flex-direction: row !important; width: 100%; }
        .layout-split .grid-split .product-media { width: 44%; flex-shrink: 0; min-height: 100%; }
        .layout-split .grid-split .product-copy { padding: 20px; display: flex; flex-direction: column; flex: 1 1 0%; min-width: 0; }

        /* ===== Masonry ===== */
        .layout-masonry .hero-masonry { padding: 40px 0 10px; }
        .layout-masonry .mh-grid { display: grid; grid-template-columns: 1.05fr .95fr; gap: 30px; align-items: center; }
        .layout-masonry .mh-collage { column-count: 2; column-gap: 14px; }
        .layout-masonry .mh-tile { break-inside: avoid; margin-bottom: 14px; border-radius: 18px; overflow: hidden; min-height: 130px; background-size: cover; background-position: center; display: flex; align-items: flex-end; padding: 14px; color: var(--ui-surface); font-weight: 700; position: relative; }
        .layout-masonry .mh-tile::after { content: ''; position: absolute; inset: 0; background: linear-gradient(0deg, var(--palette-shell-11), var(--palette-shell-12)); }
        .layout-masonry .mh-tile span { position: relative; z-index: 1; }
        .layout-masonry .masonry { column-count: 4; column-gap: 18px; }
        .layout-masonry .masonry .product-item, .layout-masonry .masonry .gallery-item { break-inside: avoid; margin-bottom: 18px; display: block; }
        .layout-masonry .masonry .product-media img { height: auto; }
        .layout-masonry .masonry .product-copy { padding: 16px; }
        .layout-masonry .masonry .gallery-item img { height: auto; }

        /* ===== Hero full bleed ===== */
        .layout-hero-full .hero-full { position: relative; min-height: 100vh; display: flex; align-items: center; color: var(--ui-surface); background-size: cover; background-position: center; background-image: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .layout-hero-full .hero-full::before { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, var(--palette-shell-13), var(--palette-shell-14)); }
        .layout-hero-full .hero-full .inner { position: relative; z-index: 1; max-width: 820px; padding: 80px 0; }
        .layout-hero-full .hero-full .display { font-size: clamp(2.6rem, 7vw, 5.6rem); letter-spacing: -.02em; }
        .layout-hero-full .hero-full .lead-soft { color: var(--palette-shell-15); font-size: clamp(1rem, 1.6vw, 1.25rem); max-width: 620px; }
        .layout-hero-full .hero-full .scroll-cue { display: inline-flex; align-items: center; gap: 8px; margin-top: 40px; color: var(--palette-shell-16); font-size: .85rem; text-transform: uppercase; letter-spacing: 2px; text-decoration: none; }
        .layout-hero-full .grid-standard { display: grid; grid-template-columns: repeat(4, minmax(0,1fr)); gap: 18px; }

        /* ===== Editorial asimetrico ===== */
        .layout-editorial .editorial-hero { padding: 60px 0 20px; }
        .layout-editorial .editorial-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 22px; align-items: end; }
        .layout-editorial .editorial-kicker { grid-column: 1 / 3; }
        .layout-editorial .editorial-title { grid-column: 1 / 9; font-family: Georgia, 'Times New Roman', serif; font-weight: 700; font-size: clamp(2.6rem, 6.4vw, 5.4rem); line-height: 1.02; letter-spacing: -.03em; }
        .layout-editorial .editorial-meta { grid-column: 9 / 13; border-left: 3px solid var(--primary); padding-left: 20px; }
        .layout-editorial .editorial-figure { grid-column: 4 / 13; margin-top: -10px; }
        .layout-editorial .editorial-figure img,
        .layout-editorial .editorial-figure .ph { width: 100%; border-radius: 6px; object-fit: cover; max-height: 460px; }
        .layout-editorial .editorial-figure .ph { min-height: 300px; background-color: var(--primary); background-image: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .layout-editorial .grid-editorial { display: grid; grid-template-columns: repeat(12, 1fr); gap: 22px; }
        .layout-editorial .grid-editorial .product-item:nth-child(5n+1) { grid-column: span 7; }
        .layout-editorial .grid-editorial .product-item:nth-child(5n+2) { grid-column: span 5; }
        .layout-editorial .grid-editorial .product-item:nth-child(5n+3),
        .layout-editorial .grid-editorial .product-item:nth-child(5n+4) { grid-column: span 4; }
        .layout-editorial .grid-editorial .product-item:nth-child(5n+5) { grid-column: span 4; }
        .layout-editorial .editorial-num { font-family: Georgia, serif; font-size: 2.4rem; font-weight: 700; color: var(--primary); line-height: 1; }

        @media (max-width: 1100px) {
            .layout-masonry .masonry { column-count: 3; }
        }
        @media (max-width: 992px) {
            .layout-bento .bento-main, .layout-bento .bento-visual { grid-column: span 12; }
            .layout-bento .bento-stat, .layout-bento .bento-note { grid-column: span 6; }
            .layout-split .hero-split { grid-template-columns: 1fr; min-height: 0; }
            .layout-split .split-visual { min-height: 340px; }
            .layout-split .grid-split, .layout-masonry .mh-grid, .about-grid { grid-template-columns: 1fr; }
            .layout-editorial .editorial-title { grid-column: 1 / 13; }
            .layout-editorial .editorial-meta { grid-column: 1 / 13; border-left: 0; padding-left: 0; }
            .layout-editorial .editorial-figure { grid-column: 1 / 13; }
            .layout-hero-full .grid-standard { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .feature-grid { grid-template-columns: repeat(2, minmax(0,1fr)); }
        }
        @media (max-width: 767px) {
            .section { padding: 54px 0; }
            .layout-bento .grid-bento, .layout-editorial .grid-editorial { grid-template-columns: repeat(2, minmax(0,1fr)); }
            .layout-bento .grid-bento .product-item, .layout-editorial .grid-editorial .product-item { grid-column: span 1 !important; }
            .layout-masonry .masonry { column-count: 2; }
            .layout-split .grid-split { grid-template-columns: 1fr; }
            .layout-split .grid-split .product-item { flex-direction: column; }
            .layout-split .grid-split .card-shape { flex-direction: column !important; }
            .layout-split .grid-split .product-media { width: 100%; min-height: 180px; }
            .feature-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .layout-masonry .masonry { column-count: 1; }
            .layout-bento .grid-bento, .layout-editorial .grid-editorial { grid-template-columns: 1fr; }
            .layout-bento .bento-stat, .layout-bento .bento-note { grid-column: span 12; }
            .layout-hero-full .grid-standard { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="site layout-{{ $layout }}" data-theme="{{ $web['template'] }}">

<nav class="navbar navbar-expand-lg sticky-top py-2 site-nav" id="mainNav">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center fw-bold" href="#inicio">
            @if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $brandName }}" style="height: {{ $web['logo_height'] ?? 56 }}px; width:auto;">@endif
            <span>{{ $brandName }}</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto site-nav-spacing">
                <li class="nav-item"><a class="nav-link" href="#inicio">Inicio</a></li>
                @if($web['about_text'] || $web['about_image'])<li class="nav-item"><a class="nav-link" href="#nosotros">Nosotros</a></li>@endif
                @if($web['show_catalog'] && $products->count())<li class="nav-item"><a class="nav-link" href="#catalogo">Catalogo</a></li>@endif
                @if($gallery->count())<li class="nav-item"><a class="nav-link" href="#galeria">Galeria</a></li>@endif
                <li class="nav-item"><a class="nav-link" href="#contacto">Contacto</a></li>
            </ul>
            <div class="d-flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-brand btn-sm px-3"><i class="ph-duotone ph-gauge me-1"></i> Ir al sistema</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm px-3"><i class="ph-duotone ph-sign-in me-1"></i> Iniciar sesion</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

@if($layout === 'bento')
    <section class="hero-bento" id="inicio">
        <div class="container">
            <div class="bento-hero">
                <div class="bento-tile bento-main">
                    @if($web['hero_subtitle'])<div class="eyebrow mb-2">{{ $web['hero_subtitle'] }}</div>@endif
                    <h1 class="display mb-3">{{ $web['hero_title'] }}</h1>
                    @if($web['hero_description'])<p class="section-sub mb-4">{{ $web['hero_description'] }}</p>@endif
                    <div class="d-flex flex-wrap gap-2">
                        @if($web['show_catalog'] && $products->count())<a href="#catalogo" class="btn btn-brand px-4 py-2">Ver catalogo</a>@endif
                        @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" target="_blank" rel="noopener" class="btn btn-light-soft px-4 py-2"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Pedir por WhatsApp</a>@endif
                    </div>
                </div>
                <div class="bento-tile bento-visual" style="{{ $heroImg ? "background-image:url('{$heroImg}');" : 'background-image:linear-gradient(135deg,var(--primary),var(--secondary));' }}">
                    <span class="tag"><i class="ph-duotone ph-star me-1"></i> Calidad en cada detalle</span>
                </div>
                <div class="bento-tile bento-stat"><strong class="tabular-nums">{{ $products->count() }}</strong><span>Productos</span></div>
                <div class="bento-tile bento-stat"><strong class="tabular-nums">{{ $categories->count() }}</strong><span>Categorias</span></div>
                <div class="bento-tile bento-note">
                    <div class="eyebrow mb-2">Hecho para ti</div>
                    <div class="h4 mb-0 fw-bold">{{ $web['features_title'] }}</div>
                </div>
            </div>
        </div>
    </section>
@elseif($layout === 'split')
    <section class="hero-split" id="inicio">
        <div class="split-copy">
            <div class="inner">
                @if($web['hero_subtitle'])<div class="eyebrow mb-2">{{ $web['hero_subtitle'] }}</div>@endif
                <h1 class="display mb-3">{{ $web['hero_title'] }}</h1>
                @if($web['hero_description'])<p class="section-sub mb-4">{{ $web['hero_description'] }}</p>@endif
                <div class="d-flex flex-wrap gap-2">
                    @if($web['show_catalog'] && $products->count())<a href="#catalogo" class="btn btn-brand px-4 py-2">Ver catalogo</a>@endif
                    @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" target="_blank" rel="noopener" class="btn btn-ghost px-4 py-2"><i class="ph-duotone ph-whatsapp-logo me-1"></i> WhatsApp</a>@endif
                </div>
                @if($products->count() || $categories->count())
                <div class="split-stats">
                    <div><strong class="tabular-nums">{{ $products->count() }}</strong><span>Productos</span></div>
                    <div><strong class="tabular-nums">{{ $categories->count() }}</strong><span>Categorias</span></div>
                    <div><strong><i class="ph-duotone ph-medal"></i></strong><span>Calidad</span></div>
                </div>
                @endif
            </div>
        </div>
        <div class="split-visual" style="{{ $heroImg ? "background-image:url('{$heroImg}');" : 'background-image:linear-gradient(135deg,var(--primary),var(--secondary));' }}">
            @if($products->count())<div class="badge-float">+{{ $products->count() }} productos</div>@endif
        </div>
    </section>
@elseif($layout === 'masonry')
    <section class="hero-masonry" id="inicio">
        <div class="container">
            <div class="mh-grid">
                <div>
                    @if($web['hero_subtitle'])<div class="eyebrow mb-2">{{ $web['hero_subtitle'] }}</div>@endif
                    <h1 class="display mb-3">{{ $web['hero_title'] }}</h1>
                    @if($web['hero_description'])<p class="section-sub mb-4">{{ $web['hero_description'] }}</p>@endif
                    <div class="d-flex flex-wrap gap-2">
                        @if($web['show_catalog'] && $products->count())<a href="#catalogo" class="btn btn-brand px-4 py-2">Ver catalogo</a>@endif
                        @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" target="_blank" rel="noopener" class="btn btn-light-soft px-4 py-2"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Pedir</a>@endif
                    </div>
                </div>
                <div class="mh-collage">
                    @forelse($galleryImgs as $img)
                        <div class="mh-tile" style="background-image:url('{{ $img }}'); min-height: {{ 120 + ($loop->index % 3) * 46 }}px;"><span>{{ $brandName }}</span></div>
                    @empty
                        <div class="mh-tile" style="background:linear-gradient(135deg,var(--primary),var(--secondary)); min-height:150px;"><span>{{ $brandName }}</span></div>
                        <div class="mh-tile" style="background:linear-gradient(135deg,var(--secondary),var(--primary)); min-height:190px;"><span>Calidad</span></div>
                        <div class="mh-tile" style="background:linear-gradient(135deg,var(--primary),var(--secondary)); min-height:130px;"><span>Sabores</span></div>
                    @endforelse
                </div>
            </div>
        </div>
    </section>
@elseif($layout === 'editorial')
    <section class="hero-editorial editorial-hero" id="inicio">
        <div class="container">
            <div class="editorial-grid">
                <div class="editorial-kicker"><div class="eyebrow">{{ $web['hero_subtitle'] ?: 'Edicion especial' }}</div></div>
                <h1 class="editorial-title mb-0">{{ $web['hero_title'] }}</h1>
                <div class="editorial-meta">
                    @if($web['hero_description'])<p class="section-sub mb-3">{{ $web['hero_description'] }}</p>@endif
                    <div class="d-flex flex-wrap gap-2">
                        @if($web['show_catalog'] && $products->count())<a href="#catalogo" class="btn btn-brand px-4 py-2">Ver catalogo</a>@endif
                        @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" target="_blank" rel="noopener" class="btn btn-light-soft px-4 py-2"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Pedir</a>@endif
                    </div>
                </div>
                <figure class="editorial-figure">
                    @if($heroImg)<img src="{{ $heroImg }}" alt="{{ $web['hero_title'] }}" loading="eager">
                    @else<div class="ph"></div>@endif
                </figure>
            </div>
        </div>
    </section>
@else
    <section class="hero-full" id="inicio" style="{{ $heroInline }}">
        <div class="hero-full-overlay"></div>
        <div class="container">
            <div class="inner">
                @if($web['hero_subtitle'])<div class="eyebrow mb-2" style="color:var(--palette-shell-16)">{{ $web['hero_subtitle'] }}</div>@endif
                <h1 class="display mb-3">{{ $web['hero_title'] }}</h1>
                @if($web['hero_description'])<p class="lead-soft mb-4">{{ $web['hero_description'] }}</p>@endif
                <div class="d-flex flex-wrap gap-2">
                    @if($web['show_catalog'] && $products->count())<a href="#catalogo" class="btn btn-light-soft px-4 py-2">Ver catalogo</a>@endif
                    @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" target="_blank" rel="noopener" class="btn btn-brand px-4 py-2"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Pedir por WhatsApp</a>@endif
                </div>
                <a href="#beneficios" class="scroll-cue"><i class="ph-duotone ph-arrow-down"></i> Descubre mas</a>
            </div>
        </div>
    </section>
@endif

@include('website.partials.slider')

@if($web['feature_1_title'] || $web['feature_2_title'] || $web['feature_3_title'])
<section class="section" id="beneficios">
    <div class="container">
        <div class="section-head center mb-5">
            <div class="eyebrow mb-2">Beneficios</div>
            <h2 class="section-title">{{ $web['features_title'] }}</h2>
        </div>
        <div class="feature-grid">
            @foreach([[1, 'ph-medal'], [2, 'ph-hand-heart'], [3, 'ph-motorcycle']] as [$i, $icon])
                @if($web['feature_'.$i.'_title'] || $web['feature_'.$i.'_text'])
                <div class="feature-item reveal">
                    <div class="feature-icon"><i class="ph-duotone {{ $icon }}"></i></div>
                    @if($layout === 'editorial')<div class="editorial-num mb-2 tabular-nums">{{ sprintf('%02d', $i) }}</div>@endif
                    <h3 class="h5 fw-bold mb-2">{{ $web['feature_'.$i.'_title'] }}</h3>
                    <p class="text-muted mb-0">{{ $web['feature_'.$i.'_text'] }}</p>
                </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif

@if($web['about_text'] || $web['about_image'])
<section class="section" id="nosotros" style="background:var(--soft);">
    <div class="container">
        <div class="about-grid">
            @if($aboutImg)
                <figure class="about-media mb-0">
                    <img src="{{ $aboutImg }}" alt="{{ $web['about_title'] }}" width="900" height="700" loading="lazy" decoding="async">
                </figure>
            @endif
            <div>
                <div class="eyebrow mb-2">Conocenos</div>
                <h2 class="section-title mb-3">{{ $web['about_title'] }}</h2>
                <div class="about-copy mb-4">{{ $web['about_text'] }}</div>
                @if($waNumber)<a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="btn btn-brand px-4"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Contactanos</a>@endif
            </div>
        </div>
    </div>
</section>
@endif

@include('website.partials.virtual-menu')

@if($web['show_catalog'] && $products->count())
<section class="section" id="catalogo">
    <div class="container">
        <div class="section-head center mb-4">
            <div class="eyebrow mb-2">Nuestro menu</div>
            <h2 class="section-title">{{ $web['catalog_title'] }}</h2>
        </div>
        @if($categories->count())
        <div class="d-flex flex-wrap justify-content-center mb-3">
            <button type="button" class="filter-btn active" data-filter="all">Todos</button>
            @foreach($categories as $cat)<button type="button" class="filter-btn" data-filter="{{ $cat->id }}">{{ $cat->nombre }}</button>@endforeach
        </div>
        @endif
        <div class="row justify-content-center mb-4">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="ph-duotone ph-magnifying-glass text-muted"></i></span>
                    <input type="text" id="catalogSearch" aria-label="Buscar producto" class="form-control border-start-0" placeholder="Buscar producto...">
                </div>
            </div>
        </div>
        @if($layout === 'masonry')
            <div class="masonry" id="catalogGrid">
        @else
            <div class="product-grid grid-{{ $layout }}" id="catalogGrid">
        @endif
            @foreach($products as $product)
            <article class="product-item {{ $layout === 'masonry' ? 'masonry-item' : '' }} reveal" data-category="{{ $product->category_id ?? 0 }}" data-name="{{ mb_strtolower($product->descripcion) }}">
                <div class="card-shape d-flex flex-column">
                    <div class="product-media">
                        @if($product->imagen_url)
                            <img src="{{ $product->imagen_url }}" alt="{{ $product->descripcion }}" width="800" height="600" loading="lazy" decoding="async" style="height: {{ $layout === 'masonry' ? 'auto' : '210px' }};">
                        @else
                            <div class="placeholder"><i class="ph-duotone ph-fork-knife"></i></div>
                        @endif
                    </div>
                    <div class="product-copy p-3 d-flex flex-column flex-grow-1">
                        @if($product->category_id && isset($categoryNames[$product->category_id]))<div class="product-cat mb-1">{{ $categoryNames[$product->category_id] }}</div>@endif
                        <h3 class="product-name h6 mb-1">{{ $product->descripcion }}</h3>
                        @if($web['show_prices'])<div class="product-price mt-auto pt-2">S/ {{ number_format($product->precio, 2) }}</div>@endif
                        @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, quiero pedir: ' . $product->descripcion) }}" target="_blank" rel="noopener" class="btn btn-sm btn-ghost mt-2"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Pedir</a>@endif
                    </div>
                </div>
            </article>
            @endforeach
        </div>
        <div id="catalogEmpty" class="text-center text-muted py-4" style="display:none;"><i class="ph-duotone ph-magnifying-glass fa-2x mb-2 d-block"></i> No se encontraron productos.</div>
    </div>
</section>
@endif

@if($gallery->count())
<section class="section" id="galeria" style="background:var(--soft);">
    <div class="container">
        <div class="section-head center mb-4">
            <div class="eyebrow mb-2">Nuestro trabajo</div>
            <h2 class="section-title">{{ $web['gallery_title'] }}</h2>
        </div>
        @if($layout === 'masonry')
            <div class="masonry">
        @else
            <div class="gallery-grid grid-{{ $layout }}">
        @endif
            @foreach($gallery as $gp)
            <div class="gallery-item {{ $layout === 'masonry' ? 'masonry-item' : '' }} reveal" data-img="{{ $gp->imagen_url }}">
                <img src="{{ $gp->imagen_url }}" alt="{{ $gp->descripcion }}" loading="lazy" decoding="async" style="height: {{ $layout === 'masonry' ? 'auto' : '220px' }};">
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($web['address'] || $web['phone'] || $web['email'] || $web['facebook'] || $web['instagram'] || $waNumber)
<section class="section" id="contacto">
    <div class="container">
        <div class="section-head center mb-5">
            <div class="eyebrow mb-2">Estamos para ti</div>
            <h2 class="section-title">Contactanos</h2>
            <p class="section-sub">Escribenos o visitanos. Con gusto te atendemos.</p>
        </div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-5">
                <div class="contact-card">
                    <div class="row g-3">
                        @if($web['address'])<div class="col-12 d-flex"><i class="ph-duotone ph-map-pin"></i><span>{{ $web['address'] }}</span></div>@endif
                        @if($web['phone'])<div class="col-12 d-flex"><i class="ph-duotone ph-phone"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $web['phone']) }}">{{ $web['phone'] }}</a></div>@endif
                        @if($web['email'])<div class="col-12 d-flex"><i class="ph-duotone ph-envelope"></i><a href="mailto:{{ $web['email'] }}">{{ $web['email'] }}</a></div>@endif
                        @if($waNumber)<div class="col-12 d-flex"><i class="ph-duotone ph-whatsapp-logo"></i><a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener">WhatsApp</a></div>@endif
                    </div>
                    @if($web['facebook'] || $web['instagram'])
                    <hr class="my-4">
                    <div class="d-flex gap-2">
                        @if($web['facebook'])<a href="{{ $web['facebook'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-light-soft"><i class="ph-duotone ph-facebook-logo me-1"></i> Facebook</a>@endif
                        @if($web['instagram'])<a href="{{ $web['instagram'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-light-soft"><i class="ph-duotone ph-instagram-logo me-1"></i> Instagram</a>@endif
                    </div>
                    @endif
                    @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" target="_blank" rel="noopener" class="btn btn-brand w-100 mt-4"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Pedir por WhatsApp</a>@endif
                </div>
            </div>
            <div class="col-lg-7">
                <div class="map-wrap h-100">
                    @if($web['address'])
                        @include('website.partials.contact-map')
                    @else
                        <div class="d-flex align-items-center justify-content-center h-100" style="background:linear-gradient(135deg,var(--palette-shell-17),var(--palette-shell-18)); color:var(--palette-shell-19);"><div class="text-center"><i class="ph-duotone ph-map-pin-line fa-3x mb-2 d-block"></i><span>Configura tu direccion para mostrar el mapa</span></div></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endif

<footer class="site-footer pt-5 pb-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center mb-3">
                    @if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $brandName }}" style="height: {{ min((int) ($web['logo_height'] ?? 56), 56) }}px; width:auto; margin-right:10px;">@endif
                    <p class="footer-brand mb-0 fw-bold h5">{{ $brandName }}</p>
                </div>
                <p class="small mb-0">{{ $web['footer_text'] }}</p>
            </div>
            <div class="col-lg-4">
                <p class="mb-3 fw-bold">Enlaces</p>
                <div class="d-flex flex-column gap-1 small">
                    <a href="#inicio">Inicio</a>
                    @if($web['about_text'] || $web['about_image'])<a href="#nosotros">Nosotros</a>@endif
                    @if($web['show_catalog'] && $products->count())<a href="#catalogo">Catalogo</a>@endif
                    <a href="#contacto">Contacto</a>
                </div>
            </div>
            <div class="col-lg-4">
                <p class="mb-3 fw-bold">Contacto</p>
                <div class="d-flex flex-column gap-1 small">
                    @if($web['address'])<span><i class="ph-duotone ph-map-pin me-2"></i>{{ $web['address'] }}</span>@endif
                    @if($web['phone'])<span><i class="ph-duotone ph-phone me-2"></i>{{ $web['phone'] }}</span>@endif
                    @if($web['email'])<span><i class="ph-duotone ph-envelope me-2"></i>{{ $web['email'] }}</span>@endif
                </div>
                <div class="d-flex gap-2 mt-3">
                    @if($web['facebook'])<a href="{{ $web['facebook'] }}" target="_blank" rel="noopener" class="social-link"><i class="ph-duotone ph-facebook-logo"></i></a>@endif
                    @if($web['instagram'])<a href="{{ $web['instagram'] }}" target="_blank" rel="noopener" class="social-link"><i class="ph-duotone ph-instagram-logo"></i></a>@endif
                    @if($waNumber)<a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="social-link"><i class="ph-duotone ph-whatsapp-logo"></i></a>@endif
                </div>
            </div>
        </div>
        <hr class="border-secondary opacity-25 my-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-2 small">
            <span>&copy; {{ date('Y') }} {{ $brandName }}. Todos los derechos reservados.@include('website.partials.provider-credit')</span>
            <a href="{{ route('login') }}"><i class="ph-duotone ph-lock me-1"></i> Acceso al sistema</a>
        </div>
    </div>
</footer>

@if($gallery->count())
<div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-transparent border-0">
            <div class="modal-body p-0 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                <img id="galleryModalImg" alt="Galeria" class="w-100 rounded-3" decoding="async">
            </div>
        </div>
    </div>
</div>
@endif

@if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" class="wa-float" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="ph-duotone ph-whatsapp-logo"></i></a>@endif
<button type="button" class="to-top" id="toTop" aria-label="Volver arriba"><i class="ph-duotone ph-arrow-up"></i></button>

@include('website.partials.virtual-order-cta')

<script>
@include('website.partials.scripts')
</script>
</body>
</html>
