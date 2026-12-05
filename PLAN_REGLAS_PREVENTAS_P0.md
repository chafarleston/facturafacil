# Plan: reglas de negocio + endurecimiento de Preventas y mesas

Fecha: 2026-12-05
Estado: pendiente de ejecucion
Alcance: documentacion de reglas, Preventas y mover mesa

## Objetivo

1. Dejar las reglas de negocio en una fuente oficial y sin contradicciones.
2. Cerrar los riesgos P0 de Preventas: estados, edicion/eliminacion, doble conversion, doble comprobante y numeracion.
3. Cerrar los riesgos P0 de mesas: mover pedidos facturados o de kiosko y bloqueos entre usuarios.

## Decisiones pendientes antes de ejecutar

| # | Decision | Propuesta por defecto |
|---|----------|------------------------|
| 1 | Fuente oficial de reglas | Actualizar `PRD_FACTURAFACIL.md` seccion 4, sin crear otro documento duplicado |
| 2 | Estados que permiten facturar | `PENDIENTE` y `EN_PROCESO`; confirmar si `ENTREGADO` tambien |
| 3 | Caja en Preventas | Mantener solo como requisito, salvo que se confirme que debe registrar el cobro |
| 4 | Mover mesa bloqueada por otro usuario | Bloquear a mozos y cajeros; evaluar excepcion para admin |
| 5 | Rutas de prueba | Eliminarlas de produccion o limitarlas a entorno local |
| 6 | Push del commit | No hacer push hasta autorizacion explicita |

---

## Fase 0 - Preparacion

- Confirmar arbol limpio y rama de trabajo.
- Crear backup de la base antes de tocar secuencias o migraciones.
- Registrar el estado actual:
  - `SELECT tipo, estado, COUNT(*) FROM preventas GROUP BY tipo, estado;`
  - `SELECT company_id, tipo, MAX(numero) FROM preventas GROUP BY company_id, tipo;`
- Regenerar GitNexus porque el indice actual no reconoce `PreventaController` ni `generateInvoice`:
  - `node .gitnexus/run.cjs analyze`
  - Ejecutar `impact` sobre `PreventaController::update`, `convertToOrder`, `generateInvoice`, `Preventa::nextNumero`, `moveTable` y `tableLockError`.
- Revisar que `moveTable` sigue en riesgo LOW; ya se verifico que solo lo referencia `routes/web.php`.

---

## Fase 1 - Consolidar reglas en el PRD

Archivo principal: `PRD_FACTURAFACIL.md`, seccion 4 (linea 254).

### Cambios

- Corregir `ORD-02` (linea 274): el numero kiosko es `A-###` global por empresa, no secuencial por caja.
- Anadir reglas de Preventas:
  - `PRE-01`: tipos `cotizacion`, `contrato`, `pedido`, `soporte` y prefijos `COT`, `CON`, `PED`, `SOP`.
  - `PRE-02`: estados validos por tipo.
  - `PRE-03`: conversion solo desde `BORRADOR`, `ENVIADO` o `APROBADO`; requiere items y caja abierta.
  - `PRE-04`: cotizacion convertida no se edita ni se elimina.
  - `PRE-05`: pedido facturable solo desde los estados aprobados.
  - `PRE-06`: pedido con `invoice_id` no se edita ni se elimina.
  - `PRE-07`: numeracion atomica por empresa y tipo.
  - `PRE-08`: comportamiento de caja segun la decision pendiente.
- Anadir reglas de pagos virtuales secuenciales.
- Anadir reglas de mover/fusionar mesas.
- Anadir reglas de Kiosko Local/Web y delivery.
- Anadir una tabla "regla -> implementacion" con referencias a controladores, servicios y migraciones.
- Actualizar fecha/version del PRD.
- Mantener `AGENTS.md` y `README.md` como documentacion operativa y enlazarlos al PRD.

### Criterios de aceptacion

- No queda la regla antigua de `A-NNN` por caja.
- El PRD incluye Preventas.
- No hay contradicciones entre PRD, `AGENTS.md` y `README.md`.
- Cada regla critica indica donde se aplica en el codigo.

---

## Fase 2 - Endurecer Preventas (P0)

Archivos:

- `app/Http/Controllers/PreventaController.php`
- `app/Models/Preventa.php`
- nueva migracion de secuencias
- vistas `resources/views/preventas/*`

### 2.1 Guardas de estado

Anadir metodos reutilizables en `Preventa`:

- `puedeEditarse()`
- `puedeEliminarse()`
- `puedeConvertirse()`
- `puedeFacturarse()`

Aplicarlas en:

- `edit()` y `update()` (`PreventaController.php:107` y `:125`):
  - bloquear si existe `invoice_id`;
  - bloquear cotizacion con pedidos hijos o estado `CONVERTIDO`.
- `destroy()` (`:152`):
  - bloquear si existe `invoice_id` o pedidos hijos.
- `convertToOrder()` (`:163`):
  - permitir solo desde `BORRADOR`, `ENVIADO` o `APROBADO`;
  - bloquear `RECHAZADO`, `CANCELADO` y `CONVERTIDO`.
- `generateInvoice()` (`:270`):
  - permitir solo desde los estados facturables definidos;
  - bloquear `CANCELADO`, `COMPLETADO` y demas estados terminales.
- `validatedData()` (`:615`):
  - impedir que el formulario envie `CONVERTIDO`;
  - validar estados permitidos segun el tipo.

### 2.2 Concurrencia e idempotencia

- En `convertToOrder()`:
  - mover la comprobacion de pedido existente dentro de la transaccion;
  - hacer `lockForUpdate()` sobre la cotizacion;
  - revalidar items y estado dentro de la transaccion.
- En `generateInvoice()`:
  - hacer `lockForUpdate()` sobre la preventa dentro de la transaccion;
  - revalidar `invoice_id` y estado dentro de la transaccion.
- En `update()` y `destroy()`:
  - revalidar las guardas dentro de la transaccion para evitar carreras.

### 2.3 Numeracion segura

Reemplazar `Preventa::nextNumero()` (`Preventa.php:154`).

- Crear tabla `preventa_sequences`:
  - `company_id`
  - `tipo`
  - `last_number`
  - unico `(company_id, tipo)`
- Crear `app/Services/PreventaNumberService.php` siguiendo el patron de `OrderNumberService`.
- Backfill desde el maximo numero existente por empresa/tipo.
- Bloquear la fila de secuencia con `lockForUpdate()`.
- Formatear `PREFIJO-00001`.
- Reintentar una vez si hay colision por concurrencia.

### 2.4 UI

- Ocultar o deshabilitar botones de editar/eliminar cuando las guardas fallen.
- Mostrar mensajes claros en `index` y `show`.

### Criterios de aceptacion

- Pedido facturado no se puede editar ni eliminar.
- Pedido cancelado/completado no se puede facturar.
- Cotizacion rechazada/cancelada no se puede convertir.
- Doble clic no genera dos pedidos ni dos comprobantes.
- Dos creaciones simultaneas no duplican el numero.

---

## Fase 3 - Endurecer mover mesa (P0)

Archivo: `app/Http/Controllers/Restaurant/RestaurantController.php:760`.

- Rechazar `order_type === 'kiosko'`.
- Rechazar si el pedido origen tiene items con `paid_invoice_id`.
- Mantener:
  - validacion de estado `CANCELLED`/`COMPLETED`;
  - validacion de mesa destino libre;
  - `order_version`;
  - auditoria en `Log::info`.
- Definir y aplicar la politica de bloqueo:
  - `tableLockError()` (`:2311`) hoy solo bloquea a mozos.
  - Si se aprueba, bloquear tambien a cajeros cuando la mesa este tomada por otro usuario.
  - Mantener excepcion explicita para admin si el negocio lo requiere.

### Criterios de aceptacion

- No se puede mover un pedido kiosko.
- No se puede mover un pedido con items pagados.
- No se puede mover un pedido si otro usuario mantiene el bloqueo, segun la politica definida.

---

## Fase 4 - Rutas de prueba (P1)

Archivo: `routes/web.php`.

- Eliminar o limitar a entorno local:
  - `/test-json` (`:58`)
  - `/test-post` (`:62`)
  - `/test-restaurant-open/{id}` (`:68`)
- Antes de eliminar, buscar referencias en JS, vistas y documentacion.
- Anadir una prueba o verificacion de que no existen en produccion.

---

## Fase 5 - Caja en Preventas (depende de decision)

- Si se mantiene el comportamiento actual:
  - documentar que la caja es solo un requisito de validacion;
  - no actualizar `cashregisters` desde Preventas.
- Si se decide registrar el cobro:
  - crear un servicio de cobro reutilizable;
  - actualizar totales y metodo de pago;
  - definir tratamiento para ventas a credito;
  - anadir pruebas de caja abierta/cerrada y montos.

No ejecutar esta fase sin confirmacion del negocio.

---

## Fase 6 - Pruebas

Anadir pruebas MySQL con `DatabaseTransactions`:

- `tests/MySQL/Preventas/PreventaStateTest.php`
  - editar pedido facturado;
  - eliminar pedido facturado;
  - facturar pedido cancelado/completado;
  - convertir cotizacion rechazada/cancelada.
- `tests/MySQL/Preventas/PreventaNumberTest.php`
  - numeracion por empresa/tipo;
  - backfill;
  - intento de duplicado.
- `tests/MySQL/Preventas/PreventaConversionTest.php`
  - conversion valida;
  - doble conversion secuencial;
  - caja cerrada.
- `tests/MySQL/Restaurant/MoveTableTest.php`
  - mover pedido kiosko;
  - mover pedido con items pagados;
  - mover con mesa bloqueada;
  - mover correctamente un pedido normal.

Para facturacion, usar `NV` o mockear `GreenterService` y evitar llamadas reales a SUNAT.

### Comandos

- `php artisan test`
- `php vendor/bin/phpunit -c phpunit.mysql.xml`

---

## Fase 7 - Verificacion y despliegue

- `php -l` sobre los archivos modificados.
- `php artisan test`
- `php vendor/bin/phpunit -c phpunit.mysql.xml`
- `node .gitnexus/run.cjs detect-changes`
- `php artisan cache:clear && php artisan view:clear && php artisan route:clear`
- Revisar el alcance antes de commit.
- Commit solo con autorizacion:
  - `commit_auto.bat -Paths "...","..." -NoPush`
- Si se aprueba push, ejecutar sin `-NoPush`.
- En produccion:
  - backup previo;
  - `php artisan migrate --force`;
  - verificar backfill de secuencias;
  - limpiar caches;
  - smoke test de Preventas y mover mesa.

---

## Riesgos y mitigaciones

| Riesgo | Mitigacion |
|--------|------------|
| Datos historicos con estados invalidos | Auditar antes de aplicar guardas; definir estado por defecto |
| Migracion de secuencias en produccion | Backfill dentro de mantenimiento y con backup |
| Restriccion de estados bloquea ventas legitimas | Confirmar si `ENTREGADO` es facturable |
| Pruebas de concurrencia limitadas en PHPUnit | Probar doble ejecucion secuencial y restriccion unica; validar manualmente con dos sesiones |
| Indice GitNexus desactualizado | Regenerar antes de editar |
| Duplicacion de reglas en documentos | Usar PRD seccion 4 como fuente unica y enlazar el resto |

## Fuera de alcance por ahora

- Extraer un servicio unico de creacion de comprobantes.
- Dividir `RestaurantController` y `PreventaController`.
- Unificar `delivery_mode`/`delivery_enabled`/`delivery_type`.
- Refactor general de permisos de rutas.
- Cambios masivos de UI.

## Definicion de terminado

- PRD seccion 4 actualizado y sin contradicciones.
- Guardas de Preventas implementadas.
- Secuencia atomica implementada y migrada.
- `moveTable()` endurecido.
- Rutas de prueba eliminadas o restringidas.
- Pruebas SQLite y MySQL aprobadas.
- `detect-changes` revisado.
- Commit y push solo si se autorizan.
