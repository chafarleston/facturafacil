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
  if (typeof telefono === 'string') return rawTag('Telefono', tag('NumTelefono', telefono));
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

/** Fecha/hora en la zona de Costa Rica con offset -06:00. */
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
    tag('NombreComercial', emisor.nombreComercial) +
    buildUbicacion(emisor.ubicacion) +
    buildTelefono(emisor.telefono) +
    tag('CorreoElectronico', emisor.correo ?? emisor.correoElectronico);
  return rawTag('Emisor', inner);
}

export function buildReceptor(receptor) {
  if (!receptor) return '';
  const inner =
    tag('Nombre', receptor.nombre) +
    buildIdentificacion(receptor.identificacion) +
    (receptor.identificacionExtranjero
      ? tag('IdentificacionExtranjero', receptor.identificacionExtranjero)
      : '') +
    tag('NombreComercial', receptor.nombreComercial) +
    buildUbicacion(receptor.ubicacion) +
    buildTelefono(receptor.telefono) +
    tag('CorreoElectronico', receptor.correo ?? receptor.correoElectronico);
  return rawTag('Receptor', inner);
}

function buildDescuentos(descuento) {
  if (!descuento) return '';
  const list = Array.isArray(descuento) ? descuento : [descuento];
  return list
    .map((d) => {
      if (d === null || d === undefined) return '';
      const monto = typeof d === 'object' ? d.monto : d;
      const codigo = typeof d === 'object' ? d.codigo : null;
      return rawTag(
        'Descuento',
        tag('MontoDescuento', money(monto)) + tag('CodigoDescuento', codigo) + tag('DescripcionDescuento', d?.descripcion)
      );
    })
    .join('');
}

function buildImpuesto(impuesto) {
  if (!impuesto) return '';
  const codigo = impuesto.codigo ?? '01';
  const tarifa = impuesto.tarifa ?? 13;
  const monto = impuesto.monto ?? 0;
  const tarifaCodigo = impuesto.codigoTarifaIVA ?? '08';
  return rawTag(
    'Impuesto',
    tag('Codigo', codigo) +
      tag('CodigoTarifaIVA', tarifaCodigo) +
      tag('Tarifa', num(tarifa).toFixed(2)) +
      tag('Monto', money(monto))
  );
}

/**
 * Construye una LineaDetalle y devuelve tambien los montos normalizados
 * para el calculo del resumen.
 */
export function buildLinea(linea, index) {
  if (!linea) throw new Error(`Falta la línea ${index + 1}`);
  const cantidad = num(linea.cantidad, 1);
  const precioUnitario = num(linea.precioUnitario);
  const montoTotal = linea.montoTotal != null ? num(linea.montoTotal) : cantidad * precioUnitario;
  const descuento = linea.descuento != null ? num(Array.isArray(linea.descuento) ? 0 : linea.descuento) : 0;
  const subTotal = linea.subTotal != null ? num(linea.subTotal) : montoTotal - descuento;
  const baseImponible = linea.baseImponible != null ? num(linea.baseImponible) : subTotal;
  const impuestoMonto = linea.impuesto?.monto != null ? num(linea.impuesto.monto) : 0;
  const impuestoNeto = linea.impuestoNeto != null ? num(linea.impuestoNeto) : impuestoMonto;
  const montoTotalLinea = linea.montoTotalLinea != null ? num(linea.montoTotalLinea) : subTotal + impuestoMonto;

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
    tag('BaseImponible', money(baseImponible)) +
    buildImpuesto(linea.impuesto) +
    (linea.impuestoAsumidoEmisorFabrica != null
      ? tag('ImpuestoAsumidoEmisorFabrica', money(linea.impuestoAsumidoEmisorFabrica))
      : '') +
    tag('ImpuestoNeto', money(impuestoNeto)) +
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
        'OtroCargo',
        tag('TipoDocumento', c.tipoDocumento ?? '06') +
          tag('TipoMoneda', c.tipoMoneda) +
          tag('MontoCargo', money(c.monto)) +
          tag('Descripcion', c.descripcion)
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
        tag('TipoMedioPago', m.codigo ?? m.tipoMedioPago) + tag('TotalMedioPago', money(m.monto ?? m.totalMedioPago))
      )
    )
    .join('');
}

export function buildResumen(comprobante, totals) {
  const r = comprobante.resumen ?? {};
  const moneda = comprobante.moneda ?? 'CRC';
  const tipoCambio = comprobante.tipoCambio ?? 1;
  const value = (key, fallback) => (r[key] != null ? num(r[key]) : fallback);

  const totalServGravados = value('totalServGravados', totals.base);
  const totalServExentos = value('totalServExentos', 0);
  const totalServExonerado = value('totalServExonerado', 0);
  const totalMercanciasGravadas = value('totalMercanciasGravadas', totals.base);
  const totalMercanciasExentas = value('totalMercanciasExentas', 0);
  const totalMercExonerada = value('totalMercExonerada', 0);
  const totalGravado = value('totalGravado', totals.base);
  const totalExento = value('totalExento', 0);
  const totalExonerado = value('totalExonerado', 0);
  const totalVenta = value('totalVenta', totals.venta);
  const totalDescuentos = value('totalDescuentos', totals.descuentos);
  const totalVentaNeta = value('totalVentaNeta', totals.ventaNeta);
  const totalImpuesto = value('totalImpuesto', totals.impuesto);
  const totalIVADevuelto = value('totalIVADevuelto', 0);
  const totalOtrosCargos = value('totalOtrosCargos', totals.otrosCargos);
  const totalComprobante = value('totalComprobante', totals.comprobante);

  const inner =
    rawTag('CodigoTipoMoneda', tag('CodigoMoneda', moneda) + tag('TipoCambio', num(tipoCambio).toFixed(5))) +
    tag('TotalServGravados', money(totalServGravados)) +
    tag('TotalServExentos', money(totalServExentos)) +
    tag('TotalServExonerado', money(totalServExonerado)) +
    tag('TotalMercanciasGravadas', money(totalMercanciasGravadas)) +
    tag('TotalMercanciasExentas', money(totalMercanciasExentas)) +
    tag('TotalMercExonerada', money(totalMercExonerada)) +
    tag('TotalGravado', money(totalGravado)) +
    tag('TotalExento', money(totalExento)) +
    tag('TotalExonerado', money(totalExonerado)) +
    tag('TotalVenta', money(totalVenta)) +
    tag('TotalDescuentos', money(totalDescuentos)) +
    tag('TotalVentaNeta', money(totalVentaNeta)) +
    tag('TotalImpuesto', money(totalImpuesto)) +
    tag('TotalIVADevuelto', money(totalIVADevuelto)) +
    tag('TotalOtrosCargos', money(totalOtrosCargos)) +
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
        tag('TipoDoc', ref.tipoDoc ?? ref.tipoDocumento) +
          tag('Numero', ref.numero) +
          tag('FechaEmision', ref.fechaEmision ? crDate(ref.fechaEmision) : '') +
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
