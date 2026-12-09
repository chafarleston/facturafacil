import test from 'node:test';
import assert from 'node:assert/strict';
import forge from 'node-forge';
import { preparar } from '../src/facturacion.js';
import { validateXml } from '../src/xsd/validate.js';
import { generateClave, generateConsecutivo } from '../src/clave.js';

function makeCert() {
  const keys = forge.pki.rsa.generateKeyPair(2048);
  const cert = forge.pki.createCertificate();
  cert.publicKey = keys.publicKey;
  cert.serialNumber = '03';
  cert.validity.notBefore = new Date(Date.now() - 60_000);
  cert.validity.notAfter = new Date(Date.now() + 365 * 24 * 60 * 60 * 1000);
  const attrs = [
    { name: 'commonName', value: 'EMISOR DE PRUEBA' },
    { name: 'organizationName', value: 'PRUEBA SA' },
    { name: 'countryName', value: 'CR' },
  ];
  cert.setSubject(attrs);
  cert.setIssuer(attrs);
  cert.sign(keys.privateKey, forge.md.sha256.create());
  return { certPem: forge.pki.certificateToPem(cert), keyPem: forge.pki.privateKeyToPem(keys.privateKey) };
}

const CERT = makeCert();
const FECHA = new Date('2026-12-09T10:30:00-06:00');

function linea(overrides = {}) {
  return {
    codigoCABYS: '1234567890123',
    cantidad: 1,
    unidadMedida: 'Unid',
    detalle: 'Producto de prueba',
    precioUnitario: 1000,
    montoTotal: 1000,
    subTotal: 1000,
    baseImponible: 1000,
    impuesto: { codigo: '01', codigoTarifaIVA: '08', tarifa: 13, monto: 130 },
    impuestoNeto: 130,
    montoTotalLinea: 1130,
    ...overrides,
  };
}

function comprobante(tipo, extra = {}) {
  const consecutivo = generateConsecutivo({ tipoDocumento: tipo === 'reciboPago' ? 'reciboPago' : tipo, secuencia: 1 });
  const clave = generateClave({ fechaEmision: FECHA, cedulaEmisor: '3101123456', consecutivo });
  return {
    tipo,
    clave,
    consecutivo,
    fechaEmision: FECHA,
    proveedorSistemas: '3101000000',
    codigoActividadEmisor: '620100',
    codigoActividadReceptor: '620100',
    condicionVenta: '01',
    moneda: 'CRC',
    emisor: {
      nombre: 'MI EMPRESA SA',
      identificacion: { tipo: '02', numero: '3101123456' },
      ubicacion: { provincia: '1', canton: '01', distrito: '01', barrio: 'Barrio Centro', otrasSenas: '100 metros norte de la plaza' },
      telefono: { codigoPais: '506', numero: '88887777' },
      correo: 'emisor@example.com',
    },
    receptor: {
      nombre: 'CLIENTE DE PRUEBA',
      identificacion: { tipo: '01', numero: '112345678' },
      correo: 'cliente@example.com',
    },
    mediosPago: [{ codigo: '01', monto: 1130 }],
    lineas: [linea()],
    ...extra,
  };
}

const REFERENCIA = {
  tipoDoc: '01',
  numero: '50609122600310112345600100001010000000001145789439',
  fechaEmision: FECHA,
  codigo: '01',
  razon: 'Anulación del documento de referencia',
};

function validar(tipo, extra = {}) {
  const prepared = preparar(comprobante(tipo, extra), { certPem: CERT.certPem, keyPem: CERT.keyPem });
  const result = validateXml(prepared.xmlFirmado, tipo);
  return { result, prepared };
}

for (const tipo of ['factura', 'tiquete', 'facturaExportacion']) {
  test(`XSD válido: ${tipo}`, () => {
    const { result } = validar(tipo);
    assert.equal(result.valid, true, result.errors.join('\n'));
  });
}

for (const tipo of ['notaCredito', 'notaDebito']) {
  test(`XSD válido: ${tipo}`, () => {
    const { result } = validar(tipo, { referencias: [REFERENCIA] });
    assert.equal(result.valid, true, result.errors.join('\n'));
  });
}

test('XSD válido: facturaCompra', () => {
  const { result } = validar('facturaCompra', { referencias: [REFERENCIA] });
  assert.equal(result.valid, true, result.errors.join('\n'));
});

test('XSD válido: reciboPago', () => {
  const { result } = validar('reciboPago', { referencias: [REFERENCIA] });
  assert.equal(result.valid, true, result.errors.join('\n'));
});

test('XSD válido: mensajeReceptor', () => {
  const consecutivo = generateConsecutivo({ tipoDocumento: 'mensajeReceptor', secuencia: 1 });
  const mr = {
    tipo: 'mensajeReceptor',
    clave: comprobante('factura').clave,
    numeroCedulaEmisor: '3101123456',
    fechaEmisionDoc: FECHA,
    mensaje: '1',
    montoTotalImpuesto: 130,
    totalFactura: 1130,
    numeroCedulaReceptor: '112345678',
    consecutivoReceptor: consecutivo,
  };
  const prepared = preparar(mr, { certPem: CERT.certPem, keyPem: CERT.keyPem });
  const result = validateXml(prepared.xmlFirmado, 'mensajeReceptor');
  assert.equal(result.valid, true, result.errors.join('\n'));
});
