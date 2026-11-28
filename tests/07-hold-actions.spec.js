const { test, expect } = require('@playwright/test');
const { login, BASE } = require('./helpers');

test.beforeEach(async ({ page }) => { await login(page); });

test('on-hold-accounts: lift hold button visible for admin', async ({ page }) => {
    await page.goto(`${BASE}/?page=on-hold-accounts`);
    await page.waitForTimeout(1200); // auto-load
    const liftBtns = page.locator('button[title="Lift Hold"], button.action-btn[onclick*="ohaLiftHold"]');
    const count = await liftBtns.count();
    if (count > 0) {
        // Click the first lift button to open modal
        await liftBtns.first().click();
        await expect(page.locator('#oha-lift-modal')).toBeVisible();
        // Cancel it
        await page.locator('#oha-lift-no').click();
        await expect(page.locator('#oha-lift-modal')).toBeHidden();
    } else {
        // No on-hold accounts — that's fine, just verify no error
        await expect(page.locator('#oha-empty')).toBeVisible();
    }
});

test('account-history: hold modal opens for active account', async ({ page }) => {
    await page.goto(`${BASE}/?page=account-history`);
    const searchInput = page.locator('#search-q');
    await searchInput.fill('A');
    await page.waitForTimeout(700);
    const firstRow = page.locator('#search-results-body .grid-row').first();
    if (await firstRow.isVisible()) {
        await firstRow.click();
        await page.waitForTimeout(600);
        await expect(page.locator('#customer-info-card')).toBeVisible();
        // If account is active, Place On Hold button appears
        const holdBtn = page.locator('#ah-status-actions button:has-text("Place On Hold")');
        if (await holdBtn.isVisible()) {
            await holdBtn.click();
            await expect(page.locator('#ah-hold-modal')).toBeVisible();
            // Cancel it
            await page.locator('#ah-hold-cancel').click();
            await expect(page.locator('#ah-hold-modal')).toBeHidden();
        }
    }
});

test('account-history: hold modal requires cause code', async ({ page }) => {
    await page.goto(`${BASE}/?page=account-history`);
    await page.fill('#search-q', 'A');
    await page.waitForTimeout(700);
    const firstRow = page.locator('#search-results-body .grid-row').first();
    if (await firstRow.isVisible()) {
        await firstRow.click();
        await page.waitForTimeout(600);
        const holdBtn = page.locator('#ah-status-actions button:has-text("Place On Hold")');
        if (await holdBtn.isVisible()) {
            await holdBtn.click();
            // Click Save without selecting cause
            await page.locator('#ah-hold-save').click();
            // Should show notification (cause required)
            await expect(page.locator('#ah-hold-modal, #jo-notif')).toBeVisible();
        }
    }
});
