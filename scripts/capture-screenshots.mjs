import { chromium } from 'playwright';
import { mkdirSync } from 'node:fs';

const BASE = 'http://localhost:8888';
const OUT = '/Users/pauli/gt-notes-dashboard/.wordpress-org';
mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch({ channel: 'chrome' });
const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, deviceScaleFactor: 2 });
const page = await ctx.newPage();

// Login
await page.goto(`${BASE}/wp-login.php`, { waitUntil: 'networkidle' });
await page.fill('#user_login', 'admin');
await page.fill('#user_pass', 'password');
await Promise.all([
  page.waitForNavigation({ waitUntil: 'networkidle' }),
  page.click('#wp-submit'),
]);

async function shot(name, url, waitSel) {
  await page.goto(`${BASE}${url}`, { waitUntil: 'networkidle' });
  if (waitSel) {
    try { await page.waitForSelector(waitSel, { timeout: 15000 }); } catch {}
  }
  await page.waitForTimeout(2500);
  await page.screenshot({ path: `${OUT}/${name}`, fullPage: false });
  console.log('saved', name);
}

// 1: Main Notes dashboard (triage list + thread panel)
await shot('screenshot-1.png', '/wp-admin/admin.php?page=gt-notes-dashboard', '#gt-notes-dashboard-root');

// 3: Resolved filter view — click the "Resolved" filter button, then capture full screen
await page.goto(`${BASE}/wp-admin/admin.php?page=gt-notes-dashboard`, { waitUntil: 'networkidle' });
await page.waitForSelector('#gt-notes-dashboard-root', { timeout: 15000 });
await page.waitForTimeout(2000);
try {
  await page.getByRole('radio', { name: 'Resolved' }).click({ timeout: 8000 });
  await page.waitForTimeout(2500);
} catch (e) {
  try {
    await page.getByText('Resolved', { exact: true }).click({ timeout: 8000 });
    await page.waitForTimeout(2500);
  } catch (e2) { console.log('resolved filter click failed', e2.message); }
}
await page.screenshot({ path: `${OUT}/screenshot-3.png`, fullPage: false });
console.log('saved screenshot-3.png');

// 2: Dashboard widget "Notes on your posts" — capture the widget element itself
await page.goto(`${BASE}/wp-admin/index.php`, { waitUntil: 'networkidle' });
await page.waitForTimeout(1500);
// Dismiss welcome panel if present
try {
  const dismiss = page.locator('.welcome-panel-close');
  if (await dismiss.count()) { await dismiss.first().click(); await page.waitForTimeout(800); }
} catch {}
const widget = page.locator('#gt_notes_dashboard_recent');
await widget.scrollIntoViewIfNeeded();
await page.waitForTimeout(1000);
await widget.screenshot({ path: `${OUT}/screenshot-2.png` });
console.log('saved screenshot-2.png');

await browser.close();
console.log('done');
