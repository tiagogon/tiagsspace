# The menu

One register with six ways in, **Series · Time · Place · Medium · Links · About**, the same table each time: name, years and a strip of the latest sets' pictures, whose "+N" says how many more. No column of counts and no word over the pictures (Tiago, 4 Dec 2026: the strip shows it). Designed by Tiago, 28 Nov – 4 Dec 2026, on a design page that was removed once everything was in the theme (git history has it, last state 4 Dec 2026). A look is now changed here directly: `_region-menu.scss` and `menu.js`.

**The server decides every row, the script only draws.** Which sets count, the order of the series, the two rows per year and a medium counting its kinds are all worked out in PHP (`rows.php`). `wp tiagsspace menu dump` prints exactly what a visitor will read.

## Two ways in, six tabs (4 Dec 2026)

**Since 5 Dec 2026 the menu is a sheet from the side** (Tiago: "not go into a dark room"). It slides in from the right edge and back out on the menu's one movement (`transform`, `--menu-move` 0.7s on `--menu-move-ease`, `cubic-bezier(.45, 0, .2, 1)`, the same both ways; a fade under reduced motion; see **Motion**) and from `xl` (1200px) takes half the window up to 1600, holds 800px until a third catches up at 2400, then a third: 600 at 1200, 720 at 1440, 800 at 1600–2400, 853 at 2560 (`max(100vw / 3, min(50vw, 800px))`; Tiago, 5 Dec 2026: never a jump, never narrower on a bigger window; before, half with a 720px floor, then a third), the whole window below `xl` (`--menu-w` on `:root`, `_region-menu.scss`). From `xl` the sheet is **docked**: the page stays live beside it (see **Docked, and across pages**). Below `xl` the page stays in view at full strength, still and `inert`; a press on it closes the menu (`menu.js`, the press reaches the document, its click is swallowed). The **six tabs are one row in the sheet's line** (`tiagsspace_menu_ways_render()`, printed by `tiagsspace_menu_render()`), on the header line's height, **in two groups** (Tiago, 5 Dec 2026): Series, Time, Place, Medium at the left, Links and About at the right beside the cross (`margin-left: auto` on the Links tab; one tablist, so slides, swipes and arrows still go through all six); the plus / cross stays at the top right. The header line stays: from `xl` whole, kept to the width left of the sheet; below `xl` only the site's name, what follows it fading, and the tabs follow the name (`.menu__home`, an unseen copy of the name, holds its width; `.shows-name` shows it when the header's name has scrolled away, a phone single). Before 5 Dec the sheet covered the window, the header line faded and the tabs slid out of the header's icons (git history).

**On phones (under 576px) the menu is a plain list** (Tiago, 5 Dec 2026: the pictures were too much to look at and to load): one line per row, the name at the left and its years at the right, at 22px (`$font-size-content`), no column heads, no pictures. `strip()` in `menu.js` writes nothing under `PHONE`, so no picture or teaser is asked for. A long name wraps, never "…"; every row is at least 44px tall, a finger's target. On Place the map waits behind its own line, "Map +", held at the top (`.menu-mapline`, `phoneMap()`): only a tap fetches `menu-map.js` and the coast and draws the map, held at the bottom as on bigger screens; "Map −" takes it away, and the choice is kept across tabs, closing and widths (`state.phoneMap`, `'map'` in the open rows). Across 576px while open the tab is drawn again as it was. From 576 up nothing changes. The column heads, where they show, are the rows' size (30px) and spacing (5 Dec 2026).

**Since 4 Dec 2026 (evening) there is no folder** (`config.php` `'folder' => false`): the site's name starts at the line's edge again; the **plus at the top right is the only way in** and opens on the page's own tab (no `body.menu-folder`). Without the script there is no way into the menu; the Index is on the About tab. Before the name stands an illustration, a mark and not a link (`'marks'` `'name'`, `25-thg`, THG drawn like the picture's TSH; the torn flag `08-torn-flag` before it; `tiagsspace_menu_name_mark()`, `body.menu-name-mark`, which shifts the name by the folder's width as `body.menu-folder` did); it is in the line's blend base like the words and fades with them while the menu is open. Try others in the "Before the name" slot of `graphics.html`. `'folder' => true` brings back the folder as a second way into the sheet (the plus then opens on Links); before 5 Dec it also brought what follows (the tabs sliding out of the icons are gone): the header has two ways into the menu: the **folder** at the left, before the site's name (it opens on the page's own tab), and the **lines** at the top right (`tiagsspace_menu_lines_render()`, proposal 1 of `library/images/graphics.html`; they open on Links). Open, the folder shows open (📁 → 📂) and the lines are a cross; either one closes the menu. The tabs are an emoji each (`config.php` `'emoji'`; Tiago, 4 Dec 2026, chosen on `library/images/graphics.html`), in two rows that wait behind the icons and come out only while the menu is open: Series 🗃️, Time 🗓️, Place 📌, Medium 🏷️ to the right of the folder, over the site's name, which fades; Links 🔗 and About 📟 to the left of the lines. **On trial since 4 Dec 2026: `'icons' => 'marks'`**, set P4 "Faces and voices" of `graphics.html`: the folder is the word **THG** in Lora 600 (as wide and as high in its square as the TSH of Tiago's animated picture, which never changes when the menu opens), the tabs are illustrations cut from that picture (`library/images/menu-marks/`, all 24, white on transparent, 96px; numbered as on `graphics.html`; plus `25-thg`, THG in Lora regular cut as an illustration at TSH's exact box and stroke, made with a canvas in headless Chrome, 4 Dec 2026), each a CSS mask over the page's ink at the emojis' size: Series Λ, Time a swirl, Place a winding line, Medium a face with headphones, Links a paperclip, About a face; and the lines at the top right become the picture's **circled X** (`18-circled-x`, Tiago, 5 Dec 2026; the plus `09-plus` before): turned 45° it is a circled plus at rest, and turns clockwise upright, a cross that closes, while the menu is open (`'marks'` `'lines'`, `.menu-lines__mark`; the two angles are `'lines_turn'`, `array( -45, 0 )`, printed as `--turn-rest` / `--turn-open` on the mark; the plus was `array( 0, 45 )`, the CSS fallbacks; the script only needs the button, so nothing changed there). `'emoji'` brings back the emojis, `'drawn'` the drawn line icons and the line folder of `icons.php`. A new tab's icon is one file name in `config.php` `'marks'` and one emoji (and one drawing in `icons.php`). One order runs across both rows, so the slides and the swipe go Series → … → Medium → Links → About. Nothing fades: the chosen tab has a short ink line under it. The menu's own line keeps its height but shows nothing.

**The sheet's paper is the page's own gradient**, light or dark as the page, fully opaque (Tiago, 5 Dec 2026; `--tg-paper-bottom` / `--tg-paper-top`, `_foundations-themes.scss`; before, plain white / black, and before that the gradient at the lightbox's 95%; a swap, plain page and gradient sheet, and the gradient upside down on the sheet were tried and dropped). What is held while the list scrolls (the menu's line, the column heads, a phone's map line, the map) paints **the slice of that paper it stands on** (`menu-paper()` in `_region-menu.scss`: the same gradient, as tall as the sheet, `--menu-h`, started where the part is held: the top, `--menu-band-up` under the menu's line, or the bottom), so the paper reads as one and the rows pass under it unseen. `holdSet()` in `menu.js` writes the three values when the menu's line or the window changes size; nothing runs while scrolling (5 Dec 2026, evening; before, `clipRows()` cut the table bodies with `clip-path` on every scroll frame, which repainted them). A new held part gets `menu-paper()` with the place it is held at.

## Files

| File | What it does |
|---|---|
| `menu.php` | Entry point, required from `functions.php`. It requires the rest and stores a place's coordinates. |
| `config.php` | **Start here.** The series (which are closed), a series' name in the menu (films → "Movimento"), the Links tab, every word, and the fixed values (24 pictures a row, 112px small pictures, 12-hour cache limit). |
| `rows.php` | The builders: `tiagsspace_menu_sets()` (every set a visitor can reach, newest first) and `tiagsspace_menu_rows( $tab, $sets )`. Data in, data out: no HTML, no cache. |
| `data.php` | `tiagsspace_menu_build()` (now) and `tiagsspace_menu_data()` (cached): the JSON the script reads. |
| `cache.php` | When the cache is thrown away and rebuilt (see **Cache**). |
| `thumbs.php` | The strips' small pictures (see **Pictures**). |
| `current.php` | `tiagsspace_menu_current()`: the tab that opens first and the row marked, for this page. |
| `rest.php` | `GET /wp-json/tiagsspace/v1/menu`. |
| `cli.php` | `wp tiagsspace menu dump \| rebuild \| thumbs \| places-geo`. |
| `icons.php` | The tabs' icons (`tiagsspace_menu_icon( $key )`) and the folder (`tiagsspace_menu_folder_render()`): the illustrations of `config.php` `'marks'` (`tiagsspace_menu_mark()`: a span with the file as `--mark`, versioned), the emojis of `'emoji'`, or one line drawing each on the 36-unit grid (`'drawn'`); styled in `_region-header-nav.scss` (`.menu-mark`, `.menu-folder-mark`, `.menu-folder-word`, `.menu-emoji`, `.menu-folder-emoji`, `.menu-icon`). |
| `render.php` | The frame, printed by `template-parts/header-menu.php`: a dialog with the menu's line (an unseen copy of the site's name, then the six tabs) and an empty panel, the REST address, the tab and row of this page, and the words. Also the folder's address (the Index page), the script's enqueue, `menu-restore.js` printed inline at the top of `<head>`, and the speculation rule that prefetches the menu's links. |
| `../js/menu/menu.js` | The script (an ES module): loads the data once the page is idle (on hover / focus / touch of the plus when saving data), draws the tables and strips, the "+" rows, opening and closing, the keys, docking beside the page, the note for the next page and the state in the history entry. Motion values are read from the stylesheet. |
| `../js/menu/menu-restore.js` | Inline at the top of `<head>`: opens the menu again before the first paint after one of its links, on Back and on a reload (see **Docked, and across pages**). |
| `../styles/_region-menu.scss` | The looks. Motion values are custom properties: the one movement (`--menu-move`, `--menu-move-ease`) on `:root`, the "+" rows' on `.menu`. |
| `land.json` | The coast (see **Map**). |
| `places-geo.json` | Each place's coordinates, read once per environment by `wp tiagsspace menu places-geo` (see **Map**). |

The ACF group "Place on the map" (lat / lng on `places` terms) is in `library/acf-fields.php` (5b), with the theme's other groups.

## The data

`GET /wp-json/tiagsspace/v1/menu` answers:

```
{
  version: 2,                 bumped when the shape changes (the script checks it; 2: the About tab)
  hash:    "a1b2c3d4e5f6",    md5 of everything below except `built`: the ETag and the page's ?v=
  built:   "2026-12-03T…",
  words:   { … },             config.php, tiagsspace_menu_words()
  tabs: {
    series: [ row ],
    time:   [ row ],
    place:  [ row ],
    medium: [ row ],
    links:  [ { type, name, url, external } ],   the links that leave the site
    about:  [ { type, name, url, external } ]    the Index, the About page, the email
  },
  sets: { "<post id>": { image: { src, w, h }, teaser?: { src } } }
}
```

A row about sets:

| Key | Meaning |
|---|---|
| `key` | Unique in its tab, also used by `current.php`: a series' post type, `log-<branch id>`, a place's or medium's term id, `p<year>` (a year posted), `p<year>-<month>`. |
| `parent` | Present on rows shown by their parent's "+" (a Log branch, a month, a kind of medium). |
| `name`, `url` | What is written and where a click on the row goes (always an archive, never a single set). |
| `year` | Time only, on the first row of each year. |
| `from`, `to` | Series: years of the first and last published set. Place, Medium: years of the material (`from` terms). |
| `open` | Series only: false for a closed series or an archived branch. |
| `count` | Sets. |
| `pictures` | Sets with a picture (the strip's total, for "+N"). |
| `sets` | The latest pictures' post ids, at most 24. |
| `lat`, `lng` | Place only, when the term has them. |

`sets` holds only the sets some strip shows.

## Rules (decided by Tiago)

- **Visible sets only**: published, in a series (`config.php`), not flagged `hide_post_from_main_page_archives_and_feed`. This is the same rule as `tiagsspace_archive_stats()`, so the menu's counts are the archive descriptions' counts.
- **Columns**: every column but the pictures' is as wide as its widest cell, rows behind a "+" included, so the gap between columns is the cells' 1em everywhere and opening a "+" never moves them (Tiago, 5 Dec 2026). `fitColumns()` in `menu.js` lays an unseen copy of the table out at its natural widths (`.menu-table--measure`) and writes the widths on the `<col>`s; the widths in `table()` are only the first guess.
- **Series**, in three groups:
  - the open series, the one with the most recent post first;
  - the Log, with its branches under it (open branches by latest post, archived ones last ended first);
  - the closed series, last ended first.
- **Time** (Tiago, 5 Dec 2026: the date of publication only, for now): one row per year sets went up, newest first, to `/2022/`; one column, then the pictures. The year's "+" shows its months (collapsed by default), in three capitals, DEC, NOV… (`config.php` words `months`), newest first, each nested under the year in the same column (no Month column, Tiago, 5 Dec 2026), to `/2022/03/`. The Dated rows (the material's years, `/from/2022/`) were dropped; their code is in git history (last in commit 457f90d). A `/from/` page opens on Time with no row marked.
- **Place**: most sets first. The name's column head re-sorts by name in the browser. The years are one column ("2020–2022") with an empty head (Tiago, 5 Dec 2026). The map is held at the bottom of the window, the table scrolling above it.
- **Medium**: the tree, alphabetical at each level (Tiago, 5 Dec 2026; was most sets first). A term counts its kinds' sets too ("Photography" includes the iPhone sets).
- **Links**: the Index page first (type Pages), then About, Email, the platforms and the lists.

## Cache

There is one transient, `tiagsspace_menu_data`. `tiagsspace_menu_flush()` deletes it and schedules one rebuild 30 s later. WordPress refuses a duplicate single event within ten minutes, so a burst of saves gives one rebuild. The cache also expires after 12 hours, so a change every hook missed mends itself within half a day.

It is flushed by:
- the archive's own signal, the option `tiagsspace_archive_stats_salt`. It is bumped on every publish and unpublish, and by `library/move-sets.php` and the migrations, which write to the database with no save hook;
- `set_object_terms` for `from`, `places`, `medium` and `log-branch` on a published set. This covers the editor, bulk edit, WP-CLI and plugins;
- post meta `_thumbnail_id`, `video_thumbnail` and the hide flag on a published set (the gallery editor's "Set as featured image" changes only `_thumbnail_id`);
- a published set's date;
- terms of those taxonomies created, edited or deleted, and their meta `is_archived`, `lat` and `lng`;
- `tiagsspace_attachment_file_replaced` (the black-and-white save);
- the Index or About page's slug.

**The version is the hash of the data**, not a counter. A save that changes nothing in the menu, such as editing a set's text, keeps the same hash, so browsers keep their copy.

**Why not a salt in the key, as `tiagsspace_archive_stats()` uses?** That function has many entries (one per term or series) that must all go at once. The menu is one entry. A salted key would leave an orphan of about 140 KB in `wp_options` on every save.

## Pictures

Strips show each set's archive picture (its featured image) 56px tall. `thumbnail` (480 wide) would make one opening pull several MB. So each archive picture, and only those (about 530), gets a copy 112px tall, about 6 KB each.

The copy is **not** in the attachment's `sizes`:
- a size there slips into core's srcsets;
- `wp media regenerate` and the black-and-white rebuild drop it.

Instead it is stored as meta `_tiagsspace_menu_thumb` = `{ file, w, h }`, beside the attachment's file. It is deleted with the attachment, and deleted (then remade) when the file is replaced.

Copies are made by the cron rebuild (60 at a time) and by `wp tiagsspace menu thumbs`, **never in a visitor's request**. Until a set has one, the data falls back to `thumbnail`.

A set whose archive teaser is a video (`video_thumbnail`) also gets `teaser.src`: the menu's own small copy of it when it exists, else the smallest MP4 of its Videopack versions (`tiagsspace_video_mp4_sources()`). The small copy (`thumbs.php`, 5 Dec 2026) is `<name>-menu.mp4` beside the video, 112px tall like the stills, H.264, no sound, the whole loop up to 30 s (a cut would break the seam), meta `_tiagsspace_menu_loop`; made with ffmpeg (`tiagsspace_audio_tool()`) from Videopack's smallest version by the cron rebuild (three per run) and `wp tiagsspace menu thumbs`, never in a visitor's request; deleted with the video and when its file is replaced. The seven local ones are 26–114 KB (Videopack's were 0.3–3.1 MB).

**Every strip ends at the column's right edge** (Tiago, 5 Dec 2026): the pictures run to it, the last one cut there, and "+N" stands at the right end, where the pictures fade into the paper over 3em, so the strips read as one block. Nothing is painted over the pictures: they ride inside `.menu-strip__view`, whose mask (on `.menu-strip.has-more`, the fade's end at `--more-w`, the label's width, written by `fitStrips()`) fades them out, so the sheet's own paper shows through on every browser (before 5 Dec 2026, evening: the gradient painted on the label with `background-attachment: fixed`, which iOS ignores, a band on an iPad). N counts the pictures not wholly clear of the label; a strip that shows everything has no "+N". `fitStrips()` in `menu.js` does the sums, on the page on screen only and in two passes (every strip's box read, then every strip written, so the browser lays the page out once, not once a row); the label's width is worked out, not measured, from two unseen labels measured once (its digits are tabular). It runs when a tab is drawn, a row opens and the panel's width changes.

**The row pointed at slides** (Tiago, 5 Dec 2026): with a mouse or pen over a row, its pictures travel slowly from right to left (`SLIDE_SPEED`, 18px a second), round and round like a departures board; pointing at another row stops the first where it is, and each row goes on from where it last stopped (kept until the tab is drawn again). The first time, `loopStrip()` shows all the row's pictures (up to `strip_max`) and appends a copy of them without videos, so the loop has no seam; the pictures ride on `.menu-strip__track`, moved by one Web Animation per strip (`translateX` by one round, linear, endless), played while the row is pointed at and paused when it is left, so the browser runs it off the main thread and a paused one keeps its place (5 Dec 2026, evening; before, a `requestAnimationFrame` loop wrote `data-pos` and the transform each frame). A refit keeps the speed and the place (`setPeriod()`). A strip with nothing hidden does not slide; none slides under reduced motion or on touch. The other rows' pictures stay whole (they no longer step back to .3).

## Map

Each place's dot comes from the ACF fields lat / lng on its term. A place without coordinates has no dot.

Fill them once per environment:

```
wp tiagsspace menu places-geo library/menu/places-geo.json
```

The file's places are matched **by name**: its ids are production's. Coordinates come from Nominatim, with four fixed by hand. Screen, SWANA and Moita da Vide are left without coordinates.

The coast is `land.json`, built by `bin/menu-land.py` from **Natural Earth** 1:10m land and minor islands (public domain, so no credit line anywhere). Its projection and framing (Lambert azimuthal equal-area, lat 50 / lon 22, viewBox 1000 × 787.4) are fixed in the script, and the dots are projected with the same numbers (`menu-map.js` reads them from the file). One line level, the finest (0.2), drawn at every zoom: the script still works out the coarser 0.7, from which the finest takes its box and its tolerance's cap, but writes only the finest (`--all-levels` writes both, to compare). About 195 KB, 62 KB gzipped; until 5 Dec 2026 the file carried both, 390 KB, though the map never drew the coarse one.

The map is `library/js/menu/menu-map.js` (`createMap( figure, { land, rows, words, marked, still, onBusy } )`), imported by `menu.js` the first time Place is shown, together with `land.json` (both URLs printed versioned on the frame: `data-map`, `data-land`). It draws the coast and the dots, and does zoom and drag. The coast and the dots are there at once, with no draw-in (Tiago, 5 Dec 2026; before, a strip of paper slid off the coast and the dots faded in). Both files are asked for as soon as the menu opens (not on phones, nor when saving data), so the map is ready when Place is chosen. Zoom and drag: pointer, ⌘ / Ctrl + wheel, pinch, two fingers on touch, double click or tap, + − Whole map, the keys on the focused map. Pointing and row lines stay in `menu.js`. The map comes after the table and is held at the bottom of the window (`position: sticky; bottom: 0`, on its slice of the paper, so the rows pass under it; Tiago, 4 Dec 2026): always in view, the table scrolling above it, and at the end of the list it stays where it is (its `-40px` bottom margin covers the sheet's padding). A dot pointed at for 180ms shows its name, gives its row its lines and brings the row to the middle of the space between the column heads and the map (`centerRow()`); on a touch screen the first tap on a dot does that, a second opens it. A slide freezes the leaving page's map where it was held, like its column heads.

## Commands

```
wp tiagsspace menu dump [--tab=series|time|place|medium|links] [--format=json]
wp tiagsspace menu rebuild
wp tiagsspace menu thumbs [--force] [--limit=<n>]
wp tiagsspace menu places-geo <file> [--dry-run]
```

**Before and after any change here, run `dump` and diff the two.** On production, run `thumbs` detached (`nohup … &`, with a log). The first run makes about 530 files.

## Opening and closing

- The folder in the header (only with `'folder' => true`) is a link to the Index page. Without the script it opens that page; the script makes it the menu's button. A modified click (⌘, Ctrl, Shift) still opens the page. Without the folder the plus is the button, and focus returns to it on closing.
- **M** opens and closes the menu, **Esc** closes it. M is left alone in a field, with a modifier key, in fullscreen and while a lightbox is open.
- Below `xl`, while it is open, the lower bar steps aside, the page behind stays in view but cannot scroll and is `inert`, except the plus (and the folder). A press on it closes the menu. From `xl` the page stays live (next section). Focus goes to the row marked for this page, else the chosen tab, and returns to the plus on closing.
- **The site's name never moves and stays** (Tiago, 4–5 Dec 2026): the header's own name is the name, open or closed. Below `xl` only what follows it fades (" / Dusk"); the sheet's line starts with an unseen copy of it (`.menu__home`, the header's own `tiagsspace_render_crumb()`, "S" on phones) so the tabs start after it.
- **Changing tab slides** (Tiago, 4 Dec 2026). The panel holds one page (`.menu__page`). The old page leaves the whole width exactly as it looked (its scroll kept, its held column heads pinned where they were held) and the new one comes in from the other side, in the tabs' order, at its top (or with the marked row in the middle). The new page arrives whole. The pages move on the sheet's own movement (`--menu-move`, `--menu-move-ease`, read into `M.move` / `M.moveEase`; Tiago, 5 Dec 2026: the sheet as fast as the tabs); a swipe let go finishes the rest of it in proportion; instant under reduced motion; a tab chosen meanwhile ends the running slide.
- **Motion** (Tiago, 5 Dec 2026: slower, more elegant and natural, nothing loading in): **one movement**, `--menu-move` (0.7s) on `--menu-move-ease` (`cubic-bezier(.45, 0, .2, 1)`, a soft start and a long settle), the same in and out, for the sheet (covering or docked, in the view transition too, where the page's cross-fade runs on it as well), the pages from tab to tab and the plus / cross turning (`--lines-dur` and the mark's curve in `_region-header-nav.scss` read it). No duration or curve of the movement is typed anywhere else. **Nothing inside the sheet comes in**: rows, column heads, the line under them and the map are drawn whole with the sheet (the `.menu-in` stagger, `.is-ready`, the heads' line drawing in and the map's wipe are gone). **Only pictures fade**, as every picture on the page (`$image-fade-duration` / `$image-fade-easing`, `_component-image-fade.scss`), all at once, no cascade; one already in the browser's cache (complete when its page is put in, or loaded within 80ms of it) gets `is-instant` and is simply there. The "+" rows keep their own gentle opening and closing (`--menu-open`, `--menu-close`, `--menu-stagger`). The sheet is `contain: layout paint style`, so work inside it never lays out the live page beside it, and the other way round.
- **Swipe** on touch screens: one finger moved sideways (10px, more sideways than down) pulls the next or previous tab in; let go past a quarter of the width or with a flick and it changes, else it springs back. Past the first and last tab the page only gives a little. Not on the map (one finger scrolls, two move it). The panel is `touch-action: pan-y`.
- **Focus rings are for the keyboard.** `data-input` on `.menu` is `pointer` after any press and `keys` after any key; rings show only for `keys`, so a click anywhere leaves none (Bootstrap's `button:focus` ring is removed too). Opening with M lands on the marked row with its ring.
- The marked row may sit behind a "+" (a Log branch, a month, a kind): its parents open by themselves, and so do its own rows (the Log's branches on the Log page, a year's months on the year's page).
- **The "+" / "−" stands after the name** (Tiago, 5 Dec 2026; before, it stood in front), a word space after it, so the rows it opens read as nested under the name (1.1em in per level). **Following a row's link opens its rows** too (`openRowOf()`): the Log clicked loads beside the sheet with its branches shown, to go further in.
- **Opened again on the same page, it is as it was left** (Tiago, 5 Dec 2026): the same tab, scroll, open and closed "+" rows and sort (`state.last`, taken on closing; the plus or M with no other tab asked). A new page starts fresh, except after one of the menu's links (next section).
- **Medium's first level is open by default** (Tiago, 5 Dec 2026; `openDefaults()`): the kinds under each medium show, deeper ones stay behind their "+". A restore sets the exact rows saved (`setOpenRows()`), closed ones included.
- The data is fetched once the page is idle (`requestIdleCallback`, at most 2s after `load`), so the first opening finds every row there; when saving data (`saveData`, `prefers-reduced-data`) only when the pointer reaches the plus, it gets focus or a finger touches it, and on M. Until it arrives the panel shows "...". A failed load shows one line and "Try again".
- The moving pictures play only while the menu is open and they are in view. When the device asks to save data (`navigator.connection.saveData`, `prefers-reduced-data: reduce`) `strip()` writes none: the still pictures stay (Tiago, 5 Dec 2026). Following a link below `xl`, they let go of their downloads, so Firefox can keep the page for Back. Back to a kept page shows the menu closed below `xl`, as it was left from `xl`.

## Docked, and across pages (5 Dec 2026)

Tiago: on a big screen a click in the menu opens that page on the left and the menu stays open; the visitor closes it by hand; a set clicked on the page opens normally, menu closed; Back finds the menu open again; the address stays clean. Phones unchanged. Each click is still a normal page load (no single-page app): the next page is drawn with the sheet already open.

- **Docked** (`html.menu-docked`, set by `menu.js` while open at ≥1200px; a `matchMedia` listener switches live): no `inert`, no scroll lock, no closing on a press outside, the lower bar shows, no `role="dialog"` (the inner `<nav>` names it), no focus trap. Esc, M and the plus close it; Esc and M step aside while a lightbox or a film in fullscreen is open. `body` gets `padding-right: var(--menu-w)` and from `xl` until the page beside the sheet is 992px wide (the window at 1792) `col-md-N` / `offset-md-N` win over the lg/xl columns (one Sass loop, `$menu-docked-page-lg`), so the page takes the tablet layout it already has; from 1792 it keeps its own lg/xl columns. Opening and closing keep the visitor's place: `pageAnchor()` takes a picture, item or paragraph at 30% of the window's height (looked for from the middle of the page outwards, never a whole article or section), the classes change, `tiagsspaceMasonry.layoutAll( { near: anchor, margin: 1.5 windows } )` places at once what decides where the anchor lands (every grid and picture above it) and what is seen around it, and the pictures further down in the next frames, out of sight (a 500-picture archive near its top: about 22 ms → 10 ms before the sheet moves; deep down nearly all of it is above the anchor, so about the same), the window scrolls by the difference, and `tiagsspace:page-width` goes to `window` (Infinite Scroll re-checks its distance). **A page at its top stays at its top** (`scrollY` ≤ 1 before the change: no anchor scroll, back to 0 if the layout moved it; 5 Dec 2026): kept in place, the picture at 30% moved down when the page widened again and the first row went under the header line, on any browser, depending on the window size and the pictures' shapes. The anchor is taken **before** a view transition starts: inside one, `elementFromPoint()` hits the transition's layer.
- **Same-page transition**: where `document.startViewTransition` exists and motion is allowed, docking and undocking run inside one (`html.menu-vt`, `menu-vt-open` / `menu-vt-close`): the sheet (`tg-menu`) slides as one piece, the plus (`tg-plus`) stays on top, **the pictures on screen glide** from their old box to their new one with the sheet (Tiago, 5 Dec 2026), and the rest of the page (text, year separators), the header line and the lower bar cross-fade from one width to the other **on the same clock** (`--menu-move` on `--menu-move-ease`; Tiago, 5 Dec 2026: one movement, built so it cannot drift; before, 0.25s, so the page settled long before the sheet arrived). The plus turning is a CSS transition of its own, started a moment before the transition's animations; on `vt.ready`, `syncToTransition()` sets its `startTime` to the sheet group's, so every part shares one start, one length and one curve. Text fades rather than travels, since its lines reflow. The glide: `nameInView()` in `menu.js` names every `.masonry-item:not(.year-separator)` and `.thumbnail.item:not(.hgallery__item)` from one window above the screen to two below it, `tg-g<n>` with the class `tg-glide`, once before the change and once after it; the ones on screen first, then the nearest, at most 160 (`GLIDE_MAX`). The margin is what lets a picture the new width brings on screen travel with the others: named only after the change, it faded in where it landed (Tiago's recording, 5 Dec 2026); the names are taken off when the transition ends (and by a new one that skips it). A picture on both sides moves and resizes at the sheet's timing (`--menu-move`, both ways) with no fade inside its box; one on only one side fades. Horizontal strips are left out: a named item would escape the strip's clip. Chrome refuses `:not(:only-child)` on these pseudo-elements, so in `_region-menu.scss` the pair is the rule and `:only-child` the exception. The header line (`tg-title`) and the lower bar (`tg-lower`) are named too, so the pictures pass under them as on the page; their groups have `mix-blend-mode: difference`, blending with what is under them inside the transition as the live blocks do.
- **The note for the next page**: a plain click on an internal link in the docked sheet writes `sessionStorage['tiagsspace-menu-next']` = { url, tab, scroll, sort, open ("+" rows), key (the row), keys (keyboard?), t }, marks the row (`.is-pending`, its two lines) and lets the link go. `menu-restore.js` on the next page uses it once, if the address matches and it is under a minute old.
- **The history entry**: `history.replaceState()` keeps `{ tgMenu: { tab, scroll, sort, open } }` (the address untouched): at once on opening, closing and changing width, 400ms after a scroll, a tab, a "+" or a sort, and on `pagehide`. Closing by hand writes `tgMenu: null`; covering (below `xl`) writes nothing open. Back (Firefox reloads; Chrome and Safari show the kept page as it was) and a reload find it through `menu-restore.js`.
- **Before the first paint** (`menu-restore.js`, inline, sessionStorage and `history.state` only): at ≥1200px it adds `menu-open menu-docked menu-restoring` to `<html>`; the CSS shows the sheet open with no motion and the page already narrow, so Masonry lays the grids out narrow from the start. `menu.js` then reopens the same tab, "+" rows, sort and scroll (`restore()` / `applyRestore()`); the rows come from the data kept in `sessionStorage['tiagsspace-menu-data']` (the REST address, which carries the version, then the JSON as text; written after every load) or the network. `menu-restoring` is lifted once the pictures in view are in (0.7s at most), so they show without their fade. Focus goes to the row clicked only after a keyboard click.
- **Between pages** (Chrome, Safari 18.2+; Firefox when it ships them): only that click opts in, the page left on the click (`menu.js` `pageTransition()`) and the page arriving (`menu-restore.js`), each with a `<style id="tg-page-vt">@view-transition{navigation:auto}</style>` and `html.menu-vt-page`. The old sheet is held opaque and the new one hidden for the 0.25s cross-fade, so the sheet never shows empty. No other link of the site has a transition. A hidden tab skips it.
- **Prefetch**: a speculation rule (`render.php`, through core's `wp_load_speculation_rules`) prefetches `#site-menu a` with eagerness `moderate` (pointed at for ~200ms, or pressed). **Prefetch only, never prerender**: a prerendered page would run `menu-restore.js` before the click writes its note. Core prints no rules for logged-in users. On production, the nginx bot wall must let `Sec-Purpose: prefetch` requests through.

## Changing things

| To change | Do this |
|---|---|
| A word | Edit `tiagsspace_menu_words()`. |
| A link | Edit `tiagsspace_menu_links()`. |
| A series' name in the menu | Edit `names` in `tiagsspace_menu_config()`. |
| Add a series | Add it to `series` (and to `closed` when it ends). Then do the rest of the "new series" list in `.claude/rules/instructions AI.md`. |
| The JSON's shape | Bump `TIAGSSPACE_MENU_DATA_VERSION` (`data.php`) and the script's expected version together. |
