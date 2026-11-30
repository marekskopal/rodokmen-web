// A guest with a share link, in a browser that has never logged in. The links are written straight into the share
// folder of the e2e server (Makefile: SITE_SHARE_DIR=var/e2e/shares) and signed with its SITE_SECRET.
import { createHmac } from 'node:crypto';
import { mkdirSync, renameSync, writeFileSync } from 'node:fs';
import { expect, login, test } from './support.mjs';

const secret = 'demo-secret-only-for-the-local-demo-server-0000';
const now = Math.floor(Date.now() / 1000);

const share = (id, fields) => ({
	id, label: 'teta Jana', created: now, expires: now + 3600, story: 'none', storyLine: null, ancestorsRoot: null,
	ancestorsDepth: null, hideLiving: true, revoked: null, uses: 0, lastUsed: null, ...fields,
});

// Stories and Pavel (1952) with three generations of ancestors: his father Josef (1921) yes, Matouš (1756) not.
const full = share('aaaaaaaaaaaaaaaa', { story: 'all', ancestorsRoot: 'pavel-skopal-1952', ancestorsDepth: 3 });
const storyOnly = share('bbbbbbbbbbbbbbbb', { story: 'main' });
const revoked = share('cccccccccccccccc', { story: 'main', revoked: now - 60 });

const link = (s) => `/s/${s.id}.${createHmac('sha256', secret).update(`share|${s.id}`).digest('hex').slice(0, 32)}`;

/** The pages that are not shared answer 404, an ended link 410: the browser logs those statuses. */
const allowStatus = (consoleErrors, status) => {
	consoleErrors.splice(0, consoleErrors.length, ...consoleErrors.filter((e) => !e.includes(`status of ${status}`)));
};

test.use({ storageState: { cookies: [], origins: [] } });
test.describe.configure({ mode: 'serial' });

test.beforeAll(() => {
	const dir = 'var/e2e/shares';
	mkdirSync(dir, { recursive: true });
	writeFileSync(`${dir}/shares.json.tmp`, JSON.stringify({ version: 1, shares: [full, storyOnly, revoked] }));
	renameSync(`${dir}/shares.json.tmp`, `${dir}/shares.json`);
});

test('the link opens the story, persons lead to the shared ancestors', async ({ page }) => {
	await page.goto(link(full));
	await expect(page).toHaveURL('/pribeh/skopalovi');
	await expect(page.getByText('Sdílený pohled pro teta Jana')).toBeVisible();
	await expect(page.locator('#mainnav a')).toHaveText(['Příběhy', 'Předci']);

	const prose = page.locator('.prose');
	await expect(prose.getByRole('link')).toHaveText(['Josef Skopal']);
	await expect(prose.getByText('Matouš Skopal')).toBeVisible();

	await prose.getByRole('link', { name: 'Josef Skopal' }).click();
	await expect(page).toHaveURL('/predci/josef-skopal-1921');
	await expect(page.locator('a[href^="/osoba/"], a[href^="/strom/"]')).toHaveCount(0);
	await expect(page.getByRole('link', { name: 'Zpět na Pavel Skopal' })).toBeVisible();
});

test('the guest sees nothing else of the website', async ({ page, consoleErrors }) => {
	await page.goto(link(full));
	await page.goto('/mapa');
	await expect(page.getByRole('heading', { name: 'Tahle stránka není sdílená' })).toBeVisible();
	await page.getByRole('link', { name: 'Zpět na úvod' }).click();
	await expect(page).toHaveURL('/pribeh/skopalovi');

	await page.goto('/predci/marek-skopal');
	await expect(page.getByRole('heading', { name: 'Tahle stránka není sdílená' })).toBeVisible();
	allowStatus(consoleErrors, 404);
});

test('without shared ancestors the persons in the story are plain text', async ({ page }) => {
	await page.goto(link(storyOnly));
	await expect(page).toHaveURL('/pribeh/skopalovi');
	await expect(page.locator('.prose a')).toHaveCount(0);
	await expect(page.locator('#mainnav a')).toHaveText(['Příběh Skopalových']);
});

test('a revoked link does not open', async ({ page, consoleErrors }) => {
	await page.goto(link(revoked));
	await expect(page.getByText('Tento odkaz už neplatí')).toBeVisible();
	await page.getByRole('link', { name: 'Jsem z rodiny, přihlásit se' }).click();
	await expect(page.getByPlaceholder('Heslo')).toBeVisible();
	allowStatus(consoleErrors, 410);
});

test('the family creates a link, a guest opens it, the family revokes it', async ({ page, browser }) => {
	await login(page, '/pribeh/horakovi');
	await page.getByRole('link', { name: 'Sdílet příběh odkazem' }).click();
	await expect(page.getByLabel('Příběh')).toHaveValue('rod:horakovi');
	await page.getByLabel('Pro koho').fill('bratranec Petr');
	await page.getByLabel('Předci osoby').selectOption('antonin-horak-1828');
	await page.getByRole('button', { name: 'Vytvořit odkaz' }).click();

	const item = page.locator('.share-new');
	await expect(item).toContainText('bratranec Petr');
	await expect(item).toContainText('Příběh Horáků · předci: Antonín Horák');
	const url = await item.locator('input[data-copy-source]').inputValue();

	const guestContext = await browser.newContext({ storageState: { cookies: [], origins: [] } });
	const guest = await guestContext.newPage();
	await guest.goto(url);
	await expect(guest).toHaveURL('/pribeh/horakovi');
	await expect(guest.getByText('Sdílený pohled pro bratranec Petr')).toBeVisible();
	await expect(guest.locator('.prose').getByRole('link', { name: 'Antonín Horák' })).toHaveAttribute('href', '/predci/antonin-horak-1828');

	await item.getByRole('button', { name: 'Zrušit odkaz' }).click();
	await expect(page.locator(`[id^="odkaz-"]`).filter({ hasText: 'bratranec Petr' })).toContainText('zrušen');

	await guest.reload();
	await expect(guest.getByText('Tento odkaz už neplatí')).toBeVisible();
	await guestContext.close();
});
