# Pendiente: actualización a Greenter 6.0

**Fecha:** 2026-12-17  
**Estado:** diferido hasta que Greenter 6.0 tenga release estable en Packagist.  
**Referencia oficial:** https://github.com/thegreenter/greenter/blob/master/UPGRADE-6.0.md  
**Referencia gre-api 2.0:** https://github.com/thegreenter/gre-api/blob/main/UPGRADE-2.0.md

> No actualizar todavía. Al día de hoy `greenter/ws` 5.5.0 (última versión publicada) exige
> `greenter/gre-api ^1.0`; la versión 6 de `greenter/ws` (rama `master`) es la que exige
> `gre-api ^2.0`. Esperar a que se publiquen los paquetes `^6.0` y validar primero en Beta.

---

## Estado actual (Greenter 5.5.0)

Paquetes instalados (`composer.lock`):

| Paquete | Versión actual | Requisito para 6.0 |
|---|---:|---|
| `greenter/core` | 5.5.0 | `^6.0` |
| `greenter/lite` | 5.5.0 | `^6.0` |
| `greenter/ws` | 5.5.0 | `^6.0` |
| `greenter/xml` | 5.5.0 | `^6.0` |
| `greenter/xmldsig` | 5.1.0 | `^6.0` |
| `greenter/gre-api` | 1.1.0 | `^2.0` |
| `greenter/report` | 5.5.0 | No usado en código; se puede quitar |
| `greenter/htmltopdf` | 5.5.0 | Eliminado en 6.0; se debe quitar |

Dependencias relacionadas ya compatibles:

- PHP del proyecto: `^8.2` (Greenter 6 pide PHP ≥ 8.1). El runtime local es PHP 8.4.
- `twig/twig`: 3.31.1 (cumple `^3.31.1`).
- `guzzlehttp/guzzle`: 7.10.5 (cumple `^7.5 || ^8.0`).
- `guzzlehttp/psr7`: 2.13.7 (cumple `^2.4.5 || ^3.0`).
- `symfony/validator`: no instalado; probado con `--dry-run` y `^7.4` resuelve `7.4.0` sin conflicto.

Paquetes eliminados en 6.0 que **no** usamos (sin impacto):

- `greenter/data`
- `greenter/xcodes`
- `greenter/xml-parser`
- `greenter/cpe-validator` (no aplica el cambio de XSL `XsltFunctions`)
- `greenter/htmltopdf`

---

## Cómo está preparado FacturaFácil

FacturaFácil usa Greenter únicamente en:

- `app/Services/GreenterService.php`: facturas, notas de crédito/débito (SEE SOAP) y PDF de comprobantes.
- `app/Services/SummaryService.php`: boletas, notas de boleta, resúmenes diarios y bajas.
- `app/Services/SpecialDocumentService.php`: retenciones, percepciones, guías (SOAP) y guías vía API GRE directa.
- `app/CoreFacturalo/Services/Cpe/ConsultCdrService.php`: consulta de CDR con `SoapClient`/`ConsultCdrService`.
- `app/CoreFacturalo/**`: copia local propia (`App\CoreFacturalo\*`), no es el namespace `Greenter\*` del vendor.

Puntos ya alineados con Greenter 6.0:

- Modelos `Greenter\Model\*`, `Greenter\See`, `Greenter\Ws\Services\*`: conservan namespace.
- Solo se generan formatos vigentes: UBL 2.1 y guía de remisión 2022.
- En guías ya se usa la API moderna:
  - `Despatch::setAddDocs()` en lugar de `docBaja`/`relDoc`.
  - `Shipment::setIndicadores()` en lugar de `indTransbordo`.
  - `Shipment::setVehiculo()`, `setChoferes()`, `setTransportista()`; no se usan `Transportist::placa` ni campos de chofer en `Transportist`.
  - `Shipment::setFecEntregaBienes()` recibe `DateTime`; no se modifica una fecha devuelta por getters.
- No se usan `Greenter\Validator*`, `Greenter\Report\XmlUtils`, `HtmlReport`, `PdfReport`, `XmlErrorCodeProvider` de Greenter ni `Greenter\Api` (ApiFactory/GreSender); la API GRE se usa directo con `Greenter\Sunat\GRE\*`.
- La API GRE directa ya está escrita de forma compatible con `gre-api 2.0`:
  - Constructores posicionales: `new AuthApi($client, $config)` y `new CpeApi($client, $config)`.
  - `new GreConfiguration()` con `setHost()`/`setAccessToken()`.
  - `getToken()` posicional, `enviarCpe($fileBase, CpeDocument)` y `consultarEnvio($ticket)`.
  - `CpeDocument`/`CpeDocumentArchivo` con setters fluidos.
  - `ApiException::getResponseObject()` con `CpeErrorValidation`/`CpeError` en `greErrorDescription()`.
  - Sin argumentos nombrados ni `ArrayAccess`/`__toString()`.

---

## Cambios pendientes en código al pasar a 6.0

Hacer todos juntos al actualizar dependencias (no antes, porque en 5.5 el UBL por defecto es 2.0 y la guía necesita `setVersion('2022')`):

| Archivo | Cambio |
|---|---|
| `app/Services/GreenterService.php` | Reemplazar `$this->see->getFactory()->getLastXml()` por `$this->see->getLastXml()` |
| `app/Services/GreenterService.php` | Eliminar `setUblVersion('2.1')` en `Note` (2 lugares) e `Invoice` (1 lugar) |
| `app/Services/SpecialDocumentService.php` | Reemplazar `getFactory()->getLastXml()` por `getLastXml()` (2 lugares: retención y percepción) |
| `app/Services/SpecialDocumentService.php` | Eliminar `$despatch->setVersion('2022')` |
| `app/Services/SpecialDocumentService.php` | Cambiar `use Greenter\Zip\ZipFly;` por `use Greenter\Ws\Zip\ZipFly;` |

Notas:

- `See::getLastXml()` ya existe en 5.5; se puede adelantar el reemplazo de `getFactory()` si se quiere quitar el `E_USER_DEPRECATED` actual, pero el resto debe esperar a 6.0.
- `setUblVersion()` y `setVersion()` se eliminan en 6.0 porque el formato queda fijo (UBL 2.1 / GRE 2022). No quitarlos mientras el proyecto siga en 5.5.
- Revisar los `catch (\Exception)` de los servicios y, si Greenter lanza errores técnicos que no extiendan `Exception`, cambiarlos a `\Throwable`. `SpecialDocumentService` ya captura `\Throwable` en los flujos GRE; `GreenterService`/`SummaryService` usan `\Exception`.

---

## Ajuste de `composer.json` al publicarse 6.0

Objetivo orientativo:

```json
{
    "greenter/core": "^6.0",
    "greenter/lite": "^6.0",
    "greenter/ws": "^6.0",
    "greenter/xml": "^6.0",
    "greenter/xmldsig": "^6.0",
    "greenter/gre-api": "^2.0"
}
```

Además:

- Quitar `greenter/htmltopdf` (eliminado en 6.0 y sin uso en código).
- Quitar `greenter/report` si se confirma que no se usará; si se necesitara en el futuro, actualizar a `^6.0` (requiere `greenter/sunat-catalog`).
- Si se instala `greenter/lite:^6.0`, Composer resolverá `greenter/xml-utils` y `symfony/validator` (`^6.4 || ^7.4.23`).
- No es necesario instalar `greenter/sunat-catalog` si no se usa `report` ni se implementa un proveedor de códigos de error.

Comando de trabajo cuando exista release:

```bash
composer require greenter/lite:^6.0 greenter/ws:^6.0 greenter/core:^6.0 \
  greenter/xml:^6.0 greenter/xmldsig:^6.0 greenter/gre-api:^2.0
composer remove greenter/htmltopdf greenter/report
```

Verificar antes con `composer why-not greenter/ws 6.0` que `greenter/ws` 6.0 ya acepte `greenter/gre-api ^2.0` y que no exista otra restricción.

---

## Riesgos y validaciones obligatorias (solo Beta, nunca producción)

1. **Beta GRE (Nubefact)**:
   - Guía pública con transportista + comprador + documento relacionado.
   - Guía privada con vehículo/secundario/conductor.
   - Guía con indicador M1/L.
   - Verificar ticket, CDR y XML firmado.
2. **Beta SEE**:
   - Factura UBL 2.1: envío, respuesta ACEPTADO y CDR.
   - Resumen diario de boletas: envío, consulta de ticket y CDR.
   - Nota de crédito/débito (factura y boleta vía resumen).
   - Retención y percepción: XML, envío y respuesta.
   - Verificar XML firmado (`xml_firmado`/`xml_content`), hash, PDF y descarga de CDR.
3. **TLS de `SoapClient`**:
   - En 6.0 la verificación TLS es obligatoria por defecto. Probar contra endpoints oficiales SUNAT.
   - Si en cliente hay proxy/CA corporativa y falla por certificado, usar `SoapClient::createSecure()` con `cafile` o `stream_context` propio.
4. **Errores**:
   - Confirmar que rechazos SUNAT (0111, etc.) sigan llegando por `$result->getError()` y que los errores técnicos se capturen sin romper el flujo de caja/POS.
   - Revisar el estado `PENDIENTE`/`RECHAZADO` y reintentos tras errores.
5. **Regresión**:
   - `php artisan test`.
   - Pruebas manuales/E2E de POS, Restaurante, facturación y guías en copia/BD de prueba.
   - No tocar la empresa real ni enviar comprobantes a producción durante la validación.
6. **Limpieza Beta**:
   - Usar empresa demo temporal con RUC `20000000001`, certificado demo y rollback/limpieza de CDR como en validaciones anteriores.

---

## Checklist al retomar

- [ ] Confirmar release estable de Greenter 6.0 en Packagist y que `greenter/ws ^6.0` acepte `gre-api ^2.0`.
- [ ] Revisar `UPGRADE-6.0.md` y `UPGRADE-2.0.md` por si cambió algo respecto a este documento.
- [ ] Ejecutar `node .gitnexus/run.cjs impact GreenterService ...` y `SpecialDocumentService` antes de editar.
- [ ] Actualizar `composer.json`/`composer.lock` y quitar paquetes sin uso.
- [ ] Aplicar los cambios de la tabla anterior en `GreenterService` y `SpecialDocumentService`.
- [ ] Revisar `catch` y manejo de `GreenterException`.
- [ ] Validar Beta completa (guías, factura, boleta/resumen, notas, retención/percepción).
- [ ] Ejecutar `php artisan test` y regresión POS/Restaurante.
- [ ] Actualizar `AGENTS.md` y `DOCUMENTACION_SISTEMA.md` con las versiones nuevas.
- [ ] Commit con `detect-changes` de GitNexus y sin push hasta revisar.
