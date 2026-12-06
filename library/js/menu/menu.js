/**
 * The menu: one register, six ways in (Series · Time · Place · Medium · Links · About).
 * Read library/menu/README.md first.
 *
 * The server decides every row (library/menu/rows.php); this script only draws them.
 * The frame is printed by library/menu/render.php: #site-menu (data-src: the REST
 * route, data-tab / data-key: the tab that opens first and the row marked,
 * data-words: every word). The plus at the top right of the header (and the folder, when
 * there is one: a link to the Index page) is turned here into the menu's button. The sheet
 * comes in from the right (half the window from lg, the whole of it below), its tabs in a
 * row at its top left (.menu-ways, an icon each); the page stays in view beside it.
 *
 * Motion values live in the stylesheet (_region-menu.scss, custom properties on
 * .menu) and are read once here, so they are set in one place.
 */

const DATA_VERSION = 7;   // library/menu/data.php, TIAGSSPACE_MENU_DATA_VERSION
const GAP = 2;            // px between the pictures of a strip (.menu-strip's gap)

const esc = (t) => String(t == null ? '' : t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const fmt = (s, ...a) => String(s || '').replace(/%(?:(\d)\$)?s/g, (m, n) => esc(a[n ? n - 1 : 0]));
const range = (a, b) => (a == null || a === '' ? '' : (a === b || !b ? String(a) : a + '–' + b));

export function createMenu(root, toggle) {
	const html = document.documentElement;
	const words = JSON.parse(root.dataset.words || '{}');
	const H = words.heads || {};
	const panel = root.querySelector('.menu__panel');
	const head = root.querySelector('.menu__head');
	// The tabs: one row at the top of the sheet (Series … Medium, Links, About): the slides
	// and swipes follow its order
	const tablists = Array.from(root.querySelectorAll('.menu-ways'));
	const tabs = tablists.flatMap((l) => Array.from(l.querySelectorAll('[role="tab"]')));
	// The second way in: the lines at the top right (it opens on Links)
	const lines = document.querySelector('#site-header .menu-lines');
	const START = { tab: root.dataset.tab || 'series', key: root.dataset.key || '' };
	const state = { open: false, tab: START.tab, sort: null, data: null, loading: null, focusMarked: false,
		map: null, mapBusy: false, pointed: undefined, tapped: undefined, centerTimer: 0, restoring: null, last: null };
	let page = null;   // the page on screen (.menu__page in the panel): the tab's table, and the map

	/* ---------- Motion: the stylesheet's values ---------- */
	const css = getComputedStyle(root);
	const time = (name, fallback) => {
		const v = css.getPropertyValue(name).trim();
		const n = parseFloat(v);
		return isNaN(n) ? fallback : (/ms$/.test(v) ? n : n * 1000);
	};
	const M = {
		open: time('--menu-open', 600),
		close: time('--menu-close', 350),
		move: time('--menu-move', 700),   // the sheet and the pages from tab to tab: one movement
		moveEase: css.getPropertyValue('--menu-move-ease').trim() || 'cubic-bezier(.45, 0, .2, 1)',
		stagger: time('--menu-stagger', 50),
		rise: parseFloat(css.getPropertyValue('--menu-rise')) || 0,
		ease: css.getPropertyValue('--menu-ease').trim() || 'ease-out'
	};
	const still = () => matchMedia('(prefers-reduced-motion: reduce)').matches;
	// Phones: a plain list, one line per row, no pictures (Tiago, 5 Dec 2026: too much to look
	// at and to load); the Place map waits behind its own line
	const PHONE = matchMedia('(max-width: 575.98px)');
	const HOVER = matchMedia('(hover: hover)'), NO_HOVER = matchMedia('(hover: none)');
	// The device asks to save data (Data Saver, Low Data Mode): the strips keep their still
	// pictures, no moving picture is written or fetched (Tiago, 5 Dec 2026)
	const LEAN = matchMedia('(prefers-reduced-data: reduce)');
	const saveData = () => !!(navigator.connection && navigator.connection.saveData) || LEAN.matches;
	const phone = () => PHONE.matches;

	/* ---------- Data ---------- */
	// The data is kept for the tab's life in sessionStorage too, as the text it came as, after
	// its address (which carries the data's version): the next page draws the menu at once,
	// without waiting for the network (the menu kept open across pages, restore() below).
	const CACHE = 'tiagsspace-menu-data';
	const valid = (d) => d && d.version === DATA_VERSION && d.tabs;
	function cached() {
		try {
			const raw = sessionStorage.getItem(CACHE) || '';
			const cut = raw.indexOf('\n');
			if (cut < 0 || raw.slice(0, cut) !== root.dataset.src) { return null; }
			const d = JSON.parse(raw.slice(cut + 1));
			return valid(d) ? d : null;
		} catch (e) { return null; }
	}
	function load() {
		if (!state.data) { state.data = cached(); }
		if (state.data) { return Promise.resolve(state.data); }
		if (!state.loading) {
			state.loading = fetch(root.dataset.src, { headers: { Accept: 'application/json' } })
				.then((r) => { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.text(); })
				.then((text) => {
					const d = JSON.parse(text);
					if (!valid(d)) { throw new Error('menu data version'); }
					state.data = d;
					try { sessionStorage.setItem(CACHE, root.dataset.src + '\n' + text); } catch (e) { /* full or off: the network next time */ }
					return d;
				})
				.catch((e) => { state.loading = null; throw e; });
		}
		return state.loading;
	}

	/* ---------- Strips: the latest sets' pictures, whole, at one height ---------- */
	// Every picture leads to the row's page, never to a single set (Tiago, 3 Dec 2026).
	// fitStrips() runs them to the column's edge; "+N" stands at the right, where they fade out
	// (the pictures ride on a track inside a view, which the fade's mask is on).
	function strip(r) {
		if (phone()) { return ''; }   // nothing written, so nothing asked for
		const sets = state.data.sets || {};
		const items = (r.sets || []).map((id) => sets[id]).filter((s) => s && s.image);
		const total = r.pictures || items.length;
		return '<div class="menu-strip" data-total="' + total + '" aria-hidden="true"><div class="menu-strip__view"><div class="menu-strip__track">' + items.map((s) => {
			const w = s.image.w || 480, h = s.image.h || 360;
			return '<a href="' + esc(r.url) + '" class="menu-strip__i menu-to-archive" tabindex="-1" style="--ar:' + w + '/' + h + '">'
				+ '<img src="' + esc(s.image.src) + '" alt="" width="' + w + '" height="' + h + '" loading="lazy" decoding="async" fetchpriority="low">'
				+ (s.teaser && !saveData() ? '<video class="menu-strip__vid" muted loop playsinline disablepictureinpicture preload="none" data-src="' + esc(s.teaser.src) + '"></video>' : '')
				+ '</a>';
		}).join('') + '</div></div><a href="' + esc(r.url) + '" class="menu-strip__more menu-to-archive" tabindex="-1" hidden></a></div>';
	}

	// Every column but the pictures' is as wide as its widest cell, so the gap between columns is
	// the cells' own 1em everywhere (Tiago, 5 Dec 2026; the columns had fixed widths). An unseen
	// copy of the table is laid out at its natural widths, rows behind a "+" included (opening
	// one never moves the columns), the strips left out; its heads give the widths.
	function fitColumns(force) {
		if (!page || phone()) { return; }   // phones: a list, no columns
		page.querySelectorAll('table.menu-table').forEach((t) => {
			const cols = t.querySelectorAll('col');
			if (cols.length < 2 || (!force && t.dataset.cols)) { return; }
			const m = t.cloneNode(true);
			m.classList.add('menu-table--measure');
			m.querySelector('colgroup').remove();
			m.querySelectorAll('tr[hidden]').forEach((tr) => { tr.hidden = false; });
			m.querySelectorAll('td.menu-table__im').forEach((td) => { td.textContent = ''; });
			t.after(m);
			const widths = Array.from(m.querySelectorAll('thead th'), (th) => th.getBoundingClientRect().width).slice(0, -1);
			m.remove();
			if (!widths[0]) { return; }   // not laid out as a table (phones: a grid), or not shown yet
			widths.forEach((w, k) => { cols[k].style.width = Math.ceil(w) + 'px'; });
			t.dataset.cols = '1';
		});
	}

	// "+N"'s width without laying out each label: its digits are tabular, so it is the "+" and
	// its padding plus one digit's width per digit. Two unseen labels are measured once ("+0" and
	// "+" with ten digits) and kept until the fonts arrive (fitStrips(true) below).
	let label = null;
	function labelMetrics() {
		if (label) { return label; }
		const probe = (t) => {
			const a = document.createElement('a');
			a.className = 'menu-strip__more';
			a.style.cssText = 'visibility:hidden;left:0;right:auto';
			a.textContent = t;
			panel.appendChild(a);
			return a;
		};
		const one = probe('+0'), ten = probe('+0000000000');
		const w1 = one.getBoundingClientRect().width, w10 = ten.getBoundingClientRect().width;
		one.remove();
		ten.remove();
		const digit = (w10 - w1) / 9;
		if (!w1) { return { plus: 0, digit: 0 }; }   // not shown yet: measured next time
		label = { plus: w1 - digit, digit };
		return label;
	}
	const labelWidth = (n) => Math.ceil(label.plus + String(n).length * label.digit);

	// Only the page on screen (never one leaving in a slide), in two passes: every strip's box is
	// read, then every strip is written, so the browser lays the page out once, not once a row.
	function fitStrips(force) {
		fitColumns(force);
		if (!page) { return; }
		const todo = [];
		const strips = page.querySelectorAll('.menu-strip');
		if (!strips.length) { return; }
		labelMetrics();
		if (!label) { return; }
		strips.forEach((st) => {
			const W = st.clientWidth, Ht = st.clientHeight;
			if (!W || !Ht) { return; }   // in a hidden row: fitted when it opens
			const key = W + 'x' + Ht;
			if (!force && st.dataset.fit === key) { return; }
			// a strip that has slid keeps every picture (below): only its round may change
			todo.push([st, W, Ht, key, slides.has(st) ? period(st) : 0]);
		});
		todo.forEach(([st, W, Ht, key, P]) => {
			st.dataset.fit = key;
			if (P) { setPeriod(st, P); return; }
			const items = st.querySelectorAll('.menu-strip__i');
			const total = +st.dataset.total || items.length;
			// The pictures run to the column's edge, the last one cut there; "+N" stands at the right
			// end, where they fade into the paper, so every strip ends in the same place (Tiago,
			// 5 Dec 2026). N counts what is not wholly clear of the fade, which is as wide as "+N"
			// at its widest.
			const more = st.querySelector('.menu-strip__more');
			const clear = W - labelWidth(total);
			let x = 0, n = 0, whole = 0;
			for (; n < items.length; n++) {
				const [w, h] = items[n].style.getPropertyValue('--ar').split('/').map(Number);
				const at = x + (n ? GAP : 0);
				if (at >= W) { break; }
				x = at + Ht * w / h;
				if (x <= clear) { whole = n + 1; }
			}
			items.forEach((a, k) => { a.hidden = k >= n; });
			const all = n === items.length && total <= items.length && x <= W;   // everything shows: no "+N"
			const left = total - whole;
			const shows = !all && left > 0;
			more.textContent = '+' + left;
			more.hidden = !shows;
			// The pictures fade out under "+N" (a mask on .menu-strip__view, _region-menu.scss)
			st.classList.toggle('has-more', shows);
			if (shows) { st.style.setProperty('--more-w', labelWidth(left) + 'px'); }
		});
	}
	/* ---------- The row pointed at slides, slowly, like a departures board ---------- */
	// Pointing at a row with a mouse, its pictures travel gently from right to left, round and round;
	// pointing at another, the first stops where it is and the new one goes on from where it
	// last stopped (Tiago, 5 Dec 2026). Mouse and pen only; none under reduced motion. The first
	// time, the strip shows all its pictures and a copy of them follows (no video in the copy),
	// so the loop has no seam: the track moves left, and after one round (period) the copy stands
	// exactly where the pictures began. The motion is one Web Animation per strip, played while
	// its row is pointed at and paused when it is left: the browser moves it on its own thread,
	// and a paused animation keeps its place, so a row goes on from where it stopped (kept until
	// the tab is drawn again).
	const SLIDE_SPEED = 18;   // px a second
	const slides = new WeakMap();   // a looped strip: its animation
	let sliding = null;             // the strip moving now
	function loopStrip(st) {
		if (slides.has(st)) { return slides.get(st); }
		const track = st.querySelector('.menu-strip__track');
		const items = Array.from(track.children);
		if (!items.length) { return null; }
		const more = st.querySelector('.menu-strip__more');
		if (more.hidden) { return null; }   // everything already shows: nothing to slide to
		items.forEach((a) => { a.hidden = false; });
		items.forEach((a) => {
			const c = a.cloneNode(true);
			c.querySelectorAll('video').forEach((v) => v.remove());
			track.appendChild(c);
		});
		const P = period(st);
		const anim = track.animate(slideFrames(P), { duration: Math.max(1, P / SLIDE_SPEED * 1000), iterations: Infinity, easing: 'linear' });
		anim.pause();
		slides.set(st, anim);
		return anim;
	}
	function period(st) {
		const track = st.querySelector('.menu-strip__track');
		const half = track.children.length / 2;
		return track.children[half].offsetLeft - track.children[0].offsetLeft;
	}
	const slideFrames = (P) => [{ transform: 'translateX(0)' }, { transform: 'translateX(' + (-P) + 'px)' }];
	// A new period (the strip refitted): the same speed, the pictures where they were
	function setPeriod(st, P) {
		const anim = slides.get(st);
		if (!anim || !P) { return; }
		const duration = P / SLIDE_SPEED * 1000;
		const was = anim.effect.getTiming().duration;
		if (was === duration) { return; }
		const at = was > 1 ? (anim.currentTime % was) / was : 0;
		anim.effect.setKeyframes(slideFrames(P));
		anim.effect.updateTiming({ duration });
		anim.currentTime = at * duration;
	}
	function slideOn(st) {
		if (st === sliding) { return; }
		if (sliding && slides.has(sliding)) { slides.get(sliding).pause(); }
		sliding = null;
		if (!st || still() || !state.open) { return; }
		const anim = loopStrip(st);
		if (!anim) { return; }
		sliding = st;
		anim.play();
	}
	panel.addEventListener('pointerover', (e) => {
		if (e.pointerType !== 'mouse' && e.pointerType !== 'pen') { return; }
		const tr = e.target.closest('tbody tr');
		slideOn(tr ? tr.querySelector('.menu-strip') : null);
	});
	panel.addEventListener('pointerleave', () => slideOn(null));

	// Only a change of the panel's width changes a strip (rows opened or closed fit their own)
	let fitRaf = 0, fitW = 0;
	new ResizeObserver(([e]) => {
		const w = Math.round(e.contentRect.width);
		if (w === fitW) { return; }
		fitW = w;
		cancelAnimationFrame(fitRaf);
		fitRaf = requestAnimationFrame(() => fitStrips(false));
	}).observe(panel);
	if (document.fonts) { document.fonts.ready.then(() => { label = null; fitStrips(true); }); }

	// The pictures fade in once loaded, as every picture on the page (a capture listener: load
	// does not bubble). One already in the browser's cache, there with the page or within a
	// moment of it, is simply there (is-instant): no fade over and over on each opening.
	let pageShownAt = 0;
	['load', 'error'].forEach((t) => root.addEventListener(t, (e) => {
		if (e.target.tagName !== 'IMG') { return; }
		if (performance.now() - pageShownAt < 80) { e.target.classList.add('is-instant'); }
		e.target.classList.add('is-loaded');
	}, true));
	function picturesThere(el) {
		pageShownAt = performance.now();
		el.querySelectorAll('.menu-strip img').forEach((i) => { if (i.complete && i.naturalWidth) { i.classList.add('is-loaded', 'is-instant'); } });
	}

	/* ---------- Moving pictures: only while the menu is open and they are in view ---------- */
	const vidIO = new IntersectionObserver((entries) => entries.forEach((e) => {
		const v = e.target;
		if (e.isIntersecting && state.open && !still()) {
			if (!v.getAttribute('src')) { v.src = v.dataset.src; }
			const p = v.play();
			if (p) { p.catch(() => {}); }
		} else if (!v.paused) {
			v.pause();
		}
	}), { root, rootMargin: '200px 0px' });
	root.addEventListener('playing', (e) => { if (e.target.classList && e.target.classList.contains('menu-strip__vid')) { e.target.classList.add('is-playing'); } }, true);
	const videos = () => panel.querySelectorAll('video.menu-strip__vid');
	function watchVideos() { if (page) { page.querySelectorAll('video.menu-strip__vid').forEach((v) => { vidIO.unobserve(v); vidIO.observe(v); }); } }
	function stopVideos() { videos().forEach((v) => { vidIO.unobserve(v); v.pause(); }); }
	// Firefox keeps a page in its back/forward cache only if no download is still open:
	// leaving by a link, the moving pictures let go of theirs (as the archive teasers,
	// footer.php). They come back if the page is not left after all.
	let parkTimer = 0;
	function park() {
		videos().forEach((v) => {
			vidIO.unobserve(v);
			v.pause();
			v.classList.remove('is-playing');
			if (v.getAttribute('src')) { v.removeAttribute('src'); v.load(); }
		});
		clearTimeout(parkTimer);
		parkTimer = setTimeout(() => { if (state.open) { watchVideos(); } }, 1500);
	}
	// Docked, the menu goes on to the next page open: its pictures stay as they are (Firefox then
	// reloads on Back, and the menu opens again from the history entry, restore())
	root.addEventListener('pointerdown', (e) => {
		if (docked()) { return; }
		if (e.button === 0 && !e.metaKey && !e.ctrlKey && !e.shiftKey && e.target.closest('a[href]:not([target])')) { park(); }
	});
	root.addEventListener('keydown', (e) => {
		if (e.key === 'Enter' && !docked() && e.target.closest('a[href]:not([target])')) { park(); }
	});

	/* ---------- The tables ---------- */
	const kidsOf = (rows) => new Set(rows.filter((r) => r.parent).map((r) => r.parent));
	function depths(rows) {
		const d = {};
		rows.forEach((r) => { d[r.key] = r.parent ? (d[r.parent] || 0) + 1 : 0; });
		return d;
	}
	const cell = (cls, inner) => '<td class="menu-table__' + cls + '">' + inner + '</td>';
	const isMarked = (tab, r) => tab === START.tab && String(r.key) === START.key;
	function rowStart(r, depth, cls) {
		return '<tr class="menu-row' + (cls || '') + '" data-key="' + esc(r.key) + '"'
			+ (r.parent ? ' data-parent="' + esc(r.parent) + '" hidden' : '')
			+ (depth ? ' style="--menu-depth:' + depth + '"' : '') + '>';
	}
	// The "+" / "−" stands after the name (Tiago, 5 Dec 2026), so the rows it opens read as nested under it
	function nameCell(tab, r, after) {
		return '<td class="menu-table__name">'
			+ '<a href="' + esc(r.url) + '" class="menu-to-archive"' + (isMarked(tab, r) ? ' aria-current="page"' : '') + '>' + esc(r.name) + '</a>' + (after || '') + '</td>';
	}
	const twist = (r, label) => '<button type="button" class="menu-tw" aria-expanded="false" data-open="' + esc(r.key) + '" aria-label="' + label + '"><span aria-hidden="true">+</span></button>';
	// The pictures' column has no word on screen (Tiago, 4 Dec 2026): the strip says it; screen readers still get one
	const imagesHead = '<span class="sr-only">' + esc(H.images) + '</span>';
	// The years: one column, "2020–2022", its head empty on screen (Tiago, 5 Dec 2026; before, From and To)
	const yearsHead = '<span class="sr-only">' + esc(H.years) + '</span>';
	function table(mod, cols, heads, body) {
		return '<table class="menu-table menu-table--' + mod + '">'
			+ '<colgroup>' + cols.map((w) => '<col' + (w ? ' style="width:' + w + '"' : '') + '>').join('') + '</colgroup>'
			+ '<thead><tr>' + heads.map((h) => '<th scope="col"' + (h[1] ? ' class="menu-table__' + h[1] + '"' : '') + (h[2] || '') + '>' + h[0] + '</th>').join('') + '</tr></thead>'
			+ '<tbody>' + body + '</tbody></table>';
	}

	// Series: the open series, the Log and its branches (behind its "+"), the closed series
	function tableSeries(rows) {
		const kids = kidsOf(rows), d = depths(rows);
		const body = rows.map((r) => rowStart(r, d[r.key], ' is-archive')
			+ nameCell('series', r, kids.has(r.key) ? twist(r, fmt(words.open, r.name)) : '')
			+ cell('yr', range(r.from, r.to))
			+ cell('im', strip(r)) + '</tr>').join('');
		return table('series', ['9em', '6em', ''], [[esc(H.series)], [yearsHead, 'yr'], [imagesHead]], body);
	}

	// Time: a row per year posted, its months behind its "+", nested under it in the same column
	// (Tiago, 5 Dec 2026: no Month column)
	function tableTime(rows) {
		const kids = kidsOf(rows);
		const body = rows.map((r) => rowStart(r, r.parent ? 1 : 0, ' is-archive')
			+ nameCell('time', r, kids.has(r.key) ? twist(r, fmt(words.openMonths, r.name)) : '')
			+ cell('im', strip(r)) + '</tr>').join('');
		return table('time', ['6em', ''], [[esc(H.year)], [imagesHead]], body);
	}

	// Place: the table, most sets first (the name's head re-sorts by name), then the map (menu-map.js).
	// No Sets column on Time, Place and Medium (Tiago, 4 Dec 2026): the strip and its "+N" show how many.
	const SORTS = { name: (r) => r.name, n: (r) => r.count };
	function placeTable(rows) {
		const sort = state.sort || { k: 'n', dir: -1 };
		const val = SORTS[sort.k] || SORTS.n;
		const sorted = rows.slice().sort((x, y) => {
			const a = val(x), b = val(y);
			return (typeof a === 'string' ? a.localeCompare(b) : a - b) * sort.dir || String(x.name).localeCompare(y.name);
		});
		const th = (label, k, cls) => [
			'<button type="button" data-sort="' + k + '">' + esc(label) + '</button>', cls,
			' aria-sort="' + (sort.k === k ? (sort.dir > 0 ? 'ascending' : 'descending') : 'none') + '"'
		];
		const body = sorted.map((r) => rowStart(r, 0, ' is-archive') + nameCell('place', r)
			+ cell('yr', range(r.from, r.to))
			+ cell('im', strip(r)) + '</tr>').join('');
		return table('place', ['12em', '6em', ''], [th(H.place, 'name'), [yearsHead, 'yr'], [imagesHead]], body);
	}
	const mapFigure = () => '<figure class="menu-map" aria-label="' + esc((words.map || {}).places) + '"></figure>';
	// Phones: the list fills the screen, the map comes when asked: its line ("Map +") held at
	// the top opens it, held at the bottom as elsewhere; nothing is fetched or drawn before
	const mapLine = () => '<p class="menu-mapline"><button type="button" class="menu-mapline__tw" data-map-tw aria-expanded="false" aria-label="' + esc((words.map || {}).show) + '">'
		+ esc((words.map || {}).name) + '<span class="menu-tw" aria-hidden="true">+</span></button></p>';
	const tablePlace = (rows) => '<div class="menu-place">' + (phone() ? mapLine() + placeTable(rows) : placeTable(rows) + mapFigure()) + '</div>';
	function phoneMap(on) {
		const btn = page && page.querySelector('[data-map-tw]');
		if (!btn) { return; }   // from 576 up the map is always there: what phones chose is kept
		state.phoneMap = on;
		const W = words.map || {};
		btn.setAttribute('aria-expanded', on ? 'true' : 'false');
		btn.setAttribute('aria-label', on ? W.hide : W.show);
		btn.querySelector('span').textContent = on ? '−' : '+';
		const fig = page.querySelector('.menu-map');
		if (on && !fig) {
			page.querySelector('.menu-place').insertAdjacentHTML('beforeend', mapFigure());
			drawMap();
		} else if (!on && fig) {
			dropMap();
			fig.remove();
			placeFocus(null);
		}
		holdWatch();
	}

	// Medium: the tree, alphabetical at each level; a kind behind its parent's "+"
	function tableMedium(rows) {
		const kids = kidsOf(rows), d = depths(rows);
		const body = rows.map((r) => rowStart(r, d[r.key], ' is-archive')
			+ nameCell('medium', r, kids.has(r.key) ? twist(r, fmt(words.openKinds, r.name)) : '')
			+ cell('yr', range(r.from, r.to))
			+ cell('im', strip(r)) + '</tr>').join('');
		return table('medium', ['11em', '6em', ''], [[esc(H.medium)], [yearsHead, 'yr'], [imagesHead]], body);
	}

	// Links and About: the names alone, at the right of the page; no column heads, no line, no
	// types, no addresses (Tiago, 4 Dec 2026: keep them that simple)
	function tableLinks(rows) {
		const body = rows.map((r, k) => {
			// Outside the site: a new tab (the whole row too, through its name's link)
			const out = r.external ? ' target="_blank" rel="noopener"' : '';
			const away = r.external || /^mailto:/.test(r.url) ? ' is-external' : '';
			return '<tr class="menu-row is-link' + away + '" data-key="link-' + k + '">'
				+ '<td class="menu-table__name"><a href="' + esc(r.url) + '"' + out + '>' + esc(r.name) + '</a></td></tr>';
		}).join('');
		return '<table class="menu-table menu-table--links"><tbody>' + body + '</tbody></table>';
	}

	// About: the Index, the About page and the email, in Links' rows
	const TABLES = { series: tableSeries, time: tableTime, place: tablePlace, medium: tableMedium, links: tableLinks, about: tableLinks };

	/* ---------- A "+" opens and closes gently ---------- */
	// The rows below glide to their new place while the new rows fade in one after another;
	// closing, the rows fade out first, then the rows below glide up. Instant under reduced motion.
	const FOLDING = new WeakMap();   // a parent row whose rows are fading out: { timer, rows }
	function rowsAfter(tr) {
		const out = [];
		for (let r = tr.nextElementSibling; r && out.length <= 60; r = r.nextElementSibling) {   // far enough below the window
			if (!r.hidden) { out.push(r); }
		}
		return out;
	}
	function glide(rows, tops) {
		rows.forEach((r, k) => {
			const dy = tops[k] - r.getBoundingClientRect().top;
			if (dy) { r.animate([{ transform: 'translateY(' + dy + 'px)' }, { transform: 'none' }], { duration: M.open * 0.8, easing: M.ease }); }
		});
	}
	const stopAnims = (rows) => rows.forEach((r) => r.getAnimations().forEach((a) => a.cancel()));
	function unfold(parent, kids) {
		const was = FOLDING.get(parent);   // opened again while closing: the closing stops where it is
		if (was) { clearTimeout(was.timer); FOLDING.delete(parent); stopAnims(was.rows); was.rows.forEach((r) => { if (!kids.includes(r)) { r.hidden = true; } }); }
		if (still()) { kids.forEach((r) => { r.hidden = false; }); fitStrips(false); return; }
		const below = rowsAfter(parent).filter((r) => !kids.includes(r));
		stopAnims(below.concat(kids));
		const tops = below.map((r) => r.getBoundingClientRect().top);
		kids.forEach((r) => { r.hidden = false; });
		fitStrips(false);
		glide(below, tops);
		kids.forEach((r, k) => r.animate(
			[{ opacity: 0, transform: 'translateY(' + M.rise + 'px)' }, { opacity: 1, transform: 'none' }],
			{ duration: M.open, easing: M.ease, delay: Math.min(k, 12) * M.stagger, fill: 'backwards' }));
	}
	function fold(parent, rows) {
		if (still() || !rows.length) { rows.forEach((r) => { r.hidden = true; }); return; }
		stopAnims(rows);
		rows.forEach((r) => r.animate([{ opacity: 1 }, { opacity: 0 }], { duration: M.close, easing: M.ease, fill: 'forwards' }));
		FOLDING.set(parent, { rows, timer: setTimeout(() => {
			FOLDING.delete(parent);
			const below = rowsAfter(parent).filter((x) => !rows.includes(x));
			const tops = below.map((x) => x.getBoundingClientRect().top);
			stopAnims(rows);
			rows.forEach((x) => { x.hidden = true; });
			glide(below, tops);
		}, M.close) });
	}
	function setTwist(btn, open) {
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		btn.querySelector('span').textContent = open ? '−' : '+';
	}
	const childRows = (key) => Array.from(page.querySelectorAll('tr[data-parent="' + CSS.escape(key) + '"]'));
	// The marked row may sit behind a "+" (a Log branch, a month, a kind): its parents open at
	// once. Its own rows stay behind its "+": only the "+" opens rows (Tiago, 5 Dec 2026)
	function openToMarked(tab) {
		if (tab !== START.tab || !START.key) { return; }
		const chain = [];
		let tr = page.querySelector('tr[data-key="' + CSS.escape(START.key) + '"]');
		while (tr && tr.dataset.parent) {
			chain.unshift(tr.dataset.parent);
			tr = page.querySelector('tr[data-key="' + CSS.escape(tr.dataset.parent) + '"]');
		}
		chain.forEach((key) => {
			childRows(key).forEach((r) => { r.hidden = false; });
			const btn = page.querySelector('[data-open="' + CSS.escape(key) + '"]');
			if (btn) { setTwist(btn, true); }
		});
	}

	// Series opens with the Log's branches showing; every other "+" starts shut, Medium's too
	// (Tiago, 5 Dec 2026)
	function openDefaults(tab) {
		if (tab !== 'series') { return; }
		page.querySelectorAll('tbody tr:not([data-parent]) [data-open]').forEach((btn) => {
			setTwist(btn, true);
			childRows(btn.dataset.open).forEach((r) => { r.hidden = false; });
		});
	}
	// The "+" rows exactly as they were left: those listed open, every other one shut (a row
	// shows only when its parent is open and showing; parents come first in the table)
	function setOpenRows(keys) {
		const open = new Set(keys);
		page.querySelectorAll('[data-open]').forEach((b) => setTwist(b, open.has(b.dataset.open)));
		page.querySelectorAll('tbody tr[data-parent]').forEach((tr) => {
			const p = page.querySelector('tr[data-key="' + CSS.escape(tr.dataset.parent) + '"]');
			tr.hidden = !(open.has(tr.dataset.parent) && p && !p.hidden);
		});
		phoneMap(open.has('map'));
	}

	/* ---------- Place: the map (library/js/menu/menu-map.js, with the coast and its projection from library/places/, loaded the first time Place shows) ---------- */
	let mapReq = null;
	function loadMap() {
		if (!mapReq) {
			mapReq = Promise.all([
				import(root.dataset.map),
				import(root.dataset.projection),
				fetch(root.dataset.land).then((r) => { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
			]).catch((e) => { mapReq = null; throw e; });
		}
		return mapReq;
	}
	function drawMap() {
		const fig = page && page.querySelector('.menu-map');
		if (!fig) { return; }
		loadMap().then(([mod, proj, land]) => {
			if (!fig.isConnected || !page.contains(fig)) { return; }   // another tab was chosen meanwhile
			state.map = mod.createMap(fig, {
				land,
				fineUrl: root.dataset.landFine,
				projector: proj.projector,
				rows: state.data.tabs.place || [],
				words: words.map || {},
				marked: START.tab === 'place' ? START.key : '',
				still,
				onBusy: (on) => { state.mapBusy = on; if (on) { clearTimeout(state.centerTimer); } }
			});
			holdWatch();
			if (state.pointed) { state.map.focus(state.pointed); }
		}, () => { fig.remove(); holdWatch(); });   // no coast: the table alone
	}
	function dropMap() {
		if (state.map) { state.map.destroy(); state.map = null; }
		state.pointed = undefined;
		state.tapped = undefined;
		clearTimeout(state.centerTimer);
	}
	// A place pointed at, from its row or its dot: the row gets its lines (the map shows no name)
	function placeFocus(key) {
		const tb = page && page.querySelector('.menu-table--place tbody');
		if (tb) {
			tb.classList.toggle('has-focus', key != null);
			tb.querySelectorAll('tr').forEach((r) => r.classList.toggle('is-on', key != null && r.dataset.key === String(key)));
		}
		if (state.map) { state.map.focus(key); }
	}
	// Scroll so a place's row sits in the middle of the space between what is held at the top
	// (the line, the column heads) and the map held at the bottom
	function centerRow(key) {
		const row = page.querySelector('tbody tr[data-key="' + CSS.escape(String(key)) + '"]');
		if (!row) { return; }
		const r = row.getBoundingClientRect(), sr = root.getBoundingClientRect();
		root.scrollTo({ top: Math.max(0, root.scrollTop + (r.top - sr.top + r.height / 2) - (heldHeight() + root.clientHeight - mapHeight()) / 2), behavior: still() ? 'auto' : 'smooth' });
	}
	/* ---------- Held at the top while the menu scrolls: the menu's line, the column heads ---------- */
	// What is held (the menu's line, the column heads, a phone's map line, the map at the bottom)
	// paints the slice of the sheet's paper it stands on (_region-menu.scss), so the rows pass
	// under it unseen and scrolling the menu needs no script. Written here: the band's height
	// (--menu-band, where the column heads are held), the same upwards (--menu-band-up, their
	// slice of the paper) and the sheet's height (--menu-h, the paper's).
	function holdSet() {
		// rounded down, so what is held below overlaps by a fraction of a pixel and no sliver shows
		const band = Math.floor(head.getBoundingClientRect().height);
		root.style.setProperty('--menu-band', band + 'px');
		root.style.setProperty('--menu-band-up', -band + 'px');
		root.style.setProperty('--menu-h', root.clientHeight + 'px');
	}
	const holdRO = new ResizeObserver(holdSet);
	function holdWatch() {
		holdRO.disconnect();
		holdRO.observe(head);
		holdRO.observe(root);   // the window's height: the paper's
		holdSet();
	}
	holdWatch();
	// What a page holds at the top under the menu's line: its column heads, or on a phone's
	// Place (no heads) the map's line
	function held(pg) {
		const th = pg.querySelector('thead');
		return th && th.offsetParent ? th : pg.querySelector('.menu-mapline') || th;
	}
	// The height held at the top right now (line, column heads), for bringing a row into view
	// The height of the map held at the bottom (Place), 0 elsewhere
	function mapHeight() {
		const fig = page && page.querySelector('.menu-map');
		return fig ? fig.offsetHeight : 0;
	}
	function heldHeight() {
		const th = page && held(page);
		if (th && th.offsetParent) { return Math.max(0, th.getBoundingClientRect().bottom - root.getBoundingClientRect().top); }
		return head.offsetHeight;
	}

	/* ---------- Showing a tab ---------- */
	// The panel holds one page (.menu__page). Changing tab, the old page leaves sideways exactly
	// as it looked and the new one comes in from the other side, in the tabs' order (Tiago,
	// 4 Dec 2026); the menu's line never moves. On a touch screen a finger can pull them (below).
	// Nothing comes in: the rows, the column heads and their line are there with the sheet
	// (Tiago, 5 Dec 2026); only the pictures fade, once loaded
	function makePage(inner) {
		const el = document.createElement('div');
		el.className = 'menu__page';
		el.innerHTML = inner;
		return el;
	}
	function status(kind) {
		endSlide();
		stopVideos();
		dropMap();
		page = makePage(kind === 'loading'
			? '<p class="menu__status" role="status">' + esc(words.loading) + '</p>'
			: '<p class="menu__status" role="alert">' + esc(words.failed) + ' <button type="button" class="menu__retry">' + esc(words.retry) + '</button></p>');
		panel.replaceChildren(page);
	}
	const tabIndex = (tab) => tabs.findIndex((b) => b.dataset.tab === tab);
	function select(tab) {
		state.tab = tab;
		tabs.forEach((b) => { const on = b.dataset.tab === tab; b.setAttribute('aria-selected', on ? 'true' : 'false'); b.tabIndex = on ? 0 : -1; });
		panel.setAttribute('aria-labelledby', 'menu-tab-' + tab);
	}
	// What the page on screen needs: its pictures fitted and playing, its held parts, the map
	function settlePage(tab) {
		fitStrips(true);
		watchVideos();
		holdWatch();
		if (tab === 'place') { if (phone()) { if (state.phoneMap) { phoneMap(true); } } else { drawMap(); } }
	}
	function show(tab, animate) {
		const from = state.tab;
		select(tab);
		if (!state.data) {
			status('loading');
			load().then(() => { if (state.open) { show(state.tab, false); } }, () => { if (state.open) { status('failed'); } });
			return;
		}
		if (animate && page && tab !== from && !still()) {
			const s = beginSlide(tab, tabIndex(tab) > tabIndex(from) ? 1 : -1);
			dropMap();
			settlePage(tab);
			run(s, s.w, M.move, () => commit(s));
			return;
		}
		// Opening (and under reduced motion): the page as it is, at once
		endSlide();
		stopVideos();
		dropMap();
		page = makePage(TABLES[tab](state.data.tabs[tab] || []));
		panel.replaceChildren(page);
		picturesThere(page);
		openDefaults(tab);
		openToMarked(tab);
		settlePage(tab);
		if (state.restoring) { applyRestore(); }
		else if (state.focusMarked) { state.focusMarked = false; focusStart(); }
		saveSoon();
	}

	/* ---------- The slide ---------- */
	// beginSlide() freezes the page on screen where it is (its scroll kept, its held column heads
	// and map pinned where they are held) and puts the new page beside it, at its own top (or with
	// the marked row in the middle). place() moves both; run() animates the rest of the way.
	// The new page arrives whole, on the sheet's own movement (M.move, M.moveEase).
	let slide = null;
	function beginSlide(tab, dir) {
		endSlide();
		const old = page;
		const held = Array.from(old.querySelectorAll('.menu-mapline, thead, .menu-map'));
		const before = held.map((el) => el.getBoundingClientRect().top);
		const was = root.scrollTop;
		stopVideos();
		const fresh = makePage(TABLES[tab](state.data.tabs[tab] || []));
		old.inert = true;
		old.classList.add('is-out');
		panel.appendChild(fresh);
		picturesThere(fresh);
		page = fresh;
		openDefaults(tab);
		openToMarked(tab);
		root.scrollTop = tab === START.tab ? markedScroll() : 0;
		old.style.top = (root.scrollTop - was) + 'px';
		held.forEach((el, k) => {
			el.style.position = 'relative';
			el.style.top = '0px';
			el.style.top = (before[k] - el.getBoundingClientRect().top) + 'px';
		});
		const s = { old, fresh, held, tab, dir, was, w: root.clientWidth, x: 0, anims: [], done: null };
		place(s, 0);
		return s;
	}
	// x: how far the pages have moved, 0 … w, in the slide's direction
	function place(s, x) {
		s.x = x;
		s.old.style.transform = 'translateX(' + (-s.dir * x) + 'px)';
		s.fresh.style.transform = 'translateX(' + (s.dir * (s.w - x)) + 'px)';
	}
	function run(s, to, ms, done) {
		const move = (el, a, b) => el.animate([{ transform: 'translateX(' + a + 'px)' }, { transform: 'translateX(' + b + 'px)' }], { duration: ms, easing: M.moveEase });
		s.anims = [move(s.old, -s.dir * s.x, -s.dir * to), move(s.fresh, s.dir * (s.w - s.x), s.dir * (s.w - to))];
		place(s, to);   // where they end: the animations play over it
		s.done = done;
		slide = s;
		s.anims[0].onfinish = () => { if (slide === s) { endSlide(); } };
	}
	// Ends the running slide at once (a tab chosen meanwhile, the menu shown again)
	function endSlide() {
		const s = slide;
		if (!s) { return; }
		slide = null;
		s.anims.forEach((a) => a.cancel());
		s.done();
	}
	// The new page stays
	function commit(s) {
		s.old.remove();
		s.fresh.style.transform = '';
	}
	// The old page comes back (a swipe let go too soon). Not restore(): that is the next page's
	// reopening, below, and a second function of the same name would replace this one
	function slideBack(s) {
		s.fresh.remove();
		page = s.old;
		s.old.inert = false;
		s.old.classList.remove('is-out');
		s.old.style.top = '';
		s.old.style.transform = '';
		s.held.forEach((el) => { el.style.position = ''; el.style.top = ''; });
		root.scrollTop = s.was;
		holdWatch();
		watchVideos();
	}
	// The scroll that puts the marked row in the middle of what is not held
	function markedScroll() {
		const marked = Array.from(page.querySelectorAll('tbody [aria-current="page"]')).find((el) => el.offsetParent !== null);
		const tr = marked && marked.closest('tr');
		if (!tr) { return 0; }
		return Math.max(0, root.scrollTop + tr.getBoundingClientRect().top - root.getBoundingClientRect().top - (heldHeight() + root.clientHeight - mapHeight()) / 2);
	}

	/* ---------- Swipe: a finger pulls the next tab in (touch screens; not on the map) ---------- */
	// Once the finger has moved 10px, more sideways than down; before that the list scrolls as
	// usual (the panel is touch-action: pan-y). Let go past a quarter of the width, or with a
	// flick, and the tab changes; else the pages spring back. Past the first and the last tab the
	// page only gives a little. On the map one finger scrolls and two move it (menu-map.js).
	let sw = null, swallowUntil = 0;
	panel.addEventListener('pointerdown', (e) => {
		if (e.pointerType !== 'touch') { return; }
		if (sw) { swipeEnd(null); return; }   // a second finger: not a swipe
		if (!state.data || !page || slide || e.target.closest('.menu-map')) { return; }
		sw = { id: e.pointerId, x0: e.clientX, y0: e.clientY, on: false, s: null, dir: 0, next: null, pull: 0, pts: [] };
	});
	panel.addEventListener('pointermove', (e) => {
		if (!sw || e.pointerId !== sw.id) { return; }
		if (!sw.on) {
			const dx = e.clientX - sw.x0, dy = e.clientY - sw.y0;
			if (Math.abs(dy) > 10 && Math.abs(dy) >= Math.abs(dx)) { sw = null; return; }
			if (Math.abs(dx) <= 10 || Math.abs(dx) <= Math.abs(dy)) { return; }
			sw.on = true;
			sw.dir = dx < 0 ? 1 : -1;
			sw.x0 = e.clientX;
			const next = tabs[tabIndex(state.tab) + sw.dir];
			sw.next = next ? next.dataset.tab : null;
			if (next && !still()) { sw.s = beginSlide(sw.next, sw.dir); }
			try { panel.setPointerCapture(e.pointerId); } catch (err) { /* already gone */ }
		}
		sw.pts.push([e.timeStamp, e.clientX]);
		while (sw.pts.length > 2 && e.timeStamp - sw.pts[0][0] > 100) { sw.pts.shift(); }
		sw.pull = (sw.x0 - e.clientX) * sw.dir;
		if (sw.s) { place(sw.s, Math.min(sw.s.w, Math.max(0, sw.pull))); }
		else if (!still()) { page.style.transform = 'translateX(' + (-sw.dir * Math.max(0, sw.pull) / 3) + 'px)'; }
	});
	function swipeEnd(e) {
		const g = sw;
		sw = null;
		if (!g || !g.on) { return; }
		swallowUntil = performance.now() + 400;   // the click a lifted finger may still send
		const p = g.pts;
		const v = p.length > 1 ? (p[0][1] - p[p.length - 1][1]) * g.dir / Math.max(1, p[p.length - 1][0] - p[0][0]) : 0;
		const go = !!e && !!g.next && (g.pull > root.clientWidth / 4 || v > 0.4);
		if (g.s) {
			if (go) {
				select(g.next);
				run(g.s, g.s.w, Math.max(150, M.move * (1 - g.s.x / g.s.w)), () => { commit(g.s); dropMap(); settlePage(g.s.tab); });
			} else {
				run(g.s, 0, 250, () => slideBack(g.s));
			}
		} else if (go) {   // reduced motion: nothing follows the finger, the tab changes at once
			show(g.next, false);
		} else if (page.style.transform) {
			const t = page.style.transform;
			page.style.transform = '';
			page.animate([{ transform: t }, { transform: 'none' }], { duration: 250, easing: M.ease });
		}
	}
	panel.addEventListener('pointerup', (e) => { if (sw && e.pointerId === sw.id) { swipeEnd(e); } });
	panel.addEventListener('pointercancel', (e) => { if (sw && e.pointerId === sw.id) { swipeEnd(null); } });
	panel.addEventListener('click', (e) => {
		if (performance.now() < swallowUntil) { e.preventDefault(); e.stopPropagation(); }
	}, true);

	// Focus on opening: the marked row (brought to the middle of what is not held), else the chosen tab
	function focusStart() {
		const marked = Array.from(page.querySelectorAll('tbody [aria-current="page"]')).find((el) => el.offsetParent !== null);
		if (marked) { root.scrollTop = markedScroll(); }
		const target = marked || tabs.find((b) => b.getAttribute('aria-selected') === 'true');
		if (target) { target.focus({ preventScroll: true }); }
	}

	/* ---------- Pointing, clicking, keys inside ---------- */
	// A row pointed at gets its two lines, and the other rows' pictures step back.
	// Place follows the pointer's own moves (pointermove), not pointerover, so content scrolling
	// under a still pointer never changes what is pointed at. A dot pointed at for a moment
	// brings its row to the middle of the space above the map.
	panel.addEventListener('pointermove', (e) => {
		if (state.tab !== 'place' || state.mapBusy) { return; }
		const tr = e.target.closest('tbody tr');
		const onDot = e.target.closest('.menu-map__dot');
		const dot = onDot && state.map ? state.map.nearest(e.clientX, e.clientY) || onDot : null;
		const key = tr ? tr.dataset.key : dot ? dot.dataset.key : null;
		if (key === state.pointed) { return; }
		state.pointed = key;
		placeFocus(key);
		clearTimeout(state.centerTimer);
		if (dot && HOVER.matches) {
			state.centerTimer = setTimeout(() => centerRow(dot.dataset.key), 180);
		} else if (tr && key != null && HOVER.matches) {
			// A row pointed at for a moment glides the map to its place (menu-map.js show())
			state.centerTimer = setTimeout(() => { if (state.map) { state.map.show(key); } }, 180);
		}
	});
	panel.addEventListener('focusin', (e) => {
		const dot = e.target.closest('.menu-map__dot');
		if (dot) { state.pointed = dot.dataset.key; placeFocus(dot.dataset.key); }
	});
	panel.addEventListener('pointerover', (e) => {
		if (state.tab === 'place') { return; }   // pointermove above
		const tr = e.target.closest('tbody tr');
		const tb = tr && tr.parentElement;
		if (!tb) { return; }
		tb.classList.add('has-focus');
		tb.querySelectorAll('tr.is-on').forEach((r) => { if (r !== tr) { r.classList.remove('is-on'); } });
		tr.classList.add('is-on');
	});
	panel.addEventListener('pointerleave', () => {
		state.pointed = undefined;
		clearTimeout(state.centerTimer);
		if (state.map) { state.map.focus(null); }
		panel.querySelectorAll('.has-focus').forEach((tb) => tb.classList.remove('has-focus'));
		panel.querySelectorAll('tr.is-on').forEach((r) => r.classList.remove('is-on'));
	});
	panel.addEventListener('click', (e) => {
		if (e.target.closest('.menu__retry')) { show(state.tab, false); return; }
		// A touch screen has no pointing: the first tap on a dot gives its row its lines and brings it
		// above the map, a second one opens it
		const dot = e.target.closest('.menu-map__dot');
		if (dot && NO_HOVER.matches && state.tapped !== dot.dataset.key) {
			e.preventDefault();
			state.tapped = dot.dataset.key;
			placeFocus(dot.dataset.key);
			centerRow(dot.dataset.key);
			return;
		}
		const s = e.target.closest('[data-sort]');
		if (s) {
			const k = s.dataset.sort;
			const cur = state.sort || { k: 'n', dir: -1 };
			state.sort = { k, dir: cur.k === k ? -cur.dir : (k === 'name' ? 1 : -1) };
			// Only the table is written again: the map keeps its zoom
			const old = page.querySelector('.menu-table--place');
			stopVideos();
			old.insertAdjacentHTML('afterend', placeTable(state.data.tabs.place || []));
			old.remove();
			holdSet();
			fitStrips(true);
			watchVideos();
			if (state.pointed) { placeFocus(state.pointed); }
			const again = page.querySelector('[data-sort="' + k + '"]');
			if (again) { again.focus(); }
			saveSoon();
			return;
		}
		const mt = e.target.closest('[data-map-tw]');
		if (mt) {
			phoneMap(mt.getAttribute('aria-expanded') !== 'true');
			saveSoon();
			return;
		}
		const tw = e.target.closest('[data-open]');
		if (tw) {
			const open = tw.getAttribute('aria-expanded') !== 'true';
			setTwist(tw, open);
			const parent = tw.closest('tr');
			if (open) {
				unfold(parent, childRows(tw.dataset.open));
			} else {
				const shut = [];
				(function hideAll(key) {
					childRows(key).forEach((r) => {
						if (!r.hidden) { shut.push(r); }
						const b = r.querySelector('[data-open]');
						if (b) { setTwist(b, false); }
						hideAll(r.dataset.key);
					});
				})(tw.dataset.open);
				fold(parent, shut);
			}
			saveSoon();
			return;
		}
		// A click anywhere on a row is a click on its name: its archive (Tiago, 3 Dec 2026), or in
		// Links its address (an outside one in a new tab, as the link says)
		const row = e.target.closest('tbody tr.is-archive, tbody tr.is-link');
		if (row && !e.target.closest('a, button')) {
			const a = row.querySelector('.menu-table__name a');
			if (a) { a.click(); }
		}
	});

	/* ---------- The tabs: an icon each, in a row at the top of the sheet ---------- */
	// A click on one slides the menu to that tab; the arrows move along the row.
	tablists.forEach((tablist) => {
		tablist.addEventListener('click', (e) => {
			const b = e.target.closest('[role="tab"]');
			if (!b || !state.open) { return; }
			if (b.dataset.tab !== state.tab) { state.sort = null; show(b.dataset.tab, true); }
		});
		tablist.addEventListener('keydown', (e) => {
			const i = tabs.indexOf(document.activeElement);
			const to = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
			if (i < 0 || to === undefined) { return; }
			e.preventDefault();
			const next = tabs[(to + tabs.length) % tabs.length];
			next.focus();
			state.sort = null;
			show(next.dataset.tab, true);
		});
		tablist.hidden = false;
	});

	/* ---------- Focus rings: for the keyboard only ---------- */
	// A click anywhere leaves no ring (Tiago, 4 Dec 2026): data-input says how the menu is being
	// used, "pointer" from any press (the folder's too), "keys" from any key; the stylesheet shows
	// rings only for "keys". Opening with M, focus lands on the marked row with its ring.
	// The tabs beside the folder follow the same rule.
	// Written only when it changes: these run on every press and key anywhere on the page
	const input = (how) => {
		if (root.dataset.input === how) { return; }
		root.dataset.input = how;
		tablists.concat(lines || []).forEach((l) => { l.dataset.input = how; });
	};
	input('pointer');
	document.addEventListener('pointerdown', () => input('pointer'), true);
	document.addEventListener('keydown', (e) => {
		if (!/^(Shift|Meta|Control|Alt|CapsLock)$/.test(e.key)) { input('keys'); }
	}, true);

	/* ---------- Opening and closing ---------- */
	// Covering (below xl), everything outside the menu is inert while it is open, except the plus
	// (and the folder) that close it; the page stays in view beside it, but still.
	let inerted = [];
	function setInert(on) {
		inerted.forEach((el) => { el.inert = false; });
		inerted = [];
		if (!on) { return; }
		const header = document.getElementById('site-header');
		Array.from(document.body.children).forEach((el) => {
			if (el === root || el.inert || /^(SCRIPT|STYLE|TEMPLATE|LINK)$/.test(el.tagName)) { return; }
			if (el === header) {
				header.querySelectorAll('.topbar-left').forEach((t) => { if (!t.inert) { t.inert = true; inerted.push(t); } });
				return;
			}
			el.inert = true;
			inerted.push(el);
		});
	}
	/* ---------- Docked: the page live beside the sheet (from 1200px) ---------- */
	// From xl the sheet takes the right of the window and the page keeps working in what is
	// left (Tiago, 5 Dec 2026): it scrolls, its links work, its grids narrow to the tablet
	// columns (_region-menu.scss) and lay out again at once. Below xl the sheet covers the
	// window and the page holds still and inert behind it, as before.
	const XL = matchMedia('(min-width: 1200px)');
	const docks = () => XL.matches;
	const docked = () => html.classList.contains('menu-docked');
	// The visitor's place on the page: a picture, an item or a paragraph at 30% of the window's
	// height, looked for from the middle of the page's own width outwards (the middle may be a
	// gap between thumbnails), and where it is, so it is put back after the page reflows. Never
	// a whole article or section: their top does not move when the page narrows.
	const ANCHOR = 'figure, .item, .masonry-item, img, video, picture, li, p, h1, h2, h3, blockquote';
	function pageAnchor() {
		const w = window.innerWidth - (docked() ? root.offsetWidth : 0);
		const y = window.innerHeight * 0.3;
		for (const f of [0.5, 0.4, 0.6, 0.3, 0.7, 0.2, 0.8, 0.1, 0.9]) {
			const hit = document.elementFromPoint(w * f, y);
			const el = hit && !root.contains(hit) && hit.closest(ANCHOR);
			if (el) { return { el, top: el.getBoundingClientRect().top }; }
		}
		return null;
	}
	// Change the page's width (change()), lay its grids out at once, keep the visitor's place.
	// at: the place taken before a view transition began (inside one, elementFromPoint() hits
	// the transition's own layer and finds nothing on the page)
	function reflow(change, at) {
		const a = at === undefined ? pageAnchor() : at;
		// A page at its top stays at its top (Tiago, 5 Dec 2026): kept in place, the picture at
		// 30% of the window moves down when the page widens again, and the first row went under
		// the header line
		const top = window.scrollY <= 1;
		change();
		// What decides where the anchor lands and what is seen around it now, the rest of the
		// page's pictures in the next frames (library/js/masonry-grid.js)
		if (window.tiagsspaceMasonry && window.tiagsspaceMasonry.layoutAll) { window.tiagsspaceMasonry.layoutAll(a ? { near: a.el, margin: window.innerHeight * 1.5 } : undefined); }
		if (top) {
			if (window.scrollY) { window.scrollTo(0, 0); }
		} else if (a && a.el.isConnected) {
			const d = a.el.getBoundingClientRect().top - a.top;
			if (Math.abs(d) > 0.5) { window.scrollBy(0, d); }
		}
		window.dispatchEvent(new Event('tiagsspace:page-width'));
	}
	// Docked or covering, while open: the page live or held still and inert; the sheet a
	// region beside the page or a dialog over it
	function applyMode() {
		const dock = state.open && docks();
		html.classList.toggle('menu-docked', dock);
		if (dock || !state.open) { root.removeAttribute('role'); } else { root.setAttribute('role', 'dialog'); }
		const sbw = window.innerWidth - html.clientWidth;   // the scrollbar the page loses while locked
		if (state.open && !dock && sbw > 0) { html.style.setProperty('--menu-sbw', sbw + 'px'); } else { html.style.removeProperty('--menu-sbw'); }
		setInert(state.open && !dock);
	}
	XL.addEventListener('change', () => { if (state.open) { reflow(applyMode); saveState(); } });
	// Across 576px (a phone turned, a window narrowed) the tab is drawn again, with or without
	// its pictures, as it was: tab, "+" rows, the map, the scroll
	PHONE.addEventListener('change', () => {
		if (state.open && state.data && page) { state.restoring = Object.assign(snapshot(), { keys: false }); show(state.tab, false); }
	});

	// The pictures on screen (a film too), before or after, glide from their old box to their new one while the page narrows
	// or widens (Tiago, 5 Dec 2026): each gets a name of its own for the length of the
	// transition, so the browser moves it instead of cross-fading the page under it. Text and
	// year separators stay in the page's cross-fade; a horizontal strip's pictures too (named,
	// they would escape the strip's clip). At most GLIDE_MAX, so a big window never captures
	// hundreds of layers.
	// Not only the ones on screen: narrowing shrinks the page, so pictures from below the window
	// come into it (widening, from above too). One named only once on screen would fade in where
	// it lands instead of travelling with the others, so those within a window above and two
	// below are named before the change; the ones on screen come first, the nearest next.
	// What is named is the picture's own box, never the grid item around it: the item carries
	// fixed pixels (its padding, a figure's margins, edit controls), so its proportions differ
	// docked and undocked, and a snapshot stretched across such a box is cropped differently on
	// every frame (Tiago, 6 Dec 2026: Strings and 4K Lento grew down first, then sideways, in
	// Firefox). `.imgcontainer` keeps the picture's exact ratio (padding-bottom %) for images,
	// gallery videos and archive thumbnails; a film is its `.media--film` box (16:9).
	const GLIDE = '.masonry-item:not(.year-separator), .thumbnail.item:not(.hgallery__item)';
	const GLIDE_FILM = '.media--film';
	const GLIDE_MAX = 160;
	let gliding = null;   // the pictures named for the transition running now
	function glideTargets() {
		const out = [];
		for (const item of document.querySelectorAll(GLIDE)) { out.push(item.querySelector('.imgcontainer') || item); }
		for (const film of document.querySelectorAll(GLIDE_FILM)) { out.push(film); }
		return out;
	}
	function nameInView(named) {
		const w = window.innerWidth, h = window.innerHeight;
		const near = [];
		for (const el of glideTargets()) {
			if (el.style.viewTransitionName || root.contains(el)) { continue; }
			const r = el.getBoundingClientRect();
			if (!r.width || !r.height || r.bottom <= -h || r.top >= 3 * h || r.right <= 0 || r.left >= w) { continue; }
			near.push({ el, away: Math.max(0, r.top - h, -r.bottom) });   // 0: on screen
		}
		near.sort((x, y) => x.away - y.away);
		for (const { el } of near.slice(0, Math.max(0, GLIDE_MAX - named.length))) {
			el.style.viewTransitionName = 'tg-g' + named.length;
			el.style.viewTransitionClass = 'tg-glide';
			named.push(el);
		}
	}
	function unname(named) {
		named.forEach((el) => { el.style.viewTransitionName = ''; el.style.viewTransitionClass = ''; });
	}

	// tab: the tab to open on (the lines open on Links), else the page's own. by: the icon
	// that opened it, which gets the focus back on closing. Docking and undocking on a big
	// screen run inside a view transition where the browser has them: the sheet slides as one
	// piece, the pictures on screen glide to their new places and the rest of the page
	// cross-fades from one width to the other (_region-menu.scss); else the sheet's own CSS
	// slide, the page reflowing at once.
	let opener = toggle || lines;
	function setOpen(open, quiet, tab, by) {
		if (open === state.open) { return; }
		if (!quiet) { shut(!open); }
		const moves = open ? docks() : docked();
		if (moves && !quiet && document.startViewTransition && !still() && document.visibilityState === 'visible') {
			const at = pageAnchor();
			// A click while the last one still runs: that one is skipped, and its end must not
			// take this one's classes and names away
			if (gliding) { unname(gliding); html.classList.remove('menu-vt-open', 'menu-vt-close'); }
			const named = gliding = [];
			nameInView(named);   // where they were
			html.classList.add('menu-vt', open ? 'menu-vt-open' : 'menu-vt-close');
			const vt = document.startViewTransition(() => {
				applyOpen(open, quiet, tab, by, at);
				nameInView(named);   // and those the new width brings on screen
			});
			vt.ready.then(syncToTransition, () => {});
			vt.finished.finally(() => {
				if (gliding !== named) { return; }
				gliding = null;
				html.classList.remove('menu-vt', 'menu-vt-open', 'menu-vt-close');
				unname(named);
			});
			return;
		}
		applyOpen(open, quiet, tab, by);
	}
	// One movement: the plus turning is a CSS transition of its own, started when its class
	// changed inside the update callback, a moment before the view transition's animations.
	// It is set to start on the transition's own frame, so the sheet, the pictures, the page's
	// fade and the plus share one start, one length and one curve (--menu-move,
	// --menu-move-ease). A browser that exposes none of this keeps the CSS timing, a frame off.
	function syncToTransition() {
		const sheet = document.getAnimations().find((a) => a.effect && a.effect.pseudoElement === '::view-transition-group(tg-menu)');
		if (!sheet) { return; }
		// the sheet's place in its movement, read the same way as the plus's: both on the
		// document timeline, so equal currentTime is an equal start
		const at = sheet.currentTime === null ? 0 : sheet.currentTime;
		[lines, toggle].forEach((b) => {
			if (b && b.getAnimations) { b.getAnimations({ subtree: true }).forEach((a) => { a.currentTime = at; }); }
		});
	}
	// Closed by hand while docked: the archives that open with the menu (menu-restore.js) open
	// without it for the rest of this tab's visit; opened by hand, they open with it again
	// (Tiago, 6 Dec 2026). Per tab, never sent anywhere.
	function shut(closed) {
		try {
			if (!closed) { sessionStorage.removeItem('tiagsspace-menu-shut'); }
			else if (docked()) { sessionStorage.setItem('tiagsspace-menu-shut', '1'); }
		} catch (e) { /* no storage: the default open simply comes back */ }
	}
	function applyOpen(open, quiet, tab, by, at) {
		if (open === state.open) { return; }
		state.open = open;
		if (open) {
			opener = by || toggle || lines; root.scrollTop = 0;
			// The coast, so the map is drawn whole when Place is chosen (phones: behind its own line)
			if (!phone() && !saveData()) { loadMap().catch(() => {}); }
		}
		reflow(() => {
			html.classList.toggle('menu-open', open);
			root.classList.toggle('is-open', open);
			applyMode();
		}, at);
		[toggle, lines].forEach((b) => {
			if (!b) { return; }
			b.classList.toggle('is-open', open);
			b.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		if (lines) { lines.setAttribute('aria-label', (words.lines || {})[open ? 'close' : 'open'] || ''); }
		root.inert = !open;
		if (open) {
			// Opened again on the same page: as it was left (Tiago, 5 Dec 2026), the same tab,
			// scroll, "+" rows and sort; the focus on the tab. A tab asked for by name (the lines
			// beside the folder open on Links) opens fresh unless it is that one.
			if (!state.restoring && state.last && (!tab || tab === state.last.tab)) {
				state.restoring = Object.assign({}, state.last, { keys: true, key: null });
			}
			const restoring = state.restoring;   // its own focus and scroll, applyRestore()
			state.sort = restoring ? restoring.sort || null : null;
			state.focusMarked = !state.data && !restoring;   // still loading: focus once the rows are in
			const first = tab || (restoring && restoring.tab) || START.tab;
			show(first, false);
			if (restoring) { /* applyRestore() */ }
			else if (state.data) { focusStart(); }
			else { const sel = tabs.find((b) => b.dataset.tab === first); if (sel) { sel.focus({ preventScroll: true }); } }
		} else {
			slideOn(null);
			state.last = state.data && page ? snapshot() : null;   // to open again as it was
			state.focusMarked = false;
			select(START.tab);   // closed, the page's own tab is the one shown whole
			videos().forEach((v) => v.pause());
			if (!quiet) { opener.focus({ preventScroll: true }); }
		}
		saveState();
	}

	// A link in the sheet to the page already shown, docked: no reload, the page goes to its top
	root.addEventListener('click', (e) => {
		const a = e.target.closest('a[href]');
		if (!a || !docked() || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target) { return; }
		const to = new URL(a.href, location.href);
		if (to.origin + to.pathname + to.search !== location.origin + location.pathname + location.search) { return; }
		e.preventDefault();
		window.scrollTo({ top: 0, behavior: still() ? 'auto' : 'smooth' });
	});

	/* ---------- Across pages: the menu stays open (docked, from 1200px) ---------- */
	// A click on one of the menu's links leaves a note for the next page (menu-restore.js reads
	// it before the first paint): the tab, the menu's scroll, the "+" rows open, Place's sort,
	// the row clicked and whether it was the keyboard. The row keeps its two lines until the
	// page goes. The menu's state is also kept in this page's history entry
	// (history.state.tgMenu, the address untouched), so Back or a reload finds it as it was
	// left; closing by hand writes null. Covering (below xl) nothing is kept.
	const NEXT = 'tiagsspace-menu-next';
	function snapshot() {
		return {
			tab: state.tab,
			scroll: Math.round(root.scrollTop),
			sort: state.sort,
			open: page ? Array.from(page.querySelectorAll('[data-open][aria-expanded="true"]'), (b) => b.dataset.open)
				.concat(state.phoneMap ? ['map'] : []) : []
		};
	}
	let saveTimer = 0;
	function saveState() {
		clearTimeout(saveTimer);
		try {
			const st = history.state && typeof history.state === 'object' ? history.state : {};
			const tgMenu = state.open && docked() ? snapshot() : null;
			if (!tgMenu && !st.tgMenu) { return; }
			history.replaceState(Object.assign({}, st, { tgMenu }), '');
		} catch (e) { /* a browser that limits replaceState: the next change writes it */ }
	}
	// The menu's scroll and the rest settle a moment before they are written (well under
	// Safari's limit on replaceState); leaving the page writes at once
	function saveSoon() { if (state.open && docked()) { clearTimeout(saveTimer); saveTimer = setTimeout(saveState, 400); } }
	root.addEventListener('scroll', saveSoon, { passive: true });
	window.addEventListener('pagehide', () => { if (state.open) { saveState(); } });

	root.addEventListener('click', (e) => {
		const a = e.target.closest('a[href]');
		if (!a || !docked() || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || a.target || a.hasAttribute('download')) { return; }
		const to = new URL(a.href, location.href);
		if (to.origin !== location.origin || !/^https?:$/.test(to.protocol)) { return; }
		const tr = a.closest('tr');
		try {
			sessionStorage.setItem(NEXT, JSON.stringify(Object.assign(snapshot(), {
				url: to.href.split('#')[0],
				key: tr ? tr.dataset.key : null,
				keys: root.dataset.input === 'keys',
				t: Date.now()
			})));
		} catch (err) { /* no storage: the next page opens with the menu closed */ }
		if (tr) { tr.classList.add('is-pending'); }
		saveState();
		pageTransition();
	});
	// This page opts in to a view transition to the next one (menu-restore.js opts the next
	// page in): only for this click, so no other link of the site gets one
	function pageTransition() {
		if (still() || !('onpagereveal' in window) || document.getElementById('tg-page-vt')) { return; }
		const opt = document.createElement('style');
		opt.id = 'tg-page-vt';
		opt.textContent = '@view-transition{navigation:auto}';
		document.head.appendChild(opt);
		html.classList.add('menu-vt-page');
	}

	// The next page: drawn open at once (html.menu-restoring, no slide, no rows coming in), on
	// the same tab, with the same "+" rows open, sort and scroll. The rows come from the kept
	// data when it is the same version, else from the network (then "..." first). The focus
	// goes to the row clicked only when the keyboard clicked it; after a mouse click it stays on
	// the page, where a screen reader starts reading.
	function restore(m) {
		if (!docks()) { html.classList.remove('menu-open', 'menu-docked', 'menu-restoring'); return; }
		state.restoring = m;
		setTimeout(() => html.classList.remove('menu-restoring'), 4000);   // the data never came: motion back
		load().catch(() => {});
		applyOpen(true, true, tabs.some((b) => b.dataset.tab === m.tab) ? m.tab : undefined, lines);
	}
	function applyRestore() {
		const m = state.restoring;
		state.restoring = null;
		if (m.open) { setOpenRows(m.open); }
		fitStrips(true);
		root.scrollTop = m.here ? markedScroll() : m.scroll || 0;   // opened by itself: the page's own row in the middle
		if (m.keys) {
			const tr = m.key ? page.querySelector('tr[data-key="' + CSS.escape(m.key) + '"]') : null;
			const target = (tr && tr.querySelector('.menu-table__name a')) || tabs.find((b) => b.dataset.tab === state.tab);
			if (target) { target.focus({ preventScroll: true }); }
		}
		// The pictures in view show as they come, without their fade (the sheet holds still from
		// one page to the next); the motion comes back once they are in, or after 0.7s
		let lifted = false;
		const lift = () => { if (!lifted) { lifted = true; requestAnimationFrame(() => requestAnimationFrame(() => html.classList.remove('menu-restoring'))); } };
		const bottom = root.getBoundingClientRect().bottom;
		const wait = Array.from(page.querySelectorAll('.menu-strip__i:not([hidden]) img'))
			.filter((i) => !i.complete && i.closest('tr:not([hidden])') && i.getBoundingClientRect().top < bottom);
		let left = wait.length;
		if (!left) { lift(); return; }
		const one = () => { if (--left <= 0) { lift(); } };
		wait.forEach((i) => { i.addEventListener('load', one, { once: true }); i.addEventListener('error', one, { once: true }); });
		setTimeout(lift, 700);
	}

	// The data is asked for once the page is idle, so the first opening finds every row already
	// there (one request per tab, then sessionStorage); when saving data, only when the visitor is
	// about to open the menu
	const warm = () => { load().catch(() => {}); };
	if (!saveData()) {
		const idle = () => (window.requestIdleCallback ? requestIdleCallback(warm, { timeout: 2000 }) : setTimeout(warm, 1));
		if (document.readyState === 'complete') { idle(); } else { addEventListener('load', idle, { once: true }); }
	}
	// The folder, when there is one (config.php 'folder'): a link to the Index page, now the
	// menu's button (a modified click still opens the page)
	if (toggle) {
		toggle.setAttribute('role', 'button');
		toggle.setAttribute('aria-controls', root.id);
		toggle.setAttribute('aria-expanded', 'false');
		toggle.addEventListener('click', (e) => {
			if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button) { return; }
			e.preventDefault();
			setOpen(!state.open);
		});
		toggle.addEventListener('keydown', (e) => {   // a button opens on Space too
			if (e.key === ' ') { e.preventDefault(); setOpen(!state.open); }
		});
		toggle.addEventListener('pointerenter', warm);
		toggle.addEventListener('focus', warm);
		toggle.addEventListener('touchstart', warm, { passive: true });
	}
	// The plus (or lines) at the top right; open, a cross that closes the menu. Beside the
	// folder it opens on Links (data-tab, Tiago 4 Dec 2026); alone, on the page's own tab.
	if (lines) {
		lines.hidden = false;
		lines.addEventListener('click', () => setOpen(!state.open, false, lines.dataset.tab || undefined, lines));
		lines.addEventListener('pointerenter', warm);
		lines.addEventListener('focus', warm);
		lines.addEventListener('touchstart', warm, { passive: true });
	}

	// Covering (below xl), a press on the page beside the sheet closes it (Tiago, 5 Dec 2026). Docked,
	// the page is live and only the plus, Esc and M close it. The page is inert, so
	// the press reaches the document itself; the plus and the folder close it on their own. The
	// click that follows is swallowed, so it never lands on the page as the menu goes.
	let closing = false;
	const outside = (t) => !root.contains(t) && !(toggle && toggle.contains(t)) && !(lines && lines.contains(t));
	document.addEventListener('pointerdown', (e) => {
		closing = state.open && !docked() && e.button === 0 && outside(e.target);
	}, true);
	document.addEventListener('click', (e) => {
		if (!closing) { return; }
		closing = false;
		e.preventDefault();
		e.stopPropagation();
		setOpen(false);
	}, true);

	// M opens and closes the menu, Esc closes it. Both are left alone while a lightbox is open
	// (PhotoSwipe, Hyper's Intense viewer: its Esc is the lightbox's) or a film fills the window;
	// M also in a field, with a modifier and in fullscreen.
	const typing = (el) => el && (el.isContentEditable || /^(INPUT|SELECT|TEXTAREA)$/.test(el.tagName));
	const lightboxOpen = () => !!document.querySelector('.pswp--open, body > figure[style*="z-index: 999999"], .media--film.sim-fs');
	document.addEventListener('keydown', (e) => {
		if (e.defaultPrevented || lightboxOpen()) { return; }
		if (e.key === 'Escape' && state.open) { e.preventDefault(); setOpen(false); return; }
		if ((e.key === 'm' || e.key === 'M') && !e.metaKey && !e.ctrlKey && !e.altKey && !typing(e.target)
			&& !document.fullscreenElement) {
			e.preventDefault();
			if (!state.open) { warm(); }
			setOpen(!state.open);
		}
	});

	// Back to a page kept in the back/forward cache: covering, the menu shows closed, without its
	// slide; docked it stays as it was left
	window.addEventListener('pageshow', (e) => {
		if (!e.persisted) { return; }
		root.querySelectorAll('tr.is-pending').forEach((r) => r.classList.remove('is-pending'));
		// Back from the next page: no transition left on. Only then: pageshow also fires on an
		// ordinary load, right after its load event, which lands inside the transition from the
		// menu's link (or before the page's first frame); removing the opt-in and the class there
		// broke that transition (a flash of empty paper, 5 Dec 2026). On arrival menu-restore.js
		// removes them once the transition is done.
		const opt = document.getElementById('tg-page-vt');
		if (opt) { opt.remove(); }
		html.classList.remove('menu-vt-page');
		if (!state.open || docked()) { return; }
		root.classList.add('is-instant');
		setOpen(false, true);
		requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('is-instant')));
	});

	if (window.tiagsspaceMenuRestore) {
		const m = window.tiagsspaceMenuRestore;
		delete window.tiagsspaceMenuRestore;
		restore(m);
	}

	return { open: () => setOpen(true), close: () => setOpen(false), isOpen: () => state.open };
}

const root = document.getElementById('site-menu');
const toggle = document.querySelector('#site-header .menu-toggle');
if (root && (toggle || document.querySelector('#site-header .menu-lines'))) {
	window.tiagsspaceMenu = createMenu(root, toggle);
}
