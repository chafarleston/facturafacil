@extends('layouts.admin')
@section('title', $title)
@section('page_title', $title)

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title">{{ $title }}</h3>
            </div>
            @if($tipo === 'T' && isset($invoices))
            <div class="card-body bg-light">
                <div class="form-group mb-0">
                    <label><i class="fas fa-file-invoice"></i> Generar desde comprobante</label>
                    <select id="invoiceSelector" class="form-control" onchange="loadInvoiceData(this.value)">
                        <option value="">— Seleccione factura/boleta —</option>
                        @foreach($invoices as $inv)
                        <option value="{{ $inv->id }}">{{ $inv->full_number }} - {{ $inv->customer?->nombre ?? 'VARIOS' }} (S/ {{ number_format($inv->total, 2) }})</option>
                        @endforeach
                    </select>
                    <small class="text-muted">Seleccione un comprobante para precargar los datos del destinatario y los items</small>
                </div>
            </div>
            @endif
            <form action="{{ route('documents.store', $tipo) }}" method="POST">
                @csrf
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Serie</label>
                                <select name="serie_id" class="form-control" required>
                                    @foreach($series as $s)
                                    <option value="{{ $s->id }}">{{ $s->serie }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Fecha de Emisión</label>
                                <input type="date" name="fecha_emision" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5>Datos del {{ $tipo === 'T' ? 'Destinatario' : 'Proveedor' }}</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Tipo Doc.</label>
                                <select name="entity_tipo_doc" id="entityTipoDoc" class="form-control" onchange="updateEntityDocMaxLength()">
                                    <option value="6" {{ old('entity_tipo_doc', '6') === '6' ? 'selected' : '' }}>RUC</option>
                                    <option value="1" {{ old('entity_tipo_doc') === '1' ? 'selected' : '' }}>DNI</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Número</label>
                                <input type="text" name="entity_num_doc" id="entityNumDoc" class="form-control" maxlength="11" value="{{ old('entity_num_doc') }}" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Razón Social</label>
                                <input type="text" name="entity_razon_social" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Dirección</label>
                        <input type="text" name="entity_direccion" class="form-control" value="{{ old('entity_direccion') }}">
                    </div>

                    @if($tipo === 'T')
                    <hr>
                    <h5>Documentos relacionados y comprador</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Documento relacionado</label>
                                <select name="rel_doc_tipo" id="relDocTipo" class="form-control">
                                    <option value="">-- Ninguno --</option>
                                    @foreach([
                                        '01' => '01 - Factura',
                                        '03' => '03 - Boleta de venta',
                                        '04' => '04 - Liquidación de compra',
                                        '09' => '09 - Guía de remisión remitente',
                                        '12' => '12 - Ticket / máquina registradora',
                                        '31' => '31 - Guía de remisión transportista',
                                        '50' => '50 - DAM',
                                        '52' => '52 - Declaración simplificada (DS)',
                                        '80' => '80 - Constancia de depósito - detracción',
                                        '91' => '91 - Manifiesto de carga',
                                    ] as $codigoRel => $nombreRel)
                                    <option value="{{ $codigoRel }}" {{ old('rel_doc_tipo') === $codigoRel ? 'selected' : '' }}>{{ $nombreRel }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Número del documento</label>
                                <input type="text" name="rel_doc_numero" id="relDocNumero" class="form-control" maxlength="30" value="{{ old('rel_doc_numero') }}" placeholder="Ej: F001-00000001">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Orden de pedido</label>
                                <input type="text" name="orden_pedido" class="form-control" maxlength="255" value="{{ old('orden_pedido') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Comprador (tipo doc.)</label>
                                <select name="comprador_tipo_doc" class="form-control">
                                    <option value="">--</option>
                                    <option value="6" {{ old('comprador_tipo_doc') === '6' ? 'selected' : '' }}>RUC</option>
                                    <option value="1" {{ old('comprador_tipo_doc') === '1' ? 'selected' : '' }}>DNI</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Comprador (número)</label>
                                <input type="text" name="comprador_num_doc" class="form-control" maxlength="15" value="{{ old('comprador_num_doc') }}">
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="form-group">
                                <label>Comprador (razón social)</label>
                                <input type="text" name="comprador_razon_social" class="form-control" maxlength="255" value="{{ old('comprador_razon_social') }}">
                            </div>
                        </div>
                    </div>
                    <small class="text-muted d-block mb-2">El comprador solo se usa en venta con entrega a terceros.</small>

                    <hr>
                    <h5>Datos del Traslado</h5>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Motivo de Traslado</label>
                                <select name="cod_traslado" class="form-control">
                                    @foreach([
                                        '01' => '01 - Venta',
                                        '02' => '02 - Compra',
                                        '03' => '03 - Venta con entrega a terceros',
                                        '04' => '04 - Traslado entre establecimientos de la misma empresa',
                                        '05' => '05 - Consignación',
                                        '06' => '06 - Devolución',
                                        '07' => '07 - Recojo de bienes transformados',
                                        '08' => '08 - Importación',
                                        '09' => '09 - Exportación',
                                        '13' => '13 - Otros',
                                        '14' => '14 - Venta sujeta a confirmación del comprador',
                                        '17' => '17 - Traslado de bienes para transformación',
                                        '18' => '18 - Traslado por emisor itinerante de comprobantes de pago',
                                        '19' => '19 - Traslado de mercancía extranjera',
                                    ] as $codigoMotivo => $nombreMotivo)
                                    <option value="{{ $codigoMotivo }}" {{ old('cod_traslado', '01') === $codigoMotivo ? 'selected' : '' }}>{{ $nombreMotivo }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Modalidad</label>
                                <select name="mod_traslado" class="form-control">
                                    <option value="01" {{ old('mod_traslado', '01') === '01' ? 'selected' : '' }}>01 - Transporte público</option>
                                    <option value="02" {{ old('mod_traslado') === '02' ? 'selected' : '' }}>02 - Transporte privado</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Fecha de Traslado</label>
                                <input type="date" name="fecha_traslado" class="form-control" value="{{ old('fecha_traslado', date('Y-m-d')) }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Descripción del motivo</label>
                                <input type="text" name="des_traslado" class="form-control" maxlength="200" value="{{ old('des_traslado') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Peso total</label>
                                <input type="number" name="peso_total" class="form-control" step="0.001" min="0.001" value="{{ old('peso_total', '1.000') }}" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Unidad de peso</label>
                                <select name="und_peso_total" class="form-control">
                                    <option value="KGM" {{ old('und_peso_total', 'KGM') === 'KGM' ? 'selected' : '' }}>KGM - Kilogramo</option>
                                    <option value="TNE" {{ old('und_peso_total') === 'TNE' ? 'selected' : '' }}>TNE - Tonelada</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Número de bultos</label>
                                <input type="number" name="num_bultos" class="form-control" min="0" value="{{ old('num_bultos') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Ubigeo partida</label>
                                <input type="text" name="ubigeo_partida" class="form-control" maxlength="6" value="{{ old('ubigeo_partida', $company->ubigeo ?? '') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Ubigeo llegada</label>
                                <input type="text" name="ubigeo_llegada" class="form-control" maxlength="6" value="{{ old('ubigeo_llegada') }}">
                            </div>
                        </div>
                    </div>

                    <hr>
                    <h5>Transporte</h5>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Transportista tipo doc.</label>
                                <select name="transportista_tipo_doc" class="form-control">
                                    <option value="6" {{ old('transportista_tipo_doc', '6') === '6' ? 'selected' : '' }}>RUC</option>
                                    <option value="1" {{ old('transportista_tipo_doc') === '1' ? 'selected' : '' }}>DNI</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Transportista RUC</label>
                                <input type="text" name="transportista_num_doc" class="form-control" maxlength="15" value="{{ old('transportista_num_doc') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Razón social transportista</label>
                                <input type="text" name="transportista_razon_social" class="form-control" value="{{ old('transportista_razon_social') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Nro. MTC</label>
                                <input type="text" name="transportista_nro_mtc" class="form-control" value="{{ old('transportista_nro_mtc') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Fecha de entrega al transportista</label>
                                <input type="date" name="fecha_entrega_transportista" class="form-control" value="{{ old('fecha_entrega_transportista') }}">
                                <small class="text-muted">Solo transporte público; si se deja vacío se calcula desde la fecha de traslado.</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Placa vehículo</label>
                                <input type="text" name="vehiculo_placa" class="form-control" value="{{ old('vehiculo_placa') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Nro. circulación / TUCE</label>
                                <input type="text" name="vehiculo_nro_circulacion" class="form-control" value="{{ old('vehiculo_nro_circulacion') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Placa semirremolque</label>
                                <input type="text" name="vehiculo_placa_semirremolque" class="form-control" maxlength="20" value="{{ old('vehiculo_placa_semirremolque') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Vehículo código emisor</label>
                                <input type="text" name="vehiculo_cod_emisor" class="form-control" maxlength="50" value="{{ old('vehiculo_cod_emisor') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Vehículo Nro. autorización</label>
                                <input type="text" name="vehiculo_nro_autorizacion" class="form-control" maxlength="50" value="{{ old('vehiculo_nro_autorizacion') }}">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check mt-4">
                                <input type="checkbox" class="form-check-input" name="indicador_m1_l" id="indicador_m1_l" value="1" {{ old('indicador_m1_l') ? 'checked' : '' }}>
                                <label class="form-check-label" for="indicador_m1_l">
                                    Traslado en vehículo de categoría M1 o L (no exige placa/transportista)
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Conductor tipo doc.</label>
                                <select name="chofer_tipo_doc" class="form-control">
                                    <option value="1" {{ old('chofer_tipo_doc', '1') === '1' ? 'selected' : '' }}>DNI</option>
                                    <option value="4" {{ old('chofer_tipo_doc') === '4' ? 'selected' : '' }}>CE</option>
                                    <option value="7" {{ old('chofer_tipo_doc') === '7' ? 'selected' : '' }}>Pasaporte</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Documento conductor</label>
                                <input type="text" name="chofer_num_doc" class="form-control" value="{{ old('chofer_num_doc') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Licencia conductor</label>
                                <input type="text" name="chofer_licencia" class="form-control" value="{{ old('chofer_licencia') }}">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Vencimiento de licencia</label>
                                <input type="date" name="chofer_licencia_vencimiento" class="form-control" value="{{ old('chofer_licencia_vencimiento') }}">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Nombres conductor</label>
                                <input type="text" name="chofer_nombres" class="form-control" value="{{ old('chofer_nombres') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Apellidos conductor</label>
                                <input type="text" name="chofer_apellidos" class="form-control" value="{{ old('chofer_apellidos') }}">
                            </div>
                        </div>
                    </div>
                    @endif

                    <hr>
                    <h5>Detalle</h5>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Total</label>
                                <input type="number" step="0.01" min="0" name="total" class="form-control" value="0.00" required>
                            </div>
                        </div>
                        @if(in_array($tipo, ['R', 'P']))
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Régimen</label>
                                <select name="regimen" class="form-control">
                                    <option value="01">Ventas Internas</option>
                                    <option value="02">Exportación</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label>Tasa (%)</label>
                                <input type="number" step="0.01" name="tasa" class="form-control" value="3">
                            </div>
                        </div>
                        @endif
                        @if($tipo === 'R')
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Imp. Retenido</label>
                                <input type="number" step="0.01" name="imp_retenido" class="form-control" value="0.00">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Imp. Pagado</label>
                                <input type="number" step="0.01" name="imp_pagado" class="form-control" value="0.00">
                            </div>
                        </div>
                        @endif
                    </div>
                    @if($tipo === 'T')
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Dirección de Partida</label>
                                <input type="text" name="dir_partida" id="dir_partida" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Dirección de Llegada</label>
                                <input type="text" name="dir_llegada" id="dir_llegada" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Items (se cargan desde un comprobante o se agregan manualmente)</label>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered mb-2">
                                <thead>
                                    <tr>
                                        <th style="width: 90px;">Código</th>
                                        <th>Descripción</th>
                                        <th style="width: 80px;">Cant.</th>
                                        <th style="width: 75px;">Unidad</th>
                                        <th style="width: 100px;">Lote</th>
                                        <th style="width: 100px;">Serie</th>
                                        <th style="width: 40px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="itemsBody"></tbody>
                            </table>
                        </div>
                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="addItemRow()">
                            <i class="fas fa-plus"></i> Agregar item
                        </button>
                        <input type="hidden" name="items" id="itemsJson">
                    </div>
                    @endif
                    <div class="form-group">
                        <label>Observación (máx. 1500 caracteres)</label>
                        <textarea name="observacion" class="form-control" rows="2" maxlength="1500">{{ old('observacion') }}</textarea>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Guardar</button>
                    <a href="{{ route('documents.index', $tipo) }}" class="btn btn-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@if($tipo === 'T')
@push('scripts')
<script>
function loadInvoiceData(invoiceId) {
    if (!invoiceId) {
        despatchItems = [];
        renderItems();
        return;
    }

    fetch('/api/invoice-data/' + invoiceId)
        .then(r => r.json())
        .then(data => {
            if (data.customer) {
                const tipoDoc = data.customer.tipo_doc === '1' ? '1' : '6';
                document.querySelector('[name="entity_tipo_doc"]').value = tipoDoc;
                updateEntityDocMaxLength();
                document.querySelector('[name="entity_num_doc"]').value = data.customer.num_doc || '';
                document.querySelector('[name="entity_razon_social"]').value = data.customer.razon_social || '';
                document.querySelector('[name="entity_direccion"]').value = data.customer.direccion || '';
            }
            document.querySelector('[name="total"]').value = data.total || 0;
            document.querySelector('[name="fecha_emision"]').value = data.fecha_emision || '{{ date("Y-m-d") }}';

            // Documento relacionado: factura o boleta de origen.
            if (data.tipo_documento === '01' || data.tipo_documento === '03') {
                document.getElementById('relDocTipo').value = data.tipo_documento;
                document.getElementById('relDocNumero').value = data.full_number || '';
            }

            despatchItems = (data.items || []).map(item => ({
                codigo: item.codigo || '',
                descripcion: item.descripcion || '',
                cantidad: item.cantidad || 1,
                unidad: item.unidad || 'NIU',
                lote: item.lote || '',
                serie: item.serie || ''
            }));
            renderItems();

            if (data.customer && data.customer.direccion) {
                document.getElementById('dir_llegada').value = data.customer.direccion;
            }
        })
        .catch(err => {
            document.getElementById('itemsBody').innerHTML = '<tr><td colspan="7" class="text-danger">Error al cargar datos del comprobante</td></tr>';
        });
}

let despatchItems = [];

function escapeItemHtml(value) {
    return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
}

function renderItems() {
    const body = document.getElementById('itemsBody');
    if (!body) return;

    if (despatchItems.length === 0) {
        body.innerHTML = '<tr><td colspan="7" class="text-muted">Sin items. Agregue uno o seleccione un comprobante.</td></tr>';
        syncItemsJson();
        return;
    }

    let html = '';
    despatchItems.forEach((item, index) => {
        html += '<tr>' +
            '<td><input type="text" class="form-control form-control-sm" value="' + escapeItemHtml(item.codigo) + '" oninput="updateItemField(' + index + ', \'codigo\', this.value)"></td>' +
            '<td><input type="text" class="form-control form-control-sm" value="' + escapeItemHtml(item.descripcion) + '" oninput="updateItemField(' + index + ', \'descripcion\', this.value)"></td>' +
            '<td><input type="number" step="0.0001" min="0.0001" class="form-control form-control-sm" value="' + escapeItemHtml(item.cantidad) + '" oninput="updateItemField(' + index + ', \'cantidad\', this.value)"></td>' +
            '<td><input type="text" class="form-control form-control-sm" value="' + escapeItemHtml(item.unidad) + '" oninput="updateItemField(' + index + ', \'unidad\', this.value)"></td>' +
            '<td><input type="text" class="form-control form-control-sm" value="' + escapeItemHtml(item.lote) + '" oninput="updateItemField(' + index + ', \'lote\', this.value)"></td>' +
            '<td><input type="text" class="form-control form-control-sm" value="' + escapeItemHtml(item.serie) + '" oninput="updateItemField(' + index + ', \'serie\', this.value)"></td>' +
            '<td><button type="button" class="btn btn-danger btn-sm" onclick="removeItemRow(' + index + ')" title="Quitar"><i class="fas fa-times"></i></button></td>' +
            '</tr>';
    });
    body.innerHTML = html;
    syncItemsJson();
}

function updateItemField(index, field, value) {
    if (!despatchItems[index]) return;
    despatchItems[index][field] = field === 'cantidad' ? (parseFloat(value) || 0) : value;
    syncItemsJson();
}

function addItemRow() {
    despatchItems.push({ codigo: '', descripcion: '', cantidad: 1, unidad: 'NIU', lote: '', serie: '' });
    renderItems();
}

function removeItemRow(index) {
    despatchItems.splice(index, 1);
    renderItems();
}

function syncItemsJson() {
    const input = document.getElementById('itemsJson');
    if (input) input.value = JSON.stringify(despatchItems);
}

function updateEntityDocMaxLength() {
    const tipo = document.getElementById('entityTipoDoc');
    const numero = document.getElementById('entityNumDoc');
    if (!tipo || !numero) return;
    numero.maxLength = tipo.value === '6' ? 11 : 8;
}

document.addEventListener('DOMContentLoaded', function () {
    updateEntityDocMaxLength();

    const oldItems = @json(old('items'));
    if (oldItems) {
        try {
            const parsed = typeof oldItems === 'string' ? JSON.parse(oldItems) : oldItems;
            if (Array.isArray(parsed)) despatchItems = parsed;
        } catch (e) {}
    }
    renderItems();

    const invoiceId = @json($invoiceId ?? null);
    if (!invoiceId) return;

    const selector = document.getElementById('invoiceSelector');
    if (selector) {
        selector.value = String(invoiceId);
    }
    loadInvoiceData(invoiceId);
});
</script>
@endpush
@endif
