import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

const PASSWORD = 'E2eTest123!';
const USER_A = 'e2e.a@example.com';
const FLOOR_NAME = 'E2E';
const TABLE_NAME = 'E2E Mesa';
const PRODUCT_NAME = 'E2E Producto';
const CUSTOMER_NAME = 'E2E Cliente Cobro';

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

async function openTestTable(page) {
    await page.goto('/restaurant');

    const cashOverlayClose = page.locator('#noCashRegisterOverlay button', { hasText: 'Entendido' });
    if (await cashOverlayClose.count()) {
        await cashOverlayClose.click();
    }

    await page.locator('.floor-tab', { hasText: FLOOR_NAME }).click();

    const table = page.locator('.table-card', { hasText: TABLE_NAME });
    await expect(table).toBeVisible();
    await table.click();

    await expect(page.locator('#tableOrderModal')).toHaveClass(/show/);
    await page.waitForFunction(() => currentOrderId !== null && window.currentOrderData !== null);
}

async function addTestProduct(page) {
    const productId = await page.evaluate((productName) => {
        return productsData.find((product) => product.descripcion === productName)?.id;
    }, PRODUCT_NAME);

    expect(productId).toBeTruthy();

    const addResult = await page.evaluate(async (id) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(`/restaurant/orders/${currentOrderId}/items`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({
                product_id: id,
                quantity: 1,
                order_version: currentOrderVersion(),
            }),
        });

        return { status: response.status, data: await response.json() };
    }, productId);

    expect(addResult.status, JSON.stringify(addResult.data)).toBe(200);
    expect(addResult.data.success).toBe(true);

    await page.evaluate(() => loadOrder(currentOrderId));
    await page.waitForFunction(() => window.currentOrderData && window.currentOrderData.items.length > 0);
}

async function sendToKitchen(page) {
    return page.evaluate(async () => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(`/restaurant/orders/${currentOrderId}/send-to-kitchen`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ order_version: currentOrderVersion() }),
        });

        return { status: response.status, data: await response.json() };
    });
}

async function openChargeAndSearch(page, term) {
    const customersResponse = page.waitForResponse(
        (response) => response.url().includes('/restaurant/customers') && response.request().method() === 'GET'
    );

    await page.evaluate(() => showChargeModal());
    await customersResponse;

    await expect(page.locator('#chargeOverlay')).toBeVisible();
    await page.fill('#chargeCustomerSearch', term);
}

test.beforeEach(() => {
    seedE2EDatabase();
});

test.afterAll(() => {
    seedE2EDatabase();
});

test('el modal de cobro selecciona clientes existentes y recién creados', async ({ browser }) => {
    const context = await browser.newContext();
    const page = await context.newPage();

    await login(page, USER_A);
    await openTestTable(page);
    await addTestProduct(page);

    const sendResult = await sendToKitchen(page);
    expect(sendResult.status, JSON.stringify(sendResult.data)).toBe(200);
    expect(sendResult.data.success).toBe(true);

    // Recarga el pedido para que el estado deje de ser OPEN y se pueda cobrar.
    await page.evaluate(() => loadOrder(currentOrderId));
    await page.waitForFunction(() => window.currentOrderData && window.currentOrderData.status !== 'OPEN');

    // Cliente existente (ya venía con la página).
    const seededOption = page.locator('#chargeCustomerDropdown .customer-option', { hasText: CUSTOMER_NAME }).first();
    await openChargeAndSearch(page, CUSTOMER_NAME);
    await expect(seededOption).toBeVisible();
    await seededOption.click();
    await expect(page.locator('#chargeCustomerSearch')).toHaveValue(CUSTOMER_NAME);
    const seededId = await page.locator('#chargeCustomerId').inputValue();
    expect(seededId).not.toBe('');

    // Cliente creado después de cargar la página: debe aparecer gracias al refresco del modal.
    const dynamicName = 'E2E Tardio ' + Date.now();
    const dynamicDoc = String(Date.now()).slice(-8).padStart(8, '0');

    const created = await page.evaluate(async ({ name, doc }) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const body = new URLSearchParams({
            _token: token,
            company_id: String(companyId),
            documento_tipo: '1',
            documento_numero: doc,
            nombre: name,
        });

        const response = await fetch('/customers', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json',
            },
            body,
        });

        return { status: response.status, data: await response.json() };
    }, { name: dynamicName, doc: dynamicDoc });

    expect(created.status, JSON.stringify(created.data)).toBe(200);
    expect(created.data.customer?.id).toBeTruthy();

    await page.evaluate(() => closeChargeModal());
    const dynamicOption = page.locator('#chargeCustomerDropdown .customer-option', { hasText: dynamicName }).first();
    await openChargeAndSearch(page, dynamicName);
    await expect(dynamicOption).toBeVisible();
    await dynamicOption.click();
    await expect(page.locator('#chargeCustomerSearch')).toHaveValue(dynamicName);
    await expect(page.locator('#chargeCustomerId')).toHaveValue(String(created.data.customer.id));

    await context.close();
});
