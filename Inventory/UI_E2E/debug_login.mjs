import { chromium } from 'playwright';

const EMAIL = 'prafulsshah@yahoo.com';
const PASSWORD = 'Efactor@23';

(async () => {
  console.log('launching...');
  const browser = await chromium.launch({ headless: true });
  console.log('browser ok');
  const page = await browser.newPage();
  console.log('goto signin');
  await page.goto('http://localhost/index.php/signin', { waitUntil: 'domcontentloaded', timeout: 60000 });
  console.log('url', page.url());
  console.log('title', await page.title());
  await page.fill('input[type="email"], input[name="email"], input[placeholder="Email"]', EMAIL);
  await page.fill('input[type="password"], input[name="password"], #password', PASSWORD);
  console.log('filled');
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded', timeout: 60000 }).catch((e) => console.log('nav wait', e.message)),
    page.click('button:has-text("Sign in"), button[type="submit"]'),
  ]);
  console.log('after login url', page.url());
  await page.goto('http://localhost/index.php/inventory?brand_id=1&branch_id=1', { waitUntil: 'domcontentloaded', timeout: 60000 });
  console.log('inventory url', page.url());
  const hasShell = await page.locator('#inventoryApp, .inv-shell').count();
  console.log('shell count', hasShell);
  await page.screenshot({ path: '../INVENTORY_UI_E2E_SCREENSHOTS/debug_login.png' });
  await browser.close();
  console.log('done');
})().catch((e) => {
  console.error('FAIL', e);
  process.exit(1);
});
