const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test.beforeEach(async ({ page }) => { await login(page); });

test('job-orders page loads and auto-loads list', async ({ page }) => {
    await page.goto(`${BASE}/?page=job-orders`);
    await expect(page.locator('.dashboard-title')).toContainText('Job Orders');
    await expect(page.locator('body')).not.toContainText('Fatal error');
    // Wait for AJAX to finish (loading spinner hides)
    await page.locator('#jo-loading').waitFor({ state: 'hidden', timeout: 8000 });
    // Either grid or empty state is shown (check via JS — both elements exist in DOM)
    const oneIsVisible = await page.evaluate(() => {
        const grid  = document.getElementById('jo-grid-wrap');
        const empty = document.getElementById('jo-empty');
        const vis = el => el && el.style.display !== 'none';
        return vis(grid) || vis(empty);
    });
    expect(oneIsVisible).toBeTruthy();
});

test('admin sees New Job Order button', async ({ page }) => {
    await page.goto(`${BASE}/?page=job-orders`);
    await expect(page.locator('#jo-add-btn')).toBeVisible();
});

test('New Job Order button shows form', async ({ page }) => {
    await page.goto(`${BASE}/?page=job-orders`);
    await page.locator('#jo-add-btn').click();
    await expect(page.locator('#jo-add-form-wrap')).toBeVisible();
});

test('create job order without job type shows validation error', async ({ page }) => {
    await page.goto(`${BASE}/?page=job-orders`);
    await page.locator('#jo-add-btn').click();
    await page.locator('#jo-form-save').click();
    // Notification modal should appear with validation message
    await expect(page.locator('#jo-notif')).toBeVisible({ timeout: 3000 });
});

test('create job order with valid data succeeds', async ({ page }) => {
    await page.goto(`${BASE}/?page=job-orders`);
    await page.locator('#jo-add-btn').click();
    await page.locator('#jo-form-type').selectOption('leak_repair');
    await page.locator('#jo-form-priority').selectOption('urgent');
    await page.locator('#jo-form-description').fill('Playwright test — leak repair job order');
    await page.locator('#jo-form-save').click();
    // Success notification
    await expect(page.locator('#jo-notif')).toBeVisible({ timeout: 5000 });
    const msg = await page.locator('#jo-notif-msg').textContent();
    expect(msg).toMatch(/created|JO-/i);
    // Dismiss
    await page.locator('#jo-notif-ok').click();
    // Grid should now show at least one row
    await expect(page.locator('#jo-grid-wrap')).toBeVisible();
    await expect(page.locator('#jo-grid-body .grid-row').first()).toBeVisible();
});

test('status filters work', async ({ page }) => {
    await page.goto(`${BASE}/?page=job-orders`);
    await page.waitForTimeout(800);
    await page.locator('#jo-filter-status').selectOption('open');
    await page.locator('#jo-filter-form button[type="submit"]').click();
    await page.waitForTimeout(800);
    await expect(page.locator('body')).not.toContainText('Fatal error');
});
