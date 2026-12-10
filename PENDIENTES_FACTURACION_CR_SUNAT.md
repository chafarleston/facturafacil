# Pendiente: elegir backend de facturación electrónica (SUNAT Perú / Costa Rica)

**Fecha:** 2026-12-09  
**Estado:** diferido. No hay prisa; se hará en una sesión aparte.  
**Motivo:** el cambio toca el flujo central de comprobantes (`Invoice`, POS, Restaurante, Preventas),
por lo que debe hacerse con GitNexus, feature flag, backup y pruebas.

> No ejecutar este cambio sin rama limpia, backup de BD y prueba previa en staging/copia.

---

## Objetivo

Permitir que facturafacil use **dos servicios de facturación electrónica** y que se pueda **elegir**
cuál usar:

- **SUNAT (Perú):** flujo actual con Greenter (`GreenterService`, `SummaryService`).
- **Hacienda (Costa Rica, v4.4):** microservicio Node externo vía `CostaRicaInvoiceService`.

La elección ideal es **por empresa**, con posibilidad de sobrescribir por comprobante si hiciera falta.

---

## Estado actual (antes de este cambio)

- **SUNAT:** intacto. No se modificó su flujo, controladores ni servicios.
- **Costa Rica (Laravel):** integración **aditiva y manual** ya presente en facturafacil:
  - `app/Services/CostaRicaInvoiceService.php`
  - `app/Http/Controllers/CostaRicaInvoiceController.php`
  - `routes/web.php` (rutas `/costa-rica/*` e `/invoices/{invoice}/costa-rica*`)
  - `config/services.php` → bloque `cr_invoice`
  - `.env.example` → variables `CR_INVOICE_*`, `CR_CEDULA`, `CR_ACTIVIDAD`, `CR_UBICACION`, etc.
  - Migración `database/migrations/2026_12_09_000001_add_costa_rica_fields_to_invoices_table.php`
    (columnas `cr_clave`, `cr_consecutivo`, `cr_tipo_comprobante`, `cr_estado`, `cr_respuesta`,
    `cr_xml_firmado`, `cr_emitido_at`).
- **Proyecto Node `facturaelectronica-cr`:** es un **proyecto aparte**, retirado de facturafacil.
  Laravel solo lo consume por HTTP (`CR_INVOICE_URL`, por defecto `http://127.0.0.1:9200`).
  El certificado `.p12` y las credenciales de Hacienda viven **solo** en ese proyecto externo.

---

## Decisiones pendientes (definir al iniciar)

1. ¿El selector es **por empresa** (recomendado) o por comprobante?
2. ¿Una empresa puede emitir a ambos backends a la vez o solo a uno?
3. ¿El valor por defecto es `sunat` para no romper datos existentes? (recomendado: sí).
4. ¿Dónde guardar la elección: columna `companies.facturacion_backend` o `settings`?
   (recomendado: columna con default `sunat`, más índice/consulta rápida).
5. ¿Se registra en cada `invoices` el backend usado (`billing_backend`) para auditoría? (recomendado: sí).

---

## Diseño propuesto

1. **Flag por empresa:** `companies.facturacion_backend` (`sunat` | `cr`), default `sunat`.
   - Accessor/helper: `Company::billingBackend()` con caché invalidada en `Company::clearCache()`/update.
2. **Dispatcher único:** `App\Services\BillingDispatcher` (o `InvoiceBillingService`) con método
   `emitir(Invoice $invoice, array $overrides = [])` que decide según el backend.
   - `sunat` → delega a `GreenterService`/`SummaryService` (mismo comportamiento actual).
   - `cr` → delega a `CostaRicaInvoiceService`.
3. **Columna `invoices.billing_backend`** (`string`, nullable, default `sunat`) para saber cómo se emitió.
4. **UI:** selector en Empresa / configuración (admin), con aviso de que CR requiere microservicio externo.
5. **Compatibilidad:** si el backend es `sunat`, todo debe comportarse exactamente igual que hoy.
   - No cambiar firmas públicas de `GreenterService` ni de `SummaryService`.
   - Mantener las rutas y permisos actuales.
6. **Credenciales:** SUNAT por empresa (certificado actual); CR en el `.env` del proyecto externo.

---

## Impacto (GitNexus)

Antes de editar, ejecutar:

```bash
node .gitnexus/run.cjs impact Invoice --repo facturafacil --direction upstream
node .gitnexus/run.cjs impact PosController --repo facturafacil --direction upstream
node .gitnexus/run.cjs impact InvoiceController --repo facturafacil --direction upstream
node .gitnexus/run.cjs impact RestaurantController --repo facturafacil --direction upstream
node .gitnexus/run.cjs impact PreventaController --repo facturafacil --direction upstream
```

`Invoice` está marcado **CRITICAL** por GitNexus (≈50 impactados). Por eso:
- Cambios aditivos y con feature flag.
- No tocar `$fillable`/casts del modelo si no es necesario (actualizar `cr_*`/nuevos campos vía
  `DB::table` como ya se hace, o evaluar migración sin romper).
- Revisar `context` de los controladores antes de refactorizar.

---

## Plan por fases

### Fase 0 - Preparación
- [ ] GitNexus `analyze` si el índice está desactualizado.
- [ ] `impact`/`context` de los símbolos listados y documentar riesgo.
- [ ] Backup de BD y rama de trabajo.

### Fase 1 - Datos y configuración
- [ ] Migración aditiva: `companies.facturacion_backend` (default `sunat`).
- [ ] Migración aditiva: `invoices.billing_backend` (nullable, default `sunat`).
- [ ] Helper `Company::billingBackend()` + invalidación de caché.
- [ ] Config global por defecto (`BILLING_BACKEND_DEFAULT=sunat`).

### Fase 2 - Dispatcher
- [ ] Crear `BillingDispatcher` con `emitir(Invoice, overrides)`.
- [ ] Encapsular la emisión SUNAT actual sin cambiar su comportamiento.
- [ ] Encapsular la emisión CR (`CostaRicaInvoiceService::emitirInvoice`).
- [ ] Registrar `billing_backend` al emitir.

### Fase 3 - Integración en controladores
- [ ] `PosController`, `InvoiceController`, `RestaurantController`, `PreventaController`:
      reemplazar llamadas directas por el dispatcher, preservando respuesta/JSON actual.
- [ ] Mantener rutas y permisos (`create_invoices`, `send_sunat`, etc.).
- [ ] Validar que con backend `sunat` el flujo es idéntico (pruebas de regresión).

### Fase 4 - UI y permisos
- [ ] Selector de backend en Empresa (solo admin; permiso a definir).
- [ ] Texto de ayuda: CR requiere el microservicio externo y su `.env`.
- [ ] No mostrar el selector si no hay configuración CR.

### Fase 5 - Pruebas
- [ ] Unitarias: dispatcher selecciona backend correcto; default `sunat`.
- [ ] Feature: emisión SUNAT no cambia (comparar estados/XML esperados).
- [ ] Feature: emisión CR con microservicio mockeado (`Http::fake`) y persistencia `cr_*`.
- [ ] MySQL: pedidos/lotes/Preventas no afectados.
- [ ] E2E mínimo: emitir con cada backend.
- [ ] Prueba manual en sandbox de Costa Rica (proyecto externo) y beta de SUNAT.

### Fase 6 - Rollout
- [ ] `php artisan migrate` en staging.
- [ ] Activar backend CR solo para la empresa piloto.
- [ ] Monitorear errores/logs (`storage/logs`, `sunat_alerts`, `cr_estado`).
- [ ] Documentar en `DOCUMENTACION_SISTEMA.md`.

---

## Riesgos y precauciones

- **Riesgo alto** en `Invoice`/POS/Restaurante; usar feature flag y no romper SUNAT.
- No mezclar certificados: cada backend usa sus credenciales.
- Campos nuevos deben ser nullable para datos históricos.
- Evitar re-emisiones: respetar guardas de estado existentes (`sunat_estado=ACEPTADO/ENVIADO/ANULADO`).
- Para CR, respetar `cr_estado` y evitar duplicar claves.
- Tener backup y plan de rollback (revertir migración + flag a `sunat`).

---

## Criterios de aceptación

- Con `facturacion_backend=sunat`, el sistema se comporta exactamente como hoy.
- Con `facturacion_backend=cr`, la emisión usa el microservicio externo y guarda `cr_*`.
- El backend queda registrado por comprobante (`billing_backend`).
- Los datos históricos siguen funcionando (defaults `sunat`).
- Ningún endpoint/ruta existente se rompe.
