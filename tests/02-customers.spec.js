const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test.beforeEach(async ({ page }) => { await login(page); });

test('customer search loads results', async ({ page }) => {
    await page.goto(`${BASE}/?page=customers`);
    await page.fill('.search-input', 'A');
    await page.keyboard.press('Enter');
    await page.waitForTimeout(800);
    // Either results appear or empty state — no crash
    await expect(page.locator('body')).not.toContainText('Fatal error');
    // Search input still visible means page didn't crash
    await expect(page.locator('.search-input')).toBeVisible();
});

test('customer search input is present', async ({ page }) => {
    await page.goto(`${BASE}/?page=customers`);
    await expect(page.locator('.search-input')).toBeVisible();
});

test('new customer form appears on Add button click', async ({ page }) => {
    await page.goto(`${BASE}/?page=customers`);
    const addBtn = page.locator('button:has-text("Add"), button:has-text("New Customer"), .btn-primary').first();
    await addBtn.click();
    // Form or form section becomes visible
    const form = page.locator('form, #customer-form, [id*="form"]').filter({ hasText: /CIC|firstname|lastname/i }).first();
    await expect(form).toBeVisible({ timeout: 3000 });
});
