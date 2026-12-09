// Utilidades comunes para construir el XML de comprobantes electronicos v4.4.

export function esc(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&apos;');
}

export function num(value, fallback = 0) {
  if (value === null || value === undefined || value === '') return fallback;
  const n = Number(value);
  if (Number.isNaN(n)) throw new Error(`Valor numérico inválido: "${value}"`);
  return n;
}

export const money = (value) => num(value).toFixed(5);
export const price = (value) => num(value).toFixed(5);
export const qty = (value) => num(value).toFixed(3);

export function tag(name, value) {
  if (value === null || value === undefined || value === '') return '';
  return `<${name}>${esc(value)}</${name}>`;
}

export function rawTag(name, inner) {
  if (inner === null || inner === undefined || inner === '') return '';
  return `<${name}>${inner}</${name}>`;
}

export function buildIdentificacion(id) {
  if (!id) return '';
  const tipo = id.tipo ?? id.tipoIdentificacion;
  const numero = id.numero ?? id.numeroIdentificacion;
  if (!tipo || !numero) return '';
  return rawTag('Identificacion', tag('Tipo', tipo) + tag('Numero', numero));
}

export function buildUbicacion(ubicacion) {
  if (!ubicacion) return '';
  const inner =
    tag('Provincia', ubicacion.provincia) +
    tag('Canton', ubicacion.canton) +
    tag('Distrito', ubicacion.distrito) +
    tag('Barrio', ubicacion.barrio) +
    tag('OtrasSenas', ubicacion.otrasSenas);
  return rawTag('Ubicacion', inner);
}

export function buildTelefono(telefono) {
  if (!telefono) return '';
  if (typeof telefono === 'string') {
    return rawTag('Telefono', tag('CodigoPais', '506') + tag('NumTelefono', telefono));
  }
  const inner = tag('CodigoPais', telefono.codigoPais ?? '506') + tag('NumTelefono', telefono.numero ?? telefono.numTelefono);
  return rawTag('Telefono', inner);
}

function localDateParts(fecha) {
  const d = fecha instanceof Date ? fecha : new Date(fecha);
  if (Number.isNaN(d.getTime())) throw new Error(`Fecha inválida: "${fecha}"`);
  const cr = new Date(d.getTime() - 6 * 60 * 60 * 1000);
  const yyyy = cr.getUTCFullYear();
  const mm = String(cr.getUTCMonth() + 1).padStart(2, '0');
  const dd = String(cr.getUTCDate()).padStart(2, '0');
  const hh = String(cr.getUTCHours()).padStart(2, '0');
  const mi = String(cr.getUTCMinutes()).padStart(2, '0');
  const ss = String(cr.getUTCSeconds()).padStart(2, '0');
  return { yyyy, mm, dd, hh, mi, ss };
}

/** Fecha/hora en la zona de Costa Rica con offset -06:00 (xs:dateTime). */
export function crDateTime(fecha) {
  const p = localDateParts(fecha);
  return `${p.yyyy}-${p.mm}-${p.dd}T${p.hh}:${p.mi}:${p.ss}-06:00`;
}

/** Fecha/hora para el payload de la API (offset sin dos puntos: -0600). */
export function crDateTimeBasic(fecha) {
  const p = localDateParts(fecha);
  return `${p.yyyy}-${p.mm}-${p.dd}T${p.hh}:${p.mi}:${p.ss}-0600`;
}

/** Fecha de Costa Rica (solo fecha). */
export function crDate(fecha) {
  const p = localDateParts(fecha);
  return `${p.yyyy}-${p.mm}-${p.dd}`;
}

export function buildEmisor(emisor) {
  if (!emisor) throw new Error('Falta el bloque emisor');
  const inner =
    tag('Nombre', emisor.nombre) +
    buildIdentificacion(emisor.identificacion) +
    tag('Registrofiscal8707', emisor.registrofiscal8707) +
    tag('NombreComercial', emisor.nombreComercial) +
    buildUbicacion(emisor.ubicacion) +
    buildTelefono(emisor.telefono) +
    tag('CorreoElectronico', emisor.correo ?? emisor.correoElectronico);
  return rawTag('Emisor', inner);
}

export function buildReceptor(receptor) {
  if (!receptor) return '';
  const id =
    receptor.identificacion ??
    (receptor.identificacionExtranjero
      ? { tipo: '05', numero: receptor.identificacionExtranjero }
      : undefined);
  const inner =
    tag('Nombre', receptor.nombre) +
    buildIdentificacion(id) +
    tag('NombreComercial', receptor.nombreComercial) +
    buildUbicacion(receptor.ubicacion) +
    tag('OtrasSenasExtranjero', receptor.otrasSenasExtranjero) +
    buildTelefono(receptor.telefono) +
    tag('CorreoElectronico', receptor.correo ?? receptor.correoElectronico);
  return rawTag('Receptor', inner);
}

function descuentoTotal(descuento) {
  if (!descuento) return 0;
  const list = Array.isArray(descuento) ? descuento : [descuento];
  return list.reduce((acc, d) => {
    if (d === null || d === undefined) return acc;
    return acc + (typeof d === 'object' ? num(d.monto) : num(d));
  }, 0);
}

function buildDescuentos(descuento) {
  if (descuento === null || descuento === undefined || descuento === 0) return '';
  const list = Array.isArray(descuento) ? descuento : [descuento];
  return list
    .map((d) => {
      if (d === null || d === undefined) return '';
      const isObj = typeof d === 'object';
      const monto = isObj ? d.monto : d;
      if (!monto) return '';
      const codigo = (isObj ? d.codigo : null) ?? '99';
      const naturaleza = (isObj ? d.descripcion ?? d.naturaleza : null) ?? 'Descuento aplicado';
      return rawTag(
        'Descuento',
        tag('MontoDescuento', money(monto)) +
          tag('CodigoDescuento', codigo) +
          tag('CodigoDescuentoOTRO', codigo === '99' ? naturaleza : '') +
          tag('NaturalezaDescuento', naturaleza)
      );
    })
    .join('');
}

function buildImpuesto(impuesto) {
  if (!impuesto) {
    return rawTag('Impuesto', tag('Codigo', '01') + tag('Monto', money(0)));
  }
  const codigo = impuesto.codigo ?? '01';
  const monto = impuesto.monto ?? 0;
  return rawTag(
    'Impuesto',
    tag('Codigo', codigo) +
      tag('CodigoImpuestoOTRO', codigo === '99' ? impuesto.descripcion : '') +
      tag('CodigoTarifaIVA', impuesto.codigoTarifaIVA) +
      (impuesto.tarifa != null ? tag('Tarifa', num(impuesto.tarifa).toFixed(2)) : '') +
      tag('Monto', money(monto))
  );
}

/** Alias exportado para construir un nodo Impuesto en estructuras propias (ej. REP). */
export function buildImpuestoLinea(impuesto) {
  return buildImpuesto(impuesto);
}

/**
 * Construye una LineaDetalle y devuelve los montos normalizados para el resumen.
 * `opts.includeImpuestoAsumido` permite variantes como FEC/FEE que no lo usan.
 */
export function buildLinea(linea, index, opts = {}) {
  const includeImpuestoAsumido = opts.includeImpuestoAsumido !== false;
  const includeBaseImponible = opts.includeBaseImponible !== false;
  const includeImpuestoNeto = opts.includeImpuestoNeto !== false;
  if (!linea) throw new Error(`Falta la línea ${index + 1}`);
  const cantidad = num(linea.cantidad, 1);
  const precioUnitario = num(linea.precioUnitario);
  const montoTotal = linea.montoTotal != null ? num(linea.montoTotal) : cantidad * precioUnitario;
  const descuento = descuentoTotal(linea.descuento);
  const subTotal = linea.subTotal != null ? num(linea.subTotal) : montoTotal - descuento;
  const baseImponible = linea.baseImponible != null ? num(linea.baseImponible) : subTotal;
  const impuestoMonto = linea.impuesto?.monto != null ? num(linea.impuesto.monto) : 0;
  const impuestoAsumido = linea.impuestoAsumidoEmisorFabrica != null ? num(linea.impuestoAsumidoEmisorFabrica) : 0;
  const impuestoNeto = linea.impuestoNeto != null ? num(linea.impuestoNeto) : impuestoMonto - impuestoAsumido;
  const montoTotalLinea = linea.montoTotalLinea != null ? num(linea.montoTotalLinea) : subTotal + impuestoNeto;

  const inner =
    tag('NumeroLinea', linea.numeroLinea ?? index + 1) +
    tag('CodigoCABYS', linea.codigoCABYS) +
    tag('Cantidad', qty(cantidad)) +
    tag('UnidadMedida', linea.unidadMedida ?? 'Unid') +
    tag('UnidadMedidaComercial', linea.unidadMedidaComercial) +
    tag('Detalle', linea.detalle ?? linea.descripcion) +
    tag('PrecioUnitario', price(precioUnitario)) +
    tag('MontoTotal', money(montoTotal)) +
    buildDescuentos(linea.descuento) +
    tag('SubTotal', money(subTotal)) +
    (includeBaseImponible ? tag('BaseImponible', money(baseImponible)) : '') +
    buildImpuesto(linea.impuesto) +
    (includeImpuestoAsumido ? tag('ImpuestoAsumidoEmisorFabrica', money(impuestoAsumido)) : '') +
    (includeImpuestoNeto ? tag('ImpuestoNeto', money(impuestoNeto)) : '') +
    tag('MontoTotalLinea', money(montoTotalLinea));

  return {
    xml: rawTag('LineaDetalle', inner),
    cantidad,
    precioUnitario,
    montoTotal,
    descuento,
    subTotal,
    baseImponible,
    impuestoMonto,
  };
}

export function buildOtrosCargos(otrosCargos) {
  if (!otrosCargos) return '';
  const list = Array.isArray(otrosCargos) ? otrosCargos : [otrosCargos];
  return list
    .map((c) =>
      rawTag(
        'OtrosCargos',
        tag('TipoDocumentoOC', c.tipoDocumento ?? c.tipoDocumentoOC ?? '06') +
          tag('Detalle', c.detalle ?? c.descripcion) +
          (c.porcentaje != null ? tag('PorcentajeOC', num(c.porcentaje).toFixed(5)) : '') +
          tag('MontoCargo', money(c.monto))
      )
    )
    .join('');
}

export function buildMediosPago(mediosPago) {
  if (!mediosPago) return '';
  const list = Array.isArray(mediosPago) ? mediosPago : [mediosPago];
  return list
    .map((m) =>
      rawTag(
        'MedioPago',
        tag('TipoMedioPago', m.codigo ?? m.tipoMedioPago) +
          tag('MedioPagoOtros', (m.codigo ?? m.tipoMedioPago) === '99' ? m.descripcion : '') +
          tag('TotalMedioPago', money(m.monto ?? m.totalMedioPago))
      )
    )
    .join('');
}

export function buildResumen(comprobante, totals, opts = {}) {
  const includeIVADevuelto = opts.includeIVADevuelto !== false;
  const includeExonerado = opts.includeExonerado !== false;
  const r = comprobante.resumen ?? {};
  const moneda = comprobante.moneda ?? 'CRC';
  const tipoCambio = comprobante.tipoCambio ?? 1;
  const value = (key, fallback) => (r[key] != null ? num(r[key]) : fallback);

  const totalServGravados = value('totalServGravados', totals.base);
  const totalServExentos = value('totalServExentos', 0);
  const totalServExonerado = value('totalServExonerado', 0);
  const totalServNoSujeto = r.totalServNoSujeto != null ? num(r.totalServNoSujeto) : null;
  const totalMercanciasGravadas = value('totalMercanciasGravadas', totals.base);
  const totalMercanciasExentas = value('totalMercanciasExentas', 0);
  const totalMercExonerada = value('totalMercExonerada', 0);
  const totalMercNoSujeta = r.totalMercNoSujeta != null ? num(r.totalMercNoSujeta) : null;
  const totalGravado = value('totalGravado', totals.base);
  const totalExento = value('totalExento', 0);
  const totalExonerado = value('totalExonerado', 0);
  const totalNoSujeto = r.totalNoSujeto != null ? num(r.totalNoSujeto) : null;
  const totalVenta = value('totalVenta', totals.venta);
  const totalDescuentos = value('totalDescuentos', totals.descuentos);
  const totalVentaNeta = value('totalVentaNeta', totals.ventaNeta);
  const totalImpuesto = value('totalImpuesto', totals.impuesto);
  const totalImpAsumEmisorFabrica = r.totalImpAsumEmisorFabrica != null ? num(r.totalImpAsumEmisorFabrica) : null;
  const totalIVADevuelto = value('totalIVADevuelto', 0);
  const totalOtrosCargos = value('totalOtrosCargos', totals.otrosCargos);
  const totalComprobante = value('totalComprobante', totals.comprobante);

  const inner =
    rawTag('CodigoTipoMoneda', tag('CodigoMoneda', moneda) + tag('TipoCambio', num(tipoCambio).toFixed(5))) +
    tag('TotalServGravados', money(totalServGravados)) +
    tag('TotalServExentos', money(totalServExentos)) +
    (includeExonerado ? tag('TotalServExonerado', money(totalServExonerado)) : '') +
    (totalServNoSujeto != null ? tag('TotalServNoSujeto', money(totalServNoSujeto)) : '') +
    tag('TotalMercanciasGravadas', money(totalMercanciasGravadas)) +
    tag('TotalMercanciasExentas', money(totalMercanciasExentas)) +
    (includeExonerado ? tag('TotalMercExonerada', money(totalMercExonerada)) : '') +
    (totalMercNoSujeta != null ? tag('TotalMercNoSujeta', money(totalMercNoSujeta)) : '') +
    tag('TotalGravado', money(totalGravado)) +
    tag('TotalExento', money(totalExento)) +
    (includeExonerado ? tag('TotalExonerado', money(totalExonerado)) : '') +
    (totalNoSujeto != null ? tag('TotalNoSujeto', money(totalNoSujeto)) : '') +
    tag('TotalVenta', money(totalVenta)) +
    tag('TotalDescuentos', money(totalDescuentos)) +
    tag('TotalVentaNeta', money(totalVentaNeta)) +
    tag('TotalImpuesto', money(totalImpuesto)) +
    (totalImpAsumEmisorFabrica != null ? tag('TotalImpAsumEmisorFabrica', money(totalImpAsumEmisorFabrica)) : '') +
    (includeIVADevuelto ? tag('TotalIVADevuelto', money(totalIVADevuelto)) : '') +
    tag('TotalOtrosCargos', money(totalOtrosCargos)) +
    buildMediosPago(comprobante.mediosPago) +
    tag('TotalComprobante', money(totalComprobante));

  return rawTag('ResumenFactura', inner);
}

export function buildReferencias(referencias) {
  if (!referencias) return '';
  const list = Array.isArray(referencias) ? referencias : [referencias];
  return list
    .map((ref) =>
      rawTag(
        'InformacionReferencia',
        tag('TipoDocIR', ref.tipoDoc ?? ref.tipoDocumento) +
          tag('Numero', ref.numero) +
          tag('FechaEmisionIR', ref.fechaEmision ? crDateTime(ref.fechaEmision) : '') +
          tag('Codigo', ref.codigo) +
          tag('Razon', ref.razon)
      )
    )
    .join('');
}

export function computeTotals(lineasNormalizadas, otrosCargos) {
  let venta = 0;
  let descuentos = 0;
  let base = 0;
  let impuesto = 0;
  for (const l of lineasNormalizadas) {
    venta += l.montoTotal;
    descuentos += l.descuento;
    base += l.baseImponible;
    impuesto += l.impuestoMonto;
  }
  const otros = (Array.isArray(otrosCargos) ? otrosCargos : otrosCargos ? [otrosCargos] : []).reduce(
    (acc, c) => acc + num(c.monto),
    0
  );
  const ventaNeta = venta - descuentos;
  return {
    venta,
    descuentos,
    base,
    impuesto,
    otrosCargos: otros,
    ventaNeta,
    comprobante: ventaNeta + impuesto + otros,
  };
}
