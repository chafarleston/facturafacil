@php
    $socialPreviewType = in_array(($socialPreviewType ?? 'home'), ['home', 'default', 'menu', 'autopedido', 'precuenta'], true)
        ? ($socialPreviewType ?? 'home')
        : 'default';
    $socialTitle = trim((string) ($socialTitle ?? config('app.name')));
    if ($socialTitle === '') {
        $socialTitle = (string) config('app.name');
    }
    $socialDescription = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($socialDescription ?? ''))) ?? '');
    if ($socialDescription === '') {
        $socialDescription = $socialTitle.' — menú, productos y pedidos en línea.';
    }
    $socialDescription = \Illuminate\Support\Str::limit($socialDescription, 200);
    $socialType = $socialType ?? 'website';
    $socialSiteName = $socialSiteName ?? ($company?->nombre_comercial ?: $company?->razon_social ?: config('app.name'));
    $socialUrl = $socialUrl ?? url()->current();

    // Versión para refrescar la imagen cuando cambian logo, colores o portada.
    $socialVersionData = implode('|', [
        (string) \App\Models\Setting::web('logo', ''),
        (string) \App\Models\Setting::web('hero_title', ''),
        (string) \App\Models\Setting::web('hero_image', ''),
        (string) \App\Models\Setting::web('primary_color', ''),
        (string) \App\Models\Setting::web('secondary_color', ''),
        (string) ($company?->nombre_comercial ?? ''),
        (string) ($company?->razon_social ?? ''),
    ]);
    $socialImage = $socialImage ?? route('social-preview.image', [
        'type' => $socialPreviewType,
        'v' => substr(md5($socialVersionData), 0, 8),
    ]);
    $socialImageAlt = $socialImageAlt ?? $socialTitle;
    $socialImageWidth = $socialImageWidth ?? 1200;
    $socialImageHeight = $socialImageHeight ?? 630;
@endphp

<meta name="description" content="{{ $socialDescription }}">
<link rel="canonical" href="{{ $socialUrl }}">
<meta property="og:site_name" content="{{ $socialSiteName }}">
<meta property="og:locale" content="es_PE">
<meta property="og:type" content="{{ $socialType }}">
<meta property="og:title" content="{{ $socialTitle }}">
<meta property="og:description" content="{{ $socialDescription }}">
<meta property="og:url" content="{{ $socialUrl }}">
<meta property="og:image" content="{{ $socialImage }}">
<meta property="og:image:secure_url" content="{{ $socialImage }}">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="{{ $socialImageWidth }}">
<meta property="og:image:height" content="{{ $socialImageHeight }}">
<meta property="og:image:alt" content="{{ $socialImageAlt }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $socialTitle }}">
<meta name="twitter:description" content="{{ $socialDescription }}">
<meta name="twitter:image" content="{{ $socialImage }}">
<meta name="twitter:image:alt" content="{{ $socialImageAlt }}">
