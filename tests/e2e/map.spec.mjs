// The time slider of the map shows the places of one period, and the family's moves are drawn on request.
import { expect, test } from './support.mjs';

const markers = '#map .leaflet-marker-icon:not(.migr-arrow)';

const slide = (page, value) => page.locator('[data-map-year]').evaluate((input, v) => {
	input.value = String(v);
	input.dispatchEvent(new Event('input', { bubbles: true }));
}, value);

test('the time slider narrows the map to one century', async ({ page }) => {
	await page.goto('/mapa');
	await expect(page.locator(markers).first()).toBeVisible();
	const all = await page.locator(markers).count();
	const listed = page.locator('.place:visible');
	await expect(listed).toHaveCount(all);
	await expect(page.locator('[data-map-year]')).toBeHidden();

	await page.getByRole('button', { name: 'Století' }).click();
	const slider = page.locator('[data-map-year]');
	await expect(slider).toBeVisible();
	await expect(page.locator('[data-map-label]')).toHaveText(/^\d{4}–\d{4}$/);

	// Some century shows fewer places than all of them, and the list follows the map.
	const min = Number(await slider.getAttribute('min'));
	const max = Number(await slider.getAttribute('max'));
	const counts = [];
	for (let year = min; year <= max; year += 100) {
		await slide(page, year);
		const shown = await page.locator(markers).count();
		await expect(listed).toHaveCount(shown);
		counts.push(shown);
	}
	expect(Math.min(...counts)).toBeLessThan(all);

	await page.getByRole('button', { name: 'Vše' }).click();
	await expect(page.locator(markers)).toHaveCount(all);
});

test('the moves of the family are drawn on request', async ({ page }) => {
	await page.goto('/mapa');
	await expect(page.locator(markers).first()).toBeVisible();
	await expect(page.locator('#map path.leaflet-interactive')).toHaveCount(0);

	await page.getByLabel('Ukázat migrace').check();
	await expect(page.locator('#map path.leaflet-interactive').first()).toBeVisible();
	await expect(page.locator('#map .migr-arrow').first()).toBeAttached();

	await page.getByLabel('Ukázat migrace').uncheck();
	await expect(page.locator('#map path.leaflet-interactive')).toHaveCount(0);
});
