# Revisión pendiente — ub-mode

Fecha: 2026-12-03  
Commit revisado: `97438ee`  
Modo: revisión estática y funcional, sin corregir los hallazgos.

## Actualización 2026-12-08

- Corregido el P0 de Preventas: guardas de estado, bloqueo con `lockForUpdate()`, idempotencia de conversión/facturación y secuencia atómica por empresa/tipo.
- Pruebas agregadas en `tests/MySQL/Preventas/`.
- Caja en Preventas: exige caja abierta y registra la venta; `CONTADO` va a `ventas_efectivo` y `CREDITO` a `ventas_otro`.
- Mesas: `moveTable()` bloquea pedidos de kiosko y con ítems facturados. Se mantiene el override de admin/cajero para mover mesas.
- Pendiente: separar SUNAT/impresión de la transacción de cobro.

## Objetivo

Revisar el sistema siguiendo los principios de la skill `ub-mode`:

1. First Make it Work.
2. Then Make it Right.
3. Follow Practice.

Prioridad: integridad de Preventas, comprobantes, caja, mesas y concurrencia.

## Flujo actual de Preventas

1. **Cotización**: se crea con cliente, productos, IGV, tipo de venta y condición de pago.
2. **Impresión**: se genera un PDF con logo de la empresa.
3. **Validación**: requiere caja abierta y convierte la cotización en pedido.
4. **Pedido**: conserva cliente, ítems y condiciones; la cotización queda `CONVERTIDO`.
5. **Comprobante**: desde el pedido se genera factura, boleta o nota de venta.
6. **Comprobante generado**: descuenta stock, crea numeración y enlaza el comprobante.

Archivos principales:

- `app/Http/Controllers/PreventaController.php`
- `app/Models/Preventa.php`
- `app/Models/PreventaItem.php`
- `resources/views/preventas/`
- `database/migrations/2026_11_19_000001_create_preventas_table.php`
- `database/migrations/2026_11_19_000002_add_sales_fields_to_preventas_table.php`
- `database/migrations/2026_11_19_000003_add_invoice_to_preventas_table.php`
- `database/migrations/2026_11_19_000004_add_parent_to_preventas_table.php`

## P0 — Errores de estado en Preventas

### 1. Un pedido facturado se puede editar

- `PreventaController::update()` solo bloquea cotizaciones convertidas.
- Un pedido con `invoice_id` puede editarse accediendo directo a `/preventas/{id}/edit`.
- Riesgo: el comprobante queda desincronizado de ítems, montos, cliente o condiciones.

### 2. Un pedido facturado se puede eliminar

- `PreventaController::destroy()` no verifica `invoice_id`.
- Riesgo: se elimina la preventa y queda un comprobante huérfano o sin trazabilidad.

### 3. Se puede facturar un pedido cancelado o completado

- `PreventaController::generateInvoice()` valida tipo, caja e ítems.
- No valida el estado del pedido.
- Riesgo: se puede generar otro comprobante desde un pedido `CANCELADO` o `COMPLETADO`, descontando stock nuevamente.

### 4. Se puede convertir una cotización rechazada o cancelada

- `PreventaController::convertToOrder()` no valida el estado de la cotización.
- Riesgo: se crea un pedido desde una cotización `RECHAZADO` o `CANCELADO`.

## P0 — Concurrencia e idempotencia

### 5. Doble conversión de cotización

- La comprobación de pedido existente se realiza fuera de la transacción.
- La cotización no se bloquea con `lockForUpdate()`.
- Riesgo: dos solicitudes simultáneas pueden crear dos pedidos.

### 6. Doble comprobante

- `invoice_id` se comprueba antes de la transacción.
- El pedido no se bloquea antes de crear el comprobante.
- Riesgo: dos solicitudes simultáneas pueden generar dos facturas, boletas o NV.

### 7. Numeración duplicada

- `Preventa::nextNumero()` calcula el siguiente número sin secuencia ni bloqueo.
- El índice único evita duplicados, pero el usuario recibe un error 500.
- Recomendación: secuencia por empresa/tipo o bloqueo de la fila de secuencia.

## P0 — Mesas

### 8. Mover pedido no comprueba ítems pagados

- `mergeOrder()` bloquea pedidos con `paid_invoice_id`.
- `moveTable()` no lo hace.
- Riesgo: mover un pedido parcialmente facturado a otra mesa.

### 9. Mover pedido no bloquea kiosko

- `mergeOrder()` rechaza pedidos de kiosko.
- `moveTable()` no lo valida.
- Riesgo: un pedido kiosko podría moverse por API aunque la UI no lo permita.

### 10. Bloqueo de mesa origen

- `tableLockError()` solo aplica restricciones a mozos.
- Un admin/cajero puede mover un pedido que otro usuario está editando.
- El frontend ya cierra el modal si detecta el movimiento, pero el backend sigue permitiendo la operación.

## P1 — Seguridad y rutas

- `routes/web.php` mantiene rutas de prueba públicas:
  - `/test-json`
  - `/test-post`
- No deberían estar disponibles en producción. Eliminarlas o protegerlas.

## P1 — Caja

- Se exige caja abierta para validar cotizaciones y generar comprobantes.
- `generateInvoice()` no registra el cobro ni actualiza los totales de caja.
- Confirmar si el comportamiento esperado es:
  - solo validar la existencia de caja, o
  - registrar también el cobro y afectar caja.

## P1 — Mantenibilidad

- `RestaurantController` tiene aproximadamente 2,368 líneas.
- `PreventaController` concentra CRUD, validación, conversión, facturación, clientes, PDF y stock.
- La creación de comprobantes está duplicada en:
  - `InvoiceController`
  - `PosController`
  - `RestaurantController`
  - `PreventaController`
- `Preventa` representa cuatro tipos con campos opcionales y estados que pueden quedar fuera de flujo.
- Kiosko mantiene tres fuentes relacionadas:
  - `delivery_mode`
  - `delivery_enabled`
  - `delivery_type` legado

## P2 — Pruebas

No existen pruebas para:

- Cotización → pedido.
- Pedido → factura, boleta o nota de venta.
- Caja cerrada/abierta.
- Edición/eliminación de pedidos facturados.
- Doble clic o concurrencia.
- Mover/fusionar mesas con ítems pagados o kiosko.
- PDF de Preventas y logo.

## Plan de corrección recomendado

1. Definir una máquina de estados por tipo:
   - Cotización convertible solo desde `BORRADOR`, `ENVIADO` o `APROBADO`.
   - Pedido facturable solo desde `PENDIENTE` o `EN_PROCESO`.
   - Bloquear edición y eliminación si existe `invoice_id` o pedido hijo.

2. Hacer idempotentes las operaciones:
   - Bloquear cotización/pedido con `lockForUpdate()` dentro de la transacción.
   - Revalidar `children` e `invoice_id` dentro de la transacción.
   - Implementar una secuencia segura para `nextNumero()`.

3. Endurecer mesas:
   - En `moveTable()`, rechazar ítems pagados y pedidos kiosko.
   - Evaluar si se exige el bloqueo de la mesa origen también para admin/cajero.

4. Definir el comportamiento de caja:
   - Registrar cobro/totales si corresponde.
   - O documentar que la caja solo se usa como requisito de validación.

5. Reducir duplicación:
   - Extraer un servicio único de creación de comprobantes.
   - Separar lógica de Preventas, PDF y resolución de clientes.

6. Agregar pruebas por unidad:
   - Flujo cotización → pedido → comprobante.
   - Caja cerrada/abierta.
   - Doble solicitud concurrente.
   - Mesas con ítems pagados/kiosko.
   - Renderizado y PDF con logo.

## Notas sobre la skill ub-mode

- La skill del proyecto está en `.opencode/skills/ub-mode/SKILL.md` y se versiona con el repositorio.
- La copia antigua de `.claude` se conserva como `SKILL.local.md` para evitar que se carguen dos skills con el mismo nombre; `.claude` sigue ignorado por Git.
- La skill mantiene la regla del proyecto: commit automático con `commit_auto.bat` sin push; el push lo decide el usuario.
- `crapper`, `dryer` y `mutator` no están disponibles en este entorno; la revisión se hace manualmente.

## Actualización diciembre 2026

### Reporte de Ventas en Caja

- [ ] Probar con rangos grandes (más de 1,000 comprobantes) el tiempo de respuesta y el tamaño del PDF/Excel.
- [ ] Definir un límite de días o paginación si el rango es muy amplio (por ahora se cargan todos los comprobantes).
- [ ] Revisar el filtro de método de pago `LIKE`: una venta con `EFECTIVO` también coincide con métodos compuestos; documentar que el filtro es por inclusión.
- [ ] Agregar pruebas de filtros combinados, caja abierta (cierre = ahora), caja sin ventas, rango invertido y exportaciones.
- [ ] Chart.js se carga por CDN; si el cliente no tiene internet, la web no muestra gráficos (PDF/Excel sí). Evaluar servirlo localmente.

### Series

- [ ] La validación de unicidad al renombrar una serie no es atómica; dos usuarios podrían renombrar a la vez. Evaluar índice único `(company_id, tipo_documento, serie)`.
- [ ] Si una serie con comprobantes debe cambiar de código, definir el procedimiento: crear una serie nueva y desactivar la anterior.
- [ ] Probar la edición en una empresa con varias series del mismo tipo.

### Código de establecimiento SUNAT

- [ ] Validar en SUNAT beta cada código de sucursal antes de producción; un código no registrado puede rechazar el comprobante.
- [ ] Documentar que las boletas no llevan `AddressTypeCode` en el Resumen Diario y que la sucursal se identifica por la serie.
- [ ] Confirmar que el certificado y las credenciales beta del entorno local no se confundan con producción (`soap_type_id = '01'` vs `'02'`).
- [x] **Guías de remisión:** UBL 2022, `Direction.setCodLocal()`/`setRuc()` del punto de partida, regla 3617 (`fecEntregaBienes`) y separación público/privado (3354). XML firmado verificado.
- [x] Envío de prueba aceptado por el servicio **Nubefact** (SUNAT no tiene beta de GRE) con el certificado demo RUC `20000000001` (`LLAMA-PE-CERTIFICADO-DEMO-20000000001.pfx`): tickets `test-1772a862-6c8b-481f-abab-a31110ad3bf3` y `test-3d506542-dcde-4c1b-ad14-93cfe2b7a3bd`, `codRespuesta 0`, CDR generado.
- [x] Entorno local por defecto para guías: RUC `20000000001`, certificado demo, `codigo_establecimiento=0001`, credenciales GRE de prueba.
- [x] Empresa: panel Beta con botón `companies.demoConfig` para aplicar datos demo; hosts GRE automáticos por `soap_type_id` (Beta=Nubefact, Producción=SUNAT); alerta en Producción si quedan datos demo.
- [ ] Probar con las credenciales GRE reales del cliente en producción (RUC/certificado reales) y revisar el CDR; no dejar `GRE_*` de pruebas en producción.
- [ ] Evaluar un campo explícito "fecha de entrega al transportista" en el formulario: hoy se usa `fecha_traslado` o emisión +1 día.

### CDR y descargas

- [x] CDR de facturas, resúmenes y guías persistidos (`invoices.cdr_path`, `summary_documents.cdr_path`, `special_documents.cdr_path`).
- [x] Descargas unificadas: `/invoices/{id}/cdr`, `/sunat-summaries/{id}/cdr`, `/documents/{tipo}/{id}/cdr`.

### SUNAT beta (entorno local)

- [x] Factura aceptada con `AddressTypeCode=0001`.
- [x] Boleta aceptada vía Resumen Diario.
- [x] Comprobantes de prueba eliminados y código restaurado a `0000`.
- [ ] Mantener el certificado demo solo en el entorno local; no versionarlo (`storage` está ignorado).
