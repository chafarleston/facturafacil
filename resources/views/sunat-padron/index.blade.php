@extends('layouts.admin')
@section('title', 'Padrón SUNAT')
@section('page_title', 'Padrón SUNAT')

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card card-primary">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-database"></i> Padrón Reducido de RUC</h3>
            </div>
            <div class="card-body">
                <p>El padrón reducido de RUC es un archivo de SUNAT que contiene información de todos los contribuyentes. Se importa a una base SQLite local para consultar datos de RUC sin hacer llamadas a la API de SUNAT.</p>

                @if(session('success'))
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> {{ session('success') }}
                </div>
                @endif

                @if(session('error'))
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                </div>
                @endif

                @if($padronInfo['exists'])
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <strong>Padrón importado en SQLite</strong>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <tbody>
                            <tr>
                                <th style="width: 200px;">Base de datos</th>
                                <td>{{ $padronInfo['file'] }}</td>
                            </tr>
                            <tr>
                                <th>Tamaño</th>
                                <td>{{ $padronInfo['size'] }}</td>
                            </tr>
                            <tr>
                                <th>Registros</th>
                                <td>{{ $padronInfo['records'] }}</td>
                            </tr>
                            <tr>
                                <th>Última actualización</th>
                                <td>{{ $padronInfo['last_modified'] }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @elseif($padronInfo['driver_missing'] ?? false)
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <strong>SQLite no disponible</strong>
                    <p class="mb-0 mt-2">{{ $padronInfo['message'] }} Reinicie Laragon/Apache después de habilitar la extensión.</p>
                </div>
                @else
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> <strong>Padrón no importado</strong>
                    <p class="mb-0 mt-2">Para buscar RUCs directamente desde SUNAT, debe descargar e importar el padrón.</p>
                </div>
                @endif

                @php
                    $updateActivo = in_array($updateStatus['status'] ?? 'idle', ['queued', 'running'], true);
                    $updateColores = ['idle' => 'secondary', 'queued' => 'info', 'running' => 'primary', 'success' => 'success', 'error' => 'danger'];
                    $updateColor = $updateColores[$updateStatus['status'] ?? 'idle'] ?? 'secondary';
                    $updateTitulos = [
                        'idle' => 'Sin actualización en curso',
                        'queued' => 'Actualización en cola',
                        'running' => 'Actualizando padrón...',
                        'success' => 'Padrón actualizado',
                        'error' => 'Error al actualizar el padrón',
                    ];
                @endphp

                <div id="padronUpdateCard" class="border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <strong id="padronUpdateTitle">{{ $updateTitulos[$updateStatus['status'] ?? 'idle'] ?? 'Sin actualización en curso' }}</strong>
                        <span id="padronUpdatePercent" class="badge badge-{{ $updateColor }}">{{ $updateStatus['percent'] ?? 0 }}%</span>
                    </div>
                    <div class="progress mt-2" style="height: 16px;">
                        <div id="padronUpdateBar"
                             class="progress-bar bg-{{ $updateColor }} {{ $updateActivo ? 'progress-bar-striped progress-bar-animated' : '' }}"
                             style="width: {{ $updateStatus['percent'] ?? 0 }}%"></div>
                    </div>
                    <small id="padronUpdateMessage" class="text-muted d-block mt-1">{{ $updateStatus['message'] ?? '' }}</small>
                    <small id="padronUpdateMeta" class="text-muted d-block"></small>
                    <small id="padronUpdateHint" class="text-muted d-block mt-1 {{ $updateActivo ? '' : 'd-none' }}">
                        Si el estado no cambia en 2 minutos, verifique que el programador esté activo o ejecute
                        <code>php artisan sunat:download-padron</code> en el servidor.
                    </small>
                </div>

                <form method="POST" action="{{ route('sunat-padron.download') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary" {{ $updateActivo ? 'disabled' : '' }} onclick="return confirm('¿Programar la actualización del padrón? Se ejecuta en segundo plano y puede tardar varios minutos.')">
                        <i class="fas fa-download"></i>
                        {{ $updateActivo ? 'Actualización en curso...' : ($padronInfo['exists'] ? 'Actualizar Padrón' : 'Descargar Padrón') }}
                    </button>
                </form>

                <hr>

                <h6><i class="fas fa-user-shield"></i> Estado SUNAT de clientes</h6>
                <p class="mb-1">Clientes bloqueados: <strong class="text-danger">{{ $syncInfo['blocked'] }}</strong></p>
                <p class="text-muted mb-2">Última sincronización: {{ $syncInfo['last_sync'] ?: 'Sin sincronizar' }}</p>
                <p class="text-muted">La sincronización se ejecuta automáticamente al actualizar el padrón. Si un RUC deja de estar ACTIVO, el cliente quedará bloqueado para editarse y para emitir facturas o boletas.</p>
                <form method="POST" action="{{ route('sunat-padron.sync') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger" onclick="return confirm('¿Sincronizar ahora el estado SUNAT de todos los clientes?')">
                        <i class="fas fa-sync-alt"></i> Sincronizar estados de clientes
                    </button>
                </form>
            </div>
        </div>

        <div class="card card-info">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-info-circle"></i> Información</h3>
            </div>
            <div class="card-body">
                <h6>¿Qué es el padrón reducido?</h6>
                <p>Es un archivo que SUNAT publica con información básica de todos los contribuyentes con RUC activo. Incluye:</p>
                <ul>
                    <li>RUC</li>
                    <li>Razón Social / Nombre</li>
                    <li>Estado (Activo, Suspensión, etc.)</li>
                    <li>Condición (Habido, No Habido)</li>
                    <li>Dirección</li>
                    <li>Ubigeo</li>
                </ul>

                <h6>¿Cuándo se actualiza?</h6>
                <p>SUNAT actualiza el padrón semanalmente. Se recomienda descargarlo al menos una vez por semana.</p>

                <h6>Comando manual</h6>
                <div class="bg-light p-3 rounded">
                    <code>php artisan sunat:download-padron</code><br>
                    <code>php artisan sunat:import-padron --file=storage/app/padron_reducido_ruc.txt</code>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card card-success">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-tachometer-alt"></i> Estado del Sistema</h3>
            </div>
            <div class="card-body">
                @if($padronInfo['exists'])
                <div class="text-center mb-3">
                    <i class="fas fa-database text-success" style="font-size: 3rem;"></i>
                    <h5 class="mt-2 text-success">Padrón Disponible</h5>
                </div>
                <p><strong>Registros:</strong> {{ $padronInfo['records'] }}</p>
                <p><strong>Actualizado:</strong> {{ $padronInfo['last_modified'] }}</p>
                <p><strong>Clientes bloqueados:</strong> {{ $syncInfo['blocked'] }}</p>
                @else
                <div class="text-center mb-3">
                    <i class="fas fa-exclamation-circle text-warning" style="font-size: 3rem;"></i>
                    <h5 class="mt-2 text-warning">Padrón No Disponible</h5>
                </div>
                <p class="text-muted">Las búsquedas de RUC se realizarán mediante APIs externas (más lento).</p>
                @endif
            </div>
        </div>

        <div class="card card-warning">
            <div class="card-header">
                <h3 class="card-title"><i class="fas fa-search"></i> Buscar RUC</h3>
            </div>
            <div class="card-body">
                <p>Una vez descargado el padrón, podrá buscar contribuyentes directamente desde el sistema.</p>
                <a href="{{ route('customers.create') }}" class="btn btn-outline-primary btn-sm btn-block">
                    <i class="fas fa-user-plus"></i> Crear Cliente
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const urlEstado = '{{ route('sunat-padron.status') }}';
    const titulos = {
        idle: 'Sin actualización en curso',
        queued: 'Actualización en cola',
        running: 'Actualizando padrón...',
        success: 'Padrón actualizado',
        error: 'Error al actualizar el padrón'
    };
    const colores = { idle: 'secondary', queued: 'info', running: 'primary', success: 'success', error: 'danger' };
    let timer = null;

    // Pinta el estado y el progreso en la tarjeta.
    function pintar(d) {
        const estado = d.status || 'idle';
        const color = colores[estado] || 'secondary';
        const activo = estado === 'queued' || estado === 'running';

        document.getElementById('padronUpdateTitle').textContent = titulos[estado] || estado;

        const badge = document.getElementById('padronUpdatePercent');
        badge.textContent = (d.percent ?? 0) + '%';
        badge.className = 'badge badge-' + color;

        const bar = document.getElementById('padronUpdateBar');
        bar.style.width = Math.max(0, Math.min(100, d.percent ?? 0)) + '%';
        bar.className = 'progress-bar bg-' + color + (activo ? ' progress-bar-striped progress-bar-animated' : '');

        document.getElementById('padronUpdateMessage').textContent = d.message || '';
        document.getElementById('padronUpdateHint').classList.toggle('d-none', estado !== 'queued');

        const meta = [];
        if (d.records) meta.push('Registros: ' + Number(d.records).toLocaleString('es-PE'));
        if (d.blocked !== undefined && d.blocked !== null) meta.push('Clientes bloqueados: ' + d.blocked);
        if (d.started_at) meta.push('Inicio: ' + d.started_at);
        if (d.finished_at) meta.push('Fin: ' + d.finished_at);
        document.getElementById('padronUpdateMeta').textContent = meta.join(' · ');

        return estado;
    }

    // Consulta el estado; al terminar detiene el sondeo (y recarga si fue exitoso).
    async function consultar() {
        try {
            const res = await fetch(urlEstado, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                cache: 'no-store'
            });
            if (!res.ok) return;

            const data = await res.json();
            const estado = pintar(data);

            if (estado === 'success' || estado === 'error') {
                clearInterval(timer);
                if (estado === 'success') {
                    setTimeout(function () { window.location.reload(); }, 2500);
                }
            }
        } catch (e) {
            // Sin conexión momentánea: se reintenta en el próximo ciclo.
        }
    }

    pintar(@json($updateStatus));

    if (['queued', 'running'].includes(@json($updateStatus['status'] ?? 'idle'))) {
        timer = setInterval(consultar, 5000);
    }
});
</script>
@endpush
