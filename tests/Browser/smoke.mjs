import { chromium } from 'playwright';
import { mkdir } from 'node:fs/promises';
import { strict as assert } from 'node:assert';

const base = process.env.SUPPLYDESK_BROWSER_BASE_URL;
const credentials = process.env.SUPPLYDESK_QA_PASSWORD;
if (!base || !credentials || !['127.0.0.1', 'localhost'].includes(new URL(base).hostname)) {
    throw new Error('Use a disposable local SupplyDesk instance and supply the fixture password.');
}
const chrome = await chromium.launch({ channel: 'chrome' });
const screenshots = process.env.SUPPLYDESK_SCREENSHOT_DIR || 'test-results/supplydesk';
await mkdir(screenshots, { recursive: true });
const errors = [];
const open = async (role, viewport = { width: 1440, height: 1000 }) => {
    const page = await chrome.newPage({ viewport, acceptDownloads: true });
    page.on('pageerror', error => errors.push(error.message));
    await page.goto(base + '/login');
    if (role === 'branch') await page.screenshot({ path: screenshots + '/login.png' });
    await page.getByLabel('Email address').fill(role + '@supplydesk.example.test');
    await page.getByLabel('Password', { exact: true }).fill(credentials);
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL(base + (role === 'branch' ? '/dashboard' : '/admin/dashboard'));
    await page.getByRole('heading', { name: 'Dashboard', exact: true }).waitFor();
    return page;
};
try {
    const branch = await open('branch');
    await branch.screenshot({ path: screenshots + '/branch-dashboard.png' });
    await branch.goto(base + '/requests');
    await branch.getByRole('link', { name: 'New request', exact: true }).last().click();
    await branch.getByRole('heading', { name: 'Request details' }).waitFor();
    await branch.locator('input[autocomplete="name"]').fill('Browser QA Employee');
    await branch.locator('select').filter({ has: branch.locator('option[value=URGENT]') }).selectOption('URGENT');
    await branch.getByLabel('Search materials').fill('A4');
    await branch.getByLabel('Catalogue material').selectOption({ label: 'A4 Printing Paper (PAPER-A4)' });
    await branch.getByRole('button', { name: 'Add material', exact: true }).click();
    await branch.getByLabel('Request quantity for A4 Printing Paper').fill('6');
    await branch.getByRole('button', { name: 'Save draft', exact: true }).click();
    await branch.waitForURL(/\/requests\/\d+$/);
    await branch.getByRole('link', { name: 'Edit draft', exact: true }).click();
    await branch.getByLabel('Request quantity for A4 Printing Paper').fill('5');
    await branch.screenshot({ path: screenshots + '/request-form.png' });
    await branch.getByRole('button', { name: 'Submit request', exact: true }).click();
    await branch.waitForURL(/\/requests\/\d+$/);
    const request = new URL(branch.url()).pathname;
    await branch.getByText('Pending', { exact: true }).first().waitFor();
    const hr = await open('hr');
    await hr.screenshot({ path: screenshots + '/hr-dashboard.png' });
    await hr.goto(base + '/admin/approvals');
    await hr.locator(`main table a[href="/admin${request}"]`).first().click();
    await hr.waitForURL(base + '/admin' + request);
    await hr.getByLabel('Approved quantity for A4 Printing Paper').fill('4');
    await hr.getByLabel('Approval remarks for A4 Printing Paper').fill('QA partial approval');
    await hr.screenshot({ path: screenshots + '/request-approval.png' });
    await hr.getByRole('button', { name: 'Approve request', exact: true }).click();
    await hr.getByText('Partially approved', { exact: true }).first().waitFor();
    await hr.getByRole('button', { name: 'Mark as preparing' }).click();
    await hr.getByText('Preparing', { exact: true }).first().waitFor();

    const dispatch = async (quantity, status) => {
        const section = hr.locator('section').filter({ has: hr.getByRole('heading', { name: 'Record dispatch', exact: true }) });
        await section.getByLabel('Delivery method').fill('Company vehicle');
        await section.locator('input[name^="quantity:"]').fill(String(quantity));
        await section.getByRole('button', { name: 'Create dispatch' }).click();
        await hr.getByText(status, { exact: true }).first().waitFor();
    };
    await dispatch(2, 'Partially dispatched');
    await dispatch(2, 'Dispatched');
    await branch.reload();
    await branch.getByText('Acknowledge receipt', { exact: true }).first().click();
    let receipt = branch.locator('details[open]').filter({ has: branch.getByRole('button', { name: 'Confirm receipt' }) });
    await receipt.locator('input[name="received_by"]').fill('Browser QA Employee');
    await receipt.locator('input[name^="received:"]').fill('1');
    await receipt.locator('input[name^="missing:"]').fill('1');
    await receipt.getByRole('button', { name: 'Confirm receipt' }).click();
    await branch.getByText('Delivery issue', { exact: true }).first().waitFor();
    await branch.getByText('Acknowledge receipt', { exact: true }).click();
    receipt = branch.locator('details[open]').filter({ has: branch.getByRole('button', { name: 'Confirm receipt' }) });
    await receipt.locator('input[name="received_by"]').fill('Browser QA Employee');
    await receipt.getByRole('button', { name: 'Confirm receipt' }).click();
    await branch.getByText('Acknowledge receipt', { exact: true }).waitFor({ state: 'detached' });
    await hr.reload();
    await hr.getByText('Resolve issue', { exact: true }).click();
    await hr.getByLabel('Resolution remarks').fill('QA confirmed the missing unit was recovered.');
    await hr.getByRole('button', { name: 'Save resolution' }).click();
    await hr.getByText('Completed', { exact: true }).first().waitFor();
    await hr.screenshot({ path: screenshots + '/request-detail.png' });
    await hr.goto(base + '/admin/reports?report=requested');
    await hr.getByRole('cell', { name: 'A4 Printing Paper' }).first().waitFor();
    for (const [label, extension] of [['Excel', 'xlsx'], ['PDF', 'pdf']]) {
        const next = hr.waitForEvent('download');
        await hr.getByRole('link', { name: label, exact: true }).click();
        assert.equal((await next).suggestedFilename(), 'supplydesk-requested.' + extension);
    }
    assert.equal((await branch.goto(base + '/admin/reports')).status(), 403);
    const mobile = await open('branch', { width: 390, height: 844 });
    assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
    await mobile.screenshot({ path: screenshots + '/mobile-dashboard.png' });
    await mobile.goto(base + '/requests');
    await mobile.getByRole('heading', { name: 'My requests', exact: true }).waitFor();
    assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
    await mobile.goto(base + '/requests/create');
    await mobile.getByRole('heading', { name: 'New request', exact: true }).waitFor();
    assert.equal(await mobile.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
    await mobile.screenshot({ path: screenshots + '/request-form-mobile.png' });
    const tablet = await open('admin', { width: 768, height: 1024 });
    assert.equal(await tablet.evaluate(() => document.documentElement.scrollWidth <= innerWidth), true);
    await tablet.goto(base + '/admin/branches');
    await tablet.locator('#main').getByText('Sharjah Head Office', { exact: true }).waitFor();
    await tablet.screenshot({ path: screenshots + '/tablet-branches.png' });
    assert.deepEqual(errors, []);
    console.log('PASS: desktop branch submission, HR partial approval and two dispatches, discrepancy, recovery/completion, report downloads, branch report denial, tablet admin and mobile dashboard. No uncaught page errors.');
} finally {
    await chrome.close();
}
