// Cliente HTTP para la API de recepción de comprobantes de Hacienda (Costa Rica).

import { ENVIRONMENTS } from '../constants.js';

export class HaciendaError extends Error {
  constructor(message, { status, body, cause } = {}) {
    super(message);
    this.name = 'HaciendaError';
    this.status = status;
    this.body = body;
    if (cause) this.cause = cause;
  }
}

async function fetchWithTimeout(url, options, timeoutMs) {
  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), timeoutMs);
  try {
    return await fetch(url, { ...options, signal: controller.signal });
  } finally {
    clearTimeout(timer);
  }
}

async function readBody(res) {
  const text = await res.text();
  if (!text) return null;
  try {
    return JSON.parse(text);
  } catch {
    return text;
  }
}

export class HaciendaClient {
  /**
   * @param {object} opts
   * @param {'sandbox'|'production'} [opts.environment='sandbox']
   * @param {string} opts.username Usuario de API (ATV/TRIBU-CR).
   * @param {string} opts.password Contraseña de API.
   * @param {string} [opts.clientId] client_id del IdP (api-stag / api-prod).
   * @param {string} [opts.idpUrl]
   * @param {string} [opts.apiBase]
   * @param {number} [opts.timeout=30000]
   */
  constructor(opts = {}) {
    const env = ENVIRONMENTS[opts.environment ?? 'sandbox'];
    if (!env) throw new Error(`Ambiente inválido: "${opts.environment}"`);
    if (!opts.username || !opts.password) {
      throw new Error('HaciendaClient requiere username y password (credenciales de API)');
    }
    this.username = opts.username;
    this.password = opts.password;
    this.clientId = opts.clientId ?? env.clientId;
    this.idpUrl = opts.idpUrl ?? env.idpUrl;
    this.apiBase = (opts.apiBase ?? env.apiBase).replace(/\/+$/, '');
    this.timeout = opts.timeout ?? 30000;
    this.token = null;
    this.tokenExpiresAt = 0;
  }

  async getToken({ force = false } = {}) {
    if (!force && this.token && Date.now() < this.tokenExpiresAt - 30_000) {
      return this.token;
    }
    const form = new URLSearchParams({
      grant_type: 'password',
      client_id: this.clientId,
      username: this.username,
      password: this.password,
    });
    const res = await fetchWithTimeout(
      this.idpUrl,
      {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
          Accept: 'application/json',
        },
        body: form.toString(),
      },
      this.timeout
    );
    const body = await readBody(res);
    if (!res.ok || !body?.access_token) {
      throw new HaciendaError(`No se pudo obtener token de Hacienda (HTTP ${res.status})`, {
        status: res.status,
        body,
      });
    }
    this.token = body.access_token;
    this.tokenExpiresAt = Date.now() + Number(body.expires_in ?? 300) * 1000;
    return this.token;
  }

  async request(method, path, { json, retryOn401 = true } = {}) {
    const token = await this.getToken();
    const res = await fetchWithTimeout(
      `${this.apiBase}${path}`,
      {
        method,
        headers: {
          Authorization: `Bearer ${token}`,
          Accept: 'application/json',
          ...(json ? { 'Content-Type': 'application/json' } : {}),
        },
        ...(json ? { body: JSON.stringify(json) } : {}),
      },
      this.timeout
    );
    if (res.status === 401 && retryOn401) {
      await this.getToken({ force: true });
      return this.request(method, path, { json, retryOn401: false });
    }
    const body = await readBody(res);
    return {
      ok: res.ok,
      status: res.status,
      location: res.headers.get('location'),
      headers: res.headers,
      body,
    };
  }

  /**
   * Envía un comprobante (XML firmado en base64) a Hacienda.
   * @param {object} payload
   */
  async enviarComprobante(payload) {
    if (!payload?.clave || !payload?.comprobanteXml) {
      throw new Error('enviarComprobante requiere clave y comprobanteXml');
    }
    return this.request('POST', '/recepcion', { json: payload });
  }

  /**
   * Consulta el estado de un comprobante por su clave.
   * @param {string} clave
   */
  async consultarEstado(clave) {
    if (!clave) throw new Error('consultarEstado requiere la clave');
    return this.request('GET', `/recepcion/${encodeURIComponent(clave)}`);
  }
}

/**
 * Construye el payload JSON que espera Hacienda a partir de un comprobante.
 */
export function buildRecepcionPayload({ clave, fecha, emisor, receptor, comprobanteXml, consecutivoReceptor, callbackUrl }) {
  const payload = {
    clave,
    fecha,
    emisor: {
      tipoIdentificacion: emisor?.identificacion?.tipo ?? emisor?.tipoIdentificacion,
      numeroIdentificacion: emisor?.identificacion?.numero ?? emisor?.numeroIdentificacion,
    },
    comprobanteXml,
  };
  if (receptor?.identificacion) {
    payload.receptor = {
      tipoIdentificacion: receptor.identificacion.tipo,
      numeroIdentificacion: receptor.identificacion.numero,
    };
  } else if (receptor?.tipoIdentificacion) {
    payload.receptor = {
      tipoIdentificacion: receptor.tipoIdentificacion,
      numeroIdentificacion: receptor.numeroIdentificacion,
    };
  }
  if (consecutivoReceptor) payload.consecutivoReceptor = consecutivoReceptor;
  if (callbackUrl) payload.callbackUrl = callbackUrl;
  return payload;
}
