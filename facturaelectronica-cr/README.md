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
| POST | `/comprobante/firmar` | Devuelve XML + XML firmado. |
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

Ver `examples/CostaRicaInvoiceService.php`. Pasos sugeridos:

1. Copiar el servicio a `app/Services/CostaRicaInvoiceService.php`.
2. Agregar en `config/services.php`:

```php
'cr_invoice' => [
    'url' => env('CR_INVOICE_URL', 'http://127.0.0.1:9200'),
    'key' => env('CR_INVOICE_KEY'),
],
```

3. Arrancar el microservicio junto con el sistema (por ejemplo en `scheduler.vbs` / tarea de Windows),
   igual que el print-server.
4. Mapear en el controlador de facturación los datos de `Invoice`/`Company`/`Customer` al objeto
   `comprobante` que consume el servicio.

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

Cubren clave, constructores XML y firma/verificación XAdES (con certificado autofirmado generado en el test).

## Limitaciones y siguientes pasos

- **Sin validación XSD incluida**: los esquemas oficiales v4.4 no están empaquetados. Se recomienda
  validar el XML contra los XSD de Hacienda antes de enviar.
- `facturaCompra`, `facturaExportacion` y `reciboPago` usan un constructor genérico; requieren
  verificación contra el XSD y reglas de negocio particulares.
- Falta el flujo de **Mensaje Receptor** con recepción/confirmación automática (el builder y el envío
  por `/recepcion` ya están disponibles).
- Probar siempre primero en **sandbox** con credenciales y certificado de prueba.

## Seguridad

- No versionar `.env`, `.p12`, `.pfx` ni llaves privadas.
- Ejecutar el microservicio en `127.0.0.1` y, si se expone, protegerlo con `CR_API_KEY`/proxy.
- Las credenciales de Hacienda se pueden enviar por request o dejar en `.env` del servicio.
