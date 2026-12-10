// The statistics page: reached from the menu and the home page, every chart drawn, in both themes and on a phone.
import { expect, test } from './support.mjs';

test('the statistics are in the menu and linked from the home page stats', async ({ page }) => {
	await page.goto('/');
	await page.getByRole('link', { name: 'Další statistiky rodu →' }).click();
	await expect(page).toHaveURL(/\/statistiky$/);
	await expect(page.locator('#mainnav a.active')).toHaveText('Statistiky');

	await page.goto('/generace');
	await page.locator('#mainnav').getByRole('link', { name: 'Statistiky' }).click();
	await expect(page.locator('h1')).toHaveText('Statistiky rodu');
});

test('every section draws its chart', async ({ page }) => {
	await page.goto('/statistiky');

	for (const id of ['uplnost', 'delka-zivota', 'snatky', 'deti', 'remesla']) {
		await expect(page.locator(`#${id} svg.chart`)).toBeVisible();
	}
	await expect(page.locator('#uplnost .chart-value').first()).toHaveText('2 z 2');
	await expect(page.locator('#jmena table td').first()).toHaveText('1700–1799');
});

test('the charts take their colours from the theme', async ({ page }) => {
	await page.goto('/statistiky');
	const fill = () => page.locator('#uplnost rect.chart-st-doc').first().evaluate((rect) => getComputedStyle(rect).fill);

	const light = await fill();
	await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'dark'));
	expect(await fill()).not.toBe(light);
});

test('on a phone the page does not scroll sideways', async ({ page }) => {
	await page.setViewportSize({ width: 375, height: 800 });
	await page.goto('/statistiky');

	expect(await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth)).toBe(0);
});

test('the colours of the charts stay out of the person cards', async ({ page }) => {
	// The cards carry their evidence as st-doc, st-fam…; the charts' classes must not paint them, so every such card
	// keeps the background of its own kind of card.
	for (const path of ['/predci', '/strom']) {
		await page.goto(path);
		const cards = page.locator('.pcard:not(.pcard-empty)[class*="st-"], .ft-card[class*="st-"]');
		expect(await cards.count(), path).toBeGreaterThan(0);
		const painted = await cards.evaluateAll((elements) => {
			const colourOf = (value) => {
				const probe = document.createElement('div');
				probe.style.backgroundColor = value;
				document.body.append(probe);
				const colour = getComputedStyle(probe).backgroundColor;
				probe.remove();
				return colour;
			};
			const own = { pcard: colourOf('var(--card)'), ftCard: colourOf('var(--paper)') };
			return elements
				.filter((card) => getComputedStyle(card).backgroundColor !== (card.matches('.ft-card') ? own.ftCard : own.pcard))
				.map((card) => card.className);
		});
		expect(painted, path).toEqual([]);
	}
});
