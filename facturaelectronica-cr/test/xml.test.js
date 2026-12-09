import test from 'node:test';
import assert from 'node:assert/strict';
import { buildComprobante } from '../src/xml/documents.js';
import { generateClave, generateConsecutivo } from '../src/clave.js';

function base() {
  const fechaEmision = new Date('2026-12-09T10:30:00-06:00');
  const consecutivo = generateConsecutivo({ tipoDocumento: 'factura', secuencia: 1 });
  const clave = generateClave({ fechaEmision, cedulaEmisor: '3101123456', consecutivo });
  return {
    tipo: 'factura',
    clave,
    consecutivo,
    fechaEmision,
    proveedorSistemas: '3101000000',
    codigoActividadEmisor: '620100',
    condicionVenta: '01',
    moneda: 'CRC',
    emisor: {
      nombre: 'EMISOR DE PRUEBA SA',
      identificacion: { tipo: '02', numero: '3101123456' },
      ubicacion: { provincia: '1', canton: '01', distrito: '01', barrio: 'Barrio Centro', otrasSenas: '100 metros norte' },
      correo: 'emisor@example.com',
    },
    receptor: {
      nombre: 'CLIENTE DE PRUEBA',
      identificacion: { tipo: '01', numero: '112345678' },
      correo: 'cliente@example.com',
    },
    mediosPago: [{ codigo: '01', monto: 1130 }],
    lineas: [
      {
        codigoCABYS: '1234567890123',
        cantidad: 2,
        unidadMedida: 'Unid',
        detalle: 'Producto de prueba',
        precioUnitario: 500,
        montoTotal: 1000,
        subTotal: 1000,
        baseImponible: 1000,
        impuesto: { codigo: '01', codigoTarifaIVA: '08', tarifa: 13, monto: 130 },
        impuestoNeto: 130,
        montoTotalLinea: 1130,
      },
    ],
  };
}

test('buildComprobante factura genera el XML v4.4 sin firma', () => {
  const { xml, root, namespace, tipo } = buildComprobante(base());
  assert.equal(tipo, 'factura');
  assert.equal(root, 'FacturaElectronica');
  assert.ok(namespace.endsWith('/v4.4/facturaElectronica'));
  assert.match(xml, /<Clave>\d{50}<\/Clave>/);
  assert.match(xml, /<Emisor>/);
  assert.match(xml, /<Receptor>/);
  assert.match(xml, /<DetalleServicio>/);
  assert.match(xml, /<MontoTotalLinea>1130\.00000<\/MontoTotalLinea>/);
  assert.match(xml, /<ResumenFactura>/);
  assert.doesNotMatch(xml, /ds:Signature/);
});

test('buildComprobante tiquete emite Receptor solo si se provee', () => {
  const c = { ...base(), tipo: 'tiquete' };
  const { xml, root } = buildComprobante(c);
  assert.equal(root, 'TiqueteElectronico');
  assert.match(xml, /<Receptor>/);

  const sinReceptor = { ...c };
  delete sinReceptor.receptor;
  const sin = buildComprobante(sinReceptor);
  assert.doesNotMatch(sin.xml, /<Receptor>/);
});

test('buildComprobante notaCredito exige referencias', () => {
  const c = { ...base(), tipo: 'notaCredito', referencias: [] };
  assert.throws(() => buildComprobante(c), /referencias/);
});

test('buildComprobante acepta descuento como objeto sin romper', () => {
  const c = base();
  c.lineas[0].descuento = { monto: 100, codigo: '01', descripcion: 'Promocion' };
  c.lineas[0].subTotal = 900;
  const { xml } = buildComprobante(c);
  assert.match(xml, /<Descuento>/);
  assert.match(xml, /<MontoDescuento>100\.00000<\/MontoDescuento>/);
  assert.match(xml, /<SubTotal>900\.00000<\/SubTotal>/);
});

test('buildComprobante mensajeReceptor', () => {
  const mr = {
    tipo: 'mensajeReceptor',
    clave: base().clave,
    numeroCedulaEmisor: '3101123456',
    fechaEmisionDoc: new Date('2026-12-09T10:30:00-06:00'),
    mensaje: '1',
    montoTotalImpuesto: 130,
    totalFactura: 1130,
    numeroCedulaReceptor: '112345678',
    consecutivoReceptor: generateConsecutivo({ tipoDocumento: 'mensajeReceptor', secuencia: 1 }),
  };
  const { xml, root } = buildComprobante(mr);
  assert.equal(root, 'MensajeReceptor');
  assert.match(xml, /<Mensaje>1<\/Mensaje>/);
  assert.match(xml, /<TotalFactura>1130\.00000<\/TotalFactura>/);
});
