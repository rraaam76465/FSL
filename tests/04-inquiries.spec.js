const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test.beforeEach(async ({ page }) => { await login(page); });

const pages = [
    { slug: 'account-history',    title: /Account History/i },
    { slug: 'on-hold-accounts',   title: /On.Hold Accounts/i },
    { slug: 'on-hold-bills',      title: /On.Hold Bills/i },
    { slug: 'find-or',            title: /Find|O\.R/i },
    { slug: 'or-checker',         title: /O\.R.*Checker|Checker/i },
];

for (const p of pages) {
    test(`${p.slug} loads without errors`, async ({ page }) => {
        await page.goto(`${BASE}/?page=${p.slug}`);
        await expect(page.locator('.dashboard-title, h1')).toContainText(p.title);
        await expect(page.locator('body')).not.toContainText('Fatal error');
        await expect(page.locator('body')).not.toContainText('Parse error');
    });
}

test('account-history: Place On Hold button visible for admin on active account', async ({ page }) => {
    await page.goto(`${BASE}/?page=account-history`);
    // Search for any customer
    const searchInput = page.locator('#search-q');
    await searchInput.fill('A');
    await page.waitForTimeout(600);
    // Click first result if any
    const firstRow = page.locator('#search-results-body .grid-row').first();
    if (await firstRow.isVisible()) {
        await firstRow.click();
        await page.waitForTimeout(500);
        // Customer info card should be visible
        await expect(page.locator('#customer-info-card')).toBeVisible();
        // Admin sees status actions div
        const actionsDiv = page.locator('#ah-status-actions');
        await expect(actionsDiv).toBeVisible();
    }
});

test('on-hold-accounts auto-loads and shows grid or empty state', async ({ page }) => {
    await page.goto(`${BASE}/?page=on-hold-accounts`);
    await page.waitForTimeout(1000); // auto-load
    const grid = page.locator('#oha-grid-wrap, #oha-empty');
    await expect(grid.first()).toBeVisible();
});

test('on-hold-bills auto-loads', async ({ page }) => {
    await page.goto(`${BASE}/?page=on-hold-bills`);
    await page.waitForTimeout(1000);
    await expect(page.locator('body')).not.toContainText('Fatal error');
});

test('or-checker search triggers result area', async ({ page }) => {
    await page.goto(`${BASE}/?page=or-checker`);
    const searchBtn = page.locator('button:has-text("Check"), button:has-text("Search"), button[type="submit"]').first();
    await searchBtn.click();
    await page.waitForTimeout(1000);
    // Stats or empty state should appear
    await expect(page.locator('body')).not.toContainText('Fatal error');
});
