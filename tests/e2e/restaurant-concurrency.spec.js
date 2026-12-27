import { execFileSync } from 'node:child_process';
import { test, expect } from '@playwright/test';

const PASSWORD = 'E2eTest123!';
const USER_A = 'e2e.a@example.com';
const USER_B = 'e2e.b@example.com';
const FLOOR_NAME = 'E2E';
const TABLE_NAME = 'E2E Mesa';
const PRODUCT_NAME = 'E2E Producto';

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

async function prepareRestaurant(page) {
    await page.goto('/restaurant');

    const cashOverlayClose = page.locator('#noCashRegisterOverlay button', { hasText: 'Entendido' });
    if (await cashOverlayClose.count()) {
        await cashOverlayClose.click();
    }

    await page.locator('.floor-tab', { hasText: FLOOR_NAME }).click();

    const table = page.locator('.table-card', { hasText: TABLE_NAME });
    await expect(table).toBeVisible();

    return {
        table,
        tableId: await table.getAttribute('data-table-id'),
    };
}

async function openTestTable(page) {
    const restaurant = await prepareRestaurant(page);

    await restaurant.table.click();
    await expect(page.locator('#tableOrderModal')).toHaveClass(/show/);
    await page.waitForFunction(() => currentOrderId !== null && window.currentOrderData !== null);

    return restaurant;
}

async function reloadOrder(page, previousVersion = null) {
    await page.evaluate(() => loadOrder(currentOrderId));
    await page.waitForFunction((prevVersion) => {
        return window.currentOrderData
            && Array.isArray(window.currentOrderData.items)
            && window.currentOrderData.items.length > 0
            && (prevVersion === null || window.currentOrderData.version !== prevVersion);
    }, previousVersion);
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

    await reloadOrder(page);
}

async function sendToKitchen(page, version) {
    return page.evaluate(async (orderVersion) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(`/restaurant/orders/${currentOrderId}/send-to-kitchen`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ order_version: orderVersion }),
        });

        return { status: response.status, data: await response.json() };
    }, version);
}

test.beforeEach(() => {
    seedE2EDatabase();
});

test.afterAll(() => {
    seedE2EDatabase();
});

test('dos usuarios abren la misma mesa y solo se crea un pedido', async ({ browser }) => {
    const contextA = await browser.newContext();
    const contextB = await browser.newContext();
    const pageA = await contextA.newPage();
    const pageB = await contextB.newPage();

    await login(pageA, USER_A);
    await login(pageB, USER_B);

    const restaurantA = await prepareRestaurant(pageA);
    const restaurantB = await prepareRestaurant(pageB);

    await Promise.allSettled([
        restaurantA.table.click(),
        restaurantB.table.click(),
    ]);

    await expect.poll(async () => {
        const openA = await pageA.locator('#tableOrderModal').evaluate((element) => element.classList.contains('show'));
        const openB = await pageB.locator('#tableOrderModal').evaluate((element) => element.classList.contains('show'));

        return Number(openA) + Number(openB);
    }, { timeout: 10000 }).toBe(1);

    const poll = await pageA.evaluate(async () => {
        const response = await fetch('/restaurant/poll?_=' + Date.now(), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        return response.json();
    });

    const ordersForTable = (poll.orders || []).filter(
        (order) => String(order.table_id) === String(restaurantA.tableId)
    );

    expect(ordersForTable).toHaveLength(1);

    await contextA.close();
    await contextB.close();
});

test('dos envios simultaneos a cocina generan un solo lote', async ({ browser }) => {
    const context = await browser.newContext();
    const page = await context.newPage();

    await login(page, USER_A);
    await openTestTable(page);
    await addTestProduct(page);

    const orderId = await page.evaluate(() => currentOrderId);
    const version = await page.evaluate(() => currentOrderVersion());

    const results = await Promise.all([
        sendToKitchen(page, version),
        sendToKitchen(page, version),
    ]);

    const successes = results.filter((result) => result.status === 200 && result.data?.success).length;
    expect(successes).toBe(1);

    const kitchenOrders = await page.evaluate(async () => {
        const response = await fetch('/restaurant/kitchen-orders?kds=cocina&_=' + Date.now(), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        return response.json();
    });

    const order = (kitchenOrders.orders || []).find((item) => String(item.id) === String(orderId));
    expect(order?.batches?.length ?? 0).toBe(1);

    await context.close();
});

test('dos cobros simultaneos generan un solo comprobante', async ({ browser }) => {
    const context = await browser.newContext();
    const page = await context.newPage();

    await login(page, USER_A);
    await openTestTable(page);
    await addTestProduct(page);

    const version = await page.evaluate(() => currentOrderVersion());
    const sendResult = await sendToKitchen(page, version);

    expect(sendResult.status).toBe(200);
    expect(sendResult.data.success).toBe(true);

    await reloadOrder(page, version);

    const chargeVersion = await page.evaluate(() => currentOrderVersion());
    const total = await page.evaluate(() => parseFloat(window.currentOrderData.total));

    const results = await page.evaluate(async ({ orderVersion, total }) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;

        const charge = async () => {
            const response = await fetch(`/restaurant/orders/${currentOrderId}/charge`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    document_type: 'NV',
                    payments: [{ method: 'EFECTIVO', amount: total }],
                    order_version: orderVersion,
                }),
            });

            return { status: response.status, data: await response.json() };
        };

        return Promise.all([charge(), charge()]);
    }, { orderVersion: chargeVersion, total });

    const successResults = results.filter((result) => result.status === 200 && result.data?.success);
    expect(successResults, JSON.stringify(results)).toHaveLength(1);
    expect(successResults[0].data.invoice_id).toBeTruthy();

    await context.close();
});

test('abrir una mesa no avisa de otro usuario al cargar el pedido', async ({ page }) => {
    await login(page, USER_A);
    const restaurant = await prepareRestaurant(page);

    await restaurant.table.click();
    await expect(page.locator('#tableOrderModal')).toHaveClass(/show/);
    await page.waitForFunction(() => currentOrderId !== null && window.currentOrderData && window.currentOrderData.version);

    await page.evaluate(() => {
        window.__orderToasts = [];
        const originalShowToast = window.showToast;
        window.showToast = function(message, type) {
            window.__orderToasts.push(message || '');
            return originalShowToast.call(window, message, type);
        };
    });

    // Simula el polling inmediato tras abrir una mesa nueva vacía.
    await page.evaluate(() => { pollRestaurantData(); });
    await page.waitForFunction(() => !restaurantPolling);
    const emptyTableToasts = await page.evaluate(() => window.__orderToasts.splice(0));
    expect(emptyTableToasts.some((message) => /otro usuario/i.test(message))).toBe(false);

    await addTestProduct(page);
    await page.evaluate(() => closeModal());
    await expect(page.locator('#tableOrderModal')).not.toHaveClass(/show/);

    // Fuerza el caso de una tarjeta desactualizada: openTable devuelve un pedido existente.
    await page.evaluate((tableId) => {
        const card = document.querySelector(`.table-card[data-table-id="${tableId}"]`);
        card.dataset.orderId = '';
    }, restaurant.tableId);

    await restaurant.table.click();
    await expect(page.locator('#tableOrderModal')).toHaveClass(/show/);
    await page.waitForFunction(() => {
        return currentOrderId !== null
            && window.currentOrderData
            && window.currentOrderData.version
            && Array.isArray(window.currentOrderData.items)
            && window.currentOrderData.items.length > 0;
    });

    await page.evaluate(() => {
        window.__orderToasts = [];
        pollRestaurantData();
    });
    await page.waitForFunction(() => !restaurantPolling);
    const existingOrderToasts = await page.evaluate(() => window.__orderToasts);
    expect(existingOrderToasts.some((message) => /otro usuario/i.test(message))).toBe(false);
});
