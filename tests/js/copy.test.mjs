import { describe, expect, it, vi } from 'vitest';
import { click, load } from './dom.mjs';

const body = '<input id="url" type="text" readonly value="https://rodokmen.test/s/abc.def">'
	+ '<button type="button" data-copy="#url">Kopírovat</button>';

const withClipboard = (writeText) => (w) => Object.defineProperty(w.navigator, 'clipboard', { value: { writeText }, configurable: true });

describe('copying a share link', () => {
	it('writes the link to the clipboard and says so', async () => {
		const writeText = vi.fn(() => Promise.resolve());
		const window = load(body, { before: withClipboard(writeText) });
		const button = window.document.querySelector('[data-copy]');
		click(window, button);
		await Promise.resolve();
		await Promise.resolve();

		expect(writeText).toHaveBeenCalledWith('https://rodokmen.test/s/abc.def');
		expect(button.textContent).toBe('Zkopírováno');
	});

	it('selects the link when the clipboard refuses', async () => {
		const window = load(body, { before: withClipboard(() => Promise.reject(new Error('denied'))) });
		const button = window.document.querySelector('[data-copy]');
		click(window, button);
		await new Promise((resolve) => setTimeout(resolve, 0));

		const input = window.document.querySelector('#url');
		expect(button.textContent).toBe('Stiskněte Ctrl+C');
		expect([input.selectionStart, input.selectionEnd]).toEqual([0, input.value.length]);
	});

	it('selects the link without a clipboard API', () => {
		const window = load(body);
		const button = window.document.querySelector('[data-copy]');
		click(window, button);

		expect(button.textContent).toBe('Stiskněte Ctrl+C');
	});
});
