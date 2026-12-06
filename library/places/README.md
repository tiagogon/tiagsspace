# Places

Where each `places` term is on the earth. Its confirmed spot, how a new place gets one, and the coast those spots are drawn on. Built 5 Dec 2026.

The menu's Place map is the first reader. Others may follow: a place archive's own map, schema `geo`, the Index. **The menu reads places; places never read the menu.**

## Files

| File | What |
|---|---|
| `places.php` | Entry (required from `functions.php`) and the public API below. |
| `geo.php` | The model: the waiting state, the one state setter, the lookup job, the hooks that queue a place. |
| `geocoder.php` | The outside lookup service (Nominatim). The only file that knows it: replacing the service means replacing this file. |
| `admin.php` | The admin notice, the box on a place's edit page, the block editor message, their handlers. |
| `admin-list.php` | The Places screen: views by state, the Map column, row actions, the overview map. |
| `cli.php` | `wp tiagsspace places import \| status \| lookup`. |
| `places-geo.json` | The 74 places of 29 Nov 2026 (Nominatim, four fixed by hand, three No dot), read by `import`. |
| `land.json` | The whole map's coast, a simple line (fjords and small islands left out, 38 KB): Natural Earth 1:10m, public domain (no credit line), built by `bin/menu-land.py`. Drawn by the menu's map at 1× and the Places screen's overview. |
| `land-fine.json` | The fine coast (195 KB), drawn once a map is zoomed: the menu's map past 2.5×, fetched the first time; the place's edit page preview. Same build. |
| `library/js/places/projection.js` | The projection the coast is drawn in, shared by the menu's map and the edit page. |
| `library/js/places/geo-admin.js` | The notice's buttons in place, the edit page's preview and search. |
| `library/js/places/geo-editor.js` | The block editor message. |
| `library/styles/admin-places.css` | Their styles: plain CSS outside Koala, light and dark admin skin. |

The fields themselves are the ACF group "Place on the map", 5b in `library/acf-fields.php`.

## Public API

```php
tiagsspace_place_geo( $term_id )                        // [ lat, lng, kind ] or null (none confirmed, or No dot)
tiagsspace_place_set_geo( $term_id, $lat, $lng, $kind ) // confirm a spot (kind: point / region / country)
tiagsspace_place_set_no_dot( $term_id )                 // No dot, as a decision
tiagsspace_places_land_url()                            // land.json (whole map), versioned
tiagsspace_places_land_fine_url()                       // land-fine.json (zoomed), versioned
tiagsspace_places_projection_url()                      // projection.js, versioned
```

A reader never looks at the meta itself.

## The model

Term meta on `places`:

| Key | Meaning |
|---|---|
| `lat`, `lng` (ACF) | The confirmed spot. |
| `geo_kind` (ACF select) | `point` / `region` / `country`, or `none` = No dot (`lat` / `lng` then cleared). |
| `_tiagsspace_geo_state` | `pending` / `suggested` / `notfound`; absent once confirmed or decided. |
| `_tiagsspace_geo_suggest` | The lookup's answer: `{ lat, lng, kind, label, query, at }`, or `{ query, at, reason }`. |
| `_tiagsspace_geo_tries`, `_tiagsspace_geo_retry` | Failed lookups in a row; no new try before this time. |

A place is in exactly one of these states (`tiagsspace_place_geo_status()`):

- **confirmed**: `lat` / `lng` are numeric.
- **none**: No dot, decided.
- **pending**: waiting for the background lookup.
- **suggested**: looked up and found; waiting for an answer.
- **notfound**: looked up and not found, or the service unreachable five times; waiting for an answer.
- **unchecked**: none of the above. An old place nobody queued.

**A suggestion never reaches a page.** Only a confirmed spot is read.

Every state change goes through `tiagsspace_place_geo_set_state()`. The places the notice asks about are found by their state each time (`tiagsspace_place_geo_waiting()`, one small query, only for users who can edit places), never kept in a list of their own, which two writes at once could lose an id from.

## The flow

1. **A place is made** (`created_term`), whether from the block editor's tag box, the Places screen, REST, MCP or WP-CLI. Without a spot it becomes **pending**. One run of `tiagsspace_place_geo_lookup` is scheduled a minute later; a burst of places gives one run.
2. **The background run** (WP-Cron; production's system cron calls it every 5 minutes). A run already due is kept; a later one (a retry an hour away) is brought forward for a new place.
   - It looks up at most 10 places, one a second, by their name.
   - Found → **suggested**, with the first answer. Nothing → **notfound**.
   - Service unreachable → the place stays pending and is retried an hour later. After 5 failures → notfound, reason `unreachable`.
3. **The admin notice**, on every admin screen while places wait:
   - Each place gets **Confirm** (suggested only), **Edit** and **No dot**.
   - **Later** for the whole notice hides it for 24 hours, unless another place joins the list in the meantime (user meta `tiagsspace_geo_later`).
   - The notice is not shown on the edit page of the place it would list.
4. **The place's edit page**, under the ACF fields:
   - the status line;
   - **Use suggestion**;
   - a preview on the coast: close up, or the whole map; the fields' spot as a dot, the suggestion as a ring;
   - **Search again**: up to 5 candidates; choosing one fills the fields.

   **Update saves what is in the fields: saving is confirming** (`acf/save_post`). Kind No dot keeps the decision and drops the coordinates. Empty fields queue the place again, unless an answer for this name is already waiting.
5. **A rename** of a place still waiting looks it up again under the new name. A confirmed spot never moves on a rename.
6. **The Places screen** (Posts → Places): views above the table, **All · On the map · To answer · Being looked up · No dot · Not looked up** (`?geo=<view>`, with counts; a view with none is left out), a **Map** column (the state in words, the suggestion's address, a link to the spot on OpenStreetMap), row actions **Confirm** (suggested) and **No dot** on places still open (nonced links to the notice's own handler), and under the table an overview map: confirmed places as dots, suggestions as rings, each a link to its place. The edit page's status line links to OpenStreetMap too.
7. **The block editor**: after a post is saved, a note for each of its places still waiting, with a link to the place. Admin notices are not shown in the block editor.

The menu's cache is cleared by its own watch on `lat`, `lng` and `geo_kind` (`library/menu/cache.php`).

## The lookup service

Nominatim (`nominatim.openstreetmap.org`). Its usage policy, kept in `geocoder.php`:

- at most one request a second, across the job and the edit page (the last request's time is in the option `tiagsspace_geocoder_last`);
- a user-agent naming the site;
- no bulk jobs;
- answers cached a day (transients `tiagsspace_geocoder_<md5>`).

Only the place's name, or the words typed in Search again, is sent.

The kind is guessed from the answer:

- `country` → country;
- a state, region, county, island, sea and the like, or `place_rank` 5–12 → region;
- anything else → point.

## Commands

```
wp tiagsspace places import [<file>] [--dry-run]   # spots and No dot from a JSON file (default places-geo.json), matched by name
wp tiagsspace places status [--format=<format>]    # every place: state, spot, kind, suggestion
wp tiagsspace places lookup [<id>…] [--missing]    # look places up now (--missing: every unchecked one); the notice then asks
```

On production, add `</dev/null` to every `wp` call over ssh.

Once per environment: run `import`, then `lookup --missing` for the places made since the file.
