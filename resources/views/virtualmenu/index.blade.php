@extends('layouts.admin')
@section('title', 'Menú Virtual')
@section('page_title', 'Menú Virtual')

@push('styles')
<style>
    .poster-editor-canvas {
        position: relative;
        margin: 0 auto;
        user-select: none;
        overflow: hidden;
        background: #fff;
        box-shadow: 0 2px 8px rgba(0, 0, 0, .12);
        touch-action: none;
    }
    .poster-editor-canvas img.poster-editor-base {
        display: block;
        width: 100%;
        height: 100%;
        pointer-events: none;
        user-select: none;
    }
    .poster-block,
    .poster-extra {
        position: absolute;
        box-sizing: border-box;
        border: 1px dashed rgba(0, 123, 255, .75);
        background: rgba(0, 123, 255, .05);
        cursor: move;
        z-index: 2;
    }
    .poster-block.selected,
    .poster-extra.selected {
        border: 2px solid #007bff;
        background: rgba(0, 123, 255, .10);
        z-index: 5;
    }
    .poster-extra {
        border-color: rgba(220, 53, 69, .8);
        background: rgba(220, 53, 69, .05);
        overflow: visible;
    }
    .poster-block-tag {
        position: absolute;
        left: 0;
        top: -17px;
        display: none;
        font-size: 10px;
        line-height: 14px;
        padding: 1px 5px;
        border-radius: 2px;
        background: #007bff;
        color: #fff;
        white-space: nowrap;
    }
    .poster-extra .poster-block-tag {
        background: #dc3545;
    }
    .poster-block.selected .poster-block-tag,
    .poster-extra.selected .poster-block-tag {
        display: block;
    }
    .poster-extra-content {
        width: 100%;
        height: 100%;
        overflow: hidden;
        pointer-events: none;
        font-family: Georgia, 'Times New Roman', serif;
        line-height: 1.25;
        white-space: pre-wrap;
        word-break: break-word;
    }
    .poster-extra .editor-resize-handle {
        position: absolute;
        right: -6px;
        bottom: -6px;
        width: 12px;
        height: 12px;
        background: #dc3545;
        border: 1px solid #fff;
        border-radius: 2px;
        cursor: nwse-resize;
        z-index: 6;
    }
    #posterEditorCanvasWrap {
        max-height: 760px;
        overflow: auto;
    }
</style>
@endpush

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

                            <hr class="my-3">

                            <div class="form-group">
                                <label for="watermark_image"><i class="fas fa-stamp"></i> Marca de agua en el fondo (opcional)</label>
                                <input type="file" name="watermark_image" id="watermark_image" class="form-control-file" accept="image/jpeg,image/png,image/webp">
                                <small class="text-muted">PNG con transparencia, JPG o WEBP, máx. 5 MB. Se dibuja detrás de los textos del afiche.</small>
                            </div>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <label for="watermark_position">Posición</label>
                                    <select name="watermark_position" id="watermark_position" class="form-control form-control-sm">
                                        @foreach([
                                            'center' => 'Centro',
                                            'tile' => 'Mosaico repetido',
                                            'top-left' => 'Arriba izquierda',
                                            'top-right' => 'Arriba derecha',
                                            'bottom-left' => 'Abajo izquierda',
                                            'bottom-right' => 'Abajo derecha',
                                        ] as $watermarkKey => $watermarkLabel)
                                            <option value="{{ $watermarkKey }}" {{ old('watermark_position', $watermarkPosition) === $watermarkKey ? 'selected' : '' }}>
                                                {{ $watermarkLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="watermark_opacity">Opacidad (%)</label>
                                    <input type="number" name="watermark_opacity" id="watermark_opacity" class="form-control form-control-sm"
                                           min="5" max="90" step="1" value="{{ old('watermark_opacity', $watermarkOpacity) }}">
                                </div>
                                <div class="form-group col-md-3">
                                    <label for="watermark_size">Tamaño (%)</label>
                                    <input type="number" name="watermark_size" id="watermark_size" class="form-control form-control-sm"
                                           min="10" max="100" step="5" value="{{ old('watermark_size', $watermarkSize) }}">
                                </div>
                            </div>
                            @if($watermarkUrl)
                                <div class="form-group">
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input class="custom-control-input" type="checkbox" name="remove_watermark_image" id="remove_watermark_image" value="1">
                                        <label class="custom-control-label" for="remove_watermark_image">Quitar marca de agua</label>
                                    </div>
                                    <div class="text-muted small mb-1">Marca de agua actual:</div>
                                    <img src="{{ $watermarkUrl }}" alt="Marca de agua actual del menú generado"
                                         style="max-width:120px; max-height:100px; width:auto; height:auto; border:1px solid #dee2e6; border-radius:6px; padding:4px; background: repeating-conic-gradient(#e9ecef 0% 25%, #ffffff 0% 50%) 50% / 16px 16px;">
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

                    <hr>

                    <h5 class="mb-2"><i class="fas fa-mouse-pointer"></i> Editor gráfico del afiche generado</h5>
                    <p class="text-muted small mb-3">
                        Arrastra los bloques de texto para moverlos, agrega textos propios y ajusta su estilo. Los cambios se guardan junto con la configuración al pulsar <b>Guardar</b>.
                    </p>
                    <input type="hidden" name="image_layout" id="image_layout" value="{{ $savedImageLayout ? json_encode($savedImageLayout, JSON_UNESCAPED_UNICODE) : '' }}">
                    <div class="row">
                        <div class="col-lg-7">
                            <div id="posterEditorCanvasWrap" class="border rounded bg-light p-2 text-center">
                                <div id="posterEditorCanvas" class="poster-editor-canvas">
                                    <img id="posterEditorBase" class="poster-editor-base" src="{{ route('virtual-menu.image', ['v' => $generatedImageVersion]) }}" alt="Afiche del Menú Virtual" draggable="false">
                                </div>
                                <div class="small text-muted mt-2">
                                    Arrastra los bloques punteados para moverlos. Selecciona un bloque o un texto adicional para editarlo.
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="card card-body bg-light mb-2">
                                <div id="posterNoSelection" class="text-muted small">
                                    Selecciona un bloque del afiche o agrega un texto adicional.
                                </div>
                                <div id="posterBlockProps" style="display:none;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong id="posterBlockName"></strong>
                                        <span class="badge badge-info">Bloque</span>
                                    </div>
                                    <p class="small text-muted mb-2">Arrastra este bloque en el afiche para cambiar su posición.</p>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="posterBlockReset">
                                        <i class="fas fa-undo"></i> Restaurar posición
                                    </button>
                                </div>
                                <div id="posterExtraProps" style="display:none;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong>Texto adicional</strong>
                                        <button type="button" class="btn btn-outline-danger btn-sm" id="posterExtraDelete">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label for="posterExtraText">Texto</label>
                                        <input type="text" id="posterExtraText" class="form-control form-control-sm" maxlength="160" placeholder="Ej: Delivery gratis">
                                    </div>
                                    <div class="form-row">
                                        <div class="form-group col-6">
                                            <label for="posterExtraFont">Tamaño letra (px)</label>
                                            <input type="number" id="posterExtraFont" class="form-control form-control-sm" min="12" max="110" step="1">
                                        </div>
                                        <div class="form-group col-6">
                                            <label for="posterExtraAlign">Alineación</label>
                                            <select id="posterExtraAlign" class="form-control form-control-sm">
                                                <option value="left">Izquierda</option>
                                                <option value="center">Centro</option>
                                                <option value="right">Derecha</option>
                                            </select>
                                        </div>
                                        <div class="form-group col-6">
                                            <label for="posterExtraColor">Color</label>
                                            <select id="posterExtraColor" class="form-control form-control-sm">
                                                <option value="auto">Texto principal</option>
                                                <option value="accent">Acento</option>
                                                <option value="price">Precio</option>
                                            </select>
                                        </div>
                                        <div class="form-group col-6 d-flex align-items-end">
                                            <div class="custom-control custom-checkbox mb-1">
                                                <input type="checkbox" class="custom-control-input" id="posterExtraBold">
                                                <label class="custom-control-label" for="posterExtraBold">Negrita</label>
                                            </div>
                                        </div>
                                    </div>
                                    <p class="small text-muted mb-0">
                                        Arrastra el texto en el afiche para moverlo y usa el cuadro inferior derecho para cambiar su ancho/alto.
                                    </p>
                                </div>
                                <hr class="my-2">
                                <div class="d-flex flex-wrap" style="gap:6px;">
                                    <button type="button" class="btn btn-outline-info btn-sm" id="posterAddText">
                                        <i class="fas fa-plus"></i> Agregar texto
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="posterResetLayout">
                                        <i class="fas fa-undo"></i> Restablecer diseño
                                    </button>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="posterRefreshPreview">
                                        <i class="fas fa-sync"></i> Actualizar vista previa
                                    </button>
                                </div>
                                <div id="posterEditorStatus" class="small mt-2"></div>
                            </div>
                            <div class="small text-muted">
                                Los cambios del editor se aplican al afiche generado y se guardan junto con la configuración al pulsar <b>Guardar</b>.
                            </div>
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

@push('scripts')
<script>
(function () {
    const styleSelect = document.getElementById('image_style');
    const previewImg = document.getElementById('generated_preview_img');
    const previewLink = document.getElementById('generated_preview_link');
    const fullLink = document.getElementById('generated_full_link');
    const downloadLink = document.getElementById('generated_download_link');
    const previewStatus = document.getElementById('generated_preview_status');
    const previewPostUrl = @json(route('virtual-menu.image.preview'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const editorData = {!! json_encode($posterEditor, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const hiddenLayout = document.getElementById('image_layout');
    const canvas = document.getElementById('posterEditorCanvas');
    const baseImg = document.getElementById('posterEditorBase');
    if (!styleSelect || !hiddenLayout || !canvas || !baseImg) {
        return;
    }

    const CANVAS_W = editorData.canvas.width;
    const CANVAS_H = editorData.canvas.height;
    const SCALE = 0.42;
    const blocksMeta = editorData.blocks || {};
    const blockKeys = Object.keys(blocksMeta);

    let savedLayout = editorData.layout || null;
    if (hiddenLayout.value.trim() !== '') {
        try {
            const parsed = JSON.parse(hiddenLayout.value);
            if (parsed && typeof parsed === 'object') {
                savedLayout = parsed;
            }
        } catch (e) {}
    }

    const layout = { version: 1, blocks: {}, extras: [] };
    blockKeys.forEach(function (key) {
        const savedBlock = savedLayout && savedLayout.blocks && savedLayout.blocks[key] ? savedLayout.blocks[key] : {};
        layout.blocks[key] = {
            dx: Number(savedBlock.dx) || 0,
            dy: Number(savedBlock.dy) || 0
        };
    });
    if (savedLayout && Array.isArray(savedLayout.extras)) {
        savedLayout.extras.forEach(function (ex, index) {
            if (!ex || typeof ex !== 'object') return;
            layout.extras.push({
                id: String(ex.id || ('extra_' + index)),
                text: String(ex.text || ''),
                x: Number(ex.x) || 0,
                y: Number(ex.y) || 0,
                w: Number(ex.w) || 800,
                h: Number(ex.h) || 70,
                font_size: Number(ex.font_size) || 40,
                bold: !!ex.bold,
                align: ['left', 'center', 'right'].indexOf(ex.align) >= 0 ? ex.align : 'center',
                color: ['auto', 'accent', 'price'].indexOf(ex.color) >= 0 ? ex.color : 'auto',
                visible: ex.visible !== false
            });
        });
    }

    canvas.style.width = (CANVAS_W * SCALE) + 'px';
    canvas.style.height = (CANVAS_H * SCALE) + 'px';

    const noSelection = document.getElementById('posterNoSelection');
    const blockProps = document.getElementById('posterBlockProps');
    const blockName = document.getElementById('posterBlockName');
    const blockReset = document.getElementById('posterBlockReset');
    const extraProps = document.getElementById('posterExtraProps');
    const extraText = document.getElementById('posterExtraText');
    const extraFont = document.getElementById('posterExtraFont');
    const extraAlign = document.getElementById('posterExtraAlign');
    const extraColorSelect = document.getElementById('posterExtraColor');
    const extraBold = document.getElementById('posterExtraBold');
    const extraDelete = document.getElementById('posterExtraDelete');
    const btnAddText = document.getElementById('posterAddText');
    const btnResetLayout = document.getElementById('posterResetLayout');
    const btnRefreshPreview = document.getElementById('posterRefreshPreview');
    const editorStatus = document.getElementById('posterEditorStatus');

    let selected = null;
    let drag = null;
    let previewTimer = null;
    let previewController = null;
    let previewSeq = 0;
    let previewObjectUrl = null;

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function round1(value) {
        return Math.round(value * 10) / 10;
    }

    function syncHidden(clear) {
        hiddenLayout.value = clear ? '' : JSON.stringify(layout);
    }

    function isDarkStyle() {
        return styleSelect.value === 'moderno' || styleSelect.value === 'oscuro';
    }

    function extraColor(color) {
        const dark = isDarkStyle();
        if (color === 'accent') return dark ? '#ffffff' : (editorData.heading_color || '#8b1e3f');
        if (color === 'price') return editorData.price_color || '#8b1e3f';
        return dark ? '#fffcf7' : (editorData.text_color || '#2b2523');
    }

    function setEditorStatus(message, isError) {
        if (!editorStatus) return;
        editorStatus.textContent = message || '';
        editorStatus.style.color = isError ? '#dc3545' : '#28a745';
    }

    function selectedExtra() {
        if (!selected || selected.type !== 'extra') return null;
        return layout.extras.find(function (ex) { return ex.id === selected.key; }) || null;
    }

    async function requestPreview() {
        if (previewStatus) previewStatus.classList.remove('d-none');
        if (previewController) previewController.abort();
        previewController = new AbortController();
        const seq = ++previewSeq;
        try {
            const response = await fetch(previewPostUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'image/jpeg',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken
                },
                credentials: 'same-origin',
                body: JSON.stringify({ style: styleSelect.value, layout: layout }),
                signal: previewController.signal
            });
            if (!response.ok) {
                throw new Error('No se pudo actualizar la vista previa (' + response.status + ').');
            }
            const blob = await response.blob();
            if (seq !== previewSeq) return;
            const url = URL.createObjectURL(blob);
            const previous = previewObjectUrl;
            previewObjectUrl = url;
            if (previewImg) previewImg.src = url;
            baseImg.src = url;
            if (previewLink) previewLink.href = url;
            if (fullLink) fullLink.href = url;
            if (downloadLink) {
                downloadLink.href = url;
                downloadLink.setAttribute('download', 'menu-virtual.jpg');
            }
            if (previewStatus) previewStatus.classList.add('d-none');
            if (previous) {
                setTimeout(function () { URL.revokeObjectURL(previous); }, 5000);
            }
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            if (previewStatus) previewStatus.classList.add('d-none');
            setEditorStatus(e.message || 'No se pudo actualizar la vista previa.', true);
        }
    }

    function schedulePreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(requestPreview, 350);
    }

    function renderEditor() {
        canvas.querySelectorAll('.poster-block, .poster-extra').forEach(function (el) { el.remove(); });

        blockKeys.forEach(function (key) {
            const meta = blocksMeta[key];
            if (!meta) return;
            const offset = layout.blocks[key] || { dx: 0, dy: 0 };
            const node = document.createElement('div');
            node.className = 'poster-block' + (selected && selected.type === 'block' && selected.key === key ? ' selected' : '');
            node.dataset.block = key;
            node.style.left = ((meta.x + offset.dx) * SCALE) + 'px';
            node.style.top = ((meta.y + offset.dy) * SCALE) + 'px';
            node.style.width = (meta.w * SCALE) + 'px';
            node.style.height = (meta.h * SCALE) + 'px';
            const tag = document.createElement('span');
            tag.className = 'poster-block-tag';
            tag.textContent = meta.label;
            node.appendChild(tag);
            node.addEventListener('pointerdown', function (ev) {
                startDrag(ev, 'block', key, false);
            });
            canvas.appendChild(node);
        });

        layout.extras.forEach(function (ex) {
            if (ex.visible === false) return;
            const node = document.createElement('div');
            node.className = 'poster-extra' + (selected && selected.type === 'extra' && selected.key === ex.id ? ' selected' : '');
            node.dataset.extra = ex.id;
            node.style.left = (ex.x * SCALE) + 'px';
            node.style.top = (ex.y * SCALE) + 'px';
            node.style.width = (ex.w * SCALE) + 'px';
            node.style.height = (ex.h * SCALE) + 'px';

            const tag = document.createElement('span');
            tag.className = 'poster-block-tag';
            tag.textContent = 'Texto adicional';
            node.appendChild(tag);

            const content = document.createElement('div');
            content.className = 'poster-extra-content';
            content.style.fontSize = Math.max(6, ex.font_size * SCALE) + 'px';
            content.style.fontWeight = ex.bold ? '700' : '400';
            content.style.textAlign = ex.align || 'center';
            content.style.color = extraColor(ex.color);
            content.textContent = ex.text || 'Texto adicional';
            node.appendChild(content);

            const handle = document.createElement('span');
            handle.className = 'editor-resize-handle';
            handle.title = 'Redimensionar';
            node.appendChild(handle);

            node.addEventListener('pointerdown', function (ev) {
                startDrag(ev, 'extra', ex.id, false);
            });
            handle.addEventListener('pointerdown', function (ev) {
                startDrag(ev, 'extra', ex.id, true);
            });
            canvas.appendChild(node);
        });
    }

    function updateProperties() {
        if (!selected) {
            noSelection.style.display = '';
            blockProps.style.display = 'none';
            extraProps.style.display = 'none';
            return;
        }
        if (selected.type === 'block') {
            const meta = blocksMeta[selected.key];
            noSelection.style.display = 'none';
            blockProps.style.display = '';
            extraProps.style.display = 'none';
            blockName.textContent = meta ? meta.label : selected.key;
            return;
        }
        const ex = selectedExtra();
        if (!ex) {
            selected = null;
            updateProperties();
            renderEditor();
            return;
        }
        noSelection.style.display = 'none';
        blockProps.style.display = 'none';
        extraProps.style.display = '';
        if (document.activeElement !== extraText) extraText.value = ex.text;
        extraFont.value = ex.font_size;
        extraAlign.value = ex.align;
        extraColorSelect.value = ex.color;
        extraBold.checked = !!ex.bold;
    }

    function startDrag(ev, type, key, resizing) {
        if (ev.button !== undefined && ev.button !== 0) return;
        ev.preventDefault();
        ev.stopPropagation();
        selected = { type: type, key: key };
        if (type === 'block') {
            const offset = layout.blocks[key] || { dx: 0, dy: 0 };
            drag = {
                type: type,
                key: key,
                resizing: false,
                startX: ev.clientX,
                startY: ev.clientY,
                origin: { dx: offset.dx, dy: offset.dy }
            };
        } else {
            const ex = layout.extras.find(function (item) { return item.id === key; });
            if (!ex) return;
            drag = {
                type: type,
                key: key,
                resizing: resizing,
                startX: ev.clientX,
                startY: ev.clientY,
                origin: { x: ex.x, y: ex.y, w: ex.w, h: ex.h }
            };
        }
        updateProperties();
        renderEditor();
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp, { once: true });
    }

    function onPointerMove(ev) {
        if (!drag) return;
        const dx = (ev.clientX - drag.startX) / SCALE;
        const dy = (ev.clientY - drag.startY) / SCALE;

        if (drag.type === 'block') {
            const block = layout.blocks[drag.key];
            block.dx = round1(clamp(drag.origin.dx + dx, -900, 900));
            block.dy = round1(clamp(drag.origin.dy + dy, -1600, 1600));
        } else {
            const ex = layout.extras.find(function (item) { return item.id === drag.key; });
            if (!ex) return;
            if (drag.resizing) {
                ex.w = round1(clamp(drag.origin.w + dx, 80, CANVAS_W - drag.origin.x));
                ex.h = round1(clamp(drag.origin.h + dy, 30, CANVAS_H - drag.origin.y));
            } else {
                ex.x = round1(clamp(drag.origin.x + dx, 0, CANVAS_W - ex.w));
                ex.y = round1(clamp(drag.origin.y + dy, 0, CANVAS_H - ex.h));
            }
        }

        syncHidden(false);
        renderEditor();
    }

    function onPointerUp() {
        if (!drag) return;
        drag = null;
        window.removeEventListener('pointermove', onPointerMove);
        syncHidden(false);
        updateProperties();
        setEditorStatus('Actualizando vista previa...', false);
        requestPreview();
    }

    canvas.addEventListener('pointerdown', function (ev) {
        if (ev.target === canvas) {
            selected = null;
            updateProperties();
            renderEditor();
        }
    });

    extraText.addEventListener('input', function () {
        const ex = selectedExtra();
        if (!ex) return;
        ex.text = extraText.value;
        syncHidden(false);
        renderEditor();
        schedulePreview();
    });
    extraText.addEventListener('change', function () {
        const ex = selectedExtra();
        if (!ex) return;
        ex.text = extraText.value.trim();
        syncHidden(false);
        renderEditor();
        schedulePreview();
    });
    extraFont.addEventListener('input', function () {
        const ex = selectedExtra();
        if (!ex) return;
        const value = parseFloat(extraFont.value);
        if (!isNaN(value)) ex.font_size = round1(clamp(value, 12, 110));
        syncHidden(false);
        renderEditor();
        schedulePreview();
    });
    extraFont.addEventListener('change', function () {
        const ex = selectedExtra();
        if (!ex) return;
        ex.font_size = round1(clamp(parseFloat(extraFont.value) || 40, 12, 110));
        extraFont.value = ex.font_size;
        syncHidden(false);
        renderEditor();
        schedulePreview();
    });
    extraAlign.addEventListener('change', function () {
        const ex = selectedExtra();
        if (!ex) return;
        ex.align = extraAlign.value;
        syncHidden(false);
        renderEditor();
        schedulePreview();
    });
    extraColorSelect.addEventListener('change', function () {
        const ex = selectedExtra();
        if (!ex) return;
        ex.color = extraColorSelect.value;
        syncHidden(false);
        renderEditor();
        schedulePreview();
    });
    extraBold.addEventListener('change', function () {
        const ex = selectedExtra();
        if (!ex) return;
        ex.bold = extraBold.checked;
        syncHidden(false);
        renderEditor();
        schedulePreview();
    });
    extraDelete.addEventListener('click', function () {
        if (!selected || selected.type !== 'extra') return;
        layout.extras = layout.extras.filter(function (ex) { return ex.id !== selected.key; });
        selected = null;
        syncHidden(false);
        renderEditor();
        updateProperties();
        requestPreview();
    });

    btnAddText.addEventListener('click', function () {
        const id = 'extra_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 5);
        layout.extras.push({
            id: id,
            text: 'Texto adicional',
            x: 200,
            y: 1500,
            w: 800,
            h: 70,
            font_size: 44,
            bold: true,
            align: 'center',
            color: 'auto',
            visible: true
        });
        selected = { type: 'extra', key: id };
        syncHidden(false);
        renderEditor();
        updateProperties();
        extraText.focus();
        extraText.select();
        requestPreview();
    });

    blockReset.addEventListener('click', function () {
        if (!selected || selected.type !== 'block') return;
        layout.blocks[selected.key] = { dx: 0, dy: 0 };
        syncHidden(false);
        renderEditor();
        requestPreview();
    });

    btnResetLayout.addEventListener('click', function () {
        if (!confirm('¿Restablecer el diseño gráfico del afiche a su posición original y quitar los textos adicionales?')) return;
        blockKeys.forEach(function (key) {
            layout.blocks[key] = { dx: 0, dy: 0 };
        });
        layout.extras = [];
        selected = null;
        syncHidden(true);
        renderEditor();
        updateProperties();
        setEditorStatus('Diseño restablecido.', false);
        requestPreview();
    });

    btnRefreshPreview.addEventListener('click', function () {
        requestPreview();
    });

    styleSelect.addEventListener('change', function () {
        renderEditor();
        requestPreview();
    });

    renderEditor();
    updateProperties();
})();
</script>
@endpush
@endsection
