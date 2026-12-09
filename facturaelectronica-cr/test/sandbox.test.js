import test from 'node:test';
import assert from 'node:assert/strict';
import { buildComprobante } from '../src/xml/documents.js';

// Prueba gated: no envía nada a Hacienda. Solo verifica que la configuración
// del ambiente sandbox esté completa cuando se activa explícitamente.
const ready = process.env.CR_SANDBOX === '1';
const required = ['CR_USERNAME', 'CR_PASSWORD', 'CR_CEDULA', 'CR_ACTIVIDAD', 'CR_P12_PATH', 'CR_P12_PIN'];
const missing = required.filter((k) => !process.env[k]);

test('sandbox: configuración completa', { skip: !ready ? 'CR_SANDBOX!=1' : false }, () => {
  assert.deepEqual(missing, [], `Faltan variables: ${missing.join(', ')}`);
});

test('sandbox: ejemplo de factura construible', () => {
  const consecutivo = '00100001010000000001';
  const comp = {
    tipo: 'factura',
    clave: '50609122600310112345600100001010000000001145789439',
    consecutivo,
    fechaEmision: new Date('2026-12-09T10:30:00-06:00'),
    proveedorSistemas: '3101000000',
    codigoActividadEmisor: '620100',
    condicionVenta: '01',
    moneda: 'CRC',
    emisor: {
      nombre: 'MI EMPRESA SA',
      identificacion: { tipo: '02', numero: '3101123456' },
      ubicacion: { provincia: '1', canton: '01', distrito: '01', barrio: 'Barrio Centro', otrasSenas: '100 metros norte' },
      correo: 'emisor@example.com',
    },
    receptor: { nombre: 'CLIENTE', identificacion: { tipo: '01', numero: '112345678' } },
    mediosPago: [{ codigo: '01', monto: 1130 }],
    lineas: [
      {
        codigoCABYS: '1234567890123',
        cantidad: 1,
        unidadMedida: 'Unid',
        detalle: 'Producto de prueba',
        precioUnitario: 1000,
        montoTotal: 1000,
        subTotal: 1000,
        baseImponible: 1000,
        impuesto: { codigo: '01', codigoTarifaIVA: '08', tarifa: 13, monto: 130 },
        impuestoNeto: 130,
        montoTotalLinea: 1130,
      },
    ],
  };
  const built = buildComprobante(comp);
  assert.match(built.xml, /<FacturaElectronica/);
});
