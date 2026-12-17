@extends('layouts.admin')
@section('title', 'Generar Etiquetas')
@section('page_title', 'Generar Etiquetas')

@push('styles')
<style>
    .labels-products-wrap {
        max-height: 58vh;
        overflow-y: auto;
    }
    .labels-products-wrap table {
        margin-bottom: 0;
    }
    .labels-products-wrap thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f4f6f9;
    }
    .label-product-row.selected {
        background-color: #eef7ff;
    }
    .label-product-row .copies-input {
        width: 76px;
    }
    .labels-summary {
        display: flex;
        flex-wrap: wrap;
        gap: 16px;
        align-items: center;
        font-size: 13px;
    }
    .labels-summary strong {
        color: #0056b3;
    }
    .label-size-help {
        font-size: 12px;
        color: #6c757d;
        margin-top: 4px;
    }
    .label-canvas {
        position: relative;
        background: #ffffff;
        border: 1px solid #adb5bd;
        box-shadow: 0 2px 8px rgba(0,0,0,.08);
        margin: 0 auto;
        user-select: none;
    }
    .label-editor-el {
        position: absolute;
        box-sizing: border-box;
        border: 1px dashed #6c757d;
        cursor: move;
        background: rgba(0, 123, 255, 0.03);
    }
    .label-editor-el.selected {
        border: 2px solid #007bff;
        background: rgba(0, 123, 255, 0.08);
        z-index: 5;
    }
    .label-editor-el .editor-content {
        width: 100%;
        height: 100%;
        overflow: hidden;
        pointer-events: none;
    }
    .label-editor-el .editor-resize-handle {
        position: absolute;
        right: -6px;
        bottom: -6px;
        width: 12px;
        height: 12px;
        background: #007bff;
        border: 1px solid #ffffff;
        border-radius: 2px;
        cursor: nwse-resize;
        z-index: 6;
    }
    .label-editor-el .editor-tag {
        position: absolute;
        left: 0;
        top: -18px;
        font-size: 10px;
        background: #007bff;
        color: #fff;
        padding: 1px 4px;
        border-radius: 2px;
        white-space: nowrap;
        display: none;
    }
    .label-editor-el.selected .editor-tag {
        display: block;
    }
</style>
@endpush

@section('content')
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="labelsForm" method="POST" action="{{ route('products.labels.pdf') }}" target="_blank">
    @csrf
    <div class="row">
        <div class="col-12">
            <div class="card card-primary">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-tags"></i> Opciones de etiqueta e impresión</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="formato">Formato de impresión</label>
                                <select name="formato" id="formato" class="form-control form-control-sm" required>
                                    @foreach($modes as $modeKey => $mode)
                                        <option value="{{ $modeKey }}"
                                                data-ayuda="{{ $mode['ayuda'] }}"
                                                {{ old('formato', 'rollo_1') === $modeKey ? 'selected' : '' }}>
                                            {{ $mode['nombre'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="modeHelp" class="label-size-help"></div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label for="tamano">Medida de etiqueta</label>
                                <select name="tamano" id="tamano" class="form-control form-control-sm" required>
                                    @foreach($sizes as $sizeKey => $size)
                                        <option value="{{ $sizeKey }}"
                                                data-width="{{ $size['width'] }}"
                                                data-info="{{ $size['nombre'] }} ({{ $size['pulgadas'] }}) · {{ $size['uso'] }} Datos: {{ $size['datos'] }}"
                                                {{ old('tamano', request('tamano', '50x25')) === $sizeKey ? 'selected' : '' }}>
                                            {{ $size['nombre'] }} ({{ $size['pulgadas'] }}) — {{ $size['uso'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <div id="sizeInfo" class="label-size-help"></div>
                            </div>
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <div class="callout callout-info mb-0 py-2 px-3" style="font-size:12px;">
                                <strong>Rollos 110 mm:</strong> 2 columnas soporta etiquetas de hasta 50 mm de ancho (p. ej. 50 x 25 mm).
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-light border mb-0 py-2" style="font-size:12px;">
                        Cada etiqueta incluye <strong>descripción</strong>, <strong>precio</strong> y <strong>código de barras Code 128</strong>.
                        Si el producto no tiene código de barras, se usa su código interno.
                    </div>
                    <hr class="my-3">
                    <div class="form-group mb-2">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="modoGrafico" name="modo_grafico" value="1" {{ old('modo_grafico') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="modoGrafico">
                                <strong>Editor gráfico de etiqueta</strong> <span class="text-muted">(mover, redimensionar, agrandar texto/código y agregar texto)</span>
                            </label>
                        </div>
                    </div>
                    <input type="hidden" name="diseno" id="disenoInput" value="{{ old('diseno') }}">
                    <div id="editorGrafico" style="display:none;">
                        <div class="row">
                            <div class="col-lg-8 mb-3">
                                <div class="border rounded bg-light p-3 text-center" style="overflow:auto;">
                                    <div id="labelCanvas" class="label-canvas"></div>
                                    <div class="label-size-help mt-2">
                                        Arrastra un elemento para moverlo y usa el cuadro azul inferior derecho para cambiar su tamaño. Haz clic para ajustar letra, alineación o texto.
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="card card-body bg-light mb-2">
                                    <h6 class="mb-2"><i class="fas fa-save"></i> Plantillas de etiqueta</h6>
                                    <div class="form-group mb-2">
                                        <label for="plantillaSelect">Plantilla guardada</label>
                                        <select id="plantillaSelect" class="form-control form-control-sm"></select>
                                    </div>
                                    <div class="form-group mb-2">
                                        <label for="plantillaNombre">Nombre de plantilla</label>
                                        <input type="text" id="plantillaNombre" class="form-control form-control-sm" maxlength="80" placeholder="Ej: Oferta 50x25">
                                    </div>
                                    <div class="custom-control custom-checkbox mb-2">
                                        <input type="checkbox" id="plantillaPredeterminada" class="custom-control-input">
                                        <label class="custom-control-label" for="plantillaPredeterminada" style="font-size:12px;">Usar como predeterminada para esta medida</label>
                                    </div>
                                    <div class="d-flex flex-wrap" style="gap:6px;">
                                        <button type="button" class="btn btn-primary btn-sm" id="btnGuardarPlantilla">
                                            <i class="fas fa-save"></i> Guardar plantilla
                                        </button>
                                        <button type="button" class="btn btn-success btn-sm" id="btnActualizarPlantilla" style="display:none;">
                                            <i class="fas fa-sync"></i> Actualizar
                                        </button>
                                        <button type="button" class="btn btn-outline-danger btn-sm" id="btnEliminarPlantilla" style="display:none;">
                                            <i class="fas fa-trash"></i> Eliminar
                                        </button>
                                    </div>
                                    <div id="plantillaStatus" class="label-size-help"></div>
                                </div>
                                <div class="card card-body bg-light mb-2" id="propiedadesPanel">
                                    <div id="sinSeleccion" class="text-muted" style="font-size:12px;">
                                        Selecciona un elemento de la etiqueta para editarlo.
                                    </div>
                                    <div id="propiedadesElemento" style="display:none;">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong id="elementoNombre"></strong>
                                            <span class="badge badge-info" id="elementoBadge"></span>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-6">
                                                <label for="propX">X (mm)</label>
                                                <input type="number" step="0.1" id="propX" class="form-control form-control-sm">
                                            </div>
                                            <div class="form-group col-6">
                                                <label for="propY">Y (mm)</label>
                                                <input type="number" step="0.1" id="propY" class="form-control form-control-sm">
                                            </div>
                                            <div class="form-group col-6">
                                                <label for="propW">Ancho (mm)</label>
                                                <input type="number" step="0.1" id="propW" class="form-control form-control-sm">
                                            </div>
                                            <div class="form-group col-6">
                                                <label for="propH">Alto (mm)</label>
                                                <input type="number" step="0.1" id="propH" class="form-control form-control-sm">
                                            </div>
                                            <div class="form-group col-6">
                                                <label for="propFont">Tamaño letra (pt)</label>
                                                <input type="number" step="0.5" min="3" max="30" id="propFont" class="form-control form-control-sm">
                                            </div>
                                            <div class="form-group col-6">
                                                <label for="propAlign">Alineación</label>
                                                <select id="propAlign" class="form-control form-control-sm">
                                                    <option value="left">Izquierda</option>
                                                    <option value="center">Centro</option>
                                                    <option value="right">Derecha</option>
                                                </select>
                                            </div>
                                            <div class="form-group col-12" id="propExtraWrap" style="display:none;">
                                                <label for="propExtraText">Texto adicional</label>
                                                <input type="text" id="propExtraText" class="form-control form-control-sm" maxlength="80" placeholder="Ej: OFERTA, PRECIO MAYORISTA">
                                                <div class="custom-control custom-checkbox mt-1">
                                                    <input type="checkbox" id="propExtraVisible" class="custom-control-input">
                                                    <label class="custom-control-label" for="propExtraVisible" style="font-size:12px;">Mostrar texto adicional</label>
                                                </div>
                                            </div>
                                            <div class="form-group col-12 mb-0" id="propBoldWrap">
                                                <div class="custom-control custom-checkbox">
                                                    <input type="checkbox" id="propBold" class="custom-control-input">
                                                    <label class="custom-control-label" for="propBold">Negrita</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <hr class="my-2">
                                    <div class="d-flex flex-wrap" style="gap:6px;">
                                        <button type="button" class="btn btn-outline-info btn-sm" id="btnAgregarTexto">
                                            <i class="fas fa-plus"></i> Agregar texto
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnResetLayout">
                                            <i class="fas fa-undo"></i> Restablecer
                                        </button>
                                    </div>
                                </div>
                                <div class="label-size-help">
                                    El diseño se guarda al generar el PDF y se aplica a todas las etiquetas de esta medida.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-box"></i> Productos ({{ $products->count() }})</h3>
                </div>
                <div class="card-body pb-2">
                    <div class="row align-items-end">
                        <div class="col-md-5">
                            <div class="form-group mb-2">
                                <label for="labelSearch">Buscar producto</label>
                                <input type="text" id="labelSearch" class="form-control form-control-sm" placeholder="Descripción, código o código de barras...">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label for="labelCategory">Categoría</label>
                                <select id="labelCategory" class="form-control form-control-sm">
                                    <option value="">Todas las categorías</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3 text-md-right mb-2">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnSelectVisible">
                                <i class="fas fa-check-double"></i> Seleccionar visibles
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnClearSelection">
                                <i class="fas fa-eraser"></i> Limpiar
                            </button>
                        </div>
                    </div>

                    <div class="card card-body py-2 px-3 mb-2 bg-light">
                        <div class="labels-summary">
                            <span><i class="fas fa-check-square text-primary"></i> Productos seleccionados: <strong id="selectedCount">0</strong></span>
                            <span><i class="fas fa-tags text-success"></i> Total de etiquetas: <strong id="totalLabels">0</strong></span>
                            <span class="text-muted">Máximo {{ \App\Services\ProductLabelService::MAX_LABELS }} etiquetas por PDF.</span>
                        </div>
                    </div>
                </div>

                <div class="card-body table-responsive p-0">
                    <div class="labels-products-wrap">
                        <table class="table table-sm table-hover" id="labelsTable">
                            <thead>
                                <tr>
                                    <th style="width:38px;">
                                        <input type="checkbox" id="checkAllVisible" title="Seleccionar todos los productos visibles">
                                    </th>
                                    <th>Código</th>
                                    <th>Cód. Barras</th>
                                    <th>Descripción</th>
                                    <th>Categoría</th>
                                    <th class="text-right">Precio</th>
                                    <th style="width:112px;">Copias</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($products as $product)
                                    @php
                                        $searchText = trim(($product->descripcion ?? '') . ' ' . ($product->codigo ?? '') . ' ' . ($product->codigo_barras ?? ''));
                                    @endphp
                                    <tr class="label-product-row"
                                        data-category="{{ $product->category_id ?? '' }}"
                                        data-search="{{ $searchText }}">
                                        <td>
                                            <input type="checkbox"
                                                   class="product-check"
                                                   name="product_ids[]"
                                                   value="{{ $product->id }}"
                                                   data-id="{{ $product->id }}"
                                                   {{ in_array((string) $product->id, array_map('strval', (array) old('product_ids', [])), true) ? 'checked' : '' }}>
                                        </td>
                                        <td>{{ $product->codigo }}</td>
                                        <td>{{ $product->codigo_barras ?: '-' }}</td>
                                        <td>{{ $product->descripcion }}</td>
                                        <td>{{ $product->category->nombre ?? 'Sin categoría' }}</td>
                                        <td class="text-right">S/ {{ number_format((float) $product->precio, 2) }}</td>
                                        <td>
                                            <input type="number"
                                                   class="form-control form-control-sm copies-input"
                                                   name="copies[{{ $product->id }}]"
                                                   value="{{ old('copies.' . $product->id, 1) }}"
                                                   min="1" max="500" step="1">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">No hay productos activos para mostrar.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer d-flex flex-wrap align-items-center justify-content-between">
                    <div class="text-muted" style="font-size:12px;">
                        <i class="fas fa-info-circle"></i> El PDF se abre en una pestaña nueva; para imprimir en térmica seleccione el formato de rollo y la medida exacta de su etiqueta.
                    </div>
                    <div class="mt-2 mt-md-0">
                        <button type="submit" name="accion" value="ver" class="btn btn-success btn-sm" id="btnPreviewLabels">
                            <i class="fas fa-eye"></i> Vista previa PDF
                        </button>
                        <button type="submit" name="accion" value="descargar" class="btn btn-primary btn-sm" id="btnDownloadLabels" formtarget="_self">
                            <i class="fas fa-file-download"></i> Descargar PDF
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('labelsForm');
    const formato = document.getElementById('formato');
    const tamano = document.getElementById('tamano');
    const modeHelp = document.getElementById('modeHelp');
    const sizeInfo = document.getElementById('sizeInfo');
    const search = document.getElementById('labelSearch');
    const category = document.getElementById('labelCategory');
    const checkAllVisible = document.getElementById('checkAllVisible');
    const selectedCount = document.getElementById('selectedCount');
    const totalLabels = document.getElementById('totalLabels');
    const btnPreview = document.getElementById('btnPreviewLabels');
    const btnDownload = document.getElementById('btnDownloadLabels');
    const rows = Array.from(document.querySelectorAll('.label-product-row'));

    function normalizeText(value) {
        return String(value || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    }

    function isVisible(row) {
        if (row.style.display === 'none') return false;
        return true;
    }

    function updateSummary() {
        let selected = 0;
        let total = 0;

        rows.forEach(function (row) {
            const check = row.querySelector('.product-check');
            const copies = row.querySelector('.copies-input');
            const isChecked = check && check.checked;
            row.classList.toggle('selected', isChecked);
            if (isChecked) {
                selected++;
                const qty = Math.max(1, Math.min(500, parseInt(copies.value, 10) || 1));
                total += qty;
            }
        });

        selectedCount.textContent = selected;
        totalLabels.textContent = total;
        btnPreview.disabled = selected === 0;
        btnDownload.disabled = selected === 0;
    }

    function applyFilters() {
        const term = normalizeText(search.value.trim());
        const cat = category.value;

        rows.forEach(function (row) {
            const matchesText = !term || normalizeText(row.dataset.search).includes(term);
            const matchesCategory = !cat || String(row.dataset.category) === String(cat);
            row.style.display = (matchesText && matchesCategory) ? '' : 'none';
        });

        checkAllVisible.checked = false;
    }

    function updateHelp() {
        const modeOption = formato.options[formato.selectedIndex];
        const sizeOption = tamano.options[tamano.selectedIndex];
        modeHelp.textContent = modeOption ? modeOption.dataset.ayuda : '';
        sizeInfo.textContent = sizeOption ? sizeOption.dataset.info : '';
    }

    function syncRollTwoCompatibility() {
        const twoCols = formato.value === 'rollo_2';
        Array.from(tamano.options).forEach(function (opt) {
            const width = parseFloat(opt.dataset.width) || 0;
            const incompatible = twoCols && width > 50;
            opt.disabled = incompatible;
        });

        const selected = tamano.options[tamano.selectedIndex];
        if (selected && selected.disabled) {
            const fallback = Array.from(tamano.options).find(function (opt) { return !opt.disabled; });
            if (fallback) tamano.value = fallback.value;
        }
    }

    formato.addEventListener('change', function () {
        syncRollTwoCompatibility();
        updateHelp();
    });
    tamano.addEventListener('change', updateHelp);
    search.addEventListener('input', applyFilters);
    category.addEventListener('change', applyFilters);

    checkAllVisible.addEventListener('change', function () {
        rows.forEach(function (row) {
            if (!isVisible(row)) return;
            const check = row.querySelector('.product-check');
            if (check) check.checked = checkAllVisible.checked;
        });
        updateSummary();
    });

    document.getElementById('btnSelectVisible').addEventListener('click', function () {
        rows.forEach(function (row) {
            if (!isVisible(row)) return;
            const check = row.querySelector('.product-check');
            if (check) check.checked = true;
        });
        checkAllVisible.checked = false;
        updateSummary();
    });

    document.getElementById('btnClearSelection').addEventListener('click', function () {
        rows.forEach(function (row) {
            const check = row.querySelector('.product-check');
            if (check) check.checked = false;
        });
        checkAllVisible.checked = false;
        updateSummary();
    });

    rows.forEach(function (row) {
        const check = row.querySelector('.product-check');
        const copies = row.querySelector('.copies-input');
        if (check) check.addEventListener('change', updateSummary);
        if (copies) {
            copies.addEventListener('input', updateSummary);
            copies.addEventListener('change', function () {
                const qty = Math.max(1, Math.min(500, parseInt(copies.value, 10) || 1));
                copies.value = qty;
                updateSummary();
            });
        }
    });

    form.addEventListener('submit', function (event) {
        if (!rows.some(function (row) { return row.querySelector('.product-check')?.checked; })) {
            event.preventDefault();
            alert('Seleccione al menos un producto para generar etiquetas.');
        }
    });

    syncRollTwoCompatibility();
    updateHelp();
    updateSummary();
})();
</script>
@endpush

@push('scripts')
<script>
(function () {
    const sizesData = {!! json_encode($sizes, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const layoutsBase = {!! json_encode($layouts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const previewData = {!! json_encode($preview, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    let templatesData = {!! json_encode($templates, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
    const oldInputFlag = {!! json_encode($oldInput) !!};
    const templateStoreUrl = {!! json_encode(route('products.labels.templates.store')) !!};
    const templateBaseUrl = {!! json_encode(url('/products/labels/templates')) !!};

    const scale = 7;
    const canvas = document.getElementById('labelCanvas');
    const modoGrafico = document.getElementById('modoGrafico');
    const editorGrafico = document.getElementById('editorGrafico');
    const disenoInput = document.getElementById('disenoInput');
    const sizeSelect = document.getElementById('tamano');
    const sinSeleccion = document.getElementById('sinSeleccion');
    const propiedadesElemento = document.getElementById('propiedadesElemento');
    const elementoNombre = document.getElementById('elementoNombre');
    const elementoBadge = document.getElementById('elementoBadge');
    const propX = document.getElementById('propX');
    const propY = document.getElementById('propY');
    const propW = document.getElementById('propW');
    const propH = document.getElementById('propH');
    const propFont = document.getElementById('propFont');
    const propAlign = document.getElementById('propAlign');
    const propBold = document.getElementById('propBold');
    const propBoldWrap = document.getElementById('propBoldWrap');
    const propExtraWrap = document.getElementById('propExtraWrap');
    const propExtraText = document.getElementById('propExtraText');
    const propExtraVisible = document.getElementById('propExtraVisible');
    const btnAgregarTexto = document.getElementById('btnAgregarTexto');
    const btnResetLayout = document.getElementById('btnResetLayout');
    const plantillaSelect = document.getElementById('plantillaSelect');
    const plantillaNombre = document.getElementById('plantillaNombre');
    const plantillaPredeterminada = document.getElementById('plantillaPredeterminada');
    const btnGuardarPlantilla = document.getElementById('btnGuardarPlantilla');
    const btnActualizarPlantilla = document.getElementById('btnActualizarPlantilla');
    const btnEliminarPlantilla = document.getElementById('btnEliminarPlantilla');
    const plantillaStatus = document.getElementById('plantillaStatus');

    if (!canvas || !modoGrafico || !disenoInput) return;

    const labelsMap = {
        descripcion: 'Descripción',
        precio: 'Precio',
        codigo: 'Código de barras',
        extra: 'Texto adicional'
    };
    const layoutCache = {};
    let currentSizeKey = sizeSelect ? sizeSelect.value : '50x25';
    let layout = null;
    let selectedKey = null;
    let dragState = null;
    let currentTemplateId = null;

    function clone(obj) {
        return JSON.parse(JSON.stringify(obj));
    }

    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

    function round1(value) {
        return Math.round(value * 10) / 10;
    }

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (ch) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch];
        });
    }

    function minSize(key) {
        return key === 'codigo' ? { w: 8, h: 4 } : { w: 5, h: 2 };
    }

    function syncInput() {
        disenoInput.value = layout ? JSON.stringify(layout) : '';
    }

    function templatesForSize(sizeKey) {
        return templatesData
            .filter(function (t) { return t.size_key === sizeKey; })
            .sort(function (a, b) { return String(a.nombre).localeCompare(String(b.nombre)); });
    }

    function getTemplate(id) {
        return templatesData.find(function (t) { return Number(t.id) === Number(id); }) || null;
    }

    function refreshTemplateSelect(selectedId) {
        if (!plantillaSelect) return;
        plantillaSelect.innerHTML = '';
        const base = document.createElement('option');
        base.value = '';
        base.textContent = 'Diseño base (sin plantilla)';
        plantillaSelect.appendChild(base);
        templatesForSize(currentSizeKey).forEach(function (t) {
            const opt = document.createElement('option');
            opt.value = String(t.id);
            opt.textContent = t.nombre + (t.es_predeterminada ? ' (predeterminada)' : '');
            plantillaSelect.appendChild(opt);
        });
        plantillaSelect.value = selectedId ? String(selectedId) : '';
        if (plantillaSelect.value !== String(selectedId || '')) {
            plantillaSelect.value = '';
        }
    }

    function updateTemplateUI() {
        const t = currentTemplateId ? getTemplate(currentTemplateId) : null;
        if (btnActualizarPlantilla) btnActualizarPlantilla.style.display = t ? '' : 'none';
        if (btnEliminarPlantilla) btnEliminarPlantilla.style.display = t ? '' : 'none';
        if (t) {
            if (document.activeElement !== plantillaNombre) plantillaNombre.value = t.nombre;
            plantillaPredeterminada.checked = !!t.es_predeterminada;
        } else {
            plantillaPredeterminada.checked = false;
        }
    }

    function showTemplateStatus(message, isError) {
        if (!plantillaStatus) return;
        plantillaStatus.textContent = message || '';
        plantillaStatus.style.color = isError ? '#dc3545' : '#28a745';
    }

    async function templateRequest(url, method, payload) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrf
            },
            credentials: 'same-origin'
        };
        if (method !== 'DELETE' && payload !== undefined) {
            options.body = JSON.stringify(payload);
        }
        const response = await fetch(url, options);
        let data = {};
        try { data = await response.json(); } catch (e) {}
        if (!response.ok || data.success === false) {
            throw new Error(data.message || 'No se pudo completar la operación con la plantilla.');
        }
        return data;
    }

    function updateProperties() {
        if (!selectedKey || !layout || !layout[selectedKey]) {
            sinSeleccion.style.display = '';
            propiedadesElemento.style.display = 'none';
            return;
        }
        sinSeleccion.style.display = 'none';
        propiedadesElemento.style.display = '';
        const el = layout[selectedKey];
        elementoNombre.textContent = labelsMap[selectedKey] || selectedKey;
        elementoBadge.textContent = selectedKey === 'extra' ? (el.visible ? 'Visible' : 'Oculto') : 'Elemento';
        propX.value = el.x;
        propY.value = el.y;
        propW.value = el.w;
        propH.value = el.h;
        propFont.value = el.font_size;
        propAlign.value = el.align || 'left';
        propBold.checked = !!el.bold;
        propBoldWrap.style.display = selectedKey === 'codigo' ? 'none' : '';
        propExtraWrap.style.display = selectedKey === 'extra' ? '' : 'none';
        propExtraText.value = el.text || '';
        propExtraVisible.checked = !!el.visible;
    }

    function renderCanvas() {
        if (!modoGrafico.checked || !layout || !sizesData[currentSizeKey]) return;
        const size = sizesData[currentSizeKey];
        canvas.style.width = (size.width * scale) + 'px';
        canvas.style.height = (size.height * scale) + 'px';
        canvas.innerHTML = '';

        ['descripcion', 'precio', 'codigo', 'extra'].forEach(function (key) {
            const el = layout[key];
            if (!el) return;
            if (key === 'extra' && !el.visible) return;

            const node = document.createElement('div');
            node.className = 'label-editor-el' + (selectedKey === key ? ' selected' : '');
            node.dataset.key = key;
            node.style.left = (el.x * scale) + 'px';
            node.style.top = (el.y * scale) + 'px';
            node.style.width = (el.w * scale) + 'px';
            node.style.height = (el.h * scale) + 'px';

            const tag = document.createElement('span');
            tag.className = 'editor-tag';
            tag.textContent = labelsMap[key] || key;
            node.appendChild(tag);

            const content = document.createElement('div');
            content.className = 'editor-content';

            if (key === 'codigo') {
                const fontPx = Math.max(5, el.font_size * 0.352778 * scale);
                const codeLine = Math.min(el.h * scale * 0.45, fontPx * 1.2);
                const imageHeight = Math.max(4, el.h * scale - codeLine);
                content.innerHTML = '<div style="width:100%;height:' + imageHeight + 'px;overflow:hidden;">' +
                    '<img src="' + (previewData.barcode_image || '') + '" style="width:100%;height:100%;display:block;object-fit:fill;" alt="Código de barras"></div>' +
                    '<div style="font-size:' + fontPx + 'px;line-height:1.1;text-align:' + (el.align || 'center') + ';white-space:nowrap;overflow:hidden;">' +
                    escapeHtml(previewData.barcode_text || '') + '</div>';
            } else {
                const fontPx = Math.max(6, el.font_size * 0.352778 * scale);
                let text = previewData.descripcion || 'Producto de ejemplo';
                if (key === 'precio') text = previewData.precio || 'S/ 12.50';
                if (key === 'extra') text = el.text || 'Texto adicional';
                content.style.fontSize = fontPx + 'px';
                content.style.fontWeight = el.bold ? '700' : '400';
                content.style.textAlign = el.align || 'left';
                content.style.lineHeight = key === 'precio' ? '1' : '1.08';
                content.style.whiteSpace = key === 'precio' ? 'nowrap' : 'pre-wrap';
                content.style.wordBreak = 'break-word';
                content.textContent = text;
            }

            node.appendChild(content);

            const handle = document.createElement('span');
            handle.className = 'editor-resize-handle';
            handle.title = 'Redimensionar';
            node.appendChild(handle);

            node.addEventListener('pointerdown', function (ev) {
                startInteraction(ev, key, false);
            });
            handle.addEventListener('pointerdown', function (ev) {
                ev.stopPropagation();
                startInteraction(ev, key, true);
            });

            canvas.appendChild(node);
        });
    }

    function onPointerMove(ev) {
        if (!dragState) return;
        const dx = (ev.clientX - dragState.startX) / scale;
        const dy = (ev.clientY - dragState.startY) / scale;
        const el = layout[dragState.key];
        const origin = dragState.origin;
        const size = dragState.size;
        if (dragState.resizing) {
            el.w = round1(clamp(origin.w + dx, dragState.min.w, size.width - origin.x));
            el.h = round1(clamp(origin.h + dy, dragState.min.h, size.height - origin.y));
        } else {
            el.x = round1(clamp(origin.x + dx, 0, size.width - el.w));
            el.y = round1(clamp(origin.y + dy, 0, size.height - el.h));
        }
        renderCanvas();
        updateProperties();
        syncInput();
    }

    function onPointerUp() {
        dragState = null;
        window.removeEventListener('pointermove', onPointerMove);
    }

    function startInteraction(ev, key, resizing) {
        if (!modoGrafico.checked || (ev.button !== undefined && ev.button !== 0)) return;
        ev.preventDefault();
        selectedKey = key;
        renderCanvas();
        updateProperties();
        const el = layout[key];
        dragState = {
            key: key,
            resizing: resizing,
            startX: ev.clientX,
            startY: ev.clientY,
            origin: { x: el.x, y: el.y, w: el.w, h: el.h },
            min: minSize(key),
            size: sizesData[currentSizeKey]
        };
        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', onPointerUp, { once: true });
    }

    function applyProperties(updateInputs) {
        if (!selectedKey || !layout || !layout[selectedKey]) return;
        const size = sizesData[currentSizeKey];
        const el = layout[selectedKey];
        const mins = minSize(selectedKey);
        el.w = round1(clamp(parseFloat(propW.value) || el.w, mins.w, size.width));
        el.h = round1(clamp(parseFloat(propH.value) || el.h, mins.h, size.height));
        el.x = round1(clamp(parseFloat(propX.value) || 0, 0, Math.max(0, size.width - el.w)));
        el.y = round1(clamp(parseFloat(propY.value) || 0, 0, Math.max(0, size.height - el.h)));
        el.font_size = round1(clamp(parseFloat(propFont.value) || el.font_size, 3, 30));
        el.align = propAlign.value;
        el.bold = propBold.checked;
        if (selectedKey === 'extra') {
            el.text = propExtraText.value;
            el.visible = propExtraVisible.checked || el.text.trim() !== '';
            if (!el.visible) {
                selectedKey = null;
            }
        }
        if (updateInputs) updateProperties();
        renderCanvas();
        syncInput();
    }

    [propX, propY, propW, propH, propFont].forEach(function (input) {
        input.addEventListener('input', function () { applyProperties(false); });
        input.addEventListener('change', function () { applyProperties(true); });
    });
    propAlign.addEventListener('change', function () { applyProperties(false); });
    propBold.addEventListener('change', function () { applyProperties(false); });
    propExtraText.addEventListener('input', function () {
        if (selectedKey !== 'extra' || !layout) return;
        layout.extra.text = propExtraText.value;
        if (layout.extra.text.trim() !== '') layout.extra.visible = true;
        renderCanvas();
        syncInput();
    });
    propExtraText.addEventListener('change', function () { applyProperties(true); });
    propExtraVisible.addEventListener('change', function () { applyProperties(true); });

    btnAgregarTexto.addEventListener('click', function () {
        if (!layout) return;
        if (!layout.extra.text) layout.extra.text = 'OFERTA';
        layout.extra.visible = true;
        selectedKey = 'extra';
        renderCanvas();
        updateProperties();
        syncInput();
        propExtraText.focus();
    });

    btnResetLayout.addEventListener('click', function () {
        if (!layoutsBase[currentSizeKey]) return;
        layout = clone(layoutsBase[currentSizeKey]);
        layoutCache[currentSizeKey] = clone(layout);
        currentTemplateId = null;
        plantillaNombre.value = '';
        plantillaPredeterminada.checked = false;
        selectedKey = null;
        refreshTemplateSelect(null);
        updateTemplateUI();
        renderCanvas();
        updateProperties();
        syncInput();
        showTemplateStatus('Diseño base restablecido.', false);
    });

    function loadLayoutForKey(key, saved) {
        currentSizeKey = key;
        let chosenTemplate = null;
        if (saved) {
            layout = clone(saved);
        } else if (layoutCache[key]) {
            layout = clone(layoutCache[key]);
        } else {
            chosenTemplate = templatesForSize(key).find(function (t) { return t.es_predeterminada; }) || null;
            layout = clone(chosenTemplate ? chosenTemplate.layout_json : layoutsBase[key]);
        }
        layoutCache[key] = clone(layout);
        currentTemplateId = chosenTemplate ? chosenTemplate.id : null;
        plantillaNombre.value = chosenTemplate ? chosenTemplate.nombre : '';
        plantillaPredeterminada.checked = !!(chosenTemplate && chosenTemplate.es_predeterminada);
        selectedKey = null;
        refreshTemplateSelect(currentTemplateId);
        updateTemplateUI();
        renderCanvas();
        updateProperties();
        syncInput();
    }

    function syncGrafico() {
        const enabled = !!modoGrafico.checked;
        if (editorGrafico) editorGrafico.style.display = enabled ? '' : 'none';
        if (!enabled) return;
        if (!layout || !sizesData[currentSizeKey]) {
            loadLayoutForKey(currentSizeKey, null);
        } else {
            refreshTemplateSelect(currentTemplateId);
            updateTemplateUI();
            renderCanvas();
            updateProperties();
            syncInput();
        }
    }

    modoGrafico.addEventListener('change', syncGrafico);

    if (sizeSelect) {
        sizeSelect.addEventListener('change', function () {
            if (!modoGrafico.checked) return;
            if (layout) layoutCache[currentSizeKey] = clone(layout);
            loadLayoutForKey(sizeSelect.value, null);
            showTemplateStatus('', false);
        });
    }

    if (plantillaSelect) {
        plantillaSelect.addEventListener('change', function () {
            const id = parseInt(plantillaSelect.value, 10);
            if (!id) {
                currentTemplateId = null;
                layout = clone(layoutsBase[currentSizeKey]);
                layoutCache[currentSizeKey] = clone(layout);
                plantillaNombre.value = '';
                plantillaPredeterminada.checked = false;
                selectedKey = null;
                renderCanvas();
                updateProperties();
                syncInput();
                updateTemplateUI();
                showTemplateStatus('Diseño base cargado.', false);
                return;
            }
            const template = getTemplate(id);
            if (!template) return;
            currentTemplateId = template.id;
            layout = clone(template.layout_json);
            layoutCache[currentSizeKey] = clone(layout);
            plantillaNombre.value = template.nombre;
            plantillaPredeterminada.checked = !!template.es_predeterminada;
            selectedKey = null;
            renderCanvas();
            updateProperties();
            syncInput();
            updateTemplateUI();
            showTemplateStatus('Plantilla "' + template.nombre + '" cargada.', false);
        });
    }

    if (btnGuardarPlantilla) {
        btnGuardarPlantilla.addEventListener('click', async function () {
            if (!layout) return;
            const nombre = plantillaNombre.value.trim();
            if (!nombre) {
                showTemplateStatus('Escriba un nombre para la plantilla.', true);
                plantillaNombre.focus();
                return;
            }
            try {
                syncInput();
                const data = await templateRequest(templateStoreUrl, 'POST', {
                    nombre: nombre,
                    size_key: currentSizeKey,
                    diseno: JSON.stringify(layout),
                    es_predeterminada: plantillaPredeterminada.checked
                });
                const template = data.template;
                if (template.es_predeterminada) {
                    templatesData.forEach(function (t) {
                        if (t.size_key === template.size_key && Number(t.id) !== Number(template.id)) {
                            t.es_predeterminada = false;
                        }
                    });
                }
                const index = templatesData.findIndex(function (t) { return Number(t.id) === Number(template.id); });
                if (index >= 0) templatesData[index] = template; else templatesData.push(template);
                currentTemplateId = template.id;
                layoutCache[currentSizeKey] = clone(layout);
                refreshTemplateSelect(currentTemplateId);
                updateTemplateUI();
                showTemplateStatus(data.message || 'Plantilla guardada correctamente.', false);
            } catch (e) {
                showTemplateStatus(e.message || 'No se pudo guardar la plantilla.', true);
            }
        });
    }

    if (btnActualizarPlantilla) {
        btnActualizarPlantilla.addEventListener('click', async function () {
            if (!layout || !currentTemplateId) return;
            const nombre = plantillaNombre.value.trim();
            if (!nombre) {
                showTemplateStatus('Escriba un nombre para la plantilla.', true);
                plantillaNombre.focus();
                return;
            }
            try {
                syncInput();
                const data = await templateRequest(templateBaseUrl + '/' + currentTemplateId, 'PUT', {
                    nombre: nombre,
                    size_key: currentSizeKey,
                    diseno: JSON.stringify(layout),
                    es_predeterminada: plantillaPredeterminada.checked
                });
                const template = data.template;
                if (template.es_predeterminada) {
                    templatesData.forEach(function (t) {
                        if (t.size_key === template.size_key && Number(t.id) !== Number(template.id)) {
                            t.es_predeterminada = false;
                        }
                    });
                }
                const index = templatesData.findIndex(function (t) { return Number(t.id) === Number(template.id); });
                if (index >= 0) templatesData[index] = template; else templatesData.push(template);
                layoutCache[currentSizeKey] = clone(layout);
                refreshTemplateSelect(currentTemplateId);
                updateTemplateUI();
                showTemplateStatus(data.message || 'Plantilla actualizada correctamente.', false);
            } catch (e) {
                showTemplateStatus(e.message || 'No se pudo actualizar la plantilla.', true);
            }
        });
    }

    if (btnEliminarPlantilla) {
        btnEliminarPlantilla.addEventListener('click', async function () {
            if (!currentTemplateId) return;
            const template = getTemplate(currentTemplateId);
            if (!template) return;
            if (!confirm('¿Eliminar la plantilla "' + template.nombre + '"? Esta acción no se puede deshacer.')) return;
            try {
                const data = await templateRequest(templateBaseUrl + '/' + currentTemplateId, 'DELETE');
                templatesData = templatesData.filter(function (t) { return Number(t.id) !== Number(template.id); });
                currentTemplateId = null;
                plantillaNombre.value = '';
                plantillaPredeterminada.checked = false;
                refreshTemplateSelect(null);
                updateTemplateUI();
                showTemplateStatus(data.message || 'Plantilla eliminada correctamente.', false);
            } catch (e) {
                showTemplateStatus(e.message || 'No se pudo eliminar la plantilla.', true);
            }
        });
    }

    // Restaurar diseño si el formulario volvió con error de validación o cargar plantilla predeterminada.
    let initialSaved = null;
    if (disenoInput.value) {
        try {
            const parsed = JSON.parse(disenoInput.value);
            if (parsed && typeof parsed === 'object') {
                initialSaved = parsed;
                layout = parsed;
                layoutCache[currentSizeKey] = clone(parsed);
            }
        } catch (e) {}
    }

    const defaultTemplate = (!oldInputFlag && !initialSaved)
        ? (templatesForSize(currentSizeKey).find(function (t) { return t.es_predeterminada; }) || null)
        : null;

    if (defaultTemplate) {
        modoGrafico.checked = true;
        layout = clone(defaultTemplate.layout_json);
        layoutCache[currentSizeKey] = clone(layout);
        currentTemplateId = defaultTemplate.id;
        plantillaNombre.value = defaultTemplate.nombre;
        plantillaPredeterminada.checked = true;
    }

    refreshTemplateSelect(currentTemplateId);
    updateTemplateUI();

    if (modoGrafico.checked) {
        syncGrafico();
    }
})();
</script>
@endpush
