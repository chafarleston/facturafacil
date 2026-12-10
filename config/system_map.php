<?php

/*
|--------------------------------------------------------------------------
| Mapa del sistema (página /system-map)
|--------------------------------------------------------------------------
| Datos curados: módulos, relaciones clave, flujos y glosario.
| El resto (rutas, clases, vistas) se obtiene dinámicamente del código.
*/

return [

    'modules' => [

        'pos' => [
            'name' => 'Ventas / POS',
            'description' => 'Punto de venta: carrito, pagos, comprobantes, impresión y envío a SUNAT.',
            'icon' => 'fa-cash-register',
            'color' => '#2563eb',
            'controllers' => ['PosController', 'InvoiceController', 'CustomerApiController'],
            'services' => ['GreenterService', 'SummaryService', 'InventoryService', 'PrintService', 'SunatQrService'],
            'models' => ['Invoice', 'InvoiceItem', 'Customer', 'Serie', 'SummaryDocument', 'SunatAlert'],
            'views' => ['pos', 'invoices', 'sunat-summaries'],
            'routes' => ['pos.index', 'pos.store', 'pos.success', 'pos.sunat', 'pos.print', 'pos.openDrawer', 'invoices.index', 'invoices.store', 'invoices.send'],
            'route_patterns' => ['pos.', 'pos/'],
            'connections' => [
                'PosController' => ['InventoryService', 'PrintService', 'GreenterService', 'Invoice', 'Customer', 'Serie', 'CashRegister'],
                'InvoiceController' => ['GreenterService', 'SummaryService', 'Invoice', 'Customer', 'Serie'],
                'GreenterService' => ['Invoice', 'SummaryDocument', 'SunatAlert'],
                'SummaryService' => ['Invoice', 'SummaryDocument', 'SunatAlert'],
            ],
        ],

        'restaurant' => [
            'name' => 'Restaurante / KDS',
            'description' => 'Mesas, pedidos, cocina/bar (KDS), lotes, cobro y división de cuenta.',
            'icon' => 'fa-utensils',
            'color' => '#16a34a',
            'controllers' => ['RestaurantController', 'FloorController', 'TableController', 'KioskSettingController', 'RestaurantSettingController', 'OrderHealthController'],
            'services' => ['KitchenBatchService', 'OrderNumberService', 'RestaurantOrderHealthService'],
            'models' => ['RestaurantOrder', 'RestaurantOrderItem', 'RestaurantTable', 'RestaurantKitchenBatch', 'Floor'],
            'views' => ['restaurant', 'kiosksettings', 'restaurantsettings', 'order-health'],
            'routes' => ['restaurant.index', 'restaurant.kioskOrders', 'restaurant.kioskCharge', 'restaurant.kioskSend', 'restaurant.kitchen', 'restaurant.kitchenOrders', 'restaurant.orders.items', 'restaurant.orders.sendToKitchen', 'restaurant.orders.charge', 'restaurant.orders.splitCharge', 'restaurant.orders.merge', 'restaurant.orders.cancel', 'restaurant.orders.printPrebill', 'restaurant.tables.open', 'restaurant.tables.lock', 'restaurant.tables.unlock', 'restaurant.kitchenHistory'],
            'route_patterns' => ['restaurant.', 'kiosk-', 'restaurant-settings.', 'order-health.'],
            'connections' => [
                'RestaurantController' => ['KitchenBatchService', 'OrderNumberService', 'InventoryService', 'Invoice', 'RestaurantOrder', 'RestaurantKitchenBatch', 'CashRegister'],
                'KitchenBatchService' => ['RestaurantKitchenBatch', 'RestaurantOrderItem', 'RestaurantOrder'],
                'OrderNumberService' => ['RestaurantOrder'],
            ],
        ],

        'cash' => [
            'name' => 'Caja',
            'description' => 'Apertura/cierre, precuadre, movimientos de caja y configuración de reportes.',
            'icon' => 'fa-cash-register',
            'color' => '#0891b2',
            'controllers' => ['CashRegisterController', 'CashMovementController', 'CashReportSettingController', 'PrecuadreSettingController'],
            'services' => [],
            'models' => ['CashRegister', 'CashMovement', 'CashReportSetting'],
            'views' => ['cashregisters', 'cashmovements', 'cashreportsettings'],
            'routes' => ['cashregisters.index', 'cashregisters.show', 'cashregisters.pdf', 'cashregisters.ticket', 'cashregisters.printCaja', 'cashregisters.printPrecuadre', 'cashregisters.open', 'cashregisters.close', 'cash-movements.index', 'cash-movements.store', 'cash-movements.destroy', 'cash-report-settings.edit', 'cash-report-settings.update'],
            'route_patterns' => ['cashregisters.', 'cashregister.', 'cash-movements.', 'cash-report-settings.', 'precuadre.'],
            'connections' => [
                'CashRegisterController' => ['CashRegister', 'CashMovement', 'PrintService'],
                'CashMovementController' => ['CashMovement', 'CashRegister'],
            ],
        ],

        'sunat' => [
            'name' => 'Facturación SUNAT',
            'description' => 'Facturas, boletas, notas, resúmenes diarios, CDR, alertas y padrón.',
            'icon' => 'fa-file-invoice',
            'color' => '#dc2626',
            'controllers' => ['SummaryController', 'SunatAlertController', 'SunatPadronController', 'SunatProductSearchController', 'SunatController'],
            'services' => ['GreenterService', 'SummaryService', 'SunatAlertService', 'SunatQrService', 'SunatPadronService', 'SunatPadronImporter', 'SunatCustomerStatusService'],
            'models' => ['Invoice', 'SummaryDocument', 'SunatAlert', 'SunatProduct'],
            'views' => ['invoices', 'sunat-summaries', 'sunat-padron'],
            'routes' => ['sunat-summaries.index', 'sunat-summaries.checkAll', 'sunat-summaries.check', 'sunat-summaries.sendDaily', 'sunat-summaries.retryPending', 'sunat-padron.index', 'sunat-padron.sync', 'sunat-alerts.resolve'],
            'route_patterns' => ['invoices.', 'documents.', 'sunat-', 'api.invoice.data'],
            'connections' => [
                'GreenterService' => ['Invoice', 'SummaryDocument', 'SunatAlert'],
                'SummaryService' => ['Invoice', 'SummaryDocument', 'SunatAlert'],
                'SunatAlertService' => ['SunatAlert'],
                'SunatCustomerStatusService' => ['Customer'],
            ],
        ],

        'products' => [
            'name' => 'Productos / Inventario',
            'description' => 'Productos, categorías, compuestos, stock, imágenes y reportes de inventario.',
            'icon' => 'fa-box-open',
            'color' => '#ea580c',
            'controllers' => ['ProductController', 'CategoryController', 'CatalogImageSettingController', 'AuxiliaryItemController'],
            'services' => ['InventoryService', 'ImageOptimizer', 'PlaceholderImageGenerator', 'WikimediaImageFetcher'],
            'models' => ['Product', 'Category', 'ProductComponent', 'InventoryMovement', 'AuxiliaryItem'],
            'views' => ['products', 'categories', 'catalogimages', 'auxiliary-items'],
            'routes' => ['products.index', 'products.create', 'products.store', 'products.edit', 'products.update', 'products.destroy', 'products.export', 'products.import.form', 'products.import.store', 'products.inventory.report', 'categories.index', 'catalog-images.edit', 'auxiliary-items.index'],
            'route_patterns' => ['products.', 'categories.', 'catalog-images.', 'auxiliary-items.'],
            'connections' => [
                'ProductController' => ['Product', 'Category', 'ProductComponent', 'InventoryService'],
                'CategoryController' => ['Category', 'Product'],
                'InventoryService' => ['Product', 'InventoryMovement'],
            ],
        ],

        'purchases' => [
            'name' => 'Compras / Proveedores',
            'description' => 'Compras, proveedores y salidas de stock (consumo interno).',
            'icon' => 'fa-truck',
            'color' => '#7c3aed',
            'controllers' => ['PurchaseController', 'SupplierController', 'StockOutputController'],
            'services' => ['InventoryService'],
            'models' => ['Purchase', 'PurchaseItem', 'Supplier', 'StockOutput', 'StockOutputItem'],
            'views' => ['purchases', 'suppliers', 'stock-outputs'],
            'routes' => ['purchases.index', 'purchases.create', 'purchases.store', 'purchases.destroy', 'suppliers.index', 'suppliers.create', 'suppliers.store', 'stock-outputs.index', 'stock-outputs.create', 'stock-outputs.store'],
            'route_patterns' => ['purchases.', 'suppliers.', 'stock-outputs.'],
            'connections' => [
                'PurchaseController' => ['Purchase', 'PurchaseItem', 'InventoryService'],
                'StockOutputController' => ['StockOutput', 'StockOutputItem', 'InventoryService'],
            ],
        ],

        'preventas' => [
            'name' => 'Preventas',
            'description' => 'Cotizaciones, contratos, pedidos y soporte técnico; conversión a pedido y comprobante.',
            'icon' => 'fa-file-signature',
            'color' => '#0d9488',
            'controllers' => ['PreventaController'],
            'services' => ['PreventaNumberService'],
            'models' => ['Preventa', 'PreventaItem'],
            'views' => ['preventas'],
            'routes' => ['preventas.index', 'preventas.create', 'preventas.store', 'preventas.convert', 'preventas.invoice', 'preventas.print'],
            'route_patterns' => ['preventas.'],
            'connections' => [
                'PreventaController' => ['Preventa', 'PreventaItem', 'PreventaNumberService', 'Invoice'],
                'PreventaNumberService' => ['Preventa'],
            ],
        ],

        'customers' => [
            'name' => 'Clientes',
            'description' => 'Clientes, búsqueda rápida, Decolecta y estado SUNAT.',
            'icon' => 'fa-users',
            'color' => '#db2777',
            'controllers' => ['CustomerController', 'CustomerApiController', 'DecolectaController'],
            'services' => ['SunatCustomerStatusService'],
            'models' => ['Customer'],
            'views' => ['customers'],
            'routes' => ['customers.index', 'customers.create', 'customers.store', 'customers.search', 'customers.quickStore', 'decolecta.search'],
            'route_patterns' => ['customers.', 'decolecta.'],
            'connections' => [
                'CustomerController' => ['Customer', 'SunatCustomerStatusService'],
                'CustomerApiController' => ['Customer'],
                'SunatCustomerStatusService' => ['Customer'],
            ],
        ],

        'attendance' => [
            'name' => 'Asistencia / Personal',
            'description' => 'Marcación por DNI/cámara, horarios, tardanzas, reportes y control de personal.',
            'icon' => 'fa-user-clock',
            'color' => '#4f46e5',
            'controllers' => ['AttendanceController', 'AttendanceReportController', 'AttendanceRuleController', 'EmployeeController', 'ScheduleController'],
            'services' => ['AttendanceService'],
            'models' => ['Personal', 'Schedule', 'Attendance', 'AttendanceLog', 'AttendanceSetting', 'AttendanceDiscountRule'],
            'views' => ['attendance', 'attendance_rules', 'personal', 'schedules'],
            'routes' => ['attendance.markView', 'attendance.mark', 'attendance.logs', 'attendance.reports', 'attendance.reports.pdf', 'attendance.reports.excel', 'personal.index', 'schedules.index', 'attendance-rules.index', 'attendance-rules.update'],
            'route_patterns' => ['attendance', 'personal.', 'schedules.', 'marcar'],
            'connections' => [
                'AttendanceController' => ['AttendanceService', 'Personal', 'Attendance', 'AttendanceLog'],
                'AttendanceService' => ['Personal', 'Attendance', 'AttendanceSetting', 'AttendanceDiscountRule'],
            ],
        ],

        'website' => [
            'name' => 'Web / Kiosko',
            'description' => 'Página web pública, plantillas/layouts, autopedido, menú virtual y precuenta virtual.',
            'icon' => 'fa-globe',
            'color' => '#0284c7',
            'controllers' => ['WebsiteController', 'AutoPedidoController', 'VirtualMenuController', 'VirtualPrebillController', 'ThemeController'],
            'services' => ['WebBrandingService', 'VirtualMenuDataService', 'VirtualPrebillQrService', 'ColorContrastService'],
            'models' => ['Setting', 'Company', 'Product', 'Category'],
            'views' => ['website', 'virtualmenu', 'virtualprebill', 'autopedido'],
            'routes' => ['website.edit', 'website.update', 'website.toggle', 'virtual-prebill.index', 'virtual-menu.index', 'autopedido.index', 'autopedido.confirm'],
            'route_patterns' => ['website.', 'menu-virtual.', 'virtual-', 'autopedido.', 'theme.', 'home'],
            'connections' => [
                'WebsiteController' => ['Setting', 'Company', 'WebBrandingService', 'VirtualMenuDataService'],
                'AutoPedidoController' => ['Setting', 'Product', 'RestaurantOrder', 'OrderNumberService'],
                'VirtualPrebillController' => ['RestaurantTable', 'RestaurantOrder', 'Setting'],
            ],
        ],

        'config' => [
            'name' => 'Configuración / Seguridad',
            'description' => 'Empresa, usuarios, roles, permisos, series, backup, bloqueo y login.',
            'icon' => 'fa-shield-halved',
            'color' => '#475569',
            'controllers' => ['CompanyController', 'UserController', 'RoleController', 'PermissionController', 'SerieController', 'BackupController', 'SystemLockController', 'ProfileController', 'AuthenticatedSessionController', 'LogoutController'],
            'services' => [],
            'models' => ['Company', 'User', 'Role', 'Permission', 'Serie', 'Setting'],
            'views' => ['companies', 'series', 'profile', 'backup', 'auth'],
            'routes' => ['companies.index', 'companies.create', 'companies.store', 'companies.certificate', 'companies.setMain', 'users.index', 'roles.index', 'permissions.index', 'series.index', 'backup.index', 'profile.edit', 'system-lock.toggle', 'login', 'logout', 'dashboard'],
            'route_patterns' => ['companies.', 'users.', 'roles.', 'permissions.', 'series.', 'backup.', 'system-lock.', 'profile.', 'login', 'logout', 'password.', 'register', 'verification.', 'confirm-password', 'dashboard'],
            'connections' => [
                'CompanyController' => ['Company', 'Serie'],
                'UserController' => ['User', 'Role'],
                'RoleController' => ['Role', 'Permission'],
                'AuthenticatedSessionController' => ['User'],
            ],
        ],

        'printing' => [
            'name' => 'Impresión',
            'description' => 'Impresoras, cola de impresión, tickets ESC/POS y print-server Node.',
            'icon' => 'fa-print',
            'color' => '#334155',
            'controllers' => ['PrinterController'],
            'services' => ['PrintService', 'PrintServerService', 'PlainTextTicket'],
            'models' => ['Printer', 'PrintJob'],
            'views' => ['admin'],
            'routes' => ['printers.index', 'printers.queue', 'printers.update', 'printers.detect', 'printers.detect.post'],
            'route_patterns' => ['printers.'],
            'connections' => [
                'PrintService' => ['PrintJob', 'Printer', 'PrintServerService', 'PlainTextTicket'],
                'PrintServerService' => ['Printer', 'PrintJob'],
            ],
        ],

        'otros' => [
            'name' => 'Otros / Soporte',
            'description' => 'Elementos auxiliares y clases no asignadas a un módulo principal.',
            'icon' => 'fa-cubes',
            'color' => '#64748b',
            'controllers' => [],
            'services' => [],
            'models' => [],
            'views' => [],
            'routes' => [],
            'route_patterns' => [],
            'connections' => [],
        ],
    ],

    'flows' => [
        'pos-factura' => [
            'name' => 'Venta POS → Factura SUNAT',
            'description' => 'El cajero cobra en el POS; se descuenta stock, se imprime el ticket y la factura se envía a SUNAT de inmediato.',
            'steps' => [
                ['node' => 'route:pos.store', 'label' => 'POST /pos', 'description' => 'El cajero confirma el carrito y los pagos.'],
                ['node' => 'controller:PosController', 'label' => 'PosController@store', 'description' => 'Valida pagos, crea el comprobante y actualiza la caja.'],
                ['node' => 'model:Customer', 'label' => 'Customer', 'description' => 'Cliente/receptor del comprobante.'],
                ['node' => 'model:Invoice', 'label' => 'Invoice', 'description' => 'Se registra la factura con su serie y correlativo.'],
                ['node' => 'service:InventoryService', 'label' => 'InventoryService', 'description' => 'Descuenta stock y registra movimientos.'],
                ['node' => 'service:PrintService', 'label' => 'PrintService', 'description' => 'Envía el ticket a la impresora de caja.'],
                ['node' => 'service:GreenterService', 'label' => 'GreenterService', 'description' => 'Firma el XML y envía la factura a SUNAT.'],
                ['node' => 'module:sunat', 'label' => 'SUNAT', 'description' => 'SUNAT valida y devuelve CDR/estado.'],
                ['node' => 'view:pos', 'label' => 'Pantalla de éxito', 'description' => 'Se muestra el resultado y el vuelto.'],
            ],
        ],
        'pos-boleta' => [
            'name' => 'Venta POS → Boleta (Resumen Diario)',
            'description' => 'La boleta no se envía al instante: se agrupa en el Resumen Diario de la mañana siguiente.',
            'steps' => [
                ['node' => 'route:pos.store', 'label' => 'POST /pos', 'description' => 'Venta con boleta.'],
                ['node' => 'controller:PosController', 'label' => 'PosController@store', 'description' => 'Crea la boleta en estado PENDIENTE.'],
                ['node' => 'model:Invoice', 'label' => 'Invoice (03)', 'description' => 'Boleta pendiente de envío.'],
                ['node' => 'service:InventoryService', 'label' => 'InventoryService', 'description' => 'Descuenta stock.'],
                ['node' => 'service:PrintService', 'label' => 'PrintService', 'description' => 'Imprime el ticket.'],
                ['node' => 'service:SummaryService', 'label' => 'SummaryService', 'description' => 'Agrupa las boletas y envía el Resumen Diario.'],
                ['node' => 'module:sunat', 'label' => 'SUNAT', 'description' => 'Valida el resumen y devuelve el ticket/CDR.'],
            ],
        ],
        'restaurant-kitchen' => [
            'name' => 'Pedido de mesa → Cocina/KDS',
            'description' => 'El mozo envía el pedido; se crea un lote por estación y el KDS lo muestra.',
            'steps' => [
                ['node' => 'route:restaurant.orders.sendToKitchen', 'label' => 'POST send-to-kitchen', 'description' => 'El mozo envía los ítems pendientes.'],
                ['node' => 'controller:RestaurantController', 'label' => 'RestaurantController@sendToKitchen', 'description' => 'Agrupa ítems por destino (cocina/bar).'],
                ['node' => 'service:KitchenBatchService', 'label' => 'KitchenBatchService', 'description' => 'Crea los lotes de cocina/bar.'],
                ['node' => 'model:RestaurantKitchenBatch', 'label' => 'RestaurantKitchenBatch', 'description' => 'Lote con estado PENDING/PREPARING/DELIVERED.'],
                ['node' => 'view:restaurant', 'label' => 'KDS', 'description' => 'El KDS muestra el lote y permite preparar/entregar.'],
            ],
        ],
        'restaurant-charge' => [
            'name' => 'Cobro de mesa → Comprobante',
            'description' => 'Al cobrar se envían los pendientes a cocina, se descuenta stock y se genera el comprobante.',
            'steps' => [
                ['node' => 'route:restaurant.orders.charge', 'label' => 'POST charge', 'description' => 'El cajero cobra la mesa.'],
                ['node' => 'controller:RestaurantController', 'label' => 'RestaurantController@chargeOrder', 'description' => 'Orquesta cocina, caja, stock y comprobante.'],
                ['node' => 'service:KitchenBatchService', 'label' => 'KitchenBatchService', 'description' => 'Envía a cocina los ítems pendientes.'],
                ['node' => 'service:InventoryService', 'label' => 'InventoryService', 'description' => 'Descuenta stock.'],
                ['node' => 'model:Invoice', 'label' => 'Invoice', 'description' => 'Genera factura/boleta/nota de venta.'],
                ['node' => 'service:GreenterService', 'label' => 'GreenterService', 'description' => 'Envía la factura a SUNAT (si aplica).'],
                ['node' => 'model:CashRegister', 'label' => 'CashRegister', 'description' => 'Actualiza los totales de la caja.'],
                ['node' => 'view:restaurant', 'label' => 'Mesa liberada', 'description' => 'La mesa vuelve a AVAILABLE.'],
            ],
        ],
        'sunat-boleta' => [
            'name' => 'Resumen Diario de boletas',
            'description' => 'El scheduler agrupa las boletas pendientes por fecha y las envía a SUNAT.',
            'steps' => [
                ['node' => 'model:Invoice', 'label' => 'Boletas PENDIENTE', 'description' => 'Boletas del día anterior.'],
                ['node' => 'service:SummaryService', 'label' => 'SummaryService', 'description' => 'Construye el resumen y lo envía.'],
                ['node' => 'module:sunat', 'label' => 'SUNAT', 'description' => 'Devuelve ticket para consultar estado.'],
                ['node' => 'model:SummaryDocument', 'label' => 'SummaryDocument', 'description' => 'Guarda ticket, correlativo y estado.'],
            ],
        ],
        'purchase' => [
            'name' => 'Compra → Ingreso de inventario',
            'description' => 'Se registra la compra y se incrementa el stock de los productos.',
            'steps' => [
                ['node' => 'route:purchases.store', 'label' => 'POST /purchases', 'description' => 'Se registra la compra.'],
                ['node' => 'controller:PurchaseController', 'label' => 'PurchaseController@store', 'description' => 'Crea la compra y sus ítems.'],
                ['node' => 'model:Purchase', 'label' => 'Purchase', 'description' => 'Cabecera de la compra.'],
                ['node' => 'model:PurchaseItem', 'label' => 'PurchaseItem', 'description' => 'Productos y cantidades.'],
                ['node' => 'service:InventoryService', 'label' => 'InventoryService', 'description' => 'Incrementa stock y registra movimiento.'],
                ['node' => 'model:InventoryMovement', 'label' => 'InventoryMovement', 'description' => 'Historial del movimiento.'],
            ],
        ],
        'login' => [
            'name' => 'Login y redirección por rol',
            'description' => 'El usuario inicia sesión y el sistema lo redirige según su rol.',
            'steps' => [
                ['node' => 'route:login', 'label' => 'GET/POST /login', 'description' => 'Formulario de acceso.'],
                ['node' => 'controller:AuthenticatedSessionController', 'label' => 'AuthenticatedSessionController', 'description' => 'Valida credenciales.'],
                ['node' => 'model:User', 'label' => 'User', 'description' => 'Usuario autenticado.'],
                ['node' => 'view:auth', 'label' => 'Vista de login', 'description' => 'Formulario de acceso.'],
                ['node' => 'route:dashboard', 'label' => 'Dashboard o /restaurant', 'description' => 'Redirección según rol (mozo → restaurante).'],
            ],
        ],
    ],

    'glossary' => [
        ['term' => 'Ruta', 'definition' => 'URL + método HTTP que Laravel mapea a una acción (controlador o closure).'],
        ['term' => 'Middleware', 'definition' => 'Filtro que se ejecuta antes/después de la petición (auth, admin, bloqueo, acceso a restaurante).'],
        ['term' => 'Controlador', 'definition' => 'Clase que recibe la petición, valida, coordina servicios y devuelve una vista o JSON.'],
        ['term' => 'Servicio', 'definition' => 'Clase con lógica de negocio reutilizable (stock, SUNAT, impresión, KDS, asistencia).'],
        ['term' => 'Modelo', 'definition' => 'Representación de una tabla/entidad (Invoice, Product, RestaurantOrder) con relaciones.'],
        ['term' => 'Objeto', 'definition' => 'Instancia de una clase; en Laravel se suele obtener con inyección de dependencias o app().'],
        ['term' => 'Método', 'definition' => 'Función definida dentro de una clase; recibe datos y ejecuta una acción.'],
        ['term' => 'Vista', 'definition' => 'Plantilla Blade que genera el HTML (o PDF/ticket) que ve el usuario.'],
        ['term' => 'Comando Artisan', 'definition' => 'Tarea de consola programada o manual (resumen diario, reintentos, impresión, padrón).'],
        ['term' => 'Evento/Flujo', 'definition' => 'Secuencia de pasos que recorre una petición: ruta → controlador → servicio → modelo → vista.'],
    ],
];
