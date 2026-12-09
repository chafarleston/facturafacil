import test from 'node:test';
import assert from 'node:assert/strict';
import { generateClave, generateConsecutivo, parseClave, isValidClave } from '../src/clave.js';

test('generateConsecutivo arma 20 dígitos con sucursal, terminal, tipo y secuencia', () => {
  const cons = generateConsecutivo({ sucursal: '001', terminal: '00001', tipoDocumento: 'factura', secuencia: 7 });
  assert.equal(cons, '00100001010000000007');
  assert.equal(cons.length, 20);
});

test('generateClave genera 50 dígitos con el país 506', () => {
  const consecutivo = generateConsecutivo({ tipoDocumento: 'factura', secuencia: 1 });
  const fecha = new Date('2026-12-09T12:00:00-06:00');
  const clave = generateClave({
    fechaEmision: fecha,
    cedulaEmisor: '3101123456',
    consecutivo,
  });
  assert.equal(clave.length, 50);
  assert.ok(clave.startsWith('506'));
  assert.match(clave, /^\d{50}$/);
});

test('parseClave reconstruye las partes', () => {
  const consecutivo = generateConsecutivo({ tipoDocumento: 'factura', secuencia: 1 });
  const clave = generateClave({
    fechaEmision: new Date('2026-12-09T12:00:00-06:00'),
    cedulaEmisor: '3101123456',
    consecutivo,
    codigoSeguridad: '12345678',
  });
  const partes = parseClave(clave);
  assert.equal(partes.pais, '506');
  assert.equal(partes.cedulaEmisor, '003101123456');
  assert.equal(partes.consecutivo, consecutivo);
  assert.equal(partes.codigoSeguridad, '12345678');
});

test('isValidClave rechaza longitudes incorrectas', () => {
  assert.equal(isValidClave('123'), false);
  const consecutivo = generateConsecutivo({ tipoDocumento: 'tiquete', secuencia: 1 });
  const clave = generateClave({ fechaEmision: new Date(), cedulaEmisor: '1', consecutivo });
  assert.equal(isValidClave(clave), true);
});
