// Validación de comprobantes contra los esquemas XSD oficiales de Hacienda v4.4.

import { readFileSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { XmlDocument, XsdValidator } from 'libxml2-wasm';
import { xmlRegisterFsInputProviders } from 'libxml2-wasm/lib/nodejs.mjs';

const XSD_DIR = path.resolve(fileURLToPath(new URL('../../resources/xsd/v4.4/', import.meta.url)));

const XSD_FILES = {
  factura: 'FacturaElectronica_V4.4.xsd',
  tiquete: 'TiqueteElectronico_V4.4.xsd',
  notaCredito: 'NotaCreditoElectronica_V4.4.xsd',
  notaDebito: 'NotaDebitoElectronica_V4.4.xsd',
  facturaCompra: 'FacturaElectronicaCompra_V4.4.xsd',
  facturaExportacion: 'FacturaElectronicaExportacion_V4.4.xsd',
  reciboPago: 'ReciboElectronicoPago_V4.4.xsd',
  mensajeReceptor: 'MensajeReceptor_V4.4.xsd',
};

let fsRegistered = false;
const validatorCache = new Map();

function ensureFsProviders() {
  if (!fsRegistered) {
    xmlRegisterFsInputProviders();
    fsRegistered = true;
  }
}

function getValidator(tipo) {
  const file = XSD_FILES[tipo];
  if (!file) throw new Error(`No hay XSD para el tipo "${tipo}"`);
  if (validatorCache.has(tipo)) return validatorCache.get(tipo);
  ensureFsProviders();
  const xsdPath = path.join(XSD_DIR, file);
  const xsdUrl = 'file:///' + xsdPath.replace(/\\/g, '/');
  const xsd = XmlDocument.fromBuffer(readFileSync(xsdPath), { url: xsdUrl });
  const validator = XsdValidator.fromDoc(xsd);
  xsd.dispose();
  validatorCache.set(tipo, validator);
  return validator;
}

function extractErrors(error) {
  if (Array.isArray(error.details) && error.details.length > 0) {
    return error.details
      .map((d) => (d.message || '').trim())
      .filter(Boolean);
  }
  return [error.message];
}

/**
 * Valida un XML contra el XSD v4.4 que corresponde al tipo de comprobante.
 * @param {string} xml
 * @param {string} tipo factura | tiquete | notaCredito | ...
 * @returns {{valid:boolean, errors:string[]}}
 */
export function validateXml(xml, tipo) {
  let doc;
  try {
    doc = XmlDocument.fromString(xml);
    getValidator(tipo).validate(doc);
    return { valid: true, errors: [] };
  } catch (error) {
    return { valid: false, errors: extractErrors(error) };
  } finally {
    if (doc) doc.dispose();
  }
}

export function hasXsd(tipo) {
  return Boolean(XSD_FILES[tipo]);
}
