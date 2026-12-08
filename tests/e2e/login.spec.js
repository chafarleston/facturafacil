import { test, expect } from '@playwright/test';

test('la pagina de login muestra marca, version y contacto', async ({ page }) => {
    await page.goto('/login');

    await expect(page).toHaveTitle(/FacturaFacil RealComputer SAC/);
    await expect(page.locator('body')).toContainText('FacturaFacil RealComputer SAC');
    await expect(page.locator('body')).toContainText('Versión');
    await expect(page.locator('body')).toContainText(
        'Contacto: Charles Paul Requena Palomino - Cel. 927530091'
    );
});
