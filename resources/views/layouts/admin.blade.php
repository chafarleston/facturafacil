@php
$__kdsActive = \App\Models\Company::orderMode() === 'kds';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'FacturaFacil RealComputer SAC') - Admin</title>
  
  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Source+Sans+Pro:wght@300;400;600;700&display=swap">
  
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- AdminLTE CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/css/adminlte.min.css">
  
  <!-- overlayScrollbars -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.10.1/styles/overlayscrollbars.min.css">
  <style>
  .main-sidebar .sidebar { overflow-y: auto !important; max-height: calc(100vh - 60px); }
  .main-sidebar .sidebar::-webkit-scrollbar { width: 5px; }
  .main-sidebar .sidebar::-webkit-scrollbar-track { background: transparent; }
  .main-sidebar .sidebar::-webkit-scrollbar-thumb { background: #555; border-radius: 3px; }
  </style>
  
  @stack('styles')
</head>
<body class="hold-transition sidebar-mini sidebar-collapse">
  <div class="wrapper">
    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
      <ul class="navbar-nav">
        <li class="nav-item">
          <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
          <a href="{{ route('dashboard') }}" class="nav-link">Dashboard</a>
        </li>
      </ul>
      
      <ul class="navbar-nav ml-auto">
        @if(in_array(Auth::user()->role ?? '', ['admin', 'cajero']))
          @php $sunatAlertCount = \App\Services\SunatAlertService::activeCount(); @endphp
          @if($sunatAlertCount > 0)
          <li class="nav-item">
            <a class="nav-link" href="#" data-toggle="modal" data-target="#sunatAlertModal" title="Alerta de facturación SUNAT">
              <i class="fas fa-exclamation-triangle" style="color:#f39c12;"></i>
              <span class="badge badge-warning navbar-badge">{{ $sunatAlertCount }}</span>
            </a>
          </li>
          @endif
        @endif
        <li class="nav-item dropdown">
          <a class="nav-link" data-toggle="dropdown" href="#">
            <i class="far fa-user"></i> {{ Auth::user()->name ?? 'Usuario' }}
          </a>
          <div class="dropdown-menu dropdown-menu-right">
            <a href="{{ route('profile.edit') }}" class="dropdown-item">
              <i class="fas fa-user"></i> Perfil
            </a>
            <div class="dropdown-divider"></div>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="dropdown-item">
                <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
              </button>
            </form>
          </div>
        </li>
      </ul>
    </nav>
    
    <!-- Main Sidebar -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
      <a href="{{ route('dashboard') }}" class="brand-link">
        <i class="fas fa-file-invoice brand-image ml-3 mr-2" style="font-size: 1.5rem;"></i>
        <span class="brand-text font-weight-light">FacturaFacil RealComputer SAC</span>
      </a>
      
      <div class="sidebar">
        <nav class="mt-2">
          <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
            
            @can('permission', 'view_dashboard')
            <li class="nav-item">
              <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="nav-icon fas fa-tachometer-alt"></i>
                <p>Dashboard</p>
              </a>
            </li>
            @endcan
            
            @can('permission', 'view_companies')
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('companies.*') || request()->routeIs('series.*') || request()->routeIs('users.*') || request()->routeIs('roles.*') || request()->routeIs('permissions.*') || request()->routeIs('catalog-images.*') || request()->routeIs('website.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-building"></i>
                <p>Empresa<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="{{ route('companies.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Datos de Empresa</p></a>
                  <a href="{{ route('backup.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Backup DB</p></a>
                  <a href="{{ route('website.edit') }}" class="nav-link {{ request()->routeIs('website.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Configuración de Página Web</p></a>
                  @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
                  <a href="{{ route('system-map.index') }}" class="nav-link {{ request()->routeIs('system-map.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Mapa del Sistema</p></a>
                  @endif
                </li>
                @can('permission', 'view_series')
                <li class="nav-item">
                  <a href="{{ route('series.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Series</p></a>
                </li>
                @endcan
                @can('permission', 'view_users')
                <li class="nav-item">
                  <a href="{{ route('users.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Usuarios</p></a>
                </li>
                @endcan
                @can('permission', 'view_roles')
                <li class="nav-item">
                  <a href="{{ route('roles.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Roles</p></a>
                </li>
                @endcan
                @can('permission', 'view_permissions')
                <li class="nav-item">
                  <a href="{{ route('permissions.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Permisos</p></a>
                </li>
                @endcan
                <li class="nav-item">
                  <a href="{{ route('sunat-padron.index') }}" class="nav-link {{ request()->routeIs('sunat-padron.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Padrón SUNAT</p></a>
                </li>
              </ul>
            </li>
            @endcan
            
            @can('permission', 'view_customers')
            <li class="nav-item">
              <a href="{{ route('customers.index') }}" class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-users"></i>
                <p>Clientes</p>
              </a>
            </li>
            @endcan

            @can('permission', 'view_products')
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('products.*') || request()->routeIs('categories.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-box"></i>
                <p>Productos<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="{{ route('products.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Lista de Productos</p></a>
                </li>
                <li class="nav-item">
                  <a href="{{ route('products.composite.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Productos Compuestos</p></a>
                </li>
                <li class="nav-item">
                  <a href="{{ route('products.inventory.report') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Reporte de Inventario</p></a>
                </li>
                <li class="nav-item">
                  <a href="{{ route('products.labels.index') }}" class="nav-link {{ request()->routeIs('products.labels.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Generar Etiquetas</p></a>
                </li>
                @can('permission', 'view_categories')
                <li class="nav-item">
                  <a href="{{ route('categories.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Categorías</p></a>
                </li>
                @endcan
              </ul>
            </li>
            @endcan
            
            @can('permission', 'view_invoices')
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-file-invoice"></i>
                <p>Comprobantes<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item"><a href="{{ route('invoices.index', ['type' => '01']) }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Facturas</p></a></li>
                <li class="nav-item"><a href="{{ route('invoices.index', ['type' => '03']) }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Boletas</p></a></li>
                <li class="nav-item"><a href="{{ route('invoices.index', ['type' => 'NV']) }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Notas de Venta</p></a></li>
                <li class="nav-item"><a href="{{ route('invoices.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Nuevo Comprobante</p></a></li>
                <li class="nav-item"><a href="{{ route('sunat-summaries.index') }}" class="nav-link {{ request()->routeIs('sunat-summaries.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Resúmenes Diarios</p></a></li>
                <li class="nav-item"><a href="{{ route('documents.index', 'R') }}" class="nav-link {{ request()->routeIs('documents.*') && request()->route('tipo') === 'R' ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Retenciones</p></a></li>
                <li class="nav-item"><a href="{{ route('documents.index', 'T') }}" class="nav-link {{ request()->routeIs('documents.*') && request()->route('tipo') === 'T' ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Guías de Remisión</p></a></li>
                <li class="nav-item"><a href="{{ route('documents.index', 'P') }}" class="nav-link {{ request()->routeIs('documents.*') && request()->route('tipo') === 'P' ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Percepciones</p></a></li>
              </ul>
            </li>
            @endcan
            
            @if(auth()->user()->hasPermission('view_purchases') || auth()->user()->hasPermission('view_suppliers') || auth()->user()->hasPermission('view_stock_outputs'))
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('purchases.*') || request()->routeIs('suppliers.*') || request()->routeIs('stock-outputs.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-shopping-cart"></i>
                <p>Compras<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                @can('permission', 'view_purchases')
                <li class="nav-item"><a href="{{ route('purchases.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Lista de Compras</p></a></li>
                @endcan
                @can('permission', 'create_purchases')
                <li class="nav-item"><a href="{{ route('purchases.create') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Nueva Compra</p></a></li>
                @endcan
                @can('permission', 'view_suppliers')
                <li class="nav-item"><a href="{{ route('suppliers.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Proveedores</p></a></li>
                @endcan
                @can('permission', 'view_stock_outputs')
                <li class="nav-item"><a href="{{ route('stock-outputs.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Consumo Interno</p></a></li>
                @endcan
              </ul>
            </li>
            @endif

            @can('permission', 'view_restaurant')
            <li class="nav-item">
              <a href="#" class="nav-link {{ (request()->routeIs('restaurant.*') && !request()->routeIs('restaurant.kioskOrders')) || request()->routeIs('restaurant-settings.*') || request()->routeIs('virtual-prebill.*') || request()->routeIs('virtual-menu.*') || request()->routeIs('order-health.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-utensils"></i>
                <p>Restaurante<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item"><a href="{{ route('restaurant.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>POS Restaurante</p></a></li>
                @can('permission', 'view_kitchen')
                @if($__kdsActive)
                <li class="nav-item"><a href="{{ route('restaurant.kitchen.cocina') }}" class="nav-link" target="_blank"><i class="far fa-circle nav-icon"></i><p>KDS Cocina</p></a></li>
                <li class="nav-item"><a href="{{ route('restaurant.kitchen.cocina2') }}" class="nav-link" target="_blank"><i class="far fa-circle nav-icon"></i><p>KDS Cocina 2</p></a></li>
                <li class="nav-item"><a href="{{ route('restaurant.kitchen.bar') }}" class="nav-link" target="_blank"><i class="far fa-circle nav-icon"></i><p>KDS Bar</p></a></li>
                @endif
                <li class="nav-item"><a href="{{ route('restaurant.kitchenHistory') }}" class="nav-link {{ request()->routeIs('restaurant.kitchenHistory') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Historial / Métricas KDS</p></a></li>
                @endcan
                <li class="nav-item"><a href="{{ route('restaurant.floors.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Pisos</p></a></li>
                <li class="nav-item"><a href="{{ route('virtual-prebill.index') }}" class="nav-link {{ request()->routeIs('virtual-prebill.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Precuenta Virtual</p></a></li>
                <li class="nav-item"><a href="{{ route('virtual-menu.index') }}" class="nav-link {{ request()->routeIs('virtual-menu.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Menú Virtual</p></a></li>
    <li class="nav-item"><a href="{{ route('auxiliary-items.index') }}" class="nav-link {{ request()->routeIs('auxiliary-items.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Elementos Auxiliares</p></a></li>
                @can('permission', 'authorize_cancel_orders')
                <li class="nav-item"><a href="{{ route('order-health.index') }}" class="nav-link {{ request()->routeIs('order-health.*') ? 'active' : '' }}"><i class="fas fa-heartbeat nav-icon"></i><p>Salud de Pedidos</p></a></li>
                @endcan
                @can('permission', 'view_order_mode')
                <li class="nav-item"><a href="{{ route('restaurant.mode') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Modo de Pedidos</p></a></li>
                @endcan
                <li class="nav-item"><a href="{{ route('restaurant-settings.edit') }}" class="nav-link {{ request()->routeIs('restaurant-settings.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Configuración Restaurante</p></a></li>
              </ul>
            </li>

            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('restaurant.kioskOrders') || request()->routeIs('kiosk-settings.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-desktop"></i>
                <p>Kiosko<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item"><a href="{{ route('restaurant.kioskOrders') }}" class="nav-link {{ request()->routeIs('restaurant.kioskOrders') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Pedidos Kiosko</p></a></li>
                <li class="nav-item"><a href="{{ route('autopedido.index') }}" class="nav-link" target="_blank"><i class="far fa-circle nav-icon"></i><p>AutoPedido</p></a></li>
                <li class="nav-item"><a href="{{ route('kiosk-settings.edit') }}" class="nav-link {{ request()->routeIs('kiosk-settings.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Configuración Kiosko</p></a></li>
              </ul>
            </li>
            @endcan

            @can('permission', 'view_cashregisters')
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('cashregisters.*') || request()->routeIs('cash-movements.*') || request()->routeIs('cash-report-settings.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-cash-register"></i>
                <p>Caja<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item">
                  <a href="{{ route('cashregisters.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Caja</p></a>
                </li>
                <li class="nav-item">
                  <a href="{{ route('cashregisters.salesReport') }}" class="nav-link {{ request()->routeIs('cashregisters.salesReport*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Reporte de Ventas</p></a>
                </li>
                @can('permission', 'manage_cash_movements')
                <li class="nav-item">
                  <a href="{{ route('cash-movements.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Ingresos y Gastos</p></a>
                </li>
                @endcan
                @can('permission', 'manage_report_settings')
                <li class="nav-item">
                  <a href="{{ route('cash-report-settings.edit') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Configuración de Reporte</p></a>
                </li>
                @endcan
              </ul>
            </li>
            @endcan

            @can('permission', 'view_pos')
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('pos.*') || request()->routeIs('pos-settings.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-shopping-cart"></i>
                <p>Punto de Venta<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item"><a href="{{ route('pos.index') }}" class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>POS</p></a></li>
                @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin() || auth()->user()->isCashier())
                <li class="nav-item"><a href="{{ route('pos-settings.edit') }}" class="nav-link {{ request()->routeIs('pos-settings.*') ? 'active' : '' }}"><i class="far fa-circle nav-icon"></i><p>Configuración de Punto de Venta</p></a></li>
                @endif
              </ul>
            </li>
            @endcan

            @can('permission', 'view_printers')
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('printers.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-print"></i>
                <p>Impresoras<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item"><a href="{{ route('printers.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Configuración</p></a></li>
                @can('permission', 'view_print_queue')
                <li class="nav-item"><a href="{{ route('printers.queue') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Cola de Impresión</p></a></li>
                @endcan
              </ul>
            </li>
            @endcan

            @can('permission', 'view_attendance')
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('personal.*') || request()->routeIs('schedules.*') || request()->routeIs('attendance*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-id-card"></i>
                <p>Asistencia<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                <li class="nav-item"><a href="{{ url('/marcar') }}" class="nav-link" target="_blank"><i class="far fa-circle nav-icon"></i><p>Marcador (DNI)</p></a></li>
                @can('permission', 'view_personal')
                <li class="nav-item"><a href="{{ route('personal.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Personal</p></a></li>
                @endcan
                @can('permission', 'view_schedules')
                <li class="nav-item"><a href="{{ route('schedules.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Horarios</p></a></li>
                @endcan
                @can('permission', 'view_attendance_rules')
                <li class="nav-item"><a href="{{ route('attendance-rules.index') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Reglas de Tardanza</p></a></li>
                @endcan
                <li class="nav-item"><a href="{{ route('attendance.logs') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Marcaciones</p></a></li>
                @can('permission', 'view_attendance_reports')
                <li class="nav-item"><a href="{{ route('attendance.reports') }}" class="nav-link"><i class="far fa-circle nav-icon"></i><p>Reportes</p></a></li>
                @endcan
              </ul>
            </li>
            @endcan

            @if(auth()->user()->isAdmin() || auth()->user()->isSuperAdmin())
            <li class="nav-item">
              <a href="#" class="nav-link {{ request()->routeIs('preventas.*') ? 'active' : '' }}">
                <i class="nav-icon fas fa-handshake"></i>
                <p>Preventas<i class="fas fa-angle-left right"></i></p>
              </a>
              <ul class="nav nav-treeview">
                @foreach(\App\Models\Preventa::TIPOS as $preventaTipo => $preventaLabel)
                <li class="nav-item">
                  <a href="{{ route('preventas.index', ['tipo' => $preventaTipo]) }}"
                     class="nav-link {{ request()->routeIs('preventas.*') && request('tipo', 'cotizacion') === $preventaTipo ? 'active' : '' }}">
                    <i class="far fa-circle nav-icon"></i>
                    <p>{{ $preventaLabel }}</p>
                  </a>
                </li>
                @endforeach
              </ul>
            </li>
            @endif

          </ul>
        </nav>
      </div>
    </aside>
    
    <!-- Content Wrapper -->
    <div class="content-wrapper">
      <div class="content-header">
        <div class="container-fluid">
          <div class="row mb-2">
            <div class="col-sm-6">
              <h1 class="m-0">@yield('page_title', 'Dashboard')</h1>
            </div>
            <div class="col-sm-6">
              <ol class="breadcrumb float-sm-right">
                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                @yield('breadcrumbs')
              </ol>
            </div>
          </div>
        </div>
      </div>
      
      <section class="content">
        <div class="container-fluid">
          
          @if(session('success'))
          <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('success') }}
          </div>
          @endif
          
          @if(session('error'))
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            {{ session('error') }}
          </div>
          @endif
          
          @yield('content')
          
        </div>
      </section>
    </div>
    
    <footer class="main-footer">
      <div class="float-right d-none d-sm-block">
        <b>Version</b> {{ config('app.version') }}
      </div>
      <strong>FacturaFacil RealComputer SAC &copy; {{ date('Y') }}</strong>
      <small class="d-block text-muted">Contacto: Charles Paul Requena Palomino - Cel. 927530091</small>
    </footer>
  </div>
  
  <!-- jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <script>window.jQuery || document.write('<script src="{{ asset('plugins/jquery/jquery.min.js') }}"><\/script>')</script>
  
  <!-- Bootstrap 4 -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  
  <!-- AdminLTE App -->
  <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2.0/dist/js/adminlte.min.js"></script>
  <script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
  
  <!-- Customer Search Global Function -->
<script>
  // Función global para cargar departamentos al iniciar
  function loadDepartamentosGlobal() {
      var deptSelect = document.getElementById('departamento');
      if (!deptSelect) return;
      
      fetch('/ubigeo/departamentos')
      .then(function(res) { return res.json(); })
      .then(function(data) {
          data.forEach(function(dept) {
              var opt = document.createElement('option');
              opt.value = dept;
              opt.textContent = dept;
              deptSelect.appendChild(opt);
          });
      });
  }
  
  function cleanAddress(direccion) {
      if (!direccion) return '';
      // Reemplazar múltiples "- -" por un solo "-"
      direccion = direccion.replace(/(\s*-\s*)+/g, ' - ');
      // Eliminar espacios extra antes y después
      direccion = direccion.trim();
      // Si termina en "-", removerlo
      if (direccion.endsWith(' -')) {
          direccion = direccion.slice(0, -2).trim();
      }
      return direccion;
  }
  
  function sunatStatusSuffix(apiData) {
      if (!apiData) return '';
      var parts = [];
      if (apiData.estado) parts.push('Estado: ' + apiData.estado);
      if (apiData.condicion) parts.push('Condición: ' + apiData.condicion);
      return parts.length ? ' · ' + parts.join(' · ') : '';
  }

  function buscarClienteGlobal() {
      var docNumero = document.getElementById('doc_numero').value.trim();
      var companyId = document.querySelector('input[name="company_id"]') ? document.querySelector('input[name="company_id"]').value : 1;
      var statusEl = document.getElementById('customer-status');
      
      if (!docNumero) {
          alert('Ingrese número de documento');
          return;
      }
      
      if (statusEl) {
          statusEl.textContent = 'Buscando...';
          statusEl.className = 'text-sm text-info';
      }
      
      fetch('/decolecta/search?company_id=' + companyId + '&documento=' + docNumero)
      .then(function(res) {
          if (!res.ok) throw new Error('HTTP ' + res.status);
          return res.json();
      })
      .then(function(data) {
          if (statusEl) {
              if (data.found && data.exists) {
                  if (document.getElementById('customer_nombre')) {
                      document.getElementById('customer_nombre').value = data.customer.nombre || '';
                  }
                  if (document.getElementById('customer_direccion')) {
                      document.getElementById('customer_direccion').value = data.customer.direccion || '';
                  }
                  if (document.getElementById('doc_tipo')) {
                      document.getElementById('doc_tipo').value = data.customer.documento_tipo;
                  }
                  statusEl.textContent = '✓ Cliente encontrado' + sunatStatusSuffix(data.api_data);
                  statusEl.className = data.api_data && data.api_data.sunat_bloqueado
                      ? 'text-sm text-danger'
                      : 'text-sm text-success';
                  if (data.customer && data.customer.ubigeo) {
                      loadUbigeoFromCode(data.customer.ubigeo);
                  }
              } else if (data.api_data) {
                  if (document.getElementById('customer_nombre')) {
                      document.getElementById('customer_nombre').value = data.api_data.nombre || '';
                  }
                  if (document.getElementById('customer_direccion')) {
                      document.getElementById('customer_direccion').value = cleanAddress(data.api_data.direccion) || '';
                  }
                  statusEl.textContent = (data.api_data.sunat_bloqueado ? 'RUC BLOQUEADO' : 'Datos cargados desde SUNAT') + sunatStatusSuffix(data.api_data);
                  statusEl.className = data.api_data.sunat_bloqueado
                      ? 'text-sm text-danger'
                      : 'text-sm text-warning';
                  if (data.api_data && data.api_data.ubigeo) {
                      loadUbigeoFromCode(data.api_data.ubigeo);
                  }
              } else {
                  statusEl.textContent = 'Cliente no encontrado';
                  statusEl.className = 'text-sm text-danger';
              }
          }
      })
      .catch(function(err) {
          if (statusEl) {
              statusEl.textContent = 'Error al buscar';
              statusEl.className = 'text-sm text-danger';
          }
      });
  }
  
  function loadUbigeoFromCode(codigo) {
    if (!codigo) return;
    
    var deptSelect = document.getElementById('departamento');
    var provSelect = document.getElementById('provincia');
    var distSelect = document.getElementById('distrito');
    
    if (!deptSelect || !provSelect || !distSelect) return;
    
    provSelect.disabled = false;
    distSelect.disabled = false;
    
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '/ubigeo/departamentos', false);
    xhr.send('');
    
    if (xhr.status === 200) {
        var deptData = JSON.parse(xhr.responseText);
        deptSelect.innerHTML = '<option value="">Seleccionar</option>';
        deptData.forEach(function(dept) {
            var opt = document.createElement('option');
            opt.value = dept;
            opt.textContent = dept;
            deptSelect.appendChild(opt);
        });
        
        var xhr2 = new XMLHttpRequest();
        xhr2.open('GET', '/ubigeo/by-codigo?codigo=' + codigo, false);
        xhr2.send('');
        
        if (xhr2.status === 200) {
            var ubigeoData = JSON.parse(xhr2.responseText);
            if (ubigeoData && ubigeoData.departamento) {
                deptSelect.value = ubigeoData.departamento;
                loadProvinciasForUbigeo(ubigeoData.departamento, ubigeoData.provincia, ubigeoData.distrito);
            }
        }
    }
  }

  function loadProvinciasForUbigeo(dept, selectedProv, selectedDist) {
    var provSelect = document.getElementById('provincia');
    if (!provSelect) return;
    
    if (document.getElementById('distrito')) {
        document.getElementById('distrito').disabled = false;
    }
    
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '/ubigeo/provincias?departamento=' + encodeURIComponent(dept), false);
    xhr.send('');
    
    if (xhr.status === 200) {
        var provData = JSON.parse(xhr.responseText);
        provSelect.innerHTML = '<option value="">Seleccionar</option>';
        provSelect.disabled = false;
        provData.forEach(function(prov) {
            var opt = document.createElement('option');
            opt.value = prov;
            opt.textContent = prov;
            provSelect.appendChild(opt);
        });
        
        if (selectedProv) {
            provSelect.value = selectedProv;
            loadDistritosForUbigeo(dept, selectedProv, selectedDist);
        }
    }
  }

  function loadDistritosForUbigeo(dept, prov, selectedDist) {
    var distSelect = document.getElementById('distrito');
    if (!distSelect) return;
    
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '/ubigeo/distritos?departamento=' + encodeURIComponent(dept) + '&provincia=' + encodeURIComponent(prov), false);
    xhr.send('');
    
    if (xhr.status === 200) {
        var distData = JSON.parse(xhr.responseText);
        distSelect.innerHTML = '<option value="">Seleccionar</option>';
        distSelect.disabled = false;
        
        var matched = false;
        distData.forEach(function(d) {
            var opt = document.createElement('option');
            opt.value = d.codigo;
            opt.textContent = d.distrito;
            opt.dataset.distrito = d.distrito;
            distSelect.appendChild(opt);
            
            if (d.distrito.toUpperCase() === selectedDist.toUpperCase()) {
                distSelect.value = d.codigo;
                matched = true;
            }
        });
        
        if (!matched && selectedDist) {
            distData.forEach(function(d) {
                if (d.codigo === selectedDist) {
                    distSelect.value = d.codigo;
                }
            });
        }
        
if (document.getElementById('ubigeo_codigo')) {
            document.getElementById('ubigeo_codigo').value = distSelect.value;
      }
    }
  }
  </script>
  
  @stack('scripts')

  @include('partials.sunat-alert-modal')
  @include('partials.certificado-vencimiento-modal')
</body>
</html>