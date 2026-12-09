// Constructores de XML para los comprobantes electronicos v4.4 de Costa Rica.

import { NS, ROOT } from '../constants.js';
import {
  buildEmisor,
  buildReceptor,
  buildLinea,
  buildMediosPago,
  buildOtrosCargos,
  buildResumen,
  buildReferencias,
  computeTotals,
  crDate,
  esc,
  rawTag,
  tag,
} from './common.js';

function detalleServicio(lineas) {
  if (!Array.isArray(lineas) || lineas.length === 0) {
    throw new Error('El comprobante debe incluir al menos una línea en "lineas"');
  }
  const built = lineas.map((l, i) => buildLinea(l, i));
  return {
    built,
    xml: rawTag('DetalleServicio', built.map((b) => b.xml).join('')),
  };
}

function otros(c) {
  if (!c.otros) return '';
  const list = Array.isArray(c.otros) ? c.otros : [c.otros];
  const inner = list
    .map((o) => {
      if (typeof o === 'string') return `<OtroTexto>${esc(o)}</OtroTexto>`;
      const codigo = o.codigo ? ` codigo="${esc(o.codigo)}"` : '';
      return `<OtroTexto${codigo}>${esc(o.texto)}</OtroTexto>`;
    })
    .join('');
  return rawTag('Otros', inner);
}

function encabezado(c) {
  if (!c.clave) throw new Error('Falta "clave" (50 dígitos)');
  return (
    tag('Clave', c.clave) +
    tag('ProveedorSistemas', c.proveedorSistemas) +
    tag('CodigoActividadEmisor', c.codigoActividadEmisor) +
    tag('CodigoActividadReceptor', c.codigoActividadReceptor) +
    tag('NumeroConsecutivo', c.consecutivo) +
    tag('FechaEmision', crDate(c.fechaEmision))
  );
}

function condicionVenta(c) {
  return (
    tag('CondicionVenta', c.condicionVenta ?? '01') +
    (c.plazoCredito != null ? tag('PlazoCredito', c.plazoCredito) : '') +
    buildMediosPago(c.mediosPago)
  );
}

function buildFacturaLike(c) {
  const detalle = detalleServicio(c.lineas);
  const totals = computeTotals(detalle.built, c.otrosCargos);
  const body =
    encabezado(c) +
    buildEmisor(c.emisor) +
    buildReceptor(c.receptor) +
    condicionVenta(c) +
    detalle.xml +
    buildOtrosCargos(c.otrosCargos) +
    buildResumen(c, totals) +
    buildReferencias(c.referencias) +
    otros(c);
  return body;
}

function buildNota(c) {
  if (!c.referencias || (Array.isArray(c.referencias) && c.referencias.length === 0)) {
    throw new Error('Las notas de crédito/débito requieren "referencias" al comprobante original');
  }
  const detalle = detalleServicio(c.lineas);
  const totals = computeTotals(detalle.built, c.otrosCargos);
  const body =
    encabezado(c) +
    buildEmisor(c.emisor) +
    buildReceptor(c.receptor) +
    condicionVenta(c) +
    detalle.xml +
    buildOtrosCargos(c.otrosCargos) +
    buildResumen(c, totals) +
    buildReferencias(c.referencias) +
    otros(c);
  return body;
}

function buildMensajeReceptor(c) {
  if (!c.clave) throw new Error('Falta "clave" del comprobante recibido');
  const inner =
    tag('Clave', c.clave) +
    tag('NumeroCedulaEmisor', c.numeroCedulaEmisor ?? c.cedulaEmisor) +
    tag('FechaEmisionDoc', crDate(c.fechaEmisionDoc ?? c.fechaEmision)) +
    tag('Mensaje', c.mensaje ?? '1') +
    tag('DetalleMensaje', c.detalleMensaje) +
    tag('MontoTotalImpuesto', c.montoTotalImpuesto != null ? Number(c.montoTotalImpuesto).toFixed(5) : '') +
    tag('TotalFactura', c.totalFactura != null ? Number(c.totalFactura).toFixed(5) : '') +
    tag('NumeroCedulaReceptor', c.numeroCedulaReceptor ?? c.cedulaReceptor) +
    tag('NumeroConsecutivoReceptor', c.consecutivoReceptor ?? c.consecutivo);
  return inner;
}

/**
 * Construye el XML (sin firma) de un comprobante.
 * @param {object} c Objeto comprobante. `c.tipo` define el documento.
 * @returns {{tipo:string, root:string, namespace:string, xml:string}}
 */
export function buildComprobante(c) {
  if (!c || typeof c !== 'object') throw new Error('Se esperaba un objeto comprobante');
  const tipo = c.tipo ?? 'factura';
  let root;
  let namespace;
  let body;

  switch (tipo) {
    case 'factura':
      root = ROOT.factura;
      namespace = NS.factura;
      body = buildFacturaLike(c);
      break;
    case 'tiquete':
      root = ROOT.tiquete;
      namespace = NS.tiquete;
      body = (() => {
        const detalle = detalleServicio(c.lineas);
        const totals = computeTotals(detalle.built, c.otrosCargos);
        return (
          encabezado(c) +
          buildEmisor(c.emisor) +
          condicionVenta(c) +
          detalle.xml +
          buildOtrosCargos(c.otrosCargos) +
          buildResumen(c, totals) +
          buildReferencias(c.referencias) +
          otros(c)
        );
      })();
      break;
    case 'notaCredito':
      root = ROOT.notaCredito;
      namespace = NS.notaCredito;
      body = buildNota(c);
      break;
    case 'notaDebito':
      root = ROOT.notaDebito;
      namespace = NS.notaDebito;
      body = buildNota(c);
      break;
    case 'facturaCompra':
      root = ROOT.facturaCompra;
      namespace = NS.facturaCompra;
      body = buildFacturaLike(c);
      break;
    case 'facturaExportacion':
      root = ROOT.facturaExportacion;
      namespace = NS.facturaExportacion;
      body = buildFacturaLike(c);
      break;
    case 'reciboPago':
      root = ROOT.reciboPago;
      namespace = NS.reciboPago;
      body = buildFacturaLike(c);
      break;
    case 'mensajeReceptor':
      root = ROOT.mensajeReceptor;
      namespace = NS.mensajeReceptor;
      body = buildMensajeReceptor(c);
      break;
    default:
      throw new Error(`Tipo de comprobante no soportado: "${tipo}"`);
  }

  const xml = `<?xml version="1.0" encoding="UTF-8"?><${root} xmlns="${namespace}">${body}</${root}>`;
  return { tipo, root, namespace, xml };
}
