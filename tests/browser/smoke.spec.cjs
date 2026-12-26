const { test, expect } = require('@playwright/test');

const stylesheetPath = '/assets/Pivel/Hydro2/hydro2-2.5.0.0.css';
const scriptPath = '/h2_modules/Pivel/Hydro2/dom.js';

test('minimal reference page renders and loads its required assets without browser errors', async ({ page }) => {
    const assetStatuses = new Map();
    const consoleErrors = [];
    const pageErrors = [];

    page.on('response', response => {
        const pathname = new URL(response.url()).pathname;
        if (pathname === stylesheetPath || pathname === scriptPath) {
            assetStatuses.set(pathname, response.status());
        }
    });
    page.on('console', message => {
        if (message.type() === 'error') {
            consoleErrors.push(message.text());
        }
    });
    page.on('pageerror', error => pageErrors.push(error.message));

    const response = await page.goto('/', { waitUntil: 'networkidle' });

    expect(response).not.toBeNull();
    expect(response.status()).toBe(200);
    await expect(page).toHaveTitle('Hydro2 minimal app');
    await expect(page.getByRole('heading', { name: 'Hydro2 minimal app' })).toBeVisible();
    await expect(page.locator('#message')).toHaveText('Welcome to Hydro2.');
    await expect(page.locator('link[rel="stylesheet"]')).toHaveAttribute('href', stylesheetPath);
    await expect(page.locator('script[type="module"]')).toHaveAttribute('src', scriptPath);
    expect(assetStatuses.get(stylesheetPath)).toBe(200);
    expect(assetStatuses.get(scriptPath)).toBe(200);
    expect(consoleErrors).toEqual([]);
    expect(pageErrors).toEqual([]);
});
