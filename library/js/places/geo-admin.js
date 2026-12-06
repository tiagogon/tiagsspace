/**
 * Places in the admin (library/places/admin.php, README.md there).
 *
 * The notice: Confirm / No dot / Later answered in place (the same forms, posted with
 * ajax=1; without this script they post and come back to the page).
 *
 * The place's edit page: the box under the ACF fields. Use suggestion and the search
 * results only fill the fields (lat, lng, kind); Update saves them. The preview draws
 * the menu's own coast (land.json) in its own projection (projection.js, imported from
 * the versioned URL the page gives), the fields' spot as a dot, the waiting suggestion
 * as a ring, close up around the spot or the whole map.
 *
 * The Places screen: the overview map under the table (library/places/admin-list.php),
 * every confirmed place a dot and every suggestion a ring, each a link to its place.
 */

/* ---------- The coast, once per page ---------- */

const coasts = {};
const loadCoast = (projUrl, landUrl) => coasts[landUrl] || (coasts[landUrl] = Promise.all([
	import(projUrl),
	fetch(landUrl).then((r) => { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
]).then(([proj, land]) => {
	const level = Object.keys(land.line).sort((x, y) => x - y)[0];
	return { land, project: proj.projector(land), line: land.line[level] };
}).catch((e) => { delete coasts[landUrl]; throw e; }));   // a failed load is tried again on the next draw

/* ---------- The notice ---------- */

document.querySelectorAll('[data-tg-places-notice]').forEach((notice) => {
	notice.addEventListener('submit', (e) => {
		const form = e.target;
		const btn = e.submitter;
		if (!btn || !btn.value) { return; }
		e.preventDefault();
		const body = new FormData(form);
		body.set('answer', btn.value);
		body.set('ajax', '1');
		form.querySelectorAll('button').forEach((b) => { b.disabled = true; });
		fetch(form.action, { method: 'POST', body, credentials: 'same-origin' })
			.then((r) => r.json())
			.then((res) => {
				if (!res || !res.success) { throw new Error((res && res.data && res.data.message) || 'failed'); }
				if ('later' === btn.value) { notice.remove(); return; }
				const row = form.closest('li');
				if (row) { row.remove(); }
				if (!notice.querySelector('li')) { notice.remove(); }
			})
			.catch(() => {
				// Let the plain post say what went wrong (submit() sends no button: add its answer)
				const a = document.createElement('input');
				a.type = 'hidden';
				a.name = 'answer';
				a.value = btn.value;
				form.appendChild(a);
				form.submit();
			});
	});
});

/* ---------- The place's edit page ---------- */

const box = document.getElementById('tg-places-geo');
if (box) {
	const fields = JSON.parse(box.dataset.fields || '{}');
	const words = JSON.parse(box.dataset.words || '{}');
	const suggest = JSON.parse(box.dataset.suggest || 'null');
	const input = (name) => document.querySelector('[name="acf[' + fields[name] + ']"]');
	const lat = input('lat'), lng = input('lng'), kind = input('geo_kind');

	const fig = box.querySelector('.tg-places-geo__map');
	const draw = box.querySelector('.tg-places-geo__draw');
	const zoomBtn = box.querySelector('[data-zoom]');
	let whole = false;

	const num = (el) => (el && el.value !== '' && Number.isFinite(Number(el.value)) ? Number(el.value) : null);
	const spot = () => {
		const a = num(lat), b = num(lng);
		return a === null || b === null || (kind && kind.value === 'none') ? null : [a, b];
	};

	const load = () => loadCoast(box.dataset.projection, box.dataset.land);

	const render = () => {
		const here = spot();
		const ring = suggest ? [suggest.lat, suggest.lng] : null;
		const centre = here || ring;
		if (!centre) { fig.hidden = true; return; }
		load().then(({ land, project, line }) => {
			const vb = land.viewBox;
			const [cx, cy] = project(centre[0], centre[1]);
			const w = whole ? vb[2] : vb[2] / 7, h = whole ? vb[3] : vb[3] / 7;
			const box2 = whole ? vb : [cx - w / 2, cy - h / 2, w, h];
			const r = 4.5 * w / (draw.clientWidth || 330);   // 4.5 screen px at any zoom
			const mark = (p, cls) => {
				const [x, y] = project(p[0], p[1]);
				return '<circle class="' + cls + '" cx="' + x.toFixed(2) + '" cy="' + y.toFixed(2) + '" r="' + r.toFixed(2) + '"/>';
			};
			draw.innerHTML = '<svg viewBox="' + box2.map((n) => n.toFixed(2)).join(' ') + '" preserveAspectRatio="xMidYMid meet" aria-hidden="true">'
				+ '<path class="tg-places-geo__coast" d="' + line + '"/>'
				+ (ring && (!here || here[0] !== ring[0] || here[1] !== ring[1]) ? mark(ring, 'tg-places-geo__ring') : '')
				+ (here ? mark(here, 'tg-places-geo__dot') : '')
				+ '</svg>';
			fig.hidden = false;
			zoomBtn.textContent = whole ? words.close : words.whole;
			zoomBtn.setAttribute('aria-pressed', whole ? 'true' : 'false');
		}, () => { fig.hidden = true; });
	};

	const fill = (p) => {
		[[lat, p.lat], [lng, p.lng], [kind, p.kind || 'point']].forEach(([el, v]) => {
			if (!el) { return; }
			el.value = String(v);
			el.dispatchEvent(new Event('input', { bubbles: true }));
			el.dispatchEvent(new Event('change', { bubbles: true }));
		});
		whole = false;
		render();
	};

	[lat, lng, kind].forEach((el) => el && el.addEventListener('input', render));
	if (kind) { kind.addEventListener('change', render); }
	zoomBtn.addEventListener('click', () => { whole = !whole; render(); });
	const use = box.querySelector('[data-use-suggestion]');
	if (use && suggest) { use.addEventListener('click', () => fill(suggest)); }

	/* Search again */
	const q = box.querySelector('#tg-places-geo-q');
	const found = box.querySelector('.tg-places-geo__found');
	const list = box.querySelector('.tg-places-geo__results');
	const go = box.querySelector('[data-search]');
	const kindWord = (k) => (words.kinds && words.kinds[k]) || k;
	const search = () => {
		const text = q.value.trim();
		if (!text) { return; }
		found.textContent = words.searching;
		list.innerHTML = '';
		go.disabled = true;
		const body = new FormData();
		body.set('action', 'tiagsspace_place_geo_search');
		body.set('_nonce', box.dataset.nonce);
		body.set('term', box.dataset.term);
		body.set('q', text);
		fetch(box.dataset.ajax, { method: 'POST', body, credentials: 'same-origin' })
			.then((r) => r.json())
			.then((res) => {
				if (!res || !res.success) { throw new Error('failed'); }
				const results = res.data.results || [];
				found.textContent = results.length ? words.found.replace('%d', results.length) : words.found_none;
				results.forEach((p) => {
					const li = document.createElement('li');
					const b = document.createElement('button');
					b.type = 'button';
					b.className = 'button-link';
					b.textContent = p.label + ' (' + kindWord(p.kind) + ')';
					b.addEventListener('click', () => {
						fill(p);
						list.querySelectorAll('button').forEach((x) => x.removeAttribute('aria-current'));
						b.setAttribute('aria-current', 'true');
					});
					li.appendChild(b);
					list.appendChild(li);
				});
			})
			.catch(() => { found.textContent = words.search_fail; })
			.finally(() => { go.disabled = false; });
	};
	go.addEventListener('click', search);
	// Enter in the search field searches; it must not submit the place's form.
	q.addEventListener('keydown', (e) => {
		if (e.key === 'Enter') { e.preventDefault(); search(); }
	});

	render();
}

/* ---------- The Places screen: the overview ---------- */

const overview = document.getElementById('tg-places-overview');
if (overview) {
	const dots = JSON.parse(overview.dataset.dots || '[]');
	const draw = overview.querySelector('.tg-places-overview__draw');
	const esc = (t) => String(t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
	const render = () => loadCoast(overview.dataset.projection, overview.dataset.land).then(({ land, project, line }) => {
		const vb = land.viewBox;
		overview.hidden = false;
		const r = 4 * vb[2] / (draw.clientWidth || 600);   // 4 screen px
		// Rings first, dots over them
		const sorted = dots.slice().sort((a, b) => (b.ring ? 1 : 0) - (a.ring ? 1 : 0));
		draw.innerHTML = '<svg viewBox="' + vb.join(' ') + '" preserveAspectRatio="xMidYMid meet">'
			+ '<path class="tg-places-geo__coast" d="' + line + '" aria-hidden="true"/>'
			+ sorted.map((d) => {
				const [x, y] = project(d.lat, d.lng);
				return '<a href="' + esc(d.edit) + '" aria-label="' + esc(d.name) + '"><title>' + esc(d.name) + '</title>'
					+ '<circle class="' + (d.ring ? 'tg-places-geo__ring' : 'tg-places-geo__dot') + '" cx="' + x.toFixed(2) + '" cy="' + y.toFixed(2) + '" r="' + r.toFixed(2) + '"/></a>';
			}).join('')
			+ '</svg>';
	}, () => { overview.hidden = true; });
	render();
	let t = 0;
	window.addEventListener('resize', () => { clearTimeout(t); t = setTimeout(render, 150); });
}
