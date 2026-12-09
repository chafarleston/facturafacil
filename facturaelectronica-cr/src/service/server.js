// Microservicio HTTP para facturación electrónica de Costa Rica (Hacienda v4.4).
// Laravel (u otro cliente) envía JSON y recibe XML/firmas/estados.
// Equivalente al rol que cumple Greenter dentro de facturafacil, pero como servicio Node.

import 'dotenv/config';
import express from 'express';
import { readFileSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import { generateClave, generateConsecutivo, isValidClave } from '../clave.js';
import { buildComprobante } from '../xml/documents.js';
import { crDateTimeBasic } from '../xml/common.js';
import { emitir, loadP12, preparar, validateXml, verifyXml } from '../facturacion.js';
import { buildRecepcionPayload, HaciendaClient } from '../hacienda/client.js';

const PORT = Number(process.env.CR_PORT ?? process.env.PORT ?? 9200);
const API_KEY = process.env.CR_API_KEY || null;

let defaultCert = null;
function getDefaultCert() {
  if (defaultCert) return defaultCert;
  const path = process.env.CR_P12_PATH;
  const pin = process.env.CR_P12_PIN;
  if (!path || !pin) return null;
  defaultCert = loadP12(readFileSync(path), pin);
  return defaultCert;
}

function certFromRequest(req) {
  const cert = req.body?.certificado;
  if (cert?.certPem && cert?.keyPem) return { certPem: cert.certPem, keyPem: cert.keyPem };
  if (cert?.p12Base64 && cert?.pin) {
    return loadP12(Buffer.from(cert.p12Base64, 'base64'), cert.pin);
  }
  const fallback = getDefaultCert();
  if (fallback) return fallback;
  throw new Error('No hay certificado: envíe "certificado" o configure CR_P12_PATH y CR_P12_PIN');
}

function haciendaFromRequest(req) {
  const h = req.body?.hacienda ?? {};
  return new HaciendaClient({
    environment: h.environment ?? process.env.CR_ENV ?? 'sandbox',
    username: h.username ?? process.env.CR_USERNAME,
    password: h.password ?? process.env.CR_PASSWORD,
    clientId: h.clientId ?? process.env.CR_CLIENT_ID,
    apiBase: h.apiBase ?? process.env.CR_API_BASE,
    idpUrl: h.idpUrl ?? process.env.CR_IDP_URL,
  });
}

function summarize(respuesta) {
  return {
    ok: respuesta.ok,
    status: respuesta.status,
    location: respuesta.location,
    body: respuesta.body,
  };
}

export function createApp() {
  const app = express();
  app.use(express.json({ limit: '15mb' }));

  app.use((req, res, next) => {
    if (API_KEY && req.headers['x-api-key'] !== API_KEY) {
      return res.status(401).json({ ok: false, error: 'No autorizado' });
    }
    next();
  });

  app.get('/health', (_req, res) => {
    res.json({ ok: true, service: 'facturaelectronica-cr', version: '0.1.0' });
  });

  app.post('/clave', (req, res) => {
    try {
      const b = req.body ?? {};
      const consecutivo =
        b.consecutivo ??
        generateConsecutivo({
          sucursal: b.sucursal,
          terminal: b.terminal,
          tipoDocumento: b.tipoDocumento,
          secuencia: b.secuencia,
        });
      const clave = generateClave({
        fechaEmision: b.fechaEmision ?? new Date(),
        cedulaEmisor: b.cedulaEmisor,
        consecutivo,
        situacion: b.situacion,
        codigoSeguridad: b.codigoSeguridad,
      });
      res.json({ ok: true, clave, consecutivo });
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message });
    }
  });

  app.post('/comprobante/preview', (req, res) => {
    try {
      const built = buildComprobante(req.body?.comprobante);
      res.json({ ok: true, tipo: built.tipo, root: built.root, xml: built.xml });
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message });
    }
  });

  app.post('/comprobante/firmar', (req, res) => {
    try {
      const comprobante = req.body?.comprobante;
      if (!comprobante?.clave || !isValidClave(comprobante.clave)) {
        throw new Error('La "clave" del comprobante debe tener 50 dígitos');
      }
      const result = preparar(comprobante, certFromRequest(req));
      const response = { ok: true, clave: result.clave, tipo: result.tipo, xml: result.xml, xmlFirmado: result.xmlFirmado };
      if (req.body?.validar) {
        response.validacion = validateXml(result.xmlFirmado, result.tipo);
        if (!response.validacion.valid) {
          response.ok = false;
          response.error = 'XML inválido: ' + response.validacion.errors.join(' | ');
        }
      }
      res.status(response.ok ? 200 : 422).json(response);
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message, validacion: e.validation });
    }
  });

  app.post('/comprobante/validar', (req, res) => {
    try {
      const { xmlFirmado, tipo } = req.body ?? {};
      if (!xmlFirmado) throw new Error('Falta "xmlFirmado"');
      if (!tipo) throw new Error('Falta "tipo"');
      const validacion = validateXml(xmlFirmado, tipo);
      res.status(validacion.valid ? 200 : 422).json({ ok: validacion.valid, validacion });
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message });
    }
  });

  app.post('/comprobante/verificar', (req, res) => {
    try {
      const { xmlFirmado } = req.body ?? {};
      if (!xmlFirmado) throw new Error('Falta "xmlFirmado"');
      res.json({ ok: true, valida: verifyXml(xmlFirmado) });
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message });
    }
  });

  app.post('/comprobante/enviar', async (req, res) => {
    try {
      const comprobante = req.body?.comprobante;
      if (!comprobante?.clave || !isValidClave(comprobante.clave)) {
        throw new Error('La "clave" del comprobante debe tener 50 dígitos');
      }
      const client = haciendaFromRequest(req);
      const certOpts = { ...certFromRequest(req), validate: Boolean(req.body?.validar) };
      const result = await emitir(comprobante, client, certOpts);
      res.json({
        ok: result.respuesta.ok,
        clave: result.clave,
        tipo: result.tipo,
        validacion: result.validacion,
        xmlFirmado: result.xmlFirmado,
        payload: result.payload,
        respuesta: summarize(result.respuesta),
      });
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message });
    }
  });

  app.post('/comprobante/estado', async (req, res) => {
    try {
      const clave = req.body?.clave;
      if (!clave || !isValidClave(clave)) throw new Error('La "clave" debe tener 50 dígitos');
      const client = haciendaFromRequest(req);
      const respuesta = await client.consultarEstado(clave);
      res.json({ ok: respuesta.ok, respuesta: summarize(respuesta) });
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message });
    }
  });

  // Envía un XML ya firmado (útil cuando el cliente ya lo construyó).
  app.post('/comprobante/enviar-xml', async (req, res) => {
    try {
      const { clave, fecha, emisor, receptor, xmlFirmado, consecutivoReceptor, callbackUrl } = req.body ?? {};
      if (!clave || !isValidClave(clave)) throw new Error('La "clave" debe tener 50 dígitos');
      if (!xmlFirmado) throw new Error('Falta "xmlFirmado"');
      const client = haciendaFromRequest(req);
      const payload = buildRecepcionPayload({
        clave,
        fecha: fecha ?? crDateTimeBasic(new Date()),
        emisor,
        receptor,
        comprobanteXml: Buffer.from(xmlFirmado, 'utf8').toString('base64'),
        consecutivoReceptor,
        callbackUrl,
      });
      const respuesta = await client.enviarComprobante(payload);
      res.json({ ok: respuesta.ok, respuesta: summarize(respuesta) });
    } catch (e) {
      res.status(400).json({ ok: false, error: e.message });
    }
  });

  app.use((req, res) => res.status(404).json({ ok: false, error: 'Ruta no encontrada' }));

  return app;
}

const isMain = process.argv[1] && import.meta.url === pathToFileURL(process.argv[1]).href;
if (isMain) {
  createApp().listen(PORT, () => {
    console.log(`facturaelectronica-cr escuchando en http://127.0.0.1:${PORT}`);
  });
}
