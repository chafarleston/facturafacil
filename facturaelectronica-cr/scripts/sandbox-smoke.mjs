// Prueba de humo contra el sandbox de Hacienda.
// Uso:
//   CR_USERNAME=... CR_PASSWORD=... CR_CEDULA=... CR_ACTIVIDAD=... \
//   CR_P12_PATH=./certificado.p12 CR_P12_PIN=... npm run sandbox:smoke
// Sin credenciales, el script termina indicando qué falta.

import fs from 'node:fs';
import { generateClave, generateConsecutivo } from '../src/clave.js';
import { preparar, verifyXml, validateXml } from '../src/facturacion.js';
import { HaciendaClient } from '../src/hacienda/client.js';

const req = ['CR_USERNAME', 'CR_PASSWORD', 'CR_CEDULA', 'CR_ACTIVIDAD', 'CR_P12_PATH', 'CR_P12_PIN'];
const missing = req.filter((k) => !process.env[k]);
if (missing.length) {
  console.log('Sandbox omitido: faltan variables de entorno ->', missing.join(', '));
  process.exit(0);
}

const cedula = process.env.CR_CEDULA;
const ahora = new Date();
const consecutivo = generateConsecutivo({
  sucursal: process.env.CR_SUCURSAL ?? '001',
  terminal: process.env.CR_TERMINAL ?? '00001',
  tipoDocumento: 'factura',
  secuencia: Number(process.env.CR_SECUENCIA ?? String(Date.now()).slice(-8)),
});
const clave = generateClave({ fechaEmision: ahora, cedulaEmisor: cedula, consecutivo });

const comprobante = {
  tipo: 'factura',
  clave,
  consecutivo,
  fechaEmision: ahora,
  proveedorSistemas: process.env.CR_PROVEEDOR_SISTEMAS ?? '3101000000',
  codigoActividadEmisor: process.env.CR_ACTIVIDAD,
  condicionVenta: '01',
  moneda: 'CRC',
  emisor: {
    nombre: process.env.CR_EMISOR_NOMBRE ?? 'EMISOR DE PRUEBA',
    identificacion: { tipo: cedula.length === 9 ? '01' : '02', numero: cedula },
    nombreComercial: process.env.CR_EMISOR_COMERCIAL ?? 'EMISOR',
    ubicacion: {
      provincia: process.env.CR_PROVINCIA ?? '1',
      canton: process.env.CR_CANTON ?? '01',
      distrito: process.env.CR_DISTRITO ?? '01',
      barrio: process.env.CR_BARRIO ?? 'Barrio Centro',
      otrasSenas: process.env.CR_OTRAS_SENAS ?? '100 metros norte de la plaza',
    },
    telefono: { codigoPais: '506', numero: process.env.CR_TELEFONO ?? '88887777' },
    correo: process.env.CR_EMISOR_CORREO ?? 'emisor@example.com',
  },
  receptor: {
    nombre: process.env.CR_RECEPTOR_NOMBRE ?? 'CLIENTE DE PRUEBA',
    identificacion: { tipo: '01', numero: process.env.CR_RECEPTOR_CEDULA ?? '112345678' },
    correo: process.env.CR_RECEPTOR_CORREO ?? 'cliente@example.com',
  },
  mediosPago: [{ codigo: '01', monto: 1130 }],
  lineas: [
    {
      codigoCABYS: process.env.CR_CABYS ?? '1234567890123',
      cantidad: 1,
      unidadMedida: 'Unid',
      detalle: 'Producto de prueba sandbox',
      precioUnitario: 1000,
      montoTotal: 1000,
      subTotal: 1000,
      baseImponible: 1000,
      impuesto: { codigo: '01', codigoTarifaIVA: '08', tarifa: 13, monto: 130 },
      impuestoNeto: 130,
      montoTotalLinea: 1130,
    },
  ],
};

const cert = { p12: fs.readFileSync(process.env.CR_P12_PATH), pin: process.env.CR_P12_PIN };
const prepared = preparar(comprobante, { ...cert, validate: true });

console.log('Clave:', prepared.clave);
console.log('Firma XAdES válida:', verifyXml(prepared.xmlFirmado));
console.log('XSD:', validateXml(prepared.xmlFirmado, 'factura'));

const client = new HaciendaClient({
  environment: process.env.CR_ENV ?? 'sandbox',
  username: process.env.CR_USERNAME,
  password: process.env.CR_PASSWORD,
});

const payload = {
  clave: prepared.clave,
  fecha: new Date(ahora.getTime() - 6 * 60 * 60 * 1000).toISOString().replace(/\.\d+Z$/, '-0600'),
  emisor: {
    tipoIdentificacion: comprobante.emisor.identificacion.tipo,
    numeroIdentificacion: comprobante.emisor.identificacion.numero,
  },
  receptor: {
    tipoIdentificacion: comprobante.receptor.identificacion.tipo,
    numeroIdentificacion: comprobante.receptor.identificacion.numero,
  },
  comprobanteXml: Buffer.from(prepared.xmlFirmado, 'utf8').toString('base64'),
};

const envio = await client.enviarComprobante(payload);
console.log('Envío:', envio.status, envio.ok ? 'recibido' : JSON.stringify(envio.body));

for (let i = 0; i < 10; i++) {
  await new Promise((r) => setTimeout(r, 5000));
  const estado = await client.consultarEstado(prepared.clave);
  console.log(`Estado intento ${i + 1}:`, estado.status, JSON.stringify(estado.body));
  if (estado.ok && /aceptad|rechazad/i.test(JSON.stringify(estado.body))) break;
}
