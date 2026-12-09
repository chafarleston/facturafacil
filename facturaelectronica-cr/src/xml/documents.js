// Constructores de XML para los comprobantes electronicos v4.4 de Costa Rica.

import { NS, ROOT } from '../constants.js';
import {
  buildEmisor,
  buildReceptor,
  buildIdentificacion,
  buildLinea,
  buildOtrosCargos,
  buildResumen,
  buildReferencias,
  buildMediosPago,
  buildImpuestoLinea,
  computeTotals,
  crDateTime,
  esc,
  money,
  num,
  rawTag,
  tag,
} from './common.js';

function detalleServicio(lineas, lineOpts = {}) {
  if (!Array.isArray(lineas) || lineas.length === 0) {
    throw new Error('El comprobante debe incluir al menos una línea en "lineas"');
  }
  const built = lineas.map((l, i) => buildLinea(l, i, lineOpts));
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

function encabezado(c, { actividadReceptor = true, actividadEmisor = true } = {}) {
  if (!c.clave) throw new Error('Falta "clave" (50 dígitos)');
  return (
    tag('Clave', c.clave) +
    tag('ProveedorSistemas', c.proveedorSistemas) +
    (actividadEmisor ? tag('CodigoActividadEmisor', c.codigoActividadEmisor) : '') +
    (actividadReceptor ? tag('CodigoActividadReceptor', c.codigoActividadReceptor) : '') +
    tag('NumeroConsecutivo', c.consecutivo) +
    tag('FechaEmision', crDateTime(c.fechaEmision))
  );
}

function condicionVenta(c) {
  return (
    tag('CondicionVenta', c.condicionVenta ?? '01') +
    tag('CondicionVentaOtros', c.condicionVentaOtros) +
    (c.plazoCredito != null ? tag('PlazoCredito', c.plazoCredito) : '')
  );
}

function buildFacturaLike(c, opts = {}) {
  const {
    actividadReceptor = true,
    actividadEmisor = true,
    receptorObligatorio = false,
    actividadReceptorObligatoria = false,
    referenciasObligatorias = false,
    lineOpts = {},
    resumenOpts = {},
  } = opts;

  if (receptorObligatorio && !c.receptor) {
    throw new Error('Este tipo de comprobante requiere "receptor"');
  }
  if (actividadReceptorObligatoria && !c.codigoActividadReceptor) {
    throw new Error('Este tipo de comprobante requiere "codigoActividadReceptor"');
  }
  if (referenciasObligatorias && (!c.referencias || (Array.isArray(c.referencias) && c.referencias.length === 0))) {
    throw new Error('Este tipo de comprobante requiere "referencias"');
  }

  const detalle = detalleServicio(c.lineas, lineOpts);
  const totals = computeTotals(detalle.built, c.otrosCargos);
  return (
    encabezado(c, { actividadReceptor, actividadEmisor }) +
    buildEmisor(c.emisor) +
    (c.receptor ? buildReceptor(c.receptor) : '') +
    condicionVenta(c) +
    detalle.xml +
    buildOtrosCargos(c.otrosCargos) +
    buildResumen(c, totals, resumenOpts) +
    buildReferencias(c.referencias) +
    otros(c)
  );
}

function buildNota(c) {
  if (!c.referencias || (Array.isArray(c.referencias) && c.referencias.length === 0)) {
    throw new Error('Las notas de crédito/débito requieren "referencias" al comprobante original');
  }
  const detalle = detalleServicio(c.lineas);
  const totals = computeTotals(detalle.built, c.otrosCargos);
  return (
    encabezado(c) +
    buildEmisor(c.emisor) +
    (c.receptor ? buildReceptor(c.receptor) : '') +
    condicionVenta(c) +
    detalle.xml +
    buildOtrosCargos(c.otrosCargos) +
    buildResumen(c, totals) +
    buildReferencias(c.referencias) +
    otros(c)
  );
}

// El recibo electronico de pago tiene una estructura propia y reducida.
function buildReciboLinea(linea, index) {
  const montoTotal = linea.montoTotal != null ? num(linea.montoTotal) : num(linea.cantidad, 1) * num(linea.precioUnitario);
  const subTotal = linea.subTotal != null ? num(linea.subTotal) : montoTotal;
  const impuestoMonto = linea.impuesto?.monto != null ? num(linea.impuesto.monto) : 0;
  const impuestoNeto = linea.impuestoNeto != null ? num(linea.impuestoNeto) : impuestoMonto;
  const montoTotalLinea = linea.montoTotalLinea != null ? num(linea.montoTotalLinea) : subTotal + impuestoNeto;
  const inner =
    tag('NumeroLinea', linea.numeroLinea ?? index + 1) +
    tag('Detalle', linea.detalle ?? linea.descripcion) +
    tag('MontoTotal', money(montoTotal)) +
    tag('SubTotal', money(subTotal)) +
    buildImpuestoLinea(linea.impuesto) +
    tag('ImpuestoNeto', money(impuestoNeto)) +
    tag('MontoTotalLinea', money(montoTotalLinea));
  return { xml: rawTag('LineaDetalle', inner), montoTotal, subTotal, impuestoMonto };
}

function buildRecibo(c) {
  if (!c.receptor) throw new Error('El recibo electrónico de pago requiere "receptor"');
  if (!c.referencias || (Array.isArray(c.referencias) && c.referencias.length === 0)) {
    throw new Error('El recibo electrónico de pago requiere "referencias"');
  }
  if (!Array.isArray(c.lineas) || c.lineas.length === 0) {
    throw new Error('El recibo electrónico de pago requiere "lineas"');
  }
  const lineas = c.lineas.map((l, i) => buildReciboLinea(l, i));
  const totalVenta = lineas.reduce((a, l) => a + l.montoTotal, 0);
  const totalVentaNeta = lineas.reduce((a, l) => a + l.subTotal, 0);
  const totalImpuesto = lineas.reduce((a, l) => a + l.impuestoMonto, 0);
  const totalComprobante = totalVentaNeta + totalImpuesto;

  const emisorInner =
    tag('Nombre', c.emisor?.nombre) +
    buildIdentificacion(c.emisor?.identificacion) +
    tag('CorreoElectronico', c.emisor?.correo ?? c.emisor?.correoElectronico);
  const receptorInner =
    tag('Nombre', c.receptor.nombre) +
    buildIdentificacion(c.receptor.identificacion) +
    tag('CorreoElectronico', c.receptor.correo ?? c.receptor.correoElectronico);

  const medios = c.mediosPago ?? [{ codigo: '01', monto: totalComprobante }];
  const resumenInner =
    rawTag(
      'CodigoTipoMoneda',
      tag('CodigoMoneda', c.moneda ?? 'CRC') + tag('TipoCambio', num(c.tipoCambio ?? 1).toFixed(5))
    ) +
    tag('TotalVenta', money(totalVenta)) +
    tag('TotalVentaNeta', money(totalVentaNeta)) +
    tag('TotalImpuesto', money(totalImpuesto)) +
    buildMediosPago(medios) +
    tag('TotalComprobante', money(totalComprobante));

  return (
    tag('Clave', c.clave) +
    tag('ProveedorSistemas', c.proveedorSistemas) +
    tag('NumeroConsecutivo', c.consecutivo) +
    tag('FechaEmision', crDateTime(c.fechaEmision)) +
    rawTag('Emisor', emisorInner) +
    rawTag('Receptor', receptorInner) +
    tag('CondicionVenta', ['09', '11'].includes(c.condicionVenta) ? c.condicionVenta : '09') +
    rawTag('DetalleServicio', lineas.map((l) => l.xml).join('')) +
    rawTag('ResumenFactura', resumenInner) +
    buildReferencias(c.referencias)
  );
}

function buildMensajeReceptor(c) {
  if (!c.clave) throw new Error('Falta "clave" del comprobante recibido');
  return (
    tag('Clave', c.clave) +
    tag('NumeroCedulaEmisor', c.numeroCedulaEmisor ?? c.cedulaEmisor) +
    tag('FechaEmisionDoc', crDateTime(c.fechaEmisionDoc ?? c.fechaEmision)) +
    tag('Mensaje', c.mensaje ?? '1') +
    tag('DetalleMensaje', c.detalleMensaje) +
    (c.montoTotalImpuesto != null ? tag('MontoTotalImpuesto', Number(c.montoTotalImpuesto).toFixed(5)) : '') +
    tag('CodigoActividad', c.codigoActividad) +
    (c.condicionImpuesto != null ? tag('CondicionImpuesto', c.condicionImpuesto) : '') +
    (c.montoTotalImpuestoAcreditar != null
      ? tag('MontoTotalImpuestoAcreditar', Number(c.montoTotalImpuestoAcreditar).toFixed(5))
      : '') +
    (c.montoTotalDeGastoAplicable != null
      ? tag('MontoTotalDeGastoAplicable', Number(c.montoTotalDeGastoAplicable).toFixed(5))
      : '') +
    tag('TotalFactura', c.totalFactura != null ? Number(c.totalFactura).toFixed(5) : '') +
    tag('NumeroCedulaReceptor', c.numeroCedulaReceptor ?? c.cedulaReceptor) +
    tag('NumeroConsecutivoReceptor', c.consecutivoReceptor ?? c.consecutivo)
  );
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
      body = buildFacturaLike(c, { actividadReceptor: false });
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
      body = buildFacturaLike(c, {
        receptorObligatorio: true,
        actividadReceptorObligatoria: true,
        referenciasObligatorias: true,
        lineOpts: { includeImpuestoAsumido: false },
        resumenOpts: { includeIVADevuelto: false },
      });
      break;
    case 'facturaExportacion':
      root = ROOT.facturaExportacion;
      namespace = NS.facturaExportacion;
      body = buildFacturaLike(c, {
        actividadReceptor: false,
        lineOpts: { includeBaseImponible: false, includeImpuestoAsumido: false, includeImpuestoNeto: false },
        resumenOpts: { includeExonerado: false, includeIVADevuelto: false },
      });
      break;
    case 'reciboPago':
      root = ROOT.reciboPago;
      namespace = NS.reciboPago;
      body = buildRecibo(c);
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
