// Generación y validación de la clave numérica de 50 dígitos de Costa Rica.
// Estructura: país(3) + ddMMyy(6) + cédula emisor(12) + consecutivo(20) + situación(1) + seguridad(8).

import { TIPO_DOC } from './constants.js';

function onlyDigits(value, name) {
  const str = String(value ?? '');
  if (!/^\d+$/.test(str)) {
    throw new Error(`${name} debe contener solo dígitos (recibido: "${str}")`);
  }
  return str;
}

function pad(value, length, name) {
  const str = onlyDigits(value, name);
  if (str.length > length) {
    throw new Error(`${name} no puede superar ${length} dígitos (recibido: "${str}")`);
  }
  return str.padStart(length, '0');
}

function securityCode() {
  return String(Math.floor(Math.random() * 100000000)).padStart(8, '0');
}

function toDateParts(fecha) {
  const d = fecha instanceof Date ? fecha : new Date(fecha);
  if (Number.isNaN(d.getTime())) {
    throw new Error(`fechaEmision inválida: "${fecha}"`);
  }
  // La clave usa la fecha local de Costa Rica (UTC-6).
  const cr = new Date(d.getTime() - 6 * 60 * 60 * 1000);
  const dd = String(cr.getUTCDate()).padStart(2, '0');
  const mm = String(cr.getUTCMonth() + 1).padStart(2, '0');
  const yy = String(cr.getUTCFullYear()).slice(-2);
  return { dd, mm, yy };
}

/**
 * Construye el consecutivo de 20 posiciones: sucursal(3) + terminal(5) + tipoDoc(2) + secuencia(10).
 */
export function generateConsecutivo({ sucursal = '001', terminal = '00001', tipoDocumento, secuencia }) {
  const tipo = TIPO_DOC[tipoDocumento] ?? String(tipoDocumento ?? '');
  if (!/^\d{2}$/.test(tipo)) {
    throw new Error(`tipoDocumento inválido para el consecutivo: "${tipoDocumento}"`);
  }
  const body = pad(sucursal, 3, 'sucursal') + pad(terminal, 5, 'terminal') + tipo + pad(secuencia, 10, 'secuencia');
  if (body.length !== 20) {
    throw new Error(`El consecutivo debe tener 20 dígitos (tiene ${body.length})`);
  }
  return body;
}

/**
 * Genera la clave numérica de 50 dígitos.
 * @param {object} opts
 * @param {Date|string} opts.fechaEmision
 * @param {string|number} opts.cedulaEmisor
 * @param {string} opts.consecutivo  Consecutivo de 20 dígitos.
 * @param {1|2|3} [opts.situacion=1] 1=normal, 2=contingencia, 3=sin internet.
 * @param {string} [opts.codigoSeguridad] 8 dígitos; se genera si se omite.
 */
export function generateClave({ fechaEmision, cedulaEmisor, consecutivo, situacion = 1, codigoSeguridad }) {
  const { dd, mm, yy } = toDateParts(fechaEmision);
  const pais = '506';
  const cedula = pad(cedulaEmisor, 12, 'cedulaEmisor');
  const cons = pad(consecutivo, 20, 'consecutivo');
  const sit = pad(situacion, 1, 'situacion');
  const seg = codigoSeguridad != null ? pad(codigoSeguridad, 8, 'codigoSeguridad') : securityCode();
  const clave = `${pais}${dd}${mm}${yy}${cedula}${cons}${sit}${seg}`;
  if (clave.length !== 50) {
    throw new Error(`La clave generada debe tener 50 dígitos (tiene ${clave.length})`);
  }
  return clave;
}

/**
 * Valida el formato de una clave de 50 dígitos. Devuelve las partes si es válida.
 */
export function parseClave(clave) {
  const str = onlyDigits(clave, 'clave');
  if (str.length !== 50) {
    throw new Error(`La clave debe tener 50 dígitos (tiene ${str.length})`);
  }
  const dia = str.slice(3, 5);
  const mes = str.slice(5, 7);
  const anio = str.slice(7, 9);
  return {
    pais: str.slice(0, 3),
    fecha: `20${anio}-${mes}-${dia}`,
    dia,
    mes,
    anio,
    cedulaEmisor: str.slice(9, 21),
    consecutivo: str.slice(21, 41),
    situacion: str.slice(41, 42),
    codigoSeguridad: str.slice(42, 50),
  };
}

export function isValidClave(clave) {
  try {
    parseClave(clave);
    return String(clave).length === 50 && /^\d{50}$/.test(String(clave));
  } catch {
    return false;
  }
}
