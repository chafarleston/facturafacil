<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $font = $web['font'] ?: 'Poppins';
        $waNumber = preg_replace('/\D+/', '', $web['whatsapp'] ?? '');
        $brandName = $company->nombre_comercial ?: $company->razon_social;
    @endphp

    @include('website.partials.head-assets')

    <style>
        /* Paleta local: valores únicos referenciados por los tokens del tema. */
        :root {
            --palette-tropical-1: #12332e;
            --palette-tropical-2: #566862;
            --palette-tropical-3: #fffdf7;
            --palette-tropical-4: #2f3e3a;
            --palette-tropical-5: rgba(255,255,255,.96);
            --palette-tropical-6: #eee7d8;
            --palette-tropical-7: #5d6f6a;
            --palette-tropical-8: rgba(255,255,255,.35);
            --palette-tropical-9: rgba(0,0,0,.2);
            --palette-tropical-10: rgba(255,255,255,.14);
            --palette-tropical-11: rgba(18,51,46,.08);
            --palette-tropical-12: rgba(18,51,46,.16);
            --palette-tropical-13: rgba(18,51,46,.14);
            --palette-tropical-14: #f2f6f4;
            --palette-tropical-15: #63736d;
            --palette-tropical-16: #b9cfc9;
            --palette-tropical-17: rgba(255,255,255,.1);
            --palette-tropical-18: rgba(0,0,0,.25);
            --palette-tropical-19: #f7fbf9;
            --palette-tropical-20: #9fb3ad;
        }

        :root { --primary: {{ $web['primary_color'] ?: '#ff7a59' }}; --secondary: {{ $web['secondary_color'] ?: '#00b894' }}; --ink: var(--palette-tropical-1); --muted: var(--palette-tropical-2); }
        * { font-family: '{{ $font }}', 'Poppins Fallback', sans-serif; }
        html { scroll-behavior: smooth; }
        body { background: var(--palette-tropical-3); color: var(--palette-tropical-4); overflow-x: hidden; }
        section { scroll-margin-top: 86px; }

        .navbar { background: var(--palette-tropical-5); backdrop-filter: blur(8px); border-bottom: 1px solid var(--palette-tropical-6); border-top: 4px solid transparent; border-image: linear-gradient(90deg, var(--primary), var(--secondary)) 1; }
        .navbar-brand img { height: 44px; width: auto; margin-right: 10px; }
        .navbar-brand span { font-weight: 800; color: var(--ink); }
        .navbar .nav-link { color: var(--palette-tropical-7); font-weight: 400; }
        .navbar .nav-link:hover { color: var(--primary); }

        .btn-tropical { background-color: var(--primary); background-image: linear-gradient(135deg, var(--primary), var(--secondary)); border: none; color: var(--ui-surface); font-weight: 700; border-radius: 30px; padding: 12px 26px; }
        .btn-tropical:hover { background-color: var(--primary); color: var(--ui-surface); filter: brightness(1.05); transform: translateY(-1px); }
        .btn-outline-tropical { border: 2px solid var(--primary); color: var(--primary); border-radius: 30px; padding: 10px 24px; font-weight: 700; }
        .btn-outline-tropical:hover { background: var(--primary); color: var(--ui-surface); }

        .eyebrow { font-size: .75rem; letter-spacing: 3px; text-transform: uppercase; color: var(--primary); font-weight: 800; }
        .section-title { font-weight: 800; color: var(--ink); font-size: clamp(1.7rem, 3.4vw, 2.6rem); }
        .muted { color: var(--muted); }

        .hero { position: relative; min-height: 86vh; min-height: 86svh; display: flex; align-items: center; color: var(--ui-surface); overflow: hidden; background-color: var(--primary); background-image: linear-gradient(135deg, var(--primary), var(--secondary)); }
        .hero::after { content: ''; position: absolute; bottom: -2px; left: 0; right: 0; height: 90px; background: var(--palette-tropical-3); clip-path: ellipse(75% 100% at 50% 100%); }
        .hero .container { position: relative; z-index: 1; }
        .hero h1 { font-weight: 800; font-size: clamp(2.2rem, 5.4vw, 4.2rem); line-height: 1.06; letter-spacing: -.02em; }
        .hero .lead { opacity: .95; max-width: 620px; }
        .hero-img { width: 100%; height: 480px; object-fit: cover; border-radius: 26px; border: 6px solid var(--palette-tropical-8); box-shadow: 0 20px 50px var(--palette-tropical-9), 0 1px 2px var(--ui-shadow-support); }
        .hero-panel { width: 100%; height: 480px; border-radius: 26px; border: 6px solid var(--palette-tropical-8); display: flex; align-items: center; justify-content: center; background: var(--palette-tropical-10); }
        .stat .num { font-size: 1.7rem; font-weight: 800; }
        .stat .lbl { font-size: .72rem; letter-spacing: 1px; text-transform: uppercase; opacity: .9; }

        .feature-card { background: var(--ui-surface); border: none; border-radius: 22px; padding: 28px; height: 100%; box-shadow: 0 10px 30px var(--palette-tropical-11), 0 1px 2px var(--ui-shadow-support); transition: transform .25s; }
        .feature-card:hover { transform: translateY(-6px); }
        .feature-icon { width: 62px; height: 62px; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; color: var(--ui-surface); background-color: var(--primary); background-image: linear-gradient(135deg, var(--primary), var(--secondary)); margin-bottom: 16px; }
        .feature-card h3 { color: var(--ink); }

        .about-img { width: 100%; border-radius: 26px; box-shadow: 0 20px 50px var(--palette-tropical-12), 0 1px 2px var(--ui-shadow-support); object-fit: cover; }

        .filter-btn { border: 2px solid var(--palette-tropical-6); background: var(--ui-surface); color: var(--palette-tropical-7); border-radius: 30px; padding: 9px 18px; font-size: .9rem; margin: 0 4px 8px 0; font-weight: 700; }
        .filter-btn.active, .filter-btn:hover { background-color: var(--primary); background-image: linear-gradient(135deg, var(--primary), var(--secondary)); border-color: transparent; color: var(--ui-surface); }

        .product-card { background: var(--ui-surface); border: none; border-radius: 22px; overflow: hidden; height: 100%; box-shadow: 0 8px 24px var(--palette-tropical-11), 0 1px 2px var(--ui-shadow-support); transition: transform .22s, box-shadow .22s; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 16px 38px var(--palette-tropical-13), 0 1px 2px var(--ui-shadow-support); }
        .product-img { width: 100%; height: 210px; object-fit: cover; background: var(--palette-tropical-14); }
        .product-img-placeholder { width: 100%; height: 210px; display: flex; align-items: center; justify-content: center; background: var(--palette-tropical-14); color: var(--palette-tropical-15); font-size: 3rem; }
        .product-cat { font-size: .7rem; letter-spacing: 1.5px; text-transform: uppercase; color: var(--primary); font-weight: 700; }
        .product-price { color: var(--primary); font-weight: 800; }

        .gallery-item { border-radius: 20px; overflow: hidden; cursor: pointer; position: relative; }
        .gallery-item img { width: 100%; height: 220px; object-fit: cover; transition: transform .45s; }
        .gallery-item:hover img { transform: scale(1.06); }
        .gallery-item::after { content: '\f00e'; font-family: 'Font Awesome 6 Free'; font-weight: 800; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: var(--ui-surface); font-size: 1.5rem; background: var(--ui-gallery-overlay); opacity: 0; transition: opacity .25s; }
        .gallery-item:hover::after { opacity: 1; }

        .contact-card { background: var(--ui-surface); border-radius: 24px; padding: 28px; height: 100%; box-shadow: 0 10px 30px var(--palette-tropical-11), 0 1px 2px var(--ui-shadow-support); }
        .contact-card i { color: var(--primary); width: 24px; }
        .contact-card a { color: var(--palette-tropical-4); text-decoration: none; }
        .contact-card a:hover { color: var(--primary); }
        .map-wrap { border-radius: 24px; overflow: hidden; min-height: 330px; box-shadow: 0 10px 30px var(--palette-tropical-11), 0 1px 2px var(--ui-shadow-support); }
        .map-wrap iframe { width: 100%; height: 100%; min-height: 330px; border: 0; }

        footer { background: var(--ink); color: var(--palette-tropical-16); }
        .footer-brand { color: var(--ui-surface); background-color: var(--ink); }
        footer h6 { color: var(--ui-surface); background-color: var(--ink); }
        footer a { color: var(--palette-tropical-16); background-color: var(--ink); text-decoration: none; }
        footer a:hover { color: var(--ui-surface); background-color: var(--ink); }
        .social-link { width: 38px; height: 38px; border-radius: 50%; background: var(--palette-tropical-17); display: inline-flex; align-items: center; justify-content: center; }

        .wa-float { position: fixed; right: 20px; bottom: 22px; z-index: 1040; width: 56px; height: 56px; border-radius: 50%; background: var(--ui-whatsapp); color: var(--ui-surface); font-size: 28px; display: flex; align-items: center; justify-content: center; box-shadow: 0 8px 22px var(--palette-tropical-18); }
        .wa-float:hover { background: var(--ui-whatsapp-hover); color: var(--ui-surface); }
        .to-top { position: fixed; right: 24px; bottom: 90px; z-index: 1039; width: 42px; height: 42px; border-radius: 50%; border: none; background: var(--primary); color: var(--ui-surface); display: none; }
        .to-top.show { display: block; }

        .reveal { opacity: 0; transform: translateY(24px); transition: opacity .7s ease, transform .7s ease; }
        .reveal.visible { opacity: 1; transform: none; }

        @media (max-width: 991px) { .hero-img, .hero-panel { height: 360px; } }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top py-3" id="mainNav">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="#inicio">
            @if($logoUrl)<img src="{{ $logoUrl }}" alt="{{ $brandName }}" style="height: {{ $web['logo_height'] ?? 56 }}px; width:auto;">@endif
            <span>{{ $brandName }}</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu" aria-label="Menú"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav mx-auto site-nav-spacing">
                <li class="nav-item"><a class="nav-link" href="#inicio">Inicio</a></li>
                @if($web['about_text'] || $web['about_image'])<li class="nav-item"><a class="nav-link" href="#nosotros">Nosotros</a></li>@endif
                @if($web['show_catalog'] && $products->count())<li class="nav-item"><a class="nav-link" href="#catalogo">Catálogo</a></li>@endif
                @if($gallery->count())<li class="nav-item"><a class="nav-link" href="#galeria">Galería</a></li>@endif
                <li class="nav-item"><a class="nav-link" href="#contacto">Contacto</a></li>
            </ul>
            <div class="d-flex">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-tropical"><i class="ph-duotone ph-gauge me-1"></i> Ir al sistema</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline-tropical"><i class="ph-duotone ph-sign-in me-1"></i> Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<section class="hero" id="inicio">
    <div class="container py-5">
        <div class="row align-items-center g-5">
            <div class="col-lg-6 reveal">
                @if($web['hero_subtitle'])<div class="eyebrow mb-3" style="color:var(--ui-surface);">{{ $web['hero_subtitle'] }}</div>@endif
                <h1 class="mb-3">{{ $web['hero_title'] }}</h1>
                @if($web['hero_description'])<p class="lead mb-4">{{ $web['hero_description'] }}</p>@endif
                <div class="d-flex flex-wrap gap-2">
                    @if($web['show_catalog'] && $products->count())<a href="#catalogo" class="btn btn-light fw-bold px-4 py-2">Ver catálogo</a>@endif
                    @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, deseo hacer un pedido.') }}" target="_blank" rel="noopener" class="btn btn-tropical"><i class="ph-duotone ph-whatsapp-logo me-1"></i> WhatsApp</a>@endif
                </div>
                @if($products->count() || $categories->count())
                <div class="row g-4 mt-5">
                    <div class="col-4"><div class="stat"><div class="num tabular-nums">{{ $products->count() }}</div><div class="lbl">Productos</div></div></div>
                    <div class="col-4"><div class="stat"><div class="num tabular-nums">{{ $categories->count() }}</div><div class="lbl">Categorías</div></div></div>
                    <div class="col-4"><div class="stat"><div class="num tabular-nums"><i class="ph-duotone ph-star"></i></div><div class="lbl">Calidad</div></div></div>
                </div>
                @endif
            </div>
            <div class="col-lg-6 reveal">
                @if($web['hero_image'])
                    <img src="{{ asset('storage/' . $web['hero_image']) }}" class="hero-img" alt="{{ $web['hero_title'] }}" width="800" height="600" fetchpriority="high" decoding="async">
                @else
                    <div class="hero-panel"><i class="ph-duotone ph-fork-knife" style="font-size:5rem; opacity:.9;"></i></div>
                @endif
            </div>
        </div>
    </div>
</section>

@include('website.partials.slider')

@if($web['feature_1_title'] || $web['feature_2_title'] || $web['feature_3_title'])
<section class="py-5" id="beneficios">
    <div class="container py-4">
        <div class="section-heading-center mb-5 reveal"><div class="eyebrow mb-2">Beneficios</div><h2 class="section-title">{{ $web['features_title'] }}</h2></div>
        <div class="row g-4">
            @foreach([[1, 'ph-medal'], [2, 'ph-hand-heart'], [3, 'ph-motorcycle']] as [$i, $icon])
            @if($web['feature_'.$i.'_title'] || $web['feature_'.$i.'_text'])
            <div class="col-md-4 reveal">
                <div class="feature-card">
                    <div class="feature-icon"><i class="ph-duotone {{ $icon }}"></i></div>
                    <h3 class="fw-bold mb-2">{{ $web['feature_'.$i.'_title'] }}</h3>
                    <p class="muted mb-0">{{ $web['feature_'.$i.'_text'] }}</p>
                </div>
            </div>
            @endif
            @endforeach
        </div>
    </div>
</section>
@endif

@if($web['about_text'] || $web['about_image'])
<section class="py-5" id="nosotros" style="background:var(--palette-tropical-19);">
    <div class="container py-4">
        <div class="row align-items-center g-5">
            @if($web['about_image'])
            <div class="col-lg-5 reveal"><img src="{{ asset('storage/' . $web['about_image']) }}" class="about-img" alt="{{ $web['about_title'] }}" width="800" height="600" loading="lazy" decoding="async"></div>
            @endif
            <div class="{{ $web['about_image'] ? 'col-lg-7' : 'col-lg-9 mx-auto' }} reveal">
                <div class="eyebrow mb-2">Conócenos</div>
                <h2 class="section-title mb-3">{{ $web['about_title'] }}</h2>
                <div style="white-space: pre-line; color:var(--palette-tropical-7); line-height:1.9;">{{ $web['about_text'] }}</div>
            </div>
        </div>
    </div>
</section>
@endif

@include('website.partials.virtual-menu')

@if($web['show_catalog'] && $products->count())
<section class="py-5" id="catalogo">
    <div class="container py-4">
        <div class="section-heading-center mb-4 reveal"><div class="eyebrow mb-2">Nuestro menú</div><h2 class="section-title">{{ $web['catalog_title'] }}</h2></div>
        @if($categories->count())
        <div class="d-flex flex-wrap justify-content-center mb-3 reveal">
            <button type="button" class="filter-btn active" data-filter="all">Todos</button>
            @foreach($categories as $cat)<button type="button" class="filter-btn" data-filter="{{ $cat->id }}">{{ $cat->nombre }}</button>@endforeach
        </div>
        @endif
        <div class="row justify-content-center mb-4 reveal">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="ph-duotone ph-magnifying-glass text-muted"></i></span>
                    <input type="text" id="catalogSearch" aria-label="Buscar producto" class="form-control border-start-0" placeholder="Buscar producto...">
                </div>
            </div>
        </div>
        <div class="row g-4">
            @foreach($products as $product)
            <div class="col-6 col-md-4 col-lg-3 product-item reveal" data-category="{{ $product->category_id ?? 0 }}" data-name="{{ mb_strtolower($product->descripcion) }}">
                <div class="product-card d-flex flex-column">
                    @if($product->imagen_url)
                        <img src="{{ $product->imagen_url }}" class="product-img" alt="{{ $product->descripcion }}" width="800" height="600" loading="lazy" decoding="async">
                    @else
                        <div class="product-img-placeholder"><i class="ph-duotone ph-fork-knife"></i></div>
                    @endif
                    <div class="p-3 d-flex flex-column flex-grow-1">
                        @if($product->category_id && isset($categoryNames[$product->category_id]))<div class="product-cat mb-1">{{ $categoryNames[$product->category_id] }}</div>@endif
                        <h3 class="h6 mb-1 fw-semibold">{{ $product->descripcion }}</h3>
                        @if($web['show_prices'])<div class="product-price mt-1">S/ {{ number_format($product->precio, 2) }}</div>@endif
                        @if($waNumber)<a href="https://wa.me/{{ $waNumber }}?text={{ urlencode('Hola, quiero pedir: ' . $product->descripcion) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-tropical mt-3"><i class="ph-duotone ph-whatsapp-logo me-1"></i> Pedir</a>@endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        <div id="catalogEmpty" class="text-center muted py-4" style="display:none;"><i class="ph-duotone ph-magnifying-glass fa-2x mb-2 d-block"></i> No se encontraron productos.</div>
    </div>
</section>
@endif

@if($gallery->count())
<section class="py-5" id="galeria" style="background:var(--palette-tropical-19);">
    <div class="container py-4">
        <div class="section-heading-center mb-4 reveal"><div class="eyebrow mb-2">Nuestro trabajo</div><h2 class="section-title">{{ $web['gallery_title'] }}</h2></div>
        <div class="row g-3">
            @foreach($gallery as $gp)
            <div class="col-6 col-md-3 reveal"><div class="gallery-item" data-img="{{ $gp->imagen_url }}"><img src="{{ $gp->imagen_url }}" alt="{{ $gp->descripcion }}" width="800" height="600" loading="lazy" decoding="async"></div></div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($web['address'] || $web['phone'] || $web['email'] || $web['facebook'] || $web['instagram'] || $waNumber)
<section class="py-5" id="contacto">
    <div class="container py-4">
        <div class="section-heading-center mb-5 reveal"><div class="eyebrow mb-2">Estamos para ti</div><h2 class="section-title">Contáctanos</h2></div>
        <div class="row g-4 align-items-stretch">
            <div class="col-lg-5 reveal">
                <div class="contact-card">
                    <div class="row g-3">
                        @if($web['address'])<div class="col-12 d-flex"><i class="ph-duotone ph-map-pin"></i><span>{{ $web['address'] }}</span></div>@endif
                        @if($web['phone'])<div class="col-12 d-flex"><i class="ph-duotone ph-phone"></i><a href="tel:{{ preg_replace('/[^\d+]/', '', $web['phone']) }}">{{ $web['phone'] }}</a></div>@endif
                        @if($web['email'])<div class="col-12 d-flex"><i class="ph-duotone ph-envelope"></i><a href="mailto:{{ $web['email'] }}">{{ $web['email'] }}</a></div>@endif
                        @if($waNumber)<div class="col-12 d-flex"><i class="ph-duotone ph-whatsapp-logo"></i><a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener">WhatsApp</a></div>@endif
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        @if($web['facebook'])<a href="{{ $web['facebook'] }}" target="_blank" rel="noopener" class="social-link"><i class="ph-duotone ph-facebook-logo"></i></a>@endif
                        @if($web['instagram'])<a href="{{ $web['instagram'] }}" target="_blank" rel="noopener" class="social-link"><i class="ph-duotone ph-instagram-logo"></i></a>@endif
                        @if($waNumber)<a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="social-link"><i class="ph-duotone ph-whatsapp-logo"></i></a>@endif
                    </div>
                </div>
            </div>
            <div class="col-lg-7 reveal">
                <div class="map-wrap h-100">
                    @if($web['address'])
                        @include('website.partials.contact-map')
                    @else
                        <div class="d-flex align-items-center justify-content-center h-100" style="background:var(--palette-tropical-14); color:var(--palette-tropical-20);"><div class="text-center"><i class="ph-duotone ph-map-pin-line fa-3x mb-2 d-block"></i><span>Configura tu dirección</span></div></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endif

<footer class="pt-5 pb-4">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <p class="footer-brand mb-3 h5">{{ $brandName }}</p>
                <p class="small mb-0">{{ $web['footer_text'] }}</p>
            </div>
            <div class="col-lg-4">
                <p class="mb-3 fw-bold">Enlaces</p>
                <div class="d-flex flex-column gap-1 small">
                    <a href="#inicio">Inicio</a>
                    @if($web['about_text'] || $web['about_image'])<a href="#nosotros">Nosotros</a>@endif
                    @if($web['show_catalog'] && $products->count())<a href="#catalogo">Catálogo</a>@endif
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
                <img id="galleryModalImg" alt="Galería" class="w-100 rounded-3" decoding="async">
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
