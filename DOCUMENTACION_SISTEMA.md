# Documentación del Sistema FacturaFácil

---

## 1. Visión General

**FacturaFácil** es un sistema integral de gestión comercial, facturación electrónica SUNAT (Perú) y administración de restaurante, desarrollado en **Laravel 13.x** con **MySQL** y **Node.js**.

### Arquitectura General

```
┌─────────────────────────────────────────────────────────────┐
│                   Navegador Web (Cliente)                    │
│  ┌──────────┐  ┌──────────┐  ┌──────────┐  ┌────────────┐  │
│  │Restaurant│  │   POS    │  │Facturación│  │Admin Panel │  │
│  └──────────┘  └──────────┘  └──────────┘  └────────────┘  │
└──────────────────────────┬──────────────────────────────────┘
                           │ HTTP
┌──────────────────────────▼──────────────────────────────────┐
│                   Servidor Laravel                           │
│  ┌─────────────┐  ┌──────────────┐  ┌──────────────────┐   │
│  │ Controllers  │  │  Services    │  │   Models/Eloquent│   │
│  └─────────────┘  └──────────────┘  └──────────────────┘   │
│                          │                                   │
│  ┌───────────────────────▼──────────────────────────────┐   │
│  │               Base de Datos MySQL                     │   │
│  └──────────────────────────────────────────────────────┘   │
└──────────────────────────────────────────────────────────────┘
                           │ HTTP (solo impresión servidor)
┌──────────────────────────▼──────────────────────────────────┐
│              Print Server Node.js (localhost:9100)           │
│  ┌──────────┐  ┌──────────────┐  ┌──────────────────────┐  │
│  │Impresora  │  │ Impresora    │  │   Cajón de Efectivo │  │
│  │ Local USB │  │ de Red (IP)  │  │   (Drawer Kick)     │  │
│  └──────────┘  └──────────────┘  └──────────────────────┘  │
└──────────────────────────────────────────────────────────────┘
```

### Tecnologías

| Componente | Tecnología |
|-----------|-----------|
| Backend | PHP 8.2+ / Laravel 13.x |
| Frontend | Blade + AdminLTE + Chart.js |
| Base de Datos | MySQL 8.0+ / MariaDB 10.4+ |
| Facturación SUNAT | Greenter 5.x |
| Print Server | Node.js 18+ / Express |
| Impresión Térmica | ESC/POS via raw-print.ps1 |
| PDF | mpdf, Greenter HtmlToPdf |
| Build Tools | Vite + Tailwind CSS |

> **Nota:** la versión de BD no está pinneada en el repo (composer.json/.env no la fuerzan). El entorno del cliente usa **MySQL 8.0.30** (Laragon, ver ruta de mysqldump en `BackupController.php`). El código usa sintaxis compatible con MySQL 8 / MariaDB 10.4.

---

## 2. Base de Datos

### 2.1 Tablas Principales

| Tabla | Propósito |
|-------|-----------|
| `companies` | Empresas (RUC, datos SUNAT, certificado, IGV) |
| `users` | Usuarios del sistema (roles: admin, user, mozo, cajero, superadmin) |
| `customers` | Clientes (DNI/RUC, dirección, ubigeo) |
| `products` | Productos (código, precio, precio_compra, stock, IGV, kds_destination, is_composite) |
| `product_components` | Componentes de productos compuestos (parent_product_id, component_product_id, quantity) |
| `categories` | Categorías de productos |
| `invoices` | Comprobantes emitidos (facturas, boletas, NV) |
| `invoice_items` | Items de comprobantes |
| `series` | Series documentales (F001, B001, NV01, etc.) |
| `floors` | Pisos del restaurante |
| `restaurant_tables` | Mesas del restaurante |
| `restaurant_orders` | Pedidos del restaurante |
| `restaurant_order_items` | Items de pedidos |
| `cashregisters` | Registros de apertura/cierre de caja |
| `cash_movements` | Ingresos y gastos de caja (ligados a una caja abierta) |
| `printers` | Configuración de impresoras |
| `print_jobs` | Cola de impresión |
| `purchases` | Compras a proveedores |
| `purchase_items` | Items de compras |
| `suppliers` | Proveedores |
| `ubigeos` | Catálogo de ubigeos (departamento, provincia, distrito) |
| `roles` | Roles del sistema |
| `permissions` | Permisos del sistema |
| `role_user` | Asignación de roles a usuarios |
| `role_permission` | Asignación de permisos a roles |

### 2.2 Relaciones Clave

```
companies ──┬── users
            ├── customers
            ├── products ─── categories
            │             └── product_components (self-referencing)
            ├── invoices ─── invoice_items ─── products
            ├── series
            ├── floors ─── restaurant_tables
            ├── restaurant_orders ─── restaurant_order_items
            ├── cashregisters
            └── purchases ─── purchase_items
```

### 2.3 Migraciones Existentes

| Migración | Descripción |
|-----------|-------------|
| `2024_01_01_000001_create_companies_table` | Tabla de empresas |
| `2024_01_01_000002_create_customers_table` | Tabla de clientes |
| `2024_01_01_000003_create_products_table` | Tabla de productos |
| `2024_01_01_000005_create_invoices_table` | Tabla de comprobantes |
| `2024_01_01_000006_create_invoice_items_table` | Items de comprobantes |
| `2026_05_01_create_cashregisters_table` | Caja registradora |
| `2026_05_02_create_cashregisters_table` | Caja registradora (duplicada) |
| `2026_05_12_104536_create_tables_table` | Mesas del restaurante |
| `2026_05_12_104627_create_restaurant_orders_table` | Pedidos |
| `2026_05_13_000001_create_roles_permissions_tables` | Roles y permisos |
| `2026_05_13_230300_add_cancelled_from_to_restaurant_order_items` | Cancelación de items |
| `2026_05_25_113255_add_referencia_to_cashregisters_table` | Referencia en caja |
| `2026_05_25_114201_add_cancelled_by_to_restaurant_order_items` | Usuario que canceló |
| `2026_05_21_083855_add_igv_config_to_companies_table` | Configuración IGV |
| `2026_06_10_000001_add_lock_to_restaurant_tables` | Bloqueo de mesas |
| `2026_06_12_000001_create_special_documents_tables` | Documentos especiales |
| `2026_06_12_000002_add_fields_to_special_documents` | Campos extra docs especiales |
| `2026_06_12_000003_update_summary_correlativo_length` | Ampliar correlativo summary |
| `2026_06_19_000001_add_order_source_and_type` | order_source en invoices, order_type en restaurant_orders |
| `2026_07_02_202441_add_is_for_kiosko_to_restaurant_tables` | Campo is_for_kiosko para mesa virtual del kiosko |
| `2026_07_02_205824_add_pending_payment_to_restaurant_orders_status` | Status PENDING_PAYMENT para pedidos de kiosko |
| `2026_07_03_085441_create_auxiliary_items_table` | Tabla de elementos auxiliares |
| `2026_07_03_085509_add_auxiliary_items_to_restaurant_order_items` | Campo auxiliary_items en order_items |
| `2026_07_05_000002_add_is_composite_to_products_table` | Campo is_composite para productos compuestos |
| `2026_07_05_000003_create_product_components_table` | Tabla de componentes de productos compuestos |
| `2026_07_07_181559_add_precio_compra_to_products_table` | Campo precio_compra para valorización de inventario |

---

## 3. Modelos

### 3.1 User

```php
role: admin | user | mozo | cajero | superadmin
company_id → companies

// Métodos clave:
isAdmin()          // role === 'admin' (el superadmin tiene su propio isSuperAdmin())
isUser()           // role === 'user'
isMozo()           // role === 'mozo'
isSuperAdmin()     // role === 'superadmin'
hasPermission($slug)  // admin/superadmin → true; si no, verifica vía roles o role string
```

### 3.2 Company

```php
ruc, razon_social, nombre_comercial, direccion
departamento, provincia, distrito, ubigeo
codigo_establecimiento (4 dígitos, default 0000)
telefono, email, logo
certificado_path, certificado_password, certificado_vence
tipo_contribuyente, estado
soap_type_id (01=Beta, 02=Producción)
soap_username, soap_password
order_mode (kds | print)
tax_type (general | restaurant)
igv_percent (default 18.00)
reduced_igv_percent (default 10.50)

// Métodos clave:
getActiveIgvPercent()  // Retorna % según tax_type
getIgvRate()           // getActiveIgvPercent() / 100
getMainCompany()       // Empresa principal o primera activa
codigoEstablecimientoSunat() // Código para cbc:AddressTypeCode (0000 por defecto)
```

### 3.3 Product

```php
company_id → companies
category_id → categories
codigo, codigo_barras, descripcion, codigo_sunat
umedida_codigo, precio, precio_minimo, precio_compra
tipo_afectacion, igv_percent, estado
stock, kds_destination (cocina | cocina2 | bar)
is_composite (boolean)
imagen (string nullable) // ruta WebP optimizada en disco public

// Accessors / appends
imagen_url → asset('storage/'.$imagen) | null  ($appends = ['imagen_url'])

// Relaciones
components() → hasMany(ProductComponent::class, 'parent_product_id')

// Métodos
isComposite(): bool
scopeSimple($query)
scopeComposite($query)
```

### 3.8 ProductComponent

```php
parent_product_id → products (producto compuesto)
component_product_id → products (producto componente)
quantity (decimal)

// Relaciones
parent() → belongsTo(Product::class, 'parent_product_id')
component() → belongsTo(Product::class, 'component_product_id')
```

### 3.4 Invoice

```php
company_id → companies
customer_id → customers
tipo_documento: 01=Factura | 03=Boleta | NV=NotaVenta
serie, numero, full_number
fecha_emision, hora_emision, fecha_vencimiento
moneda, subtotal, gravado, igv, total, total_letras
metodo_pago, referencia_pago
sunat_estado: PENDIENTE | ENVIADO | ACEPTADO | RECHAZADO | ANULADO
codigo_hash (para QR)
```

### 3.5 RestaurantOrder

```php
company_id, table_id → tables
user_id → users
order_number
status (ENUM, almacenado en inglés):
  OPEN | SENT_TO_KITCHEN | READY | DELIVERED | COMPLETED | CANCELLED | PENDING_PAYMENT
  PENDING_PAYMENT = pedido kiosko pendiente de pago (agregado 2026-07-02)
  (los nombres en español —ABIERTO, ENVIADO A COCINA, etc.— son SOLO etiquetas de
   RestaurantOrder::statusLabel(), no valores guardados)
subtotal, igv, total, notes
```

### 3.6 RestaurantOrderItem

```php
restaurant_order_id → orders
product_id → products
product_name, quantity (decimal), unit_price, total
kitchen_status (ENUM, almacenado en inglés):
  PENDING | SENT | READY | DELIVERED | CANCELLED
  (los nombres en español —PENDIENTE, ENVIADO, etc.— son SOLO etiquetas de
   RestaurantOrderItem::kitchenStatusLabel(), no valores guardados)
notes, kds_destination
cancelled_from, cancelled_at, cancelled_by → users
sent_to_kitchen_at
```

### 3.7 CashRegister

```php
company_id, user_id
monto_apertura, monto_cierre
ventas_efectivo, ventas_tarjeta, ventas_yape, ventas_plin, ventas_otro
cantidad_ventas, total_ventas
estado: ABIERTA | CERRADA
fecha_apertura, fecha_cierre
observaciones, referencia
```

---

## 4. Controladores

### 4.1 RestaurantController

| Método | Ruta | Propósito |
|--------|------|-----------|
| `index()` | GET `/restaurant` | Vista principal con pisos, mesas, productos |
| `openTable($tableId)` | POST `/restaurant/tables/{id}/open` | Abre mesa (crea orden) |
| `getOrder($orderId)` | GET `/restaurant/orders/{id}` | Obtiene orden con items |
| `addItem($orderId)` | POST `/restaurant/orders/{id}/items` | Agrega producto al pedido |
| `updateItem($itemId)` | PUT `/restaurant/orders/items/{id}` | Actualiza cantidad/notas |
| `removeItem($itemId)` | DELETE `/restaurant/orders/items/{id}` | Elimina item. PENDING → borra físicamente (no cuenta como línea eliminada); SENT/READY/DELIVERED → marca CANCELLED (exige la contraseña del usuario autenticado con permiso `authorize_cancel_orders` + auditoría + ticket) |
| `sendToKitchen($orderId)` | POST `/restaurant/orders/{id}/send-to-kitchen` | Envía items a cocina |
| `closeOrder($orderId)` | POST `/restaurant/orders/{id}/close` | Cierra pedido (COMPLETED) |
| `cancelOrder($orderId)` | POST `/restaurant/orders/{id}/cancel` | Anula pedido completo |
| `chargeOrder($orderId)` | POST `/restaurant/orders/{id}/charge` | Cobra y genera factura |
| `moveTable($orderId)` | POST `/restaurant/orders/{id}/move-table` | Mueve pedido a otra mesa |
| `printPrebill($orderId)` | GET `/restaurant/orders/{id}/print-prebill` | Genera PDF de prebillete |
| `saveOrderNotes($orderId)` | POST `/restaurant/orders/{id}/notes` | Guarda notas del pedido |
| `getPollData()` | GET `/restaurant/poll` | Órdenes activas + mesas bloqueadas (polling unificado) |
| `lockTable($tableId)` | POST `/restaurant/tables/{id}/lock` | Bloquea mesa para usuario |
| `unlockTable($tableId)` | POST `/restaurant/tables/{id}/unlock` | Libera bloqueo de mesa |
| `unlockAllTables()` | POST `/restaurant/tables/unlock-all` | Libera todas las mesas |
| `completeOrder($orderId)` | POST `/restaurant/kitchen/{id}/complete` | Completa pedido desde KDS |
| `kitchenIndex()` | GET `/restaurant/kitchen` | Vista KDS |
| `getKitchenOrders()` | GET `/restaurant/kitchen-orders` | Órdenes de cocina (polling) |

#### Acceso y caja abierta

- Login: el rol `mozo` se redirige a `/restaurant`; el resto a `/dashboard` (`AuthenticatedSessionController::store()`).
- `index()` sin caja abierta NO redirige ni devuelve 403: renderiza la vista con el modal "Caja no aperturada" (el Administrador o el Cajero deben aperturar; botones Ir a Caja / Reintentar / Entendido). `chargeOrder()` sin caja responde JSON `{success:false, message:'No hay caja abierta...'}` con 400.
- Cierre de caja: `CashRegisterController::close()` valida `hasPermission('close_cashregister')`; si no se tiene responde redirect + flash `permission_modal` (modal "Solo el Administrador puede ejecutar estas tareas").
- Historial de cajas: solo visible para usuarios con permiso `view_cashregister_history` (por defecto `admin`).

#### Flujo de Agregar Item

```
addProductToOrder(productId) [JS]
    → Muestra modal de cantidad
    → confirmAddItem() [JS]
        → POST /restaurant/orders/{id}/items
            → addItem() [PHP]
                1. Validar request
                2. Buscar producto
                3. Buscar item existente PENDING con mismo product_id y notes
                4. Si existe: sumar cantidad
                5. Si no: crear nuevo item
                6. Recalcular totales
                7. Responder JSON
```

#### Flujo de Envío a Cocina

```
sendToKitchen() [JS]
    → Confirmación
    → POST /restaurant/orders/{id}/send-to-kitchen
        → sendToKitchen() [PHP]
            1. Obtener items PENDING
            2. Marcar como SENT + timestamp
            3. Asignar kds_destination desde producto
            4. Actualizar orden a SENT_TO_KITCHEN
            5. Disparar evento KitchenOrderUpdated
            6. Si modo impresión: generar tickets ESC/POS (impresión interna por cola)
            7. Responder JSON (success + items_sent)
```

#### Flujo de Cobro

```
processCharge() [JS]
    → POST /restaurant/orders/{id}/charge
        → chargeOrder() [PHP]
            1. Verificar permiso (no mozo)
            2. Verificar caja abierta
            3. Validar orden (no OPEN, con items)
            4. ENVIAR A COCINA/BAR automáticamente los items PENDING (marcar SENT, destino, ticket/impresión en modo print, evento KDS en modo kds)
            5. Buscar/crear serie y número
            6. Calcular IGV según empresa
            7. Crear Invoice + InvoiceItems (incluye todos los items, enviados y pendientes)
            8. Descontar stock (permite negativo)
            9. Marcar orden COMPLETED, mesa AVAILABLE
            10. Actualizar caja registradora
            11. Responder JSON
    → showConfirm("Total: S/ X [\nVuelto: S/ Y]\n\n¿Desea imprimir el comprobante?")
        → Sí: window.open /pos/print/{invoice}/80mm + location.reload()
        → No: location.reload()
```

### 4.2 PosController

| Método | Ruta | Propósito |
|--------|------|-----------|
| `index()` | GET `/pos` | Vista POS |
| `store()` | POST `/pos` | Procesa venta |
| `sendToSunat()` | POST `/pos/sunat/{id}` | Envía a SUNAT |
| `openDrawer()` | POST `/pos/open-drawer` | Devuelve config para abrir cajón |

### 4.3 CashRegisterController

| Método | Ruta | Propósito |
|--------|------|-----------|
| `index()` | GET `/cashregisters` | Vista caja (abrir/cerrar/historial) |
| `open()` | POST `/cashregister/open` | Abre caja (permiso: open_cashregister) |
| `close()` | POST `/cashregister/close` | Cierra caja (permiso: close_cashregister) |
| `show()` | GET `/cashregisters/{id}` | Resumen de caja |
| `pdf()` | GET `/cashregisters/{id}/pdf` | PDF A4 |
| `ticketPdf()` | GET `/cashregisters/{id}/ticket` | Ticket 80mm |
| `printCaja()` | POST `/cashregisters/{id}/print-caja` | Imprime en impresora Caja |
| `printPrecuadre()` | POST `/cashregisters/{id}/print-precuadre` | Imprime un **precuadre** (resumen tipo cierre con título `PRECUADRE`) en la impresora Caja **sin cerrar** la caja. Solo cajas `ABIERTA`; permiso `view_cashregisters` |
| `salesReport()` | GET `/cashregisters/sales-report` | Reporte de ventas con filtros de fecha, tipo de documento, método de pago y caja |
| `salesReportPdf()` | GET `/cashregisters/sales-report/pdf` | Exporta el reporte a PDF A4 horizontal (incluye resumen, gráficos y detalle) |
| `salesReportExcel()` | GET `/cashregisters/sales-report/excel` | Exporta el reporte a Excel (hojas Ventas, Caja y Gráficos) |
| `preparePrintData()` | — (privado) | Helper compartido por `printCaja()`/`printPrecuadre()`: `getCashRegisterData()` + desglose Efectivo/Tarjeta/Yape/Plin/Otro y `total_ventas` |

#### Ingresos y Gastos (`CashMovementController`)

| Método | Ruta | Propósito |
|--------|------|-----------|
| `index()` | GET `/cash-movements` | Lista movimientos de la caja abierta + saldo (permiso: `manage_cash_movements`) |
| `store()` | POST `/cash-movements` | Registra INGRESO/EGRESO (motivo libre, monto>0). **Exige caja abierta**; actualiza en vivo `total_ingresos`/`total_egresos` |
| `destroy()` | DELETE `/cash-movements/{id}` | Anula movimiento **solo si la caja sigue ABIERTA** (revierte totales) |

#### Configuración de Reporte de Caja (`CashReportSettingController`)

| Método | Ruta | Propósito |
|--------|------|-----------|
| `edit()` | GET `/cash-report-settings` | Formulario con las 3 casillas (permiso: `manage_report_settings`) |
| `update()` | POST `/cash-report-settings` | Guarda con `updateOrCreate` por empresa |

- Tabla `cash_report_settings` (por empresa): `mostrar_lista_comprobantes`, `mostrar_productos_vendidos`, `mostrar_lineas_eliminadas` (boolean, default `true`).
- Controla qué secciones salen en los reportes **A4/80mm/ESC-POS** (y ticket de impresora Caja). Si no hay registro → todas visibles. El **reporte web** (`show`) siempre muestra todo.
- `CashRegisterController::getCashRegisterData()` agrega `reportConfig` (o `null`) al `$data` usado por `pdf`, `ticket`, `printCaja` y `printPrecuadre`.
- El botón **Precuadre** (`printPrecuadre()`) se muestra en `/cashregisters` (junto a "Cerrar Caja") solo cuando hay caja **ABIERTA** y el toggle está activo. El toggle **"Precuadre Activado/Desactivado"** vive en Empresa (`/companies`, grupo admin) y guarda el flag global `precuadre_enabled` en la tabla `settings` (`Setting::isPrecuadreEnabled()`); ruta `POST /precuadre/toggle` (`PrecuadreSettingController`). `printCaja()`/`printPrecuadre()` comparten `preparePrintData()`.

- En el cierre se muestra el **Saldo Final de Efectivo** = `monto_apertura(ingreso) + ventas_efectivo + total_ingresos − total_egresos − monto_cierre(egreso)`. La **apertura se toma como ingreso** y el **cierre como egreso** (se cancelan si son iguales, sin desbalance). **Positivo** = sobra efectivo (saldo positivo) · **Negativo** = falta (caja negativa, marcado en rojo). Los pagos **Yape/Plin/Tarjeta son virtuales** (no cuentan como dinero en caja, solo informativo). Se muestra en web, PDF A4, ticket 80mm y ticket ESC/POS.

#### Flujo de Cierre de Caja

```
close() [PHP]
    1. Validar: monto_cierre requerido
    2. Verificar que no esté ya cerrada
    3. Verificar que no haya mesas abiertas en restaurante
    4. Obtener ventas del periodo (por datetime exacto)
    5. Calcular totales por método de pago y tipo documento
    6. Actualizar registro con montos
    7. Redirigir a resumen
```

### 4.4 InvoiceController

| Método | Ruta | Propósito |
|--------|------|-----------|
| `index()` | GET `/invoices` | Lista de comprobantes |
| `create()` | GET `/invoices/create` | Formulario de facturación |
| `store()` | POST `/invoices` | Guarda comprobante |
| `sendToSunat()` | GET `/invoices/{id}/send` | Envía a SUNAT (Factura→BillSender, Boleta→Summary) |
| `destroy()` | DELETE `/invoices/{id}` | Dar de baja (Factura→Voided, Boleta→Summary) |
| `creditNoteForm()` | GET `/invoices/{id}/credit-note` | Formulario nota de crédito |
| `sendCreditNote()` | POST `/invoices/{id}/credit-note` | Genera NC (Factura→BillSender, Boleta→Summary) |
| `debitNoteForm()` | GET `/invoices/{id}/debit-note` | Formulario nota de débito |
| `sendDebitNote()` | POST `/invoices/{id}/debit-note` | Genera ND (Factura→BillSender, Boleta→Summary) |
| `generatePdf()` | GET `/invoices/{id}/pdf` | PDF A4 |
| `generateTicketPdf()` | GET `/invoices/{id}/ticket` | Ticket 80mm |

### 4.5 Otros Controladores

| Controlador | Propósito |
|-------------|-----------|
| `ProductController` | CRUD productos + importación + duplicado + productos compuestos + reporte inventario |
| `CategoryController` | CRUD categorías |
| `CustomerController` | CRUD clientes |
| `SupplierController` | CRUD proveedores |
| `PurchaseController` | Compras (con incremento de stock y actualización de precio_compra) |
| `CompanyController` | CRUD empresas + certificado |
| `FloorController` | CRUD pisos |
| `TableController` | CRUD mesas |
| `SerieController` | CRUD series |
| `UserController` | CRUD usuarios + roles |
| `RoleController` | Gestión de roles y permisos |
| `PrinterController` | Configuración de impresoras + cola |
| `UbigeoController` | Catálogo ubigeos (departamento/provincia/distrito) |
| `SunatPadronController` | Vista y descarga del padrón SUNAT |
| `SummaryController` | Resúmenes diarios (listar, consultar tickets, enviar) |
| `DocumentController` | Documentos especiales (retención, guía, percepción) |
| `AutoPedidoController` | Kiosko de autopedidos (pantalla táctil pública) |
| `GreenterService` | Servicio de facturación SUNAT (no es controlador) |
| `SummaryService` | Resumen diario de boletas (no es controlador) |
| `SpecialDocumentService` | Documentos especiales SUNAT (no es controlador) |
| `SunatQrService` | Generación de código QR para comprobantes (no es controlador) |

#### ProductController - Métodos de Productos Compuestos

| Método | Ruta | Propósito |
|--------|------|-----------|
| `createComposite()` | GET `/products/composite/create` | Formulario crear producto compuesto |
| `storeComposite()` | POST `/products/composite/store` | Guardar producto compuesto |
| `editComposite($product)` | GET `/products/{product}/composite/edit` | Formulario editar producto compuesto |
| `updateComposite($product)` | PUT `/products/{product}/composite/update` | Actualizar producto compuesto |

#### ProductController - Métodos de Reporte de Inventario

| Método | Ruta | Propósito |
|--------|------|-----------|
| `inventoryReport()` | GET `/products/inventory-report` | Vista reporte de inventario |
| `inventoryReportExcel()` | GET `/products/inventory-report/excel` | Exportar reporte a Excel |
| `inventoryReportPdf()` | GET `/products/inventory-report/pdf` | Exportar reporte a PDF |

---

## 5. Servicios

### 5.1 PrintService (`app/Services/PrintService.php`)

Maneja la impresión de tickets ESC/POS.

```php
printKitchenOrder($order)       // Ticket de cocina
printPrebill($order, $key)      // Precuenta (key: precuenta|precuenta2|precuenta3)
printCancelNotification($order, $item)    // Notificación de anulación individual
printCancelNotificationGrouped($order, $items)  // Notificación agrupada
printInvoice($invoice)          // Factura
processQueue()                  // Procesa cola de impresión
```

### 5.2 PlainTextTicket (`app/Services/PlainTextTicket.php`)

Genera texto ESC/POS para tickets térmicos.

```php
kitchenTicket($order)           // Ticket de cocina
prebillTicket($order)           // Precuenta (cabecera con datos de empresa + items activos/no pagados + IGV dinámico + pie "no es comprobante de venta")
cancelNotification($order, $item)           // Anulación individual
cancelNotificationGrouped($order, $format='text', $dest='cocina')    // Anulación agrupada (incluye "Anulado por")
invoiceTicket($invoice)         // STUB (no-op): comprobante se imprime por PDF de Greenter (generatePdf / generateTicketPdf). PrintService::printInvoice() no encola si el ticket es vacío
cashRegisterSummary($cashregister, $data, $format, $width, $title='CIERRE DE CAJA')   // Resumen de caja (título configurable: CIERRE DE CAJA | PRECUADRE)
```

**Encoding**: Usa CP850 (PC850) con tabla de mapeo manual para ñ, tildes y mayúsculas acentuadas.

### 5.3 GreenterService (`app/Services/GreenterService.php`)

Integración con SUNAT para facturación electrónica.

```php
sendInvoice($invoice)          // Envía factura (01) a SUNAT (BillSender)
sendCreditNote($invoice, ...)  // Envía NC (07) - Factura→BillSender, Boleta→Summary
sendDebitNote($invoice, ...)   // Envía ND (08) - Factura→BillSender, Boleta→Summary
voidInvoice($invoice)          // Da de baja factura (Voided)
generatePdf($invoice)          // Genera PDF A4
generateTicketPdf($invoice)    // Genera PDF ticket 80mm

// Helpers privados (no parte de la API pública):
private buildInvoice($invoice, $company)  // Construye objeto Greenter Invoice para el XML (emisor + comprobante)
```

setupSee() PEM-first: busca {ruc}_certificate.pem, si no existe usa .p12 con contraseña.

### 5.5 SummaryService (`app/Services/SummaryService.php`)

Resumen Diario para boletas y NC/ND de boletas.

```php
sendBoletaToSummary($invoice)          // Envía boleta (03) por Resumen Diario
sendDailySummary()                      // Agrupa boletas del día en un solo resumen
voidBoleta($invoice)                    // Anula boleta con estado=3
sendNoteToSummary($note, $orig, $tipo) // Envía NC/ND de boleta por Summary
checkTicketStatus($ticket)             // Consulta estado del ticket
```

### 5.6 SpecialDocumentService (`app/Services/SpecialDocumentService.php`)

Documentos especiales SUNAT.

```php
sendRetention($doc)           // Envía retención (serie $doc->serie, prefijo R; código SUNAT 20)
sendDespatch($doc)            // Envía guía de remisión (serie $doc->serie, prefijo T; código SUNAT 09)
sendPerception($doc)          // Envía percepción (serie $doc->serie, prefijo P; código SUNAT 40)
// La serie se asigna al crear el documento desde las series configuradas en BD (prefijo R/T/P)
```

### 5.7 PrintServerService (`app/Services/PrintServerService.php`)

Comunicación con el Print Server Node.js.

```php
isServerRunning()              // Verifica si el servidor responde
getAvailablePrinters()         // Lista impresoras del sistema
printText($printer, $text)     // Envía texto para imprimir
```

---

## 6. Módulo de Impresión

### 6.1 Arquitectura

```
Laravel (servidor) ─── HTTP POST ───→ Print Server (localhost:9100)
                                              │
                                    ┌─────────┴─────────┐
                                    │                   │
                              raw-print.ps1      Socket TCP
                              (USB/Local)       (IP:9100)
```

### 6.2 Print Server

**Ubicación:** `C:\laragon\www\print-server-node\server.js`

**Puerto:** 9100

**Endpoints:**

| Endpoint | Método | Propósito |
|----------|--------|-----------|
| `/status` | GET | Health check |
| `/printers` | GET | Lista impresoras del sistema |
| `/print` | POST | Imprime datos ESC/POS en base64 |
| `/print-raw` | POST | Imprime texto plano |
| `/print-escpos-text` | POST | Genera ticket desde texto |
| `/open-drawer` | GET | Abre cajón de efectivo |

**Slots de Impresora (configurables en `/printers`):**

| Slot | assigned_to | Uso |
|------|-------------|-----|
| Cocina 1 | cocina-1 | Cocina principal |
| Cocina 2 | cocina-2 | Cocina secundaria |
| Bar 1 | bar-1 | Barra |
| Precuenta | precuenta | Precuenta 1 |
| Precuenta 2 | precuenta2 | Precuenta 2 |
| Precuenta 3 | precuenta3 | Precuenta 3 |
| Caja | caja | Cajón + tickets |
| Auto Pedido | autopedido | Autoservicio (kiosko) |

**Archivos del Print Server:**

| Archivo | Propósito |
|---------|-----------|
| `server.js` | Servidor Express |
| `raw-print.ps1` | Impresión RAW vía API Windows |
| `start.bat` | Inicio con autoreinicio |
| `start-hidden.vbs` | Inicio oculto (sin ventana) |
| `start-minimized.vbs` | Inicio minimizado |
| `install.bat` | Instalador (accesos directos) |
| `create-shortcut.ps1` | Crea acceso en escritorio |
| `disable-quick-edit.ps1` | Desactiva Quick Edit Mode |

**Reintentos Automáticos:**
- Comando: `php artisan print:process-queue`
- Programado: cada 1 minuto (`routes/console.php` → `Schedule::command('print:process-queue')->everyMinute()` → php artisan schedule:run; Laravel 11+ ya NO usa `App\Console\Kernel::schedule()`). La invocación de schedule:run se hace vía scheduler.vbs o una tarea de Windows creada fuera del repo (el repo no incluye el registro de Task Scheduler; README solo referencia schtasks /run)
- Máximo: 3 intentos por trabajo

### 6.3 Comandos ESC/POS Soportados

| Comando | Hexadecimal | Propósito |
|---------|------------|-----------|
| INIT | 1B 40 | Inicializar impresora |
| CP850 (code page) | 1B 74 02 | Encoding latino |
| BOLD ON | 1B 45 01 | Negrita |
| BOLD OFF | 1B 45 00 | Fin negrita |
| ALIGN LEFT | 1B 61 00 | Alinear izquierda |
| ALIGN CENTER | 1B 61 01 | Centrar |
| ALIGN RIGHT | 1B 61 02 | Alinear derecha |
| CUT | 1D 56 00 | Corte total (1D 56 01 = parcial) |
| FEED | 1B 64 05 | Avanzar 5 líneas |
| DRAWER KICK | 1B 70 00 32 FF | Abrir cajón |

---

## 7. Módulo de Roles y Permisos

### 7.1 Roles del Sistema

| Rol (slug) | Descripción |
|-------------|-------------|
| `admin` | Acceso completo a todas las funcionalidades |
| `cajero` | POS, facturación, caja (abrir + cerrar), envío a SUNAT |
| `mozo` | Restaurante, cocina (sin cobrar ni anular) |
| `user` | POS, consultas, sin gestión de caja |

> **Nota sobre `superadmin`:** es un **valor reservado en la lógica**, no un rol de la BD. `User::isSuperAdmin()` y `hasPermission()` (además del middleware `IsAdmin` y el Gate `admin`) reconocen `users.role = 'superadmin'`, pero:
> - NO se crea en la tabla `roles` (el seeder crea solo admin/mozo/cajero/user).
> - NO se puede asignar por la UI de usuarios (`UserController` valida `in:admin,user,mozo,cajero`).
> - No hay usuario por defecto con ese rol (`SuperAdminSeeder`, pese al nombre, crea `Caja@gmail.com` con `role='cajero'`).
> En la práctica el acceso total se ejerce con el rol `admin`.

### 7.2 Permisos

Los permisos se asignan a roles en la tabla `role_permission`. La verificación se realiza mediante `$this->authorize('permission', 'slug')` o `@can('permission', 'slug')` en las vistas.

**Mecanismo de verificación (`User::hasPermission`):**

```php
1. Si es admin/superadmin → TRUE (todo permitido)
2. Si tiene un rol en role_user con el permiso → TRUE
3. Si su string role coincide con un slug de rol con el permiso → TRUE
```

### 7.3 Permisos por Módulo

| Módulo | Permisos |
|--------|----------|
| Dashboard | view_dashboard |
| Empresas | view/create/edit/delete_companies |
| Usuarios | view/create/edit/delete_users |
| Roles | view/create/edit_roles |
| Permisos | view/create_permissions |
| Clientes | view/create/edit/delete_customers |
| Productos | view/create/edit/delete_products |
| Categorías | view/create/edit/delete_categories |
| Comprobantes | view/create_invoices, send_sunat |
| Compras | view/create/delete_purchases |
| Proveedores | view/create/edit/delete_suppliers |
| Consumo Interno | view/create/edit/delete_stock_outputs (módulo `stock_outputs`) |
| Caja | view_cashregisters, open_cashregister, close_cashregister |
| POS | view_pos, use_pos |
| Restaurante | view_restaurant, manage_orders |
| Cocina (KDS) | view_kitchen, manage_kitchen |
| Series | view_series |
| Impresoras | view_printers, view_print_queue |
| Modo Pedidos | view_order_mode |

---

## 8. Configuración de IGV

### 8.1 Tipos de Impuesto

| Tipo | Porcentaje | Uso |
|------|-----------|-----|
| **General** | 18% (por defecto, editable) | IGV estándar |
| **Restaurante** | 10.5% (por defecto, editable) | Ley MYPE |

### 8.2 Dónde se Aplica

| Proceso | Archivo | Línea(s) |
|---------|---------|----------|
| Cobro en restaurante | `RestaurantController::chargeOrder()` | Uso de `$company->getIgvRate()` |
| Cálculo de totales | `RestaurantController::updateOrderTotals()` | Uso de `$company->getIgvRate()` |
| Factura desde módulo | `InvoiceController::store()` | Uso de `$company->getIgvRate()` |
| Venta POS | `PosController::store()` | Uso de `$company->getIgvRate()` |
| XML SUNAT facturas | `GreenterService::buildInvoice()` | Uso de `$company->getIgvRate()` |
| XML SUNAT NC | `GreenterService::sendCreditNote()` | Uso de `$company->getIgvRate()` |
| Ticket precuenta | `PlainTextTicket::prebillTicket()` | Uso de `$company->getActiveIgvPercent()` |
| Cabecera/pie precuenta | `PlainTextTicket::buildPrebillHeader()` / `prebill.blade.php` | Datos de empresa arriba + aviso "no es comprobante de venta" al pie |
| Vistas | Varias | Display del porcentaje |

### 8.3 Configuración

En `/companies/{id}/edit` → "Configuración de IGV":
- Selector: General (18%) / Restaurante (10.5%)
- Campos editables para ambos porcentajes

---

## 9. Módulo de Caja

### 9.1 Flujo de Operación

```
1. ABRIR CAJA
   → POST /cashregister/open
   → Requiere permiso: open_cashregister
   → Validación: solo una caja abierta por empresa
   → Guarda: monto_apertura, referencia, usuario
   
2. OPERACIONES (durante turno)
   → Ventas POS: se registran en Invoice
   → Cobros restaurante: se registran en Invoice
   → Anulaciones: se registran en restaurant_order_items (cancelled_at)
   → Stock: se descuenta (permite negativo)
   
3. CERRAR CAJA
   → POST /cashregister/close
   → Requiere permiso: close_cashregister
   → Validación: no mesas abiertas en restaurante
   → Filtro ventas: por datetime exacto (fecha_emision + hora_emision)
   → Calcula: totales por método de pago y tipo documento
   → Genera: resumen con líneas eliminadas
```

### 9.2 Reporte de Líneas Eliminadas

Se genera a partir de `restaurant_order_items` con:
- `kitchen_status = 'CANCELLED'`
- `cancelled_from IS NOT NULL` (SENT, READY, o DELIVERED)
- `cancelled_at BETWEEN fecha_apertura AND fecha_cierre`

**Visualización:** Muestra cantidad, producto, usuario que canceló y hora.

### 9.3 Reporte de Ventas

Submenú **Caja → Reporte de Ventas** (`/cashregisters/sales-report`, permiso `view_cashregisters`).

- Filtros: fecha de inicio/fin, tipo de documento (`01`, `03`, `NV`), método de pago y caja específica.
- Incluye facturas, boletas y notas de venta; excluye comprobantes `ANULADO` y los marcados `exclude_from_totals`.
- Muestra totales, desglose por tipo/método y detalle de comprobantes.
- **Si se filtra por caja**: muestra el resumen de apertura/cierre, ventas en efectivo, ingresos, egresos y saldo final, y el detalle se titula "Detalle de la caja #X". Sin caja, el detalle es "Detalle por documentos".
- **Exportaciones**: PDF A4 horizontal (`/pdf`) y Excel XLSX (`/excel`).
- **Gráficos**: web con Chart.js (ventas por día, tipo y método de pago); PDF con PNG generados por `SalesChartService` (GD); Excel en la hoja "Gráficos". La hoja "Caja" se agrega solo cuando se filtra por caja.
- Los pagos mixtos (`EFECTIVO/50 + YAPE/35`) se filtran por texto y los gráficos descomponen los montos por método.

---

## 10. Procesos de Stock

| Acción | Efecto en Stock | Archivo |
|--------|----------------|---------|
| Cobrar en restaurante | Decremento (permite negativo) | `RestaurantController::chargeOrder()` |
| Vender en POS | Decremento | `PosController::store()` |
| Facturar desde módulo | Decremento | `InvoiceController::store()` |
| Comprar (ingresar) | Incremento + actualiza precio_compra | `PurchaseController::store()` |
| Vender producto compuesto | Decremento de cada componente | `PosController::store()`, `RestaurantController::chargeOrder()`, `InvoiceController::store()` |

**Nota sobre productos compuestos:**
- Los productos compuestos tienen `is_composite = true` y `stock = 0` (no manejan stock propio)
- Al vender un producto compuesto, se descuenta automáticamente el stock de cada componente
- Fórmula: `stock_componente -= cantidad_componente × cantidad_vendida`
- Ejemplo: Si vendes 2 "Pan Cachanchas x 5 Und" (compuesto por 5 unidades de "Pan Cachangas"), se descuentan 10 unidades de "Pan Cachangas"

---

## 11. Impresión de Cajón de Efectivo

### Flujo

```
Usuario clickea "Caja" en restaurante o POS
  → POST /pos/open-drawer
      → Backend devuelve config de impresora Caja + comando base64
  → fetch a http://localhost:9100/print
      → mode: no-cors
      → Content-Type: application/x-www-form-urlencoded
      → body: printer=NAME&data=BASE64&mode=escpos

Apertura automática en POS:
  → PosController::store() con payment_method = EFECTIVO
      → abre el cajón vía GET http://localhost:9100/open-drawer (printer=NAME o ip+port)
      → try/catch: si no hay print server o impresora caja, no rompe la venta
```

### Comando ESC/POS

```
1B 40        // INIT
1B 70 00 32 FF  // Drawer kick pin 2, timing 50ms/255ms
```

---

## 12. Dashboard

### Resumen del Mes

| Indicador | Fuente |
|-----------|--------|
| Ventas del mes | Suma de invoices del mes actual |
| Crecimiento vs mes anterior | Comparación con mes anterior |
| Total documentos | Conteo del mes |
| Aceptados SUNAT | Conteo con estado ACEPTADO |
| Pendientes | Conteo con estado PENDIENTE/ENVIADO |
| Gráfico 30 días | Ventas diarias del último mes |
| Top productos | Productos más vendidos del mes |

---

## 13. Componentes JavaScript

### 13.1 Polling (Tiempo Real sin WebSocket)

| Vista | Función | Intervalo |
|-------|---------|-----------|
| Restaurante | `pollRestaurantData()` | 10 segundos (también al cargar; pedidos + bloqueos) |
| Restaurante | `pollPrintServer()` | 10 segundos (solo si hay badge, modo impresión; también al cargar) |
| KDS (Cocina) | `loadKitchenOrders()` | 5 segundos (solo en Modo KDS) |

> **Nota**: `handlePollResponse()` redirige a `/login` si el polling recibe **401** (sesión expirada). Al actualizar el estado de una mesa, `pollRestaurantData` usa `setTableCardState()` (en vez de sobrescribir `className`) para **preservar la clase `locked-by-other`** y no borrar el bloqueo de otro usuario. En modo `print` (`companies.order_mode`) el menú oculta los ítems "KDS Cocina/Cocina 2/Bar", `loadKitchenOrders` no arranca (o se detiene en vivo vía `getKitchenOrders.order_mode`, mostrando "KDS INACTIVO") y las acciones KDS (`markKitchenReady`/`deliverKitchenOrder`/`completeOrder`) responden **400**. El aviso "KDS INACTIVO" incluye un botón **Reintentar** (`location.reload()`) para retomar el polling tras reactivar el modo (en inactivo no hay ninguna petición en segundo plano). El modo se cachea con `Company::orderMode()`/`mainCompanyId()` (`rememberForever`), invalidado por `Company::clearCache()` en `toggleMode` y en cambios de empresa (store/update/destroy/setMain).

### 13.2 Funciones Globales del Restaurante

| Función | Propósito |
|---------|-----------|
| `selectTable(tableId)` | Selecciona mesa y abre modal |
| `loadOrder(orderId)` | Carga datos del pedido |
| `renderOrder(order)` | Renderiza items del pedido |
| `addProductToOrder(productId)` | Muestra modal de cantidad |
| `confirmAddItem()` | Envía POST para agregar producto |
| `sendToKitchen()` | Envía pedido a cocina |
| `showPrebillOptions(event)` | Muestra selector de impresora para precuenta |
| `printPrebillTo(printerKey)` | Imprime precuenta en impresora seleccionada |
| `showMoveTableModal()` | Muestra modal para mover mesa |
| `selectMoveTable(targetTableId)` | Envía POST para mover pedido |
| `showChargeModal()` | Muestra modal de cobro |
| `processCharge()` | Procesa el cobro |
| `openCashDrawer()` | Abre cajón de efectivo |
| `cancelOrder()` | Anula pedido |
| `searchProducts(query)` | Búsqueda de productos en tiempo real |
| `filterProducts(categoryId)` | Filtra productos por categoría |
| `pollRestaurantData()` | Polling de pedidos activos y bloqueos de mesas |
| `unlockAllTables()` | Desbloquea todas las mesas (admin/cajero) |
| `completeOrder(orderId)` | Marca pedido como completado desde KDS |

---

## 14. Seeders

| Seeder | Datos que crea |
|--------|---------------|
| `AdminUserSeeder` | Empresa demo + usuarios admin |
| `SuperAdminSeeder` | Usuario Cajero (Caja@gmail.com) |
| `TestUsersSeeder` | Usuarios demo (admin, mozo, user) + roles en pivot |
| `SeriesSeeder` | Series F001, B001, NV01, FC01, BC01, FD01, BD01 |
| `SunatProductSeeder` | Catálogo de productos SUNAT (`sunat_products`, usado en XML) |
| `PermissionsSeeder` | 46 permisos + roles (admin, mozo, cajero, user) |
| `PrinterSeeder` | 8 slots de impresora: cocina-1, cocina-2, bar-1, precuenta, precuenta2, precuenta3, caja, autopedido |
| `UbigeoSeeder` | 1874 registros de ubigeos |
| `CustomerSeeder` | Cliente "Clientes Varios" (DNI 88888888) |
| `DatabaseSeeder` | Ejecuta todos los anteriores |

---

## 15. Rutas API

### 15.1 Públicas

| Método | Ruta | Propósito |
|--------|------|-----------|
| GET | `/ubigeo/departamentos` | Lista departamentos |
| GET | `/ubigeo/provincias` | Provincias por departamento |
| GET | `/ubigeo/distritos` | Distritos |
| GET | `/ubigeo/by-codigo` | Ubigeo por código |
| GET | `/decolecta/search` | Búsqueda de clientes SUNAT |

### 15.2 Autenticadas (auth)

| Método | Ruta | Propósito |
|--------|------|-----------|
| GET | `/restaurant` | Vista restaurante |
| GET | `/restaurant/kitchen` | Vista KDS |
| GET | `/restaurant/poll` | Polling restaurante (pedidos + bloqueos) |
| GET | `/restaurant/kitchen-orders` | Polling KDS |
| POST | `/restaurant/tables/{id}/open` | Abrir mesa |
| POST | `/restaurant/tables/{id}/lock` | Bloquear mesa |
| POST | `/restaurant/tables/{id}/unlock` | Desbloquear mesa |
| POST | `/restaurant/tables/unlock-all` | Desbloquear todas (admin/cajero) |
| POST | `/restaurant/orders/{id}/items` | Agregar producto |
| POST | `/restaurant/orders/{id}/send-to-kitchen` | Enviar a cocina |
| POST | `/restaurant/orders/{id}/charge` | Cobrar |
| POST | `/restaurant/orders/{id}/cancel` | Anular |
| POST | `/restaurant/orders/{id}/move-table` | Mover mesa |
| POST | `/restaurant/orders/{id}/print-prebill/{key}` | Imprimir precuenta |
| POST | `/restaurant/kitchen/{orderId}/complete` | Completar pedido desde KDS |
| GET | `/pos` | Vista POS |
| POST | `/pos` | Procesar venta |
| POST | `/pos/open-drawer` | Abrir cajón |
| GET | `/cashregisters` | Gestión de caja (permiso `view_cashregisters`) |
| POST | `/cashregister/open` | Abrir caja (permiso `open_cashregister`) |
| POST | `/cashregister/close` | Cerrar caja (permiso `close_cashregister`) |

### 15.3 Administrativas (middleware admin o permisos)

> **Nota de permisos:** las rutas de comprobantes (`/invoices*`), resúmenes diarios (`/sunat-summaries*`) y documentos especiales (`/documents/{tipo}`) NO usan middleware admin: se protegen con el Gate `permission` (`$this->authorize('permission', '...')`). Roles: `admin`/`superadmin` siempre pasan; **cajero** tiene `view_invoices`, `create_invoices` y `send_sunat`; **mozo/user** no tienen estos permisos (user ya no ve el módulo). El resto de rutas de esta sección usan middleware `admin` (`IsAdmin`).

| Método | Ruta | Propósito |
|--------|------|-----------|
| GET | `/products` | Lista productos |
| POST | `/products/{id}/duplicate` | Duplicar producto |
| GET | `/products/composite/create` | Formulario crear producto compuesto |
| POST | `/products/composite/store` | Guardar producto compuesto |
| GET | `/products/{id}/composite/edit` | Formulario editar producto compuesto |
| PUT | `/products/{id}/composite/update` | Actualizar producto compuesto |
| GET | `/products/inventory-report` | Reporte de inventario |
| GET | `/products/inventory-report/excel` | Exportar inventario a Excel |
| GET | `/products/inventory-report/pdf` | Exportar inventario a PDF |
| GET | `/invoices` | Lista comprobantes (permiso `view_invoices`) |
| GET | `/invoices/{id}/send` | Enviar a SUNAT (permiso `send_sunat`) |
| GET/POST | `/invoices/{id}/credit-note` | Nota de Crédito (permiso `send_sunat`) |
| GET/POST | `/invoices/{id}/debit-note` | Nota de Débito (permiso `send_sunat`) |
| DELETE | `/invoices/{id}` | Dar de baja en SUNAT (permiso `send_sunat`) |
| GET | `/invoices/{id}/generate-despatch` | Generar guía desde factura (permiso `send_sunat`) |
| GET | `/sunat-summaries` | Resúmenes diarios (permiso `send_sunat`) |
| POST | `/sunat-summaries/check-all` | Consultar tickets pendientes (permiso `send_sunat`) |
| POST | `/sunat-summaries/send-daily` | Enviar resumen diario (permiso `send_sunat`) |
| POST | `/sunat-summaries/retry-pending` | Reenviar pendientes (permiso `send_sunat`) |
| GET/POST | `/documents/{tipo}` | Documentos especiales (R/T/P) (permiso `send_sunat`) |
| GET | `/printers` | Configurar impresoras |
| GET | `/printers/queue` | Cola de impresión |
| POST | `/companies/{id}/certificate` | Subir certificado |
| POST | `/precuadre/toggle` | Activar/desactivar el botón Precuadre en Caja (grupo admin) |
| POST | `/cashregisters/{id}/print-precuadre` | Imprimir precuadre de la caja vigente en la impresora Caja (permiso `view_cashregisters`) |
| GET | `/sunat-padron` | Vista padrón SUNAT |
| POST | `/sunat-padron/download` | Descargar padrón |
| GET | `/series` | Series de comprobantes |

---

## 16. Comandos Artisan

| Comando | Propósito |
|---------|-----------|
| `php artisan print:process-queue` | Procesa cola de impresión |
| `php artisan config:clear` | Limpia cache de configuración |
| `php artisan view:clear` | Limpia cache de vistas |
| `php artisan route:clear` | Limpia cache de rutas |
| `php artisan cache:clear` | Limpia cache de Laravel |
| `php artisan migrate` | Ejecuta migraciones |
| `php artisan db:seed` | Ejecuta seeders |
| `php artisan key:generate` | Genera APP_KEY |
| `php artisan route:list` | Lista rutas |
| `php artisan optimize` | Optimiza rendimiento |

---

## 17. Solución de Problemas Comunes

| Error | Causa | Solución |
|-------|-------|----------|
| `MissingAppKeyException` | APP_KEY inválida o cache desactualizado | `php artisan key:generate && php artisan config:clear` |
| `Duplicate entry for key 'products_company_id_codigo_unique'` | Código duplicado al duplicar producto | Corregido con `getNextProductCode()` que busca el código más alto |
| `Column 'company_id' cannot be null` | Usuario sin empresa asignada | `php artisan db:seed` o asignar manualmente |
| `Connection refused localhost:8080` | Reverb configurado sin servidor corriendo | Cambiar `BROADCAST_DRIVER=log` en `.env` |
| Print Server no responde | Quick Edit Mode de Windows | Usar `disable-quick-edit.ps1` o `start-hidden.vbs` |
| Cash drawer no abre | CORS bloqueando fetch local | Usar `mode: no-cors` + `Content-Type: application/x-www-form-urlencoded` |

---

## 18. Print Server Node.js (Referencia Rápida)

### Instalación en Cliente

```bash
cd print-server-node
npm install
```

### Inicio

| Método | Comando | Ventana |
|--------|---------|---------|
| Visible | `start.bat` | Sí (con autoreinicio) |
| Minimizado | `start-minimized.vbs` | Minimizada |
| Oculto | `start-hidden.vbs` | No (recomendado) |

### Acceso Directo + Inicio Automático

```bash
install.bat
```

### Endpoints

```bash
# Verificar estado
curl http://localhost:9100/status

# Listar impresoras
curl http://localhost:9100/printers

# Imprimir
curl -X POST http://localhost:9100/print \
  -H "Content-Type: application/json" \
  -d '{"printer":"EPSON","data":"BASE64","mode":"escpos"}'

# Abrir cajón
curl "http://localhost:9100/open-drawer?printer=EPSON"
# o
curl "http://localhost:9100/open-drawer?ip=192.168.1.100&port=9100"
```

---

## 19. Glosario

| Término | Significado |
|---------|-------------|
| KDS | Kitchen Display System (pantalla de cocina) |
| ESC/POS | Lenguaje de comandos para impresoras térmicas |
| CP850 | Code Page 850 (encoding latino para impresoras) |
| SUNAT | Superintendencia Nacional de Aduanas y Administración Tributaria |
| Greenter | Librería PHP para facturación electrónica SUNAT |
| IGV | Impuesto General a las Ventas (18% o 10.5%) |
| NV | Nota de Venta (comprobante sin envío SUNAT) |
| CDR | Constancia de Recepción SUNAT |
| .p12/.pfx | Formato de certificado digital |
| SOAP | Protocolo de comunicación con SUNAT |
| MYPE | Micro y Pequeña Empresa (IGV reducido 10.5%) |
| Quick Edit Mode | Modo de consola Windows que congela procesos al hacer clic |
| Raw Printing | Envío de datos directamente al puerto de la impresora |
| Drawer Kick | Comando ESC/POS para abrir cajón de efectivo |

---

## 19. Procedimientos Detallados

### 19.1 Instalación del Sistema

```bash
git clone <repo> facturafacil
cd facturafacil
composer install
cp .env.example .env   # configurar DB
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan storage:link
cd print-server-node
npm install
```

En el cliente: `git pull` para actualizar. Los seeders crean empresa demo, usuarios, productos, series, impresoras, ubigeos y cliente por defecto.

---

### 19.2 Ciclo Completo del Pedido (Restaurante)

#### 19.2.1 Abrir Mesa

```
POST /restaurant/tables/{id}/open
→ RestaurantController::openTable()
   1. Busca orden activa para la mesa
   2. Si existe: la retorna (no duplica)
   3. Si no: crea RestaurantOrder con order_number (P-YYYYMMDD-NNNN), status OPEN
   4. Marca mesa como OCCUPIED
```

#### 19.2.2 Seleccionar Mesa (Frontend)

```
selectTable(tableId) [JS]:
   1. Lee data-order-id de la tarjeta de mesa
   2. Si tiene orden: loadOrder(orderId)
   3. Si no: openTable(tableId)
   4. Muestra modal lateral con tabs: Productos | Pedido
```

#### 19.2.3 Buscar Productos

```
searchProducts(query) [JS] — filtra productsData en tiempo real:
   - Busca SOLO en descripcion (nombre del producto)
   - Compatible con filtro por categoría (ambos se aplican simultáneamente)
   - (Nota: la búsqueda por código / código de barras solo existe en el POS, §19.3)
```

#### 19.2.4 Agregar Producto al Pedido

```
addProductToOrder(productId) [JS] → modal de cantidad + notas
confirmAddItem() [JS] → POST /restaurant/orders/{id}/items
→ addItem() [PHP]:
   1. Valida: product_id existe, quantity ≥ 0.01, notes ≤ 500 chars
   2. Busca producto y orden
   3. Busca item existente PENDING con mismo product_id Y misma nota
   4. Si existe: suma cantidad
   5. Si no: crea nuevo item con product_name, quantity, unit_price (=product.precio),
      total = unit_price × quantity, kitchen_status = PENDING, kds_destination
   6. Recalcula totales vía updateOrderTotals()
```

#### 19.2.5 Modificar Item

```
PUT /restaurant/orders/items/{id}
→ updateItem() [PHP]:
   1. Si quantity_delta: suma/resta (mínimo 0.1)
   2. Si quantity: establece cantidad exacta
   3. Si notes: actualiza notas
   4. Recalcula total = quantity × unit_price
   5. Recalcula totales de la orden
```

#### 19.2.6 Eliminar Item (Anular)

```
DELETE /restaurant/orders/items/{id}
→ removeItem() [PHP]:
   0. Si el item tiene paid_invoice_id: se bloquea (ya facturado, A4)
   1. Si el item está PENDING (no enviado a cocina/KDS): se elimina físicamente (DELETE) y no cuenta como línea eliminada en caja
    2. Si el item está SENT/READY/DELIVERED: requiere admin_password (usuario autenticado con permiso `authorize_cancel_orders`, verificado con su propia contraseña)
   3. Verifica contraseña con Hash::check()
   4. cancelled_from = estado actual (ej: SENT)
   5. cancelled_at = now()
   6. cancelled_by = auth()->id()
   7. kitchen_status = CANCELLED
   8. Si modo impresión: genera ticket de anulación
   9. Si todos los items cancelados: orden → CANCELLED, mesa → AVAILABLE
```

#### 19.2.7 Enviar a Cocina

```
sendToKitchen() [JS] → confirmación → POST
→ sendToKitchen() [PHP]:
   1. Obtiene items PENDING
   2. Cada item: kitchen_status = SENT, sent_to_kitchen_at = now()
   3. Asigna kds_destination desde producto
   4. Orden: status = SENT_TO_KITCHEN
   5. Si modo impresión: genera tickets ESC/POS agrupados por destino
      (cocina-1, cocina-2, bar-1) con: *** COCINA *** + pedido, mesa, hora, items
   6. Cache: marca actualización para polling
```

#### 19.2.8 KDS (Kitchen Display System)

```
Vista: GET /restaurant/kitchen
Polling: setInterval(loadKitchenOrders, 5000)

loadKitchenOrders() [JS]:
   1. GET /restaurant/kitchen-orders?_=timestamp&kds={cocina|cocina2|bar}
   2. Agrupa órdenes: OPEN (Pendientes), SENT_TO_KITCHEN (Enviados), READY (Listos)
   3. Renderiza tarjetas con pedido, mesa, hora, mozo e items
   4. Alerta sonora si hay nuevos pedidos

Marcar LISTO:
POST /restaurant/kitchen/{orderId}/ready → markKitchenReady()
   → Todos los items SENT/PENDING → READY, orden → READY

Marcar ENTREGADO:
POST /restaurant/kitchen/{orderId}/deliver → deliverKitchenOrder()
   → Todos los items SENT/READY → DELIVERED, orden → DELIVERED
```

#### 19.2.9 Cobrar Pedido

```
showChargeModal() [JS]:
   - Cliente por defecto: "Clientes Varios" (DNI 88888888)
   - Al abrirse refresca la lista con GET /restaurant/customers (sin la caché de 5 min del index)
   - Las opciones del buscador se seleccionan con onmousedown (el blur del input ya no las oculta antes del click)
   - Totales con IGV dinámico
   - Botón: "COBRAR S/ xxx.xx"

processCharge() [JS] → POST /restaurant/orders/{id}/charge
→ chargeOrder() [PHP]:
   0. Antes de imprimir: toast con el estado SUNAT (`data.sunat`) — verde ACEPTADA, rojo RECHAZADA, amarillo pendiente; las boletas indican que van al Resumen Diario
   1. Verifica: usuario no mozo
   2. Verifica: caja abierta en la empresa
   3. Verifica: orden no OPEN, tiene items
   4. Obtiene IGV rate: $company->getIgvRate()
   5. Busca/crea Serie para el tipo de documento
   6. Calcula: subtotal = total / (1 + igvRate), igv = total - subtotal
   7. Crea Invoice con tipo_documento, serie, número, fechas, montos
   8. Por cada item del pedido crea InvoiceItem:
      - precio_unitario = round(unit_price / (1 + igvRate), 2)  ← sin IGV
      - precio_venta = unit_price × quantity  ← con IGV × cantidad
      - igv_percent = round(igvRate × 100, 2)  ← con 2 decimales
   9. Descuenta stock (permite negativo)
   10. Incrementa serie
   11. Orden → COMPLETED, mesa → AVAILABLE
   12. Actualiza caja registradora
   13. Responde: { success, invoice_id, full_number, total }

Respuesta [JS]:
   showConfirm("¿Desea imprimir el comprobante?")
   - Sí: window.open /pos/print/{invoice_id}/80mm → recarga
   - No: solo recarga
```

#### 19.2.10 Precuenta

```
showPrebillOptions(event) [JS] → overlay modal con 3 opciones:
   - Precuenta (precuenta)
   - Precuenta 2 (precuenta2)
   - Precuenta 3 (precuenta3)

printPrebillTo(printerKey) [JS]:
   POST /restaurant/orders/{id}/print-prebill/{key}
   → printPrebillTo() [PHP]: genera ticket ESC/POS con cabecera de la empresa (nombre/RUC/dirección/teléfono/email vía `buildPrebillHeader()`) + items (activos, no pagados) + IGV dinámico + pie "Esto no es un comprobante de venta, si desea pedir boleta o factura escriba sus datos."
```
**Ambas precuentas (PDF `printPrebill()` y térmica `printPrebillTo()`) muestran los datos de la empresa en la parte superior** (`nombre_comercial ?: razon_social`, RUC, dirección, teléfono, email) **y el aviso al pie**; además filtran la lista de items: solo muestran items con `kitchen_status != CANCELLED` y `paid_invoice_id NULL`; `prebillTicket()` y `prebill.blade.php` re-filtran por seguridad. Los totales ya son el remanente (`updateOrderTotals()` excluye pagados).

#### 19.2.11 Anular Pedido Completo

```
cancelOrder() [JS] → confirmación → POST /restaurant/orders/{id}/cancel
→ cancelOrder() [PHP]:
   1. Verifica: usuario no mozo
    2. Si tiene items SENT/READY/DELIVERED: requiere admin_password (usuario autenticado con permiso `authorize_cancel_orders`, verificado con su propia contraseña)
   3. Por cada item:
      - cancelled_from = kitchen_status actual
      - cancelled_at = now(), cancelled_by = auth()->id()
      - kitchen_status = CANCELLED
   4. Orden → CANCELLED, mesa → AVAILABLE
   5. Los items aparecen en "Líneas Eliminadas" del reporte de caja
```

#### 19.2.12 Mover Mesa

```
showMoveTableModal() [JS]:
   - Lista todas las mesas de todos los pisos (excluye actual)
   - Muestra estado: Disponible (verde) / Ocupada (amarillo)
   - Clic en mesa destino → confirmación

selectMoveTable(targetTableId) [JS]:
   POST /restaurant/orders/{id}/move-table
   → moveTable() [PHP]:
   1. Valida: mesa destino sin pedido activo
   2. Cambia table_id de la orden
   3. Mesa anterior → AVAILABLE (si no tiene otras órdenes activas)
   4. Mesa nueva → OCCUPIED
```

---

### 19.3 POS (Punto de Venta)

```
Vista: GET /pos → verifica caja abierta (sin filtrar por usuario)
   - Búsqueda por nombre o código de barras (letras→descripción, números→código_barras)
   - Carrito de compras
   - Selector: cliente, tipo documento (Boleta/Factura/NV), método de pago

Procesar venta:
POST /pos → PosController::store()
   1. Verifica caja abierta
   2. Obtiene: customer_id, document_type, payment_method, items del JSON
   3. Busca/crea serie + número correlativo
   4. Calcula IGV dinámico
   5. Crea Invoice + InvoiceItems
   6. Descuenta stock
   7. Actualiza caja registradora
   8. Redirige a página de éxito

Abrir cajón de efectivo:
POST /pos/open-drawer → devuelve { data: base64, printer, ip, port, type }
   JS envía fetch a http://localhost:9100/print (mode: no-cors, form-urlencoded)
```

Vender sin stock:
- Opción **"Permitir vender productos sin stock"** en Configuración de Punto de Venta (`/pos-settings`).
- Flag: `settings.pos_allow_sale_without_stock` (`Setting::allowPosSaleWithoutStock()`).
- Activado: el POS permite agregar y aumentar productos con stock 0 o negativo; la venta se registra y el stock queda negativo (el backend ya lo permitía).
- Desactivado: el POS bloquea con "Sin stock" / "Stock insuficiente".
- Aplica solo al POS; Restaurante, Kiosko y autopedido no validan stock.

---

### 19.4 Caja Registradora

#### 19.4.1 Abrir Caja

```
POST /cashregister/open
→ open() [PHP]:
   1. Autoriza: permiso open_cashregister
   2. company_id = Company::getMainCompany()->id
      (sistema mono-empresa; el campo company_id del request se envía pero se ignora)
   3. Verifica que no haya otra caja abierta en la empresa
   4. Crea registro con: monto_apertura, referencia, user_id, fecha_apertura, estado=ABIERTA
```

#### 19.4.2 Cerrar Caja

```
POST /cashregister/close
→ close() [PHP]:
   1. Autoriza: permiso close_cashregister
   2. Valida: monto_cierre requerido
   3. Verifica: caja no esté ya cerrada
   4. Verifica: no mesas abiertas en restaurante
   5. Obtiene ventas del periodo filtrando por datetime exacto:
      CONCAT(fecha_emision, ' ', hora_emision) BETWEEN apertura AND cierre
   6. Calcula totales por método de pago (Efectivo, Tarjeta, Yape, Plin, Otro)
   7. Calcula totales por tipo documento (Facturas, Boletas, NV)
   8. Actualiza registro con todos los montos + estado CERRADA
   9. Redirige a resumen
```

#### 19.4.3 Reporte de Líneas Eliminadas

```
Se generan desde restaurant_order_items con:
   - kitchen_status = CANCELLED
   - cancelled_from IN (SENT, READY, DELIVERED)
   - cancelled_at BETWEEN fecha_apertura AND fecha_cierre

Muestra: x{cantidad} - {producto} - {usuario que canceló} {hora}
```

#### 19.4.4 Precuadre

```
Con caja ABIERTA, botón "Precuadre" (junto a "Cerrar Caja") en /cashregisters:
POST /cashregisters/{id}/print-precuadre → printPrecuadre() [PHP]:
   1. Autoriza: permiso view_cashregisters
   2. Rechaza cajas CERRADA
   3. preparePrintData() → getCashRegisterData() (fecha_cierre temporal = ahora) + desglose por método de pago
   4. Imprime PlainTextTicket::cashRegisterSummary(..., 'PRECUADRE') en la impresora destino "Caja"
   5. NO modifica el estado de la caja

Visibilidad del botón: toggle "Precuadre" en /companies → flag global `precuadre_enabled`
(tabla `settings`, `Setting::isPrecuadreEnabled()`); ruta `POST /precuadre/toggle` (`PrecuadreSettingController`).
```

---

### 19.5 Facturación Electrónica SUNAT

```
Crear factura/boleta/NV:
POST /invoices → InvoiceController::store()
   1. Valida tipo_documento, serie, cliente, items
   2. Factura (01): cliente debe tener RUC 11 dígitos
   3. Boleta (03): acepta DNI o RUC
   4. Por cada item: precio_venta = cantidad × precio_con_igv
   5. Crea Invoice + InvoiceItems con IGV dinámico

Enviar a SUNAT:
GET /invoices/{id}/send → InvoiceController::sendToSunat()
   - NV: no se envía a SUNAT
   - Boleta (03): SummaryService::sendBoletaToSummary() (Resumen Diario)
   - Factura (01): GreenterService::sendInvoice() (BillSender)
   1. setupSee() carga certificado PEM-first (busca {ruc}_certificate.pem; fallback .p12 con contraseña) + SOAP credentials
   2. Construye XML firmado con Greenter
   3. Envía vía SOAP según entorno (Beta/Producción)
   4. Recibe CDR, extrae digest value
   5. PDF/QR se generan bajo demanda: /invoices/{id}/pdf y /invoices/{id}/ticket
   6. Actualiza estado del comprobante

PDF: GET /invoices/{id}/pdf → A4
Ticket: GET /invoices/{id}/ticket → 80mm
Nota de Crédito: GET/POST /invoices/{id}/credit-note
```

---

### 19.6 Productos

```
Crear: GET /products/create → genera código PRODxxxxx automático
Store: POST /products → guarda con validaciones (codigo required|max:50; la unicidad de codigo
se impone por el índice compuesto único (company_id, codigo) en BD, no por regla unique)

Duplicar:
POST /products/{id}/duplicate
→ duplicate() [PHP]:
   1. Genera nuevo código (getNextProductCode() busca el número más alto)
   2. Copia todos los campos excepto:
      - código: nuevo secuencial
      - descripción: original + " (Duplicado)"
      - stock: 0
   3. Redirige a edición del duplicado

Importar desde Excel:
POST /products/import → ProductController::importStore()
   1. Lee archivo .xlsx/.xls/.csv
   2. Detecta columnas por nombre (codigo, descripcion, precio, precio_compra, stock, etc.)
   3. Por cada fila: crea producto o salta si ya existe
   4. Crea categorías automáticamente si no existen
   5. Reporta: creados, omitidos, errores

Columnas aceptadas en importación:
- codigo (opcional, se genera automáticamente si está vacío)
- codigo_barras (opcional)
- descripcion (obligatorio)
- precio (opcional, valor por defecto: 0)
- precio_compra (opcional, valor por defecto: 0)
- stock (opcional, valor por defecto: 0)
- tipo_afectacion (opcional, valores: GRA, EXO, INA, EXE)
- umedida (opcional, valores: NIU, KGM, LTR, etc.)
- categoria (opcional, se crea automáticamente si no existe)
- codigo_sunat (opcional, ej: 53121801, 53121605, 51121701, etc.)
- kds_destination (opcional, valores: cocina, cocina2, bar)

Plantilla de importación:
GET /products/import/template → downloadTemplate()
   Genera archivo Excel con encabezados:
   codigo, codigo_barras, descripcion, precio, precio_compra, stock, tipo_afectacion, umedida, categoria, codigo_sunat, kds_destination

Productos Compuestos:
GET /products/composite/create → Formulario crear producto compuesto
POST /products/composite/store → Guardar producto compuesto
   1. Valida que los componentes no sean productos compuestos
   2. Crea producto con is_composite = true, stock = 0
   3. Crea registros en product_components (parent_product_id, component_product_id, quantity)
   4. Cache: invalida restaurant_products_{companyId}

GET /products/{id}/composite/edit → Formulario editar producto compuesto
PUT /products/{id}/composite/update → Actualizar producto compuesto
   1. Actualiza campos del producto
   2. Elimina componentes antiguos
   3. Crea nuevos componentes

Lógica de descuento de stock en ventas:
- Si producto.is_composite:
    Por cada componente:
      stock_componente -= cantidad_componente × cantidad_vendida
- Si no es compuesto:
    stock -= cantidad_vendida
```

---

### 19.7 Compras

```
Vista: GET /purchases
Crear: GET /purchases/create → formulario
   - Búsqueda de productos en tiempo real (código o descripción)
   - Proveedor, tipo documento, fecha

POST /purchases → PurchaseController::store()
   1. Valida tipo_documento, proveedor, fecha
   2. Por cada item:
      - Incrementa stock: $product->stock += $cantidad
      - Crea PurchaseItem
   3. Crea Purchase
```

---

### 19.8 Dashboard

```
GET /dashboard → DashboardController::index()
   - Ventas del mes (SUM de invoices no anuladas; incluye NV — son ventas reales, documento por defecto del restaurante)
   - Crecimiento vs mes anterior (%)
   - Total documentos, Aceptados SUNAT, Pendientes
   - Distribución: Facturas, Boletas, NV
   - Gráfico de ventas diarias últimos 30 días
   - Top 5 productos más vendidos del mes
   - Últimos 10 documentos emitidos
```

---

### 19.9 Impresión (Server-Side)

#### 19.9.1 Arquitectura

```
Controlador PHP → PrintService::printXxx()
   → queuePrint(): crea PrintJob (status: pending)
   → processQueue(): envía HTTP POST a localhost:9100/print

Tarea programada (cada 1 min):
php artisan print:process-queue
   → Busca PrintJobs con status pending/failed (intentos < 3)
   → Envía al Print Server
   → Éxito: status = completed | Falla: status = failed
```

#### 19.9.2 Print Server (Node.js - localhost:9100)

```
server.js — Express en puerto 9100:
   - CORS para todos los orígenes + Private Network Access
   - Disable Quick Edit Mode (evita congelamiento al hacer clic)
   - Auto-reinicio en caso de fallo (loop en start.bat)

Recepción: { printer: "EPSON", data: "BASE64", mode: "escpos" }
Opción local (USB): powershell raw-print.ps1 -printerName "EPSON" -filePath "temp.bin"
Opción red: socket TCP a IP:9100 con datos raw
Encoding: detecta UTF-8, convierte a CP850, inserta ESC t 0x02
```

#### 19.9.3 Formatos de Tickets (PlainTextTicket)

| Método | Contenido |
|--------|-----------|
| `kitchenTicket()` | **COCINA** + pedido, mesa, hora, items |
| `prebillTicket()` | **PRECUENTA** + cabecera con datos de la empresa (nombre/RUC/dirección/teléfono/email) + items activos (excluye `CANCELLED` y `paid_invoice_id` ≠ NULL), subtotal, IGV dinámico, total + pie "Esto no es un comprobante de venta, si desea pedir boleta o factura escriba sus datos." |
| `cancelNotificationGrouped()` | **ANULACIÓN COCINA** + items + usuario |
| `invoiceTicket()` | No usado (stub, devuelve vacío). El comprobante se imprime por PDF de Greenter (`generatePdf`/`generateTicketPdf`); `PrintService::printInvoice()` no encola si el ticket es vacío |
| `cashRegisterSummary()` | Resumen completo de caja (título configurable: `CIERRE DE CAJA` \| `PRECUADRE`) |

---

### 19.10 Polling (Tiempo Real sin WebSocket)

```
Restaurante:  pollRestaurantData() [JS] → cada 10s (pedidos + bloqueos)
KDS:           loadKitchenOrders() [JS] → cada 5s
Print Server:  pollPrintServer() [JS] → cada 10s

Cache usado para señalización:
   kitchen_updated_{companyId} = timestamp
   restaurant_updated_{companyId} = timestamp
```

---

### 19.11 Eventos

```
KitchenOrderUpdated:
   - Se dispara via event() en la mayoría de métodos que modifican pedidos
     (removeItem, sendToKitchen, markItemReady, moveTable, cancelOrder,
      markKitchenReady, deliverKitchenOrder, chargeOrder, splitChargeOrder, kioskSendToKitchen)
   - addItem, updateItem y saveOrderNotes NO lo disparan (el polling del KDS cada 5s los cubre)
   - Ya no implementa ShouldBroadcast (eliminado para evitar error de conexión)
   - El polling del frontend es el único mecanismo de tiempo real
```

---

### 19.12 Seeders (Datos Iniciales)

```
php artisan db:seed → ejecuta en orden:

1. AdminUserSeeder     → Empresa demo + usuarios admin
2. SuperAdminSeeder    → Cajero (Caja@gmail.com / 222938)
3. TestUsersSeeder     → Usuarios demo (admin, mozo, user)
4. SeriesSeeder        → F001, B001, NV01, FC01, BC01, FD01, BD01
5. SunatProductSeeder  → Catálogo de productos SUNAT (`sunat_products`, usado en XML)
6. PermissionsSeeder   → 46 permisos + roles (admin, mozo, cajero, user)
7. PrinterSeeder       → 8 slots de impresora (cocina, bar, precuenta, caja, autopedido)
8. UbigeoSeeder        → 1874 registros de ubigeos
9. CustomerSeeder      → "Clientes Varios" (DNI 88888888)

---

### 19.13 Reporte de Inventario

```
Vista: GET /products/inventory-report
Menú: Productos → Reporte de Inventario

Muestra:
- Tarjetas de resumen: Total Productos, Total Stock, Valor Venta, Valor Costo
- Tabla con columnas: Código, Descripción, Categoría, Stock, Precio Compra, Precio Venta, Valor Total (Venta), Valor Total (Costo)
- Filtro por categoría (select)
- Botones de exportación: Excel, PDF

Exportar a Excel:
GET /products/inventory-report/excel
→ inventoryReportExcel() [PHP]:
   1. Obtiene productos activos filtrados por categoría
   2. Genera archivo XLSX con PhpSpreadsheet
   3. Descarga automática

Exportar a PDF:
GET /products/inventory-report/pdf
→ inventoryReportPdf() [PHP]:
   1. Obtiene productos activos filtrados por categoría
   2. Genera PDF con Mpdf
   3. Descarga automática

Cálculos:
- Valor Total (Venta) = stock × precio
- Valor Total (Costo) = stock × precio_compra
- Total Stock = SUM(stock)
- Total Productos = COUNT(*)

Campo precio_compra:
- Se actualiza automáticamente en cada compra (PurchaseController::store)
- Se puede ingresar manualmente al crear/editar producto
- Default: 0
```

### 19.14 Generar Etiquetas de Productos (dic-2026)

```
Menú: Productos → Generar Etiquetas
Vista: GET /products/labels (products.labels.index)
PDF: POST /products/labels/pdf (products.labels.pdf)

Controlador: ProductLabelController (index, pdf)
Servicio: ProductLabelService
Librería de código de barras: picqer/php-barcode-generator (Code 128 en PNG embebido)

Cada etiqueta incluye descripción, precio (S/ con 2 decimales) y código de barras Code 128.
Si el producto no tiene codigo_barras, se imprime su código interno.

Medidas estándar disponibles:
- 32 x 25 mm (1.3" x 0.75") · artículos pequeños / abarrotes chicos
- 33 x 19 mm (1.3" x 0.75") · etiquetas compactas
- 50 x 25 mm (2" x 1") · estándar retail / farmacia / minimarket
- 50 x 30 mm (2" x 1.2") · descripción más larga
- 57 x 32 mm (2" x 1.2") · descripción más larga
- 58 x 40 mm y 60 x 40 mm (2.3" x 1.5") · balanza / supermercado / ropa
- 100 x 50 mm (4" x 2") · almacén / logística / promocional

Formatos de impresión:
- rollo_1: rollo térmico de 1 etiqueta por página (página del tamaño exacto de la etiqueta)
- rollo_2: rollo térmico de 110 mm con 2 columnas (solo medidas de hasta 50 mm de ancho; ideal 50 x 25 mm)
- a4: hoja A4 con cuadrícula automática de etiquetas y guías de corte

Opciones del formulario:
- Selección múltiple de productos activos, filtros por descripción/código/categoría y copias por producto (1 a 500)
- Vista previa PDF en línea o descarga (parámetro accion=ver|descargar)
- Máximo 2000 etiquetas por PDF y descripción ajustada en líneas según la medida
- La configuración se valida en el servidor (medida/forma) y el PDF se genera con Mpdf (salida 'S')
- Layout PDF con divs flotantes y width/height en mm: mPDF no respeta height en tablas/celdas; evitar `page-break-inside:avoid` con floats (duplica filas). A4 calcula `rowsPerPage` y corta con `page-break-before`
- Código de barras PNG (Picqer) requiere GD/Imagick; si falla o el código tiene caracteres no ASCII se registra warning en el log y la etiqueta muestra "SIN CÓDIGO"
- Pruebas: `tests/Unit/ProductLabelServiceTest.php` (medidas, copias, fallback, truncado) y `tests/Feature/ProductLabelPdfTest.php` (PDF completo rollo 1/2 columnas y A4, validaciones)
- Editor gráfico (opcional, `modo_grafico=1` + `diseno` JSON):
  - Vista previa interactiva en `/products/labels`: arrastrar para mover, tirador inferior derecho para redimensionar, panel de propiedades (X/Y/ancho/alto en mm, tamaño de letra en pt, alineación, negrita, texto adicional).
  - Elementos: `descripcion`, `precio`, `codigo` (imagen + texto del código) y `extra` (texto adicional opcional de hasta 80 caracteres).
  - `defaultLayout()` genera posiciones iniciales por medida; `normalizeLayout()` limita coordenadas/tamaños/fuente a la etiqueta.
  - El PDF personalizado se genera con posiciones absolutas mPDF (`pdf_custom.blade.php` + `_custom_label.blade.php`) y `AddPage()` por página; soporta rollo 1/2 columnas y A4.
  - Se conserva compatibilidad backend con `modo_edicion` (`escala_texto`, `escala_codigo`, `texto_extra`) aunque la interfaz usa el editor gráfico.
- Plantillas de etiqueta (`product_label_templates`, migración `2026_12_17_000001`):
  - Campos: `company_id`, `nombre` (máx. 80), `size_key`, `layout_json` (JSON del diseño), `es_predeterminada`, timestamps; índice `(company_id, size_key)`.
  - Modelo `ProductLabelTemplate` (`layout_json` cast array, `es_predeterminada` boolean).
  - `ProductLabelTemplateController`: `store` (`POST /products/labels/templates`), `update` (`PUT /products/labels/templates/{id}`), `destroy` (`DELETE /products/labels/templates/{id}`); responde JSON si `expectsJson()`.
  - Nombre único por empresa + medida; al marcar predeterminada se desmarca la anterior de la misma medida.
  - Permisos en `IsAdmin`: `store` → `create_products`, `update` → `edit_products`, `destroy` → `delete_products`; ver plantillas con `view_products`.
  - En el editor: selector de plantillas de la medida, nombre, checkbox predeterminada, guardar/actualizar/eliminar vía fetch con CSRF; si hay plantilla predeterminada se activa el editor y se carga automáticamente al entrar o cambiar de medida.

Permisos/acceso:
- Rutas en el grupo admin, permitidas por IsAdmin a usuarios con view_products (admin, cajero y consulta)
- Enlace "Generar Etiquetas" dentro del submenú Productos del sidebar
```

---

## 20. Nuevos Módulos y Mejoras (Junio 2026)

### 20.1 Sistema de Bloqueo de Mesas

```
Propósito: Evitar que dos usuarios abran la misma mesa simultáneamente.

Flujo:
1. Usuario hace clic en mesa → POST /restaurant/tables/{id}/lock
   - Si mesa bloqueada por otro → Error "Mesa en uso por [nombre]"
   - Si bloqueo expirado (>5min) → Se libera automáticamente
   - Si libre → Bloquea para el usuario actual → Abre modal

2. Usuario cierra modal → POST /restaurant/tables/{id}/unlock
   - Libera el bloqueo (owner o admin)

3. Polling cada 10s → GET /restaurant/poll (pedidos + bloqueos)
   - Actualiza visual: mesas bloqueadas por otro → borde naranja
   - Libera bloqueos expirados automáticamente

4. Admin/Cajero → Botón "Desbloquear Mesas"
   - POST /restaurant/tables/unlock-all
   - Libera todos los bloqueos de la empresa

Columnas en restaurant_tables:
- locked_by (FK → users, nullable)
- locked_at (timestamp, nullable)

Métodos en RestaurantTable:
- isLocked(): bool
- isLockedBy($userId): bool
- isLockExpired(): bool  (timeout: 5 min)
- lock($userId): void
- unlock(): void

Migración: 2026_06_10_000001_add_lock_to_restaurant_tables
```

### 20.2 Módulo de Series para Facturación Electrónica

```
Tipos de Serie SUNAT:

| Serie | Tipo Documento | Código SUNAT | Uso |
|-------|---------------|--------------|-----|
| F001-F999 | Factura Electrónica | 01 | Ventas con RUC |
| B001-B999 | Boleta Electrónica | 03 | Ventas con DNI |
| NV01-NV99 | Nota de Venta | NV | Ventas internas (sin SUNAT) |
| FC01-FC99 | Nota de Crédito Factura | 07 | Anular/corregir facturas |
| BC01-BC99 | Nota de Crédito Boleta | 07 | Anular/corregir boletas |
| FD01-FD99 | Nota de Débito Factura | 08 | Incrementar monto facturas |
| BD01-BD99 | Nota de Débito Boleta | 08 | Incrementar monto boletas |
| R001-R999 | Retención | 20 | Comprobante de Retención Electrónica |
| T001-T999 | Guía de Remisión | 09 | Guía de Remisión Remitente |
| P001-P999 | Percepción | 40 | Comprobante de Percepción Electrónica |

Validación de formato: [A-Z]{1,2}\d{2,3} (ej: F001, B001, NV01, FC01)
NV no se envía a SUNAT (validación en InvoiceController::sendToSunat)
Vista: GET /series | Crear: GET /series/create | Editar: GET /series/{id}/edit
```

**Actualización diciembre 2026:** `Serie::ensureDefaultsForCompany()` crea las series por defecto (incluye `T001`, `R001` y `P001`) al crear una empresa, en `SeriesSeeder` y en la migración `2026_12_12_000002` para empresas existentes, **sin reiniciar correlativos**. La serie es editable en `/series/{id}/edit` (código y correlativo); **no se permite renombrar si ya tiene comprobantes emitidos**: en ese caso se crea una serie nueva. Validación y unicidad por empresa + tipo de documento.

### 20.3 Módulo de Padrón SUNAT

```
Vista dedicada: GET /sunat-padron
Menú: Empresa → Padrón SUNAT

Muestra información:
- Base SQLite, tamaño, registros, última actualización
- Estado: disponible / no disponible
- Botón: Descargar / Actualizar

Descarga: POST /sunat-padron/download
- No bloquea la petición: registra la solicitud y el proceso corre en segundo plano (evita el error 524 de Cloudflare)
- `sunat:padron-queue` (cada minuto, en segundo plano) ejecuta `php artisan sunat:download-padron`
- El panel consulta el avance en `GET /sunat-padron/status` y muestra barra de progreso
- URL: http://www2.sunat.gob.pe/padron_reducido_ruc.zip
- Extrae el TXT, lo importa a SQLite y elimina el ZIP y el TXT al terminar
- Base resultante: storage/app/padron/sunat_padron.sqlite
- Archivos de control: storage/app/padron/update_request.json, update_status.json y update.lock
- Un bloqueo evita que la tarea semanal y una solicitud del panel corran a la vez

Comandos manuales:
- php artisan sunat:download-padron
- php artisan sunat:import-padron --file=storage/app/padron_reducido_ruc.txt
- php artisan customers:sync-sunat-status

Sincronización de clientes:
- Se ejecuta automáticamente al importar/actualizar el padrón.
- Solo los RUC con estado ACTIVO quedan habilitados.
- Los RUC con otros estados o no encontrados quedan bloqueados para editarse y para emitir facturas/boletas.
- Botón manual: POST /sunat-padron/sync-customers
- Campos en customers: sunat_estado, sunat_condicion, sunat_bloqueado, sunat_checked_at

### 20.4 Facturación Electrónica con Greenter

```
Flujo según tipo de documento:

| Documento | Envío | Servicio |
|-----------|-------|----------|
| Factura (01) | Individual (BillSender) | GreenterService::sendInvoice() |
| Boleta (03) | Resumen Diario (SummarySender) | SummaryService::sendBoletaToSummary() |
| NC Factura (FC01, 07) | Individual (BillSender) | GreenterService::sendCreditNote() |
| NC Boleta (BC01, 07) | Resumen Diario (SummarySender) | sendNoteViaSummary() |
| ND Factura (FD01, 08) | Individual (BillSender) | GreenterService::sendDebitNote() |
| ND Boleta (BD01, 08) | Resumen Diario (SummarySender) | sendNoteViaSummary() |
| Baja Factura (01) | Comunicación Baja (SummarySender) | GreenterService::voidInvoice() |
| Baja Boleta (03) | Resumen Diario estado=3 (SummarySender) | SummaryService::voidBoleta() |
| Retención (R001, 20) | Individual | SpecialDocumentService::sendRetention() |
| Guía Remisión (T001, 09) | Individual | SpecialDocumentService::sendDespatch() |
| Percepción (P001, 40) | Individual | SpecialDocumentService::sendPerception() |

Nota de Venta (NV) no se envía a SUNAT (bloqueado en sendToSunat).

GreenterService (app/Services/GreenterService.php):
- Métodos: sendInvoice, sendCreditNote, sendDebitNote, voidInvoice
- sendDebitNote: TipoDoc=08, serie FD01/BD01, boleta→Summary
- sendCreditNote: TipoDoc=07, serie FC01/BC01, boleta→Summary

setupSee() PEM-first:
- Busca {ruc}_certificate.pem → lo usa directamente (sin contraseña, OpenSSL 3.0 compatible)
- Si no existe PEM → usa .p12 con contraseña via X509Certificate
- soap_username + soap_password (fallback: RUC + cert password)
- soap_type_id=1 → SunatEndpoints::FE_BETA
- soap_type_id=2 → SunatEndpoints::FE_PRODUCCION

Dependencias (Greenter 5.x):
- greenter/core 5.5.0, greenter/ws 5.5.0, greenter/xml 5.5.0, greenter/lite 5.5.0
- greenter/xmldsig 5.1.0, greenter/report 5.5.0, greenter/htmltopdf 5.5.0
- greenter/gre-api 1.1.0 (actualizado desde 1.0.2; la 2.0 aún está bloqueada por `greenter/ws` que exige `^1.0`)

Extensiones PHP requeridas: ext-soap, ext-openssl, ext-xml, ext-zip, ext-intl
```

### 20.4.1 Arquitectura y Flujo Interno de Greenter

```
Greenter es una librería PHP que implementa la facturación electrónica SUNAT.
Se compone de varios paquetes que trabajan en conjunto:

greenter/lite → See (Clase principal)
  ├── setCertificate(PEM) → Configura el certificado digital
  ├── setClaveSOL(ruc, user, pass) → Credenciales SOL
  ├── setService(URL) → Endpoint SUNAT (Beta/Producción)
  └── send($document) → Envía documento a SUNAT
       └── WsSenderResolver → Selecciona el sender según tipo:
            ├── BillSender → Para Invoice, Note (envío individual)
            └── SummarySender → Para Summary, Voided, Reversion (resumen diario/baja)

Flujo de envío (sendInvoice):
1. Construir objeto Greenter (Invoice, Note, Summary, etc.)
2. See::send() → XML Builder → genera XML firmado
3. Xmldsig → Firma digital del XML con el certificado
4. SoapClient → Envía XML firmado vía SOAP a SUNAT
5. SUNAT responde con CDR (Constancia de Recepción) o Ticket

XML generation (greenter/xml):
  Para cada tipo de documento existe un builder específico:
  - Invoice → Factura/Boleta (UBL 2.1)
  - Note → Nota de Crédito/Débito
  - Summary → Resumen Diario
  - Voided → Comunicación de Baja
  - Despatch → Guía de Remisión
  - Retention → Comprobante de Retención
  - Perception → Comprobante de Percepción

Firma digital (greenter/xmldsig):
  1. X509Certificate: Lee el .p12 (PKCS12) y extrae el certificado + key
  2. Firma el XML con XML Signature (ds:Signature)
  3. Incluye el certificado X509 en el XML firmado

Envío SOAP (greenter/ws):
  1. BillSender: Envío individual (Facturas, NC/ND individuales)
     → Respuesta inmediata con CDR (BaseResult)
     → CDR contiene: estado (aceptado/rechazado), digest value, descripción
  2. SummarySender: Envío por lote (Resumen Diario, Baja)
     → Respuesta con ticket (SummaryResult)
     → Luego se consulta el ticket con getStatus($ticket)
     → ConsultCdrService::getStatus($ticket) → obtiene CDR final

Selección de endpoint por entorno:

```php
// GreenterService::setupSee() - selección de URL
if ($company->soap_type_id == 2) {
    // Producción real
    $this->see->setService(SunatEndpoints::FE_PRODUCCION);
    // https://e-factura.sunat.gob.pe/ol-ti-itcpfegem/billService
} else {
    // Beta (pruebas SUNAT)
    $this->see->setService(SunatEndpoints::FE_BETA);
    // https://e-beta.sunat.gob.pe/ol-ti-itcpfegem-beta/billService
}
```

Certificado digital (PEM-first para OpenSSL 3.0):

```php
// Busca primero el PEM (no necesita contraseña, compatible con OpenSSL 3.0)
$pemPath = storage_path("app/certificates/{$company->ruc}_certificate.pem");
if (file_exists($pemPath)) {
    $this->see->setCertificate(file_get_contents($pemPath));
} else {
    // Fallback a PKCS12 (.p12) con contraseña
    $cert = new X509Certificate($pfxContent, $password);
    $this->see->setCertificate($cert->export(X509ContentType::PEM));
}
```

Manejo de documentos en el sistema:

┌─────────────────────┐
│  Generar documento  │  ← Sistema crea Invoice/Boleta/NC/ND en BD
│  sunat_estado:      │     Estado inicial: PENDIENTE
│  PENDIENTE          │
└─────────┬───────────┘
          │
          ▼ Enviar a SUNAT
┌─────────────────────┐
│  Factura (01)       │──→ GreenterService::sendInvoice()
│  NC/ND Factura      │──→ GreenterService::sendCreditNote/DebitNote()
│  Retención/Guía/Per │──→ SpecialDocumentService::sendXxx()
│                     │     → BillSender → CDR inmediato
│  ─── Resultado ───  │
│  success=true:      │  sunat_estado=ACEPTADO, guarda XML y CDR
│  success=false:     │  sunat_estado=RECHAZADO, guarda error
└─────────────────────┘

┌─────────────────────┐
│  Boleta (03)        │──→ SummaryService::sendBoletaToSummary()
│  NC/ND Boleta       │──→ sendNoteViaSummary()
│  Baja Boleta        │──→ SummaryService::voidBoleta()
│                     │     → SummarySender → ticket
│  ─── Resultado ───  │
│  success=true:      │  sunat_estado=ENVIADO, guarda ticket
│  success=false:     │  sunat_estado=RECHAZADO
└─────────────────────┘
          │
          ▼ Consultar ticket
┌─────────────────────┐
│  checkTicketStatus  │──→ ConsultCdrService::getStatus($ticket)
│                     │     → Si ACEPTADO: actualiza a ACEPTADO
│                     │     → Si RECHAZADO: actualiza a RECHAZADO
│                     │     → Si PENDIENTE: esperar y reintentar
└─────────────────────┘

Ejemplo de código (enviar factura):

  // 1. Obtener empresa y configurar See
  $company = Company::getMainCompany();
  $greenterService = new GreenterService();  // setupSee() automático
  
  // 2. Construir documento Greenter
  $invoice = new Invoice();
  $invoice->setUblVersion('2.1');
  $invoice->setTipoDoc('01');
  $invoice->setSerie('F001');
  $invoice->setCorrelativo('00000001');
  $invoice->setCompany($greenterCompany);
  $invoice->setClient($client);
  $invoice->setDetails($saleDetails);
  
  // 3. Enviar
  $result = $this->see->send($invoice);
  
  // 4. Procesar respuesta
  if ($result->isSuccess()) {
      $cdrZip = $result->getCdrZip();   // CDR en ZIP
      $xmlContent = $this->see->getFactory()->getLastXml();  // XML firmado
      $digestValue = $this->extractDigestValueFromXml($xmlContent);  // Hash QR
  } else {
      $error = $result->getError();
      // $error->getCode() y $error->getMessage()
  }

Ejemplo de código (Resumen Diario):

  // 1. Crear Summary con SummaryDetail(s)
  $summary = new Summary();
  $summary->setFecGeneracion(new \DateTime('2026-06-12'));
  $summary->setFecResumen(new \DateTime());
  $summary->setCorrelativo('001');
  
  $detail = new SummaryDetail();
  $detail->setTipoDoc('03');  // Boleta
  $detail->setSerieNro('B001-00000001');
  $detail->setEstado('1');    // 1=Agregar, 3=Anular
  $detail->setTotal(100.00);
  $detail->setMtoOperGravadas(84.75);
  $detail->setMtoIGV(15.25);
  
  $summary->setDetails([$detail]);
  
  // 2. Enviar
  $result = $this->see->send($summary);
  
  // 3. Respuesta con ticket
  if ($result->isSuccess()) {
      $ticket = $result->getTicket();  // Ej: "1781302448095"
      // Consultar después con getStatus($ticket)
  }
```

### 20.5 KDS - Botón "Completado"

```
Nuevo botón en pantalla de cocina (KDS):
- Botón naranja "COMPLETADO" en cada tarjeta de pedido
- Acción: Marca todos los items como DELIVERED
- Cambia orden a COMPLETED y mesa a AVAILABLE
- Útil para cerrar pedidos sin cobrar

Endpoint: POST /restaurant/kitchen/{orderId}/complete
Nombre: restaurant.kitchenComplete
```

### 20.6 Ubigeo con Selects en Cascada

```
Empresa /companies/{id}/edit:
- Departamento (select) → carga provincias vía AJAX
- Provincia (select) → carga distritos vía AJAX
- Distrito (select) → auto-asigna código ubigeo
- Ubigeo (input readonly) → código de 6 dígitos

Funciones JavaScript:
- loadDepartamentos() → GET /ubigeo/departamentos
- loadProvincias() → GET /ubigeo/provincias?departamento=X
- loadDistritos() → GET /ubigeo/distritos?departamento=X&provincia=Y
- setUbigeo() → Actualiza código al seleccionar distrito

Datos: 1874 registros en tabla ubigeos, 25 departamentos.
```

### 20.7 Polling - Headers JSON

```
Todos los fetch calls del restaurante y KDS ahora incluyen:
- 'Accept': 'application/json'
- 'X-Requested-With': 'XMLHttpRequest'

Esto evita que Laravel redirija a login (HTML) cuando la sesión expira,
permitiendo que los errores se manejen como JSON correctamente.

Archivos modificados:
- resources/views/restaurant/index.blade.php (24 calls)
- resources/views/restaurant/kds.blade.php (4 calls)
(El número de calls crece conforme se añaden features; todos incluyen los headers JSON)
```

### 20.8 Resumen Diario (SummaryService)

```
Propósito: Las boletas (03), NC/ND de boletas y anulaciones de boletas deben
comunicarse a SUNAT mediante Resumen Diario. Las facturas (01) se envían individualmente.

SummaryService (app/Services/SummaryService.php):
- sendBoletaToSummary($invoice) → Envía una boleta individual por Resumen Diario
- sendDailySummary() → Agrupa TODAS las boletas PENDIENTES del día en un solo resumen
- voidBoleta($invoice) → Anula boleta con estado=3 via Summary
- sendNoteToSummary($note, $original, $tipoDoc) → Envía NC/ND de boleta por Summary
- checkTicketStatus($ticket) → Consulta estado del ticket via ConsultCdrService

Cada método crea un objeto Summary con SummaryDetail(s) y lo envía con See::send().
El WsSenderResolver detecta Summary::class y automáticamente usa SummarySender,
que comprime el XML en ZIP y lo envía por SOAP a SUNAT.

Ejemplo de código (sendBoletaToSummary):
```php
// 1. Crear el detalle del resumen (1 por boleta)
$detail = new SummaryDetail();
$detail->setTipoDoc('03');  // Boleta
$detail->setSerieNro($invoice->serie . '-' . str_pad($invoice->numero, 8, '0', STR_PAD_LEFT));
$detail->setClienteTipo($client->documento_tipo == '6' ? '6' : '1');
$detail->setClienteNro($client->documento_numero);
$detail->setEstado('1');  // 1=Agregar, 3=Anular
$detail->setTotal($invoice->total);
$detail->setMtoOperGravadas($invoice->gravado ?? $invoice->subtotal);
$detail->setMtoIGV($invoice->igv);
$detail->setPorcentajeIgv($company->getActiveIgvPercent());

// 2. Crear el resumen
$correlativo = '001';  // Número secuencial del día
$summary = new Summary();
$summary->setFecGeneracion(new \DateTime($invoice->fecha_emision));
$summary->setFecResumen(new \DateTime());  // Fecha del envío
$summary->setCorrelativo($correlativo);
$summary->setMoneda('PEN');
$summary->setCompany($greenterCompany);
$summary->setDetails([$detail]);

// 3. Enviar a SUNAT
$result = $this->see->send($summary);

// 4. Respuesta: ticket en lugar de CDR
if ($result->isSuccess()) {
    $ticket = $result->getTicket();  // Ej: "1781302448095"
    // Guardar ticket y consultar después con checkTicketStatus()
}

// 5. Consultar estado del ticket
$statusResult = $this->see->getStatus($ticket);
if ($statusResult->isSuccess()) {
    $cdrZip = $statusResult->getCdrZip();
    // Actualizar invoice a ACEPTADO
}
```

Ejemplo de código (sendDailySummary):
```php
// Agrupa todas las boletas PENDIENTES del día en un solo Summary
$invoices = Invoice::where('tipo_documento', '03')
    ->where('sunat_estado', 'PENDIENTE')
    ->whereDate('fecha_emision', today())
    ->get();

// Crea un SummaryDetail por cada boleta
$details = [];
foreach ($invoices as $invoice) {
    $detail = new SummaryDetail();
    // ... configurar detalle ...
    $details[] = $detail;
}

$summary->setDetails($details);  // Múltiples boletas en un solo resumen
$result = $this->see->send($summary);
```

Filas afectadas:
- summary_documents: guarda el resumen enviado con su ticket
- invoices: actualiza sunat_estado a 'ENVIADO', guarda ticket
- Al consultar ticket ACEPTADO: invoices → sunat_estado='ACEPTADO'

Vista: GET /sunat-summaries (dos tablas: resúmenes diarios + envíos individuales)
Menú: Comprobantes → Resúmenes Diarios
- cantidad_documentos, ticket, sunat_estado
- sunat_response, sunat_fecha

Tabla: summary_documents (migración 2024_01_01_000008)
- correlativo ampliado a 30 chars (migración 2026_06_12_000003)

Vista: GET /sunat-summaries
Menú: Comprobantes → Resúmenes Diarios

Rutas:
- GET /sunat-summaries → index
- POST /sunat-summaries/{summary}/check → checkStatus
- POST /sunat-summaries/check-all → checkAllPending
- POST /sunat-summaries/send-daily → sendDaily
- POST /sunat-summaries/retry-pending → retryPending

Flujo:
1. Crear boleta → queda PENDIENTE
2. Al final del día: Enviar Resumen Diario (web o comando)
3. SUNAT responde con un ticket
4. Consultar ticket cada 10 min hasta que esté ACEPTADO
5. La boleta individual actualiza su estado automáticamente
```

### 20.9 Nota de Débito

```
sendDebitNote() en GreenterService:
- TipoDoc: 08 (Nota de Débito)
- Serie: FD01 (para factura original) / BD01 (para boleta original)
- Motivos: Intereses por mora, Aumento en el valor, Penalidades, Otros
- Si la ND es de boleta → se envía por Resumen Diario
- Si la ND es de factura → se envía individualmente (BillSender)

Rutas:
- GET /invoices/{id}/debit-note → debitNoteForm (formulario)
- POST /invoices/{id}/debit-note → sendDebitNote (procesar)

Vista: resources/views/invoices/debit-note.blade.php
Botón en show: "Nota de Débito" (rojo) junto a "Nota de Crédito"
```

### 20.10 Documentos Especiales SUNAT

```
Documentos implementados:

| Documento | Serie | Código SUNAT | Ruta |
|-----------|-------|--------------|------|
| Retención | R001 | 20 | /documents/R |
| Guía de Remisión | T001 | 09 | /documents/T |
| Percepción | P001 | 40 | /documents/P |

SpecialDocumentService (app/Services/SpecialDocumentService.php):
- sendRetention($doc) → Envía comprobante de retención
- sendDespatch($doc) → Envía guía de remisión (con items, direcciones)
- sendPerception($doc) → Envía comprobante de percepción

DocumentController (app/Http/Controllers/DocumentController.php):
- index($tipo) → Lista documentos por tipo
- create($tipo) → Formulario de creación
- store($tipo, $request) → Guarda documento
- show($tipo, $document) → Detalle con botón "Enviar a SUNAT"
- send($tipo, $document) → Envía a SUNAT
- createFromInvoice($invoice) → Genera guía T001 desde factura/boleta

Tablas (migraciones 2026_06_12_000001, 000002 y 2026_12_14_000001):
- special_documents: datos generales + regimen, tasa, imp_retenido, direcciones, orden_pedido, rel_doc_tipo/rel_doc_numero, comprador_*, fecha_entrega_transportista, indicador_m1_l, vehiculo_placa_semirremolque, chofer_licencia_vencimiento, observacion TEXT (1500)
- special_document_entities: proveedor/destinatario
- special_document_items: items con lote y serie (para guías de remisión)

Actualización guía de remisión (dic-2026):
- Motivos completos según catálogo 20 vigente (01 Venta, 02 Compra, 03 Venta con entrega a terceros, 04 Traslado entre establecimientos, 05 Consignación, 06 Devolución, 07 Recojo de bienes transformados, 08 Importación, 09 Exportación, 13 Otros, 14 Venta sujeta a confirmación, 17 Transformación, 18 Emisor itinerante, 19 Mercancía extranjera). Antes 09 estaba rotulado como "Otros".
- Destinatario: DNI (1) o RUC (6) con longitud validada.
- Documento relacionado (catálogo 61: 01/03/04/09/12/31/50/52/80/91) → `addDocs`; orden de pedido se guarda en BD (no se envía en el XML).
- Comprador (venta con entrega a terceros) → `BuyerCustomerParty`.
- Transporte: tipo doc transportista/conductor, fecha de entrega al transportista (público), código emisor y nro. autorización del vehículo, placa semirremolque → `vehiculo.secundarios`, indicador M1/L → `SUNAT_Envio_IndicadorTrasladoVehiculoM1L`.
- Items manuales (además de precargar desde comprobante) con lote/serie.
- `buildDriver` usa `setTipo('Principal')` (antes `01`, rechazado por GRE con 3357).
- Validado en Beta GRE (Nubefact): guía pública con transportista + comprador + doc relacionado, guía privada con vehículo/semirremolque/conductor y guía M1/L → ACEPTADAS; CDR guardado.
- Pendiente: G.R. Transportista (tipo 31), sucursal multi-sede y catálogos reutilizables de transportistas/conductores/vehículos.

Guía desde factura:
- Botón "Guía de Remisión" en /invoices/{id}
- Pre-carga cliente, items y direcciones automáticamente

Menú: Comprobantes → Retenciones | Guías de Remisión | Percepciones
```

### 20.11 Certificado Digital (PEM-first con OpenSSL 1.1.1)

```
Problema: PHP 8.4 usa OpenSSL 3.0 que no puede leer certificados PKCS12
antiguos (MAC verify failure) sin el provider legacy.

Solución:
1. Al SUBIR el certificado:
   - OpenSSL 1.1.1 (Git Bash: C:\laragon\bin\git\mingw64\bin\openssl.exe)
     verifica la contraseña
   - Guarda el .p12 original en storage/app/certificates/
   - Extrae un .pem compatible con OpenSSL 3.0

2. Al USAR el certificado (todos los servicios):
   - Busca primero {ruc}_certificate.pem → lo usa directamente (sin contraseña)
   - Si no existe PEM → usa .p12 con contraseña via X509Certificate

Archivos actualizados:
- CompanyController.php → Usa OpenSSL CLI para verificar y extraer PEM
- GreenterService.php → setupSee() PEM-first
- SummaryService.php → setupSee() PEM-first
- SpecialDocumentService.php → setupSee() PEM-first
```

### 20.12 Kiosko de Autopedidos (Pantalla Táctil)

```
Propósito: Pantalla táctil en la entrada del local para que los clientes realicen sus
pedidos directamente, sin intervención del mozo.

Arquitectura:
┌──────────────────────────────────────┐
│  Pantalla Táctil (Entrada)           │
│  http://facturafacil.test/autopedido │
│  - Sin autenticación                 │
│  - Interfaz touch-friendly           │
│  - Modal de producto con:            │
│    · Cantidad (+/−)                  │
│    · Nota para cocina                │
│    · Elementos Auxiliares (chips)    │
└──────────┬───────────────────────────┘
           │ HTTP
┌──────────▼───────────────────────────┐
│  AutoPedidoController                 │
│  - Valida caja abierta               │
│  - Busca mesa virtual "Kiosko"       │
│    (is_for_kiosko=true)              │
│  - Crea RestaurantOrder              │
│    table_id=id_mesa_kiosko           │
│    status=PENDING_PAYMENT            │
│    order_type=kiosko                 │
│    order_number=A-### (global por empresa, secuencia atomica)│
│  - Imprime ticket con N° y total     │
└──────────┬───────────────────────────┘
           │
┌──────────▼───────────────────────────┐
│  Cajero (vista pendientes)           │
│  - Ve pedidos kiosko pendientes      │
│    y en cocina (2 estados)           │
│  - Botón "Enviar a Cocina"           │
│    (cambia status a SENT_TO_KITCHEN) │
│  - Botón "Cobrar" (solo si ya        │
│    fue enviado a cocina)             │
│  - Botón "🗑️ Eliminar"               │
│    (pide admin si ya fue enviado)    │
│  - Modal de cobro (existente)        │
│    Yape / Plin / Efectivo / Tarjeta  │
│  - Genera Invoice con                │
│    order_source='kiosko'             │
└──────────┬───────────────────────────┘
           │
┌──────────▼───────────────────────────┐
│  Cocina (KDS)                        │
│  - Sección separada "KIOSKO"         │
│  - Badge morado con etiqueta KIOSKO  │
│  - Prepara y deja en mostrador       │
│  - Muestra elementos auxiliares      │
│    en cada item (+ Mayonesa)         │
└──────────────────────────────────────┘

Flujo completo:
1. Cliente llega al kiosko en la entrada
2. Navega por categorías o busca productos con el teclado virtual
3. Toca un producto → se abre modal con:
   - Cantidad ajustable (+/−)
   - Nota para cocina (opcional, con teclado virtual)
   - Elementos Auxiliares (chips seleccionables)
4. Toca "Agregar al Carrito" → producto se agrega con sus opciones
5. Repite hasta completar el pedido
6. Confirma pedido → se imprime ticket con N° de pedido y total a pagar
7. Cliente se acerca a caja con su ticket
8. Cajero abre la vista de pedidos kiosko pendientes
9. Cajero hace clic en "Enviar a Cocina" → cocina comienza a preparar
10. Cajero hace clic en "Cobrar" → se abre modal de cobro
11. Cajero cobra (Yape/Plin/Efectivo/Tarjeta, pagos mixtos)
12. KDS muestra pedido en sección "KIOSKO" separada de mesas
13. Cocina prepara y deja en mostrador de recogida

Rutas:
- GET  /autopedido                → Interfaz táctil del kiosko (pública)
- POST /autopedido/confirm        → Confirma el pedido (pública)
- GET  /autopedido/success/{id}   → Pantalla de éxito con N° y total
- GET  /restaurant/kiosk-orders   → Lista de pedidos pendientes y en cocina (auth)
- POST /restaurant/kiosk-send/{id}   → Enviar pedido a cocina (auth)
- POST /restaurant/kiosk-charge/{id} → Cobrar pedido kiosko (auth)

Numeración A-###:
- Se genera con RestaurantOrder::generateKioskoOrderNumber($companyId)
- La numeración está global por empresa (secuencia atomica)
- Busca el último pedido kiosko creado después de la fecha_apertura de la caja
- La secuencia no se reinicia al cerrar o abrir una caja
- Si no hay caja abierta, lanza excepción (el controlador valida antes)

Validación de caja abierta:
- confirmOrder() verifica que exista una caja con estado 'ABIERTA'
- Si no hay caja abierta, responde con error:
  "No hay caja abierta. No se puede realizar el pedido."
- Todas las ventas del sistema dependen de caja abierta

Mesa virtual Kiosko:
- Se almacena en restaurant_tables con is_for_kiosko=true
- Se crea automáticamente al ejecutar la migración add_is_for_kiosko
- No aparece en el floor plan del restaurante (scope excludeKiosko)
- No aparece en la gestión de pisos/mesas
- completeOrder() no cambia su status (salta si order_type=kiosko)
- El pedido kiosko usa table_id = id de esta mesa virtual
- Esto evita tener table_id=NULL en restaurant_orders
- Se crea una por cada empresa (si tiene al menos un piso)

Teclado virtual:
- Se usa tanto para el campo de búsqueda como para la nota en el modal
- Variable global activeInput apunta al input/textarea activo
- openKeyboard(input) recibe el elemento, lo asigna a activeInput y muestra el teclado
- pressKey(k) escribe en activeInput.value usando selectionStart/selectionEnd
- pressBackspace() borra el caracter anterior a selectionStart
- closeKeyboard() limpia activeInput y oculta el teclado
- Si activeInput.id === 'searchInput' se ejecuta applyFilters()

Modal de producto:
- Se abre al tocar un producto en la cuadrícula
- Muestra nombre, precio, control de cantidad con +/−
- Textarea para nota de cocina (con teclado virtual)
- Chips de elementos auxiliares cargados vía GET /auxiliary-items/list
- Botón "Agregar al Carrito" → guarda en cart[] con notes y auxiliary_items
- Si mismo producto + mismas notas + mismos auxiliares → incrementa cantidad
- Botón "Cancelar" → cierra modal sin agregar

Ticket de autopedido:
- No usar emojis (🧾, ✅) en tickets ESC/POS. Las impresoras usan CP850
  que distorsiona los emojis UTF-8. Usar texto plano como "A-###".

Código del controlador (AutoPedidoController):
```php
// confirmOrder() - valida caja abierta, crea pedido, imprime ticket
$cashRegister = CashRegister::where('company_id', $companyId)
    ->where('estado', 'ABIERTA')->first();
if (!$cashRegister) {
    return response()->json(['success' => false, 'message' => 'No hay caja abierta']);
}

$kioskoTable = RestaurantTable::where('company_id', $companyId)
    ->where('is_for_kiosko', true)->first();

$order = RestaurantOrder::create([
    'company_id' => $companyId,
    'table_id' => $kioskoTable->id,
    'user_id' => null,
    'order_number' => RestaurantOrder::generateKioskoOrderNumber($companyId),
    'status' => 'PENDING_PAYMENT',
    'order_type' => 'kiosko',
]);

foreach ($items as $item) {
    $product = Product::find($item['product_id']);
    RestaurantOrderItem::create([
        'restaurant_order_id' => $order->id,
        'product_id' => $product->id,
        'product_name' => $product->descripcion,
        'quantity' => $item['quantity'],
        'unit_price' => $product->precio,
        'total' => $product->precio * $item['quantity'],
        'kitchen_status' => 'PENDING',
        'notes' => $item['notes'] ?? null,
        'auxiliary_items' => $item['auxiliary_items'] ?? null,
        'kds_destination' => $product->kds_destination ?? 'cocina',
    ]);
}
$printService->printAutoPedidoTicket($order);
```

Código del envío a cocina (kioskSendToKitchen):
```php
// 1. Marcar items como enviados a cocina
foreach ($order->items as $item) {
    $item->kitchen_status = 'SENT';
    $item->sent_to_kitchen_at = now();
    $item->save();
}
$order->status = 'SENT_TO_KITCHEN';
$order->save();
event(new KitchenOrderUpdated(...));

// 2. Imprimir ticket de cocina si modo 80mm
if ($company->order_mode === 'print') {
    $printService->printKitchenOrder($order->fresh(), $order->items);
}
```

Código del cobro (chargeKioskOrder):
```php
// 1. Validar que el pedido ya fue enviado a cocina
if ($order->status !== 'SENT_TO_KITCHEN') {
    return response()->json(['success' => false, 'message' => 'Debe enviar el pedido a cocina antes de cobrar']);
}

// 2. Cobrar (reutiliza chargeOrder() existente)
$request->merge(['document_type' => $request->document_type ?? 'NV']);
$chargeResult = $this->chargeOrder($request, $orderId);

// 3. Marcar invoice como kiosko
Invoice::where('id', $data['invoice_id'])->update(['order_source' => 'kiosko']);
```

Ticket de autopedido (PlainTextTicket::autoPedidoTicket):
```
         *** AUTO PEDIDO ***
           FacturaFácil

             A-###

    2x Hamburguesa     S/ 24.00
    1x Papas Fritas    S/  8.00
    ---------------------------------
    TOTAL:             S/ 32.00

      Pase a Caja para pagar
      ¡Gracias por su pedido!
```

Características de la interfaz táctil:
- Teclado virtual en pantalla (sin necesidad de teclado físico)
- Modal de producto con cantidad, nota y elementos auxiliares
- Categorías como tabs (Todos, Entradas, Principales, Bebidas...)
- Productos en grid con precio
- Carrito con modificación de cantidades (+/−), nota y auxiliares
- Barra inferior fija con total y botón confirmar
- Sin necesidad de autenticación (público)

Reporte de cierre de caja:
- Los pedidos kiosko se muestran por separado en el resumen de caja
- Se identifican con order_source='kiosko' en la tabla invoices
- Aparece una tarjeta "Pedidos Kiosko" con conteo y total en S/

Vista del cajero:
- Menú: Restaurante → Pedidos Kiosko
- Tabla con: N° Pedido, Items, Total, Estado, Fecha, Acción
- Estados: "Pendiente" (PENDING_PAYMENT) y "En Cocina" (SENT_TO_KITCHEN)
- Botones contextuales según estado:
  - Pendiente → "Enviar a Cocina" + 🗑️
  - En Cocina → "Cobrar" + 🗑️
- Modal de cobro incluido en la misma vista (no depende del index del restaurante)
- Búsqueda de clientes con dropdown

KDS (Cocina):
- Los pedidos kiosko aparecen en una sección separada "KIOSKO — Autoservicio"
- Los pedidos de mozo aparecen en sección "MOZO — Pedidos de Mesas"
- Cada tarjeta kiosko tiene badge morado "KIOSKO" en el número de orden
- El borde izquierdo de las tarjetas kiosko es morado (#9c27b0) vs rojo (mozo)
- La sección KIOSKO tiene un contador (ej. Autoservicio (3))
- Muestra "Autoservicio" en lugar de "Mesa: Kiosko"
- Icono de carrito (fa-shopping-cart) en vez de silla (fa-chair)
- Muestra elementos auxiliares en cada item (+ Mayonesa, Kétchup)
- El cocinero sabe que los pedidos kiosko van al mostrador de recogida

Eliminación de pedidos:
- Botón 🗑️ disponible en ambos estados
- PENDING_PAYMENT → cancela directo (sin contraseña)
- SENT_TO_KITCHEN → requiere contraseña de administrador
- Usa el mismo endpoint cancelOrder() del RestaurantController
- Si se cancela con items en cocina, imprime notificación de cancelación
  en modo print

Archivos involucrados:
- app/Http/Controllers/AutoPedidoController.php          → Controlador del kiosko
- app/Http/Controllers/Restaurant/RestaurantController.php → kioskOrders, kioskSendToKitchen, chargeKioskOrder
- app/Models/RestaurantOrder.php                          → generateKioskoOrderNumber()
- app/Models/RestaurantTable.php                          → scope excludeKiosko, is_for_kiosko
- app/Services/PlainTextTicket.php                        → Ticket de autopedido
- app/Services/PrintService.php                           → Impresión ticket
- resources/views/autopedido/index.blade.php              → Interfaz táctil con modal
- resources/views/autopedido/success.blade.php            → Confirmación
- resources/views/restaurant/kiosk-orders.blade.php       → Vista del cajero con modal de cobro
- resources/views/restaurant/kds.blade.php                 → KDS con secciones separadas
- database/migrations/2026_06_19_000001_add_order_source_and_type.php
- database/migrations/2026_07_02_202441_add_is_for_kiosko_to_restaurant_tables.php
- database/migrations/2026_07_02_205824_add_pending_payment_to_restaurant_orders_status.php

Impresora (slot):
- assigned_to: "autopedido"
- Se crea automáticamente con PrinterSeeder o manualmente
- Imprime ticket de 80mm con N° de pedido y total
- Método: PrintService::printAutoPedidoTicket($order)
- Importante: este método debe llamar a $this->processQueue() después de
  $this->queuePrint() (bug corregido: faltaba la llamada)
- Formato: PlainTextTicket::autoPedidoTicket($order)
- No usar emojis en el ticket (CP850 no los soporta)

Menú del sistema:
- Restaurante → Pedidos Kiosko (lista para cajero)
- Restaurante → 🖥️ Kiosko (Pantalla) (abre /autopedido en nueva pestaña)
```

### 20.14 Elementos Auxiliares (Chips en Productos)

```
Propósito: Permitir agregar acompañamientos a los productos del pedido
(ej. Mayonesa, Kétchup, Mostaza, Ají) tanto en el POS del restaurante
como en el kiosko de autopedido.

Base de datos:
- Tabla: auxiliary_items
- Columnas: id, company_id, name, status (ACTIVO/INACTIVO), timestamps
- Los items activos se cargan vía scopeActive()

Modelo: App\Models\AuxiliaryItem
- $fillable: company_id, name, status
- belongsTo(Company::class)
- scopeActive(): where('status', 'ACTIVO')

Almacenamiento en pedidos:
- Columna auxiliary_items (JSON, nullable) en restaurant_order_items
- Cast en modelo: $casts = ['auxiliary_items' => 'array']
- Se almacena como array de IDs: [1, 3, 5]
- fillable incluye 'auxiliary_items'

CRUD:
- Controlador: AuxiliaryItemController
- Rutas: Route::resource('auxiliary-items', ...) dentro del grupo admin
- Vista index con tabla de items y botones crear/editar/eliminar
- Vista create/edit con campos: nombre, estado
- Ruta pública GET /auxiliary-items/list?company_id=X → JSON con items activos

Integración en POS (restaurant/index.blade.php):
- En el modal de cantidad (qtyOverlay), sección "Elementos Auxiliares:"
- Chips cliqueables con toggle .selected
- CSS: .aux-chip (borde gris) / .aux-chip.selected (fondo rojo e94560)
- loadAuxiliaryItems(): fetch a /auxiliary-items/list, crea chips
- confirmAddItem(): recoge IDs seleccionados, envía como auxiliary_items[]
- En el renderizado del pedido: muestra nombres via window._auxNames cache

Integración en Kiosko (autopedido/index.blade.php):
- En el modal de producto, sección con chips
- loadModalAuxItems(): misma mecánica que POS
- confirmAddToCart(): almacena en cart[] como c.auxiliary_items

Visualización en KDS (kds.blade.php):
- getKitchenOrders() resuelve nombres via AuxiliaryItem::whereIn()
- Retorna auxiliary_items (IDs) y auxiliary_names (nombres) por item
- Renderizado: + Mayonesa, Kétchup en color morado (#ce93d8)

Visualización en comanda impresa (PlainTextTicket::kitchenTicket):
- Si item->auxiliary_items tiene IDs, resuelve nombres y los imprime
- Formato: "    + Mayonesa, Kétchup"

Archivos involucrados:
- app/Models/AuxiliaryItem.php
- app/Http/Controllers/AuxiliaryItemController.php
- database/migrations/...create_auxiliary_items_table.php
- database/migrations/...add_auxiliary_items_to_restaurant_order_items.php
- resources/views/auxiliary-items/{index,create,edit}.blade.php
- resources/views/restaurant/index.blade.php (modal + render)
- resources/views/restaurant/kds.blade.php (render en KDS)
- resources/views/autopedido/index.blade.php (modal kiosko)
- app/Http/Controllers/Restaurant/RestaurantController.php (getKitchenOrders)
- app/Services/PlainTextTicket.php (kitchenTicket)
```

### 20.15 Mejoras en Impresión Térmica

```
Propósito: Correcciones y mejoras en el sistema de impresión térmica ESC/POS.

1. processQueue() faltante en printAutoPedidoTicket:
   - Todos los métodos de PrintService que llaman a queuePrint() deben llamar
     también a processQueue() para enviar el trabajo al print server.
   - printKitchenOrder(), printPrebill(), printInvoice() ya lo hacían.
   - printAutoPedidoTicket() NO lo hacía → el ticket quedaba en cola "pending"
     sin enviarse nunca al print server.
   - Corregido agregando $this->processQueue() al final del método.

2. Filtro $dests roto en kitchenTicket:
   - PlainTextTicket::kitchenTicket() tenía un filtro que saltaba TODOS los items:
     $dests = ['cocina'=>'', 'cocina2'=>'', 'bar'=>''];
     $dest = $item->kds_destination ?? 'cocina';
     if (isset($dests[$dest]) && $dest !== $dests[$dest]) continue;
   - $dests[$dest] siempre es '' (string vacío), por lo que $dest !== ''
     siempre es true para cualquier destino válido → todos los items se saltaban.
   - Como printKitchenOrder() ya agrupa items por destino antes de llamar
     a kitchenTicket(), el filtro era redundante. Se eliminó.

3. Emojis no compatibles con CP850:
   - Las impresoras térmicas usan encoding CP850.
   - Los emojis UTF-8 (🧾, ✅, ❌, etc.) se imprimen como caracteres
     basura (ðŸ§¾, etc.).
   - Usar siempre texto plano en tickets ESC/POS.

4. Proceso de impresión:
   queuePrint() → crea PrintJob (status=pending)
   processQueue() → envía al print server vía HTTP
   PrintServer Node.js → recibe y envía a la impresora
   Reintentos: hasta 3 intentos para jobs failed
```

### 20.16 Actualización de Greenter v5.3.0

```
Propósito: Actualización de los paquetes Greenter de v5.2.0 a v5.3.0.

Paquetes actualizados:
- greenter/core: v5.2.0 → v5.3.0
- greenter/lite: v5.2.0 → v5.3.0 (sin cambios, mismo commit)
- greenter/ws: v5.2.0 → v5.3.0 (sin cambios, mismo commit)
- greenter/xml: v5.2.0 → v5.3.0

Cambios reales (solo en core + xml):
- Agregado campo "fecha de entrega de bienes" (fecEntregaBienes) al modelo
  Shipment de guía de remisión.
- Template XML despatch2022.xml.twig actualizado con 5 líneas nuevas.
- No hay cambios en APIs existentes. Actualización segura.
- Comando: composer update greenter/core greenter/lite greenter/ws greenter/xml

(Nota: la actualización a Greenter v5.3.0 fue necesaria para mantener la facturación
electrónica (SUNAT) funcionando. Los detalles "mismo commit" en lite/ws y "5 líneas
nuevas" del template no son verificables desde el repo: requieren historial git de los
paquetes vendor, que composer no incluye. Sí se verifica que las versiones instaladas
son v5.3.0 en composer.lock.)
```

### 20.13 Mejoras en Polling y Fetch

```
Propósito: Optimizar el polling del lado cliente y asegurar manejo correcto de errores.

Pollings activos en restaurant/index.blade.php:
- pollRestaurantData()   → cada 10s → GET /restaurant/poll (pedidos + bloqueos)
- pollPrintServer()      → cada 10s            → GET /restaurant/print-status
- loadKitchenOrders()    → cada 5s (KDS)       → GET /restaurant/kitchen-orders

Notas: guardas anti-solapamiento (`restaurantPolling`/`kdsPolling`/`printPolling`), pausa con pestaña oculta (`visibilitychange`) y aviso "Sin conexión" tras 3 fallos consecutivos.

Cambios realizados:
1. Intervalos de 3s subidos a 10s (reduce carga del servidor)
2. Headers Accept: application/json agregados a:
   - POST /restaurant/kiosk-charge/{id}
   - POST /autopedido/confirm
3. .catch() con showError() agregados a funciones sin manejo de errores:
   - saveItemNotes(), changeItemQty(), removeItem()
   - sendToKitchen(), closeTable(), cancelOrderRequest()
   - confirmAdminPassword()
4. .catch() con alert() agregados en KDS:
   - markOrderReady(), deliverOrder(), completeOrder()
5. completeOrder() ya no cambia status de mesa Kiosko a AVAILABLE

Comportamiento de .catch() según contexto:
- Polling automático → catch silencioso (no molestar al usuario)
- Acciones del usuario → catch con showError() o alert() (feedback visual)
```

### 20.17 Modal "Solo Consumo" en Cobro de Restaurante

```
Propósito: Permitir al cajero agrupar todos los productos del pedido en una sola
línea "POR CONSUMO" en el comprobante, usando el código SUNAT 90101801.

Motivación: Algunos clientes no quieren que su boleta/factura muestre el detalle
de cada producto (ej. "Ceviche", "Limonada", "Menú"), sino solo el total como
"Por Consumo". Esto es común en restaurantes donde el consumo es general.

Arquitectura:
┌─────────────────────────────────────────┐
│ Modal de Cobro (Restaurante)            │
│ ┌─────────────────────────────────────┐ │
│ │ Checkbox: ☐ Solo Consumo            │ │
│ │          (todo como "POR CONSUMO")  │ │
│ └─────────────────────────────────────┘ │
└────────────────┬────────────────────────┘
                 │ POST /restaurant/orders/{id}/charge? solo_consumo=true
┌────────────────▼────────────────────────┐
│ RestaurantController@chargeOrder         │
│                                          │
│ if (solo_consumo) {                      │
│   InvoiceItem::create([                  │
│     'codigo' => '90101801',             │
│     'descripcion' => 'POR CONSUMO',     │
│     'cantidad' => 1,                    │
│     'precio_venta' => $total,           │
│   ]);                                    │
│ } else {                                 │
│   // Lógica actual: 1 item por producto  │
│ }                                        │
│                                          │
│ // Stock: siempre descuenta productos    │
│ foreach ($items as $item) {              │
│   $product->decrement('stock', ...);     │
│ }                                        │
└──────────────────────────────────────────┘

Código SUNAT 90101801:
- Corresponde a "Servicios de restaurante" en el catálogo de productos SUNAT
- Se usa en el campo codigo del InvoiceItem para que el XML sea válido
- Si se usara un código vacío o incorrecto, SUNAT rechazaría el comprobante
- Solo aplica cuando el checkbox "Solo Consumo" está activo

Stock:
- El stock se descuenta SIEMPRE de los productos reales del pedido
- El invoice item "POR CONSUMO" es solo para el comprobante fiscal
- No afecta el inventario ni el cuadre de caja

Cierre de caja:
- No afectado. La caja registradora lee Invoice.total y métodos de pago,
  no los items individuales. El total es el mismo.

Cambios en el código:
- Frontend (restaurant/index.blade.php): checkbox #chargeSoloConsumo en modal
- JS processCharge(): envía solo_consumo: true/false en el body del fetch
- RestaurantController@chargeOrder: cuando solo_consumo es true, crea un
  solo InvoiceItem con código 90101801 y descripción "POR CONSUMO"
```

### 20.18 Corrección de Validación de Stock en Productos

```
Propósito: Corregir la validación del campo stock en el formulario de productos
para que acepte decimales y no bloquee la edición cuando el stock es negativo.

Problema original:
- La columna stock en DB es decimal(12,4) (acepta decimales)
- La validación PHP decía: 'stock' => 'nullable|integer|min:0'
- integer no acepta decimales (5.5 falla)
- min:0 no acepta negativos (-5.5 falla)
- Al editar un producto con stock negativo, la validación fallaba aunque
  el usuario estuviera editando otro campo como codigo_sunat

Solución:
1. store (creación): 'stock' => 'nullable|numeric'
   - numeric acepta enteros y decimales
   - Se eliminó min:0 para permitir stock negativo si es necesario
2. update (edición): se eliminó stock de la validación
   - El stock no se puede modificar manualmente al editar
   - Se controla mediante compras, consumos internos y ventas
3. Edit view: campo stock readonly (fondo gris, no editable)
   - El usuario ve el stock actual pero no puede cambiarlo
4. Create view: step="0.01" en lugar de min="0"
   - Permite ingresar decimales al crear el producto

Justificación:
- La primera vez que se crea el producto se puede establecer un stock inicial
- Después, el stock solo se modifica mediante transacciones:
  - Compra (purchase): incrementa stock
  - Consumo interno (stock-output): decrementa stock
  - Venta (invoice/pos): decrementa stock
- No es buena práctica permitir edición manual del stock
```

### 20.5 Productos Compuestos y Reporte de Inventario (Julio 2026)

```
Productos Compuestos:

Propósito: Crear productos formados por uno o más productos simples (componentes).
Al vender un producto compuesto, se descuenta automáticamente el stock de cada componente.

Ejemplos:
- "Pan Cachanchas x 5 Und" (S/ 4.00) = 5 × "Pan Cachangas xUnd" (S/ 1.00 c/u)
- "Promoción de Navidad" (S/ 50.00) = 1 × "Panetón Donofrio 900gr" + 1 × "Champagne Royal" + 2 × "Leche Gloria azul" + 1 × "Chocolate Winter"

Estructura de datos:
- products.is_composite (boolean): Indica si el producto es compuesto
- product_components: Tabla que relaciona productos compuestos con sus componentes
  - parent_product_id: ID del producto compuesto
  - component_product_id: ID del producto componente
  - quantity: Cantidad del componente en el producto compuesto

Restricciones:
- Un producto compuesto NO puede ser componente de otro producto compuesto
- Los productos compuestos tienen stock = 0 (no manejan stock propio)
- El precio del producto compuesto se ingresa manualmente (no se calcula de los componentes)

Flujo de creación:
1. GET /products/composite/create → Formulario
2. POST /products/composite/store → Guarda producto + componentes
3. GET /products/{id}/composite/edit → Edita producto + componentes
4. PUT /products/{id}/composite/update → Actualiza producto + componentes

Flujo de venta (POS, Restaurante, Facturación):
1. Usuario agrega producto compuesto al carrito
2. Al procesar venta:
   - Si producto.is_composite:
       Por cada componente:
         stock_componente -= cantidad_componente × cantidad_vendida
   - Si no es compuesto:
       stock -= cantidad_vendida

Fix POS frontend:
- Problema: Productos compuestos tienen stock = 0, validación stock <= 0 bloqueaba venta
- Solución: Agregar condición !product.is_composite en validación de stock

Reporte de Inventario:

Propósito: Mostrar inventario actual con valor de venta y valor de costo.

Campo precio_compra:
- Se agrega a tabla products (default: 0)
- Se actualiza automáticamente en cada compra (PurchaseController::store)
- Se puede ingresar manualmente al crear/editar producto

Vista: GET /products/inventory-report
Menú: Productos → Reporte de Inventario

Muestra:
- Tarjetas de resumen: Total Productos, Total Stock, Valor Venta, Valor Costo
- Tabla: Código, Descripción, Categoría, Stock, Precio Compra, Precio Venta, Valor Total (Venta), Valor Total (Costo)
- Filtro por categoría
- Botones: Exportar Excel, Exportar PDF

Cálculos:
- Valor Total (Venta) = stock × precio
- Valor Total (Costo) = stock × precio_compra
- Total Stock = SUM(stock)

Exportación:
- Excel: GET /products/inventory-report/excel (PhpSpreadsheet)
- PDF: GET /products/inventory-report/pdf (Mpdf)
```

---

## 21. Solución de Problemas Comunes (Actualizado)

| Error | Causa | Solución |
|-------|-------|----------|
| `MissingAppKeyException` | APP_KEY inválida o cache desactualizado | `php artisan key:generate && php artisan config:clear` |
| `Duplicate entry for key 'products_company_id_codigo_unique'` | Código duplicado al duplicar producto | Corregido con `getNextProductCode()` que busca el código más alto |
| `Column 'company_id' cannot be null` | Usuario sin empresa asignada | `php artisan db:seed` o asignar manualmente |
| `Connection refused localhost:8080` | Reverb configurado sin servidor corriendo | Cambiar `BROADCAST_DRIVER=log` en `.env` |
| Print Server no responde | Quick Edit Mode de Windows | Usar `disable-quick-edit.ps1` o `start-hidden.vbs` |
| Cash drawer no abre | CORS bloqueando fetch local | Usar `mode: no-cors` + `Content-Type: application/x-www-form-urlencoded` |
| Certificado no se sube | Validación mimes rechaza .p12 | No usar `mimes:p12,pfx` en la validación |
| Certificado contraseña incorrecta | OpenSSL no puede leer .p12 | Verificar contraseña del certificado |
| Pedido no aparece en mesa | Fetch sin headers JSON | Agregar `Accept: application/json` a todos los fetch |
| Dos usuarios abren misma mesa | Race condition en openTable | **Corregido (nov-2026):** `openTable` usa transaccion + bloqueo de mesa y `order_version`; ver seccion 32 |
| Serie no se puede editar | Parámetro de ruta incorrecto | Usar `->parameters(['series' => 'serie'])` en Route::resource |
| Ubigeo no funciona | Inputs de texto en lugar de selects | Usar selects con cascada JavaScript |
| Class "Address" not found | Falta import en SummaryService | Agregar `use Greenter\Model\Company\Address` |
| Class "SoapClient" not found | La extensión `soap` no está habilitada en el PHP web | Habilitar `extension=soap` en el `php.ini` del PHP de Apache (8.4.27) y reiniciar Apache/Laragon |
| `0111 - No tiene el perfil para enviar comprobantes electrónicos` | El usuario SOL no tiene el perfil de emisión, o el usuario SOAP incluye el RUC (se enviaría RUC+RUC+usuario) | Asignar en SUNAT SOL el perfil "Emisión de comprobantes electrónicos" al usuario secundario; en Empresa dejar el SOAP Usuario sin RUC (el sistema lo normaliza) |
| `FUERA_DE_PLAZO` | El comprobante se emitió hace más de 3 días calendario (plazo SUNAT) | No se reenvía automáticamente; revisar/regularizar con el contador. `Invoice::DIAS_PLAZO_ENVIO` define el plazo. **Excepción:** un rechazo `0111` (perfil SOL) sí se puede reintentar fuera del plazo |
| JSON.parse: unexpected character | Excepción PHP devuelve HTML 500 | Revisar `storage/logs/laravel.log` |
| Data too long for correlativo | Correlativo > 10 chars en DB | Migración para ampliar columna a 30 |
| "No se ha configurado la contraseña" | setupSee() verifica password antes de buscar PEM | Reordenar: PEM primero, PKCS12 después |
| Guía de remisión falla | Falta Address import en servicio | Agregar uso de Greenter\Model\Company\Address |
| Column 'status' no acepta PENDING_PAYMENT | ENUM no incluye el valor | Migración add_pending_payment_to_restaurant_orders_status |
| Error de conexión al confirmar autopedido | table_id = null en FK NOT NULL | Mesa virtual Kiosko (is_for_kiosko=true) ahora provee table_id válido |
| Fetch one-shot sin feedback al usuario | Falta .catch() | Agregar showError()/alert() en catch |
| Ticket de autopedido no se imprime | printAutoPedidoTicket() no llama processQueue() | Agregar $this->processQueue() después de queuePrint() |
| Comanda impresa sin productos | Filtro $dests roto en kitchenTicket() | Eliminar filtro redundante (printKitchenOrder ya agrupa) |
| Caracteres extraños en ticket (ðŸ§¾) | Emoji no compatible con CP850 | Usar texto plano, no emojis |
| Modal de cobro en kiosk-orders no funciona | HTML del modal faltaba en la vista | Agregar charge-overlay en kiosk-orders.blade.php |
| Numeración kiosko no se reinicia | generateKioskoOrderNumber() usaba today() | Cambiar a contar desde fecha_apertura de caja abierta |
| Kiosko permite pedidos sin caja abierta | Falta validación en confirmOrder() | Verificar CashRegister ABIERTA antes de crear pedido |
| Stock validation falla con decimales | Validación usaba integer pero DB es decimal | Cambiar a nullable\|numeric |
| Producto con stock negativo no se puede editar | min:0 en validación de update | Eliminar stock de validación de update |
| SUNAT rechaza XML con "Por Consumo" | Código de producto incorrecto | Usar código 90101801 (servicios restaurante) |
| Tildes y ñ se ven como caracteres extraños en ticket | Texto enviado como UTF-8 a impresora CP850 | Usar getEscPos() que convierte a CP850 vía utf8ToCp850() |
| Command injection en CompanyController | Password certificado sin escape en exec() | Usar escapeshellarg() para todos los argumentos |
| Command injection en BackupController | Path sin escape en exec() | Usar escapeshellarg() para el path |
| Error fatal en NC/ND de facturas | Variable $client indefinida en GreenterService | Cambiar $client->direccion por $cd['direccion'] |
| ND de boleta rechazada por SUNAT | sendDebitNote no ruteaba por Resumen Diario | Agregar validación tipo_documento === '03' |
| Warning password indefinida | $password solo definida en else de setupSee() | Usar $company->certificado_password con null coalescing |
| Producto compuesto no se puede vender en POS | Validación stock <= 0 bloqueaba | Agregar condición !product.is_composite en validación |
| Reporte de inventario no muestra precio_compra | Campo no existía en BD | Agregar migración add_precio_compra_to_products_table |
| Ticket de bar muestra "COCINA" en vez de "BAR" | kitchenTicket() no pasaba $dest a buildKitchenHeader() | Agregar parámetro $dest a kitchenTicket() y pasarlo desde PrintService |
| Ticket de anulación no muestra productos | Filtro where('kitchen_status', 'CANCELLED') se ejecutaba antes de marcar items | Eliminar filtro redundante en cancelNotificationGrouped() |
| POS muestra S/ 0 en Yape y Plin | substr($pago,0,6) extraía "YAPE/5" en vez de "YAPE" | Usar explode('/', $pago)[0] con match(true) |
| Pago mixto "YAPE/80 + EFECTIVO/15" suma mal | Código dividía total entre partes en vez de leer montos reales | Usar explode('/', $part) para leer monto individual |
| Cajas no aparecen en el índice | index() usaba company_id del usuario en vez de empresa principal | Usar siempre Company::getMainCompany()->id |
| Cierre de caja: "3 mesas abiertas" pero son pedidos kiosko | Contaba todos los pedidos sin distinguir order_type | Separar conteo: where('order_type','!=','kiosko') y where('order_type','kiosko') |
| Ticket de caja impreso incompleto | Faltaban secciones (documentos, categorías, líneas eliminadas) | cashRegisterSummary() ahora incluye secciones completas |
| POS pierde carrito al cerrar navegador | saleItems[] en memoria, sin persistencia | Sistema de tabs con localStorage (pos_tabs, pos_activeTab) |
| Total de pedido incorrecto al agregar items | updateOrderTotals() usaba $order->items cacheado | Agregar $order->load('items') al inicio del método |
| "POR CONSUMO" no muestra productos individuales | Solo se creaba 1 InvoiceItem sin desglose | Columna detalle_consumo (JSON) + populate al cobrar |
| Modal cancelar kiosko usaba confirm() nativo | Sin feedback visual, sin info del pedido | Modal HTML con detalles y campo de contraseña admin |

---

## 22. Comandos Artisan (Actualizado)

| Comando | Propósito |
|---------|-----------|
| `php artisan print:process-queue` | Procesa cola de impresión |
| `php artisan sunat:download-padron` | Descarga, extrae e importa el padrón reducido de SUNAT a SQLite |
| `php artisan sunat:padron-queue` | Ejecuta la actualización del padrón solicitada desde el panel (cada minuto, en segundo plano) |
| `php artisan sunat:import-padron` | Importa un TXT del padrón SUNAT a SQLite y sincroniza clientes (opciones `--file`, `--remove-txt`) |
| `php artisan customers:sync-sunat-status` | Sincroniza el estado SUNAT de clientes con el padrón |
| `php artisan sunat:check-summaries` | Consulta estado de resúmenes diarios pendientes |
| `php artisan sunat:send-daily-summary` | Agrupa y envía boletas del día en un Resumen Diario |
| `php artisan sunat:retry-pending` | Reenvía PENDIENTE/ERROR + RECHAZADO 0111 (perfil SOL) |
| `php artisan sunat:retry-pending --include-rejected` | Incluye además los demás RECHAZADO (solo manual) y solo documentos dentro del plazo de 3 días (0111 se permite fuera de plazo) |
| `php artisan sunat:retry-pending --type=01` | Reenvía solo facturas pendientes |
| `php artisan sunat:retry-pending --type=03` | Reenvía solo boletas pendientes |
| `php artisan config:clear` | Limpia cache de configuración |
| `php artisan view:clear` | Limpia cache de vistas |
| `php artisan route:clear` | Limpia cache de rutas |
| `php artisan cache:clear` | Limpia cache de Laravel |
| `php artisan migrate` | Ejecuta migraciones |
| `php artisan db:seed` | Ejecuta seeders |
| `php artisan key:generate` | Genera APP_KEY |
| `php artisan route:list` | Lista rutas |
| `php artisan optimize` | Optimiza rendimiento |
| `php artisan migrate:rollback --step=1` | Revierte última migración |

---

## 23. Productos Compuestos (Julio 2026)

### 23.1 Descripción General

Los productos compuestos permiten crear productos formados por uno o más productos simples (componentes). Al vender un producto compuesto, el sistema descuenta automáticamente el stock de cada componente.

**Ejemplos:**
- "Pan Cachanchas x 5 Und" (S/ 4.00) = 5 × "Pan Cachangas xUnd" (S/ 1.00 c/u)
- "Promoción de Navidad" (S/ 50.00) = 1 × "Panetón Donofrio 900gr" + 1 × "Champagne Royal" + 2 × "Leche Gloria azul" + 1 × "Chocolate Winter"

### 23.2 Estructura de Base de Datos

**Tabla `products` (campo adicional):**
- `is_composite` (boolean, default: false) - Indica si el producto es compuesto

**Tabla `product_components`:**
```sql
CREATE TABLE product_components (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    parent_product_id BIGINT NOT NULL,
    component_product_id BIGINT NOT NULL,
    quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (parent_product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (component_product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_component (parent_product_id, component_product_id)
);
```

**Migraciones:**
- `2026_07_05_000002_add_is_composite_to_products_table.php`
- `2026_07_05_000003_create_product_components_table.php`

### 23.3 Modelo ProductComponent

**Archivo:** `app/Models/ProductComponent.php`

```php
protected $fillable = [
    'parent_product_id',
    'component_product_id',
    'quantity',
];

protected $casts = [
    'quantity' => 'decimal:2',
];

public function parent()
{
    return $this->belongsTo(Product::class, 'parent_product_id');
}

public function component()
{
    return $this->belongsTo(Product::class, 'component_product_id');
}
```

### 23.4 Actualizaciones en Modelo Product

**Archivo:** `app/Models/Product.php`

```php
// En $fillable
'is_composite',

// Relaciones
public function components()
{
    return $this->hasMany(ProductComponent::class, 'parent_product_id');
}

public function isComposite()
{
    return $this->is_composite;
}

// Scopes
public function scopeSimple($query)
{
    return $query->where('is_composite', false);
}

public function scopeComposite($query)
{
    return $query->where('is_composite', true);
}
```

### 23.5 Controlador ProductController

**Métodos agregados:**

```php
public function createComposite(Request $request)
{
    $companyId = $request->company_id ?? Company::first()->id;
    $codigo = 'PROD' . str_pad($this->getNextProductCode($companyId), 5, '0', STR_PAD_LEFT);
    $categories = Category::where('company_id', $companyId)->whereIn('estado', ['ACTIVO', 'ACT'])->get();
    $availableProducts = Product::where('company_id', $companyId)
        ->where('estado', 'ACTIVO')
        ->where('is_composite', false)
        ->get();
    
    return view('products.create_composite', compact('companyId', 'codigo', 'categories', 'availableProducts'));
}

public function storeComposite(Request $request)
{
    $validated = $request->validate([
        'company_id' => 'required|exists:companies,id',
        'codigo' => 'required|max:50',
        'descripcion' => 'required',
        'precio' => 'required|numeric|min:0',
        'tipo_afectacion' => 'required|in:GRA,EXO,INA,EXE',
        'category_id' => 'nullable|exists:categories,id',
        'components' => 'required|array|min:1',
        'components.*.product_id' => 'required|exists:products,id',
        'components.*.quantity' => 'required|numeric|min:0.01',
    ]);

    // Validar que los componentes no sean productos compuestos
    foreach ($request->components as $component) {
        if (Product::find($component['product_id'])->is_composite) {
            return back()->withErrors([
                'components' => 'Un producto compuesto no puede ser componente de otro producto compuesto.'
            ])->withInput();
        }
    }

    $validated['stock'] = 0;
    $validated['is_composite'] = true;
    $product = Product::create($validated);

    foreach ($request->components as $component) {
        $product->components()->create([
            'component_product_id' => $component['product_id'],
            'quantity' => $component['quantity'],
        ]);
    }

    Cache::forget('restaurant_products_' . $request->company_id);
    return redirect()->route('products.index', ['company_id' => $request->company_id])
        ->with('success', 'Producto compuesto creado correctamente');
}

public function editComposite(Product $product)
{
    if (!$product->is_composite) abort(404);
    
    $categories = Category::where('company_id', $product->company_id)->whereIn('estado', ['ACTIVO', 'ACT'])->get();
    $availableProducts = Product::where('company_id', $product->company_id)
        ->where('estado', 'ACTIVO')
        ->where('is_composite', false)
        ->where('id', '!=', $product->id)
        ->get();
    $product->load('components.component');

    return view('products.edit_composite', compact('product', 'categories', 'availableProducts'));
}

public function updateComposite(Request $request, Product $product)
{
    if (!$product->is_composite) abort(404);

    $validated = $request->validate([
        'codigo' => 'required|max:50',
        'descripcion' => 'required',
        'precio' => 'required|numeric|min:0',
        'tipo_afectacion' => 'required|in:GRA,EXO,INA,EXE',
        'category_id' => 'nullable|exists:categories,id',
        'components' => 'required|array|min:1',
        'components.*.product_id' => 'required|exists:products,id',
        'components.*.quantity' => 'required|numeric|min:0.01',
    ]);

    $product->update($validated);
    $product->components()->delete();
    
    foreach ($request->components as $component) {
        $product->components()->create([
            'component_product_id' => $component['product_id'],
            'quantity' => $component['quantity'],
        ]);
    }

    Cache::forget('restaurant_products_' . $product->company_id);
    return redirect()->route('products.show', $product)->with('success', 'Producto compuesto actualizado');
}
```

**Actualización en método `index()`:**
```php
$filter = $request->get('filter', 'all');
$products = Product::where('company_id', $companyId)
    ->where('estado', 'ACTIVO')
    ->when($filter === 'simple', fn($q) => $q->where('is_composite', false))
    ->when($filter === 'composite', fn($q) => $q->where('is_composite', true))
    // ... resto del código
```

### 23.6 Rutas

**Archivo:** `routes/web.php` (dentro del grupo `admin`)

```php
Route::get('/products/composite/create', [ProductController::class, 'createComposite'])->name('products.composite.create');
Route::post('/products/composite/store', [ProductController::class, 'storeComposite'])->name('products.composite.store');
Route::get('/products/{product}/composite/edit', [ProductController::class, 'editComposite'])->name('products.composite.edit');
Route::put('/products/{product}/composite/update', [ProductController::class, 'updateComposite'])->name('products.composite.update');
```

### 23.7 Vistas

**Archivos creados:**
- `resources/views/products/create_composite.blade.php`
- `resources/views/products/edit_composite.blade.php`

**Características:**
- Formulario con campos básicos del producto (código, descripción, precio, categoría)
- Sección dinámica para agregar componentes
- Selector de producto + cantidad por componente
- Cálculo automático del total de componentes (solo informativo)
- Validación JavaScript para evitar agregar productos compuestos como componentes
- Botones para agregar/eliminar componentes dinámicamente

**Actualizaciones en vistas existentes:**
- `products/index.blade.php`:
  - Botón "Producto Compuesto" agregado
  - Filtro Todos/Simples/Compuestos
  - Columna "Tipo" (badge Simple/Compuesto)
  - Columna "Componentes" (cantidad de productos)
  - Enlace de edición cambia según tipo de producto

- `products/show.blade.php`:
  - Sección "Componentes del Producto Compuesto" (solo si es compuesto)
  - Tabla con componentes, cantidades y precios
  - Badge de tipo en info-box de stock

### 23.8 Lógica de Descuento de Stock

**Actualizaciones en controladores de ventas:**

**PosController.php (líneas 162-172):**
```php
if ($producto->is_composite) {
    foreach ($producto->components as $component) {
        $componentProduct = $component->component;
        if ($componentProduct) {
            $componentProduct->decrement('stock', $component->quantity * $item['quantity']);
        }
    }
} else {
    $producto->decrement('stock', $item['quantity']);
}
```

**RestaurantController.php (líneas 1002-1012):**
```php
if ($product->is_composite) {
    foreach ($product->components as $component) {
        $componentProduct = $component->component;
        if ($componentProduct) {
            $componentProduct->decrement('stock', $component->quantity * $item->quantity);
        }
    }
} else {
    $product->decrement('stock', $item->quantity);
}
```

**InvoiceController.php (líneas 157-168):**
```php
if ($product->is_composite) {
    foreach ($product->components as $component) {
        $componentProduct = $component->component;
        if ($componentProduct) {
            $componentProduct->stock = $componentProduct->stock - ($component->quantity * $item['cantidad']);
            $componentProduct->save();
        }
    }
} else {
    $product->stock = $product->stock - $item['cantidad'];
    $product->save();
}
```

### 23.9 Fix POS Frontend

**Archivo:** `resources/views/pos/index.blade.php`

**Problema:** Los productos compuestos tienen `stock = 0` (siempre), por lo tanto NO se podían vender en el POS.

**Solución (líneas 633-640, 674):**
```javascript
// Permitir productos compuestos aunque tengan stock = 0
if (!product.is_composite && product.stock <= 0) {
    showError('Sin stock');
    return;
}

// En increaseQty:
if (product.is_composite || existingItem.quantity < product.stock) {
    existingItem.quantity++;
}
```

### 23.10 Consideraciones Importantes

- **Stock de productos compuestos:** Siempre es 0 (no manejan stock propio)
- **Validación:** Un producto compuesto NO puede ser componente de otro producto compuesto
- **Visibilidad:** Los productos compuestos aparecen en POS, Restaurante y Kiosko
- **Precio:** Se ingresa manualmente (NO se calcula automáticamente de los componentes)
- **Anidación:** NO se permite (un compuesto no puede ser componente de otro)

---

## 24. Campo precio_compra y Reporte de Inventario (Julio 2026)

### 24.1 Campo precio_compra

**Propósito:** Almacenar el último precio de compra de cada producto para calcular el valor del inventario.

**Migración:** `2026_07_07_181559_add_precio_compra_to_products_table.php`

```php
Schema::table('products', function (Blueprint $table) {
    $table->decimal('precio_compra', 12, 4)->default(0)->after('precio_minimo');
});
```

**Actualización en modelo Product:**
```php
protected $fillable = [
    // ... otros campos
    'precio_compra',
];
```

**Actualización en vistas:**
- `products/create.blade.php`: Campo "Precio de Compra" agregado
- `products/edit.blade.php`: Campo "Precio de Compra" agregado

**Actualización en ProductController:**
```php
// store()
$validated = $request->validate([
    // ... otras validaciones
    'precio_compra' => 'nullable|numeric|min:0',
]);
$validated['precio_compra'] = $validated['precio_compra'] ?? 0;

// update()
$validated = $request->validate([
    // ... otras validaciones
    'precio_compra' => 'nullable|numeric|min:0',
]);
```

**Actualización en PurchaseController@store:**
```php
$product = Product::find($item['product_id']);
$product->precio_compra = $item['precio'];  // Último precio de compra
$product->stock += $item['cantidad'];
$product->save();
```

### 24.2 Reporte de Inventario

**Propósito:** Mostrar el inventario actual con valor de venta y valor de costo.

**Rutas:**
```php
Route::get('/products/inventory-report', [ProductController::class, 'inventoryReport'])->name('products.inventory.report');
Route::get('/products/inventory-report/excel', [ProductController::class, 'inventoryReportExcel'])->name('products.inventory.report.excel');
Route::get('/products/inventory-report/pdf', [ProductController::class, 'inventoryReportPdf'])->name('products.inventory.report.pdf');
```

**Métodos en ProductController:**

```php
public function inventoryReport(Request $request)
{
    $companyId = $request->company_id ?? Company::first()->id;
    $categoryId = $request->get('category_id');
    
    $categories = Category::where('company_id', $companyId)
        ->whereIn('estado', ['ACTIVO', 'ACT'])
        ->orderBy('nombre')
        ->get();
    
    $products = Product::with('category')
        ->where('company_id', $companyId)
        ->where('estado', 'ACTIVO')
        ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
        ->orderBy('descripcion')
        ->get();
    
    $totalProductos = $products->count();
    $totalStock = $products->sum('stock');
    $totalValorVenta = $products->sum(fn($p) => $p->stock * $p->precio);
    $totalValorCosto = $products->sum(fn($p) => $p->stock * $p->precio_compra);
    
    return view('products.inventory_report', compact(
        'products', 'categories', 'categoryId', 'companyId',
        'totalProductos', 'totalStock', 'totalValorVenta', 'totalValorCosto'
    ));
}

public function inventoryReportExcel(Request $request)
{
    $companyId = $request->company_id ?? Company::first()->id;
    $categoryId = $request->get('category_id');
    
    $products = Product::with('category')
        ->where('company_id', $companyId)
        ->where('estado', 'ACTIVO')
        ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
        ->orderBy('descripcion')
        ->get();
    
    $data = [['Código', 'Descripción', 'Categoría', 'Stock', 'Precio Compra', 'Precio Venta', 'Valor Total (Venta)', 'Valor Total (Costo)']];
    
    foreach ($products as $p) {
        $data[] = [
            $p->codigo,
            $p->descripcion,
            $p->category->nombre ?? 'Sin categoría',
            $p->stock,
            $p->precio_compra,
            $p->precio,
            $p->stock * $p->precio,
            $p->stock * $p->precio_compra,
        ];
    }
    
    return $this->exportSpreadsheet($data, 'inventario_' . now()->format('Ymd_His') . '.xlsx');
}

public function inventoryReportPdf(Request $request)
{
    $companyId = $request->company_id ?? Company::first()->id;
    $categoryId = $request->get('category_id');
    
    $products = Product::with('category')
        ->where('company_id', $companyId)
        ->where('estado', 'ACTIVO')
        ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
        ->orderBy('descripcion')
        ->get();
    
    $totalProductos = $products->count();
    $totalStock = $products->sum('stock');
    $totalValorVenta = $products->sum(fn($p) => $p->stock * $p->precio);
    $totalValorCosto = $products->sum(fn($p) => $p->stock * $p->precio_compra);
    
    $pdf = new \Mpdf\Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
        'margin_top' => 15,
        'margin_bottom' => 15,
    ]);
    
    $html = view('products.inventory_report_pdf', compact(
        'products', 'totalProductos', 'totalStock', 
        'totalValorVenta', 'totalValorCosto'
    ))->render();
    
    $pdf->WriteHTML($html);
    
    return $pdf->Output('inventario_' . now()->format('Ymd_His') . '.pdf', 'D');
}
```

**Vistas creadas:**
- `resources/views/products/inventory_report.blade.php`
- `resources/views/products/inventory_report_pdf.blade.php`

**Características:**
- Tabla con columnas: Código, Descripción, Categoría, Stock, Precio Compra, Precio Venta, Valor Total (Venta), Valor Total (Costo)
- Filtro por categoría
- Tarjetas de resumen: Total Productos, Total Stock, Valor Venta, Valor Costo
- Botones de exportación: Excel, PDF
- Resaltado en rojo para stock negativo
- Resaltado en amarillo para stock cero
- Formato PDF con estilos profesionales

**Actualización en menú:**
```blade
<!-- resources/views/layouts/admin.blade.php -->
<li class="nav-item">
  <a href="{{ route('products.inventory.report') }}" class="nav-link">
    <i class="far fa-circle nav-icon"></i>
    <p>Reporte de Inventario</p>
  </a>
</li>
```

---

## 25. Correcciones de Seguridad y Bugs (Julio 2026)

### 25.1 Command Injection en CompanyController y BackupController

**Problema:** Passwords y paths se interpolaban directamente en comandos shell sin escape.

**Archivos afectados:**
- `app/Http/Controllers/CompanyController.php` (líneas 107-108, 124, 160-161)
- `app/Http/Controllers/BackupController.php` (línea 46)

**Solución:** Uso de `escapeshellarg()` para escapar todos los argumentos.

**Ejemplo (CompanyController.php:107):**
```php
// Antes (inseguro):
$verifyCmd = "\"$opensslBin\" pkcs12 -in \"$tempPath\" -passin pass:$certPassword -noout 2>&1";

// Después (seguro):
$verifyCmd = escapeshellarg($opensslBin) . ' pkcs12 -in ' . escapeshellarg($tempPath) . ' -passin pass:' . escapeshellarg($certPassword) . ' -noout 2>&1';
```

### 25.2 Variable `$client` indefinida en GreenterService

**Problema:** En `sendCreditNote()` y `sendDebitNote()`, se usaba `$client->direccion` pero `$client` no existía en ese scope.

**Archivos afectados:**
- `app/Services/GreenterService.php` (líneas 112, 298)

**Solución:** Cambiar `$client->direccion` por `$cd['direccion']`.

```php
// Antes (error):
$clientAddress->setDireccion($client->direccion);

// Después (correcto):
$clientAddress->setDireccion($cd['direccion']);
```

### 25.3 `sendDebitNote` no ruteaba boletas por Resumen Diario

**Problema:** `sendDebitNote()` no tenía validación para detectar boletas y las enviaba por SOAP individual (SUNAT rechazaba).

**Archivo afectado:** `app/Services/GreenterService.php` (línea 244-247)

**Solución:** Agregar validación igual que en `sendCreditNote()`.

```php
// ND relacionada a Boleta debe ir por Resumen Diario
if ($invoice->tipo_documento === '03') {
    return $this->sendNoteViaSummary($invoice, $company, '08', $motivo, $descripcion);
}
```

### 25.4 Variable `$password` indefinida en SummaryService y SpecialDocumentService

**Problema:** `$password` se definía solo dentro del `else` (cuando NO existe PEM), pero se usaba fuera del if/else.

**Archivos afectados:**
- `app/Services/SummaryService.php` (línea 57)
- `app/Services/SpecialDocumentService.php` (línea 57)

**Solución:** Usar directamente `$company->certificado_password` con null coalescing.

```php
// Antes (error):
$sunatPassword = $company->soap_password ?? $password;

// Después (correcto):
$sunatPassword = $company->soap_password ?? $company->certificado_password ?? '';
```

### 25.5 Header de comanda de bar mostraba "COCINA" en vez de "BAR"

**Problema:** Al enviar un producto con `kds_destination = 'bar'` a la impresora de bar, la comanda imprimía "*** COCINA ***" en el header en lugar de "*** BAR ***".

**Archivos afectados:**
- `app/Services/PlainTextTicket.php` (línea 118-121)
- `app/Services/PrintService.php` (línea 64)

**Causa:** El método `kitchenTicket()` no aceptaba el parámetro `$dest` y siempre llamaba a `buildKitchenHeader($order)` sin especificar el destino, por lo que usaba el valor por defecto `'cocina'`.

```php
// Antes (roto):
public static function kitchenTicket($order, string $format = 'text'): string
{
    $t = new self($format);
    $t->buildKitchenHeader($order);  // ← siempre 'cocina'
    // ...

// Después (corregido):
public static function kitchenTicket($order, string $format = 'text', string $dest = 'cocina'): string
{
    $t = new self($format);
    $t->buildKitchenHeader($order, $dest);  // ← usa el destino correcto
    // ...
```

**Solución:**
1. `PlainTextTicket.php`: Agregar parámetro `$dest` a `kitchenTicket()` y pasarlo a `buildKitchenHeader()`
2. `PrintService.php`: Pasar `$dest` al llamar `kitchenTicket()` (línea 64)

**Resultado:**
- Productos con `kds_destination = 'bar'` → Header muestra "*** BAR ***"
- Productos con `kds_destination = 'cocina2'` → Header muestra "*** COCINA 2 ***"
- Productos con `kds_destination = 'cocina'` → Header muestra "*** COCINA ***"

### 25.6 Ticket de anulación no mostraba productos cancelados

**Problema:** Al cancelar un pedido completo desde el restaurante, el ticket de anulación se imprimía pero no mostraba ningún producto. Solo aparecía el encabezado "*** ANULACIÓN COCINA ***" sin la lista de productos.

**Archivo afectado:** `app/Services/PlainTextTicket.php` (línea 179)

**Causa:** Error en el orden de ejecución. En el flujo de `cancelOrder()` (`RestaurantController.php:583-642`):

```
1. Se cargan los items (status SENT/READY/DELIVERED)
2. Se llama a printCancelNotificationGrouped() → se imprime el ticket
3. Recién después se marcan los items como CANCELLED en BD
```

El método `cancelNotificationGrouped()` filtraba los items con `where('kitchen_status', 'CANCELLED')`, pero en el momento de la impresión los items AÚN NO estaban marcados como cancelados.

```php
// Antes (roto):
$items = $order->items->where('kds_destination', $dest)->where('kitchen_status', 'CANCELLED');
//                                                                  ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
//                                                                  No encuentra items (status = SENT/READY)

// Después (corregido):
$items = $order->items->where('kds_destination', $dest);
//      ^^ Sin filtro de status, los items ya fueron filtrados antes
```

**Solución:** Eliminar el filtro `->where('kitchen_status', 'CANCELLED')` porque:
- Los items ya fueron pre-filtrados en `printCancelNotificationGrouped()` (solo pasa items SENT/READY/DELIVERED)
- La cancelación en BD ocurre después de la impresión

### 25.7 POS Multi-venta con Tabs y localStorage

**Problema:** POS solo permitía una venta a la vez. Al cerrar el navegador, se perdía el carrito.

**Archivo afectado:** `resources/views/pos/index.blade.php`

**Solución:** Reemplazar `saleItems[]` por un sistema de tabs múltiples con persistencia en localStorage.

**Estructura de datos:**
```javascript
let saleTabs = [{
    id: 1, name: 'Venta 1',
    items: [{id, name, price, quantity}],
    customerId, customerName, documentType, paymentMethod
}];
let activeTabId = 1;
```

**Funcionalidades:**
- Barra de tabs con botón "+" para nuevas ventas
- Cada tab independiente con su propio carrito, cliente y método de pago
- Al cambiar de tab se guarda el estado actual y se carga el nuevo
- Cierre de tab con confirmación si tiene productos
- Persistencia automática en localStorage (`pos_tabs`, `pos_activeTab`)
- Al recargar la página o reabrir el navegador, se restauran todas las ventas

### 25.8 Fix Método de Pago Yape y Plin

**Problema:** Yape y Plin se contabilizaban como "Otro" porque el matcheo `substr($pago, 0, 6)` extraía "YAPE/5" (6 caracteres) que no coincidía con "YAPE" (4 caracteres).

**Archivo afectado:** `app/Http/Controllers/CashRegisterController.php`

**Solución:** Usar `explode('/', $pago)[0]` en vez de `substr($pago, 0, 6)` para extraer el nombre del método. Cambiar `match($key)` por `match(true)` con `str_starts_with()`.

```php
// Antes (roto):
$key = strtoupper(substr($pago, 0, 6));
match ($key) {
    'EFECTI' => ...,
    'YAPE' => ...,    // ← 'YAPE/5' != 'YAPE'
    'PLIN' => ...,    // ← nunca matchea
};

// Después (corregido):
$key = strtoupper(explode('/', $pago)[0]);
match (true) {
    str_starts_with($key, 'EFECT') => ...,
    $key === 'YAPE' => ...,
    $key === 'PLIN' => ...,
};
```

**Aplicado en:** `show()`, `printCaja()` y `close()` del CashRegisterController.

### 25.9 Fix Montos en Pagos Mixtos

**Problema:** Pagos mixtos como "YAPE/80 + EFECTIVO/15" dividían el total entre las partes (S/ 47.50 cada uno) en vez de usar los montos reales (S/ 80 y S/ 15).

**Ejemplo:** Venta NV01-00003829 de S/ 95 con pago "YAPE/80 + EFECTIVO/15":
- Antes: Yape S/ 47.50 + Efectivo S/ 47.50 = S/ 95 (montos incorrectos)
- Ahora: Yape S/ 80.00 + Efectivo S/ 15.00 = S/ 95 (montos correctos)

**Archivo afectado:** `app/Http/Controllers/CashRegisterController.php`

**Solución:** En `show()` y `printCaja()`, parsear el monto real de cada parte con `explode('/', $part)`:

```php
if (str_contains($part, '/')) {
    [$metName, $metAmt] = explode('/', $part);  // Lee monto real
    $amt = min((float) $metAmt, $venta->total);
} else {
    $metName = $part;
    $amt = round($venta->total / count($parts), 2);
}
```

### 25.10 Sistema Mono-Empresa

**Problema:** El sistema tenía 2 empresas y usuarios asignados a diferentes `company_id`. El `index()` de caja usaba `Auth::user()->company_id` que podía ser null o 2, mientras todas las cajas eran de `company_id = 1`.

**Archivo afectado:** `app/Http/Controllers/CashRegisterController.php`

**Solución:**
1. Marcar empresa #1 como `is_main = true`, desactivar empresa #2
2. `index()` y `open()` usan siempre `Company::getMainCompany()->id`
3. Eliminada la lógica de fallback basada en el `company_id` del usuario

### 25.11 Modal de Cancelación en Kiosk Orders

**Problema:** Cancelar pedidos kiosko usaba `confirm()` y `prompt()` nativos del navegador (muy simple).

**Archivo afectado:** `resources/views/restaurant/kiosk-orders.blade.php`

**Solución:** Modal HTML profesional con:
- Número de pedido e items mostrados en caja amarilla informativa
- Campo de contraseña de admin (visible solo si el pedido ya está en cocina)
- Botón "Sí, Anular" con spinner de carga
- Errores inline (sin alerts)
- Confirmación: "¿Está seguro de anular este pedido? Esta acción no se puede deshacer."

### 25.12 Cierre de Caja: Mensaje Específico Mesas vs Kiosko

**Problema:** Al cerrar caja con pedidos abiertos, el mensaje decía "3 mesa(s) con pedidos abiertos" aunque fueran pedidos del kiosko.

**Archivo afectado:** `app/Http/Controllers/CashRegisterController.php`

**Solución:** Separar el conteo de pedidos por `order_type`:

```php
$openTables = RestaurantOrder::whereNotIn('status', ['COMPLETED','CANCELLED'])
    ->where('order_type', '!=', 'kiosko')->count();
$openKiosko = RestaurantOrder::whereNotIn('status', ['COMPLETED','CANCELLED'])
    ->where('order_type', 'kiosko')->count();

// Mensajes resultantes:
// "2 mesa(s) con pedidos abiertos"
// "3 pedido(s) de kiosko pendientes"
// "2 mesa(s) con pedidos abiertos y 3 pedido(s) de kiosko pendientes"
```

### 25.13 Ticket de Cierre de Caja Completo

**Problema:** El ticket impreso en "Imprimir en Caja" solo mostraba totales básicos (Total Ventas, Método Pago, Apertura/Cierre). Faltaban secciones del ticket 80mm.

**Archivo afectado:** `app/Services/PlainTextTicket.php`

**Solución:** `cashRegisterSummary()` ahora incluye:
- RESUMEN POR DOCUMENTO (Facturas, Boletas, NV con conteo y total)
- POR METODO DE PAGO (Efectivo, Tarjeta, Yape, Plin)
- COMPROBANTES (número, total, cliente, método pago)
- POR CATEGORIA
- PRODUCTOS VENDIDOS
- LINEAS ELIMINADAS

```php
// Sección comprobantes con cliente y método de pago
foreach ($ventas as $venta) {
    $cliente = $venta->customer->nombre ?? 'Clientes Varios';
    $pago = $venta->metodo_pago ?? 'EFECTIVO';
    $t->text($full . ' - S/ ' . number_format($venta->total, 2));
    $t->text('  ' . $cliente . ' (' . $pago . ')');
}
```

### 25.14 Fix `updateOrderTotals()` con Datos Stale

**Problema:** `updateOrderTotals()` usaba `$order->items` (cacheado en memoria) que no reflejaba items recién creados/eliminados en el mismo request.

**Archivo afectado:** `app/Http/Controllers/Restaurant/RestaurantController.php:1064`

**Solución:** Forzar recarga desde BD con `$order->load('items')` al inicio del método.

### 25.15 Desglose de Productos en "POR CONSUMO"

**Problema:** Ventas con `soloConsumo = true` agrupaban todos los productos como "POR CONSUMO" en el reporte de caja, sin mostrar los productos individuales.

**Archivos afectados:**
- `database/migrations/2026_07_08_000001_add_detalle_consumo_to_invoice_items_table.php`
- `app/Models/InvoiceItem.php`
- `app/Http/Controllers/Restaurant/RestaurantController.php`
- `app/Http/Controllers/CashRegisterController.php`

**Solución:**
1. Agregar columna `detalle_consumo` (JSON) a `invoice_items`
2. Al cobrar con `soloConsumo`, guardar desglose de productos en el JSON
3. En `getCashRegisterData()`, si encuentra `detalle_consumo`, usar el desglose en vez de "POR CONSUMO"

---

## 26. Verificación y Despliegue (Julio 2026)

### 26.1 Verificación del Flujo de Caja

Se realizaron pruebas automatizadas del flujo completo: abrir caja → 20 ventas en restaurante → eliminaciones de items → cerrar caja.

**Prueba 1 (Caja #2):**
- 20 ventas de 5-8 productos cada una
- 13 items eliminados en 8 pedidos
- 4 ventas con `soloConsumo` + desglose de productos
- Resultado: 257 unidades COINCIDEN entre reporte y pedidos

**Prueba 2 (Caja #4) — validación de métodos de pago:**
- 20 ventas distribuidas equitativamente: 5 Efectivo, 5 Tarjeta, 5 Yape, 5 Plin
- 8 items eliminados en 6 pedidos
- Resultado verificado:

| Método | Antes del fix | Después del fix |
|--------|---------------|-----------------|
| Efectivo | S/ 2,211.90 | S/ 2,211.90 ✅ |
| Tarjeta | S/ 1,975.70 | S/ 1,975.70 ✅ |
| Yape | S/ 0.00 ❌ | S/ 2,495.70 ✅ |
| Plin | S/ 0.00 ❌ | S/ 1,866.60 ✅ |
| Otro | S/ 4,362.30 ❌ | S/ 0.00 ✅ |

**Scripts de prueba** (almacenados en `storage/app/tmp/`):
- `test_caja.php` / `test_caja2.php` — generan ventas de prueba
- `compare_products.php` — compara productos vendidos reporte vs pedidos
- `compare_lines.php` — compara líneas eliminadas reporte vs pedidos
- `clean_ventas.php` / `clean_productos.php` — limpian datos de prueba (scripts destructivos de reset; están en `eliminar-ventas-productos/`, ver su `readme.md`)

### 26.2 Restauración de Base de Datos de Cliente

**Síntoma:** Al restaurar una BD de cliente, el historial de cierres de caja no aparecía en `/cashregisters`.

**Causa:** El usuario logueado ("Administrador") tenía `company_id = 2` (Demo Company), pero las 113 cajas restauradas pertenecían a `company_id = 1` (NOLE GUERRERO DANIEL MESIAS). El `index()` filtraba por el `company_id` del usuario, resultando vacío.

**Solución aplicada (ver sección 25.10):**
1. Marcar empresa #1 como `is_main = true` y desactivar empresa #2
2. `CashRegisterController@index` y `@open` usan siempre `Company::getMainCompany()->id`

**Datos verificados tras el fix:**
- 113 cajas en BD (112 CERRADAS + 1 ABIERTA)
- Todas pertenecientes a `company_id = 1`

### 26.3 Despliegue al Cliente

**Proceso de actualización en el cliente:**

```bash
# En la máquina del cliente
cd facturafacil
git pull origin main        # Obtener últimos cambios
php artisan view:clear       # Limpiar vistas compiladas
php artisan config:clear     # Limpiar configuración cacheada
php artisan migrate          # Aplicar migraciones nuevas (si las hay)
```

**Migraciones nuevas que debe aplicar el cliente:**
- `2026_07_05_000002` — `is_composite` en products
- `2026_07_05_000003` — tabla product_components
- `2026_07_07_181559` — `precio_compra` en products
- `2026_07_08_000001` — `detalle_consumo` en invoice_items

**Importante:** Si el cliente tiene datos existentes:
- Las ventas previas seguirán mostrando "POR CONSUMO" (sin `detalle_consumo`), solo las nuevas mostrarán desglose
- Los productos existentes tendrán `precio_compra = 0` hasta que se registren nuevas compras
- No es necesario borrar datos — todas las migraciones son aditivas

### 26.4 Commits de Julio 2026

| Commit | Contenido |
|--------|-----------|
| `c3ccc41` | Update CashRegisterController.php |
| `f882022` | Eliminar ventas y productos (scripts de prueba) |
| `56e810b` | Fix eliminar-ventas-productos |
| `21d1068` | Update index.blade.php (POS multi-venta) |
| `c276ee0` | Update PlainTextTicket.php |
| `229930a` | Update CashRegisterController.php |
| `2c73b92` | Update CashRegisterController.php (fix pagos mixtos) |

---

## 27. Dividir Cuenta (Agosto 2026)

### 27.1 Descripción General

Permite dividir la cuenta de un pedido en 2+ comprobantes independientes. Ejemplo: un pedido con 2 cafés, 1 hamburguesa clásica, 1 hamburguesa royal y 2 jugos, puede dividirse en:
- División A: 1 café + 1 hamburguesa clásica + 1 jugo (NV)
- División B: 1 café + 1 hamburguesa royal + 1 jugo (Boleta)

### 27.2 Características

| Característica | Descripción |
|----------------|-------------|
| **División por cantidad** | 2 cafés → 1 en división A, 1 en división B (o quedan pendientes) |
| **Documento distinto por división** | Cada división puede ser NV, Boleta o Factura |
| **Solo consumo por división** | Cada división activa su propio "POR CONSUMO" con desglose JSON |
| **Badge "Pagado"** | Items ya facturados se muestran tachados/opacados con etiqueta "Pagado" en el POS |
| **Remanente con "Cobrar"** | Los items no asignados en la división quedan pendientes y se cobran con el botón "Cobrar" |
| **Desaparecen del KDS** | Items pagados salen del Kitchen Display System |

### 27.3 Base de Datos

**Migración:** `2026_07_24_000001_add_paid_invoice_id_to_restaurant_order_items_table.php`

```php
Schema::table('restaurant_order_items', function (Blueprint $table) {
    $table->foreignId('paid_invoice_id')->nullable()->after('cancelled_by');
});
```

- `paid_invoice_id = NULL` → item sin cobrar
- `paid_invoice_id = <invoice_id>` → item ya cobrado en ese comprobante

### 27.4 Modelo RestaurantOrderItem

```php
// Nuevo campo en fillable
'paid_invoice_id',

// Nueva relación
public function paidInvoice(): BelongsTo
{
    return $this->belongsTo(Invoice::class, 'paid_invoice_id');
}
```

### 27.5 Ruta

```php
Route::post('/restaurant/orders/{orderId}/split-charge', [RestaurantController::class, 'splitChargeOrder'])->name('restaurant.orders.splitCharge');
```

### 27.6 Endpoint `splitChargeOrder`

**Payload:**
```json
{
  "splits": [
    {
      "items": [{"item_id": 101, "quantity": 1}],
      "customer_id": null,
      "document_type": "NV",
      "payments": [{"method": "EFECTIVO", "amount": 22.00}],
      "solo_consumo": false
    },
    {
      "items": [{"item_id": 101, "quantity": 1}, {"item_id": 102, "quantity": 1}],
      "customer_id": null,
      "document_type": "03",
      "payments": [{"method": "YAPE", "amount": 30.00}],
      "solo_consumo": false
    }
  ]
}
```

**Lógica:**
```
1. Validar: usuario no mozo, caja abierta, orden no OPEN
2. Cargar items activos (no CANCELLED, paid_invoice_id NULL)
3. Validar que cada item no exceda la cantidad disponible
4. Por cada split:
   - Cantidad parcial → clon pagado + reducir item original
   - Cantidad total → marcar item original
   - Crear Invoice + InvoiceItems (detalle_consumo si solo_consumo)
   - Descontar stock una vez por item
   - Actualizar caja en vivo
5. Si todos los items pagados → orden COMPLETED + mesa AVAILABLE
6. Si quedan items → orden sigue activa, remaining_total > 0
```

### 27.7 Refactor de `chargeOrder()`

Se extrajo el helper `createInvoiceFromItems()` que reutilizan `chargeOrder()` y `splitChargeOrder()`.

**Cambios clave en `chargeOrder()`:**
- A2/A5: solo cobra items con `paid_invoice_id = NULL` (remanente)
- Marca items como pagados con el invoice generado
- Marca la orden COMPLETED solo cuando no quedan items sin pagar

### 27.8 Ajustes de Seguridad (A1-A5)

| Ajuste | Proceso | Protección |
|--------|---------|------------|
| **A1** | `splitChargeOrder()` | Orden COMPLETED solo cuando todos items pagados → no bloquea cierre de caja |
| **A2** | `chargeOrder()` remanente | Filtra `paid_invoice_id = NULL` → no duplica cobros |
| **A3** | Cantidades parciales | Divide item en clon pagado → soporta "2 cafés → 1 y 1" |
| **A4** | `cancelOrder()` / `removeItem()` | Bloquea operaciones sobre items pagados → integridad comprobantes |
| **A5** | `chargeOrder()` setRelation | Excluye items pagados al cobrar remanente |

### 27.9 Modificaciones en otros métodos

| Método | Cambio |
|--------|--------|
| `getOrder()` | Devuelve `paid_invoice_id` por item, `paid_total`, `remaining_total` |
| `getKitchenOrders()` | `whereNull('paid_invoice_id')` → items pagados fuera del KDS |
| `updateOrderTotals()` | Excluye items con `paid_invoice_id` del total |
| `cancelOrder()` | A4: bloquea anulación si hay items pagados |
| `removeItem()` | A4: bloquea eliminación de items pagados |
| `addItem()` | Fusiona items solo si `paid_invoice_id IS NULL` → no mezcla cantidad nueva con un clon ya facturado |
| `updateItem()` | Bloquea modificación de items con `paid_invoice_id` (igual que `removeItem()`) |
| `sendToKitchen()` | `whereNull('paid_invoice_id')` → no reenvía a cocina clones PENDING ya pagados |
| `printKitchenTicket()` | Filtra `paid_invoice_id` → no reimprime tickets de items pagados |
| `kitchenStream()` (SSE) | Filtra `paid_invoice_id` en `whereHas` e items → consistente con KDS polling |
| `printPrebill()` / `printPrebillTo()` | Filtran `whereNull('paid_invoice_id')` en el `setRelation('items')` → la precuenta no lista items ya pagados |
| `prebillTicket()` / `prebill.blade.php` | Re-filtran items con `paid_invoice_id` → defensivo si el `load(['table','items'])` en modo `print` sobrescribe el setRelation |
| `createInvoiceFromItems()` | Fallback: si `payments` está vacío o suma 0, registra EFECTIVO por el total → caja siempre cuadra |

### 27.10 Frontend

**Botón "Dividir"** (`fas fa-scissors`) junto al botón "Cobrar" en el modal del pedido. Solo visible para no-mozo.

**Modal "Dividir Cuenta":**
- Lista de items disponibles (no cancelados, no pagados) con cantidades
- Botón "+ Agregar División" para múltiples splits
- Cada división: cantidades por item, cliente, tipo documento, método de pago, solo consumo
- Indicadores: Total pendiente / Repartido / Restante
- Validación: no exceder cantidad disponible por item
- Confirmar → POST `/restaurant/orders/{id}/split-charge`

**Selección de cliente por división:**
- **Cliente por defecto:** cada división nueva preselecciona "Clientes Varios" (DNI 88888888) si existe en `customersData` (`addSplit()` busca por `documento_numero === '88888888'`)
- **Búsqueda con dropdown:** `searchSplitCustomers(splitId, term)` filtra por nombre o documento (mín. 2 caracteres) y muestra hasta 10 opciones clicables; `selectSplitCustomer()` asigna el `customer_id` y oculta el dropdown; al hacer blur se oculta y se persiste el id vía `updateSplitCustomerId()`
- **Al escribir:** `searchSplitCustomers()` invalida el `customer_id` seleccionado (`null`) para que el nombre mostrado siempre corresponda al cliente del comprobante
- **Botón "+" (crear cliente):** `openSplitCustomerModal(splitId)` oculta `splitOverlay`, guarda el split activo en `activeSplitCustomerIndex` y abre el iframe `/customers/create?company_id=X&modal=1`
- **Retorno correcto del modal de cliente:**
  - `closeCustomerModal()`: si `activeSplitCustomerIndex !== null` vuelve a `splitOverlay` (no a `chargeOverlay`) → no se rompe el flujo de división al cerrar sin crear
  - `onCustomerCreated(customer)`: si venía de una división, asigna el nuevo cliente al bloque correcto y vuelve a `splitOverlay`; si venía del cobro, mantiene el flujo normal (`selectChargeCustomer`)

**IDs estables de división (`splitId`):**
- `splitCounter` genera un ID monotónico por división (en vez del índice del array)
- Todos los handlers inline (`onchange`, `onclick`) y los bloques DOM usan `splitId`
- `removeSplit(splitId)` filtra por id → al eliminar una división, los handlers de las restantes NO se rompen (antes se reindexaba el array y los handlers quedaban apuntando a la división equivocada)

**Límite de cantidades por división:**
- `getSplitItemAvailable(itemId, excludeSplitId)` devuelve lo disponible restando las OTRAS divisiones (excluye la que se edita)
- `updateSplitAllocation()` primero limita los inputs (`max` = disponible, sin negativos) y LUEGO reconstruye `split.items` → la validación de `confirmSplit()` nunca muestra errores confusos con valores fuera de rango

**Sugerencia de monto de pago:**
- Si el pago es 0 o fue auto-sugerido (igual al total previo mostrado), se actualiza al nuevo total de la división → la caja siempre recibe el monto correcto aunque se agreguen items después

**Badge "Pagado":** Items con `paid_invoice_id` se muestran con `opacity:0.6` y badge verde "Pagado", y sus botones de acción (qty, nota, eliminar) se ocultan.

### 27.11 Garantías de Integridad

| Aspecto | Protección |
|---------|-----------|
| **Cierre de caja** | Cada split = invoice con su `metodo_pago`. `close()` recalcula desde invoices → montos correctos |
| **Métodos de pago** | Cada división tiene su propio método → registrado por invoice |
| **Stock** | Descuento UNA vez por item en el split que lo incluye |
| **KDS/Cocina** | `whereNull('paid_invoice_id')` → items pagados desaparecen |
| **SUNAT** | Cada invoice se envía independientemente |
| **Series** | Cada split usa correlativo independiente |
| **Sin doble cobro** | `paid_invoice_id` marca items facturados; remanente solo toma items NULL |

### 27.12 Verificación (Pruebas)

**Prueba 1 — División completa:**
- Pedido: 2 cafés (S/20) + 1 hamb clásica (S/12) + 1 hamb royal (S/18) + 2 jugos (S/14) = S/64
- División A (NV): 1 café + 1 hamb clásica + 1 jugo = S/29
- División B (Boleta): 1 café + 1 hamb royal + 1 jugo = S/35
- Resultado: 2 invoices, orden COMPLETED, cierre S/64 cuadra, stock correcto

**Prueba 2 — División parcial + remanente:**
- Pedido: 2 cafés (S/20) + 2 jugos (S/14) = S/34
- División A: 1 café (S/10) → NV
- Remanente con "Cobrar": 1 café + 2 jugos = S/24 → NV
- Resultado: 2 invoices, total S/34 cuadra, orden COMPLETED, sin doble cobro

### 27.13 Auditoría de Bugs (Agosto 2026)

Análisis exhaustivo del flujo de división + cliente. Correcciones aplicadas:

| # | Severidad | Archivo | Bug | Fix |
|---|-----------|---------|-----|-----|
| 1 | **CRÍTICO** | `RestaurantController::addItem()` | Fusionaba el producto nuevo con un clon ya facturado (`kitchen_status=PENDING` + `paid_invoice_id`), cobrando cantidad sin emitir comprobante | `whereNull('paid_invoice_id')` en la consulta de fusión |
| 2 | Media | `RestaurantController::updateItem()` | Permitía modificar items facturados vía API | Rechaza si `paid_invoice_id` existe |
| 3 | Media | `RestaurantController::sendToKitchen()` | Reenviaba a cocina un clon PENDING pagado | `whereNull('paid_invoice_id')` |
| 4 | Media | `printKitchenTicket()` / `kitchenStream()` | Mostraban/reimprimían items pagados en cocina | Filtro `paid_invoice_id` en ambos |
| 5 | Media | `createInvoiceFromItems()` | División con `payments` vacío o suma 0 generaba invoice sin registrar pago en caja | Fallback a EFECTIVO por el total |
| 6 | Media | `index.blade.php` `getSplitItemAvailable()` | Contaba la propia división → `max` negativo al sobre-asignar | Parámetro `excludeSplitId` |
| 7 | Media | `index.blade.php` `updateSplitAllocation()` | Pago auto-sugerido quedaba obsoleto al agregar items (invoice < total) | Re-sugiere según total previo |
| 8 | Baja | `index.blade.php` `searchSplitCustomers()` | Dejaba `customer_id` obsoleto al escribir búsqueda nueva | Invalida cliente al escribir |
| 9 | Baja | `index.blade.php` `showSplitModal()`/`closeSplitModal()` | `activeSplitCustomerIndex` no se reseteaba | Reset en ambos |

---

## 28. Módulo de Asistencia / Control de Personal (Agosto 2026)

Módulo de marcación de entrada/salida del personal por **DNI** con opción de **verificación facial por webcam**.

### 28.1 Base de Datos (migraciones)

| Migración | Descripción |
|-----------|-------------|
| `2026_08_08_000001_create_schedules_table` | Horarios (corrido/dividido, tolerancias, días laborables) |
| `2026_08_08_000002_create_personal_table` | Trabajadores (DNI, sueldo, schedule_id, estado, suspendido, foto, face_descriptor) |
| `2026_08_08_000003_create_attendance_settings_table` | Reglas generales (umbral de falta, descuento por falta) |
| `2026_08_08_000004_create_attendance_discount_rules_table` | Descuentos por tramos de tardanza (10-60 min) |
| `2026_08_08_000005_create_attendance_logs_table` | Marcaciones crudas |
| `2026_08_08_000006_create_attendances_table` | Asistencia diaria consolidada |
| `2026_08_08_000007` | Falta grave + suspension_graves_count |
| `2026_08_08_000008` | personal.suspendido |
| `2026_08_08_000009` | Estado FALTA_GRAVE en attendances |
| `2026_08_08_000010` | personal.foto + face_descriptor |
| `2026_08_08_000011` | attendance_logs.foto/verificado/distancia (personal_id nullable) |
| `2026_08_08_000012` | reconocimiento_activo + reconocimiento_umbral |
| `2026_08_08_000013` | modo_marcacion (dni/webcam/dni_webcam) |
| `2026_08_08_000015` | exito_segundos |

### 28.2 Modelos y Servicio

- **Modelos**: `Personal`, `Schedule`, `Attendance`, `AttendanceLog`, `AttendanceSetting`, `AttendanceDiscountRule`.
- **`AttendanceService`**: `recordMark()` (detecta evento según horario), `verifyFace()` (distancia euclidiana), `identifyFace()` (busca el mejor rostro), `recordRejectedAttempt()`, `computeDiscount()`, `finalizeDay()`, `consecutiveGraveDays()`.

### 28.3 Marcador (kiosco, `/marcar`)

- Sin login. Pantalla con **botón grande** "Iniciar un Proceso de Asistencia".
- La cámara **solo se enciende** al iniciar el proceso; se apaga al volver al inicio.
- **Temporizador de 30s** de inactividad → vuelve al botón de inicio.
- **Éxito configurable** (`exito_segundos`) mostrado en chips horizontales.
- **3 modos**: solo DNI (`dni`), solo webcam identifica (`webcam`), DNI + verificación (`dni_webcam`).
- Requiere **contexto seguro** para la cámara (`localhost`, HTTPS o flag de Chrome). Scripts `iniciar-marcador.bat` / `iniciar-marcador-kiosko.bat`.

### 28.4 Reglas

- **Umbral de falta** por tardanza; **falta grave** (umbral configurable) y **suspensión** por N graves consecutivas (bloquea la marcación de entrada con mensaje a Administración).
- Descuentos por tramos de tardanza (10,15,...,60 min) como **monto fijo** o **% del sueldo diario**.
- `reconocimiento_umbral` para la verificación facial y `modo_marcacion` para elegir cómo marcar.

### 28.5 Reportes

- Diario / semanal / mensual por trabajador: días con estado (Puntual/Tardanza/Falta/Falta Grave), horas, minutos de tardanza y **monto a descontar por día**.
- Resumen de faltas, tardanzas y descuento total.
- Exportable a **PDF** y **Excel**.

---

## 29. Facturación Electrónica SUNAT — Correcciones y Puesta en Marcha (Septiembre 2026)

### 29.1 Flujo de envío

- **Boletas (03)**, **NC/ND de boletas** y **anulaciones de boletas** → **Resumen Diario** (`SummaryService::sendBoletaToSummary/sendNoteToSummary/voidBoleta`).
- **Facturas (01)** y sus NC/ND → **envío directo** (`GreenterService::sendInvoice` y `sendCreditNote/sendDebitNote`).
- **NV** (`Nota de Venta`) → **nunca se envía** a SUNAT.
- Estado por documento: `PENDIENTE → ENVIADO → ACEPTADO` (o `RECHAZADO/ANULADO`). Los tickets se guardan en `invoices.sunat_code`.

### 29.2 Correcciones aplicadas (septiembre 2026)

| # | Severidad | Archivo | Bug | Fix |
|---|-----------|---------|-----|-----|
| 1 | CRÍTICO | `GreenterService::buildInvoice` / builders NC·ND | Recalculaba `precio_unitario/(1+rate)` pero POS/Restaurante guardan el precio **sin IGV** (base) y el manual **con IGV** → montos sub-declarados en el XML | Usa `invoice_items.precio_venta` (total de línea **CON IGV**, consistente en las 3 fuentes) como base; deriva valor unitario/IGV de ahí |
| 2 | CRÍTICO | `InvoiceController::sendToSunat` | Sin guard: re-clic/refresh de una factura ACEPTADA → la reenviaba y SUNAT la marcaba RECHAZADO (sobreescribía estado) | Guard: bloquea si `sunat_estado` ∈ `ACEPTADO/ENVIADO/ANULADO` |
| 3 | CRÍTICO | `GreenterService::sendCreditNote` | La NC de boleta se generaba como **ND (08)** | Pasa `'07'` (crédito); la ND sigue `'08'` |
| 4 | CRÍTICO | `SummaryService::checkTicketStatus` | `UPDATE WHERE sunat_code=ticket` marcaba **ACEPTADO** también a boletas **ANULADAS** (mismo ticket) | Solo actualiza documentos con `sunat_estado = ENVIADO` |
| 5 | ALTO | `SummaryService::checkTicketStatus` | Resumen `RECHAZADO` dejaba las boletas en `ENVIADO` para siempre (ni retry ni batch las tomaban) | En rechazo pasa los documentos del ticket a `PENDIENTE` (reintentables) |
| 6 | ALTO | `RetryPendingInvoices` + `SummaryController::retryPending` | No reintentaban notas **07/08** | Añadido `SummaryService::retryNote()` (requiere `invoices.docu_referencia`) y rama 07/08 en ambos |
| 7 | MEDIO | `GreenterService::sendNoteViaSummary` | Si el resumen fallaba devolvía `success=true 'ENVIADO'` (mentía al usuario) | Devuelve `success=false, code=PENDIENTE`; la nota queda reintentable |
| 8 | BAJO | `SummaryService` | Notas sin referencia al documento original (solo `credit_note_id` en crédito) | Nueva columna `invoices.docu_referencia` (migración `2026_09_21_000002`) poblada al crear la nota |

### 29.3 Agendado de tareas SUNAT (Laravel 13 — `routes/console.php`)

> **IMPORTANTE**: en Laravel 11+ el scheduler NO lee `App\Console\Kernel::schedule()` — usa el kernel por defecto y define las tareas en **`routes/console.php`** con `Schedule::command()`. (Antes, `print:process-queue` y `sunat:download-padron` "programados" en Kernel.php **nunca se ejecutaban**.)

Tareas registradas en `routes/console.php`:

| Expresión | Comando | Descripción |
|-----------|---------|-------------|
| `* * * * *` | `print:process-queue` | Procesar cola de impresión (cada minuto) |
| `0 2 * * 0` | `sunat:download-padron` | Descargar padrón reducido (domingo 02:00) |
| `* * * * *` | `sunat:padron-queue` | Ejecutar en segundo plano la actualización del padrón pedida desde el panel |
| `0 9 * * *` | `sunat:send-daily-summary` | Resumen Diario de boletas PENDIENTES de días previos (09:00) |
| `0 12 * * *` | `sunat:send-daily-summary` | Reintento del Resumen Diario (12:00) |
| `0 10 * * *` | `sunat:send-daily-summary` | Red de seguridad: Resumen Diario de pendientes de días previos (10:00) |
| `5 10 * * *` | `sunat:retry-pending` | Reenvía facturas/notas y boletas PENDIENTE/ERROR + RECHAZADO 0111 (10:05); 3 días de plazo salvo 0111 |
| `5 9 * * *` / `20 9 * * *` | `sunat:check-summaries` | Consultar estado de tickets tras el envío matutino |
| `5 12 * * *` / `20 12 * * *` | `sunat:check-summaries` | Consultar estado de tickets tras el reintento |
| `6 12 * * *` | `sunat:verify-unresolved` | Si quedan boletas PENDIENTES de días previos → **alerta** |

Ejecutar con `php artisan schedule:work` (o el `scheduler.vbs`).

> **Envío de facturas**: inmediato y sincrónico al generar (POS, Restaurante, Manual) con reserva de estado (`ENVIADO` transitorio) y `default_socket_timeout≈12s`; si falla quedan `PENDIENTE` para **reintento manual**. **Boletas**: no se auto-envían; el Resumen Diario (09:00/12:00) agrupa por `fecha_emision` las `PENDIENTE` (las enviadas manualmente = `ENVIADO` se excluyen).

### 29.4 Checklist de puesta en marcha (config del dueño — sin esto NO se emite)

1. **Certificado digital**: subir en **Empresa → Editar → Certificado** (un certificado por empresa). Sin él, `setupSee()` falla con `NO_CERT`/`No hay certificado digital configurado`.
2. **Ambiente SUNAT**: `soap_type_id` correcto en la empresa:
   - `2` = **PRODUCCIÓN** (⚠️ en la BD actual hay `'01'`/`'1'` → el código resuelve a **FE_BETA**).
3. **Usuario SOL**: `soap_username` = **usuario secundario SIN el RUC** (Greenter concatena `RUC+usuario`; el sistema quita el RUC automáticamente al guardar y al enviar). Además, en SUNAT SOL el usuario debe tener el perfil **"Emisión de comprobantes electrónicos"** (error `0111` si falta).
4. **Empresa principal**: marcar `is_main=1` en la empresa correcta (hoy **ninguna** lo tiene → `getMainCompany()` resuelve por fallback al primer ACTIVO, ambiguo).
5. **Series**: series de boleta/factura/NC/ND creadas y activas por empresa (la NC/ND se crean solas con prefijo BC/FC/BD/FD si no existen).
6. **Padrón SUNAT**: descargar (`sunat:download-padron` o botón en Empresas) para búsqueda de clientes/postores.
7. **Servidor de impresión + scheduler** activos en producción (ver `print-server-node/` y `scheduler.vbs`).
8. **Backup** periódico (módulo Backup) antes de operar con SUNAT.

### 29.5 Pendientes / limitaciones conocidas

- El reintento de notas **07/08 que ya tienen ticket** (rechazadas) no está automatizado; `retryNote()` solo reintenta notas que nunca obtuvieron ticket (`sunat_code='NC'/'ND'`).
- `retryPending` y `SummaryController::retryPending` **no excluyen NV** (las lista como "tipo no soportado"); no programadas automáticamente.
- Correlativos de **comunicación de baja** (`voidInvoice`) son aleatorios (rand 1-999) y no se persisten → riesgo de colisión en bajas del mismo día.
- `sunat_ticket` (columna) no se usa; los tickets viven en `sunat_code`.
- **Observaciones** SUNAT ("aceptada con observaciones") no se modelan (solo descripción genérica).
- `getMainCompany()` se usa en el envío ignorando `invoice->company_id` → con 2+ empresas activas hay que revisar el issuer.

### 29.6 Envío inmediato de facturas y alerta de boletas (Septiembre 2026)

**Facturas (01)** — envío **inmediato y sincrónico** al generarse:
- En `PosController::store`, `RestaurantController::createInvoiceFromItems` (cobro/fusión cabecera) y `InvoiceController::store` (comprobante manual) se llama a `GreenterService::sendInvoice` en el mismo request.
- **Reserva de estado**: antes del SOAP se marca `ENVIADO` (transitorio); éxito → `ACEPTADO`, rechazo SUNAT → `RECHAZADO`, excepción → vuelve a `PENDIENTE` con el error. `default_socket_timeout` ≈ 12 s para que SUNAT caída no congele la venta.
- Si no se envió, queda `PENDIENTE`. El ciclo automático diario (**10:00** Resumen Diario y **10:05** `sunat:retry-pending`) la reenvía cuando haya conexión; los `RECHAZADO` **no entran** al reintento automático ni al masivo, **excepto el 0111** (perfil SOL), que sí se puede reintentar incluso fuera del plazo. Los demás rechazados se reenvían individualmente desde el comprobante (manual).
- **Plazo SUNAT de 3 días**: `Invoice::DIAS_PLAZO_ENVIO = 3` contando la fecha de emisión (día 1 = emisión). El Resumen Diario, `sunat:retry-pending` y el reintento masivo del panel solo toman documentos dentro del plazo (`scopeDentroDelPlazoEnvio`); fuera del plazo `sendInvoice`/`sendBoletaToSummary` responden `FUERA_DE_PLAZO` y el documento queda `PENDIENTE` para revisión.
- **Sin internet** la venta no se pierde: la factura se crea, numera e imprime igual; el envío falla y queda `PENDIENTE` hasta el siguiente ciclo automático (o reintento manual). No se marca como rechazada.
- La ventana de resultado del POS (`pos.success`) muestra "Factura enviada ✅" o "NO enviada ❌ (error) — reenvíela desde Comprobantes".

**Boletas (03)** — NO se auto-envían al generarse:
- Quedan `PENDIENTE`. Se pueden enviar **individualmente** (botón) → `ENVIADO`.
- El **Resumen Diario** automático (09:00, reintento 12:00) agrupa por `fecha_emision` las `PENDIENTE` de días previos (un RC por fecha). Las enviadas manualmente (`ENVIADO`) quedan **excluidas**.
- `sunat:check-summaries` consulta el estado de los tickets tras cada envío (09:05/09:20 y 12:05/12:20).

**Alerta al área de sistemas** (`sunat_alerts`):
- A las **12:06** `sunat:verify-unresolved` revisa si quedan boletas `PENDIENTE` con `fecha_emision < hoy`; si las hay, crea una alerta activa (tipo `sunat_boletas`).
- La alerta se muestra como **campana ⚠️ con badge** en la barra superior (visible a **admin y cajero**); al pulsarla abre un **modal** con el mensaje "Problema con la facturación — notifique al área de sistemas" y botón "Marcar como resuelto".
- **Auto-resolución por evento** (`SunatAlertService::evaluate()`): cuando ya no quedan boletas `PENDIENTE` de días previos (envío exitoso / resumen de la mañana) la alerta se marca `RESUELTO` sola. Además el admin/cajero puede marcarla manual.

---

## 30. Precuadre y precuenta con datos de empresa (Octubre 2026)

### 30.1 Precuadre (resumen previo al cierre)

- Botón **"Precuadre"** en `/cashregisters`, al costado de "Cerrar Caja", visible solo cuando hay caja **ABIERTA** (permiso `view_cashregisters`).
- Toggle **"Precuadre Activado/Desactivado"** en `/companies` (grupo admin) → flag global `precuadre_enabled` en la tabla `settings` (`Setting::isPrecuadreEnabled()` / `setPrecuadreEnabled()`); ruta `POST /precuadre/toggle` (`PrecuadreSettingController`).
- `CashRegisterController::printPrecuadre()` (POST `/cashregisters/{id}/print-precuadre`): rechaza cajas `CERRADA`, arma los datos con `preparePrintData()` (helper compartido con `printCaja()`), imprime `PlainTextTicket::cashRegisterSummary(..., 'PRECUADRE')` en la impresora destino **Caja** y **no modifica** la caja.
- `cashRegisterSummary()` acepta un 5º parámetro `$title` (por defecto `'CIERRE DE CAJA'`); con `'PRECUADRE'` cambia el encabezado y la etiqueta de fecha. Reto compatible: `printCaja()` sigue mostrando `CIERRE DE CAJA`.

### 30.2 Precuenta con datos de empresa y aviso legal

- **Encabezado**: datos de la empresa del pedido (`nombre_comercial ?: razon_social`, RUC, dirección, teléfono, email).
  - PDF: `resources/views/restaurant/tickets/prebill.blade.php` (empresa = `Company::find($order->company_id) ?: Company::getMainCompany()`).
  - Térmica: `PlainTextTicket::buildPrebillHeader()` con el helper `centerWrapped()` para ajustar líneas largas a 58/80mm.
- **Pie**: *"Esto no es un comprobante de venta, si desea pedir boleta o factura escriba sus datos."* + "Gracias por su visita" (en PDF y ticket ESC/POS).
- Corrige el encabezado previo del PDF, que usaba `$company->name` (campo inexistente en `Company`) y por eso mostraba "Restaurante".

---

## 31. Imágenes de Productos y Categorías (Octubre 2026)

### 31.1 Descripción

Módulo opcional que permite asociar **una imagen** a cada producto y categoría, y decidir de forma **global** en qué módulos de venta se muestran (POS, Restaurante, Kiosko). Por defecto **todo está desactivado**, por lo que el sistema se comporta igual que antes (sin cargar imágenes, más rápido). Clientes que no quieren imágenes no configuran nada.

### 31.2 Base de datos

| Tabla | Columna | Tipo | Notas |
|-------|---------|------|-------|
| `products` | `imagen` | string nullable | ruta relativa en disco `public` (ej: `products/uuid.webp`) |
| `categories` | `imagen` | string nullable | ruta relativa en disco `public` (ej: `categories/uuid.webp`) |

Migraciones: `2026_10_06_000001_add_imagen_to_products_table.php`, `2026_10_06_000002_add_imagen_to_categories_table.php`.

**Configuración global** en la tabla `settings` (clave/valor, todas `0` por defecto):

- `img_products_pos`, `img_products_restaurant`, `img_products_kiosko`
- `img_categories_pos`, `img_categories_restaurant`, `img_categories_kiosko`

Helpers en `Setting`: `showProductImages($modulo)`, `showCategoryImages($modulo)`, `setShowProductImages()`, `setShowCategoryImages()` (usa la caché de `Setting::get`, invalidada por `Setting::set`).

### 31.3 Optimización al subir (`app/Services/ImageOptimizer.php`)

Al guardar un producto/categoría con imagen, `ImageOptimizer::optimize($file, $dir)`:

1. Lee la imagen y crea un recurso GD (`imagecreatefromstring`).
2. Corrige la **orientación EXIF** (solo JPEG).
3. **Redimensiona** proporcionalmente a un máximo de **800 px** (lado mayor).
4. Convierte a **WebP calidad 80** (soporta transparencia).
5. Guarda en el disco `public` (`products/` o `categories/`) con nombre UUID y devuelve la ruta.

Requiere la extensión **GD con soporte WebP** (`php -m` → `gd`; Laragon PHP 8.4 la trae). No usa Imagick.

Validación en los controladores: `nullable|image|mimes:jpeg,png,jpg,webp|max:5120`. En edición se puede marcar **"Eliminar imagen"** (`remove_imagen`); al reemplazar se borra el archivo anterior del disco.

### 31.4 Formularios (admin)

- `resources/views/products/create.blade.php`, `products/edit.blade.php`
- `resources/views/products/create_composite.blade.php`, `products/edit_composite.blade.php`
- `resources/views/categories/create.blade.php`, `categories/edit.blade.php`

Todos con `enctype="multipart/form-data"`, input de imagen, vista previa y (en edición) imagen actual + "Eliminar imagen".

### 31.5 Selector global (submenú)

- Menú **Empresa → "Imágenes de Venta"** (`resources/views/layouts/admin.blade.php`), ruta `GET /catalog-images` (`catalog-images.edit`).
- Pantalla `resources/views/catalogimages/edit.blade.php`: dos bloques independientes (**Productos** y **Categorías**) × 3 switches (POS / Restaurante / Kiosko) y botón Guardar.
- `CatalogImageSettingController@update` (`POST /catalog-images`) persiste las 6 claves con `Setting::setShow*Images()`.

### 31.6 Render en los módulos

Los controladores calculan las banderas y las pasan a la vista: `PosController::index` (módulo `pos`), `RestaurantController::index` (`restaurant`), `AutoPedidoController::index` (`kiosko`).

- **POS** (`resources/views/pos/index.blade.php`): las tarjetas se generan en JS; el helper `productImageHtml()` inserta `<img loading="lazy">` o placeholder. Las categorías (Blade) muestran imagen si `$showCategoryImages`.
- **Restaurante** (`resources/views/restaurant/index.blade.php`): `<img class="product-img">` en la tarjeta Blade y `category-img` en los botones.
- **Kiosko** (`resources/views/autopedido/index.blade.php`): se reemplaza el `.product-icon` por `<img>`; si no hay imagen o está desactivado, se mantiene el ícono `fa-utensils`.

Si el módulo está activo pero el ítem no tiene imagen → **placeholder** (`fa-image`; en kiosko `fa-utensils`). CSS `object-fit:cover` con altura fija para evitar saltos de layout.

### 31.7 Cachés

Al guardar/eliminar producto o categoría (`ProductController`, `CategoryController`) se invalidan:

- `restaurant_products_{companyId}`, `restaurant_categories_{companyId}`
- `kiosko_products_{companyId}`, `kiosko_categories_{companyId}`

Los modelos `Product`/`Category` exponen `imagen_url` vía `$appends`, por lo que el atributo viaja en los `@json(...)` (POS) sin consultas adicionales.

### 31.8 Generación masiva (comandos)

Para asignar imágenes a muchos ítems sin subir archivos uno a uno se usan tarjetas generadas con GD + fuente TTF (`App\Services\PlaceholderImageGenerator`): fondo de color único (derivado del nombre), título centrado y subtítulo (categoría/código en productos; descripción en categorías).

```bash
php artisan products:generate-images            # todos los productos
php artisan products:generate-images --company=1
php artisan products:generate-images --force    # regenera aunque ya tenga imagen
php artisan categories:generate-images [--company=1] [--force]
```

- Por defecto **omite** los ítems que ya tienen imagen (idempotente; ideal para productos nuevos).
- Al final invalida las cachés de productos/categorías de Restaurante y Kiosko.
- Guarda en el disco `public` (`products/`, `categories/`) en formato WebP (~5 KB).

### 31.9 Descargar imágenes reales de internet (Wikimedia Commons)

`php artisan products:fetch-images` busca y descarga una **foto real** por producto usando la API de **Wikimedia Commons** (`App\Services\WikimediaImageFetcher`), según palabras clave derivadas de la descripción (quitando cantidades, unidades y términos de relleno).

```bash
php artisan products:fetch-images                       # solo pendientes (sin imagen o tarjeta generada)
php artisan products:fetch-images --force               # re-descarga todos
php artisan products:fetch-images --company=1 --limit=100 --offset=100 --sleep=400
php artisan categories:fetch-images [--force] [--company=1] [--limit=] [--offset=] [--sleep=]
```

- **Idempotente/reanudable**: sin `--force` procesa únicamente los productos sin imagen o con la tarjeta generada (720×540). Se puede repetir para reintentar.
- Requiere **salida a internet**. Wikimedia limita ráfagas (devuelve respuestas vacías temporalmente): el fetcher **reintenta** con espera creciente; el proceso es lento (~2 s por descarga) y puede necesitar varias pasadas.
- La imagen descargada se optimiza con `ImageOptimizer` (WebP, máx. 800 px). Los productos sin coincidencia conservan su tarjeta generada.
- La relevancia es aproximada (búsqueda por keyword), por lo que algunos productos pueden requerir ajuste manual de la imagen.

### 31.10 Modo "Mostrar solo categorías"

Configuración global **por módulo** en la tabla `settings` (`catonly_{pos,restaurant,kiosko}`, default `0`), editable en **Empresa → "Imágenes de Venta" → bloque "Visualización"** (`CatalogImageSettingController`, checkboxes `catonly_*`). Helper `Setting::categoriesOnly($module)`.

- **Independiente por módulo**: si un módulo está en `0`, no cambia nada en él.
- **Restaurante / Kiosko**: al abrir el módulo se muestran **solo las categorías** (el grid de productos arranca oculto: `#productsList` / `#productsContainer` con `style="display:none"`) y las **tarjetas de categoría se muestran más grandes** (clase `categories-only` → grid con imagen/ícono grande). Al hacer clic en una categoría **se oculta la grilla de categorías y se muestran los productos en su lugar** (el grid de productos se reubica arriba, sin necesidad de scroll), con un botón **"← Categorías"** para volver. **"Todos"** muestra todos; el **buscador** sigue funcionando y revela coincidencias aunque no se elija categoría (al limpiar la búsqueda vuelve a las categorías).
- **POS**: ya arranca mostrando solo categorías por diseño, por lo que su switch no altera el comportamiento del POS.

Implementación en JS: variable `categoriesOnly` (`@json($categoriesOnly)`) y `activeCategory` inicia en `null` cuando el modo está activo; `applyFilters()` oculta el contenedor si no hay categoría seleccionada ni búsqueda.

---

## 32. Actualizacion 2026-11-07: concurrencia, actualizador y modulos recientes

Esta seccion resume los cambios que deben tenerse en cuenta al operar con varios mozos y al actualizar el cliente.

### 32.1 Concurrencia de pedidos (1 cajero + varios mozos)

- `restaurant_orders` expone `version` calculado con pedido + items (`RestaurantOrder::getVersionAttribute`). No es una columna nueva.
- Las acciones destructivas envian `order_version`; si otro usuario cambio items/estado/pagos, el backend responde **409 `requires_reload`**.
- `openTable` y `lockTable` usan transaccion y `lockForUpdate` sobre la mesa; la empresa se bloquea para serializar la numeracion de pedidos.
- `chargeOrder` y `splitChargeOrder` van en una sola transaccion con bloqueo de pedido, items, caja y serie.
- `sendToKitchen` reconsulta items `PENDING` dentro del bloqueo; `KitchenBatchService::createFromItems` hace lo mismo para evitar lotes duplicados.
- `updateItem`, `removeItem`, `saveOrderNotes`, `moveTable`, `mergeOrder`, `closeOrder` y `cancelOrder` validan version/bloqueo.
- `syncOrderStatus` bloquea el pedido y no sobrescribe `COMPLETED`/`CANCELLED`.
- El frontend renueva el bloqueo de mesa cada 60 s, refresca el pedido abierto en el polling y libera la mesa al completar/cerrar/anular.
- El detalle de factura calcula el IGV de linea como `IGV unitario * cantidad` (corregido).

### 32.2 Actualizador seguro del cliente

- `actualizar_cliente.bat` delega en `actualizar_cliente.ps1`.
- Opciones: `-DryRun`, `-RunSeeder`, `-Yes`. La base se detecta desde `.env` (`facturafacil`).
- Verifica PHP, Git, Composer, npm y `mysqldump`; exige rama `main` y repositorio limpio.
- Respalda base de datos, `.env` y certificados antes de activar mantenimiento.
- Usa `git pull --ff-only`, `composer install --no-dev`, `npm ci` (sin fallback a `npm install`) y `migrate --force`.
- **No ejecuta `ActualizarSeeder` por defecto** porque `PermissionsSeeder` puede resetear permisos personalizados.
- Garantiza `php artisan up` incluso ante error y deja log en `backups/update_*.log`.

### 32.3 Limpieza de huerfanos

`limpiar_huerfanos.bat` / `scripts/limpiar_huerfanos.php`:

- Hace simulacion (`--dry-run`), usa la base del `.env` (`facturafacil`) y crea backup antes de aplicar.
- Cancela items de pedidos `CANCELLED` y lotes activos de `CANCELLED`/`COMPLETED`.
- Los items impagos de pedidos `COMPLETED` se listan para reabrir/cobrar y **no se cancelan**.
- No elimina pedidos.

**Pedidos vacios (aplicado 2026-11-08):** `limpiar_pedidos_vacios.bat` / `scripts/limpiar_pedidos_vacios.php` elimino **469 pedidos `CANCELLED` sin items** y **7 pedidos `COMPLETED` sin pago** (IDs 3,4,6,7,8,9,10). Conservo facturas e items pagados y dejo los 6 pedidos que aun tienen items impagos. Backup: `backups/pre-delete-orders-20261108-000801.sql`.

### 32.4 Modulos recientes

- **Tema Chifa**: septima plantilla de la web (`modern`, `elegant`, `minimal`, `classic`, `dark`, `tropical`, `chifa`), con paleta rojo/dorado. La plantilla seleccionada se aplica tambien a autopedido, menu virtual, precuenta virtual y seccion de menu de la web.

- **Salud de Pedidos**: `/order-health` (`OrderHealthController`, `RestaurantOrderHealthService`) para admin/cajero con `authorize_cancel_orders`. Muestra pedidos vacios, completados sin pago, pagos parciales, huerfanos y numeros duplicados; la limpieza crea backup, usa transaccion y protege facturas/items pagados/activos. En pagos parciales permite conservar el historial o **anular solo los items impagos** (`cancelUnpaidItems`), conservando pagados/facturas y recalculando el total con los items restantes.
- **Vista previa de enlaces (Open Graph / WhatsApp)**: partial `resources/views/partials/social-meta.blade.php` agrega descripcion, canonical, `og:*` y `twitter:*` con imagen absoluta 1200x630 en web publica, `/menuvirtual`, `/autopedido`, pedido confirmado y precuenta virtual; imagen JPEG generada al vuelo por `GET /og-image/{type}.jpg` (`home|default|menu|autopedido|precuenta`, alias sin extension en `/og-image/{type}`) con `SocialPreviewImageService`, `SocialPreviewBackgroundService` y `SocialPreviewContextService` (logo, colores, portada y nombre de la empresa; version `v` para refrescar cache).
- **Menu Virtual**: `/menu-virtual` (admin) y `/menuvirtual` (publico), 5 menus + 5 entradas configurables + **Menu Recomendacion** con 3 entradas y precios propios (`menu_virtual_recommended_names`/`menu_virtual_recommended_prices`), **imagen del menu**: subible (`menu_virtual_image`, WebP optimizado en `menu-virtual/`) o **generada automaticamente** (`VirtualMenuImageService`, JPEG 1200x1700 con logo, titulo, tarjetas por seccion, precios, delivery y direccion; estilos `menu_virtual_image_style`: moderno/clasico/trama/formas/oscuro y fondo personalizado opcional `menu_virtual_generated_background`; **marca de agua** opcional desde imagen (`menu_virtual_watermark_image`, optimizada en `menu-virtual/watermarks`; posición `menu_virtual_watermark_position`: center/tile/esquinas, opacidad `menu_virtual_watermark_opacity` 5-90 %, tamaño `menu_virtual_watermark_size` 10-100 %, via `VirtualMenuWatermarkService`); endpoints `/menu-virtual/image` y `/menuvirtual/image`; `menu_virtual_use_generated_image` la muestra en publico con prioridad sobre la subida; `menu_virtual_image_only` muestra solo la imagen), **editor grafico del afiche** (`/menu-virtual`: mover bloques y agregar textos adicionales con tamano/negrita/alineacion/color, guardado en `menu_virtual_image_layout`, vista previa por `POST /menu-virtual/image/preview`), QR y seccion en la web.
- **Referencia de delivery**: `restaurant_orders.delivery_reference` en autopedido, cocina y pedidos kiosko.
- **Lineas eliminadas**: solo cuentan `SENT`/`READY`/`DELIVERED`; los `PENDING` se eliminan fisicamente y no cuentan.
- **Pagos**: validacion de pagos virtuales exactos, vuelto solo en efectivo, cobro mixto POS y bloqueo de cierre con comprobantes incompletos.

### 32.5 Pendientes conocidos

La hoja de ruta detallada, decisiones de negocio y pruebas de aceptación está en `PENDIENTES_PEDIDOS_PERDIDOS.md`.

- Permisos de rutas del restaurante/caja (auditoria de roles).
- SUNAT e impresion siguen dentro de la transaccion de cobro (pueden alargar el bloqueo).

### 32.6 Numeracion de pedidos (aplicado 2026-11-08)

- `OrderNumberService` genera numeros con `restaurant_order_sequences` y bloqueo atomico.
- Indice unico `(company_id, order_number)`.
- Se renumeraron **8,835 pedidos** de **921 grupos** duplicados conservando el pedido activo/mas antiguo de cada grupo.
- El numero anterior queda en `restaurant_orders.legacy_order_number`.
- No se eliminaron pedidos, facturas, items pagados, mesas ni stock.
- Backup: `storage/app/backup/pre-renumber-20261108-004929.sql`; mapeo CSV: `order-number-map-20261108-004933.csv`.
- Esta seccion reemplaza la antigua numeracion kiosko `A-001` por caja; ahora `A-###` es global por empresa y usa secuencia atomica.
- Comando: `php artisan orders:renumber-duplicates --dry-run|--apply`. La pagina `/order-health` solo diagnostica; no renumera.

### 32.7 Delivery en Autopedido (aplicado 2026-11-08)

- El carrito permite **Recoger en el local** (envío S/ 0.00) o **Delivery** cuando el toggle de Configuración Kiosko está activo.
- Configuración Kiosko (`/kiosk-settings`) administra **9 zonas editables** con nombre y costo; las zonas sin nombre no se muestran. Valores iniciales: Zona 1 Centro S/ 5.00 y Zona 2 Jardín y Sta Rosa S/ 7.00; las demás quedan vacías.
- `settings`: `kiosk_delivery_enabled` (si no existe, se toma el antiguo `kiosk_delivery_type=web`) y `kiosk_delivery_zones` (JSON).
- `restaurant_orders`: `delivery_zone`, `delivery_fee`; `restaurant_order_items.product_id` es nullable para el ítem de delivery.
- El ítem `Delivery - Zona` usa `kds_destination='delivery'` y `kitchen_status=DELIVERED`; no se imprime en cocina/KDS, pero suma en pedido, caja, NV/boleta/factura y reportes.
- El backend valida la zona y toma el precio guardado; ignora cualquier costo enviado por el navegador.

---

## 33. Preventas (nov-2026)

### 33.1 Módulo

Menú admin **Preventas** con cuatro tipos:

- `cotizacion`
- `contrato`
- `pedido`
- `soporte`

Rutas principales:

- `/preventas?tipo=...`
- `/preventas/create?tipo=cotizacion`
- `/preventas/{id}/print`
- `POST /preventas/{id}/convert`
- `POST /preventas/{id}/invoice`

### 33.2 Cotizaciones y pedidos

Cotizaciones y pedidos guardan:

- cliente registrado (`customer_id`) o datos manuales;
- ítems de producto con cantidad, precio, IGV y total;
- tipo de venta `01` (factura) o `03` (boleta);
- condición de pago `CONTADO` o `CREDITO`;
- plazo de crédito 7, 15, 30 o 45 días;
- fecha de emisión y vencimiento.

La cotización puede editarse e imprimirse en PDF con el logo de la empresa.

### 33.3 Flujo operativo

1. Crear cotización.
2. Imprimir y entregar al cliente.
3. Aperturar caja.
4. Confirmar la cotización: se crea un pedido con `parent_id` y la cotización pasa a `CONVERTIDO`.
5. Desde el pedido generar factura, boleta o nota de venta.
6. El comprobante creado enlaza `preventas.invoice_id`, descuenta stock y usa series/numeración.
7. Al emitir el comprobante se actualiza la caja abierta: `cantidad_ventas`, `total_ventas`; `CONTADO` suma a `ventas_efectivo` y `CREDITO` a `ventas_otro`.

La factura se envía a SUNAT de inmediato; la boleta queda para el Resumen Diario; la nota de venta no se envía.

### 33.4 Migraciones

- `2026_11_19_000001_create_preventas_table.php`
- `2026_11_19_000002_add_sales_fields_to_preventas_table.php`
- `2026_11_19_000003_add_invoice_to_preventas_table.php`
- `2026_11_19_000004_add_parent_to_preventas_table.php`
- `2026_12_08_000001_create_preventa_sequences_table.php`

### 33.5 Kiosko Local/Web

En **Configuración Kiosko** se elige:

- `Local`: solo recojo en el local.
- `Web`: recojo o delivery por zonas.

Se guarda en `kiosk_delivery_enabled` y se conserva `kiosk_delivery_type` por compatibilidad. Las zonas se guardan en `kiosk_delivery_zones`; las zonas sin nombre no se muestran.

## 34. Revisión pendiente ub-mode

La revisión de riesgos P0/P1 está en `PENDIENTES_REVISION_UB_MODE.md`.

Incluye:

- estados inválidos de Preventas;
- doble conversión y doble comprobante;
- numeración concurrente;
- mover mesas con ítems pagados o kiosko;
- caja y facturación;
- rutas de prueba públicas;
- duplicación de lógica de comprobantes;
- pruebas faltantes.

## 35. Reporte de Ventas, series y código de establecimiento (diciembre 2026)

### 35.1 Series por defecto y edición

- `Serie::ensureDefaultsForCompany(int $companyId)` crea, solo si faltan, `F001` (01), `B001` (03), `NV01` (NV), `FC01`/`BC01` (07), `FD01`/`BD01` (08), `T001` (09), `R001` (20) y `P001` (40). No reinicia `numero_actual`.
- Se ejecuta al crear una empresa (`CompanyController::store`), en `DatabaseSeeder`/`SeriesSeeder` y en la migración `2026_12_12_000002` para empresas existentes.
- Edición en `/series/{id}/edit`: código y correlativo. Validación `^[A-Z]{1,2}\d{2,3}$`; único por empresa + tipo.
- No se permite renombrar una serie con comprobantes emitidos (se sugiere crear una serie nueva) para no romper la correlación con SUNAT.

### 35.2 Código de establecimiento SUNAT

- Campo `companies.codigo_establecimiento` (4 dígitos, default `0000`), editable en Empresa (crear/editar).
- `Company::codigoEstablecimientoSunat()` normaliza el valor (rellena con ceros) y lo usan `GreenterService`, `SummaryService` y `SpecialDocumentService` en `cbc:AddressTypeCode`.
- Se envía en **facturas y notas de crédito/débito**. En **guías de remisión** se usa UBL 2022 y se setea `Direction.codLocal`/`Ruc` del punto de partida; el XML firmado incluye `AddressTypeCode`. **No** se envía en boletas (Resumen Diario: el esquema SUNAT no lo tiene), bajas, retenciones/percepciones. El envío GRE usa `gre_client_id`/`gre_client_secret` y hosts/credenciales en `config/services.php` (`services.gre.beta` → Nubefact; `services.gre.prod` → SUNAT); se probó con Nubefact (SUNAT no tiene beta de GRE) y la guía fue aceptada. En transporte público (01) se omite vehículo/chofer y se envía `fecEntregaBienes` (regla 3617); en privado (02) se omite el transportista. Para sucursales, las boletas se distinguen por la **serie** (`B001`, `B002`...), registrada por establecimiento.
- `0000` = domicilio fiscal. Cualquier otro código debe corresponder a un establecimiento registrado en SUNAT; de lo contrario el comprobante puede ser rechazado.
- Prueba real en beta: factura `F001-2` aceptada con `<cbc:AddressTypeCode>0001</cbc:AddressTypeCode>`; boleta por resumen aceptada (sin ese campo). Los comprobantes de prueba se eliminaron.

### 35.3 Reporte de Ventas en Caja

- Ruta `/cashregisters/sales-report` (`cashregisters.salesReport`), permiso `view_cashregisters`.
- Filtros: fecha de inicio/fin, tipo de documento (`01`/`03`/`NV`), método de pago y caja.
- Detalle de comprobantes; excluye `ANULADO` y `exclude_from_totals`.
- **Por caja**: resumen de apertura/cierre, ventas en efectivo, ingresos, egresos y saldo final; detalle "Detalle de la caja #X". **Por documentos**: detalle del rango de fechas.
- Exportaciones: PDF A4 horizontal (`/pdf`) y Excel XLSX (`/excel`).
- Gráficos: Chart.js en web; PNG con GD (`SalesChartService`) en PDF; hoja "Gráficos" en Excel. En Excel, hoja "Caja" solo con filtro por caja.
- Totales por tipo y método; los pagos mixtos se descomponen por monto en los gráficos.

### 35.4 Entorno de pruebas SUNAT beta (local)

- Certificado demo: `storage/app/certificates/LLAMA-PE-CERTIFICADO-DEMO-99999999999.pfx` (contraseña `Sunat123@`); el PEM se extrae a `storage/app/certificates/99999999999_certificate.pem`.
- Empresa de prueba: RUC `99999999999`, usuario SOL `MODDATOS`, clave `moddatos`, `soap_type_id = '01'` (beta), `codigo_establecimiento = '0001'` durante la prueba (luego se restaura a `0000`).
- Resultados: factura aceptada (CDR código 0) y boleta aceptada vía Resumen Diario (ticket aceptado).
- **Guías GRE:** SUNAT no tiene beta; se usó el servicio de pruebas **Nubefact** (`https://gre-test.nubefact.com/v1`). Credenciales de prueba: `client_id` `test-85e5b0ae-255c-4891-a595-0b98c65c9854`, `client_secret` `test-Hty/M6QshYvPgItX2P0+Kw==`, usuario `{RUC}MODDATOS`, clave `MODDATOS`. El servicio exige RUC que empiece con 10/15/17/20. Certificado demo para guías: `LLAMA-PE-CERTIFICADO-DEMO-20000000001.pfx` (password `Sunat123@`, RUC `20000000001`; PEM `20000000001_certificate.pem`). Prueba aceptada: ticket `test-1772a862-6c8b-481f-abab-a31110ad3bf3`, `codRespuesta 0`, CDR generado.
- **Configuración local por defecto (guías):** empresa RUC `20000000001`, certificado `LLAMA-PE-CERTIFICADO-DEMO-20000000001.pfx` (PEM `20000000001_certificate.pem`), `codigo_establecimiento=0001` y GRE client ID/secret de prueba. Beta usa `services.gre.beta` (`MODDATOS`/`MODDATOS`) sin cambiar la clave SOL SEE (`moddatos`); Producción usa `services.gre.prod` y las credenciales de la empresa. Guía de prueba `T001-5` aceptada: ticket `test-3d506542-dcde-4c1b-ad14-93cfe2b7a3bd`, `codRespuesta 0`.
- En producción: configurar el Client ID/Secret y usuario/clave GRE reales en Empresa; los hosts GRE se eligen automáticamente por `soap_type_id` (`01` → `services.gre.beta` Nubefact; `02` → `services.gre.prod` SUNAT).
- **Botón de configuración de prueba:** en Empresa, con entorno Beta, el panel muestra RUC `20000000001`, certificado demo y GRE test; el botón `companies.demoConfig` (`CompanyController::applyDemoConfig`) los aplica a la empresa. En Producción se muestra una alerta si el RUC/certificado siguen siendo demo.
- Hosts GRE: `services.gre.beta` (Nubefact) y `services.gre.prod` (SUNAT); se eligen por `soap_type_id`, no por `.env`. En Producción se usan SUNAT y las credenciales reales de la empresa.
- No usar estas credenciales en producción; para el cliente real se configuran su RUC, SOL y certificado en Empresa.

### 35.5 CDR y descargas

- **Facturas:** el CDR se guarda en `storage/app/sunat/R-{RUC}-{tipo}-{serie}-{numero}.zip` y su ruta en `invoices.cdr_path`.
- **Resúmenes (boletas/NC/ND):** `storage/app/sunat/R-{RUC}-SUMMARY-{ticket}.zip`; `checkTicketStatus()` guarda la ruta en `summary_documents.cdr_path` y también la enlaza a las boletas del ticket.
- **Guías:** `checkDespatchTicket()` consulta `consultarEnvio`, guarda `arcCdr` en `storage/app/sunat/R-{RUC}-09-{serie}-{numero}.zip` y actualiza `special_documents.cdr_path` y el estado.
- **Descargas:** `/invoices/{id}/cdr`, `/sunat-summaries/{id}/cdr` y `/documents/{tipo}/{id}/cdr`.
- **XML:** `invoices.xml_firmado` y `special_documents.xml_content` (BD). **PDF:** generado bajo demanda con mPDF; no se almacena.

### 35.6 Vencimiento del certificado digital

- **Campo:** `companies.certificado_vence` (fecha, `Y-m-d`), **obligatorio al guardar Empresa → Editar** (validación `required|date` y atributo `required` en el formulario). La columna sigue siendo nullable para no romper empresas existentes.
- **Detección automática:** al subir un `.p12/.pfx` se lee la fecha real con `openssl_x509_parse` (el `.pem` extraído o el PKCS12 con su contraseña) mediante `CompanyController::fechaVencimientoCertificado()`; esa fecha reemplaza a la anterior salvo que el usuario escriba una fecha distinta.
- **Aviso al abrir caja:** `Company::certificadoAlerta(14)` devuelve `null`, `POR_VENCER` (faltan 14 días o menos) o `VENCIDO`. `CashRegisterController::open()` guarda el resultado en la sesión (`certificado_alerta`) y el partial `partials/certificado-vencimiento-modal` (incluido en `layouts/admin`) muestra el modal al abrir la caja. El botón "Actualizar certificado" solo aparece para el administrador; al cajero se le indica solicitar la renovación.
- **Estados:** `VENCIDO` usa encabezado rojo y advierte que SUNAT rechazará los comprobantes; `POR_VENCER` usa encabezado amarillo e indica la fecha y los días restantes.

---

## Anexo: Códigos de Error SUNAT

El archivo `docs/sunat/codigos-error-sunat.txt` contiene el listado completo de códigos de error de SUNAT (anexo 2), utilizado para depurar respuestas al enviar comprobantes electrónicos.

| Rango | Descripción |
|-------|-------------|
| 0100-0159 | Errores de autenticación, archivo ZIP y nombre de archivo |
| 0200-0307 | Errores de procesamiento batch y extracción ZIP |
| 0400-0403 | Errores de casos de prueba |
| 1001-1040 | Errores de validación XML (formato, tags obligatorios) |
| 2010-2101 | Errores de validación de datos del emisor y receptor |
| 2102-2200 | Errores de facturas, notas de crédito y débito |
| 2210-2280 | Errores de resumen diario (Summary) |
| 2281-2340 | Errores de comunicación de baja (Voided) |
| 2341-2420 | Errores de validación de negocio y reglas SUNAT |
| 4000-4041 | Errores de validación avanzada (RUC, montos, cálculos) |
