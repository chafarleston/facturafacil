@extends('layouts.admin')
@section('title', 'Reporte de Ventas')
@section('page_title', 'Reporte de Ventas')

@section('content')
@php
    $filtrosUrl = array_filter([
        'fecha_inicio' => $inicio,
        'fecha_fin' => $fin,
        'tipo_documento' => $tipoDocumento,
        'metodo_pago' => $metodoPago,
        'cashregister_id' => $cashregister->id ?? null,
    ]);
@endphp
<div class="card card-primary">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3>
    </div>
    <form method="GET" action="{{ route('cashregisters.salesReport') }}">
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <div class="form-group mb-md-0">
                        <label>Fecha de inicio</label>
                        <input type="date" name="fecha_inicio" value="{{ $inicio }}" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-md-0">
                        <label>Fecha final</label>
                        <input type="date" name="fecha_fin" value="{{ $fin }}" class="form-control">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-md-0">
                        <label>Tipo de documento</label>
                        <select name="tipo_documento" class="form-control">
                            <option value="">Todos</option>
                            <option value="01" {{ $tipoDocumento === '01' ? 'selected' : '' }}>Factura</option>
                            <option value="03" {{ $tipoDocumento === '03' ? 'selected' : '' }}>Boleta</option>
                            <option value="NV" {{ $tipoDocumento === 'NV' ? 'selected' : '' }}>Nota de Venta</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-md-0">
                        <label>Método de pago</label>
                        <select name="metodo_pago" class="form-control">
                            <option value="">Todos</option>
                            @foreach(['EFECTIVO', 'TARJETA', 'YAPE', 'PLIN', 'TRANSFERENCIA'] as $metodo)
                            <option value="{{ $metodo }}" {{ $metodoPago === $metodo ? 'selected' : '' }}>{{ $metodo }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="row mt-2">
                <div class="col-md-6">
                    <div class="form-group mb-md-0">
                        <label>Caja</label>
                        <select name="cashregister_id" class="form-control">
                            <option value="">Todas las cajas</option>
                            @foreach($cajas as $caja)
                            <option value="{{ $caja->id }}" {{ (string) ($cashregister->id ?? '') === (string) $caja->id ? 'selected' : '' }}>
                                #{{ $caja->id }} - {{ $caja->fecha_apertura?->format('d/m/Y H:i') }} ({{ $caja->estado }})
                            </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Si eliges una caja, se usan sus fechas de apertura y cierre.</small>
                    </div>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary mr-2"><i class="fas fa-search"></i> Filtrar</button>
                    <a href="{{ route('cashregisters.salesReport.pdf', $filtrosUrl) }}" class="btn btn-danger mr-2">
                        <i class="fas fa-file-pdf"></i> PDF
                    </a>
                    <a href="{{ route('cashregisters.salesReport.excel', $filtrosUrl) }}" class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Excel
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>

@if($cashregister)
<div class="alert alert-info">
    <i class="fas fa-cash-register"></i> Mostrando ventas de la caja <strong>#{{ $cashregister->id }}</strong>
    ({{ $cashregister->fecha_apertura?->format('d/m/Y H:i') }} -
    {{ $cashregister->fecha_cierre?->format('d/m/Y H:i') ?? 'Abierta' }}).
</div>
@endif

@if($cashregisterSummary)
<div class="card card-outline card-warning">
    <div class="card-header">
        <h3 class="card-title"><i class="fas fa-cash-register"></i> Resumen de caja #{{ $cashregister->id }}</h3>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3"><strong>Usuario:</strong><br>{{ $cashregister->user?->name ?? 'Eliminado' }}</div>
            <div class="col-md-3"><strong>Apertura:</strong><br>{{ $cashregister->fecha_apertura?->format('d/m/Y H:i') }}</div>
            <div class="col-md-3"><strong>Cierre:</strong><br>{{ $cashregister->fecha_cierre?->format('d/m/Y H:i') ?? 'Abierta' }}</div>
            <div class="col-md-3"><strong>Estado:</strong><br>{{ $cashregister->estado }}</div>
        </div>
        <div class="row mt-3">
            <div class="col-md-2"><strong>Monto apertura</strong><br>S/ {{ number_format($cashregister->monto_apertura ?? 0, 2) }}</div>
            <div class="col-md-2"><strong>Monto cierre</strong><br>S/ {{ number_format($cashregisterSummary['monto_cierre'], 2) }}</div>
            <div class="col-md-2"><strong>Ventas efectivo</strong><br>S/ {{ number_format($cashregisterSummary['ventas_efectivo'], 2) }}</div>
            <div class="col-md-2"><strong>Ingresos</strong><br>S/ {{ number_format($cashregisterSummary['total_ingresos'], 2) }}</div>
            <div class="col-md-2"><strong>Egresos</strong><br>S/ {{ number_format($cashregisterSummary['total_egresos'], 2) }}</div>
            <div class="col-md-2">
                <strong>Saldo final</strong><br>
                <span class="{{ $cashregisterSummary['saldo_final'] < 0 ? 'text-danger' : 'text-success' }}">
                    S/ {{ number_format($cashregisterSummary['saldo_final'], 2) }}
                </span>
            </div>
        </div>
    </div>
</div>
@endif

<div class="row">
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info">
            <div class="inner">
                <h3>S/ {{ number_format($totalVentas, 2) }}</h3>
                <p>Total vendido</p>
            </div>
            <div class="icon"><i class="fas fa-cash-register"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-success">
            <div class="inner">
                <h3>{{ $cantidad }}</h3>
                <p>Comprobantes</p>
            </div>
            <div class="icon"><i class="fas fa-file-invoice"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning">
            <div class="inner">
                <h3>S/ {{ number_format($totalGravado, 2) }}</h3>
                <p>Gravado</p>
            </div>
            <div class="icon"><i class="fas fa-coins"></i></div>
        </div>
    </div>
    <div class="col-lg-3 col-6">
        <div class="small-box bg-danger">
            <div class="inner">
                <h3>S/ {{ number_format($totalIgv, 2) }}</h3>
                <p>IGV</p>
            </div>
            <div class="icon"><i class="fas fa-percent"></i></div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card card-outline card-primary">
            <div class="card-header"><h3 class="card-title">Ventas por día</h3></div>
            <div class="card-body" style="position:relative; height:280px;">
                <canvas id="chartDiario"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title">Por tipo de documento</h3></div>
            <div class="card-body" style="position:relative; height:300px;">
                <canvas id="chartTipos"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card card-outline card-success">
            <div class="card-header"><h3 class="card-title">Por método de pago</h3></div>
            <div class="card-body" style="position:relative; height:300px;">
                <canvas id="chartPagos"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title">Por tipo de documento</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Tipo</th><th class="text-right">Cantidad</th><th class="text-right">Total</th></tr>
                    </thead>
                    <tbody>
                        @forelse($porTipo as $item)
                        <tr>
                            <td>{{ ['01' => 'Factura', '03' => 'Boleta', 'NV' => 'Nota de Venta'][$item['tipo']] ?? $item['tipo'] }}</td>
                            <td class="text-right">{{ $item['cantidad'] }}</td>
                            <td class="text-right">S/ {{ number_format($item['total'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted">Sin datos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card card-outline card-success">
            <div class="card-header"><h3 class="card-title">Por método de pago</h3></div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr><th>Método</th><th class="text-right">Cantidad</th><th class="text-right">Total</th></tr>
                    </thead>
                    <tbody>
                        @forelse($porPago as $item)
                        <tr>
                            <td>{{ $item['metodo'] }}</td>
                            <td class="text-right">{{ $item['cantidad'] }}</td>
                            <td class="text-right">S/ {{ number_format($item['total'], 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted">Sin datos</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            {{ $cashregister ? 'Detalle de la caja #' . $cashregister->id : 'Detalle por documentos' }} ({{ $cantidad }})
            <span class="badge badge-{{ $cashregister ? 'warning' : 'info' }} ml-2">{{ $cashregister ? 'CAJA' : 'DOCUMENTOS' }}</span>
        </h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-sm table-hover text-nowrap mb-0">
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Hora</th>
                    <th>Tipo</th>
                    <th>Serie / Número</th>
                    <th>Cliente</th>
                    <th>Documento</th>
                    <th>Pago</th>
                    <th class="text-right">Gravado</th>
                    <th class="text-right">IGV</th>
                    <th class="text-right">Total</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($invoice->fecha_emision)->format('d/m/Y') }}</td>
                    <td>{{ $invoice->hora_emision ?: '-' }}</td>
                    <td>{{ $invoice->document_type_name }}</td>
                    <td>{{ $invoice->full_number }}</td>
                    <td>{{ $invoice->customer->nombre ?? 'CLIENTES VARIOS' }}</td>
                    <td>{{ $invoice->customer->documento_numero ?? '88888888' }}</td>
                    <td>{{ $invoice->metodo_pago ?: 'NO ESPECIFICADO' }}</td>
                    <td class="text-right">{{ number_format($invoice->gravado, 2) }}</td>
                    <td class="text-right">{{ number_format($invoice->igv, 2) }}</td>
                    <td class="text-right">{{ number_format($invoice->total, 2) }}</td>
                    <td>
                        <span class="badge badge-{{ in_array($invoice->sunat_estado, ['ACEPTADO']) ? 'success' : (in_array($invoice->sunat_estado, ['RECHAZADO', 'ANULADO']) ? 'danger' : 'warning') }}">
                            {{ $invoice->sunat_estado ?: 'PENDIENTE' }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="11" class="text-center text-muted py-4">No hay ventas en el rango seleccionado.</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="font-weight-bold">
                    <td colspan="7" class="text-right">TOTALES</td>
                    <td class="text-right">{{ number_format($totalGravado, 2) }}</td>
                    <td class="text-right">{{ number_format($totalIgv, 2) }}</td>
                    <td class="text-right">{{ number_format($totalVentas, 2) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;

    const chartData = @json($chartData);
    const money = value => 'S/ ' + Number(value || 0).toFixed(2);

    new Chart(document.getElementById('chartDiario'), {
        type: 'bar',
        data: {
            labels: chartData.diario.map(item => item.label),
            datasets: [{
                label: 'Ventas',
                data: chartData.diario.map(item => item.total),
                backgroundColor: '#0d6efd',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: context => money(context.parsed.y) } }
            },
            scales: { y: { beginAtZero: true, ticks: { callback: value => 'S/ ' + value } } }
        }
    });

    new Chart(document.getElementById('chartTipos'), {
        type: 'doughnut',
        data: {
            labels: chartData.tipos.map(item => item.label),
            datasets: [{
                data: chartData.tipos.map(item => item.total),
                backgroundColor: ['#0d6efd', '#28a745', '#ffc107', '#dc3545']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: context => context.label + ': ' + money(context.parsed) } }
            }
        }
    });

    new Chart(document.getElementById('chartPagos'), {
        type: 'bar',
        data: {
            labels: chartData.pagos.map(item => item.label),
            datasets: [{
                label: 'Ventas',
                data: chartData.pagos.map(item => item.total),
                backgroundColor: '#17a2b8',
                borderRadius: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: context => money(context.parsed.x) } }
            },
            scales: { x: { beginAtZero: true, ticks: { callback: value => 'S/ ' + value } } }
        }
    });
});
</script>
@endpush
