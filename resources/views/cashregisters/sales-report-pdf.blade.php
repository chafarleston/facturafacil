@php
    $tipoNombre = ['01' => 'Factura', '03' => 'Boleta', 'NV' => 'Nota de Venta'];
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reporte de Ventas</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; font-size: 10px; margin: 0; padding: 8px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .bold { font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        .header { text-align: center; margin-bottom: 12px; }
        .header .empresa { font-size: 13px; font-weight: bold; }
        .header .titulo { font-size: 15px; font-weight: bold; margin-top: 8px; }
        .detalle th, .detalle td { border-bottom: 1px solid #ddd; padding: 3px 4px; }
        .detalle th { background: #f2f2f2; font-size: 9px; }
        .resumen td { padding: 2px 4px; }
        .resumen .titulo { font-weight: bold; border-bottom: 1px solid #000; }
        .totales td { border-top: 1px solid #000; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="empresa">{{ $company->nombre_comercial ?? $company->razon_social }}</div>
        <div>RUC: {{ $company->ruc }}</div>
        <div class="titulo">REPORTE DE VENTAS</div>
        <div>Del {{ \Carbon\Carbon::parse($inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($fin)->format('d/m/Y') }}</div>
        <div>
            Filtros: Tipo: {{ $tipoDocumento ?: 'Todos' }} | Pago: {{ $metodoPago ?: 'Todos' }}
            @if($cashregister) | Caja #{{ $cashregister->id }} @endif
        </div>
        <div>Generado: {{ now()->format('d/m/Y H:i') }}</div>
    </div>

    <table class="resumen" style="margin-bottom:10px;">
        <tr>
            <td class="titulo">RESUMEN</td>
            <td class="text-right">Total vendido: <span class="bold">S/ {{ number_format($totalVentas, 2) }}</span></td>
            <td class="text-right">Comprobantes: <span class="bold">{{ $cantidad }}</span></td>
            <td class="text-right">Gravado: S/ {{ number_format($totalGravado, 2) }}</td>
            <td class="text-right">IGV: S/ {{ number_format($totalIgv, 2) }}</td>
        </tr>
    </table>

    <table style="margin-bottom:10px;">
        <tr>
            <td style="width:50%; vertical-align:top; padding-right:10px;">
                <table class="resumen">
                    <tr><td class="titulo">POR TIPO DE DOCUMENTO</td><td class="text-right titulo">Cant.</td><td class="text-right titulo">Total</td></tr>
                    @foreach($porTipo as $item)
                    <tr>
                        <td>{{ $tipoNombre[$item['tipo']] ?? $item['tipo'] }}</td>
                        <td class="text-right">{{ $item['cantidad'] }}</td>
                        <td class="text-right">S/ {{ number_format($item['total'], 2) }}</td>
                    </tr>
                    @endforeach
                </table>
            </td>
            <td style="width:50%; vertical-align:top; padding-left:10px;">
                <table class="resumen">
                    <tr><td class="titulo">POR MÉTODO DE PAGO</td><td class="text-right titulo">Cant.</td><td class="text-right titulo">Total</td></tr>
                    @foreach($porPago as $item)
                    <tr>
                        <td>{{ $item['metodo'] }}</td>
                        <td class="text-right">{{ $item['cantidad'] }}</td>
                        <td class="text-right">S/ {{ number_format($item['total'], 2) }}</td>
                    </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    @if($cashregisterSummary)
    <table class="resumen" style="margin-bottom:8px;">
        <tr>
            <td class="titulo">RESUMEN DE CAJA #{{ $cashregister->id }}</td>
            <td class="text-right">Usuario: {{ $cashregister->user?->name ?? 'Eliminado' }}</td>
            <td class="text-right">Apertura: {{ $cashregister->fecha_apertura?->format('d/m/Y H:i') }}</td>
            <td class="text-right">Cierre: {{ $cashregister->fecha_cierre?->format('d/m/Y H:i') ?? 'Abierta' }}</td>
        </tr>
        <tr>
            <td>Monto apertura: S/ {{ number_format($cashregister->monto_apertura ?? 0, 2) }}</td>
            <td>Monto cierre: S/ {{ number_format($cashregisterSummary['monto_cierre'], 2) }}</td>
            <td>Ventas efectivo: S/ {{ number_format($cashregisterSummary['ventas_efectivo'], 2) }}</td>
            <td>Saldo final: S/ {{ number_format($cashregisterSummary['saldo_final'], 2) }}</td>
        </tr>
    </table>
    @endif

    @if(!empty($charts))
    <div style="margin-bottom:8px;">
        <div class="bold" style="font-size:11px; margin-bottom:4px;">GRÁFICOS</div>
        <img src="data:image/png;base64,{{ base64_encode(file_get_contents($charts['diario']['path'])) }}" style="width:100%;">
    </div>
    <table style="margin-bottom:8px;">
        <tr>
            <td style="width:50%; padding-right:6px;">
                <img src="data:image/png;base64,{{ base64_encode(file_get_contents($charts['tipos']['path'])) }}" style="width:100%;">
            </td>
            <td style="width:50%; padding-left:6px;">
                <img src="data:image/png;base64,{{ base64_encode(file_get_contents($charts['pagos']['path'])) }}" style="width:100%;">
            </td>
        </tr>
    </table>
    @endif

    <div class="bold" style="font-size:11px; margin:6px 0 4px;">
        {{ $cashregister ? 'DETALLE DE LA CAJA #' . $cashregister->id : 'DETALLE POR DOCUMENTOS' }}
    </div>
    <table class="detalle">
        <thead>
            <tr>
                <th>Fecha</th>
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
                <td>{{ $tipoNombre[$invoice->tipo_documento] ?? $invoice->tipo_documento }}</td>
                <td>{{ $invoice->full_number }}</td>
                <td>{{ $invoice->customer->nombre ?? 'CLIENTES VARIOS' }}</td>
                <td>{{ $invoice->customer->documento_numero ?? '88888888' }}</td>
                <td>{{ $invoice->metodo_pago ?: 'NO ESPECIFICADO' }}</td>
                <td class="text-right">{{ number_format($invoice->gravado, 2) }}</td>
                <td class="text-right">{{ number_format($invoice->igv, 2) }}</td>
                <td class="text-right">{{ number_format($invoice->total, 2) }}</td>
                <td>{{ $invoice->sunat_estado ?: 'PENDIENTE' }}</td>
            </tr>
            @empty
            <tr><td colspan="10" class="text-center">No hay ventas en el rango seleccionado.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="totales">
                <td colspan="6" class="text-right">TOTALES</td>
                <td class="text-right">{{ number_format($totalGravado, 2) }}</td>
                <td class="text-right">{{ number_format($totalIgv, 2) }}</td>
                <td class="text-right">{{ number_format($totalVentas, 2) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
