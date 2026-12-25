@extends('layouts.admin')

@section('title', 'Mapa del Sistema')
@section('page_title', 'Mapa del Sistema')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/system-map.css') }}">
@endpush

@section('content')
@php
    $moduleNames = collect($map['modules'])->pluck('name', 'id');
    $classesByModule = collect($map['classes'])->groupBy('module');
    $viewsByModule = collect($map['views'])->groupBy('module');
    $meta = $map['meta'];
    $mapForJs = [
        'modules' => $map['modules'],
        'nodes' => $map['nodes'],
        'edges' => $map['edges'],
        'flows' => $map['flows'],
    ];
@endphp

<div class="sm-page">

    <div class="card sm-hero mb-3">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <h3 class="mb-1"><i class="fas fa-diagram-project text-primary"></i> Mapa interactivo del sistema</h3>
                <p class="text-muted mb-0">
                    Explica cómo se conectan las <b>rutas</b>, <b>controladores</b>, <b>servicios</b>,
                    <b>modelos</b> y <b>vistas</b> de Realcomputer POS. Los datos se generan del código real
                    y se guardan en caché por 1 hora.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('system-map.index', ['refresh' => 1]) }}" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-rotate"></i> Actualizar datos
                </a>
                <span class="text-muted small">Generado: {{ $meta['generated_at'] }}</span>
            </div>
        </div>
        <div class="card-footer sm-stats">
            <div><strong>{{ $meta['modules'] }}</strong><span>Módulos</span></div>
            <div><strong>{{ $meta['routes'] }}</strong><span>Rutas</span></div>
            <div><strong>{{ $meta['classes'] }}</strong><span>Clases</span></div>
            <div><strong>{{ $meta['views'] }}</strong><span>Vistas</span></div>
            <div><strong>{{ $meta['flows'] }}</strong><span>Flujos</span></div>
        </div>
    </div>

    <ul class="nav nav-tabs sm-tabs" role="tablist">
        <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#sm-arquitectura" role="tab"><i class="fas fa-layer-group"></i> Arquitectura</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#sm-flujos" role="tab"><i class="fas fa-route"></i> Flujos</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#sm-mapa" role="tab" id="sm-tab-mapa-link"><i class="fas fa-diagram-project"></i> Mapa</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#sm-modulos" role="tab"><i class="fas fa-cubes"></i> Módulos</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#sm-rutas" role="tab"><i class="fas fa-signs-post"></i> Rutas</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#sm-clases" role="tab"><i class="fas fa-code"></i> Clases y métodos</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#sm-vistas" role="tab"><i class="fas fa-eye"></i> Vistas</a></li>
        <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#sm-glosario" role="tab"><i class="fas fa-book"></i> Glosario</a></li>
    </ul>

    <div class="tab-content sm-tab-content">

        {{-- Arquitectura --}}
        <div class="tab-pane fade show active" id="sm-arquitectura" role="tabpanel">
            <div class="sm-layers">
                @foreach([
                    ['fa-route', 'Ruta', 'Define la URL y el método HTTP. Ejemplo: GET /pos.'],
                    ['fa-shield-halved', 'Middleware', 'Filtra la petición: auth, admin, bloqueo del sistema, acceso a restaurante.'],
                    ['fa-code', 'Controlador', 'Recibe la petición, valida datos, coordina servicios y responde con vista o JSON.'],
                    ['fa-gears', 'Servicio', 'Lógica de negocio reutilizable: stock, SUNAT, impresión, KDS, caja, asistencia.'],
                    ['fa-database', 'Modelo', 'Representa una tabla y sus relaciones: Invoice, Product, RestaurantOrder, etc.'],
                    ['fa-eye', 'Vista', 'Plantilla Blade que genera el HTML, PDF o ticket que ve el usuario.'],
                ] as [$icon, $title, $text])
                <div class="sm-layer">
                    <div class="sm-layer-icon"><i class="fas {{ $icon }}"></i></div>
                    <h6>{{ $title }}</h6>
                    <p>{{ $text }}</p>
                </div>
                @endforeach
            </div>

            <div class="card mt-3">
                <div class="card-header"><strong>Recorrido típico de una petición</strong></div>
                <div class="card-body">
                    <pre class="sm-code mb-0">Navegador
  → Ruta (web.php)
  → Middleware (auth, admin, RestaurantAccess, SystemLock)
  → Controlador (ej. PosController@store)
  → Servicios (InventoryService, PrintService, GreenterService)
  → Modelos (Invoice, InvoiceItem, Customer, Serie)
  → Base de datos
  → Vista / JSON / PDF / Ticket
  → Respuesta al navegador</pre>
                </div>
            </div>
        </div>

        {{-- Flujos --}}
        <div class="tab-pane fade" id="sm-flujos" role="tabpanel">
            <div class="row">
                @foreach($map['flows'] as $flow)
                <div class="col-lg-6 mb-3">
                    <div class="card h-100 sm-flow-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong>{{ $flow['name'] }}</strong>
                            <button type="button" class="btn btn-xs btn-outline-primary sm-view-flow" data-flow="{{ $flow['id'] }}">
                                <i class="fas fa-diagram-project"></i> Ver en mapa
                            </button>
                        </div>
                        <div class="card-body">
                            <p class="text-muted small">{{ $flow['description'] }}</p>
                            <ol class="sm-flow-steps mb-0">
                                @foreach($flow['steps'] as $step)
                                <li>
                                    <span class="badge badge-light border">{{ $loop->iteration }}</span>
                                    <strong>{{ $step['label'] }}</strong>
                                    @if(!empty($step['description']))<div class="text-muted small">{{ $step['description'] }}</div>@endif
                                </li>
                                @endforeach
                            </ol>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Mapa --}}
        <div class="tab-pane fade" id="sm-mapa" role="tabpanel">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <div class="sm-toolbar">
                                <input type="search" id="sm-search" class="form-control form-control-sm" placeholder="Buscar clase, ruta, método, vista...">
                                <select id="sm-module" class="form-control form-control-sm">
                                    <option value="all">Todos los módulos</option>
                                    @foreach($map['modules'] as $module)
                                    <option value="{{ $module['id'] }}">{{ $module['name'] }}</option>
                                    @endforeach
                                </select>
                                <select id="sm-type" class="form-control form-control-sm">
                                    <option value="all">Todos los tipos</option>
                                    <option value="module">Módulos</option>
                                    <option value="controller">Controladores</option>
                                    <option value="service">Servicios</option>
                                    <option value="model">Modelos</option>
                                    <option value="view">Vistas</option>
                                    <option value="route">Rutas</option>
                                </select>
                                <select id="sm-flow" class="form-control form-control-sm">
                                    <option value="">Resaltar un flujo...</option>
                                    @foreach($map['flows'] as $flow)
                                    <option value="{{ $flow['id'] }}">{{ $flow['name'] }}</option>
                                    @endforeach
                                </select>
                                <button type="button" id="sm-reset" class="btn btn-sm btn-outline-secondary"><i class="fas fa-rotate-left"></i></button>
                            </div>
                            <div id="sm-graph" class="sm-graph">
                                <div class="sm-graph-loading"><i class="fas fa-spinner fa-spin"></i> Cargando mapa...</div>
                            </div>
                            <div class="sm-legend">
                                <span><i class="sm-dot" style="background:#0f172a"></i> Módulo</span>
                                <span><i class="sm-dot" style="background:#2563eb"></i> Controlador</span>
                                <span><i class="sm-dot" style="background:#16a34a"></i> Servicio</span>
                                <span><i class="sm-dot" style="background:#ea580c"></i> Modelo</span>
                                <span><i class="sm-dot" style="background:#7c3aed"></i> Vista</span>
                                <span><i class="sm-dot" style="background:#64748b"></i> Ruta</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card sm-detail-card">
                        <div class="card-header"><strong>Detalle</strong></div>
                        <div class="card-body" id="sm-detail">
                            <p class="text-muted mb-0">Haz clic en un nodo del mapa para ver qué hace y con qué interactúa.</p>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header"><strong>Flujo seleccionado</strong></div>
                        <div class="card-body" id="sm-flow-detail">
                            <p class="text-muted mb-0">Selecciona un flujo para resaltar el recorrido.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Módulos --}}
        <div class="tab-pane fade" id="sm-modulos" role="tabpanel">
            <div class="row">
                @foreach($map['modules'] as $module)
                @php
                    $id = $module['id'];
                    $nodeCount = collect($map['nodes'])->where('module', $id)->count();
                    $classCount = collect($map['classes'])->where('module', $id)->count();
                    $routeCount = collect($map['routes'])->where('module', $id)->count();
                    $viewCount = collect($map['views'])->where('module', $id)->count();
                @endphp
                <div class="col-md-6 col-xl-4 mb-3">
                    <div class="card h-100 sm-module-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                                <span class="sm-module-icon" style="background: {{ $module['color'] }}"><i class="fas {{ $module['icon'] }}"></i></span>
                                <h5 class="mb-0 ml-2">{{ $module['name'] }}</h5>
                            </div>
                            <p class="text-muted small">{{ $module['description'] }}</p>
                            <div class="sm-module-stats">
                                <span><b>{{ $classCount }}</b> clases</span>
                                <span><b>{{ $routeCount }}</b> rutas</span>
                                <span><b>{{ $viewCount }}</b> vistas</span>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="button" class="btn btn-sm btn-outline-primary sm-view-module" data-module="{{ $id }}">
                                <i class="fas fa-diagram-project"></i> Ver en mapa
                            </button>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Rutas --}}
        <div class="tab-pane fade" id="sm-rutas" role="tabpanel">
            <div class="card">
                <div class="card-body">
                    <div class="form-group">
                        <input type="search" id="sm-routes-search" class="form-control form-control-sm" placeholder="Buscar ruta por nombre, URI, acción o módulo...">
                    </div>
                    <div class="table-responsive sm-table-wrap">
                        <table class="table table-sm table-hover" id="sm-routes-table">
                            <thead>
                                <tr>
                                    <th>Módulo</th>
                                    <th>Método</th>
                                    <th>URI</th>
                                    <th>Nombre</th>
                                    <th>Acción</th>
                                    <th>Middleware</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach(collect($map['routes'])->sortBy('module') as $route)
                                <tr>
                                    <td><span class="badge badge-light border">{{ $moduleNames[$route['module']] ?? $route['module'] }}</span></td>
                                    <td><code>{{ implode('|', $route['methods']) }}</code></td>
                                    <td><code>/{{ $route['uri'] }}</code></td>
                                    <td><small>{{ $route['name'] }}</small></td>
                                    <td><small class="text-muted">{{ $route['action'] }}</small></td>
                                    <td><small class="text-muted">{{ implode(', ', $route['middleware']) }}</small></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        {{-- Clases y métodos --}}
        <div class="tab-pane fade" id="sm-clases" role="tabpanel">
            <div class="card">
                <div class="card-body">
                    <div class="form-group">
                        <input type="search" id="sm-classes-search" class="form-control form-control-sm" placeholder="Buscar clase, método, módulo o archivo...">
                    </div>
                    @foreach($classesByModule as $moduleId => $classes)
                    <h6 class="sm-group-title">{{ $moduleNames[$moduleId] ?? $moduleId }} <span class="text-muted small">({{ $classes->count() }})</span></h6>
                    <div class="sm-class-grid">
                        @foreach($classes as $class)
                        <div class="sm-class-card" data-search="{{ strtolower($class['name'] . ' ' . $class['module'] . ' ' . $class['file'] . ' ' . collect($class['methods'])->pluck('name')->implode(' ')) }}">
                            <details>
                                <summary>
                                    <span class="sm-type-badge sm-type-{{ $class['type'] }}">{{ $class['type'] }}</span>
                                    <strong>{{ $class['name'] }}</strong>
                                    <small class="text-muted d-block">{{ $class['file'] }}</small>
                                </summary>
                                @if($class['description'])<p class="small text-muted mt-2 mb-1">{{ $class['description'] }}</p>@endif
                                @if(count($class['methods']))
                                <ul class="sm-methods">
                                    @foreach($class['methods'] as $method)
                                    <li><code>{{ $method['name'] }}()</code>@if($method['description']) <span class="text-muted small">— {{ $method['description'] }}</span>@endif</li>
                                    @endforeach
                                </ul>
                                @else
                                <p class="small text-muted mb-0">Sin métodos propios públicos.</p>
                                @endif
                            </details>
                        </div>
                        @endforeach
                    </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Vistas --}}
        <div class="tab-pane fade" id="sm-vistas" role="tabpanel">
            <div class="card">
                <div class="card-body">
                    <div class="form-group">
                        <input type="search" id="sm-views-search" class="form-control form-control-sm" placeholder="Buscar carpeta de vistas...">
                    </div>
                    <div class="sm-class-grid">
                        @foreach(collect($map['views'])->sortBy('module') as $view)
                        <div class="sm-class-card" data-search="{{ strtolower($view['name'] . ' ' . $view['module']) }}">
                            <details>
                                <summary>
                                    <span class="sm-type-badge sm-type-view">vista</span>
                                    <strong>{{ $view['name'] }}/</strong>
                                    <small class="text-muted d-block">{{ $moduleNames[$view['module']] ?? $view['module'] }} · {{ $view['file_count'] }} archivos</small>
                                </summary>
                                <ul class="sm-methods">
                                    @foreach($view['files'] as $file)
                                    <li><small>{{ $file }}</small></li>
                                    @endforeach
                                </ul>
                            </details>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Glosario --}}
        <div class="tab-pane fade" id="sm-glosario" role="tabpanel">
            <div class="row">
                @foreach($map['glossary'] as $item)
                <div class="col-md-6 mb-3">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="mb-1">{{ $item['term'] }}</h6>
                            <p class="text-muted small mb-0">{{ $item['definition'] }}</p>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
window.__SYSTEM_MAP__ = @json($mapForJs);
</script>
<script src="{{ asset('js/cytoscape.min.js') }}"></script>
<script src="{{ asset('js/system-map.js') }}"></script>
@endpush
