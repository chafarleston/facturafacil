<?php

use App\Http\Controllers\BackupController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\SystemLockController;
use App\Http\Controllers\SystemMapController;
use App\Http\Controllers\PrecuadreSettingController;
use App\Http\Controllers\SunatAlertController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CostaRicaInvoiceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductLabelController;
use App\Http\Controllers\ProductLabelTemplateController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\SerieController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StockOutputController;
use App\Http\Controllers\CashRegisterController;
use App\Http\Controllers\CustomerApiController;
use App\Http\Controllers\DecolectaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PreventaController;
use App\Http\Controllers\SunatPadronController;
use App\Http\Controllers\ThemeController;
use App\Http\Controllers\WebsiteController;
use App\Http\Controllers\SocialPreviewController;
use App\Http\Controllers\UbigeoController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\AttendanceRuleController;
use App\Http\Controllers\AttendanceReportController;
use App\Http\Controllers\Restaurant\RestaurantController;
use App\Http\Controllers\Restaurant\FloorController;
use App\Http\Controllers\Restaurant\TableController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebsiteController::class, 'index'])->name('home');

// Imagen de vista previa para enlaces compartidos (Open Graph / WhatsApp).
Route::get('/og-image/{type}.jpg', [SocialPreviewController::class, 'image'])
    ->where('type', 'home|default|menu|autopedido|precuenta')
    ->name('social-preview.image');
Route::get('/og-image/{type?}', [SocialPreviewController::class, 'image'])
    ->where('type', 'home|default|menu|autopedido|precuenta')
    ->name('social-preview.image.legacy');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth'])->name('dashboard');
Route::post('/theme', [ThemeController::class, 'change'])->name('theme.change')->middleware('auth');

// Endpoint interno para forward_auth de nginx -> backend Rust (solo loopback o token).
Route::get('/internal/auth-check', [\App\Http\Controllers\Internal\AuthCheckController::class, 'check']);

// Rutas públicas
Route::get('/ubigeo/departamentos', [UbigeoController::class, 'getDepartamentos']);
Route::get('/ubigeo/provincias', [UbigeoController::class, 'getProvincias']);
Route::get('/ubigeo/distritos', [UbigeoController::class, 'getDistritos']);
Route::get('/ubigeo/by-codigo', [UbigeoController::class, 'getByUbigeo']);
Route::get('/decolecta/search', [DecolectaController::class, 'search'])->name('decolecta.search');
Route::get('/auxiliary-items/list', [\App\Http\Controllers\AuxiliaryItemController::class, 'list'])->name('auxiliary-items.list');
Route::get('/autopedido', [\App\Http\Controllers\AutoPedidoController::class, 'index'])->name('autopedido.index');
Route::post('/autopedido/confirm', [\App\Http\Controllers\AutoPedidoController::class, 'confirmOrder'])->name('autopedido.confirm');
Route::get('/autopedido/success/{orderId}', [\App\Http\Controllers\AutoPedidoController::class, 'success'])->name('autopedido.success');

// Marcador de asistencia (kiosco, sin login)
Route::get('/marcar', [AttendanceController::class, 'markView'])->name('attendance.markView');
Route::post('/marcar', [AttendanceController::class, 'mark'])->name('attendance.mark');

Route::middleware(['auth', \App\Http\Middleware\RestaurantAccess::class])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Bloqueo/desbloqueo del sistema (solo el usuario propietario)
    Route::post('/system-lock/toggle', [SystemLockController::class, 'toggle'])->name('system-lock.toggle');

    // Alertas de facturación SUNAT (admin y cajero)
    Route::post('/sunat-alerts/{sunatAlert}/resolve', [SunatAlertController::class, 'resolve'])->name('sunat-alerts.resolve');

    // Admin-only resources
    Route::middleware(['admin'])->group(function () {
        Route::get('/backup', [BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup/run', [BackupController::class, 'run'])->name('backup.run');
        Route::post('/backup/restore', [BackupController::class, 'restore'])->name('backup.restore');
        Route::resource('companies', CompanyController::class);
        Route::post('/companies/{company}/demo-config', [CompanyController::class, 'applyDemoConfig'])->name('companies.demoConfig');
        Route::post('/companies/{company}/certificate', [CompanyController::class, 'updateCertificate'])->name('companies.certificate');
        Route::post('/companies/{company}/set-main', [CompanyController::class, 'setMain'])->name('companies.setMain');
        Route::get('/catalog-images', [\App\Http\Controllers\CatalogImageSettingController::class, 'edit'])->name('catalog-images.edit');
        Route::post('/catalog-images', [\App\Http\Controllers\CatalogImageSettingController::class, 'update'])->name('catalog-images.update');
        Route::post('/website/toggle', [WebsiteController::class, 'toggle'])->name('website.toggle');
        Route::get('/website-settings', [WebsiteController::class, 'edit'])->name('website.edit');
        Route::post('/website-settings', [WebsiteController::class, 'update'])->name('website.update');
        Route::get('/system-map', [SystemMapController::class, 'index'])->name('system-map.index');
        Route::resource('customers', CustomerController::class)->parameters(['customers' => 'customer']);
        Route::resource('preventas', PreventaController::class);
        Route::post('/preventas/{preventa}/convert', [PreventaController::class, 'convertToOrder'])->name('preventas.convert');
        Route::post('/preventas/{preventa}/invoice', [PreventaController::class, 'generateInvoice'])->name('preventas.invoice');
        Route::get('/preventas/{preventa}/print', [PreventaController::class, 'printPdf'])->name('preventas.print');
        Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');
        Route::get('/products/import', [ProductController::class, 'importForm'])->name('products.import.form');
        Route::post('/products/import', [ProductController::class, 'importStore'])->name('products.import.store');
        Route::post('/products/import-preview', [ProductController::class, 'previewImport'])->name('products.import.preview');
        Route::get('/products/import/template', [ProductController::class, 'downloadTemplate'])->name('products.import.template');
        Route::get('/products/inventory-report', [ProductController::class, 'inventoryReport'])->name('products.inventory.report');
        Route::get('/products/inventory-report/excel', [ProductController::class, 'inventoryReportExcel'])->name('products.inventory.report.excel');
        Route::get('/products/inventory-report/pdf', [ProductController::class, 'inventoryReportPdf'])->name('products.inventory.report.pdf');
        // Generación de etiquetas de productos (descripción, precio y código de barras).
        Route::get('/products/labels', [ProductLabelController::class, 'index'])->name('products.labels.index');
        Route::post('/products/labels/pdf', [ProductLabelController::class, 'pdf'])->name('products.labels.pdf');
        Route::post('/products/labels/templates', [ProductLabelTemplateController::class, 'store'])->name('products.labels.templates.store');
        Route::put('/products/labels/templates/{productLabelTemplate}', [ProductLabelTemplateController::class, 'update'])->name('products.labels.templates.update');
        Route::delete('/products/labels/templates/{productLabelTemplate}', [ProductLabelTemplateController::class, 'destroy'])->name('products.labels.templates.destroy');
        Route::post('/products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
        Route::resource('products', ProductController::class);
        Route::get('/products/composite/create', [ProductController::class, 'createComposite'])->name('products.composite.create');
        Route::post('/products/composite/store', [ProductController::class, 'storeComposite'])->name('products.composite.store');
        Route::get('/products/{product}/composite/edit', [ProductController::class, 'editComposite'])->name('products.composite.edit');
        Route::put('/products/{product}/composite/update', [ProductController::class, 'updateComposite'])->name('products.composite.update');
        Route::resource('categories', CategoryController::class);
        Route::resource('suppliers', SupplierController::class);
        Route::resource('purchases', PurchaseController::class)->except(['edit', 'update']);
        Route::get('/purchases/{purchase}/print/a4', [\App\Http\Controllers\PurchaseController::class, 'printA4'])->name('purchases.print.a4');
        Route::get('/purchases/{purchase}/print/ticket', [\App\Http\Controllers\PurchaseController::class, 'printTicket'])->name('purchases.print.ticket');
        Route::resource('stock-outputs', StockOutputController::class);
        Route::get('/stock-outputs/{stock_output}/print/a4', [\App\Http\Controllers\StockOutputController::class, 'printA4'])->name('stock-outputs.print.a4');
        Route::get('/stock-outputs/{stock_output}/print/ticket', [\App\Http\Controllers\StockOutputController::class, 'printTicket'])->name('stock-outputs.print.ticket');
        Route::resource('series', SerieController::class)->parameters(['series' => 'serie']);
        Route::resource('users', \App\Http\Controllers\UserController::class);
        Route::resource('roles', \App\Http\Controllers\RoleController::class);
        Route::resource('permissions', \App\Http\Controllers\PermissionController::class);
        Route::resource('auxiliary-items', \App\Http\Controllers\AuxiliaryItemController::class);
        Route::get('/sunat-padron', [SunatPadronController::class, 'index'])->name('sunat-padron.index');
        Route::get('/sunat-padron/status', [SunatPadronController::class, 'status'])->name('sunat-padron.status');
        Route::get('/sunat-padron/download', [SunatPadronController::class, 'downloadInfo'])->name('sunat-padron.download.info');
        Route::post('/sunat-padron/download', [SunatPadronController::class, 'download'])->name('sunat-padron.download');
        Route::post('/sunat-padron/sync-customers', [SunatPadronController::class, 'syncCustomers'])->name('sunat-padron.sync');
        Route::post('/companies/download-padron', [SunatPadronController::class, 'downloadPadron'])->name('sunat.padron.download');
        Route::get('/printers/detect', [\App\Http\Controllers\Admin\PrinterController::class, 'detect'])->name('printers.detect');
        Route::post('/printers/detect', [\App\Http\Controllers\Admin\PrinterController::class, 'detect'])->name('printers.detect.post');
        Route::get('/printers', [\App\Http\Controllers\Admin\PrinterController::class, 'index'])->name('printers.index');
        Route::get('/printers/queue', [\App\Http\Controllers\Admin\PrinterController::class, 'queue'])->name('printers.queue');
        Route::post('/printers/queue/{printJob}/retry', [\App\Http\Controllers\Admin\PrinterController::class, 'retry'])->name('printers.queue.retry');
        Route::delete('/printers/queue/{printJob}', [\App\Http\Controllers\Admin\PrinterController::class, 'destroy'])->name('printers.queue.destroy');
        Route::put('/printers/{printer}', [\App\Http\Controllers\Admin\PrinterController::class, 'update'])->name('printers.update');

        // Asistencia / Control de personal
        Route::resource('personal', EmployeeController::class)->except(['show'])->parameters(['personal' => 'personal']);
        Route::post('/personal/{personal}/toggle-suspension', [EmployeeController::class, 'toggleSuspension'])->name('personal.toggleSuspension');
        Route::resource('schedules', ScheduleController::class)->except(['show'])->parameters(['schedules' => 'schedule']);
        Route::get('/attendance-rules', [AttendanceRuleController::class, 'index'])->name('attendance-rules.index');
        Route::post('/attendance-rules', [AttendanceRuleController::class, 'update'])->name('attendance-rules.update');
        Route::get('/attendance/logs', [AttendanceController::class, 'logs'])->name('attendance.logs');
        Route::delete('/attendance/logs/{attendanceLog}', [AttendanceController::class, 'destroyLog'])->name('attendance.logs.destroy');
        Route::get('/attendance/reports', [AttendanceReportController::class, 'index'])->name('attendance.reports');
        Route::get('/attendance/reports/pdf', [AttendanceReportController::class, 'exportPdf'])->name('attendance.reports.pdf');
        Route::get('/attendance/reports/excel', [AttendanceReportController::class, 'exportExcel'])->name('attendance.reports.excel');
    });

// Caja: accesible por permisos (view_cashregisters / open_cashregister / close_cashregister)
Route::get('/cashregisters/sales-report', [CashRegisterController::class, 'salesReport'])->name('cashregisters.salesReport');
Route::get('/cashregisters/sales-report/pdf', [CashRegisterController::class, 'salesReportPdf'])->name('cashregisters.salesReport.pdf');
Route::get('/cashregisters/sales-report/excel', [CashRegisterController::class, 'salesReportExcel'])->name('cashregisters.salesReport.excel');
Route::resource('cashregisters', CashRegisterController::class)->only(['index', 'show']);
Route::get('/cashregisters/{cashregister}/pdf', [CashRegisterController::class, 'pdf'])->name('cashregisters.pdf');
Route::get('/cashregisters/{cashregister}/ticket', [CashRegisterController::class, 'ticketPdf'])->name('cashregisters.ticket');
Route::post('/cashregisters/{cashregister}/print-caja', [CashRegisterController::class, 'printCaja'])->name('cashregisters.printCaja');
Route::post('/cashregisters/{cashregister}/print-precuadre', [CashRegisterController::class, 'printPrecuadre'])->name('cashregisters.printPrecuadre');
Route::post('/cashregister/open', [CashRegisterController::class, 'open'])->name('cashregisters.open');
Route::post('/cashregister/close', [CashRegisterController::class, 'close'])->name('cashregisters.close');

// Ingresos y Gastos (requiere caja abierta)
Route::get('/cash-movements', [\App\Http\Controllers\CashMovementController::class, 'index'])->name('cash-movements.index');
Route::post('/cash-movements', [\App\Http\Controllers\CashMovementController::class, 'store'])->name('cash-movements.store');
Route::delete('/cash-movements/{cashMovement}', [\App\Http\Controllers\CashMovementController::class, 'destroy'])->name('cash-movements.destroy');

// Configuración de reporte de caja
Route::get('/cash-report-settings', [\App\Http\Controllers\CashReportSettingController::class, 'edit'])->name('cash-report-settings.edit');
Route::post('/cash-report-settings', [\App\Http\Controllers\CashReportSettingController::class, 'update'])->name('cash-report-settings.update');
Route::post('/precuadre/toggle', [PrecuadreSettingController::class, 'toggle'])->name('precuadre.toggle');
    
    // Facturación electrónica de Costa Rica (Hacienda v4.4, microservicio Node)
    Route::post('/costa-rica/preparar', [CostaRicaInvoiceController::class, 'preparar'])->name('costa-rica.preparar');
    Route::post('/costa-rica/emitir', [CostaRicaInvoiceController::class, 'emitir'])->name('costa-rica.emitir');
    Route::post('/invoices/{invoice}/costa-rica', [CostaRicaInvoiceController::class, 'emitirInvoice'])->name('invoices.costaRica.emitir');
    Route::post('/invoices/{invoice}/costa-rica/estado', [CostaRicaInvoiceController::class, 'estado'])->name('invoices.costaRica.estado');

    Route::get('/invoices/{invoice}/send', [InvoiceController::class, 'sendToSunat'])->name('invoices.send');
    Route::get('/invoices/nv', [InvoiceController::class, 'nvIndex'])->name('invoices.nv');
    Route::get('/invoices/{invoice}/print/nv/a4', [InvoiceController::class, 'printNvA4'])->name('invoices.print_nv_a4');
    Route::get('/invoices/{invoice}/print/nv/ticket', [InvoiceController::class, 'printNvTicket'])->name('invoices.print_nv_ticket');
    Route::get('/sunat-products/search', [\App\Http\Controllers\SunatProductSearchController::class, 'search'])->name('sunat-products.search');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'generatePdf'])->name('invoices.pdf');
    Route::get('/invoices/{invoice}/ticket', [InvoiceController::class, 'generateTicketPdf'])->name('invoices.ticket');
    Route::get('/invoices/{invoice}/xml', [InvoiceController::class, 'downloadXml'])->name('invoices.downloadXml');
    Route::get('/invoices/{invoice}/cdr', [InvoiceController::class, 'downloadCdr'])->name('invoices.downloadCdr');
    Route::get('/invoices/{invoice}/credit-note', [InvoiceController::class, 'creditNoteForm'])->name('invoices.creditNoteForm');
    Route::post('/invoices/{invoice}/credit-note', [InvoiceController::class, 'sendCreditNote'])->name('invoices.sendCreditNote');
    Route::get('/invoices/{invoice}/debit-note', [InvoiceController::class, 'debitNoteForm'])->name('invoices.debitNoteForm');
    Route::post('/invoices/{invoice}/debit-note', [InvoiceController::class, 'sendDebitNote'])->name('invoices.sendDebitNote');
    Route::resource('invoices', InvoiceController::class)->only(['index', 'show', 'create', 'store', 'destroy']);
    Route::get('/invoices/{invoice}/generate-despatch', [\App\Http\Controllers\DocumentController::class, 'createFromInvoice'])->name('invoices.generateDespatch');
    Route::get('/sunat-summaries', [\App\Http\Controllers\SummaryController::class, 'index'])->name('sunat-summaries.index');
    Route::post('/sunat-summaries/check-all', [\App\Http\Controllers\SummaryController::class, 'checkAllPending'])->name('sunat-summaries.checkAll');
    Route::get('/sunat-summaries/{summary}/cdr', [\App\Http\Controllers\SummaryController::class, 'downloadCdr'])->name('sunat-summaries.cdr');
    Route::post('/sunat-summaries/{summary}/check', [\App\Http\Controllers\SummaryController::class, 'checkStatus'])->name('sunat-summaries.check');
    Route::post('/sunat-summaries/send-daily', [\App\Http\Controllers\SummaryController::class, 'sendDaily'])->name('sunat-summaries.sendDaily');
    Route::post('/sunat-summaries/retry-pending', [\App\Http\Controllers\SummaryController::class, 'retryPending'])->name('sunat-summaries.retryPending');
    Route::get('/documents/{tipo}', [\App\Http\Controllers\DocumentController::class, 'index'])->name('documents.index');
    Route::get('/documents/{tipo}/create', [\App\Http\Controllers\DocumentController::class, 'create'])->name('documents.create');
    Route::post('/documents/{tipo}', [\App\Http\Controllers\DocumentController::class, 'store'])->name('documents.store');
    Route::get('/documents/{tipo}/{document}', [\App\Http\Controllers\DocumentController::class, 'show'])->name('documents.show');
    Route::get('/documents/{tipo}/{document}/cdr', [\App\Http\Controllers\DocumentController::class, 'downloadCdr'])->name('documents.cdr');
    Route::post('/documents/{tipo}/{document}/send', [\App\Http\Controllers\DocumentController::class, 'send'])->name('documents.send');
    Route::get('/api/invoice-data/{id}', [\App\Http\Controllers\DocumentController::class, 'getInvoiceData'])->name('api.invoice.data');
    
Route::get('/customers/search', [CustomerApiController::class, 'search'])->name('customers.search');
    Route::post('/customers/quick-store', [CustomerApiController::class, 'quickStore'])->name('customers.quickStore');
    
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
    Route::get('/pos/success/{id}', [PosController::class, 'success'])->name('pos.success');
    Route::post('/pos/sunat/{id}', [PosController::class, 'sendToSunat'])->name('pos.sunat');
    Route::get('/pos/print/{id}/{format}', [PosController::class, 'printInvoice'])->name('pos.print');
    Route::post('/pos/open-drawer', [PosController::class, 'openDrawer'])->name('pos.openDrawer');

    // Configuración del Punto de Venta
    Route::get('/pos-settings', [\App\Http\Controllers\PosSettingController::class, 'edit'])->name('pos-settings.edit');
    Route::post('/pos-settings', [\App\Http\Controllers\PosSettingController::class, 'update'])->name('pos-settings.update');

    // Restaurant Routes
    Route::get('/restaurant', [RestaurantController::class, 'index'])->name('restaurant.index');
    Route::get('/restaurant/customers', [RestaurantController::class, 'customers'])->name('restaurant.customers');
    Route::get('/restaurant/kiosk-orders', [RestaurantController::class, 'kioskOrders'])->name('restaurant.kioskOrders');
    Route::post('/restaurant/kiosk-charge/{orderId}', [RestaurantController::class, 'chargeKioskOrder'])->name('restaurant.kioskCharge');
    Route::post('/restaurant/kiosk-send/{orderId}', [RestaurantController::class, 'kioskSendToKitchen'])->name('restaurant.kioskSend');

    // Configuración del Kiosko (mesa, imágenes y modo solo categorías)
    Route::get('/kiosk-settings', [\App\Http\Controllers\KioskSettingController::class, 'edit'])->name('kiosk-settings.edit');
    Route::post('/kiosk-settings', [\App\Http\Controllers\KioskSettingController::class, 'update'])->name('kiosk-settings.update');

    Route::get('/restaurant/mode', [RestaurantController::class, 'modeIndex'])->name('restaurant.mode');

    // Configuración del Restaurante (visualización y modo de pedidos)
    Route::get('/restaurant-settings', [\App\Http\Controllers\RestaurantSettingController::class, 'edit'])->name('restaurant-settings.edit');
    Route::post('/restaurant-settings', [\App\Http\Controllers\RestaurantSettingController::class, 'update'])->name('restaurant-settings.update');

    // Precuenta Virtual (configuración y QR por mesa)
    Route::get('/virtual-prebill', [\App\Http\Controllers\VirtualPrebillController::class, 'index'])->name('virtual-prebill.index');
    Route::post('/virtual-prebill', [\App\Http\Controllers\VirtualPrebillController::class, 'update'])->name('virtual-prebill.update');

    Route::get('/menu-virtual', [\App\Http\Controllers\VirtualMenuController::class, 'index'])->name('virtual-menu.index');
    Route::post('/menu-virtual', [\App\Http\Controllers\VirtualMenuController::class, 'update'])->name('virtual-menu.update');
    Route::get('/menu-virtual/image', [\App\Http\Controllers\VirtualMenuController::class, 'image'])->name('virtual-menu.image');
    Route::post('/menu-virtual/image/preview', [\App\Http\Controllers\VirtualMenuController::class, 'previewImage'])->name('virtual-menu.image.preview');
    Route::get('/restaurant/kitchen', [RestaurantController::class, 'kitchenIndex'])->name('restaurant.kitchen');
    Route::get('/restaurant/kitchen/cocina', function () { return redirect('/restaurant/kitchen?kds=cocina'); })->name('restaurant.kitchen.cocina');
    Route::get('/restaurant/kitchen/cocina2', function () { return redirect('/restaurant/kitchen?kds=cocina2'); })->name('restaurant.kitchen.cocina2');
    Route::get('/restaurant/kitchen/bar', function () { return redirect('/restaurant/kitchen?kds=bar'); })->name('restaurant.kitchen.bar');
    Route::get('/restaurant/kitchen-orders', [RestaurantController::class, 'getKitchenOrders'])->name('restaurant.kitchenOrders');
    Route::get('/restaurant/stream', [RestaurantController::class, 'restaurantStream'])->name('restaurant.stream');
    Route::get('/restaurant/kitchen-history', [RestaurantController::class, 'kitchenHistory'])->name('restaurant.kitchenHistory');
    Route::post('/restaurant/kitchen-batches/{batchId}/preparing', [RestaurantController::class, 'markKitchenBatchPreparing'])->name('restaurant.kitchenBatchPreparing');
    Route::post('/restaurant/kitchen-batches/{batchId}/deliver', [RestaurantController::class, 'deliverKitchenBatch'])->name('restaurant.kitchenBatchDeliver');
    Route::get('/restaurant/kitchen-batches/{batchId}/print', [RestaurantController::class, 'printKitchenBatch'])->name('restaurant.kitchenBatchPrint');
    Route::post('/restaurant/tables/{tableId}/open', [RestaurantController::class, 'openTable'])->name('restaurant.tables.open');
    Route::post('/restaurant/tables/{tableId}/lock', [RestaurantController::class, 'lockTable'])->name('restaurant.tables.lock');
    Route::post('/restaurant/tables/{tableId}/unlock', [RestaurantController::class, 'unlockTable'])->name('restaurant.tables.unlock');
    Route::post('/restaurant/tables/unlock-all', [RestaurantController::class, 'unlockAllTables'])->name('restaurant.tables.unlockAll');
    Route::get('/restaurant/poll', [RestaurantController::class, 'getPollData'])->name('restaurant.poll');
    Route::get('/restaurant/tables/{tableId}/order', [RestaurantController::class, 'getTableOrder'])->name('restaurant.tables.order');
    Route::get('/restaurant/orders/{orderId}', [RestaurantController::class, 'getOrder'])->name('restaurant.orders.show');
    Route::post('/restaurant/orders/{orderId}/items', [RestaurantController::class, 'addItem'])->name('restaurant.orders.items');
    Route::put('/restaurant/orders/items/{itemId}', [RestaurantController::class, 'updateItem'])->name('restaurant.orders.items.update');
    Route::delete('/restaurant/orders/items/{itemId}', [RestaurantController::class, 'removeItem'])->name('restaurant.orders.items.destroy');
    Route::post('/restaurant/orders/{orderId}/send-to-kitchen', [RestaurantController::class, 'sendToKitchen'])->name('restaurant.orders.sendToKitchen');
    Route::post('/restaurant/orders/{orderId}/split-charge', [RestaurantController::class, 'splitChargeOrder'])->name('restaurant.orders.splitCharge');
    Route::post('/restaurant/orders/{orderId}/notes', [RestaurantController::class, 'saveOrderNotes'])->name('restaurant.orders.notes');
    Route::get('/restaurant/orders/{orderId}/print-kitchen', [RestaurantController::class, 'printKitchenTicket'])->name('restaurant.orders.printKitchen');
    Route::get('/restaurant/orders/{orderId}/print-prebill', [RestaurantController::class, 'printPrebill'])->name('restaurant.orders.printPrebill');
    Route::post('/restaurant/orders/{orderId}/print-prebill/{printerKey}', [RestaurantController::class, 'printPrebillTo'])->name('restaurant.orders.printPrebillTo');
    Route::post('/restaurant/orders/{orderId}/close', [RestaurantController::class, 'closeOrder'])->name('restaurant.orders.close');
    Route::post('/restaurant/orders/{orderId}/cancel', [RestaurantController::class, 'cancelOrder'])->name('restaurant.orders.cancel');
    Route::post('/restaurant/orders/{orderId}/charge', [RestaurantController::class, 'chargeOrder'])->name('restaurant.orders.charge');
    Route::post('/restaurant/orders/{orderId}/move-table', [RestaurantController::class, 'moveTable'])->name('restaurant.orders.moveTable');
    Route::post('/restaurant/orders/{orderId}/merge', [RestaurantController::class, 'mergeOrder'])->name('restaurant.orders.merge');
    Route::post('/restaurant/toggle-mode', [RestaurantController::class, 'toggleMode'])->name('restaurant.toggleMode');
    Route::get('/restaurant/print-status', [\App\Http\Controllers\Admin\PrinterController::class, 'status'])->name('restaurant.printStatus');

    // Salud de pedidos (admin y cajero con permiso authorize_cancel_orders)
    Route::get('/order-health', [\App\Http\Controllers\OrderHealthController::class, 'index'])->name('order-health.index');
    Route::post('/order-health/cleanup', [\App\Http\Controllers\OrderHealthController::class, 'cleanup'])->name('order-health.cleanup');

    // Floor Routes
    Route::get('/restaurant/floors', [FloorController::class, 'index'])->name('restaurant.floors.index');
    Route::get('/restaurant/floors/create', [FloorController::class, 'create'])->name('restaurant.floors.create');
    Route::post('/restaurant/floors', [FloorController::class, 'store'])->name('restaurant.floors.store');
    Route::get('/restaurant/floors/{floor}/edit', [FloorController::class, 'edit'])->name('restaurant.floors.edit');
    Route::put('/restaurant/floors/{floor}', [FloorController::class, 'update'])->name('restaurant.floors.update');
    Route::delete('/restaurant/floors/{floor}', [FloorController::class, 'destroy'])->name('restaurant.floors.destroy');

    // Table Routes
    Route::get('/restaurant/tables/create', [TableController::class, 'create'])->name('restaurant.tables.create');
    Route::post('/restaurant/tables', [TableController::class, 'store'])->name('restaurant.tables.store');
    Route::get('/restaurant/tables/{restaurantTable}/edit', [TableController::class, 'edit'])->name('restaurant.tables.edit');
    Route::put('/restaurant/tables/{restaurantTable}', [TableController::class, 'update'])->name('restaurant.tables.update');
    Route::delete('/restaurant/tables/{restaurantTable}', [TableController::class, 'destroy'])->name('restaurant.tables.destroy');
});

require __DIR__.'/auth.php';

Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');
Route::get('/logout', function () {
    Auth::logout();
    request()->session()->invalidate();
    request()->session()->regenerateToken();
    return redirect('/');
})->name('logout.get');

// Imagen generada del menu virtual (publica) y menu virtual publico
Route::get('/menuvirtual/image', [\App\Http\Controllers\VirtualMenuController::class, 'publicImage'])
    ->name('virtual-menu.image.public');

Route::get('/menuvirtual', [\App\Http\Controllers\VirtualMenuController::class, 'show'])
    ->name('virtual-menu.show');

// Precuenta virtual pública por slug de mesa (debe quedar al final)
Route::get('/{slug}', [\App\Http\Controllers\VirtualPrebillController::class, 'show'])
    ->where('slug', '[A-Za-z0-9][A-Za-z0-9\-]*')
    ->name('virtual-prebill.show');
