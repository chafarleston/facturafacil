import test from 'node:test';
import assert from 'node:assert/strict';
import forge from 'node-forge';
import { preparar, verifyXml } from '../src/facturacion.js';
import { generateClave, generateConsecutivo } from '../src/clave.js';

function makeCert() {
  const keys = forge.pki.rsa.generateKeyPair(2048);
  const cert = forge.pki.createCertificate();
  cert.publicKey = keys.publicKey;
  cert.serialNumber = '01';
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
  return {
    certPem: forge.pki.certificateToPem(cert),
    keyPem: forge.pki.privateKeyToPem(keys.privateKey),
  };
}

function factura() {
  const fechaEmision = new Date('2026-12-09T10:30:00-06:00');
  const consecutivo = generateConsecutivo({ tipoDocumento: 'factura', secuencia: 1 });
  return {
    tipo: 'factura',
    clave: generateClave({ fechaEmision, cedulaEmisor: '3101123456', consecutivo }),
    consecutivo,
    fechaEmision,
    proveedorSistemas: '3101000000',
    codigoActividadEmisor: '620100',
    condicionVenta: '01',
    moneda: 'CRC',
    emisor: {
      nombre: 'EMISOR DE PRUEBA SA',
      identificacion: { tipo: '02', numero: '3101123456' },
      ubicacion: { provincia: '1', canton: '01', distrito: '01', barrio: 'Barrio Centro', otrasSenas: '100 metros norte' },
      correo: 'emisor@example.com',
    },
    receptor: {
      nombre: 'CLIENTE DE PRUEBA',
      identificacion: { tipo: '01', numero: '112345678' },
      correo: 'cliente@example.com',
    },
    mediosPago: [{ codigo: '01', monto: 1130 }],
    lineas: [
      {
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
      },
    ],
  };
}

test('preparar firma con XAdES-EPES y la firma es válida', () => {
  const { certPem, keyPem } = makeCert();
  const result = preparar(factura(), { certPem, keyPem });
  assert.ok(result.xmlFirmado.includes('<ds:Signature'));
  assert.ok(result.xmlFirmado.includes('xades:QualifyingProperties'));
  assert.ok(result.xmlFirmado.includes('SignaturePolicyIdentifier'));
  assert.ok(result.xmlFirmado.includes('Ohixl6upD6av8N7pEvDABhEL6hM='));
  assert.equal(verifyXml(result.xmlFirmado, { certPem }), true);
  assert.equal(verifyXml(result.xmlFirmado), true);
});

test('la firma cambia si cambia el contenido', () => {
  const { certPem, keyPem } = makeCert();
  const result = preparar(factura(), { certPem, keyPem });
  const tampered = result.xmlFirmado.replace('<Detalle>Producto de prueba</Detalle>', '<Detalle>Producto alterado</Detalle>');
  assert.equal(verifyXml(tampered, { certPem }), false);
});
