const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test('login with valid credentials reaches dashboard', async ({ page }) => {
    await login(page);
    await expect(page).toHaveURL(/page=dashboard/);
    await expect(page.locator('.header-nav')).toBeVisible();
});

test('login with wrong password shows error', async ({ page }) => {
    await page.goto(`${BASE}/?page=login`);
    await page.fill('input[name="username"]', 'admin');
    await page.fill('input[name="password"]', 'wrongpassword');
    await page.click('button[type="submit"]');
    await expect(page.locator('.error-message, .alert, [class*="error"]')).toBeVisible();
    await expect(page).toHaveURL(/page=login/);
});

test('unauthenticated access redirects to login', async ({ page }) => {
    await page.goto(`${BASE}/?page=customers`);
    await expect(page).toHaveURL(/page=login/);
});

test('logout works', async ({ page }) => {
    await login(page);
    await page.locator('.logout-btn').click();
    // Confirm logout modal
    const confirmBtn = page.locator('#logout-confirm');
    if (await confirmBtn.isVisible()) await confirmBtn.click();
    await expect(page).toHaveURL(/page=login/);
});
