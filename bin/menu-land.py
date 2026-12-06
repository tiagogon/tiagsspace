#!/usr/bin/env python3
"""Build the menu map's two coasts (library/places/land.json, land-fine.json) from Natural Earth.

Usage (stdlib only, no GDAL / pyshp / Pillow):

    python3 -I bin/menu-land.py <ne_10m_land.geojson> [<ne_10m_minor_islands.geojson>] \
        [--out library/places/land.json] [--out-fine library/places/land-fine.json]
    python3 -I bin/menu-land.py --from library/places/land-fine.json     # land.json only

Source: Natural Earth 1:10m physical vectors, "Land" and "Minor islands", as GeoJSON from
github.com/nvkelso/natural-earth-vector (geojson/ne_10m_land.geojson,
geojson/ne_10m_minor_islands.geojson) or naturalearthdata.com. Natural Earth is in the
public domain, so the map needs no credit line (the OpenStreetMap coast first tried on the
menu's design page, Nov 2026, is ODbL and would). Keep the downloads out of the repo:
only the output files are committed.

Two coasts (Tiago, 6 Dec 2026): the whole map draws land.json, a simple line; once the map is
zoomed it fetches land-fine.json and draws that instead. At 1x the fine coast's fjords and
archipelagos (Norway, Stockholm, Turku, Denmark, Dalmatia) were knots of line that hid the dots.

What it does:
- projects every ring with the same Lambert azimuthal equal-area as the menu's first coast
  (lat0 50, lon0 22, R 6371 km), and keeps that file's "archive" extent exactly (viewBox,
  origin in km, scale in px per km), so the framing and the place dots are unchanged;
- clips each ring as a line against a box: land.json against CLIP (the viewBox plus the bleed a
  wide or tall frame shows at 1x), land-fine.json against ZOOM_CLIP (all a zoomed view reaches;
  written into the file as "clip", and the map keeps the whole-map coast for a view that goes
  past it): only the real coast is drawn, never the box's edge (a ring that leaves the box
  becomes open pieces; a ring wholly inside stays closed, Z);
- land.json: Visvalingam-Whyatt at COARSE_AREA (units squared; the box is 1000 wide, so 1 unit
  is about 6.6 km), islands narrower than MIN_ISLAND left out. Area-based on purpose: Douglas-
  Peucker keeps a fjord's spike, so the coarse coast was as jagged as the fine one;
- land-fine.json: Douglas-Peucker at FINE (0.2: at 12x one unit is 6 to 10 screen px, so 0.2
  strays 1 to 2 px from the source, under the line's width; at 24x, the map's limit since
  6 Dec 2026, 2 to 4 px), coarser outside the viewBox; a
  closed ring smaller than the tolerance is dropped, a larger one keeps at least a triangle;
- writes one SVG path per file, relative coordinates at 0.1 unit, rounded from the absolute
  positions so nothing drifts. Lines only, no fill.

--from rebuilds land.json from the fine coast already in the theme, without the downloads (how
it was first made, 6 Dec 2026; its bleed is then ZOOM_CLIP's, not CLIP's). Sizes: land.json about
38 KB, land-fine.json about 195 KB (65 KB gzipped).
"""
import heapq
import json
import math
import re
import sys

# The "archive" extent chosen on the menu's design page (29 Nov 2026). Never change these on
# their own: the place dots are projected with the same numbers (menu-map.js reads them from
# the output file).
PROJECTION = {'type': 'laea', 'lat0': 50.0, 'lon0': 22.0, 'R': 6371.0}
VIEWBOX = [0, 0, 1000.0, 787.4]
ORIGIN = [-3204.963, -2694.855]
SCALE = 0.15159430150069378

SOURCE = ('Natural Earth 1:10m Land + Minor islands (naturalearthdata.com, '
          'github.com/nvkelso/natural-earth-vector), projected and simplified by bin/menu-land.py')
LICENSE = 'public domain (Natural Earth)'

RAD = math.pi / 180
P0 = PROJECTION['lat0'] * RAD
SIN_P0, COS_P0 = math.sin(P0), math.cos(P0)


def project(lng, lat):
    """Same formula as projector() in library/js/menu/menu-map.js, to viewBox units."""
    lam = (lng - PROJECTION['lon0']) * RAD
    phi = lat * RAD
    c = 1 + SIN_P0 * math.sin(phi) + COS_P0 * math.cos(phi) * math.cos(lam)
    k = math.sqrt(2 / max(c, 1e-9))   # the antipode (mid-Pacific) only: far outside the box
    x = PROJECTION['R'] * k * math.cos(phi) * math.sin(lam)
    y = -PROJECTION['R'] * k * (COS_P0 * math.sin(phi) - SIN_P0 * math.cos(phi) * math.cos(lam))
    return ((x - ORIGIN[0]) * SCALE, (y - ORIGIN[1]) * SCALE)


# What is drawn, in viewBox units: x0, y0, x1, y1. The viewBox (0 0 1000 787.4) plus the bleed of
# the OpenStreetMap file (x -269..1773, y -626..1711: the Atlantic islands to the Urals and Persian
# Gulf, Svalbard to the Sahel), so a wide or tall frame shows land to its edges as before.
CLIP = (-270.0, -627.0, 1775.0, 1712.0)
# The fine coast's box: the map's zoom keeps the view's centre within (1 - 1/zoom) / 2 of the
# whole map from its middle, so at 3x even a 4:1 frame (a wide screen, map above the table) or a
# 1:2 one (map beside the table) sees no further than this. Nearer 1x a view can go past it, and
# then the map draws the whole-map coast (the file says "clip").
ZOOM_CLIP = (-350.0, -160.0, 1350.0, 950.0)


def inside(p, box):
    return box[0] <= p[0] <= box[2] and box[1] <= p[1] <= box[3]


def clip_segment(a, b, box):
    """Liang-Barsky: the part of segment a-b inside the box, or None."""
    X0, Y0, X1, Y1 = box
    dx, dy = b[0] - a[0], b[1] - a[1]
    t0, t1 = 0.0, 1.0
    for p, q in ((-dx, a[0] - X0), (dx, X1 - a[0]), (-dy, a[1] - Y0), (dy, Y1 - a[1])):
        if p == 0:
            if q < 0:
                return None
            continue
        t = q / p
        if p < 0:
            if t > t1:
                return None
            t0 = max(t0, t)
        else:
            if t < t0:
                return None
            t1 = min(t1, t)
    return ((a[0] + t0 * dx, a[1] + t0 * dy), (a[0] + t1 * dx, a[1] + t1 * dy))


def clip_ring(ring, box):
    """A closed ring -> ('closed', pts) if wholly inside, else a list of open pieces."""
    if ring[0] == ring[-1]:
        ring = ring[:-1]
    if len(ring) < 3:
        return []
    if all(inside(p, box) for p in ring):
        return [('closed', ring)]
    # Start at a point outside, so no piece wraps round the ring's start
    s = next(i for i, p in enumerate(ring) if not inside(p, box))
    ring = ring[s:] + ring[:s] + [ring[s]]
    pieces, cur = [], []
    for a, b in zip(ring, ring[1:]):
        seg = clip_segment(a, b, box)
        if seg is None:
            if cur:
                pieces.append(cur)
                cur = []
            continue
        p, q = seg
        if not cur:
            cur = [p]
        elif cur[-1] != p:          # left and came back within one segment
            pieces.append(cur)
            cur = [p]
        cur.append(q)
        if q != b:                  # the segment leaves the box here
            pieces.append(cur)
            cur = []
    if cur:
        pieces.append(cur)
    return [('open', pc) for pc in pieces if len(pc) >= 2]


# Outside the viewBox the finer level grows coarser with distance (GROW units doubles it, up to
# the coarsest level): the bleed is only on screen at low zoom, where the detail cannot be seen,
# and Norway's fjords and the Arctic islands out there would otherwise triple the file.
GROW = 50.0

# The fine coast (land-fine.json, drawn once the map is zoomed): Douglas-Peucker at FINE, growing
# to FINE_CAP outside the viewBox. The whole-map coast (land.json): Visvalingam-Whyatt at
# COARSE_AREA units squared (1 unit is about 6.6 km), islands narrower than MIN_ISLAND units left
# out (Tiago, 6 Dec 2026: at 1x the fine coast's fjords and archipelagos drew knots that hid dots).
FINE, FINE_CAP = 0.2, 0.7
COARSE_AREA, MIN_ISLAND = 2.0, 4.0


def outside_by(p):
    vx1, vy1 = VIEWBOX[0] + VIEWBOX[2], VIEWBOX[1] + VIEWBOX[3]
    dx = max(VIEWBOX[0] - p[0], 0.0, p[0] - vx1)
    dy = max(VIEWBOX[1] - p[1], 0.0, p[1] - vy1)
    return math.hypot(dx, dy)


def tolerance(level, cap):
    """The tolerance at a point, for one level."""
    return lambda p: min(cap, level * (1 + outside_by(p) / GROW)) if level < cap else level


def dp(pts, tol):
    """Douglas-Peucker on an open polyline, endpoints kept (iterative); tol(point) -> units."""
    n = len(pts)
    if n < 3:
        return pts[:]
    keep = [False] * n
    keep[0] = keep[-1] = True
    stack = [(0, n - 1)]
    tl2 = [tol(p) ** 2 for p in pts]
    while stack:
        i, j = stack.pop()
        ax, ay = pts[i]
        bx, by = pts[j]
        dx, dy = bx - ax, by - ay
        L2 = dx * dx + dy * dy
        best, bi = -1.0, -1
        for k in range(i + 1, j):
            px, py = pts[k]
            if L2 == 0:
                d2 = (px - ax) ** 2 + (py - ay) ** 2
            else:
                t = ((px - ax) * dx + (py - ay) * dy) / L2
                t = 0.0 if t < 0 else 1.0 if t > 1 else t
                d2 = (px - ax - t * dx) ** 2 + (py - ay - t * dy) ** 2
            d2 /= tl2[k]
            if d2 > best:
                best, bi = d2, k
        if best > 1:
            keep[bi] = True
            stack.append((i, bi))
            stack.append((bi, j))
    return [p for p, k in zip(pts, keep) if k]


def tri(a, b, c):
    return abs((b[0] - a[0]) * (c[1] - a[1]) - (c[0] - a[0]) * (b[1] - a[1])) / 2


def vw(pts, area, closed=False):
    """Visvalingam-Whyatt: drop the point with the smallest triangle until every triangle is at
    least `area` (viewBox units squared). Unlike Douglas-Peucker it drops narrow spikes, so a
    fjord or a sound goes and the coast reads as one line at the whole map's scale."""
    n = len(pts)
    if n < (4 if closed else 3):
        return pts[:]
    prev, nxt = [i - 1 for i in range(n)], [i + 1 for i in range(n)]
    if closed:
        prev[0], nxt[n - 1] = n - 1, 0
    ends = range(n) if closed else range(1, n - 1)
    alive, A, heap = [True] * n, [0.0] * n, []
    for i in ends:
        A[i] = tri(pts[prev[i]], pts[i], pts[nxt[i]])
        heapq.heappush(heap, (A[i], i))
    left, floor = n, 3 if closed else 2
    while heap and left > floor:
        a, i = heapq.heappop(heap)
        if not alive[i] or a != A[i]:
            continue
        if a >= area:
            break
        alive[i] = False
        left -= 1
        p, q = prev[i], nxt[i]
        nxt[p], prev[q] = q, p
        for j in (p, q):
            if alive[j] and (closed or 0 < j < n - 1):
                A[j] = max(tri(pts[prev[j]], pts[j], pts[nxt[j]]), a)   # never below one removed
                heapq.heappush(heap, (A[j], j))
    return [p for p, k in zip(pts, alive) if k]


def far_index(pts, a):
    return max(range(len(pts)), key=lambda k: (pts[k][0] - a[0]) ** 2 + (pts[k][1] - a[1]) ** 2)


def simplify_closed(ring, tol):
    xs, ys = [p[0] for p in ring], [p[1] for p in ring]
    if max(max(xs) - min(xs), max(ys) - min(ys)) < tol(ring[0]):
        return None                 # smaller than the tolerance: dropped
    f = far_index(ring, ring[0])
    a = dp(ring[:f + 1], tol)
    b = dp(ring[f:] + [ring[0]], tol)
    out = a[:-1] + b[:-1]
    if len(out) < 3:                # a sliver: keep the widest triangle
        m = max(range(len(ring)), key=lambda k: abs(
            (ring[f][0] - ring[0][0]) * (ring[k][1] - ring[0][1])
            - (ring[f][1] - ring[0][1]) * (ring[k][0] - ring[0][0])))
        out = [ring[i] for i in sorted({0, f, m})]
    return out if len(out) >= 3 else None


def fmt(v):
    s = '%d' % v if v == int(v) else ('%.1f' % v)
    return s.replace('-0.', '-.') if s.startswith('-0.') else (s[1:] if s.startswith('0.') else s)


def path(pieces):
    """Relative SVG path, 0.1 unit, rounded on absolute positions (no drift)."""
    out = []
    for closed, pts in pieces:
        q = [(round(x * 10), round(y * 10)) for x, y in pts]
        r = [q[0]] + [b for a, b in zip(q, q[1:]) if b != a]   # repeats after rounding
        if closed and len(r) > 1 and r[-1] == r[0]:
            r.pop()
        if len(r) < (3 if closed else 2):
            continue
        s = ['M', fmt(r[0][0] / 10), ',', fmt(r[0][1] / 10), 'l']
        first = True
        for a, b in zip(r, r[1:]):
            dx, dy = fmt((b[0] - a[0]) / 10), fmt((b[1] - a[1]) / 10)
            if not first and not dx.startswith('-'):
                s.append(' ')
            s.append(dx)
            if not dy.startswith('-'):
                s.append(',')
            s.append(dy)
            first = False
        if closed:
            s.append('z')
        out.append(''.join(s))
    return ''.join(out)


NUM = re.compile(r'-?(?:\d+\.?\d*|\.\d+)')


def pieces_of_land(data):
    """The pieces of a coast file this script wrote (its finest level), back in viewBox units:
    ('closed' | 'open', points). Lets the whole coast be built again without the downloads."""
    d = data['line'][min(data['line'], key=float)]
    for sub in d.split('M')[1:]:
        closed = sub.rstrip().endswith('z')
        head, _, tail = sub.rstrip('z ').partition('l')
        x, y = (float(n) for n in NUM.findall(head))
        pts = [(x, y)]
        nums = [float(n) for n in NUM.findall(tail)]
        for dx, dy in zip(nums[::2], nums[1::2]):
            x, y = x + dx, y + dy
            pts.append((x, y))
        yield ('closed' if closed else 'open', pts)


def rings_of(geojson_path):
    with open(geojson_path, encoding='utf-8') as f:
        data = json.load(f)
    for feat in data['features']:
        g = feat.get('geometry') or {}
        polys = g['coordinates'] if g.get('type') == 'MultiPolygon' else [g['coordinates']] if g.get('type') == 'Polygon' else []
        for poly in polys:
            for ring in poly:       # outer ring and holes (lakes inside land are coast too)
                yield ring


def coarse_of(pieces):
    """The whole-map coast: Visvalingam-Whyatt at COARSE_AREA, islands under MIN_ISLAND dropped."""
    out = []
    for kind, pts in pieces:
        if kind == 'closed':
            xs, ys = [p[0] for p in pts], [p[1] for p in pts]
            if max(max(xs) - min(xs), max(ys) - min(ys)) < MIN_ISLAND:
                continue
            r = vw(pts, COARSE_AREA, True)
            if len(r) >= 3:
                out.append((True, r))
        else:
            out.append((False, vw(pts, COARSE_AREA)))
    return out


def fine_of(pieces):
    """The zoomed coast: Douglas-Peucker at FINE, coarser outside the viewBox (tolerance())."""
    tol = tolerance(FINE, FINE_CAP)
    out = []
    for kind, pts in pieces:
        if kind == 'closed':
            s = simplify_closed(pts, tol)
            if s:
                out.append((True, s))
        else:
            out.append((False, dp(pts, tol)))
    return out


def write(path_out, level, simp, clip=None):
    d = path(simp)
    out = {
        'source': SOURCE,
        'license': LICENSE,
        'projection': PROJECTION,
        'viewBox': VIEWBOX,
        'origin': ORIGIN,
        'scale': SCALE,
        'line': {level: d},
    }
    if clip:
        out['clip'] = list(clip)
    with open(path_out, 'w', encoding='utf-8') as f:
        json.dump(out, f, separators=(',', ':'))
        f.write('\n')
    print('%s: %d pieces, %d points, %.0f KB' % (
        path_out, len(simp), sum(len(p) for _, p in simp), len(d) / 1024), file=sys.stderr)


def main(argv):
    out_path, fine_path, inputs, src_fine = 'library/places/land.json', 'library/places/land-fine.json', [], None
    it = iter(argv)
    for a in it:
        if a == '--out':
            out_path = next(it)
        elif a == '--out-fine':
            fine_path = next(it)
        elif a == '--from':
            src_fine = next(it)
        elif a.startswith('-'):
            sys.exit(__doc__)
        else:
            inputs.append(a)
    if not inputs and not src_fine:
        sys.exit(__doc__)

    if src_fine:
        # Only the whole-map coast is made again, from the fine coast already in the theme
        with open(src_fine, encoding='utf-8') as f:
            pieces = list(pieces_of_land(json.load(f)))
        write(out_path, 'vw%g' % COARSE_AREA, coarse_of(pieces))
        return

    rings = []
    for src in inputs:
        for ring in rings_of(src):
            # Quick reject: rings wholly more than 110 degrees of arc from the map's centre
            if all(SIN_P0 * math.sin(lat * RAD) + COS_P0 * math.cos(lat * RAD)
                   * math.cos((lng - PROJECTION['lon0']) * RAD) < -0.34 for lng, lat in ring):
                continue
            rings.append([project(lng, lat) for lng, lat in ring])
    print('%d rings read' % len(rings), file=sys.stderr)

    # The whole map can show the bleed (a wide or tall frame at 1x); the fine coast only what a
    # zoomed view can reach
    write(out_path, 'vw%g' % COARSE_AREA,
          coarse_of([pc for ring in rings for pc in clip_ring(ring, CLIP)]))
    write(fine_path, '%g' % FINE,
          fine_of([pc for ring in rings for pc in clip_ring(ring, ZOOM_CLIP)]), ZOOM_CLIP)


if __name__ == '__main__':
    main(sys.argv[1:])
