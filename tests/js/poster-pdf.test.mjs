import { describe, expect, it, vi } from 'vitest';
import { load } from './dom.mjs';

const menu = (cmyk = true) => `
	<details data-pdf-menu open>
		<summary>PDF</summary>
		<input type="radio" name="barvy" value="cmyk" form="poster-pdf"${cmyk ? ' checked' : ' disabled'}>
		<input type="radio" name="barvy" value="rgb" form="poster-pdf"${cmyk ? '' : ' checked'}>
		<input type="checkbox" name="spadavka" value="1" form="poster-pdf">
		<input type="checkbox" name="znacky" value="1" form="poster-pdf">
		<p data-pdf-size></p>
		<button type="submit" form="poster-pdf" data-pdf-submit>Stáhnout PDF</button>
		<p data-pdf-status></p>
	</details>
	<form id="poster-pdf" action="/predci/antonin-novak-2024/plakat.pdf" data-pdf-form data-width="297" data-height="210" data-bleed="3" data-slug="10">
		<input type="hidden" name="format" value="a4">
	</form>`;

const remembered = (choice) => (window) => window.localStorage.setItem('rk-poster-pdf', JSON.stringify(choice));

describe('poster PDF menu', () => {
	it('restores the remembered choices', () => {
		const window = load(menu(), { before: remembered({ barvy: 'rgb', spadavka: true, znacky: false }) });
		const $ = (sel) => window.document.querySelector(sel);

		expect($('input[value="rgb"]').checked).toBe(true);
		expect($('input[value="cmyk"]').checked).toBe(false);
		expect($('input[name="spadavka"]').checked).toBe(true);
		expect($('[data-pdf-size]').textContent).toBe('Plakát 297 × 210 mm (1:1), stránka 303 × 216 mm');
	});

	it('keeps a colour checked when the remembered one is no longer offered', () => {
		const window = load(menu(false), { before: remembered({ barvy: 'cmyk' }) });

		expect(window.document.querySelector('input[value="rgb"]').checked).toBe(true);
		expect(new window.FormData(window.document.getElementById('poster-pdf')).get('barvy')).toBe('rgb');
	});

	it('shows the server\'s message but not an error page', async () => {
		const respond = (body, status, type) => ({
			ok: false,
			status,
			redirected: false,
			headers: new Map([['Content-Type', type]]),
			text: () => Promise.resolve(body),
		});
		const fetch = vi.fn()
			.mockResolvedValueOnce(respond('PDF se nepodařilo vytvořit.', 500, 'text/plain; charset=utf-8'))
			.mockResolvedValueOnce(respond('<!doctype html><title>Nenalezeno</title>', 404, 'text/html; charset=utf-8'));
		const window = load(menu(), { before: (w) => { w.fetch = fetch; } });
		const form = window.document.getElementById('poster-pdf');
		const status = window.document.querySelector('[data-pdf-status]');
		const submit = () => form.dispatchEvent(new window.Event('submit', { cancelable: true }));

		submit();
		await vi.waitFor(() => expect(status.textContent).toBe('PDF se nepodařilo vytvořit.'));
		expect(fetch.mock.calls[0][0]).toContain('/plakat.pdf?');
		expect(fetch.mock.calls[0][0]).toContain('format=a4');
		expect(fetch.mock.calls[0][0]).toContain('barvy=cmyk');

		await vi.waitFor(() => expect(window.document.querySelector('[data-pdf-submit]').disabled).toBe(false));
		submit();
		await vi.waitFor(() => expect(fetch).toHaveBeenCalledTimes(2));
		await vi.waitFor(() => expect(status.textContent).toBe('PDF se nepodařilo vytvořit.'));
		expect(status.textContent).not.toContain('<!doctype');
	});
});
