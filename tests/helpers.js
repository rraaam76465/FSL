// Shared helpers for all tests
const BASE = 'http://localhost/firststreamline';

async function login(page, username = 'admin', password = 'admin123') {
    await page.goto(`${BASE}/?page=login`);
    await page.fill('input[name="username"]', username);
    await page.fill('input[name="password"]', password);
    await page.click('button[type="submit"]');
    await page.waitForURL(/page=dashboard/);
}

async function dismissModal(page, modalId) {
    const okBtn = page.locator(`#${modalId}-ok`);
    if (await okBtn.isVisible()) await okBtn.click();
}

module.exports = { login, dismissModal, BASE };
