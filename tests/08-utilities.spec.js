const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test.beforeEach(async ({ page }) => { await login(page); });

test('user-access page loads', async ({ page }) => {
    await page.goto(`${BASE}/?page=user-access`);
    await expect(page.locator('body')).not.toContainText('Fatal error');
    await expect(page.locator('.dashboard-title, h1')).toBeVisible();
});

test('log-history page loads', async ({ page }) => {
    await page.goto(`${BASE}/?page=log-history`);
    await expect(page.locator('body')).not.toContainText('Fatal error');
});

const libraryPages = [
    'villages', 'rate-classes', 'water-tanks', 'meter-sizes',
    'banks', 'particulars', 'payment-particulars', 'on-hold-causes',
];

for (const slug of libraryPages) {
    test(`library: ${slug} loads without errors`, async ({ page }) => {
        await page.goto(`${BASE}/?page=${slug}`);
        await expect(page.locator('body')).not.toContainText('Fatal error');
        await expect(page.locator('body')).not.toContainText('Parse error');
        await expect(page.locator('.dashboard-title, h1')).toBeVisible();
    });
}

test('nav Transactions dropdown is visible', async ({ page }) => {
    await page.goto(`${BASE}/?page=dashboard`);
    await expect(page.locator('.nav-item[data-menu="transactions"]')).toBeVisible();
});

test('nav Job Orders link exists in page and navigates correctly', async ({ page }) => {
    await page.goto(`${BASE}/?page=dashboard`);
    // Link exists in the DOM (inside dropdown — may be hidden by CSS but must be present)
    await expect(page.locator('a[href*="job-orders"]')).toHaveCount(1);
    // Navigating directly works
    await page.goto(`${BASE}/?page=job-orders`);
    await expect(page.locator('.dashboard-title')).toContainText('Job Orders');
});
