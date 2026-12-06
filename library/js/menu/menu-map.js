/**
 * The menu's map, on the Place tab (library/menu/README.md → Map). Loaded by menu.js the
 * first time Place is shown, with the coast (library/places/land.json, Natural Earth, public
 * domain, built by bin/menu-land.py) and its projection (library/js/places/projection.js). No library, no tiles, no outside request.
 *
 * The coast is one stroked line, no land fill. Places are ink dots sized by their sets;
 * each has an invisible 12px pointing area, and where areas overlap the dot nearest the
 * pointer wins. Zoom and drag (Tiago, 3 Dec 2026): a mouse drag moves the map; ⌘ / Ctrl +
 * wheel and a trackpad pinch zoom around the pointer, a plain wheel scrolls the menu (a
 * hint says how to zoom); double-click zooms in (Shift: out). Touch: two fingers move and
 * pinch, one finger scrolls the menu (with a hint), double-tap zooms in. Buttons + − Whole
 * map; keys on the focused map: arrows, + −, 0. From 1× to 48×; the line and the dots keep
 * their size on screen; the map's edge never passes the middle of the frame.
 *
 * Two coasts (Tiago, 6 Dec 2026): the whole map draws land.json, a simple line; past FINE_FROM
 * the fine coast (land-fine.json, fetched the first time) takes its place, as long as the view
 * stays inside the box it was cut to ("clip"). A row pointed at glides the map to its place, at
 * the first zoom step at least (show()). Each dot has a ring of paper round it, so a dot on a
 * line still reads.
 */

const ZMAX = 48;   // two steps more than the first 12× (Tiago, 6 Dec 2026)
const ZSTEP = 2;
const HIT_R = 12;   // px: the pointing area round each dot
const FINE_FROM = 2.5;   // zoom from which the fine coast is drawn: the first step (2×) keeps the simple one
const STEP_MS = 400;     // a zoom step (buttons, keys, double click)
const GLIDE_MS = 700;    // to a row's place
// Ease in and out, so a step or a glide starts and lands softly
const ease = (p) => (p < 0.5 ? 4 * p * p * p : 1 - Math.pow(-2 * p + 2, 3) / 2);

const esc = (t) => String(t == null ? '' : t).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const fmt = (s, ...a) => String(s || '').replace(/%(?:(\d)\$)?s/g, (m, n) => esc(a[n ? n - 1 : 0]));

// Dot radii in screen px, by sets (the smallest is Lausanne's size)
const dotR = (n) => (n >= 21 ? 8 : n >= 4 ? 5.5 : 4);

/**
 * Draw the map into `fig` (an empty .menu-map).
 *
 * @param {HTMLElement} fig
 * @param {object} o  land (land.json), fineUrl (land-fine.json), projector (projection.js's), rows (the Place rows), words (words.map), marked (the
 *                    page's place key), still() (reduced motion), onBusy(on) (a drag or a
 *                    pinch is under way: the menu leaves pointing alone)
 * @return {{ nearest(x, y): Element|null, focus(key): void, show(key): void, destroy(): void }}
 */
export function createMap(fig, o) {
	const W = o.words || {};
	const land = o.land;
	const coarse = Object.values(land.line)[0];
	let fine = null, fineClip = null, fineReq = null;
	const project = o.projector(land);
	const vb = land.viewBox;

	const dots = o.rows.filter((r) => r.lat != null && r.lng != null)
		.sort((a, b) => b.count - a.count)   // big dots under small ones
		.map((r) => {
			const [x, y] = project(r.lat, r.lng).map((n) => n.toFixed(1));
			// The page's own place is said to screen readers only: no ring on the map (Tiago, 6 Dec 2026)
			const here = o.marked && String(r.key) === String(o.marked);
			const at = ' cx="' + x + '" cy="' + y + '"';
			return '<a href="' + esc(r.url) + '" class="menu-map__dot menu-to-archive" data-key="' + esc(r.key) + '" data-name="' + esc(r.name) + '" data-n="' + r.count + '"'
				+ ' aria-label="' + fmt(W.dot, r.name, r.count) + '"' + (here ? ' aria-current="page"' : '') + '>'
				+ '<circle class="menu-map__hit"' + at + ' data-r="' + Math.max(HIT_R, dotR(r.count) + 4) + '"/>'
				+ '<circle class="menu-map__ring"' + at + ' data-r="' + (dotR(r.count) + 3.5) + '"/>'
				+ '<circle class="menu-map__spot"' + at + ' data-r="' + dotR(r.count) + '"/></a>';
		}).join('');

	fig.innerHTML = '<div class="menu-map__draw" tabindex="0" aria-label="' + esc(W.label) + '">'
		+ '<svg viewBox="' + vb.join(' ') + '" preserveAspectRatio="xMidYMid meet" role="group" aria-label="' + esc(W.places) + '">'
		+ '<path class="menu-map__line" d="' + coarse + '"/>'
		+ '<g class="menu-map__dots">' + dots + '</g></svg>'
		+ '<div class="menu-map__ctl"><button type="button" data-z="in" aria-label="' + esc(W.zoomIn) + '">+</button>'
		+ '<button type="button" data-z="out" aria-label="' + esc(W.zoomOut) + '">−</button>'
		+ '<button type="button" data-z="whole" hidden>' + esc(W.whole) + '</button></div>'
		+ '<div class="menu-map__hint" aria-hidden="true"></div>'
		+ '</div>';

	const draw = fig.querySelector('.menu-map__draw');
	const svg = draw.querySelector('svg');
	const whole = draw.querySelector('[data-z="whole"]');
	const hint = draw.querySelector('.menu-map__hint');
	const line = svg.querySelector('.menu-map__line');
	let focused = null, drawn = coarse;

	// Dots keep their size in screen pixels whatever the drawing's scale
	function sizeDots() {
		const v = svg.viewBox.baseVal, box = svg.getBoundingClientRect();
		const k = Math.min(box.width / v.width, box.height / v.height) || 1;
		svg.querySelectorAll('circle[data-r]').forEach((c) => c.setAttribute('r', (+c.dataset.r / k).toFixed(2)));
	}
	const ro = new ResizeObserver(() => { coast(); sizeDots(); if (focused) { focus(focused); } });
	ro.observe(fig);

	// Where pointing areas overlap, the dot nearest the pointer wins, not the one drawn on top
	function nearest(x, y) {
		let best = null, bd = Infinity;
		draw.querySelectorAll('.menu-map__dot').forEach((a) => {
			const b = a.querySelector('.menu-map__spot').getBoundingClientRect();
			const d = Math.hypot(b.left + b.width / 2 - x, b.top + b.height / 2 - y);
			if (d <= Math.max(HIT_R, b.width / 2 + 4) && d < bd) { bd = d; best = a; }
		});
		return best;
	}

	// A place pointed at, from its row or its dot: its dot gets .is-on, which shows its thin ring
	// (Tiago, 6 Dec 2026). No name or count on the map and no dot steps back
	function focus(key) {
		focused = key == null ? null : String(key);
		const dot = focused ? draw.querySelector('.menu-map__dot[data-key="' + CSS.escape(focused) + '"]') : null;
		draw.querySelectorAll('.menu-map__dot.is-on').forEach((d) => { if (d !== dot) { d.classList.remove('is-on'); } });
		if (dot) { dot.classList.add('is-on'); }
	}

	// A real click on a dot goes to the dot nearest the pointer
	draw.addEventListener('click', (e) => {
		const hit = e.target.closest('.menu-map__dot');
		if (!hit || !e.isTrusted) { return; }
		const near = nearest(e.clientX, e.clientY);
		if (near && near !== hit) { e.preventDefault(); e.stopPropagation(); near.dispatchEvent(new MouseEvent('click', { bubbles: true, cancelable: true })); }
	}, true);

	/* ---------- Zoom and drag ---------- */
	const B = { x: vb[0], y: vb[1], w: vb[2], h: vb[3] };
	let V = Object.assign({}, B), G = V, anim = 0, raf = 0, hintT = 0;
	const zoomOf = (v) => B.w / v.w;
	// The centre may stray from the whole map's centre by up to half the map, less (1 - 1/zoom):
	// none at 1×, so an edge can at most reach the middle of the frame
	function clamp(v) {
		const w = Math.min(B.w, Math.max(B.w / ZMAX, v.w)), h = w * B.h / B.w, f = 1 - w / B.w;
		const cx = Math.min(B.x + B.w * (1 + f) / 2, Math.max(B.x + B.w * (1 - f) / 2, v.x + v.w / 2));
		const cy = Math.min(B.y + B.h * (1 + f) / 2, Math.max(B.y + B.h * (1 - f) / 2, v.y + v.h / 2));
		return { x: cx - w / 2, y: cy - h / 2, w, h };
	}
	// The coast for the view: the fine one when zoomed past FINE_FROM and the frame shows
	// nothing outside the box it was cut to; asked for the first time it is needed
	function coast() {
		let want = coarse;
		if (zoomOf(V) > FINE_FROM) {
			if (fine) {
				const r = draw.getBoundingClientRect(), k = Math.min(r.width / V.w, r.height / V.h) || 1;
				const w = r.width / k, h = r.height / k, x = V.x + V.w / 2 - w / 2, y = V.y + V.h / 2 - h / 2;
				if (!fineClip || (x >= fineClip[0] && y >= fineClip[1] && x + w <= fineClip[2] && y + h <= fineClip[3])) { want = fine; }
			} else if (!fineReq && o.fineUrl) {
				fineReq = fetch(o.fineUrl).then((r) => { if (!r.ok) { throw new Error('HTTP ' + r.status); } return r.json(); })
					.then((f) => { fine = Object.values(f.line)[0]; fineClip = f.clip || null; if (svg.isConnected) { coast(); } })
					.catch(() => { fineReq = null; });   // tried again at the next zoom
			}
		}
		if (want !== drawn) { line.setAttribute('d', want); drawn = want; }
	}
	function write() {
		raf = 0;
		svg.setAttribute('viewBox', [V.x, V.y, V.w, V.h].map((n) => n.toFixed(3)).join(' '));
		whole.hidden = zoomOf(V) < 1.01;
		coast();
		sizeDots();
		if (focused) { focus(focused); }
	}
	function set(v, animate, ms) {
		const to = clamp(v);
		cancelAnimationFrame(anim);
		G = to;   // where the view is going: steps in a row (a held arrow key) add up from here
		if (!animate || o.still()) { V = to; if (!raf) { raf = requestAnimationFrame(write); } return; }
		const from = V, t0 = performance.now(), len = ms || STEP_MS;
		// Zoom moves by ratio, not by width, so it feels even all the way (a straight line in
		// width rushes the last part of a zoom in)
		const lw = Math.log(to.w / from.w);
		const step = (t) => {
			const p = Math.min(1, (t - t0) / len), e = ease(p);
			const w = from.w * Math.exp(lw * e), h = w * B.h / B.w;
			const cx = from.x + from.w / 2 + (to.x + to.w / 2 - from.x - from.w / 2) * e;
			const cy = from.y + from.h / 2 + (to.y + to.h / 2 - from.y - from.h / 2) * e;
			V = { x: cx - w / 2, y: cy - h / 2, w, h };
			write();
			if (p < 1) { anim = requestAnimationFrame(step); }
		};
		anim = requestAnimationFrame(step);
	}
	// Screen to drawing, through a view (the svg meets its box, centred)
	function toUser(cx, cy, v) {
		const r = draw.getBoundingClientRect();
		const k = Math.min(r.width / v.w, r.height / v.h);
		return { x: v.x + (cx - r.left - (r.width - v.w * k) / 2) / k, y: v.y + (cy - r.top - (r.height - v.h * k) / 2) / k, k };
	}
	// Zoom by f keeping the point under (cx, cy) where it is. A gesture works on the view on
	// screen; an animated step on where the view is going, so quick steps add up
	function zoomAt(cx, cy, f, animate) {
		const v = animate ? G : V, p = toUser(cx, cy, v);
		const w = Math.min(B.w, Math.max(B.w / ZMAX, v.w / f)), r = w / v.w;
		set({ x: p.x - (p.x - v.x) * r, y: p.y - (p.y - v.y) * r, w, h: v.h * r }, animate);
	}
	const zoomMid = (f) => { const r = draw.getBoundingClientRect(); zoomAt(r.left + r.width / 2, r.top + r.height / 2, f, true); };
	// Move the picture by (dx, dy) screen pixels
	function pan(dx, dy, animate) {
		const v = animate ? G : V, k = toUser(0, 0, v).k;
		set({ x: v.x - dx / k, y: v.y - dy / k, w: v.w, h: v.h }, animate);
	}
	function say(kind) {
		hint.textContent = kind === 'touch' ? W.touch : (/Mac|iPhone|iPad/.test(navigator.platform) ? W.wheelMac : W.wheel);
		hint.classList.add('is-on');
		clearTimeout(hintT);
		hintT = setTimeout(() => hint.classList.remove('is-on'), 1500);
	}
	// After a drag, the click that ends it must not open the dot it ended on
	function swallowClick(ms) {
		const stop = (ev) => { ev.preventDefault(); ev.stopPropagation(); };
		window.addEventListener('click', stop, { capture: true, once: true });
		setTimeout(() => window.removeEventListener('click', stop, true), ms);
	}
	const busy = (on) => { if (o.onBusy) { o.onBusy(on); } };

	// Mouse and pen: a drag, once the pointer has moved 4px
	let drag = null;
	draw.addEventListener('dragstart', (e) => e.preventDefault());
	draw.addEventListener('pointerdown', (e) => {
		if (e.pointerType === 'touch' || e.button !== 0 || e.target.closest('.menu-map__ctl')) { return; }
		drag = { id: e.pointerId, x: e.clientX, y: e.clientY, sx: e.clientX, sy: e.clientY, moved: false };
	});
	draw.addEventListener('pointermove', (e) => {
		if (!drag || e.pointerId !== drag.id) { return; }
		if (!drag.moved) {
			if (Math.hypot(e.clientX - drag.sx, e.clientY - drag.sy) < 4) { return; }
			drag.moved = true;
			busy(true);
			try { draw.setPointerCapture(e.pointerId); } catch (err) { /* a pointer already gone */ }
			draw.classList.add('is-grabbing');
		}
		pan(e.clientX - drag.x, e.clientY - drag.y, false);
		drag.x = e.clientX;
		drag.y = e.clientY;
	});
	const dragEnd = (e) => {
		if (!drag || e.pointerId !== drag.id) { return; }
		if (drag.moved) { swallowClick(0); }
		drag = null;
		busy(false);
		draw.classList.remove('is-grabbing');
	};
	draw.addEventListener('pointerup', dragEnd);
	draw.addEventListener('pointercancel', dragEnd);

	// Wheel: ⌘ / Ctrl (and a trackpad pinch, which arrives as Ctrl + wheel) zooms; plain scrolls
	draw.addEventListener('wheel', (e) => {
		if (e.ctrlKey || e.metaKey) {
			e.preventDefault();
			const d = e.deltaY * (e.deltaMode === 1 ? 16 : e.deltaMode === 2 ? 400 : 1);
			zoomAt(e.clientX, e.clientY, Math.exp(-Math.max(-60, Math.min(60, d)) * 0.012), false);
		} else if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
			say('wheel');
		}
	}, { passive: false });

	// Touch, cooperative as a map inside a scrolling page should be
	let touch = null, lastTap = null, lastTouch = 0;
	// Safari's trackpad pinch (iOS's goes through the touch code)
	let gs = 0;
	draw.addEventListener('gesturestart', (e) => { e.preventDefault(); gs = touch ? 0 : 1; });
	draw.addEventListener('gesturechange', (e) => {
		e.preventDefault();
		if (!gs) { return; }
		zoomAt(e.clientX, e.clientY, e.scale / gs, false);
		gs = e.scale;
	});
	draw.addEventListener('gestureend', (e) => { e.preventDefault(); gs = 0; });

	draw.addEventListener('dblclick', (e) => {
		if (e.target.closest('.menu-map__dot, .menu-map__ctl') || performance.now() - lastTouch < 800) { return; }
		e.preventDefault();
		zoomAt(e.clientX, e.clientY, e.shiftKey ? 1 / ZSTEP : ZSTEP, true);
	});

	const mid = (tl) => {
		const a = tl[0], b = tl[1] || tl[0];
		return { x: (a.clientX + b.clientX) / 2, y: (a.clientY + b.clientY) / 2, d: Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY) };
	};
	const fresh = (tl, moved) => { const m = mid(tl); return { n: tl.length, x: m.x, y: m.y, sx: m.x, sy: m.y, d: m.d, moved, t0: performance.now() }; };
	draw.addEventListener('touchstart', (e) => {
		lastTouch = performance.now();
		if (e.target.closest('.menu-map__ctl')) { return; }
		if (e.touches.length >= 2) { e.preventDefault(); busy(true); }
		touch = fresh(e.touches, touch ? touch.moved : false);
	}, { passive: false });
	draw.addEventListener('touchmove', (e) => {
		if (!touch) { return; }
		const t = e.touches;
		if (t.length !== touch.n) { touch = fresh(t, touch.moved); return; }
		const m = mid(t);
		if (t.length === 1) {   // one finger scrolls the menu
			if (!touch.moved && Math.hypot(m.x - touch.sx, m.y - touch.sy) > 10) { touch.moved = true; say('touch'); }
			return;
		}
		e.preventDefault();
		touch.moved = true;
		busy(true);
		pan(m.x - touch.x, m.y - touch.y, false);
		if (touch.d > 0) { zoomAt(m.x, m.y, m.d / touch.d, false); }
		touch.x = m.x;
		touch.y = m.y;
		touch.d = m.d;
	}, { passive: false });
	draw.addEventListener('touchend', (e) => {
		lastTouch = performance.now();
		if (!touch) { return; }
		if (e.touches.length) { touch = fresh(e.touches, true); return; }
		const t = touch;
		touch = null;
		busy(false);
		if (t.moved) { if (t.n >= 2) { swallowClick(400); } lastTap = null; return; }
		// Two quick taps in the same spot zoom in there (not on a dot or a button)
		const c = e.changedTouches[0], now = performance.now();
		if (lastTap && now - lastTap.t < 300 && Math.hypot(c.clientX - lastTap.x, c.clientY - lastTap.y) < 24 && !e.target.closest('.menu-map__dot, .menu-map__ctl')) {
			e.preventDefault();
			lastTap = null;
			zoomAt(c.clientX, c.clientY, ZSTEP, true);
			return;
		}
		lastTap = now - t.t0 < 300 ? { t: now, x: c.clientX, y: c.clientY } : null;
	}, { passive: false });
	draw.addEventListener('touchcancel', () => { touch = null; busy(false); });

	// Buttons and keys
	draw.querySelector('.menu-map__ctl').addEventListener('click', (e) => {
		const b = e.target.closest('button');
		if (!b) { return; }
		if (b.dataset.z === 'whole') { set(B, true); draw.focus(); } else { zoomMid(b.dataset.z === 'in' ? ZSTEP : 1 / ZSTEP); }
	});
	draw.addEventListener('keydown', (e) => {
		if (e.metaKey || e.ctrlKey || e.altKey || e.target !== draw) { return; }
		const r = draw.getBoundingClientRect(), st = Math.min(r.width, r.height) * 0.2;
		const arrows = { ArrowLeft: [st, 0], ArrowRight: [-st, 0], ArrowUp: [0, st], ArrowDown: [0, -st] };
		if (arrows[e.key]) { e.preventDefault(); pan(arrows[e.key][0], arrows[e.key][1], true); }
		else if (e.key === '+' || e.key === '=') { e.preventDefault(); zoomMid(ZSTEP); }
		else if (e.key === '-' || e.key === '_' || e.key === '−') { e.preventDefault(); zoomMid(1 / ZSTEP); }
		else if (e.key === '0') { e.preventDefault(); set(B, true); }
	});

	// A row pointed at: the map glides to its place, at the first zoom step at least (a deeper
	// zoom is kept), unless a drag or a pinch is under way
	function show(key) {
		const dot = key == null ? null : draw.querySelector('.menu-map__dot[data-key="' + CSS.escape(String(key)) + '"] .menu-map__spot');
		if (!dot || drag || touch) { return; }
		const x = +dot.getAttribute('cx'), y = +dot.getAttribute('cy');
		const w = Math.min(G.w, B.w / ZSTEP), h = w * B.h / B.w;
		set({ x: x - w / 2, y: y - h / 2, w, h }, true, GLIDE_MS);
	}

	sizeDots();

	return {
		nearest,
		focus,
		show,
		destroy() { ro.disconnect(); cancelAnimationFrame(anim); cancelAnimationFrame(raf); clearTimeout(hintT); }
	};
}
