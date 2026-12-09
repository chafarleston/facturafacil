# facturaelectronica-cr

Paquete Node.js para **facturación electrónica de Costa Rica (Hacienda v4.4)**, inspirado en el flujo de
[Greenter](https://github.com/giansalex/greenter) en facturafacil: construye el XML, lo firma con
**XAdES-EPES** y lo envía a la API de recepción de Hacienda. Incluye un **microservicio HTTP** para
consumirlo desde Laravel/PHP (o cualquier otro lenguaje).

> Estado: base funcional para sandbox. Antes de producción hay que validar contra el ambiente real de
> Hacienda, completar la validación XSD y revisar los tipos marcados como experimentales.

## Contenido

- Generación de **clave de 50 dígitos** y **consecutivo de 20**.
- Constructores XML v4.4 para: `factura` (01), `notaDebito` (02), `notaCredito` (03),
  `tiquete` (04), `mensajeReceptor` (05), `facturaCompra` (08), `facturaExportacion` (09),
  `reciboPago` (10).
- **Validación XSD v4.4** con los esquemas oficiales incluidos en `resources/xsd/v4.4/`.
- Firma **XAdES-EPES enveloped**: Exclusive C14N, RSA-SHA256, referencias al documento,
  `SignedProperties` y `KeyInfo`, política de firma v4.4.
- Carga de certificados **PKCS#12 (.p12/.pfx)** con `node-forge`.
- Cliente Hacienda: token OAuth2 (password grant), envío y consulta de estado.
- Microservicio Express con endpoints listos para Laravel.

## Requisitos

- Node.js **18+** (probado en Node 24).
- Certificado `.p12` emitido por Hacienda/TRIBU-CR y su PIN.
- Usuario/contraseña de API (ATV / TRIBU-CR) del ambiente sandbox o producción.

## Instalación

```bash
cd facturaelectronica-cr
npm install
```

## Uso como librería

```js
import {
  generateClave,
  generateConsecutivo,
  buildComprobante,
  preparar,
  emitir,
  HaciendaClient,
} from '@facturafacil/facturaelectronica-cr';

const fechaEmision = new Date();
const consecutivo = generateConsecutivo({
  sucursal: '001',
  terminal: '00001',
  tipoDocumento: 'factura',
  secuencia: 1,
});

const clave = generateClave({
  fechaEmision,
  cedulaEmisor: '3101123456',
  consecutivo,
});

const comprobante = {
  tipo: 'factura',
  clave,
  consecutivo,
  fechaEmision,
  proveedorSistemas: '3101000000',
  codigoActividadEmisor: '620100',
  condicionVenta: '01',
  moneda: 'CRC',
  emisor: {
    nombre: 'MI EMPRESA S.A.',
    identificacion: { tipo: '02', numero: '3101123456' },
    ubicacion: { provincia: '1', canton: '01', distrito: '01', otrasSenas: '100 m norte' },
    correo: 'facturacion@miempresa.cr',
  },
  receptor: {
    nombre: 'CLIENTE',
    identificacion: { tipo: '01', numero: '112345678' },
  },
  mediosPago: [{ codigo: '01', monto: 1130 }],
  lineas: [{
    codigoCABYS: '1234567890',
    cantidad: 1,
    unidadMedida: 'Unid',
    detalle: 'Producto',
    precioUnitario: 1000,
    montoTotal: 1000,
    subTotal: 1000,
    baseImponible: 1000,
    impuesto: { codigo: '01', codigoTarifaIVA: '08', tarifa: 13, monto: 130 },
    impuestoNeto: 130,
    montoTotalLinea: 1130,
  }],
};

// Solo XML (sin firma)
const { xml } = buildComprobante(comprobante);

// XML + firma
const firmado = preparar(comprobante, {
  p12: fs.readFileSync('certificado.p12'),
  pin: 'PIN',
});

// Construir + firmar + enviar
const client = new HaciendaClient({
  environment: 'sandbox',
  username: process.env.CR_USERNAME,
  password: process.env.CR_PASSWORD,
});
const resultado = await emitir(comprobante, client, {
  p12: fs.readFileSync('certificado.p12'),
  pin: 'PIN',
});
console.log(resultado.respuesta.status); // 202 = recibido para validación
```

### Verificar una firma

```js
import { verifyXml } from '@facturafacil/facturaelectronica-cr';
verifyXml(xmlFirmado, { certPem }); // true / false
```

## Microservicio HTTP

```bash
cp .env.example .env   # completar credenciales y certificado
npm start              # http://127.0.0.1:9200
```

Variables principales:

| Variable | Descripción |
| --- | --- |
| `CR_PORT` | Puerto (default `9200`). |
| `CR_ENV` | `sandbox` o `production`. |
| `CR_USERNAME` / `CR_PASSWORD` | Credenciales de API de Hacienda. |
| `CR_CLIENT_ID` | `api-stag` / `api-prod` (se infiere del ambiente). |
| `CR_P12_PATH` / `CR_P12_PIN` | Certificado por defecto y su PIN. |
| `CR_API_KEY` | Si se define, exige header `x-api-key`. |

### Endpoints

| Método | Ruta | Descripción |
| --- | --- | --- |
| GET | `/health` | Estado del servicio. |
| POST | `/clave` | Genera clave (50) y consecutivo (20). |
| POST | `/comprobante/preview` | Devuelve el XML sin firma. |
| POST | `/comprobante/firmar` | Devuelve XML + XML firmado (con `"validar": true` valida XSD). |
| POST | `/comprobante/validar` | Valida un XML firmado contra el XSD (`xmlFirmado` + `tipo`). |
| POST | `/comprobante/verificar` | Verifica una firma XAdES. |
| POST | `/comprobante/enviar` | Construye, firma y envía a Hacienda. |
| POST | `/comprobante/enviar-xml` | Envía un XML ya firmado. |
| POST | `/comprobante/estado` | Consulta el estado por clave. |

#### Ejemplos

```bash
# Generar clave
curl -s http://127.0.0.1:9200/clave \
  -H 'Content-Type: application/json' \
  -d '{"fechaEmision":"2026-12-09T10:30:00-06:00","cedulaEmisor":"3101123456","tipoDocumento":"factura","secuencia":1}'

# Firmar (usa el certificado por defecto del .env)
curl -s http://127.0.0.1:9200/comprobante/firmar \
  -H 'Content-Type: application/json' \
  -d @body.json

# Enviar
curl -s http://127.0.0.1:9200/comprobante/enviar \
  -H 'Content-Type: application/json' \
  -d @body.json
```

Formato de `body.json`:

```json
{
  "comprobante": { "...": "ver examples/factura.json" },
  "hacienda": {
    "environment": "sandbox",
    "username": "usuario@stag.comprobanteselectronicos.go.cr",
    "password": "clave"
  },
  "certificado": { "p12Base64": "...", "pin": "..." }
}
```

`hacienda` y `certificado` son opcionales si están configurados en `.env`.

## Integración con facturafacil (Laravel)

Ya está integrado de forma **aditiva** (no modifica el flujo SUNAT):

- `database/migrations/2026_12_09_000001_add_costa_rica_fields_to_invoices_table.php`
  agrega `cr_clave`, `cr_consecutivo`, `cr_tipo_comprobante`, `cr_estado`, `cr_respuesta`,
  `cr_xml_firmado` y `cr_emitido_at` a `invoices`.
- `app/Services/CostaRicaInvoiceService.php` habla con este microservicio y mapea una `Invoice`
  a un comprobante CR (`comprobanteDesdeInvoice`) o emite un JSON ya construido.
- `app/Http/Controllers/CostaRicaInvoiceController.php` expone los endpoints.
- `config/services.php` → bloque `cr_invoice` (URL, key, cédula, actividad, ubicación, IVA, CABYS).

Rutas (dentro del grupo `auth`, validadas por permisos `create_invoices`/`view_invoices`):

| Método | Ruta | Descripción |
| --- | --- | --- |
| POST | `/costa-rica/preparar` | Firma + valida un `comprobante` JSON. |
| POST | `/costa-rica/emitir` | Emite un `comprobante` JSON o un `invoice_id`. |
| POST | `/invoices/{invoice}/costa-rica` | Mapea la factura local y la emite (acepta `overrides`). |
| POST | `/invoices/{invoice}/costa-rica/estado` | Consulta/actualiza el estado por clave. |

Variables de entorno (`.env` de Laravel):

```env
CR_INVOICE_URL=http://127.0.0.1:9200
CR_INVOICE_KEY=
CR_CEDULA=3101123456
CR_ACTIVIDAD=620100
CR_UBICACION={"provincia":"1","canton":"01","distrito":"01","barrio":"Barrio Centro","otrasSenas":"100 metros norte de la plaza"}
CR_EMISOR_CORREO=facturacion@miempresa.cr
CR_IVA_PERCENT=13
CR_CABYS_DEFAULT=1234567890123
```

El certificado `.p12` y las credenciales de API de Hacienda viven **solo** en
`facturaelectronica-cr/.env`; Laravel no los maneja.

- `CR_CABYS_DEFAULT`: CABYS de 13 dígitos usado cuando el producto no tiene un código válido.
- Para NC/ND se arma la referencia al comprobante original; si no se encuentra, enviar
  `overrides.referencias`.

## Validación XSD v4.4

Los esquemas oficiales están en `resources/xsd/v4.4/` y se resuelven con `libxml2-wasm`
(sin Java ni compilación nativa). Validación desde librería:

```js
import { validateXml } from '@facturafacil/facturaelectronica-cr';

const { valid, errors } = validateXml(xmlFirmado, 'factura');
```

`preparar`/`emitir` con `{ validate: true }` lanzan error si el XML no cumple el XSD.

## Prueba en sandbox

```bash
CR_USERNAME=... CR_PASSWORD=... CR_CEDULA=... CR_ACTIVIDAD=... \
CR_P12_PATH=./certificado.p12 CR_P12_PIN=... npm run sandbox:smoke
```

El script valida la firma y el XSD, envía a sandbox y consulta el estado hasta 10 veces.
Sin credenciales termina sin enviar nada. Las pruebas `npm test` incluyen casos gated
(`CR_SANDBOX=1`) para no tocar la red por defecto.

## Estructura del objeto `comprobante`

Campos principales (todos los montos aceptan número o string):

- `tipo`: `factura`, `tiquete`, `notaCredito`, `notaDebito`, `facturaCompra`,
  `facturaExportacion`, `reciboPago`, `mensajeReceptor`.
- `clave` (50 dígitos), `consecutivo` (20), `fechaEmision`, `proveedorSistemas`,
  `codigoActividadEmisor`, `codigoActividadReceptor`, `condicionVenta`, `plazoCredito`, `moneda`,
  `tipoCambio`.
- `emisor` / `receptor`: `nombre`, `identificacion { tipo, numero }`, `nombreComercial`,
  `ubicacion { provincia, canton, distrito, barrio, otrasSenas }`, `telefono`, `correo`.
  Para extranjeros usar `identificacionExtranjero`.
- `mediosPago`: `[{ codigo, monto }]` (máximo 4).
- `lineas`: `codigoCABYS`, `cantidad`, `unidadMedida`, `detalle`, `precioUnitario`, `montoTotal`,
  `descuento`, `subTotal`, `baseImponible`, `impuesto { codigo, codigoTarifaIVA, tarifa, monto }`,
  `impuestoNeto`, `montoTotalLinea`.
- `otrosCargos`, `referencias` (obligatorias en NC/ND), `otros`.
- `resumen`: permite sobrescribir los totales calculados.

## Firma XAdES-EPES

- Canonicalización: Exclusive C14N.
- Firma: RSA-SHA256; digest: SHA-256.
- Empaquetado: enveloped, `ds:Signature` como último hijo del nodo raíz.
- Propiedades: `SigningTime` (hora de Costa Rica, `-06:00`), `SigningCertificate`
  (digest SHA-256 + IssuerSerial), `SignaturePolicyIdentifier` (política v4.4) y `SignerRole`.
- Política v4.4 (SHA-1): `Ohixl6upD6av8N7pEvDABhEL6hM=`. Se puede sobrescribir con `policy`.

## Ambientes de Hacienda

| Ambiente | Recepción | IdP / client_id |
| --- | --- | --- |
| Sandbox | `https://api-sandbox.comprobanteselectronicos.go.cr/recepcion/v1` | realm `rut-stag`, `api-stag` |
| Producción | `https://api.comprobanteselectronicos.go.cr/recepcion/v1` | realm `rut`, `api-prod` |

## Pruebas

```bash
npm test
```

Cubren clave, constructores XML, firma/verificación XAdES y **validación XSD** de los 8 tipos
(con certificado autofirmado generado en el test). Las pruebas de sandbox están gated.

## Limitaciones y siguientes pasos

- Validar siempre contra el **sandbox real** con el certificado y credenciales del contribuyente;
  los XSD no cubren todas las reglas de negocio de Hacienda.
- Falta automatizar el flujo de **Mensaje Receptor** con recepción/confirmación en segundo plano
  (el builder y el envío por `/recepcion` ya están disponibles).
- La integración Laravel es de mejor esfuerzo: requiere configurar cédula, actividad, ubicación,
  IVA y CABYS. Revisar el mapeo de impuestos/productos antes de producción.

## Seguridad

- No versionar `.env`, `.p12`, `.pfx` ni llaves privadas.
- Ejecutar el microservicio en `127.0.0.1` y, si se expone, protegerlo con `CR_API_KEY`/proxy.
- Las credenciales de Hacienda se pueden enviar por request o dejar en `.env` del servicio.
