const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test.beforeEach(async ({ page }) => { await login(page); });

const reportPages = [
    'cancelled-or',
    'disconnection-list',
    'disconnection-letter',
    'collection',
    'collectables',
    'collectables-by-date',
    'advance-payment',
    'cubic-meter-used',
    'monthly-summary',
];

for (const slug of reportPages) {
    test(`${slug} loads without PHP errors`, async ({ page }) => {
        await page.goto(`${BASE}/?page=${slug}`);
        await expect(page.locator('body')).not.toContainText('Fatal error');
        await expect(page.locator('body')).not.toContainText('Parse error');
        await expect(page.locator('body')).not.toContainText('Undefined');
        // Page has a title
        await expect(page.locator('.dashboard-title, h1')).toBeVisible();
    });
}

test('collectables filter and load results', async ({ page }) => {
    await page.goto(`${BASE}/?page=collectables`);
    // Select first available period option
    const periodSelect = page.locator('select').first();
    await periodSelect.selectOption({ index: 1 });
    const generateBtn = page.locator('button:has-text("Generate"), button[type="submit"]').first();
    await generateBtn.click();
    await page.waitForTimeout(1500);
    await expect(page.locator('body')).not.toContainText('Fatal error');
});

test('monthly-summary requires period selection', async ({ page }) => {
    await page.goto(`${BASE}/?page=monthly-summary`);
    const generateBtn = page.locator('button:has-text("Generate"), button[type="submit"]').first();
    await generateBtn.click();
    await page.waitForTimeout(1000);
    await expect(page.locator('body')).not.toContainText('Fatal error');
});
