import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

const PASSWORD = 'E2eTest123!';
const USER_A = 'e2e.a@example.com';
const USER_B = 'e2e.b@example.com';
const FLOOR_NAME = 'E2E';
const TABLE_NAME = 'E2E Mesa';

async function login(page, email) {
    await page.goto('/login');
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', PASSWORD);

    await Promise.all([
        page.waitForURL('**/dashboard'),
        page.locator('button[type="submit"]').click(),
    ]);
}

async function openTestTable(page) {
    await page.goto('/restaurant');

    const cashOverlayClose = page.locator('#noCashRegisterOverlay button', { hasText: 'Entendido' });
    if (await cashOverlayClose.count()) {
        await cashOverlayClose.click();
    }

    await page.locator('.floor-tab', { hasText: FLOOR_NAME }).click();

    const table = page.locator('.table-card', { hasText: TABLE_NAME });
    await expect(table).toBeVisible();

    const tableId = await table.getAttribute('data-table-id');
    await table.click();

    await expect(page.locator('#tableOrderModal')).toHaveClass(/show/);
    await expect(page.locator('#modalTableName')).toHaveText(TABLE_NAME);

    return tableId;
}

function seedE2EDatabase() {
    execFileSync('php', ['artisan', 'db:seed', '--class=E2ETestSeeder', '--force'], {
        cwd: process.cwd(),
        stdio: 'inherit',
    });
}

test.beforeAll(() => {
    seedE2EDatabase();
});

test.afterAll(() => {
    // Deja la mesa de prueba libre y sin pedidos para la siguiente ejecucion.
    seedE2EDatabase();
});

test('cierra el modal cuando otro usuario toma la mesa', async ({ browser }) => {
    const contextA = await browser.newContext();
    const pageA = await contextA.newPage();

    await login(pageA, USER_A);
    const tableId = await openTestTable(pageA);

    // El usuario A libera su bloqueo para que B pueda tomar la mesa.
    await pageA.evaluate(async (id) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(`/restaurant/tables/${id}/unlock`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
        });

        if (!response.ok) {
            throw new Error('No se pudo liberar la mesa de prueba: ' + response.status);
        }
    }, tableId);

    const contextB = await browser.newContext();
    const pageB = await contextB.newPage();

    await login(pageB, USER_B);
    await openTestTable(pageB);

    await pageA.evaluate(() => window.refreshTableLock());

    await expect(pageA.locator('#tableOrderModal')).not.toHaveClass(/show/, { timeout: 10000 });
    await expect(pageA.locator('#toastMessage')).toContainText(/mesa en uso/i);

    await contextA.close();
    await contextB.close();
});
