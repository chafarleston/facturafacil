@extends('layouts.admin')
@section('title', 'Menú Virtual')
@section('page_title', 'Menú Virtual')

@section('content')
<div class="row">
    <div class="col-md-10 offset-md-1">

        @if(session('success'))
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                <i class="fas fa-check-circle"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                <i class="fas fa-exclamation-triangle"></i> {{ session('error') }}
            </div>
        @endif

        @if(isset($errors) && $errors->any())
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> Revisa los campos marcados.
                <ul class="mb-0 mt-2">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-book-open"></i> Configuración del Menú Virtual</h3>
            </div>

            <form method="POST" action="{{ route('virtual-menu.update') }}" enctype="multipart/form-data">
                @csrf
                <div class="card-body">

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="enabled" id="enabled" value="1"
                            {{ old('enabled', $enabled) ? 'checked' : '' }}>
                        <label class="form-check-label" for="enabled">
                            Activar Menú Virtual público
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="domain">Dominio público</label>
                        <input type="url" name="domain" id="domain" class="form-control"
                               maxlength="255" placeholder="https://facturafacil.restauranterealcomputer.pro"
                               value="{{ old('domain', $domain) }}" required>
                        <small class="text-muted">La página pública será el dominio indicado + <b>/menuvirtual</b>.</small>
                    </div>

                    <div class="form-group">
                        <label>Enlace público</label>
                        <div class="input-group">
                            <input type="text" class="form-control" value="{{ $publicUrl }}" readonly>
                            <div class="input-group-append">
                                <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-outline-primary">
                                    <i class="fas fa-external-link-alt"></i> Abrir
                                </a>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Se emparejan por orden: <b>Menú 1</b> con <b>Entrada 1</b>, <b>Menú 2</b> con <b>Entrada 2</b>, y así sucesivamente.
                        Si dejas una entrada vacía, ese menú se mostrará solo con el menú principal.
                    </div>

                    <hr>

                    <h5 class="mb-3"><i class="fas fa-image"></i> Imagen del Menú Virtual</h5>
                    <div class="row">
                        <div class="col-md-7">
                            <div class="form-group">
                                <label for="menu_image">Subir imagen del menú (JPG, PNG, WEBP, máx. 5 MB)</label>
                                <input type="file" name="menu_image" id="menu_image" class="form-control-file" accept="image/jpeg,image/png,image/webp,.jfif">
                                <small class="text-muted">Puedes subir una imagen tipo afiche como <b>menu.jfif</b>; se optimizará a WebP y se mostrará en el menú público.</small>
                            </div>
                            <div class="custom-control custom-checkbox mb-2">
                                <input class="custom-control-input" type="checkbox" name="menu_image_only" id="menu_image_only" value="1"
                                    {{ old('menu_image_only', $menuImageOnly) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="menu_image_only">
                                    Mostrar solo la imagen (ocultar menús, entradas y recomendaciones de texto)
                                </label>
                            </div>
                            @if($menuImageUrl)
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input class="custom-control-input" type="checkbox" name="remove_menu_image" id="remove_menu_image" value="1">
                                        <label class="custom-control-label" for="remove_menu_image">Quitar imagen actual</label>
                                    </div>
                                    <div class="text-muted small mb-1">Imagen actual:</div>
                                    <img src="{{ $menuImageUrl }}" alt="Imagen actual del Menú Virtual" style="max-width:260px; max-height:360px; width:auto; height:auto; border:1px solid #dee2e6; border-radius:6px;">
                                </div>
                            @endif
                        </div>
                        <div class="col-md-5">
                            <div class="alert alert-light border mb-0" style="font-size:12px;">
                                <i class="fas fa-lightbulb text-warning"></i>
                                Si subes una imagen con todo el menú impreso, activa <b>“Mostrar solo la imagen”</b> para que el menú público se vea como ese afiche.
                            </div>
                        </div>
                    </div>

                    <hr>

                    <h5 class="mb-2"><i class="fas fa-wand-magic-sparkles"></i> Imagen generada automáticamente</h5>
                    <p class="text-muted small mb-3">
                        Se genera un afiche tipo <b>menú del día</b> con los menús, entradas, recomendaciones, precios, logo y datos de contacto de la empresa.
                    </p>
                    <div class="row">
                        <div class="col-md-7">
                            <div class="form-group">
                                <label for="image_style"><i class="fas fa-palette"></i> Diseño / fondo del afiche</label>
                                <select name="image_style" id="image_style" class="form-control">
                                    @foreach([
                                        'moderno' => 'Moderno (degradado + tarjetas de vidrio)',
                                        'clasico' => 'Clásico elegante (papel crema)',
                                        'trama' => 'Trama de colores (geometría)',
                                        'formas' => 'Formas abstractas (círculos de color)',
                                        'oscuro' => 'Oscuro premium',
                                    ] as $styleKey => $styleLabel)
                                        <option value="{{ $styleKey }}" {{ old('image_style', $imageStyle) === $styleKey ? 'selected' : '' }}>
                                            {{ $styleLabel }}
                                        </option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Los colores se toman del tema de la página web de la empresa.</small>
                            </div>

                            <div class="form-group">
                                <label for="generated_background"><i class="fas fa-image"></i> Fondo personalizado (opcional)</label>
                                <input type="file" name="generated_background" id="generated_background" class="form-control-file" accept="image/jpeg,image/png,image/webp">
                                <small class="text-muted">JPG, PNG o WEBP, máx. 5 MB. Se aplica detrás del afiche con una capa para mantener la legibilidad.</small>
                            </div>
                            @if($generatedBackgroundUrl)
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input class="custom-control-input" type="checkbox" name="remove_generated_background" id="remove_generated_background" value="1">
                                        <label class="custom-control-label" for="remove_generated_background">Quitar fondo personalizado</label>
                                    </div>
                                    <div class="text-muted small mb-1">Fondo actual:</div>
                                    <img src="{{ $generatedBackgroundUrl }}" alt="Fondo actual del menú generado" style="max-width:160px; max-height:200px; width:auto; height:auto; border:1px solid #dee2e6; border-radius:6px;">
                                </div>
                            @endif

                            <div class="custom-control custom-checkbox mb-3">
                                <input class="custom-control-input" type="checkbox" name="use_generated_image" id="use_generated_image" value="1"
                                    {{ old('use_generated_image', $useGeneratedImage) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="use_generated_image">
                                    Mostrar imagen generada en el menú público (tiene prioridad sobre la imagen subida)
                                </label>
                            </div>
                            <a id="generated_download_link" href="{{ route('virtual-menu.image', ['download' => 1]) }}" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-download"></i> Descargar imagen generada (JPG)
                            </a>
                            <a id="generated_full_link" href="{{ route('virtual-menu.image', ['v' => time()]) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-expand"></i> Ver en tamaño completo
                            </a>
                            <div class="alert alert-light border mt-3 mb-0" style="font-size:12px;">
                                <i class="fas fa-info-circle text-primary"></i>
                                La vista previa usa los datos ya guardados. Si cambias nombres o precios, guarda primero para actualizarla.
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="text-muted small mb-1">
                                Vista previa de la imagen generada:
                                <span id="generated_preview_status" class="text-primary d-none">Actualizando…</span>
                            </div>
                            <a id="generated_preview_link" href="{{ route('virtual-menu.image', ['v' => $generatedImageVersion]) }}" target="_blank" rel="noopener">
                                <img id="generated_preview_img" src="{{ route('virtual-menu.image', ['v' => $generatedImageVersion]) }}"
                                     alt="Vista previa de la imagen generada del Menú Virtual"
                                     style="width:100%; max-width:300px; height:auto; border:1px solid #dee2e6; border-radius:6px; background:#fff;">
                            </a>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-7">
                            <h5 class="mb-3"><i class="fas fa-utensils"></i> Platos de menú (5)</h5>
                            @for($i = 0; $i < 5; $i++)
                                <div class="form-group">
                                    <label for="menu_name_{{ $i }}">Menú {{ $i + 1 }}</label>
                                    <input type="text" name="menu_names[]" id="menu_name_{{ $i }}" class="form-control"
                                           maxlength="150" placeholder="Escribe el nombre del plato"
                                           value="{{ old('menu_names.' . $i, $menuNames[$i] ?? '') }}">
                                </div>
                            @endfor
                        </div>

                        <div class="col-md-5">
                            <h5 class="mb-3"><i class="fas fa-money-bill-wave"></i> Costo por menú</h5>
                            @for($i = 0; $i < 5; $i++)
                                <div class="form-group">
                                    <label for="menu_price_{{ $i }}">Costo Menú {{ $i + 1 }}</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">S/</span>
                                        </div>
                                        <input type="number" name="menu_prices[]" id="menu_price_{{ $i }}" class="form-control"
                                               min="0" max="999999.99" step="0.01" placeholder="0.00"
                                               value="{{ old('menu_prices.' . $i, $menuPrices[$i] ?? '') }}">
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>

                    <hr>

                    <h5 class="mb-3"><i class="fas fa-bowl-rice"></i> Entrada (5)</h5>
                    <div class="row">
                        @for($i = 0; $i < 5; $i++)
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="second_name_{{ $i }}">Entrada {{ $i + 1 }}</label>
                                    <input type="text" name="second_names[]" id="second_name_{{ $i }}" class="form-control"
                                           maxlength="150" placeholder="Escribe el nombre de la entrada"
                                           value="{{ old('second_names.' . $i, $secondNames[$i] ?? '') }}">
                                </div>
                            </div>
                        @endfor
                    </div>

                    <hr>

                    <div class="alert alert-warning mb-3">
                        <i class="fas fa-star"></i>
                        <b>Menú Recomendación:</b> agrega hasta 3 recomendaciones con su respectivo precio.
                    </div>

                    <div class="row">
                        <div class="col-md-7">
                            <h5 class="mb-3"><i class="fas fa-star"></i> Menú Recomendación (3)</h5>
                            @for($i = 0; $i < 3; $i++)
                                <div class="form-group">
                                    <label for="recommended_name_{{ $i }}">Recomendación {{ $i + 1 }}</label>
                                    <input type="text" name="recommended_names[]" id="recommended_name_{{ $i }}" class="form-control"
                                           maxlength="150" placeholder="Escribe el nombre de la recomendación"
                                           value="{{ old('recommended_names.' . $i, $recommendedNames[$i] ?? '') }}">
                                </div>
                            @endfor
                        </div>

                        <div class="col-md-5">
                            <h5 class="mb-3"><i class="fas fa-money-bill-wave"></i> Precio de recomendación</h5>
                            @for($i = 0; $i < 3; $i++)
                                <div class="form-group">
                                    <label for="recommended_price_{{ $i }}">Precio Recomendación {{ $i + 1 }}</label>
                                    <div class="input-group">
                                        <div class="input-group-prepend">
                                            <span class="input-group-text">S/</span>
                                        </div>
                                        <input type="number" name="recommended_prices[]" id="recommended_price_{{ $i }}" class="form-control"
                                               min="0" max="999999.99" step="0.01" placeholder="0.00"
                                               value="{{ old('recommended_prices.' . $i, $recommendedPrices[$i] ?? '') }}">
                                    </div>
                                </div>
                            @endfor
                        </div>
                    </div>

                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Guardar
                    </button>
                    <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-primary">
                        <i class="fas fa-external-link-alt"></i> Ver menú virtual
                    </a>
                    <a href="{{ route('restaurant.index') }}" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-qrcode"></i> QR del Menú Virtual</h3>
            </div>
            <div class="card-body text-center">
                <img src="{{ $qr }}" alt="QR del Menú Virtual" style="width:100%; max-width:240px; height:auto;">
                <div class="text-muted small mt-2 text-break">{{ $publicUrl }}</div>
                <div class="mt-3">
                    <a href="{{ $qr }}" download="menu-virtual-qr.png" class="btn btn-primary">
                        <i class="fas fa-download"></i> Descargar QR
                    </a>
                    <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                        <i class="fas fa-external-link-alt"></i> Abrir menú virtual
                    </a>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
(function () {
    // Actualiza la vista previa del afiche al cambiar el diseño sin necesidad de guardar.
    const styleSelect = document.getElementById('image_style');
    const previewImg = document.getElementById('generated_preview_img');
    const previewLink = document.getElementById('generated_preview_link');
    const fullLink = document.getElementById('generated_full_link');
    const downloadLink = document.getElementById('generated_download_link');
    const status = document.getElementById('generated_preview_status');
    if (!styleSelect || !previewImg) {
        return;
    }

    const imageUrl = @json(route('virtual-menu.image'));

    const refreshPreview = () => {
        const style = encodeURIComponent(styleSelect.value);
        const bust = Date.now();
        const url = imageUrl + '?style=' + style + '&v=' + bust;
        if (status) {
            status.classList.remove('d-none');
        }
        previewImg.src = url;
        if (previewLink) {
            previewLink.href = url;
        }
        if (fullLink) {
            fullLink.href = url;
        }
        if (downloadLink) {
            downloadLink.href = imageUrl + '?style=' + style + '&download=1&v=' + bust;
        }
    };

    previewImg.addEventListener('load', () => {
        if (status) {
            status.classList.add('d-none');
        }
    });
    previewImg.addEventListener('error', () => {
        if (status) {
            status.classList.add('d-none');
        }
    });
    styleSelect.addEventListener('change', refreshPreview);
})();
</script>
@endsection
