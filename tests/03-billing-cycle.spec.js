const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test.beforeEach(async ({ page }) => { await login(page); });

test('prepare-billing page loads with billing period list', async ({ page }) => {
    await page.goto(`${BASE}/?page=prepare-billing`);
    await expect(page.locator('.dashboard-title, h1')).toContainText(/Prepare|Billing/i);
    // Page loaded without PHP errors
    await expect(page.locator('body')).not.toContainText('Fatal error');
    await expect(page.locator('body')).not.toContainText('Parse error');
});

test('encoding page loads', async ({ page }) => {
    await page.goto(`${BASE}/?page=encoding`);
    await expect(page.locator('.dashboard-title, h1')).toContainText(/Encoding/i);
    await expect(page.locator('body')).not.toContainText('Fatal error');
    await expect(page.locator('body')).not.toContainText('Parse error');
});

test('encoding page has period selector', async ({ page }) => {
    await page.goto(`${BASE}/?page=encoding`);
    const periodSelect = page.locator('select').first();
    await expect(periodSelect).toBeVisible();
});

test('verification page loads with period selector', async ({ page }) => {
    await page.goto(`${BASE}/?page=verification`);
    await expect(page.locator('.dashboard-title, h1')).toContainText(/Verification/i);
    await expect(page.locator('body')).not.toContainText('Fatal error');
    // Has a period/status filter
    await expect(page.locator('select').first()).toBeVisible();
});

test('billing page loads', async ({ page }) => {
    await page.goto(`${BASE}/?page=billing`);
    await expect(page.locator('.dashboard-title, h1')).toContainText(/Billing/i);
    await expect(page.locator('body')).not.toContainText('Fatal error');
});

test('payments page loads with search form', async ({ page }) => {
    await page.goto(`${BASE}/?page=payments`);
    await expect(page.locator('.dashboard-title, h1')).toContainText(/Payment/i);
    await expect(page.locator('body')).not.toContainText('Fatal error');
    // Tab 1 search or form visible
    const searchEl = page.locator('input[type="text"], #bill-search, #search-term').first();
    await expect(searchEl).toBeVisible();
});

test('payments page has Other Collections tab', async ({ page }) => {
    await page.goto(`${BASE}/?page=payments`);
    await expect(page.locator('#tab-walkin-btn')).toBeVisible();
});

test('cancel-or page loads', async ({ page }) => {
    await page.goto(`${BASE}/?page=cancel-or`);
    await expect(page.locator('body')).not.toContainText('Fatal error');
    const searchEl = page.locator('input[type="text"]').first();
    await expect(searchEl).toBeVisible();
});
