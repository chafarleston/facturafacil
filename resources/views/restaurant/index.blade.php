@extends('layouts.admin')
@section('title', 'Restaurante')
@section('page_title', 'Restaurante')

@push('styles')
<style>
    body { overflow: hidden; }
    .main-footer, .content-header { display: none !important; }
    .content-wrapper { padding-top: 0 !important; }
    
    .restaurant-container {
        height: calc(100vh - 60px);
        width: 100%;
        padding: 10px;
        box-sizing: border-box;
    }
    
    .floors-section {
        height: 100%;
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    
    .floors-header {
        padding: 12px 15px;
        border-bottom: 2px solid #eee;
        flex-shrink: 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .floors-header h4 { margin: 0; font-size: 16px; }
    .floors-header small { font-size: 11px; color: #666; }
    
    .floors-tabs {
        display: flex;
        gap: 8px;
        padding: 10px 15px;
        background: #f8f9fa;
        flex-shrink: 0;
        overflow-x: auto;
        flex-wrap: wrap;
    }
    
    .floor-tab {
        padding: 6px 16px;
        border-radius: 20px;
        cursor: pointer;
        background: #fff;
        border: 2px solid #ddd;
        transition: all 0.2s;
        white-space: nowrap;
        font-size: 13px;
    }
    .floor-tab:hover { border-color: #007bff; }
    .floor-tab.active {
        background: #007bff;
        color: white;
        border-color: #007bff;
    }
    
    .tables-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: 12px;
        padding: 15px;
        overflow-y: auto;
        flex: 1;
        align-content: start;
    }
    
    .table-card {
        background: #fff;
        border: 3px solid #28a745;
        border-radius: 12px;
        padding: 15px 10px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
        min-height: 90px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
    }
    .table-card:hover { transform: scale(1.03); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .table-card.available { border-color: #28a745; }
    .table-card.occupied { border-color: #dc3545; background: #fff5f5; }
    .table-card.reserved { border-color: #ffc107; background: #fffef0; }
    .table-card.locked-by-other { border-color: #ff9800; background: #fff8e1; cursor: not-allowed; opacity: 0.8; }
    
    .table-card i { font-size: 24px; margin-bottom: 6px; }
    .table-card.available i { color: #28a745; }
    .table-card.occupied i { color: #dc3545; }
    .table-card.reserved i { color: #ffc107; }
    
    .table-name { font-weight: bold; font-size: 13px; margin-bottom: 2px; }
    .table-capacity { font-size: 10px; color: #666; }
    .table-order {
        font-size: 9px;
        margin-top: 4px;
        padding: 2px 6px;
        border-radius: 10px;
        background: #007bff;
        color: white;
    }
    
    /* Modal Table Order - Full screen on mobile */
    .table-order-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: #fff;
        z-index: 9999;
        flex-direction: column;
    }
    
    .table-order-modal.show {
        display: flex;
    }
    
    .modal-header-bar {
        padding: 12px 15px;
        background: linear-gradient(135deg, #007bff, #0056b3);
        color: white;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-shrink: 0;
    }
    
    .modal-header-bar h4 { margin: 0; font-size: 16px; }
    
    .btn-close-modal {
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        padding: 5px 10px;
    }
    
    .modal-tabs {
        display: flex;
        background: #f8f9fa;
        border-bottom: 1px solid #ddd;
        flex-shrink: 0;
    }
    
    .modal-tab {
        flex: 1;
        padding: 12px;
        text-align: center;
        cursor: pointer;
        font-weight: 600;
        border-bottom: 3px solid transparent;
        transition: all 0.2s;
    }
    .modal-tab:hover { background: #e9ecef; }
    .modal-tab.active {
        border-bottom-color: #007bff;
        color: #007bff;
    }
    
    .modal-content-area {
        flex: 1;
        overflow-y: auto;
        padding: 10px;
    }
    
    /* Tab Products */
    .products-categories {
        display: grid;
        grid-template-rows: repeat(2, auto);
        grid-auto-flow: column;
        gap: 8px;
        padding: 8px 0;
        overflow-x: auto;
        overflow-y: hidden;
        flex-shrink: 0;
    }
    .products-categories::-webkit-scrollbar { height: 4px; }
    .products-categories::-webkit-scrollbar-thumb { background: #ccc; border-radius: 2px; }
    
    .category-btn {
        padding: 6px 14px;
        border-radius: 20px;
        border: 1px solid #ddd;
        background: #fff;
        cursor: pointer;
        white-space: nowrap;
        font-size: 12px;
        transition: all 0.2s;
    }
    .category-btn.active {
        background: #007bff;
        color: white;
        border-color: #007bff;
    }

    /* Modo "solo categorías": tarjetas grandes */
    .products-categories.categories-only {
        display: grid;
        grid-auto-flow: row;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        grid-template-rows: none;
        gap: 14px;
        overflow: visible;
        padding: 6px 0;
    }
    .products-categories.categories-only .category-btn {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 20px 14px;
        border-radius: 14px;
        font-size: 15px;
        font-weight: 600;
        white-space: normal;
        text-align: center;
        min-height: 130px;
        box-shadow: 0 1px 5px rgba(0,0,0,.08);
    }
    .products-categories.categories-only .category-btn:hover {
        border-color: #007bff;
        box-shadow: 0 3px 10px rgba(0,123,255,.2);
    }
    .products-categories.categories-only .category-img {
        width: 72px;
        height: 72px;
        border-radius: 12px;
        margin: 0;
    }
    .products-categories.categories-only .category-img-placeholder {
        font-size: 40px;
        margin: 0;
        color: #adb5bd;
    }

    .back-cats {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin: 4px 0 12px 0;
        padding: 10px 18px;
        background: #fff;
        border: 1px solid #007bff;
        color: #007bff;
        border-radius: 22px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }
    .back-cats:hover { background: #f0f7ff; }
    
    .products-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
        gap: 10px;
        padding: 10px 0;
    }
    
    .product-card {
        border: 1px solid #e0e0e0;
        border-radius: 8px;
        padding: 12px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s;
        background: #fff;
    }
    .product-card:hover {
        border-color: #007bff;
        box-shadow: 0 2px 8px rgba(0,123,255,0.2);
    }
    
    .product-name { font-size: 12px; font-weight: 600; margin-bottom: 4px; }
    .product-price { font-size: 14px; color: #28a745; font-weight: bold; }

    .product-img { width: 100%; height: 90px; object-fit: cover; border-radius: 6px; margin-bottom: 6px; }
    .product-img-placeholder { display: flex; align-items: center; justify-content: center; background: #f1f3f5; color: #adb5bd; font-size: 28px; }
    .category-img { width: 22px; height: 22px; object-fit: cover; border-radius: 4px; margin-right: 5px; vertical-align: middle; }
    .category-img-placeholder { margin-right: 5px; }
    
    /* Tab Order */
    .order-items-list {
        padding: 0;
    }
    
    .order-item-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        border-bottom: 1px solid #eee;
        font-size: 13px;
    }
    
    .order-item-info { flex: 1; }
    .order-item-name { font-weight: 600; }
    .order-item-qty { font-size: 11px; color: #666; }
    
    .order-item-actions {
        display: flex;
        gap: 5px;
        align-items: center;
    }
    
    .btn-qty-change {
        width: 28px;
        height: 28px;
        border: 1px solid #ddd;
        border-radius: 50%;
        background: #fff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
    }
    .btn-qty-change:hover { background: #007bff; color: white; border-color: #007bff; }
    
.btn-remove-item {
        width: 28px;
        height: 28px;
        border: none;
        border-radius: 50%;
        background: #dc3545;
        color: white;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
    }
    .btn-note-item {
        width: 28px;
        height: 28px;
        border: 1px solid #007bff;
        border-radius: 50%;
        background: #fff;
        color: #007bff;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 11px;
    }
    .btn-note-item:hover { background: #007bff; color: white; }
    
    .order-item-note {
        font-size: 11px;
        color: #ff9800;
        font-style: italic;
        margin-top: 3px;
    }
    
    .modal-actions {
        padding: 10px;
        background: #f8f9fa;
        border-top: 1px solid #ddd;
        display: flex;
        gap: 8px;
        flex-wrap: wrap;
        flex-shrink: 0;
    }
    
    .btn-action {
        flex: 1;
        min-width: 100px;
        padding: 10px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        text-align: center;
        font-size: 12px;
    }
    
    .btn-kitchen { background: #ff9800; color: white; }
    .btn-print { background: #17a2b8; color: white; }
    .btn-send { background: #ffc107; color: #212529; }
    .btn-close-order { background: #28a745; color: white; }
    .btn-cancel-order { background: #dc3545; color: white; }
    .btn-move { background: #6f42c1; color: white; }
    .btn-cash-drawer { background: #fd7e14; color: white; }
    .move-table-item { display:flex; align-items:center; padding:10px 12px; margin-bottom:6px; border-radius:8px; cursor:pointer; transition:all .2s; border:2px solid transparent; }
    .move-table-item:hover { border-color: #007bff; background: #f0f7ff; }
    .move-table-item.occupied { border-color: #ffc107; background: #fffef5; }
    .move-table-item.available { border-color: #28a745; background: #f0fff4; }
    .move-table-item .table-icon { font-size:20px; margin-right:12px; width:24px; text-align:center; }
    .btn-charge { background: #28a745; color: white; }
    .btn-charge:hover { background: #218838; }
    .btn-split { background: #6f42c1; color: white; }
    .btn-split:hover { background: #5a32a3; }
    .btn-prebill { background: #17a2b8; color: white; }
    .prebill-option { padding:8px 14px; cursor:pointer; font-size:13px; transition:background .15s; }
    .prebill-option:hover { background: #e3f2fd; color: #007bff; }
    .btn-prebill:hover { background: #138496; }
    .customer-option { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #eee; }
    .customer-option:hover { background: #f0f9ff; }
    .customer-option-name { font-weight: 600; font-size: 13px; }
    .customer-option-doc { font-size: 11px; color: #666; }
    
    .order-totals-box {
        padding: 15px;
        background: #f8f9fa;
        border-top: 2px solid #ddd;
    }
    
    .order-total-row {
        display: flex;
        justify-content: space-between;
        padding: 5px 0;
        font-size: 13px;
    }
    
    .order-total-row.grand {
        font-size: 18px;
        font-weight: bold;
        border-top: 2px solid #333;
        margin-top: 8px;
        padding-top: 10px;
    }
    
    .order-empty {
        text-align: center;
        padding: 40px;
        color: #999;
    }
    .order-empty i { font-size: 48px; margin-bottom: 10px; }
    .order-empty p { font-size: 14px; }
    
    /* Responsive */
    @media (max-width: 768px) {
        .tables-grid {
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 10px;
            padding: 10px;
        }
        .table-card { min-height: 80px; padding: 12px 8px; }
        .table-name { font-size: 12px; }
        .products-grid { grid-template-columns: repeat(2, 1fr); }
        .modal-tabs { font-size: 13px; }
    }
    .aux-chip {
        display: inline-block;
        padding: 5px 14px;
        border: 2px solid #ddd;
        border-radius: 20px;
        font-size: 13px;
        cursor: pointer;
        transition: all .15s;
        user-select: none;
        background: #fff;
        color: #333;
    }
    .aux-chip:hover { border-color: #aaa; background: #f5f5f5; }
    .aux-chip.selected { background: #e94560; color: #fff; border-color: #e94560; }

    /* Teclado virtual para la búsqueda de productos */
    .rest-kb-overlay { display: none; position: fixed; bottom: 0; left: 0; right: 0; z-index: 10060; background: #d1d5db; padding: 8px; box-shadow: 0 -2px 12px rgba(0,0,0,.2); }
    .rest-kb-overlay.show { display: block; }
    .rest-kb-row { display: flex; justify-content: center; gap: 4px; margin-bottom: 4px; }
    .rest-kb-key { min-width: 44px; height: 48px; background: #fff; border: 1px solid #999; border-radius: 6px; font-size: 18px; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 1px 2px rgba(0,0,0,.15); user-select: none; }
    .rest-kb-key:active { background: #e0e0e0; }
    .rest-kb-wide { min-width: 76px; }
    .rest-kb-space { min-width: 220px; }
    .rest-kb-action { background: #e94560; color: #fff; border-color: #c23a51; }
    @media (min-width: 900px) {
        .rest-kb-overlay { max-width: 720px; left: 50%; transform: translateX(-50%); border-radius: 12px 12px 0 0; }
    }
</style>
@endpush

@section('content')
@php($firstFloorId = $floors->first()?->id)
<div class="restaurant-container">
    <div class="floors-section">
        <div class="floors-header">
            <div>
                <h4><i class="fas fa-utensils"></i> Restaurante</h4>
                <small>Seleccione una mesa</small>
                @if($orderMode === 'print')
                <span class="badge badge-{{ $printServerRunning ? 'success' : 'danger' }}" id="printServerBadge" style="font-size:9px; margin-left:5px;">
                    <i class="fas fa-{{ $printServerRunning ? 'check-circle' : 'times-circle' }}"></i>
                    Print Server {{ $printServerRunning ? 'activo' : 'inactivo' }}
                </span>
                @endif
                <span class="badge badge-danger" id="connectionWarning" style="display:none; font-size:9px; margin-left:5px;">
                    <i class="fas fa-wifi"></i> Sin conexión
                </span>
                @if(in_array(auth()->user()->role, ['admin', 'superadmin', 'cajero']))
                <button onclick="unlockAllTables()" class="btn btn-sm btn-outline-warning ml-2" style="font-size:9px; padding:2px 8px;" title="Desbloquear todas las mesas">
                    <i class="fas fa-unlock"></i> Desbloquear Mesas
                </button>
                @endif
            </div>
            <span class="badge badge-{{ $orderMode === 'print' ? 'info' : 'secondary' }}" style="font-size:11px;">
                <i class="fas {{ $orderMode === 'print' ? 'fa-print' : 'fa-tv' }}"></i>
                {{ $orderMode === 'print' ? 'Impresión 80mm' : 'KDS' }}
            </span>
        </div>
        
        <div class="floors-tabs" id="floorsTabs">
            @foreach($floors as $floor)
            <button class="floor-tab {{ $loop->first ? 'active' : '' }}" data-floor-id="{{ $floor->id }}" onclick="selectFloor({{ $floor->id }})">
                {{ $floor->name }}
            </button>
            @endforeach
            @if($floors->isEmpty())
            <span class="text-muted">No hay pisos</span>
            @endif
        </div>
        
        <div class="tables-grid" id="tablesGrid">
            @foreach($floors as $floor)
                @foreach($floor->tables as $table)
                <div class="table-card {{ strtolower($table->status) }} {{ $table->activeOrder() ? 'has-order' : '' }}"
                     data-table-id="{{ $table->id }}"
                     data-floor-id="{{ $floor->id }}"
                     data-order-id="{{ $table->activeOrder()?->id }}"
                     @if($floor->id !== $firstFloorId) style="display:none;" @endif
                     onclick="selectTable({{ $table->id }})">
                    <i class="fas fa-chair"></i>
                    <div class="table-name">{{ $table->name }}</div>
                    <div class="table-capacity"><i class="fas fa-users"></i> {{ $table->capacity }}</div>
                    @if($table->activeOrder())
                    <div class="table-order">{{ $table->activeOrder()->order_number }}</div>
                    @endif
                </div>
                @endforeach
            @endforeach
    </div>
</div>

{{-- Modal Confirmación --}}
<div class="qty-overlay" id="confirmOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10010; align-items:center; justify-content:center;">
    <div class="qty-popup" style="background:white; padding:25px; border-radius:10px; min-width:350px; max-width:90%; text-align:center;">
        <div style="font-size:40px; margin-bottom:10px;" id="confirmIcon"><i class="fas fa-question-circle" style="color:#ffc107;"></i></div>
        <h5 style="margin:0 0 10px 0;" id="confirmTitle">Confirmar</h5>
        <p style="color:#666; margin-bottom:20px;" id="confirmMessage">¿Está seguro?</p>
        <div style="display:flex; gap:10px; justify-content:center;">
            <button type="button" class="btn btn-secondary" id="confirmCancelBtn" onclick="closeConfirm()">Cancelar</button>
            <button type="button" class="btn btn-primary" id="confirmOkBtn" onclick="confirmOk()">Aceptar</button>
        </div>
    </div>
</div>

{{-- Modal Caja no aperturada --}}
@if(!$cajaAbierta)
<div id="noCashRegisterOverlay" style="display:flex; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.6); z-index:10030; align-items:center; justify-content:center;">
    <div style="background:white; padding:25px; border-radius:10px; min-width:380px; max-width:90%; text-align:center; position:relative;">
        <button type="button" onclick="document.getElementById('noCashRegisterOverlay').style.display='none'" style="position:absolute; top:8px; right:12px; background:none; border:none; font-size:22px; color:#999; cursor:pointer;" title="Cerrar">&times;</button>
        <div style="font-size:44px; margin-bottom:10px;"><i class="fas fa-cash-register" style="color:#e94560;"></i></div>
        <h5 style="margin:0 0 10px 0;">Caja no aperturada</h5>
        <p style="color:#666; margin-bottom:20px;">Para operar el restaurante es necesario tener una caja abierta.<br>Solicite al <b>Administrador</b> o al <b>Cajero</b> que la aperturen.</p>
        <div style="display:flex; gap:10px; justify-content:center;">
            @if(auth()->user()->hasPermission('view_cashregisters') || auth()->user()->hasPermission('open_cashregister'))
            <a href="{{ route('cashregisters.index') }}" class="btn btn-primary">Ir a Caja</a>
            @endif
            <button type="button" class="btn btn-secondary" onclick="window.location.reload()">Reintentar</button>
            <button type="button" class="btn btn-light" onclick="document.getElementById('noCashRegisterOverlay').style.display='none'">Entendido</button>
        </div>
    </div>
</div>
@endif

{{-- Modal Toast --}}
<div id="toastAlert" style="display:none; position:fixed; top:20px; right:20px; z-index:99999; background:#28a745; color:white; padding:15px 25px; border-radius:8px; box-shadow:0 4px 12px rgba(0,0,0,0.2); font-weight:bold; font-size:14px; max-width:420px; align-items:center;">
    <i class="fas fa-check-circle mr-2" id="toastIcon"></i> <span id="toastMessage">Operación exitosa</span>
</div>

{{-- Modal Cantidad --}}
<div class="qty-overlay" id="qtyOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
    <div class="qty-popup" style="background:white; padding:20px; border-radius:10px; min-width:300px; max-width:90%;">
        <h5 style="margin:0 0 15px 0;">Cantidad</h5>
        <input type="number" id="itemQtyInput" class="form-control" value="1" min="1" step="1" style="margin-bottom:10px;">
        <textarea id="itemNotesInput" class="form-control" rows="2" placeholder="Nota para cocina (opcional)..." style="margin-bottom:10px;"></textarea>
        <div id="auxiliaryContainer" style="margin-bottom:10px; display:none;">
            <small class="text-muted d-block mb-1">Elementos Auxiliares:</small>
            <div id="auxiliaryChips" style="display:flex; flex-wrap:wrap; gap:6px;"></div>
        </div>
        <small class="text-muted d-block mb-2">Producto: <span id="modalProductName"></span></small>
        <div style="display:flex; gap:10px; justify-content:flex-end;">
            <button type="button" class="btn btn-secondary" onclick="closeQtyModal()">Cancelar</button>
            <button type="button" class="btn btn-primary" onclick="confirmAddItem()">Agregar</button>
        </div>
    </div>
</div>

{{-- Modal Editar Nota Item --}}
<div class="qty-overlay" id="itemNotesOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
    <div class="qty-popup" style="background:white; padding:20px; border-radius:10px; min-width:300px; max-width:90%;">
        <h5 style="margin:0 0 15px 0;">Nota del Producto</h5>
        <input type="hidden" id="editItemNotesItemId">
        <textarea id="editItemNotesInput" class="form-control" rows="2" placeholder="Nota para cocina..." style="margin-bottom:10px;"></textarea>
        <div style="display:flex; gap:10px; justify-content:flex-end;">
            <button type="button" class="btn btn-secondary" onclick="closeItemNotesModal()">Cancelar</button>
            <button type="button" class="btn btn-primary" onclick="saveItemNotes()">Guardar</button>
        </div>
    </div>
</div>

{{-- Modal Contraseña Admin --}}
<div class="qty-overlay" id="adminPasswordOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
    <div class="qty-popup" style="background:white; padding:20px; border-radius:10px; min-width:320px; max-width:90%;">
        <h5 style="margin:0 0 5px 0;">Autorización requerida</h5>
        <p style="font-size:13px; color:#666; margin-bottom:15px;">Ingrese su contraseña para eliminar este producto</p>
        <input type="hidden" id="adminPasswordItemId">
        {{-- En HTTP se enmascara con CSS para evitar el aviso del navegador; en HTTPS se usa type=password. --}}
        <input type="{{ request()->isSecure() ? 'password' : 'text' }}" id="adminPasswordInput" class="form-control" placeholder="Contraseña" style="margin-bottom:10px;{{ request()->isSecure() ? '' : ' -webkit-text-security: disc; text-security: disc;' }}" autocomplete="{{ request()->isSecure() ? 'current-password' : 'off' }}">
        <div style="display:flex; gap:10px; justify-content:flex-end;">
            <button type="button" class="btn btn-secondary" onclick="closeAdminPasswordModal()">Cancelar</button>
            <button type="button" class="btn btn-danger" onclick="confirmAdminPassword()">Eliminar</button>
        </div>
    </div>
</div>

{{-- Table Order Modal --}}
<div class="table-order-modal" id="tableOrderModal">
    <div class="modal-header-bar">
        <div style="min-width:120px;">
            <h4 id="modalTableName">Mesa</h4>
            <small id="modalOrderNumber">Sin pedido</small>
        </div>
        <div style="flex:1; text-align:center; padding:0 10px;">
                <div style="display:inline-block; position:relative; max-width:320px; width:100%;">
                    <i class="fas fa-search" style="position:absolute; left:10px; top:50%; transform:translateY(-50%); color:#999; font-size:12px;"></i>
                    <input type="text" id="productSearch" placeholder="Buscar producto..." oninput="searchProducts(this.value)" style="width:100%; padding:4px 32px 4px 26px; border:none; border-radius:15px; font-size:12px; outline:none; box-sizing:border-box; background:rgba(255,255,255,0.9);">
                    <button type="button" onclick="toggleRestaurantKeyboard()" title="Teclado virtual" style="position:absolute; right:4px; top:50%; transform:translateY(-50%); border:none; background:transparent; color:#666; cursor:pointer; padding:2px 6px; font-size:14px;">
                        <i class="fas fa-keyboard"></i>
                    </button>
                </div>
        </div>
        <button class="btn-close-modal" onclick="closeModal()">&#8592;</button>
    </div>
    
    <div class="modal-tabs">
        <div class="modal-tab active" data-tab="products" onclick="switchTab('products')">
            <i class="fas fa-box-open"></i> Productos
        </div>
        <div class="modal-tab" data-tab="order" onclick="switchTab('order')">
            <i class="fas fa-receipt"></i> Pedido
            <span class="badge badge-light" id="itemsCount" style="display:none;">0</span>
        </div>
    </div>
    
    <div class="modal-content-area">
        <div id="tabProducts">
            <div class="products-categories {{ $categoriesOnly ? 'categories-only' : '' }}" id="productsCategories">
                <button class="category-btn {{ $categoriesOnly ? '' : 'active' }}" data-category="all" onclick="filterProducts('all')">Todos</button>
                @foreach($categories as $category)
                <button class="category-btn" data-category="{{ $category->id }}" onclick="filterProducts({{ $category->id }})">
                    @if($showCategoryImages)
                        @if($category->imagen_url)
                        <img src="{{ $category->imagen_url }}" class="category-img" alt="" loading="lazy">
                        @else
                        <i class="fas fa-image category-img-placeholder"></i>
                        @endif
                    @endif
                    {{ $category->nombre }}
                </button>
                @endforeach
            </div>
            <button type="button" id="backToCategories" class="back-cats" style="display:none;" onclick="backToCategories()">
                <i class="fas fa-arrow-left"></i> Categorías
            </button>
            <div class="products-grid" id="productsList" @if($categoriesOnly) style="display:none" @endif>
                @foreach($products as $product)
                <div class="product-card"
                     data-product-id="{{ $product->id }}"
                     data-category-id="{{ $product->category_id }}"
                     data-product-name="{{ $product->descripcion }}"
                     data-product-price="{{ $product->precio }}"
                     onclick="addProductToOrder({{ $product->id }})">
                    @if($showProductImages)
                        @if($product->imagen_url)
                        <img src="{{ $product->imagen_url }}" class="product-img" alt="" loading="lazy">
                        @else
                        <div class="product-img product-img-placeholder"><i class="fas fa-image"></i></div>
                        @endif
                    @endif
                    <div class="product-name">{{ $product->descripcion }}</div>
                    <div class="product-price">S/ {{ number_format($product->precio, 2) }}</div>
                </div>
                @endforeach
            </div>
        </div>
        <div id="tabOrder" style="display: none;">
            <div id="orderItems">
                <div class="order-empty">
                    <i class="fas fa-shopping-basket"></i>
                    <p>Seleccione productos</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="order-totals-box" id="orderTotals" style="display: none;">
        <div class="order-total-row"><span>Subtotal:</span><span id="orderSubtotal">S/ 0.00</span></div>
        <div class="order-total-row"><span>IGV ({{ $igvPercent ?? 18 }}%):</span><span id="orderIgv">S/ 0.00</span></div>
        <div class="order-total-row grand"><span>TOTAL:</span><span id="orderTotal">S/ 0.00</span></div>
    </div>
    
    <div class="modal-actions">
        @if($orderMode === 'print')
        <button class="btn-action btn-kitchen" onclick="sendToKitchen()"><i class="fas fa-print"></i><br>Imprimir</button>
        <button class="btn-action btn-prebill" onclick="showPrebillOptions(event)" id="btnPrebill" disabled><i class="fas fa-receipt"></i><br>Precuenta</button>
        @else
        <button class="btn-action btn-kitchen" onclick="sendToKitchen()"><i class="fas fa-paper-plane"></i><br>Enviar a KDS</button>
        <button class="btn-action btn-prebill" onclick="showPrebillOptions(event)" id="btnPrebill" disabled><i class="fas fa-receipt"></i><br>Precuenta</button>
        @if(!auth()->user()->isMozo())
        <button class="btn-action btn-close-order" id="btnCloseOrder" onclick="closeTable()"><i class="fas fa-check"></i><br>Cerrar</button>
        @endif
        @endif
        @if(!auth()->user()->isMozo())
        <button class="btn-action btn-charge" onclick="showChargeModal()" id="btnCharge" disabled><i class="fas fa-credit-card"></i><br>Cobrar</button>
        <button class="btn-action btn-split" onclick="showSplitModal()" id="btnSplit" disabled><i class="fas fa-scissors"></i><br>Dividir</button>
        <button class="btn-action btn-cancel-order" onclick="cancelOrder()" id="btnCancelOrder" disabled><i class="fas fa-times"></i><br>Anular</button>
        @endif
        <button class="btn-action btn-move" onclick="showMoveTableModal()" id="btnMoveTable" disabled><i class="fas fa-arrows-alt"></i><br>Mover</button>
        @can('permission', 'manage_order_merge')
        <button class="btn-action btn-merge" onclick="showMergeTableModal()" id="btnMergeTable" disabled><i class="fas fa-object-group"></i><br>Fusionar</button>
        @endcan
        @if(!auth()->user()->isMozo())
        <button class="btn-action btn-cash-drawer" onclick="openCashDrawer()" id="btnCashDrawer" disabled><i class="fas fa-cash-register"></i><br>Caja</button>
        @endif
    </div>
</div>

<div class="qty-overlay" id="prebillOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.3); z-index:99999; align-items:center; justify-content:center;">
    <div class="qty-popup" style="background:white; padding:0; border-radius:10px; min-width:220px; max-width:90%; overflow:hidden;">
        <div style="padding:12px 15px; background:linear-gradient(135deg, #17a2b8, #138496); color:white; display:flex; justify-content:space-between; align-items:center;">
            <h5 style="margin:0; font-size:14px;"><i class="fas fa-receipt"></i> Precuenta</h5>
            <button onclick="closePrebillOptions()" style="background:none; border:none; color:white; font-size:20px; cursor:pointer; line-height:1;">&times;</button>
        </div>
        <div style="padding:8px 0;">
            <div class="prebill-option" onclick="printPrebillTo('precuenta')"><i class="fas fa-print" style="width:20px; color:#17a2b8;"></i> Precuenta</div>
            <div class="prebill-option" onclick="printPrebillTo('precuenta2')"><i class="fas fa-print" style="width:20px; color:#17a2b8;"></i> Precuenta 2</div>
            <div class="prebill-option" onclick="printPrebillTo('precuenta3')"><i class="fas fa-print" style="width:20px; color:#17a2b8;"></i> Precuenta 3</div>
        </div>
    </div>
</div>

{{-- Customer Modal --}}
<div class="qty-overlay" id="customerModalOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10001; align-items:center; justify-content:center;">
    <div class="qty-popup" style="background:white; padding:0; border-radius:10px; min-width:500px; max-width:90%; overflow:hidden;">
        <div style="padding:12px 15px; background:linear-gradient(135deg, #007bff, #0056b3); color:white; display:flex; justify-content:space-between; align-items:center;">
            <h5 style="margin:0; font-size:16px;"><i class="fas fa-user-plus"></i> Nuevo Cliente</h5>
            <button onclick="closeCustomerModal()" style="background:none; border:none; color:white; font-size:22px; cursor:pointer; line-height:1;">&times;</button>
        </div>
        <div style="padding:0;"><iframe id="customerFrame" src="" style="width:100%; height:450px; border:none;"></iframe></div>
    </div>
</div>

{{-- Move Table Modal --}}
<div class="qty-overlay" id="moveTableOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
    <div class="qty-popup" style="background:white; padding:20px; border-radius:10px; min-width:400px; max-width:500px; max-height:80vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h5 style="margin:0;" id="moveTableTitle"><i class="fas fa-arrows-alt"></i> Mover pedido a otra mesa</h5>
            <button onclick="closeMoveTableModal()" style="border:none; background:none; font-size:22px; cursor:pointer;">&times;</button>
        </div>
        <div id="moveTableList" style="max-height:55vh; overflow-y:auto;">
        </div>
        <div style="text-align:center; margin-top:15px;">
            <button class="btn btn-secondary" onclick="closeMoveTableModal()">Cancelar</button>
        </div>
    </div>
</div>

{{-- Charge Modal --}}
<div class="charge-overlay" id="chargeOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
    <div class="charge-popup" style="background:white; padding:25px; border-radius:10px; min-width:400px; max-width:500px; max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h5 style="margin:0;"><i class="fas fa-credit-card"></i> Cobrar Pedido <span id="chargeOrderNumber" style="font-weight:normal; font-size:14px;"></span></h5>
            <button onclick="closeChargeModal()" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>
        <div style="margin-bottom:12px;">
            <label style="font-size:12px; font-weight:600; display:block; margin-bottom:4px;"><i class="fas fa-user"></i> Cliente</label>
            <div style="display:flex; gap:5px;">
                <div style="flex:1; position:relative;">
                    <input type="text" id="chargeCustomerSearch" class="form-control form-control-sm" placeholder="Buscar cliente..." autocomplete="off">
                    <input type="hidden" id="chargeCustomerId" value="">
                    <div id="chargeCustomerDropdown" style="display:none; position:absolute; top:100%; left:0; right:0; background:#fff; border:1px solid #ddd; border-radius:4px; max-height:200px; overflow-y:auto; z-index:999;"></div>
                </div>
                <button type="button" class="btn btn-sm btn-success" onclick="openCustomerModal()" title="Nuevo cliente"><i class="fas fa-plus"></i></button>
            </div>
        </div>
        <div style="display:flex; gap:8px; margin-bottom:12px;">
            <div style="flex:1;"><label>Tipo Documento</label><select id="chargeDocumentType" class="form-control form-control-sm" onchange="updateChargeSerie()"><option value="03">BOLETA</option><option value="01">FACTURA</option><option value="NV" selected>NOTA DE VENTA</option></select></div>
            <div style="flex:1;"><label>Serie</label><input type="text" id="chargeSerieDisplay" class="form-control form-control-sm" readonly disabled></div>
        </div>
        <div style="margin-bottom:8px;">
            <label style="display:flex; align-items:center; gap:6px; cursor:pointer; font-size:13px;">
                <input type="checkbox" id="chargeSoloConsumo">
                Solo Consumo
                <small style="color:#888;">(todo como "POR CONSUMO")</small>
            </label>
        </div>
        <div style="margin-bottom:8px;">
            <label style="font-size:12px; font-weight:600; color:#444;">Referencia</label>
            <input type="text" id="chargeReference" class="form-control form-control-sm" placeholder="N° operación (opcional)">
        </div>
        <div style="margin-bottom:10px;">
            <label style="font-size:12px; font-weight:600; color:#444;">Métodos de Pago</label>
            <div id="paymentsContainer"></div>
            <button type="button" class="btn btn-link btn-sm" onclick="addPaymentRow()" style="padding:4px 0;">
                <i class="fas fa-plus"></i> Agregar otro método
            </button>
            <div style="display:flex; justify-content:flex-end; gap:15px; font-weight:bold; margin-top:6px; font-size:13px;">
                <span>Pendiente: S/ <span id="pendingAmount" style="color:#dc3545;">0.00</span></span>
                <span>Vuelto: S/ <span id="chargeVuelto" style="color:#28a745;">0.00</span></span>
            </div>
        </div>
        <div style="border-top:2px solid #eee; padding-top:12px; margin-bottom:15px;">
            <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:5px;"><span>Subtotal:</span><span id="chargeSubtotal">S/ 0.00</span></div>
            <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:5px;"><span>IGV ({{ $igvPercent ?? 18 }}%):</span><span id="chargeIgv">S/ 0.00</span></div>
            <div style="display:flex; justify-content:space-between; font-size:18px; font-weight:bold; margin-top:8px;"><span>TOTAL:</span><span id="chargeTotal">S/ 0.00</span></div>
        </div>
        <div style="display:flex; gap:8px;">
            <button class="btn btn-secondary btn-sm" onclick="closeChargeModal()" style="flex:0 0 80px;">Cancelar</button>
            <button class="btn btn-success btn-sm" id="btnProcessCharge" onclick="processCharge()" style="flex:1; padding:8px 0;"><i class="fas fa-credit-card"></i> COBRAR S/ 0.00</button>
        </div>
    </div>
</div>

{{-- Modal Dividir Cuenta --}}
<div class="qty-overlay" id="splitOverlay" style="display:none; position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:10000; align-items:center; justify-content:center;">
    <div style="background:white; padding:25px; border-radius:10px; min-width:600px; max-width:90%; max-height:90vh; overflow-y:auto;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
            <h5 style="margin:0; color:#6f42c1;"><i class="fas fa-scissors"></i> Dividir Cuenta <span id="splitOrderNumber" style="font-weight:normal; font-size:14px;"></span></h5>
            <button onclick="closeSplitModal()" style="border:none; background:none; font-size:20px; cursor:pointer;">&times;</button>
        </div>

        <div style="background:#f3e8ff; border:1px solid #6f42c1; border-radius:6px; padding:10px; margin-bottom:15px; display:flex; justify-content:space-between; font-size:13px;">
            <span>Total pendiente: <strong style="color:#6f42c1;" id="splitTotalPending">S/ 0.00</strong></span>
            <span>Repartido: <strong style="color:#28a745;" id="splitTotalAllocated">S/ 0.00</strong></span>
            <span>Restante: <strong style="color:#dc3545;" id="splitTotalRemaining">S/ 0.00</strong></span>
        </div>

        <div id="splitSplitsContainer"></div>

        <button type="button" class="btn btn-primary btn-sm mb-2" onclick="addSplit()" style="margin-top:8px;">
            <i class="fas fa-plus"></i> Agregar División
        </button>

        <div id="splitError" style="display:none; color:#dc3545; font-size:12px; margin:10px 0;"></div>

        <div style="display:flex; gap:8px; margin-top:15px;">
            <button class="btn btn-secondary btn-sm" onclick="closeSplitModal()" style="flex:1;">Cancelar</button>
            <button class="btn btn-primary btn-sm" id="btnConfirmSplit" onclick="confirmSplit()" style="flex:1;">
                <i class="fas fa-scissors"></i> Confirmar División
            </button>
        </div>
    </div>
</div>

{{-- Teclado virtual para la búsqueda de productos --}}
<div class="rest-kb-overlay" id="restaurantKeyboard">
    <div class="rest-kb-row">
        <div class="rest-kb-key" onclick="restKbPressKey('1')">1</div>
        <div class="rest-kb-key" onclick="restKbPressKey('2')">2</div>
        <div class="rest-kb-key" onclick="restKbPressKey('3')">3</div>
        <div class="rest-kb-key" onclick="restKbPressKey('4')">4</div>
        <div class="rest-kb-key" onclick="restKbPressKey('5')">5</div>
        <div class="rest-kb-key" onclick="restKbPressKey('6')">6</div>
        <div class="rest-kb-key" onclick="restKbPressKey('7')">7</div>
        <div class="rest-kb-key" onclick="restKbPressKey('8')">8</div>
        <div class="rest-kb-key" onclick="restKbPressKey('9')">9</div>
        <div class="rest-kb-key" onclick="restKbPressKey('0')">0</div>
        <div class="rest-kb-key rest-kb-wide rest-kb-action" onclick="restKbPressBackspace()">⌫</div>
    </div>
    <div class="rest-kb-row">
        <div class="rest-kb-key" onclick="restKbPressKey('Q')">Q</div>
        <div class="rest-kb-key" onclick="restKbPressKey('W')">W</div>
        <div class="rest-kb-key" onclick="restKbPressKey('E')">E</div>
        <div class="rest-kb-key" onclick="restKbPressKey('R')">R</div>
        <div class="rest-kb-key" onclick="restKbPressKey('T')">T</div>
        <div class="rest-kb-key" onclick="restKbPressKey('Y')">Y</div>
        <div class="rest-kb-key" onclick="restKbPressKey('U')">U</div>
        <div class="rest-kb-key" onclick="restKbPressKey('I')">I</div>
        <div class="rest-kb-key" onclick="restKbPressKey('O')">O</div>
        <div class="rest-kb-key" onclick="restKbPressKey('P')">P</div>
    </div>
    <div class="rest-kb-row">
        <div class="rest-kb-key" onclick="restKbPressKey('A')">A</div>
        <div class="rest-kb-key" onclick="restKbPressKey('S')">S</div>
        <div class="rest-kb-key" onclick="restKbPressKey('D')">D</div>
        <div class="rest-kb-key" onclick="restKbPressKey('F')">F</div>
        <div class="rest-kb-key" onclick="restKbPressKey('G')">G</div>
        <div class="rest-kb-key" onclick="restKbPressKey('H')">H</div>
        <div class="rest-kb-key" onclick="restKbPressKey('J')">J</div>
        <div class="rest-kb-key" onclick="restKbPressKey('K')">K</div>
        <div class="rest-kb-key" onclick="restKbPressKey('L')">L</div>
        <div class="rest-kb-key" onclick="restKbPressKey('Ñ')">Ñ</div>
    </div>
    <div class="rest-kb-row">
        <div class="rest-kb-key" onclick="restKbPressKey('Z')">Z</div>
        <div class="rest-kb-key" onclick="restKbPressKey('X')">X</div>
        <div class="rest-kb-key" onclick="restKbPressKey('C')">C</div>
        <div class="rest-kb-key" onclick="restKbPressKey('V')">V</div>
        <div class="rest-kb-key" onclick="restKbPressKey('B')">B</div>
        <div class="rest-kb-key" onclick="restKbPressKey('N')">N</div>
        <div class="rest-kb-key" onclick="restKbPressKey('M')">M</div>
        <div class="rest-kb-key rest-kb-space" onclick="restKbPressKey(' ')">Espacio</div>
        <div class="rest-kb-key rest-kb-wide rest-kb-action" onclick="closeRestaurantKeyboard()"><i class="fas fa-check"></i> OK</div>
    </div>
</div>

@endsection

@push('scripts')
<script>
let currentOrderId = null;
let currentTableId = null;
let orderLoadToken = 0;
let currentTableName = null;

function fetchWithTimeout(url, options, timeoutMs) {
    const controller = new AbortController();
    const timeoutId = setTimeout(function() { controller.abort(); }, timeoutMs || 10000);

    return fetch(url, Object.assign({}, options || {}, { signal: controller.signal }))
        .finally(function() { clearTimeout(timeoutId); });
}

// Teclado virtual para el buscador de productos
let restKbActiveInput = null;

function openRestaurantKeyboard(input) {
    restKbActiveInput = input;
    document.getElementById('restaurantKeyboard').classList.add('show');
    if (restKbActiveInput) restKbActiveInput.focus();
}

function closeRestaurantKeyboard() {
    restKbActiveInput = null;
    document.getElementById('restaurantKeyboard').classList.remove('show');
}

function toggleRestaurantKeyboard() {
    const kb = document.getElementById('restaurantKeyboard');
    if (kb.classList.contains('show')) {
        closeRestaurantKeyboard();
    } else {
        openRestaurantKeyboard(document.getElementById('productSearch'));
    }
}

function restKbPressKey(k) {
    if (!restKbActiveInput) return;
    const start = restKbActiveInput.selectionStart;
    const end = restKbActiveInput.selectionEnd;
    restKbActiveInput.value = restKbActiveInput.value.substring(0, start) + k + restKbActiveInput.value.substring(end);
    restKbActiveInput.selectionStart = restKbActiveInput.selectionEnd = start + k.length;
    restKbActiveInput.focus();
    if (restKbActiveInput.id === 'productSearch') searchProducts(restKbActiveInput.value);
}

function restKbPressBackspace() {
    if (!restKbActiveInput) return;
    const start = restKbActiveInput.selectionStart;
    if (start === 0) return;
    restKbActiveInput.value = restKbActiveInput.value.substring(0, start - 1) + restKbActiveInput.value.substring(start);
    restKbActiveInput.selectionStart = restKbActiveInput.selectionEnd = start - 1;
    restKbActiveInput.focus();
    if (restKbActiveInput.id === 'productSearch') searchProducts(restKbActiveInput.value);
}
let orderModalOpen = false;
const restaurantIdleTimeout = {{ (int) ($idleTimeout ?? 15) }};
let tableIdleTimer = null;
const currentUserId = {{ auth()->id() }};
const companyId = {{ $companyId }};
let restaurantAuxiliaryItems = @json($auxiliaryItems);
const printServerUrl = @json(config('print-server.url', 'http://127.0.0.1:9100'));
let productsData = @json($products);
let customersData = @json($customers);
const restaurantCustomersUrl = @json(route('restaurant.customers'));
let seriesData = @json($series);
let allFloors = @json($floors);
let igvPercent = {{ $igvPercent ?? 18 }};
let pendingProductId = null;
let previousTableBorderColor = {};
let currentFloorId = null;
let pendingDeleteItems = {};
let pendingDeleteItemId = null;
let pendingCancelAction = null;

// Initialize: show only first floor's tables
document.addEventListener('DOMContentLoaded', function() {
    const firstFloor = document.querySelector('.floor-tab');
    if (firstFloor) {
        const floorId = parseInt(firstFloor.dataset.floorId);
        selectFloor(floorId);
    }
    pollRestaurantData();
    setInterval(pollRestaurantData, 10000);
    // Mantiene fresca la lista de clientes del modal de cobro (por si se crearon en otra pestaña).
    refreshCustomers();

    const psBadge = document.getElementById('printServerBadge');
    if (psBadge) {
        pollPrintServer();
        setInterval(pollPrintServer, 10000);
    }

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            pollRestaurantData();
            if (psBadge) pollPrintServer();
            if (orderModalOpen) {
                resetTableIdleTimer();
                refreshTableLock();
            }
        }
    });
    
    const chargeSearch = document.getElementById('chargeCustomerSearch');
    if (chargeSearch) {
        chargeSearch.addEventListener('input', function(e) { searchChargeCustomers(e.target.value); });
        chargeSearch.addEventListener('blur', function() { setTimeout(function() { document.getElementById('chargeCustomerDropdown').style.display = 'none'; }, 200); });
    }
    
    window._auxNames = {};
    (restaurantAuxiliaryItems || []).forEach(function(item) {
        window._auxNames[item.id] = item.name;
    });

    ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'input', 'change', 'click'].forEach(function(evt) {
        document.addEventListener(evt, resetTableIdleTimer, { passive: true });
    });
});

function stopTableIdleTimer() {
    if (tableIdleTimer !== null) {
        clearTimeout(tableIdleTimer);
        tableIdleTimer = null;
    }
}

function hasOpenTableOverlay() {
    return [
        'qtyOverlay', 'itemNotesOverlay', 'chargeOverlay', 'splitOverlay',
        'adminPasswordOverlay', 'moveTableOverlay', 'prebillOverlay',
        'customerModalOverlay', 'confirmOverlay'
    ].some(function(id) {
        const el = document.getElementById(id);
        return el && el.style.display === 'flex';
    });
}

function startTableIdleTimer() {
    stopTableIdleTimer();

    if (!orderModalOpen || document.hidden) return;

    tableIdleTimer = setTimeout(function() {
        if (!orderModalOpen) return;

        // No cerrar una mesa mientras el usuario está en un diálogo de cobro,
        // cliente o confirmación; se reintenta después.
        if (document.hidden || hasOpenTableOverlay()) {
            startTableIdleTimer();
            return;
        }

        showToast('Mesa cerrada por inactividad');
        closeModal();
    }, Math.max(1, restaurantIdleTimeout) * 1000);
}

function resetTableIdleTimer() {
    if (orderModalOpen) startTableIdleTimer();
}

function selectFloor(floorId) {
    currentFloorId = floorId;
    
    document.querySelectorAll('.floor-tab').forEach(t => t.classList.remove('active'));
    const activeTab = document.querySelector(`.floor-tab[data-floor-id="${floorId}"]`);
    if (activeTab) activeTab.classList.add('active');
    
    document.querySelectorAll('.table-card').forEach(card => {
        const cardFloorId = parseInt(card.dataset.floorId);
        if (floorId === null || cardFloorId === floorId) {
            card.style.display = '';
        } else {
            card.style.display = 'none';
        }
    });
}

function selectTable(tableId) {
    const table = document.querySelector(`.table-card[data-table-id="${tableId}"]`);
    if (!table) return;

    if (table.classList.contains('locked-by-other')) {
        showError('Mesa en uso por ' + (table.dataset.lockedBy || 'otro usuario'));
        return;
    }

    const selectionToken = ++orderLoadToken;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    fetchWithTimeout('/restaurant/tables/' + tableId + '/lock', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    }, 10000)
    .then(handlePollResponse)
    .then(data => {
        if (selectionToken !== orderLoadToken) return;

        if (!data.success) {
            showError(data.message || 'No se pudo acceder a la mesa');
            return;
        }

        currentOrderId = null;
        window.currentOrderData = null;
        orderModalOpen = true;
        currentTableId = tableId;
        currentTableName = table.querySelector('.table-name').textContent;
        startTableLockHeartbeat();
        resetTableIdleTimer();
        const orderId = table.dataset.orderId;

        document.getElementById('modalTableName').textContent = currentTableName;
        document.getElementById('modalOrderNumber').textContent = orderId ? 'Pedido: ' + orderId : 'Abriendo...';
        const cancelBtn = document.getElementById('btnCancelOrder');
        if (cancelBtn) cancelBtn.disabled = false;
        const moveBtn = document.getElementById('btnMoveTable');
        if (moveBtn) moveBtn.disabled = false;
        const mergeBtn = document.getElementById('btnMergeTable');
        if (mergeBtn) mergeBtn.disabled = false;
        const drawerBtn = document.getElementById('btnCashDrawer');
        if (drawerBtn) drawerBtn.disabled = false;

        document.getElementById('tableOrderModal').classList.add('show');
        switchTab('products');

        if (orderId) {
            loadOrder(orderId);
        } else {
            openTable(tableId);
        }
    })
    .catch(err => {
        if (selectionToken !== orderLoadToken) return;
        console.error('Error:', err);
        showError('Error al acceder a la mesa');
    });
}
    
function closeModal(skipUnlock) {
    stopTableLockHeartbeat();
    stopTableIdleTimer();
    orderLoadToken++;

    if (!skipUnlock && currentTableId) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch('/restaurant/tables/' + currentTableId + '/unlock', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        }).catch(() => {});
    }

    const orderIsActive = window.currentOrderData
        && !['COMPLETED', 'CANCELLED'].includes(window.currentOrderData.status);

    if (!skipUnlock && currentTableId && currentOrderId && orderIsActive) {
        const card = document.querySelector(`.table-card[data-table-id="${currentTableId}"]`);
        if (card) card.dataset.orderId = currentOrderId;
    }
    orderModalOpen = false;
    document.getElementById('tableOrderModal').classList.remove('show');
    document.getElementById('chargeOverlay').style.display = 'none';
    document.getElementById('customerModalOverlay').style.display = 'none';
    document.getElementById('moveTableOverlay').style.display = 'none';
    document.getElementById('prebillOverlay').style.display = 'none';
    closeRestaurantKeyboard();
    resetTableStyle(currentTableId);

    window.currentOrderData = null;
    currentOrderId = null;
    currentTableId = null;
    currentTableName = null;
}

function handleOrderMoved(order) {
    const newTableName = order.table && order.table.name ? order.table.name : 'otra mesa';
    closeModal(true);
    currentTableId = null;
    currentTableName = null;
    currentOrderId = null;
    window.currentOrderData = null;
    showToast('El pedido fue movido a ' + newTableName);
    setTimeout(function() { pollRestaurantData(); }, 300);
}

function switchTab(tab) {
    closeRestaurantKeyboard();
    document.querySelectorAll('.modal-tab').forEach(t => t.classList.remove('active'));
    document.querySelector(`.modal-tab[data-tab="${tab}"]`).classList.add('active');
    
    document.getElementById('tabProducts').style.display = tab === 'products' ? 'block' : 'none';
    document.getElementById('tabOrder').style.display = tab === 'order' ? 'block' : 'none';
    const totals = document.getElementById('orderTotals');
    if (totals) totals.style.display = (tab === 'order' && totals.dataset.hasItems === 'true') ? 'block' : 'none';
}

function resetTableStyle(tableId) {
    const table = document.querySelector(`.table-card[data-table-id="${tableId}"]`);
    if (table && previousTableBorderColor[tableId]) {
        table.style.borderColor = previousTableBorderColor[tableId];
        table.style.borderWidth = '3px';
    }
}

function openTable(tableId) {
    document.getElementById('modalOrderNumber').textContent = 'Abriendo mesa...';

    const loadToken = ++orderLoadToken;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    
    fetchWithTimeout('/restaurant/tables/' + tableId + '/open', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    }, 10000)
    .then(handlePollResponse)
    .then(data => {
        if (loadToken !== orderLoadToken) return;

        if (data.success) {
            currentOrderId = data.order_id;
            const tableCard = document.querySelector(`.table-card[data-table-id="${tableId}"]`);
            if (tableCard) {
                tableCard.dataset.orderId = data.order_id;
            }
            document.getElementById('modalOrderNumber').textContent = 'Pedido: ' + (data.order_number || '#' + data.order_id);
            // Carga el pedido completo para obtener sus ítems y su versión antes de permitir ediciones.
            loadOrder(data.order_id);
        } else {
            showError(data.message || 'Error al abrir mesa');
        }
    })
    .catch(err => {
        if (loadToken !== orderLoadToken) return;
        console.error('Error:', err);
        showError('Error al abrir mesa: ' + err.message);
    });
}

function loadOrder(orderId) {
    document.getElementById('modalOrderNumber').textContent = 'Cargando pedido...';

    const loadToken = ++orderLoadToken;

    fetchWithTimeout('/restaurant/orders/' + orderId, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }, 10000)
    .then(res => {
        if (res.status === 401 || (res.redirected && res.url.indexOf('/login') !== -1)) {
            window.location.href = '/login';
            return null;
        }

        if (res.status === 404) {
            if (loadToken === orderLoadToken) {
                showToast('El pedido ya no existe o fue fusionado');
                currentOrderId = null;
                closeModal();
            }
            return null;
        }

        if (!res.ok) {
            throw new Error('HTTP ' + res.status);
        }

        return res.json();
    })
    .then(data => {
        if (!data || loadToken !== orderLoadToken) return;

        if (data.success) {
            currentOrderId = orderId;
            const order = data.order;

            if (currentTableId && order.table_id && String(order.table_id) !== String(currentTableId)) {
                handleOrderMoved(order);
                return;
            }

            order.remaining_total = data.remaining_total;
            order.paid_total = data.paid_total;
            window.currentOrderData = order;
            document.getElementById('modalOrderNumber').textContent = 'Pedido: ' + order.order_number;
            renderOrder(order);

            if (['COMPLETED', 'CANCELLED'].includes(order.status)) {
                showToast('El pedido ya fue cerrado por otro usuario');
                closeModal();
            }
        } else {
            showError(data.message || 'Error al cargar pedido');
        }
    })
    .catch(err => {
        if (loadToken !== orderLoadToken) return;
        console.error('Error:', err);
        showError('Error al cargar pedido: ' + err.message);
    });
}

function renderOrder(order) {
    window.currentOrderData = order;

    if (['COMPLETED', 'CANCELLED'].includes(order.status)) {
        stopTableLockHeartbeat();
    }

    const container = document.getElementById('orderItems');
    
    if (!order.items || order.items.length === 0) {
        container.innerHTML = '<div class="order-empty"><i class="fas fa-shopping-basket"></i><p>Seleccione productos</p></div>';
        document.getElementById('orderTotals').style.display = 'none';
        document.getElementById('orderTotals').dataset.hasItems = 'false';
        document.getElementById('itemsCount').style.display = 'none';
        const chargeBtn = document.getElementById('btnCharge');
        if (chargeBtn) chargeBtn.disabled = true;
        const splitBtn = document.getElementById('btnSplit');
        if (splitBtn) splitBtn.disabled = true;
        const closeBtnEmpty = document.getElementById('btnCloseOrder');
        if (closeBtnEmpty) closeBtnEmpty.disabled = false;
        document.getElementById('btnPrebill').disabled = true;
        return;
    }
    
    const closedStatus = ['OPEN', 'COMPLETED', 'CANCELLED'].includes(order.status);
    const chargeBtn = document.getElementById('btnCharge');
    if (chargeBtn) chargeBtn.disabled = closedStatus;
    const splitBtn = document.getElementById('btnSplit');
    if (splitBtn) splitBtn.disabled = closedStatus;
    const closeBtn = document.getElementById('btnCloseOrder');
    if (closeBtn) {
        const unpaidCount = order.items.filter(function(item) {
            return item.kitchen_status !== 'CANCELLED' && !item.paid_invoice_id;
        }).length;
        closeBtn.disabled = closedStatus || unpaidCount > 0;
        closeBtn.title = unpaidCount > 0 ? 'Cobre el pedido antes de cerrar' : '';
    }
    document.getElementById('btnPrebill').disabled = false;
    
    let html = '';
    order.items.forEach(item => {
        const statusClass = item.kitchen_status.toLowerCase();
        const statusLabel = {
            'PENDING': 'Pendiente',
            'SENT': 'Enviado',
            'READY': 'Listo',
            'DELIVERED': 'Entregado'
        }[item.kitchen_status] || item.kitchen_status;
        const isPaid = !!item.paid_invoice_id;
        
        html += `<div class="order-item-row ${isPaid ? 'item-paid' : ''}" style="${isPaid ? 'opacity:0.6;' : ''}">
            <div class="order-item-info">
                <div class="order-item-name">${item.product_name} ${isPaid ? '<span class="badge badge-success" style="font-size:10px;">Pagado</span>' : ''}</div>
                <div class="order-item-qty">${item.quantity} x S/ ${parseFloat(item.unit_price).toFixed(2)} = S/ ${parseFloat(item.total).toFixed(2)}</div>
                 ${item.notes ? `<div class="order-item-note"><i class="fas fa-sticky-note"></i> ${item.notes}</div>` : ''}
                 ${item.auxiliary_items && item.auxiliary_items.length > 0 ? `<div class="order-item-aux" style="font-size:11px;color:#9c27b0;margin-top:2px;"><i class="fas fa-tag"></i> ${item.auxiliary_items.map(function(id) { var n = window._auxNames && window._auxNames[id]; return n || ('#' + id); }).join(', ')}</div>` : ''}
                ${item.kitchen_status !== 'PENDING' ? `<span class="badge badge-${statusClass === 'sent' ? 'warning' : statusClass === 'ready' ? 'success' : 'info'}" style="font-size:10px;">${statusLabel}</span>` : ''}
            </div>
            <div class="order-item-actions">
                ${isPaid ? '' : `
                <button class="btn-qty-change" onclick="changeItemQty(${item.id}, -1)">-</button>
                <span>${item.quantity}</span>
                <button class="btn-qty-change" onclick="changeItemQty(${item.id}, 1)">+</button>
                <button class="btn-note-item" onclick="editItemNotes(${item.id}, '${item.notes || ''}')" title="Agregar nota"><i class="fas fa-edit"></i></button>
                <button class="btn-remove-item" onclick="removeItem(${item.id})"><i class="fas fa-trash"></i></button>
                `}
            </div>
        </div>`;
    });
    
    container.innerHTML = html;
    
    // Mostrar total pendiente si hay paid_total/remaining_total
    const remainingTotal = (typeof order.remaining_total !== 'undefined' && order.remaining_total !== null)
        ? parseFloat(order.remaining_total)
        : parseFloat(order.total);
    document.getElementById('orderSubtotal').textContent = 'S/ ' + (remainingTotal / (1 + igvPercent / 100)).toFixed(2);
    document.getElementById('orderIgv').textContent = 'S/ ' + (remainingTotal - remainingTotal / (1 + igvPercent / 100)).toFixed(2);
    document.getElementById('orderTotal').textContent = 'S/ ' + remainingTotal.toFixed(2);
    const isOrderTab = document.getElementById('tabOrder').style.display !== 'none';
    const totals = document.getElementById('orderTotals');
    totals.dataset.hasItems = 'true';
    totals.style.display = isOrderTab ? 'block' : 'none';
    document.getElementById('itemsCount').textContent = order.items.length;
    document.getElementById('itemsCount').style.display = 'inline';
}

const categoriesOnly = @json($categoriesOnly ?? false);
let activeCategory = categoriesOnly ? null : 'all';
window._searchQuery = '';

function filterProducts(categoryId) {
    activeCategory = categoryId;
    document.querySelectorAll('.category-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.category == categoryId);
    });
    applyFilters();
}

function searchProducts(query) {
    window._searchQuery = query.toLowerCase().trim();
    applyFilters();
}

function applyFilters() {
    const q = window._searchQuery || '';
    const grid = document.getElementById('productsList');
    const cats = document.getElementById('productsCategories');
    const backBtn = document.getElementById('backToCategories');

    if (categoriesOnly) {
        // Modo "solo categorías": al elegir una categoría (o buscar) se ocultan las
        // categorías y se muestran los productos en su lugar.
        const showProducts = q !== '' || activeCategory !== null;
        if (cats) cats.style.display = showProducts ? 'none' : '';
        if (grid) grid.style.display = showProducts ? '' : 'none';
        if (backBtn) backBtn.style.display = showProducts ? '' : 'none';
        if (!showProducts) return;
    } else if (grid) {
        grid.style.display = '';
    }

    document.querySelectorAll('.product-card').forEach(card => {
        const catMatch = activeCategory === 'all' || activeCategory === null || card.dataset.categoryId == activeCategory;
        const nameMatch = !q || card.dataset.productName.toLowerCase().includes(q);
        card.style.display = (catMatch && nameMatch) ? '' : 'none';
    });
}

function backToCategories() {
    activeCategory = null;
    window._searchQuery = '';
    const input = document.getElementById('productSearch');
    if (input) input.value = '';
    document.querySelectorAll('.category-btn').forEach(btn => btn.classList.remove('active'));
    applyFilters();
}

function loadAuxiliaryItems() {
    const container = document.getElementById('auxiliaryChips');
    const wrapper = document.getElementById('auxiliaryContainer');
    if (!container || !wrapper) return;

    container.innerHTML = '';
    wrapper.style.display = 'none';

    const items = restaurantAuxiliaryItems || [];
    if (items.length === 0) return;

    items.forEach(item => {
        const chip = document.createElement('span');
        chip.className = 'aux-chip';
        chip.dataset.id = item.id;
        chip.textContent = item.name;
        chip.onclick = function() { this.classList.toggle('selected'); };
        container.appendChild(chip);
    });

    wrapper.style.display = 'block';
}

function addProductToOrder(productId) {
    closeRestaurantKeyboard();
    pendingProductId = productId;
    const product = productsData.find(p => p.id === productId);
    document.getElementById('modalProductName').textContent = product.descripcion;
    document.getElementById('itemQtyInput').value = 1;
    document.getElementById('itemQtyInput').focus();
    loadAuxiliaryItems();
    document.getElementById('qtyOverlay').style.display = 'flex';
}

function closeQtyModal() {
    document.getElementById('qtyOverlay').style.display = 'none';
    document.getElementById('itemNotesInput').value = '';
    document.getElementById('auxiliaryContainer').style.display = 'none';
    document.getElementById('auxiliaryChips').innerHTML = '';
}

function confirmAddItem() {
    const quantity = parseFloat(document.getElementById('itemQtyInput').value);
    if (!Number.isInteger(quantity) || quantity < 1) {
        showError('La cantidad debe ser un número entero (1, 2, 3...)');
        return;
    }
    
    const itemNotes = document.getElementById('itemNotesInput').value.trim();
    const auxItems = [];
    document.querySelectorAll('.aux-chip.selected').forEach(chip => {
        auxItems.push(parseInt(chip.dataset.id));
    });
    document.getElementById('qtyOverlay').style.display = 'none';
    document.getElementById('itemNotesInput').value = '';
    document.getElementById('auxiliaryContainer').style.display = 'none';
    document.getElementById('auxiliaryChips').innerHTML = '';
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    
    fetch('/restaurant/orders/' + currentOrderId + '/items', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            product_id: pendingProductId,
            quantity: quantity,
            notes: itemNotes || null,
            auxiliary_items: auxItems.length > 0 ? auxItems : null,
            order_version: currentOrderVersion()
        })
    })
    .then(async res => {
        const text = await res.text();
        let data = null;

        try {
            data = JSON.parse(text);
        } catch (e) {
            data = null;
        }

        if (data && staleOrderResponse(data)) {
            return null;
        }

        if (!res.ok) {
            showError((data && data.message) || ('HTTP ' + res.status + ': ' + text));
            return null;
        }

        return data;
    })
    .then(data => {
        if (!data) return;

        if (data.success) {
            loadOrder(currentOrderId);
            switchTab('order');
        } else {
            showError(data.message || 'Error al agregar producto');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showError('Error al agregar producto: ' + err.message);
    });
}

function editItemNotes(itemId, currentNotes) {
    document.getElementById('editItemNotesItemId').value = itemId;
    document.getElementById('editItemNotesInput').value = currentNotes || '';
    document.getElementById('editItemNotesInput').focus();
    document.getElementById('itemNotesOverlay').style.display = 'flex';
}

function closeItemNotesModal() {
    document.getElementById('itemNotesOverlay').style.display = 'none';
}

function saveItemNotes() {
    const itemId = document.getElementById('editItemNotesItemId').value;
    const notes = document.getElementById('editItemNotesInput').value.trim();
    if (!itemId) return;
    closeItemNotesModal();
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    fetch('/restaurant/orders/items/' + itemId, {
        method: 'PUT',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            notes: notes || null,
            order_version: currentOrderVersion()
        })
    })
    .then(res => res.json())
    .then(data => {
        if (staleOrderResponse(data)) return;
        if (data.success) {
            loadOrder(currentOrderId);
        } else {
            showError(data.message || 'Error al guardar nota');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showError('Error al guardar nota');
    });
}

function changeItemQty(itemId, delta) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    
    fetch('/restaurant/orders/items/' + itemId, {
        method: 'PUT',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            quantity_delta: delta,
            order_version: currentOrderVersion()
        })
    })
    .then(res => res.json())
    .then(data => {
        if (staleOrderResponse(data)) return;
        if (data.success) {
            loadOrder(currentOrderId);
        } else {
            showError(data.message);
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showError('Error al cambiar cantidad');
    });
}

function removeItem(itemId) {
    const order = window.currentOrderData;
    const item = order ? order.items.find(i => i.id === itemId) : null;
    const needsAdmin = item && ['SENT', 'READY', 'DELIVERED'].includes(item.kitchen_status);
    
    if (needsAdmin) {
        if (pendingDeleteItems[itemId]) {
            pendingDeleteItemId = itemId;
            document.getElementById('adminPasswordItemId').value = itemId;
            document.getElementById('adminPasswordInput').value = '';
            document.getElementById('adminPasswordOverlay').style.display = 'flex';
            document.getElementById('adminPasswordInput').focus();
        } else {
            pendingDeleteItems[itemId] = true;
            showAlert('Este producto ya está enviado a cocina. Presione eliminar nuevamente para confirmar con su contraseña.');
        }
        return;
    }
    
    showConfirm('¿Eliminar producto?', function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        
        fetch('/restaurant/orders/items/' + itemId, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ order_version: currentOrderVersion() })
        })
        .then(res => res.json())
        .then(data => {
            if (staleOrderResponse(data)) return;
            if (data.success) {
                loadOrder(currentOrderId);
            } else {
                showError(data.message);
            }
        })
        .catch(err => {
            console.error('Error:', err);
            showError('Error al eliminar producto');
        });
    });
}

let confirmCallback = null;

function showConfirm(msg, callback) {
    document.getElementById('confirmMessage').textContent = msg;
    document.getElementById('confirmTitle').textContent = 'Confirmar';
    document.getElementById('confirmIcon').innerHTML = '<i class="fas fa-question-circle" style="color:#ffc107;"></i>';
    document.getElementById('confirmCancelBtn').style.display = '';
    confirmCallback = callback;
    document.getElementById('confirmOverlay').style.display = 'flex';
}

function closeConfirm() {
    document.getElementById('confirmOverlay').style.display = 'none';
    confirmCallback = null;
}

function confirmOk() {
    document.getElementById('confirmOverlay').style.display = 'none';
    if (confirmCallback) {
        const cb = confirmCallback;
        confirmCallback = null;
        cb();
    }
}

function showAlert(msg) {
    document.getElementById('confirmMessage').textContent = msg;
    document.getElementById('confirmTitle').textContent = '';
    document.getElementById('confirmIcon').innerHTML = '<i class="fas fa-check-circle" style="color:#28a745;"></i>';
    document.getElementById('confirmCancelBtn').style.display = 'none';
    document.getElementById('confirmOverlay').style.display = 'flex';
    document.getElementById('confirmOkBtn').onclick = function() {
        document.getElementById('confirmOverlay').style.display = 'none';
        document.getElementById('confirmOkBtn').onclick = confirmOk;
    };
}

function showError(msg) {
    document.getElementById('confirmMessage').textContent = msg;
    document.getElementById('confirmTitle').textContent = '';
    document.getElementById('confirmIcon').innerHTML = '<i class="fas fa-exclamation-circle" style="color:#dc3545;"></i>';
    document.getElementById('confirmCancelBtn').style.display = 'none';
    document.getElementById('confirmOverlay').style.display = 'flex';
    document.getElementById('confirmOkBtn').onclick = function() {
        document.getElementById('confirmOverlay').style.display = 'none';
        document.getElementById('confirmOkBtn').onclick = confirmOk;
    };
}

function showToast(msg, type) {
    const colores = { success: '#28a745', error: '#dc3545', warning: '#ffc107', info: '#17a2b8' };
    const iconos = { success: 'fa-check-circle', error: 'fa-times-circle', warning: 'fa-exclamation-triangle', info: 'fa-info-circle' };
    const estilo = colores[type] ? type : 'success';

    const toast = document.getElementById('toastAlert');
    const icon = document.getElementById('toastIcon');

    toast.style.background = colores[estilo];
    toast.style.color = estilo === 'warning' ? '#212529' : '#fff';
    if (icon) icon.className = 'fas ' + iconos[estilo] + ' mr-2';

    document.getElementById('toastMessage').textContent = msg;
    toast.style.display = 'flex';

    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(function() { toast.style.display = 'none'; }, 4000);
}

function sendToKitchen() {
    if (!currentOrderId) return;
    showConfirm('¿Enviar pedido a cocina?', function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch('/restaurant/orders/' + currentOrderId + '/send-to-kitchen', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ order_version: currentOrderVersion() })
        })
        .then(res => res.json())
        .then(data => {
            if (staleOrderResponse(data)) return;
            if (data.success) {
                showToast('Pedido enviado a cocina');
                closeModal();
            } else {
                showAlert(data.message || 'Error');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            showError('Error al enviar a cocina');
        });
    });
}

function printPrebill() {
    if (!currentOrderId) return;
    window.open('/restaurant/orders/' + currentOrderId + '/print-prebill', '_blank', 'width=400,height=600');
}

function showPrebillOptions(event) {
    if (!currentOrderId) return;
    document.getElementById('prebillOverlay').style.display = 'flex';
}

function closePrebillOptions() {
    document.getElementById('prebillOverlay').style.display = 'none';
}

function printPrebillTo(printerKey) {
    closePrebillOptions();
    if (!currentOrderId) return;

    var csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    fetch('/restaurant/orders/' + currentOrderId + '/print-prebill/' + printerKey, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json'
        }
    }).catch(function() {});
}

function showMoveTableModal() {
    buildTablePicker(false);
}

function showMergeTableModal() {
    buildTablePicker(true);
}

function buildTablePicker(isMerge) {
    if (!currentOrderId) return;
    var container = document.getElementById('moveTableList');
    var html = '';
    var currentTableIdNum = parseInt(currentTableId);

    document.getElementById('moveTableTitle').textContent = isMerge ? 'Fusionar pedido con otra mesa' : 'Mover pedido a otra mesa';

    allFloors.forEach(function(floor) {
        var hasTables = floor.tables && floor.tables.some(function(t) { return t.id !== currentTableIdNum; });
        if (!hasTables) return;

        html += '<div style="margin-bottom:12px;">';
        html += '<div style="font-weight:600; font-size:14px; color:#555; margin-bottom:6px; padding:4px 0; border-bottom:1px solid #eee;">' + floor.name + '</div>';

        floor.tables.forEach(function(t) {
            if (t.id === currentTableIdNum) return;
            var isOccupied = t.status === 'OCCUPIED';
            var isAvailable = t.status === 'AVAILABLE';

            if (isMerge && !isOccupied) return;

            var cssClass = isOccupied ? 'occupied' : (isAvailable ? 'available' : '');
            var icon = isOccupied ? 'fa-chair text-warning' : 'fa-chair text-success';
            var label = isOccupied ? 'Ocupada' : 'Disponible';

            html += '<div class="move-table-item ' + cssClass + '" onclick="' + (isMerge ? 'selectMergeTableFresh(' + t.id + ')' : 'selectMoveTable(' + t.id + ')') + '" data-table-id="' + t.id + '">';
            html += '<div class="table-icon"><i class="fas ' + icon + '"></i></div>';
            html += '<div style="flex:1;"><strong>' + t.name + '</strong><br><small style="color:#888;">' + label + '</small></div>';
            html += '</div>';
        });

        html += '</div>';
    });

    container.innerHTML = html || '<p style="text-align:center;color:#888;">' + (isMerge ? 'No hay otras mesas ocupadas' : 'No hay otras mesas disponibles') + '</p>';
    document.getElementById('moveTableOverlay').style.display = 'flex';
}

function closeMoveTableModal() {
    document.getElementById('moveTableOverlay').style.display = 'none';
}

function selectMoveTable(targetTableId) {
    closeMoveTableModal();
    showConfirm('¿Mover pedido a la mesa seleccionada?', function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch('/restaurant/orders/' + currentOrderId + '/move-table', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                table_id: targetTableId,
                order_version: currentOrderVersion()
            })
        })
        .then(res => res.json())
        .then(data => {
            if (staleOrderResponse(data)) return;
            if (data.success) {
                showAlert(data.message || 'Pedido movido');
                location.reload();
            } else {
                showError(data.message || 'Error al mover pedido');
            }
        })
        .catch(function() {
            showError('Error de conexión');
        });
    });
}

function findTableActiveOrder(tableId) {
    let found = null;

    (allFloors || []).forEach(function(floor) {
        (floor.tables || []).forEach(function(table) {
            if (String(table.id) === String(tableId) && table.orders && table.orders.length > 0) {
                found = table.orders[0];
            }
        });
    });

    return found;
}

function selectMergeTable(targetTableId) {
    closeMoveTableModal();
    const destinationOrder = findTableActiveOrder(targetTableId);

    showConfirm('¿Fusionar el pedido de esta mesa con el pedido de la mesa seleccionada? Todos los productos quedarán juntos.', function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        fetch('/restaurant/orders/' + currentOrderId + '/merge', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                table_id: targetTableId,
                order_version: currentOrderVersion(),
                destination_order_id: destinationOrder ? destinationOrder.id : null,
                destination_order_updated_at: destinationOrder ? destinationOrder.updated_at : null
            })
        })
        .then(res => res.json())
        .then(data => {
            if (staleOrderResponse(data)) return;
            if (data.success) {
                showAlert(data.message || 'Pedidos fusionados');
                location.reload();
            } else {
                showError(data.message || 'Error al fusionar');
            }
        })
        .catch(function() {
            showError('Error de conexión');
        });
    });
}

function selectMergeTableFresh(targetTableId) {
    closeMoveTableModal();

    fetchWithTimeout('/restaurant/tables/' + targetTableId + '/order', {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    }, 10000)
    .then(handlePollResponse)
    .then(function(data) {
        if (!data.success || !data.order) {
            showError(data.message || 'La mesa destino no tiene un pedido activo.');
            return;
        }

        const destinationOrder = data.order;

        showConfirm('¿Fusionar el pedido de esta mesa con el pedido de la mesa seleccionada? Todos los productos quedarán juntos.', function() {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            fetch('/restaurant/orders/' + currentOrderId + '/merge', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    table_id: targetTableId,
                    order_version: currentOrderVersion(),
                    destination_order_id: destinationOrder.id,
                    destination_order_updated_at: destinationOrder.updated_at
                })
            })
            .then(res => res.json())
            .then(data => {
                if (staleOrderResponse(data)) return;
                if (data.success) {
                    showAlert(data.message || 'Pedidos fusionados');
                    location.reload();
                } else {
                    showError(data.message || 'Error al fusionar');
                }
            })
            .catch(function() {
                showError('Error de conexión');
            });
        });
    })
    .catch(function() {
        showError('No se pudo consultar el pedido de la mesa destino.');
    });
}

function openCashDrawer() {
    fetch('/pos/open-drawer', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
            'Accept': 'application/json'
        }
    })
    .then(function(r) { return r.json(); })
    .then(function(config) {
        if (!config.success) {
            showError(config.message || 'Error');
            return;
        }
        var body = 'mode=escpos&data=' + encodeURIComponent(config.data);
        if (config.printer) body += '&printer=' + encodeURIComponent(config.printer);
        else if (config.ip) { body += '&ip=' + config.ip + '&port=' + config.port; }
        fetch(printServerUrl + '/print', {
            method: 'POST',
            mode: 'no-cors',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body
        })
        .catch(function() {});
        showToast('Cajón abierto');
    })
    .catch(function() {
        showError('Error al obtener configuración');
    });
}

function closeTable() {
    if (!currentOrderId) return;
    showConfirm('¿Cerrar pedido?', function() {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
        
        fetch('/restaurant/orders/' + currentOrderId + '/close', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ order_version: currentOrderVersion() })
        })
        .then(res => res.json())
        .then(data => {
            if (staleOrderResponse(data)) return;
            if (data.success) {
                showAlert('Pedido cerrado');
                location.reload();
            } else {
                showError(data.message || 'Error');
            }
        })
        .catch(err => {
            console.error('Error:', err);
            showError('Error al cerrar pedido');
        });
    });
}

function cancelOrder() {
    if (!currentOrderId) return;
    
    const order = window.currentOrderData;
    const hasKitchenItems = order && order.items && order.items.some(i => ['SENT', 'READY', 'DELIVERED'].includes(i.kitchen_status));
    
    if (hasKitchenItems) {
        if (pendingCancelAction) {
            pendingCancelAction = currentOrderId;
            document.getElementById('adminPasswordItemId').value = 'cancel_' + currentOrderId;
            document.getElementById('adminPasswordInput').value = '';
            document.getElementById('adminPasswordOverlay').style.display = 'flex';
            document.getElementById('adminPasswordInput').focus();
        } else {
            pendingCancelAction = true;
            showAlert('El pedido tiene productos en cocina. Presione Anular nuevamente para confirmar con su contraseña.');
        }
        return;
    }
    
    showConfirm('¿Anular pedido?', cancelOrderRequest);
}

function cancelOrderRequest(password) {
    const body = password ? { admin_password: password } : {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    
    fetch('/restaurant/orders/' + currentOrderId + '/cancel', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify(Object.assign({}, body, {
            order_version: currentOrderVersion()
        }))
    })
    .then(res => res.json())
    .then(data => {
        if (staleOrderResponse(data)) return;
        if (data.success) {
            showAlert('Pedido anulado');
            const tableCard = document.querySelector(`.table-card[data-table-id="${currentTableId}"]`);
            if (tableCard) {
                setTableCardState(tableCard, 'available', false);
                tableCard.dataset.orderId = '';
                const orderDiv = tableCard.querySelector('.table-order');
                if (orderDiv) orderDiv.remove();
            }
            location.reload();
        } else {
            showError(data.message || 'Error');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showError('Error al anular pedido');
    });
}

function closeAdminPasswordModal() {
    document.getElementById('adminPasswordOverlay').style.display = 'none';
    pendingCancelAction = null;
}

function confirmAdminPassword() {
    const itemId = document.getElementById('adminPasswordItemId').value;
    const password = document.getElementById('adminPasswordInput').value;
    if (!password) { showError('Ingrese su contraseña'); return; }
    
    closeAdminPasswordModal();
    
    if (itemId.startsWith('cancel_')) {
        cancelOrderRequest(password);
        return;
    }
    
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    fetch('/restaurant/orders/items/' + itemId, {
        method: 'DELETE',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            admin_password: password,
            order_version: currentOrderVersion()
        })
    })
    .then(res => res.json())
    .then(data => {
        delete pendingDeleteItems[itemId];
        if (staleOrderResponse(data)) return;
        if (data.success) {
            loadOrder(currentOrderId);
        } else {
            showError(data.message || 'Error');
        }
    })
    .catch(err => {
        console.error('Error:', err);
        showError('Error al eliminar producto');
    });
}

function handlePollResponse(res) {
    if (res.status === 401 || (res.redirected && res.url.indexOf('/login') !== -1)) {
        window.location.href = '/login';
        return Promise.reject('unauthenticated');
    }

    if (!res.ok) {
        return Promise.reject('HTTP ' + res.status);
    }

    return res.json();
}

function currentOrderVersion() {
    return window.currentOrderData && window.currentOrderData.version
        ? window.currentOrderData.version
        : null;
}

function staleOrderResponse(data) {
    if (data && data.requires_reload) {
        showError(data.message || 'Otro usuario actualizó este pedido. Recargue la mesa.');
        if (currentOrderId) {
            loadOrder(currentOrderId);
        }
        return true;
    }
    return false;
}

let tableLockTimer = null;
let tableLockAbort = null;

function refreshTableLock() {
    if (!orderModalOpen || !currentTableId || document.hidden || tableLockAbort) return;

    const controller = new AbortController();
    const timeoutId = setTimeout(function() { controller.abort(); }, 10000);
    tableLockAbort = controller;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    fetch('/restaurant/tables/' + currentTableId + '/lock', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        signal: controller.signal
    })
    .then(function(res) {
        if (res.status === 401 || (res.redirected && res.url.indexOf('/login') !== -1)) {
            window.location.href = '/login';
            return null;
        }

        return res.json().catch(function() { return {}; }).then(function(data) {
            return { ok: res.ok, status: res.status, data: data };
        });
    })
    .then(function(result) {
        if (!result) return;

        if (result.status === 409 && result.data && result.data.requires_reload) {
            showToast(result.data.message || 'La mesa fue tomada por otro usuario');
            closeModal(true);
            setTimeout(function() { pollRestaurantData(); }, 300);
            return;
        }

        if (!result.ok || !result.data.success) {
            showError((result.data && result.data.message) || 'No se pudo renovar el bloqueo de la mesa');
        }
    })
    .catch(function() {})
    .finally(function() {
        clearTimeout(timeoutId);
        if (tableLockAbort === controller) {
            tableLockAbort = null;
        }
    });
}

function startTableLockHeartbeat() {
    stopTableLockHeartbeat();

    tableLockTimer = setInterval(refreshTableLock, 60000);
}

function stopTableLockHeartbeat() {
    if (tableLockTimer !== null) {
        clearInterval(tableLockTimer);
        tableLockTimer = null;
    }

    if (tableLockAbort) {
        tableLockAbort.abort();
        tableLockAbort = null;
    }
}

function refreshOpenOrderIfChanged(orders) {
    if (!orderModalOpen || !currentOrderId || !window.currentOrderData || document.hidden) {
        return;
    }

    if (hasOpenTableOverlay()) return;

    const serverOrder = (orders || []).find(function(order) {
        return String(order.id) === String(currentOrderId);
    });

    if (!serverOrder) {
        if (['COMPLETED', 'CANCELLED'].includes(window.currentOrderData.status)) {
            showToast('El pedido ya fue cerrado por otro usuario');
            closeModal();
        } else {
            loadOrder(currentOrderId);
        }
        return;
    }

    if (currentTableId && serverOrder.table_id && String(serverOrder.table_id) !== String(currentTableId)) {
        loadOrder(currentOrderId);
        return;
    }

    if (serverOrder.version && serverOrder.version !== window.currentOrderData.version) {
        // Si aún no había versión local (pedido recién abierto), recarga sin avisar de otro usuario.
        if (window.currentOrderData.version) {
            showToast('Otro usuario actualizó el pedido');
        }
        loadOrder(currentOrderId);
    }
}

// Cambia el estado de una mesa preservando la clase 'locked-by-other' (bloqueo de otro usuario).
function setTableCardState(card, state, hasOrder) {
    card.classList.remove('available', 'occupied', 'reserved', 'has-order');
    card.classList.add(state);
    if (hasOrder) card.classList.add('has-order');
}

let restaurantPolling = false;
let restaurantPollFailures = 0;

function showConnectionWarning() {
    const el = document.getElementById('connectionWarning');
    if (el) el.style.display = 'inline-block';
}

function hideConnectionWarning() {
    const el = document.getElementById('connectionWarning');
    if (el) el.style.display = 'none';
}

function updateTableOrders(orders) {
    const tablesWithOrders = {};
    const ordersByTable = {};

    orders.forEach(order => {
        ordersByTable[String(order.table_id)] = order;
        tablesWithOrders[order.table_id] = order;
        const card = document.querySelector(`.table-card[data-table-id="${order.table_id}"]`);
        if (!card) return;
        setTableCardState(card, 'occupied', true);
        if (!orderModalOpen) {
            card.dataset.orderId = order.id;
        }
        let orderDiv = card.querySelector('.table-order');
        if (!orderDiv) {
            orderDiv = document.createElement('div');
            orderDiv.className = 'table-order';
            card.appendChild(orderDiv);
        }
        orderDiv.textContent = order.order_number;
    });

    // Mantiene sincronizada la copia usada por el selector de mover/fusionar mesas.
    (allFloors || []).forEach(function(floor) {
        (floor.tables || []).forEach(function(table) {
            const order = ordersByTable[String(table.id)];

            if (order) {
                table.status = 'OCCUPIED';
                table.orders = [order];
            } else {
                if (table.status === 'OCCUPIED') {
                    table.status = 'AVAILABLE';
                }
                table.orders = [];
            }
        });
    });

    document.querySelectorAll('.table-card').forEach(card => {
        const tid = parseInt(card.dataset.tableId);
        if (!tid) return;
        if (!tablesWithOrders[tid]) {
            card.dataset.orderId = '';
            const orderDiv = card.querySelector('.table-order');
            if (orderDiv) orderDiv.remove();

            if (card.classList.contains('occupied')) {
                setTableCardState(card, 'available', false);
            }
        }
    });
}

function updateTableLocks(locks) {
    document.querySelectorAll('.table-card').forEach(card => {
        card.classList.remove('locked-by-other');
        delete card.dataset.lockedBy;
    });

    (Array.isArray(locks) ? locks : []).forEach(lock => {
        if (lock.locked_by === currentUserId) return;
        const card = document.querySelector(`.table-card[data-table-id="${lock.table_id}"]`);
        if (!card) return;
        card.classList.add('locked-by-other');
        card.dataset.lockedBy = lock.user_name;
    });
}

function pollRestaurantData() {
    if (restaurantPolling || document.hidden) return;
    restaurantPolling = true;

    const controller = new AbortController();
    const timeoutId = setTimeout(function() { controller.abort(); }, 10000);
    const orderParam = currentOrderId ? '&order_id=' + encodeURIComponent(currentOrderId) : '';

    fetch('/restaurant/poll?_=' + Date.now() + orderParam, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        signal: controller.signal
    })
    .then(handlePollResponse)
    .then(data => {
        if (!data.success) {
            restaurantPollFailures++;
            if (restaurantPollFailures >= 3) showConnectionWarning();
            return;
        }

        updateTableOrders(data.orders || []);
        updateTableLocks(data.locks || []);
        refreshOpenOrderIfChanged(data.orders || []);
        restaurantPollFailures = 0;
        hideConnectionWarning();
    })
    .catch(() => {
        restaurantPollFailures++;
        if (restaurantPollFailures >= 3) showConnectionWarning();
    })
    .finally(() => {
        clearTimeout(timeoutId);
        restaurantPolling = false;
    });
}

function unlockAllTables() {
    if (!confirm('¿Desbloquear todas las mesas?')) return;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    fetch('/restaurant/tables/unlock-all', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Error al desbloquear mesas');
        }
    })
    .catch(() => {
        alert('Error al desbloquear mesas');
    });
}

let printPolling = false;

function pollPrintServer() {
    if (printPolling || document.hidden) return;
    printPolling = true;

    const controller = new AbortController();
    const timeoutId = setTimeout(function() { controller.abort(); }, 10000);

    fetch('/restaurant/print-status?_=' + Date.now(), {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        signal: controller.signal
    })
    .then(handlePollResponse)
    .then(data => {
        const badge = document.getElementById('printServerBadge');
        if (!badge) return;
        if (data.running) {
            badge.className = 'badge badge-success';
            badge.innerHTML = '<i class="fas fa-check-circle"></i> Print Server activo';
        } else {
            badge.className = 'badge badge-danger';
            badge.innerHTML = '<i class="fas fa-times-circle"></i> Print Server inactivo';
        }
    })
    .catch(() => {
        const badge = document.getElementById('printServerBadge');
        if (badge) {
            badge.className = 'badge badge-danger';
            badge.innerHTML = '<i class="fas fa-times-circle"></i> Print Server inactivo';
        }
    })
    .finally(() => {
        clearTimeout(timeoutId);
        printPolling = false;
    });
}

function showChargeModal() {
    if (!window.currentOrderData) return;
    const order = window.currentOrderData;
    if (['OPEN', 'COMPLETED', 'CANCELLED'].includes(order.status)) {
        showError(order.status === 'OPEN'
            ? 'Debe enviar el pedido a cocina antes de cobrar'
            : 'El pedido ya fue cerrado o anulado. Recargue la mesa.');
        return;
    }
    const total = parseFloat(order.total) || 0;
    document.getElementById('chargeOrderNumber').textContent = '#' + (order.order_number || order.id);
    document.getElementById('chargeSubtotal').textContent = 'S/ ' + (parseFloat(order.subtotal) || total / (1 + igvPercent / 100)).toFixed(2);
    document.getElementById('chargeIgv').textContent = 'S/ ' + (parseFloat(order.igv) || total - total / (1 + igvPercent / 100)).toFixed(2);
    document.getElementById('chargeTotal').textContent = 'S/ ' + total.toFixed(2);
    document.getElementById('paymentsContainer').innerHTML = '';
    addPaymentRow(total);
    var defaultCustomer = customersData.find(function(c) { return c.documento_numero === '88888888'; });
    if (defaultCustomer) {
        document.getElementById('chargeCustomerId').value = defaultCustomer.id;
        document.getElementById('chargeCustomerSearch').value = defaultCustomer.nombre;
    }
    document.getElementById('chargeOverlay').style.display = 'flex';
    updateChargeSerie();
    refreshCustomers();
}

function addPaymentRow(amount) {
    const container = document.getElementById('paymentsContainer');
    const row = document.createElement('div');
    row.className = 'payment-row';
    row.style.cssText = 'display:flex; gap:6px; margin-bottom:5px; align-items:center;';
    row.innerHTML = `
        <select class="payment-method form-control form-control-sm" style="flex:1;">
            <option value="EFECTIVO">EFECTIVO</option>
            <option value="TARJETA">TARJETA</option>
            <option value="YAPE">YAPE</option>
            <option value="PLIN">PLIN</option>
            <option value="TRANSFERENCIA">TRANSFERENCIA</option>
        </select>
        <input type="number" class="payment-amount form-control form-control-sm" style="flex:1;" step="0.01" min="0" placeholder="Monto" oninput="updatePaymentSummary()">
        <button type="button" class="btn btn-danger btn-sm" onclick="removePaymentRow(this)" style="width:30px;height:30px;padding:0;">×</button>
    `;
    if (amount && amount > 0) {
        row.querySelector('.payment-amount').value = parseFloat(amount).toFixed(2);
    }
    container.appendChild(row);
    updatePaymentSummary();
}

function removePaymentRow(btn) {
    if (document.querySelectorAll('.payment-row').length <= 1) return;
    btn.closest('.payment-row').remove();
    updatePaymentSummary();
}

let virtualPaymentWarningShown = false;
const VIRTUAL_PAYMENT_METHODS = ['YAPE', 'PLIN', 'TARJETA', 'TRANSFERENCIA'];

function getVirtualPaymentError(payments, total) {
    let paid = 0;

    for (let i = 0; i < payments.length; i++) {
        const payment = payments[i];
        const amount = parseFloat(payment.amount) || 0;
        const method = String(payment.method || '').toUpperCase();
        const pending = Math.max(0, total - paid);

        if (VIRTUAL_PAYMENT_METHODS.includes(method) && amount > pending + 0.001) {
            return 'El pago virtual (Yape, Plin, Tarjeta y Transferencia) no puede superar el saldo pendiente de S/ '
                + pending.toFixed(2) + '. Solo el efectivo permite vuelto.';
        }

        paid += amount;
    }

    return null;
}

function updatePaymentSummary() {
    const total = parseFloat(document.getElementById('chargeTotal').textContent.replace('S/ ', '')) || 0;
    const rows = document.querySelectorAll('.payment-row');
    const payments = [];
    let sum = 0;

    rows.forEach(function(row) {
        const amount = parseFloat(row.querySelector('.payment-amount').value) || 0;
        const method = row.querySelector('.payment-method').value.toUpperCase();
        sum += amount;
        payments.push({ method: method, amount: amount });
    });

    const virtualError = getVirtualPaymentError(payments, total);
    const pending = Math.max(0, total - sum);
    const vuelto = virtualError ? 0 : Math.max(0, sum - total);
    document.getElementById('pendingAmount').textContent = pending.toFixed(2);
    document.getElementById('chargeVuelto').textContent = vuelto.toFixed(2);

    const btn = document.getElementById('btnProcessCharge');
    if (virtualError) {
        if (!virtualPaymentWarningShown) {
            virtualPaymentWarningShown = true;
            showError(virtualError);
        }
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-credit-card"></i> PAGO VIRTUAL EXCEDE EL SALDO PENDIENTE';
    } else if (pending === 0 && sum > 0) {
        virtualPaymentWarningShown = false;
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-credit-card"></i> COBRAR S/ ' + total.toFixed(2);
    } else if (sum === 0) {
        virtualPaymentWarningShown = false;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-credit-card"></i> COBRAR S/ ' + total.toFixed(2);
    } else {
        virtualPaymentWarningShown = false;
        btn.disabled = true;
        btn.innerHTML = 'Faltan S/ ' + pending.toFixed(2);
    }
}

function closeChargeModal() {
    document.getElementById('chargeOverlay').style.display = 'none';
}

// === DIVIDIR CUENTA ===
let splitOrder = null;
let splitSplits = [];
let splitItemPool = [];
let splitCounter = 0;
let activeSplitCustomerIndex = null;

function showSplitModal() {
    const order = window.currentOrderData;
    if (!order) return;
    if (['OPEN', 'COMPLETED', 'CANCELLED'].includes(order.status)) {
        showError(order.status === 'OPEN'
            ? 'Debe enviar el pedido a cocina antes de cobrar'
            : 'El pedido ya fue cerrado o anulado. Recargue la mesa.');
        return;
    }
    
    splitOrder = order;
    splitSplits = [];
    activeSplitCustomerIndex = null;
    
    // Items disponibles: no cancelados y no pagados
    splitItemPool = (order.items || []).filter(function(it) {
        return it.kitchen_status !== 'CANCELLED' && !it.paid_invoice_id;
    });
    
    if (splitItemPool.length === 0) {
        showError('No hay productos pendientes para dividir');
        return;
    }
    
    document.getElementById('splitOrderNumber').textContent = '#' + (order.order_number || order.id);
    document.getElementById('splitError').style.display = 'none';
    document.getElementById('splitSplitsContainer').innerHTML = '';
    
    document.getElementById('splitOverlay').style.display = 'flex';
    addSplit();
    updateSplitTotals();
    refreshCustomers();
}

function closeSplitModal() {
    document.getElementById('splitOverlay').style.display = 'none';
    splitOrder = null;
    splitSplits = [];
    splitItemPool = [];
    activeSplitCustomerIndex = null;
}

function getSplitItemAvailable(itemId, excludeSplitId) {
    // Sumar lo ya asignado en las otras splits (excluyendo la que se está editando)
    let allocated = 0;
    splitSplits.forEach(function(s) {
        if (excludeSplitId !== undefined && s.splitId === excludeSplitId) return;
        s.items.forEach(function(si) {
            if (si.item_id === itemId) allocated += (parseFloat(si.quantity) || 0);
        });
    });
    const orig = splitItemPool.find(function(p) { return p.id === itemId; });
    const available = orig ? (parseFloat(orig.quantity) || 0) : 0;
    return Math.max(0, available - allocated);
}

function addSplit() {
    const splitId = splitCounter++;
    splitSplits.push({
        splitId: splitId,
        items: [],           // [{item_id, quantity}]
        customer_id: null,
        document_type: 'NV',
        payments: [{'method': 'EFECTIVO', 'amount': 0}],
        solo_consumo: false
    });
    
    const container = document.getElementById('splitSplitsContainer');
    const div = document.createElement('div');
    div.className = 'split-block';
    div.style.cssText = 'border:1px solid #ddd; border-radius:8px; padding:12px; margin-bottom:10px; background:#fafafa;';
    div.id = 'splitBlock_' + splitId;
    
    let itemsHtml = '';
    splitItemPool.forEach(function(item) {
        const avail = parseFloat(item.quantity) || 0;
        itemsHtml += '<div class="split-item-row" data-item-id="' + item.id + '" style="display:flex; gap:6px; align-items:center; margin-bottom:4px;">' +
            '<input type="number" min="0" max="' + avail + '" step="1" value="0" ' +
            'onchange="updateSplitAllocation(' + splitId + ', ' + item.id + ', this.value)" ' +
            'style="width:70px;" class="form-control form-control-sm split-qty">' +
            '<span style="flex:1; font-size:13px;">' + item.product_name + '</span>' +
            '<span style="font-size:11px; color:#6f42c1; width:80px; text-align:right;">S/ ' + parseFloat(item.unit_price || 0).toFixed(2) + '</span>' +
            '<span style="font-size:11px; color:#999;">disp: ' + avail + '</span>' +
            '<span style="font-size:11px; color:#28a745; width:70px; text-align:right;" class="split-item-total">S/ 0.00</span>' +
        '</div>';
    });

    // Cliente por defecto: Clientes Varios (DNI 88888888)
    const defaultCustomer = customersData.find(function(c) { return c.documento_numero === '88888888'; });
    const defaultCustomerId = defaultCustomer ? defaultCustomer.id : '';
    const defaultCustomerName = defaultCustomer ? defaultCustomer.nombre : '';
    splitSplits[splitSplits.length - 1].customer_id = defaultCustomerId || null;
    
    div.innerHTML = '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">' +
        '<strong style="color:#6f42c1;">División ' + (splitSplits.length) + '</strong>' +
        '<button class="btn btn-danger btn-xs" onclick="removeSplit(' + splitId + ')" style="padding:2px 6px; font-size:11px;">×</button>' +
        '</div>' +
        '<div class="split-items" style="margin-bottom:8px;">' + itemsHtml + '</div>' +
        '<div style="display:flex; gap:6px; margin-bottom:8px;">' +
            '<div style="flex:1; position:relative;"><label style="font-size:11px;">Cliente</label>' +
                '<div style="display:flex; gap:4px;">' +
                    '<input type="text" class="form-control form-control-sm split-customer-search" placeholder="Buscar..." value="' + defaultCustomerName + '" oninput="searchSplitCustomers(' + splitId + ', this.value)" autocomplete="off" style="flex:1;">' +
                    '<input type="hidden" class="split-customer-id" value="' + defaultCustomerId + '">' +
                    '<button type="button" class="btn btn-sm btn-success" onclick="openSplitCustomerModal(' + splitId + ')" title="Nuevo cliente" style="padding:4px 8px;"><i class="fas fa-plus"></i></button>' +
                    '<div class="split-customer-dropdown" style="display:none; position:absolute; top:100%; left:0; right:0; background:#fff; border:1px solid #ddd; border-radius:4px; max-height:150px; overflow-y:auto; z-index:999;"></div>' +
                '</div>' +
            '</div>' +
            '<div style="flex:1;"><label style="font-size:11px;">Tipo Doc</label>' +
                '<select class="form-control form-control-sm split-doc-type" onchange="updateSplitAllocation(' + splitId + ', null, null)">' +
                    '<option value="NV">NV</option><option value="03">BOLETA</option><option value="01">FACTURA</option>' +
                '</select>' +
            '</div>' +
        '</div>' +
        '<div style="margin-bottom:6px;"><label style="font-size:11px;">Pago</label>' +
            '<div class="split-payment-row" style="display:flex; gap:4px;">' +
                '<select class="form-control form-control-sm split-payment-method" onchange="updateSplitAllocation(' + splitId + ', null, null)">' +
                    '<option value="EFECTIVO">EFECTIVO</option><option value="TARJETA">TARJETA</option>' +
                    '<option value="YAPE">YAPE</option><option value="PLIN">PLIN</option>' +
                    '<option value="TRANSFERENCIA">TRANSFERENCIA</option>' +
                '</select>' +
                '<input type="number" class="form-control form-control-sm split-payment-amount" step="0.01" min="0" value="0" oninput="updateSplitAllocation(' + splitId + ', null, null)">' +
            '</div>' +
            '<div style="margin-top:4px;"><label class="custom-control custom-checkbox" style="font-size:11px;">' +
                '<input type="checkbox" class="custom-control-input split-solo-consumo" onchange="updateSplitAllocation(' + splitId + ', null, null)"><span class="custom-control-label">Solo Consumo</span>' +
            '</label></div>' +
        '</div>' +
        '<div style="text-align:right; font-weight:bold; font-size:13px;">Total División: <span class="split-block-total" style="color:#6f42c1;">S/ 0.00</span></div>';
    
    container.appendChild(div);
    
    // Blur: ocultar dropdown de clientes y guardar customer_id
    const custSearch = div.querySelector('.split-customer-search');
    const custDropdown = div.querySelector('.split-customer-dropdown');
    custSearch.addEventListener('blur', function() {
        setTimeout(function() { if (custDropdown) custDropdown.style.display = 'none'; }, 200);
    });
    custSearch.addEventListener('blur', function() {
        setTimeout(function() { updateSplitCustomerId(splitId); }, 250);
    });
}

function removeSplit(splitId) {
    const el = document.getElementById('splitBlock_' + splitId);
    if (el) el.remove();
    splitSplits = splitSplits.filter(function(s) { return s.splitId !== splitId; });
    updateSplitTotals();
}

function openSplitCustomerModal(splitId) {
    activeSplitCustomerIndex = splitId;
    document.getElementById('splitOverlay').style.display = 'none';
    document.getElementById('customerFrame').src = '/customers/create?company_id=' + companyId + '&modal=1';
    document.getElementById('customerModalOverlay').style.display = 'flex';
}

function updateSplitAllocation(index, itemId, value) {
    const block = document.getElementById('splitBlock_' + index);
    if (!block) return;
    
    const split = splitSplits.find(function(s) { return s.splitId === index; });
    if (!split) return;
    
    // 1) Limitar cantidades por item (no exceder disponible considerando otras splits)
    splitItemPool.forEach(function(item) {
        const avail = getSplitItemAvailable(item.id, index);
        block.querySelectorAll('.split-item-row[data-item-id="' + item.id + '"] .split-qty').forEach(function(q) {
            q.max = Math.max(0, avail);
            if (parseFloat(q.value) > avail) q.value = Math.max(0, avail);
        });
    });
    
    // 2) Reconstruir items desde los inputs (ya limitados)
    split.items = [];
    block.querySelectorAll('.split-item-row').forEach(function(row) {
        const id = parseInt(row.dataset.itemId);
        const qty = parseFloat(row.querySelector('.split-qty').value) || 0;
        if (qty > 0) split.items.push({item_id: id, quantity: qty});
    });
    
    // 2b) Actualizar el total por línea de cada fila (qty × precio unitario)
    block.querySelectorAll('.split-item-row').forEach(function(row) {
        const id = parseInt(row.dataset.itemId);
        const qty = parseFloat(row.querySelector('.split-qty').value) || 0;
        const orig = splitItemPool.find(function(p) { return p.id === id; });
        const rowTotal = orig ? qty * (parseFloat(orig.unit_price) || 0) : 0;
        row.querySelector('.split-item-total').textContent = 'S/ ' + rowTotal.toFixed(2);
    });
    
    // 3) Leer tipo doc y solo consumo
    split.document_type = block.querySelector('.split-doc-type').value;
    split.solo_consumo = block.querySelector('.split-solo-consumo').checked;
    
    // 4) Total previo (para detectar pago auto-sugerido) y nuevo total
    const totalEl = block.querySelector('.split-block-total');
    const prevTotal = parseFloat((totalEl.textContent || '0').replace(/[^0-9.]/g, '')) || 0;
    let total = 0;
    split.items.forEach(function(si) {
        const orig = splitItemPool.find(function(p) { return p.id === si.item_id; });
        if (orig) total += (parseFloat(si.quantity) || 0) * (parseFloat(orig.unit_price) || 0);
    });
    totalEl.textContent = 'S/ ' + total.toFixed(2);
    
    // 5) Pago: si era auto-sugerido (igual al total previo) o 0, sugerir nuevo total
    const payInput = block.querySelector('.split-payment-amount');
    const payVal = parseFloat(payInput.value) || 0;
    if (payVal === 0 || (prevTotal > 0 && Math.abs(payVal - prevTotal) < 0.001)) {
        payInput.value = total.toFixed(2);
    }
    split.payments = [{'method': block.querySelector('.split-payment-method').value, 'amount': parseFloat(payInput.value) || 0}];
    
    updateSplitTotals();
}

function searchSplitCustomers(splitId, term) {
    const block = document.getElementById('splitBlock_' + splitId);
    if (!block) return;
    const dropdown = block.querySelector('.split-customer-dropdown');
    if (term.length < 2) { dropdown.style.display = 'none'; return; }
    // El usuario está escribiendo una búsqueda nueva: invalidar cliente seleccionado
    const split = splitSplits.find(function(s) { return s.splitId === splitId; });
    if (split) split.customer_id = null;
    block.querySelector('.split-customer-id').value = '';
    const termLower = term.toLowerCase();
    const results = customersData.filter(function(c) {
        return (c.nombre && c.nombre.toLowerCase().includes(termLower)) ||
               (c.documento_numero && c.documento_numero.includes(term));
    });
    if (results.length === 0) {
        dropdown.innerHTML = '<div style="padding:8px;color:#999;">Sin resultados</div>';
        dropdown.style.display = 'block';
        return;
    }
    let html = '';
    results.slice(0, 10).forEach(function(customer) {
        const safeName = (customer.nombre || '').replace(/'/g, "\\'");
        html += '<div class="customer-option" onmousedown="selectSplitCustomer(' + splitId + ', ' + customer.id + ', \'' + safeName + '\')">' +
            '<div class="customer-option-name">' + customer.nombre + '</div>' +
            '<div class="customer-option-doc">' + (customer.documento_tipo || '') + ': ' + (customer.documento_numero || '') + '</div></div>';
    });
    dropdown.innerHTML = html;
    dropdown.style.display = 'block';
}

function selectSplitCustomer(splitId, customerId, nombre) {
    const block = document.getElementById('splitBlock_' + splitId);
    if (!block) return;
    block.querySelector('.split-customer-id').value = customerId;
    block.querySelector('.split-customer-search').value = nombre;
    block.querySelector('.split-customer-dropdown').style.display = 'none';
    const split = splitSplits.find(function(s) { return s.splitId === splitId; });
    if (split) split.customer_id = customerId;
}

function updateSplitCustomerId(splitId) {
    const block = document.getElementById('splitBlock_' + splitId);
    if (!block) return;
    const split = splitSplits.find(function(s) { return s.splitId === splitId; });
    if (split) split.customer_id = block.querySelector('.split-customer-id').value || null;
}

function updateSplitTotals() {
    let allocatedTotal = 0;
    let remainingTotal = 0;
    let splitTotal = 0;
    
    splitSplits.forEach(function(s) {
        let t = 0;
        s.items.forEach(function(si) {
            const orig = splitItemPool.find(function(p) { return p.id === si.item_id; });
            if (orig) t += (parseFloat(si.quantity) || 0) * (parseFloat(orig.unit_price) || 0);
        });
        s.total = t;
        splitTotal += t;
    });
    
    // Total pendiente real = suma items del pool
    splitItemPool.forEach(function(item) {
        remainingTotal += (parseFloat(item.quantity) || 0) * (parseFloat(item.unit_price) || 0);
    });
    
    allocatedTotal = splitTotal;
    
    document.getElementById('splitTotalPending').textContent = 'S/ ' + remainingTotal.toFixed(2);
    document.getElementById('splitTotalAllocated').textContent = 'S/ ' + allocatedTotal.toFixed(2);
    document.getElementById('splitTotalRemaining').textContent = 'S/ ' + Math.max(0, remainingTotal - allocatedTotal).toFixed(2);
}

function confirmSplit() {
    const errorDiv = document.getElementById('splitError');
    errorDiv.style.display = 'none';
    
    // Validar al menos una división con items
    const validSplits = splitSplits.filter(function(s) { return s.items.length > 0; });
    if (validSplits.length === 0) {
        errorDiv.textContent = 'Debe asignar productos a al menos una división.';
        errorDiv.style.display = 'block';
        return;
    }
    
    // Validar que no se exceda la cantidad disponible por item
    let itemCheck = {};
    let qtyError = false;
    validSplits.forEach(function(s) {
        s.items.forEach(function(si) {
            const q = parseFloat(si.quantity) || 0;
            if (q < 0 || q != Math.floor(q)) qtyError = true;
            itemCheck[si.item_id] = (itemCheck[si.item_id] || 0) + q;
        });
    });
    
    if (qtyError) {
        errorDiv.textContent = 'Las cantidades deben ser números enteros (0, 1, 2...).';
        errorDiv.style.display = 'block';
        return;
    }
    
    for (var i = 0; i < splitItemPool.length; i++) {
        var item = splitItemPool[i];
        var qty = parseFloat(item.quantity) || 0;
        var allocated = itemCheck[item.id] || 0;
        if (allocated > qty + 0.001) {
            errorDiv.textContent = "La división de '" + item.product_name + "' excede lo disponible. Disponible: " + qty + ", solicitado: " + allocated;
            errorDiv.style.display = 'block';
            return;
        }
    }
    // Los items no asignados quedan pendientes para el botón "Cobrar"
    
    let paymentError = null;
    validSplits.forEach(function(s, idx) {
        let splitTotal = 0;
        s.items.forEach(function(si) {
            const orig = splitItemPool.find(function(p) { return p.id === si.item_id; });
            if (orig) splitTotal += (parseFloat(si.quantity) || 0) * (parseFloat(orig.unit_price) || 0);
        });
        const paid = (s.payments || []).reduce(function(sum, p) {
            return sum + (parseFloat(p.amount) || 0);
        }, 0);
        const virtualError = getVirtualPaymentError(s.payments || [], splitTotal);
        if (virtualError) {
            paymentError = 'La División ' + (idx + 1) + ': ' + virtualError;
        } else if (paid + 0.001 < splitTotal) {
            paymentError = 'La División ' + (idx + 1) + ' no cubre su total. Faltan S/ ' + (splitTotal - paid).toFixed(2) + '.';
        }
    });
    if (paymentError) {
        errorDiv.textContent = paymentError;
        errorDiv.style.display = 'block';
        return;
    }

    // Construir payload
    const payload = validSplits.map(function(s) {
        return {
            items: s.items,
            customer_id: s.customer_id || null,
            document_type: s.document_type || 'NV',
            payments: s.payments && s.payments.length ? s.payments : [{'method': 'EFECTIVO', 'amount': s.total}],
            solo_consumo: s.solo_consumo || false
        };
    });
    
    const btn = document.getElementById('btnConfirmSplit');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
    
    fetch('/restaurant/orders/' + currentOrderId + '/split-charge', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            splits: payload,
            order_version: currentOrderVersion()
        })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-scissors"></i> Confirmar División';
        if (staleOrderResponse(data)) {
            closeSplitModal();
            return;
        }
        if (data.success) {
            closeSplitModal();
            toastAlert('División procesada correctamente');
            var invoices = data.invoices || [];
            
            var finishSplit = function() {
                document.getElementById('confirmCancelBtn').onclick = closeConfirm;
                if (data.order_completed) {
                    // Pedido completo → recargar
                    setTimeout(function() { location.reload(); }, 600);
                } else {
                    // Quedan items pendientes → recargar pedido
                    loadOrder(currentOrderId);
                }
            };
            
            if (invoices.length > 0) {
                showConfirm('División procesada (' + invoices.length + ' comprobante(s)). ¿Desea imprimirlos?', function() {
                    invoices.forEach(function(inv, i) {
                        setTimeout(function() {
                            window.open('/pos/print/' + inv.id + '/80mm', '_blank', 'width=400,height=600');
                        }, i * 400);
                    });
                    finishSplit();
                });
                document.getElementById('confirmCancelBtn').onclick = function() {
                    document.getElementById('confirmOverlay').style.display = 'none';
                    confirmCallback = null;
                    finishSplit();
                };
            } else {
                finishSplit();
            }
        } else {
            errorDiv.textContent = data.message || 'Error al dividir la cuenta';
            errorDiv.style.display = 'block';
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-scissors"></i> Confirmar División';
        errorDiv.textContent = 'Error: ' + err.message;
        errorDiv.style.display = 'block';
    });
}

function toastAlert(message) {
    document.getElementById('toastMessage').textContent = message;
    const el = document.getElementById('toastAlert');
    el.style.display = 'block';
    setTimeout(function() { el.style.display = 'none'; }, 2500);
}

function searchChargeCustomers(term) {
    if (term.length < 2) { document.getElementById('chargeCustomerDropdown').style.display = 'none'; return; }
    const termLower = term.toLowerCase();
    const results = customersData.filter(c => {
        return (c.nombre && c.nombre.toLowerCase().includes(termLower)) || (c.documento_numero && c.documento_numero.includes(term));
    });
    if (results.length === 0) {
        document.getElementById('chargeCustomerDropdown').innerHTML = '<div style="padding:8px;color:#999;">Sin resultados</div>';
        document.getElementById('chargeCustomerDropdown').style.display = 'block';
        return;
    }
    let html = '';
    results.slice(0, 10).forEach(customer => {
        html += '<div class="customer-option" onmousedown="selectChargeCustomer(' + customer.id + ', \'' + customer.nombre.replace(/'/g, "\\'") + '\')">' +
            '<div class="customer-option-name">' + customer.nombre + '</div>' +
            '<div class="customer-option-doc">' + (customer.documento_tipo || '') + ': ' + (customer.documento_numero || '') + '</div></div>';
    });
    document.getElementById('chargeCustomerDropdown').innerHTML = html;
    document.getElementById('chargeCustomerDropdown').style.display = 'block';
}

// Recarga los clientes activos para que el modal de cobro vea los recién creados.
function refreshCustomers() {
    return fetch(restaurantCustomersUrl, {
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        cache: 'no-store'
    })
    .then(function(res) { return res.ok ? res.json() : null; })
    .then(function(data) {
        if (data && Array.isArray(data.customers)) {
            customersData = data.customers;
        }
    })
    .catch(function() {
        // Si falla, se conserva la lista ya cargada.
    });
}

function selectChargeCustomer(id, nombre) {
    document.getElementById('chargeCustomerId').value = id;
    document.getElementById('chargeCustomerSearch').value = nombre;
    document.getElementById('chargeCustomerDropdown').style.display = 'none';
}

function updateChargeSerie() {
    const docType = document.getElementById('chargeDocumentType').value;
    const typePrefixes = { '01': 'F', '03': 'B', 'NV': 'NV' };
    const prefix = typePrefixes[docType] || 'F';
    let defaultSerie = prefix + '001';
    if (seriesData && seriesData.length > 0) {
        const matchingSerie = seriesData.find(s => s.tipo_documento === docType);
        if (matchingSerie && matchingSerie.serie) defaultSerie = matchingSerie.serie;
    }
    document.getElementById('chargeSerieDisplay').value = defaultSerie;
}

function openCustomerModal() {
    document.getElementById('chargeOverlay').style.display = 'none';
    document.getElementById('customerFrame').src = '/customers/create?company_id=' + companyId + '&modal=1';
    document.getElementById('customerModalOverlay').style.display = 'flex';
}

function closeCustomerModal() {
    document.getElementById('customerModalOverlay').style.display = 'none';
    if (activeSplitCustomerIndex !== null) {
        document.getElementById('splitOverlay').style.display = 'flex';
        activeSplitCustomerIndex = null;
    } else {
        document.getElementById('chargeOverlay').style.display = 'flex';
    }
}

function onCustomerCreated(customer) {
    customersData.push(customer);
    if (activeSplitCustomerIndex !== null) {
        const splitId = activeSplitCustomerIndex;
        const block = document.getElementById('splitBlock_' + splitId);
        if (block) {
            block.querySelector('.split-customer-id').value = customer.id;
            block.querySelector('.split-customer-search').value = customer.nombre;
        }
        const split = splitSplits.find(function(s) { return s.splitId === splitId; });
        if (split) split.customer_id = customer.id;
        activeSplitCustomerIndex = null;
        document.getElementById('customerModalOverlay').style.display = 'none';
        document.getElementById('splitOverlay').style.display = 'flex';
    } else {
        closeCustomerModal();
        selectChargeCustomer(customer.id, customer.nombre);
    }
}

// Toast con el estado SUNAT del comprobante recién emitido.
function mostrarEstadoSunat(documentType, sunat, fullNumber) {
    const numero = fullNumber ? ' ' + fullNumber : '';

    if (documentType === '01') {
        if (sunat && sunat.success) {
            showToast('Factura' + numero + ' ACEPTADA por SUNAT', 'success');
            return;
        }

        if (sunat && sunat.code === 'ALREADY_SENT') {
            showToast('Factura' + numero + ' ya estaba enviada a SUNAT', 'info');
            return;
        }

        const pendiente = !sunat || ['NO_CERT', 'NO_COMPANY', 'BUILD_ERROR', 'EXCEPTION'].includes(sunat.code);
        const detalle = (sunat && sunat.description) ? sunat.description : 'SUNAT no confirmó el envío';

        showToast(
            'Factura' + numero + (pendiente ? ' generada, pendiente de SUNAT: ' : ' RECHAZADA por SUNAT: ') + detalle,
            pendiente ? 'warning' : 'error'
        );
        return;
    }

    if (documentType === '03') {
        showToast('Boleta' + numero + ' registrada: se enviará a SUNAT en el Resumen Diario', 'info');
    }
}

function processCharge() {
    if (!currentOrderId) return;
    const total = parseFloat(document.getElementById('chargeTotal').textContent.replace('S/ ', '')) || 0;
    const payments = [];
    let paid = 0;
    document.querySelectorAll('.payment-row').forEach(function(row) {
        const amount = parseFloat(row.querySelector('.payment-amount').value) || 0;
        const method = row.querySelector('.payment-method').value.toUpperCase();
        paid += amount;
        payments.push({ method: method, amount: amount });
    });
    const virtualError = getVirtualPaymentError(payments, total);
    if (virtualError) {
        showError(virtualError);
        return;
    }
    if (paid + 0.001 < total) {
        showError('El pago no cubre el total. Faltan S/ ' + (total - paid).toFixed(2));
        return;
    }
    const btn = document.getElementById('btnProcessCharge');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
    fetch('/restaurant/orders/' + currentOrderId + '/charge', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            customer_id: document.getElementById('chargeCustomerId').value,
            document_type: document.getElementById('chargeDocumentType').value,
            payments: payments.filter(function(payment) { return payment.amount > 0; }),
            reference: document.getElementById('chargeReference').value,
            solo_consumo: document.getElementById('chargeSoloConsumo').checked,
            order_version: currentOrderVersion(),
        })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        if (staleOrderResponse(data)) {
            closeChargeModal();
            return;
        }
        if (data.success) {
            closeChargeModal();
            document.getElementById('chargeCustomerSearch').value = '';
            document.getElementById('chargeCustomerId').value = '';
            var invoiceId = data.invoice_id;
            var vuelto = data.vuelto || 0;
            var msg = 'Total: S/ ' + data.total.toFixed(2);
            if (vuelto > 0) msg += '\nVuelto: S/ ' + vuelto.toFixed(2);
            if (data.document_type === '01' && data.sunat && !data.sunat.success) {
                msg += '\n\nSUNAT: ' + (data.sunat.description || 'pendiente de envío');
            }
            mostrarEstadoSunat(data.document_type, data.sunat, data.full_number);
            showConfirm(msg + '\n\n¿Desea imprimir el comprobante?', function() {
                window.open('/pos/print/' + invoiceId + '/80mm', '_blank', 'width=400,height=600');
                location.reload();
            });
            document.getElementById('confirmCancelBtn').onclick = function() {
                document.getElementById('confirmOverlay').style.display = 'none';
                confirmCallback = null;
                location.reload();
            };
        } else {
            btn.innerHTML = '<i class="fas fa-credit-card"></i> COBRAR';
            showError(data.message || 'Error al procesar');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-credit-card"></i> COBRAR';
        showError('Error: ' + err.message);
    });
}
</script>
@endpush