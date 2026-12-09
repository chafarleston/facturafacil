// Orquestador de alto nivel: construir, firmar y enviar comprobantes a Hacienda.

import { buildComprobante } from './xml/documents.js';
import { crDateTimeBasic } from './xml/common.js';
import { loadP12, signXml, verifyXml } from './sign/xades.js';
import { buildRecepcionPayload, HaciendaClient } from './hacienda/client.js';

/**
 * Resuelve certificado y llave desde un .p12 o desde PEM directo.
 * @param {{p12?:Buffer|Uint8Array, pin?:string, certPem?:string, keyPem?:string}} opts
 */
export function resolverCertificado(opts = {}) {
  if (opts.certPem && opts.keyPem) return { certPem: opts.certPem, keyPem: opts.keyPem };
  if (opts.p12) {
    if (!opts.pin) throw new Error('El certificado .p12 requiere "pin"');
    return loadP12(opts.p12, opts.pin);
  }
  throw new Error('Debe proporcionar { p12, pin } o { certPem, keyPem }');
}

/**
 * Construye y firma un comprobante, sin enviarlo.
 * @param {object} comprobante
 * @param {object} certOpts { p12, pin } o { certPem, keyPem }, más policy/signerRole/signingTime.
 * @returns {{tipo:string, clave:string, xml:string, xmlFirmado:string}}
 */
export function preparar(comprobante, certOpts = {}) {
  const { certPem, keyPem } = resolverCertificado(certOpts);
  const built = buildComprobante(comprobante);
  const xmlFirmado = signXml(built.xml, {
    certPem,
    keyPem,
    policy: certOpts.policy,
    signerRole: certOpts.signerRole,
    signingTime: certOpts.signingTime ?? comprobante.fechaEmision,
  });
  return {
    tipo: built.tipo,
    clave: comprobante.clave,
    xml: built.xml,
    xmlFirmado,
  };
}

/**
 * Construye, firma y envía un comprobante usando un HaciendaClient.
 */
export async function emitir(comprobante, client, certOpts = {}) {
  const prepared = preparar(comprobante, certOpts);
  const payload = buildRecepcionPayload({
    clave: comprobante.clave,
    fecha: crDateTimeBasic(comprobante.fechaEmision),
    emisor: comprobante.emisor,
    receptor: comprobante.receptor,
    comprobanteXml: Buffer.from(prepared.xmlFirmado, 'utf8').toString('base64'),
    consecutivoReceptor: comprobante.consecutivoReceptor,
    callbackUrl: comprobante.callbackUrl,
  });
  const respuesta = await client.enviarComprobante(payload);
  return { ...prepared, payload, respuesta };
}

export { buildComprobante, signXml, verifyXml, loadP12, HaciendaClient, buildRecepcionPayload };
