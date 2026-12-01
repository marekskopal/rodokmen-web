// The news: the demo data come with a history whose last upload added the earliest ancestors (bin/demo-data.php).
import { expect, test } from './support.mjs';

test('the home page shows the latest news until they are seen on /novinky', async ({ page }) => {
	await page.goto('/');
	const news = page.locator('.home-news');
	await expect(news.getByRole('heading', { name: /Nově zjištěno/ })).toBeVisible();
	await expect(news).toContainText('3 noví předci');
	await expect(news.locator('.badge-new')).toBeVisible();
	await expect(news.locator('a.plink').first()).toHaveAttribute('href', /^\/osoba\//);

	await news.getByRole('link', { name: 'Všechny novinky →' }).click();
	await expect(page).toHaveURL('/novinky');
	await expect(page.locator('h1')).toHaveText('Novinky');
	const entry = page.locator('.news-entry').first();
	await expect(entry.getByRole('heading', { name: 'Noví předci' })).toBeVisible();
	await expect(entry.getByRole('heading', { name: 'Nové zápisy' })).toBeVisible();
	await expect(entry.locator('.news-records a').first()).toHaveAttribute('href', /^\/zapis\//);

	await page.goto('/');
	await expect(page.locator('.home-news .badge-new')).toHaveCount(0);
});
