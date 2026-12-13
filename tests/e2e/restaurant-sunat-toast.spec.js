import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

const PASSWORD = 'E2eTest123!';
const USER_A = 'e2e.a@example.com';

function seedE2EDatabase() {
    execFileSync('php', ['artisan', 'db:seed', '--class=E2ETestSeeder', '--force'], {
        cwd: process.cwd(),
        stdio: 'inherit',
    });
}

async function login(page, email) {
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', PASSWORD);

    await Promise.all([
        page.waitForURL('**/dashboard'),
        page.locator('button[type="submit"]').click(),
    ]);
}

test.beforeEach(() => {
    seedE2EDatabase();
});

test('el toast del restaurante muestra el estado SUNAT de la factura', async ({ page }) => {
    await login(page, USER_A);
    await page.goto('/restaurant');

    const aceptada = await page.evaluate(() => {
        mostrarEstadoSunat('01', { success: true }, 'F001-00000001');
        return {
            texto: document.getElementById('toastMessage').textContent,
            fondo: getComputedStyle(document.getElementById('toastAlert')).backgroundColor,
            display: document.getElementById('toastAlert').style.display,
        };
    });

    expect(aceptada.texto).toContain('ACEPTADA por SUNAT');
    expect(aceptada.texto).toContain('F001-00000001');
    expect(aceptada.fondo).toBe('rgb(40, 167, 69)');
    expect(aceptada.display).toBe('flex');

    const rechazada = await page.evaluate(() => {
        mostrarEstadoSunat('01', { success: false, code: '0111', description: 'No tiene el perfil' }, 'F001-00000002');
        return {
            texto: document.getElementById('toastMessage').textContent,
            fondo: getComputedStyle(document.getElementById('toastAlert')).backgroundColor,
        };
    });

    expect(rechazada.texto).toContain('RECHAZADA por SUNAT');
    expect(rechazada.texto).toContain('No tiene el perfil');
    expect(rechazada.fondo).toBe('rgb(220, 53, 69)');

    const pendiente = await page.evaluate(() => {
        mostrarEstadoSunat('01', { success: false, code: 'EXCEPTION', description: 'Timeout' }, 'F001-00000003');
        return {
            texto: document.getElementById('toastMessage').textContent,
            fondo: getComputedStyle(document.getElementById('toastAlert')).backgroundColor,
        };
    });

    expect(pendiente.texto).toContain('pendiente de SUNAT');
    expect(pendiente.fondo).toBe('rgb(255, 193, 7)');

    const boleta = await page.evaluate(() => {
        mostrarEstadoSunat('03', null, 'B001-00000004');
        return {
            texto: document.getElementById('toastMessage').textContent,
            fondo: getComputedStyle(document.getElementById('toastAlert')).backgroundColor,
        };
    });

    expect(boleta.texto).toContain('Resumen Diario');
    expect(boleta.fondo).toBe('rgb(23, 162, 184)');
});
