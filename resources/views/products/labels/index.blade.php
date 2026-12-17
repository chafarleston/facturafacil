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
                                                {{ old('tamano', '50x25') === $sizeKey ? 'selected' : '' }}>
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
                            <input type="checkbox" class="custom-control-input" id="modoEdicion" name="modo_edicion" value="1" {{ old('modo_edicion') ? 'checked' : '' }}>
                            <label class="custom-control-label" for="modoEdicion">
                                <strong>Modo edición de etiqueta</strong> <span class="text-muted">(agrandar texto/código de barras o agregar un texto)</span>
                            </label>
                        </div>
                    </div>
                    <div id="edicionControles" class="row" style="display:none;">
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label for="escalaTexto">Tamaño del texto (descripción y precio)</label>
                                <select name="escala_texto" id="escalaTexto" class="form-control form-control-sm" disabled>
                                    <option value="0.85" {{ (string) old('escala_texto', '1') === '0.85' ? 'selected' : '' }}>Pequeño (85%)</option>
                                    <option value="1" {{ (string) old('escala_texto', '1') === '1' ? 'selected' : '' }}>Normal (100%)</option>
                                    <option value="1.25" {{ (string) old('escala_texto', '1') === '1.25' ? 'selected' : '' }}>Grande (125%)</option>
                                    <option value="1.5" {{ (string) old('escala_texto', '1') === '1.5' ? 'selected' : '' }}>Muy grande (150%)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label for="escalaCodigo">Tamaño del código de barras</label>
                                <select name="escala_codigo" id="escalaCodigo" class="form-control form-control-sm" disabled>
                                    <option value="0.85" {{ (string) old('escala_codigo', '1') === '0.85' ? 'selected' : '' }}>Pequeño (85%)</option>
                                    <option value="1" {{ (string) old('escala_codigo', '1') === '1' ? 'selected' : '' }}>Normal (100%)</option>
                                    <option value="1.25" {{ (string) old('escala_codigo', '1') === '1.25' ? 'selected' : '' }}>Grande (125%)</option>
                                    <option value="1.5" {{ (string) old('escala_codigo', '1') === '1.5' ? 'selected' : '' }}>Muy grande (150%)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group mb-2">
                                <label for="textoExtra">Texto adicional (opcional)</label>
                                <input type="text" name="texto_extra" id="textoExtra" class="form-control form-control-sm" maxlength="80"
                                       value="{{ old('texto_extra') }}" placeholder="Ej: OFERTA, PRECIO MAYORISTA, CONTADO" disabled>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="label-size-help mb-0">
                                Los ajustes se aplican a todas las etiquetas de esta generación. El texto adicional aparece debajo de la descripción y se ajusta a una línea.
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
    const modoEdicion = document.getElementById('modoEdicion');
    const edicionControles = document.getElementById('edicionControles');
    const rows = Array.from(document.querySelectorAll('.label-product-row'));

    function syncEdition() {
        const enabled = !!(modoEdicion && modoEdicion.checked);
        if (edicionControles) edicionControles.style.display = enabled ? '' : 'none';
        if (edicionControles) {
            edicionControles.querySelectorAll('select, input').forEach(function (control) {
                control.disabled = !enabled;
            });
        }
    }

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

    if (modoEdicion) modoEdicion.addEventListener('change', syncEdition);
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
    syncEdition();
    updateSummary();
})();
</script>
@endpush
