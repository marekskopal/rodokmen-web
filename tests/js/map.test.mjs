import { describe, expect, it } from 'vitest';
import { click, load } from './dom.mjs';

// A stand-in for Leaflet that only remembers which layers are on the map.
const fakeLeaflet = (window) => {
	const layer = (kind, data) => {
		const self = {
			kind,
			data,
			map: null,
			addTo(map) { map.layers.add(self); self.map = map; return self; },
			remove() { if (self.map) self.map.layers.delete(self); self.map = null; return self; },
			bindPopup(html) { self.popup = html; return self; },
			setPopupContent(html) { self.popup = html; return self; },
			bindTooltip(text) { self.tooltip = text; return self; },
			openPopup() { return self; },
			on() { return self; },
			getLatLng() { return { lat: data[0], lng: data[1] }; },
		};
		return self;
	};
	window.L = {
		map() {
			return {
				layers: new Set(),
				hasLayer(l) { return this.layers.has(l); },
				fitBounds() {},
				setView() {},
				getZoom() { return 8; },
			};
		},
		tileLayer: () => ({ addTo() {} }),
		divIcon: (options) => options,
		marker: (latlng, options) => layer(options.interactive === false ? 'arrow' : 'marker', latlng),
		polyline: (points, options) => layer('line', { points, options }),
		layerGroup: (layers) => layer('group', layers),
	};
};

const person = (name, ev) => ({ name, y: '', url: `/osoba/${name}`, ev });
const places = [
	{ name: 'Uničov', lat: 49.77, lon: 17.12, ev: [1750, 1799], groups: [{ color: '#a33', people: [person('Matouš', [1750]), person('Jan', [1799])] }] },
	{ name: 'Litovel', lat: 49.7, lon: 17.08, ev: [1821, 1890], groups: [{ color: '#33a', people: [person('Josef', [1821, 1890])] }] },
	{ name: 'Konice', lat: 49.59, lon: 16.89, ev: [], groups: [{ color: '#3a3', people: [person('Neznámý', [])] }] },
];
const migrations = [
	{ from: 'Uničov', to: 'Litovel', color: '#33a', year: 1821, people: ['Josef'] },
	{ from: 'Konice', to: 'Litovel', color: '#3a3', year: null, people: ['Anna'] },
	{ from: 'Brno', to: 'Litovel', color: '#3a3', year: 1830, people: ['Nikdo'] },
];

const details = (p) => `<details class="place" data-place="${p.name}" data-ev="${p.ev.join(' ')}"><summary>${p.name}</summary><ul>${p.groups[0].people.map((x) => `<li data-ev="${x.ev.join(' ')}">${x.name}</li>`).join('')}</ul></details>`;
const page = `
	<div class="map-time" data-map-time>
		<button type="button" class="chip on" data-map-step="0">Vše</button>
		<button type="button" class="chip" data-map-step="100">Století</button>
		<button type="button" class="chip" data-map-step="10">Desetiletí</button>
		<label class="map-year" hidden><input type="range" data-map-year min="1700" max="1890" step="100" value="1700"><output data-map-label></output></label>
		<label><input type="checkbox" data-map-migrations> Ukázat migrace</label>
	</div>
	<div id="map" data-places='${JSON.stringify(places)}' data-migrations='${JSON.stringify(migrations)}'></div>
	<aside><p data-map-empty hidden>Nic</p>${places.map(details).join('')}</aside>`;

// Capture the map the script creates.
const loadPage = ({ restoreChecked = false } = {}) => {
	let map;
	const window = load(page, {
		before: (w) => {
			fakeLeaflet(w);
			if (restoreChecked) w.document.querySelector('[data-map-migrations]').checked = true;
			const create = w.L.map;
			w.L.map = (...args) => { map = create(...args); return map; };
		},
	});
	const doc = window.document;
	const kinds = (kind) => [...map.layers].filter((l) => l.kind === kind);
	return {
		window,
		doc,
		slider: doc.querySelector('[data-map-year]'),
		markers: () => kinds('marker').map((m) => places.find((p) => p.lat === m.data[0]).name).sort(),
		lines: () => kinds('group').map((g) => g.data[0].tooltip),
		listed: () => [...doc.querySelectorAll('.place')].filter((d) => !d.hidden).map((d) => d.dataset.place).sort(),
		chip: (step) => doc.querySelector(`[data-map-step="${step}"]`),
	};
};

const slide = (window, slider, value) => {
	slider.value = String(value);
	slider.dispatchEvent(new window.Event('input', { bubbles: true }));
};

describe('map time slider', () => {
	it('shows every place at first, with the slider hidden', () => {
		const { doc, markers, listed } = loadPage();

		expect(markers()).toEqual(['Konice', 'Litovel', 'Uničov']);
		expect(listed()).toEqual(['Konice', 'Litovel', 'Uničov']);
		expect(doc.querySelector('.map-year').hidden).toBe(true);
	});

	it('shows only the places with an event in the chosen century', () => {
		const { window, doc, slider, markers, listed, chip } = loadPage();

		click(window, chip(100));
		expect(doc.querySelector('.map-year').hidden).toBe(false);
		expect(doc.querySelector('[data-map-label]').textContent).toBe('1700–1799');
		expect(markers()).toEqual(['Uničov']);
		expect(listed()).toEqual(['Uničov']);
		expect(chip(100).classList.contains('on')).toBe(true);
		expect(chip(0).classList.contains('on')).toBe(false);

		slide(window, slider, 1800);
		expect(markers()).toEqual(['Litovel']);
		expect(listed()).toEqual(['Litovel']);
		expect(doc.querySelector('[data-map-empty]').hidden).toBe(true);
	});

	it('hides the people outside the window and says when no place is left', () => {
		const { window, doc, slider, markers, chip } = loadPage();

		click(window, chip(10));
		slide(window, slider, 1790);
		const people = [...doc.querySelectorAll('.place[data-place="Uničov"] li')].map((li) => [li.textContent, li.hidden]);
		expect(people).toEqual([['Matouš', true], ['Jan', false]]);

		slide(window, slider, 1700);
		expect(markers()).toEqual([]);
		expect(doc.querySelector('[data-map-empty]').hidden).toBe(false);
	});

	it('snaps the slider to the decade or century', () => {
		const { window, slider, chip, doc } = loadPage();

		click(window, chip(10));
		slide(window, slider, 1820);
		expect(doc.querySelector('[data-map-label]').textContent).toBe('1820–1829');

		click(window, chip(100));
		expect(slider.value).toBe('1800');
		expect(slider.step).toBe('100');

		// 1850 lies nearer to 1900, but its century starts in 1800.
		click(window, chip(10));
		slide(window, slider, 1850);
		click(window, chip(100));
		expect(slider.value).toBe('1800');
	});

	it('draws the moves at once when the browser restored the checked box', () => {
		const { lines } = loadPage({ restoreChecked: true });

		expect(lines()).toEqual(['Uničov → Litovel: Josef', 'Konice → Litovel: Anna']);
	});

	it('draws the moves of the family when asked, only those in the window', () => {
		const { window, doc, slider, lines, chip } = loadPage();
		const toggle = doc.querySelector('[data-map-migrations]');

		expect(lines()).toEqual([]);
		toggle.checked = true;
		toggle.dispatchEvent(new window.Event('change', { bubbles: true }));
		// Brno is not on the map: no line from it.
		expect(lines()).toEqual(['Uničov → Litovel: Josef', 'Konice → Litovel: Anna']);

		click(window, chip(100));
		slide(window, slider, 1800);
		expect(lines()).toEqual(['Uničov → Litovel: Josef']);

		slide(window, slider, 1700);
		expect(lines()).toEqual([]);

		toggle.checked = false;
		toggle.dispatchEvent(new window.Event('change', { bubbles: true }));
		click(window, chip(0));
		expect(lines()).toEqual([]);
	});
});
