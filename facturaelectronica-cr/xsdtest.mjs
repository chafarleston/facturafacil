import fs from 'node:fs';
import path from 'node:path';
import forge from 'node-forge';
import { XmlDocument, XsdValidator } from 'libxml2-wasm';
import { xmlRegisterFsInputProviders } from 'libxml2-wasm/lib/nodejs.mjs';
xmlRegisterFsInputProviders();
import { buildComprobante } from './src/xml/documents.js';
import { signXml } from './src/sign/xades.js';
import { generateClave, generateConsecutivo } from './src/clave.js';

function cert() {
  const keys = forge.pki.rsa.generateKeyPair(2048);
  const c = forge.pki.createCertificate();
  c.publicKey = keys.publicKey; c.serialNumber = '01';
  c.validity.notBefore = new Date(Date.now() - 1000); c.validity.notAfter = new Date(Date.now() + 86400000);
  const attrs = [{ name: 'commonName', value: 'EMISOR' }, { name: 'organizationName', value: 'EMP' }, { name: 'countryName', value: 'CR' }];
  c.setSubject(attrs); c.setIssuer(attrs); c.sign(keys.privateKey, forge.md.sha256.create());
  return { certPem: forge.pki.certificateToPem(c), keyPem: forge.pki.privateKeyToPem(keys.privateKey) };
}

const fechaEmision = new Date('2026-12-09T10:30:00-06:00');
const consecutivo = generateConsecutivo({ tipoDocumento: 'factura', secuencia: 1 });
const comp = {
  tipo: 'factura', clave: generateClave({ fechaEmision, cedulaEmisor: '3101123456', consecutivo }), consecutivo, fechaEmision,
  proveedorSistemas: '3101000000', codigoActividadEmisor: '620100', condicionVenta: '01', moneda: 'CRC',
  emisor: { nombre: 'MI EMPRESA SA', identificacion: { tipo: '02', numero: '3101123456' }, ubicacion: { provincia: '1', canton: '01', distrito: '01', barrio: '01', otrasSenas: 'x' }, correo: 'a@b.cr' },
  receptor: { nombre: 'CLIENTE', identificacion: { tipo: '01', numero: '112345678' } },
  mediosPago: [{ codigo: '01', monto: 1130 }],
  lineas: [{ codigoCABYS: '1234567890', cantidad: 1, unidadMedida: 'Unid', detalle: 'X', precioUnitario: 1000, montoTotal: 1000, subTotal: 1000, baseImponible: 1000, impuesto: { codigo: '01', codigoTarifaIVA: '08', tarifa: 13, monto: 130 }, impuestoNeto: 130, montoTotalLinea: 1130 }],
};
const { certPem, keyPem } = cert();
const signed = signXml(buildComprobante(comp).xml, { certPem, keyPem });

const xsdPath = path.resolve('resources/xsd/v4.4/FacturaElectronica_V4.4.xsd');
const xsdUrl = 'file:///' + xsdPath.replace(/\\/g, '/');
console.log('xsdUrl', xsdUrl);
const xsd = XmlDocument.fromBuffer(fs.readFileSync(xsdPath), { url: xsdUrl });
console.log('xsd parsed');
try {
  const validator = XsdValidator.fromDoc(xsd);
  console.log('validator created');
  const doc = XmlDocument.fromString(signed);
  validator.validate(doc);
  console.log('VALID');
} catch (e) {
  console.log('INVALID:', e.message);
  if (e.details) console.log(JSON.stringify(e.details, null, 2));
}
