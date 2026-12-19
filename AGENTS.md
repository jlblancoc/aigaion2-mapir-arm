# AGENTS.md

Notes for coding agents working on this repository.

## What this is

A customized fork of [Aigaion 2](http://www.aigaion.de/) (a PHP/MySQL
bibliography manager built on a vendored CodeIgniter 1.7) used by the MAPIR
and ARM research groups. It is deployed at `https://ingmec.ual.es/aigaion2/`.

Commit `f5bddb5` ("original version") is the imported baseline. It already
carried older group customizations (the `mapir_*` export views, the
`*AsOrderedMap` queries, `mapir_pub_export.php`). `git diff f5bddb5 master`
shows everything changed since then. The main extras are **custom export
views** that render publication lists to embed (iframe) in group and personal
web pages, plus a key=value "userfields" scheme for thumbnails and journal
rankings.

## Layout

- `index.php`: per-install entry point and config (root URL, DB credentials).
  It is gitignored and must never be committed. Templates: `index.php.templ`,
  `sample_index.php`.
- `aigaionengine/`: the application (`controllers/`, `libraries/` where
  `*_db.php` act as models, `helpers/`, `views/`, `config/`).
- `codeigniter/`: vendored framework, patched in place (no composer, no
  upstream to update from).
- `export_css/`: style sheets selectable through the `css` URL segment, an
  optional `<name>.head` HTML snippet injected after `<body>` by the
  standalone views, and the icons (pdf, doi, bibtex...) those views use.
- `webcontent/`: themes and JavaScript (Prototype/script.aculo.us era).
- `attachments/`: uploaded files. `nbproject/`: NetBeans metadata, ignore it.
- `README.md` and `HowTo_Use_It.md` are end-user docs, in Spanish.

## Custom features and where they live

Export controller methods (`aigaionengine/controllers/export.php`), all
parameters as URL segments after `index.php/export/`:

| Method | Segments |
|---|---|
| `bytopic`, `byauthor` | `<id>/<withlinks>/<css>/<filtertype>/<view>/<orderby>/<maxyearsfromnow>` |
| `byid` | `<pub_id>/<withlinks>/<css>/<view>` |
| `byauthor_tabbed` | `<author_id>/<withlinks>/<css>/<filtertype>/<list_type>/<maxyearsfromnow>` |

- `filtertype` and `maxyearsfromnow` use the literal `none` for "no filter";
  `orderby` is `type` or `year`.
- `<view>` is loaded as `views/export/<view>.php`: `mapir_formatted_list`
  (text) or `mapir_formatted_image_list` (thumbnail per entry). Each
  publication gets `firstattachment` (URL of its first attachment) added by
  the controller.
- `byauthor_tabbed` renders `views/export/author_tabbed_view.php`: "By Type"
  and "By Year" tabs with collapsible type sections (inline CSS and JS). Both
  tabs use `mapir_formatted_image_list_embed.php`, the body-only twin of
  `mapir_formatted_image_list.php`; `list_type` only decides `hide_bullets`.
  Per-entry rendering is duplicated between these two image views: keep them
  in sync.
- Ordering and type filtering: `getForTopicAsOrderedMap()` and
  `getForAuthorAsOrderedMap()` in `libraries/publication_db.php`.
- `mapir_pub_export.php` (and the older `jafmaexport.php`): standalone scripts
  that take query-string parameters (documented in `HowTo_Use_It.md`) and
  redirect to, or iframe, the export URLs above. They do not go through
  `index.php`, so they derive `AIGAION_ROOT_URL` from the request.
- `views/publications/list.php`: on author and topic pages, adds a
  quartile/tercile stats table and an "Embed/share publication links" box
  with ready-made export URLs.

Userfields (`aigaionengine/helpers/my_userfields.php`):

- Stored in the publication `userfields` column as
  `key=<urlencoded value>,key=...`. A legacy value that is a bare URL is read
  as `img_url`.
- `$USERFIELDS_DEFINITIONS` lists the known keys (`img_url`, `rank_*`,
  `impact_factor`). Adding an entry there is enough: the edit form
  (`views/publications/edit.php`) and `getAllUserFields()` in
  `webcontent/javascript/publications.js` pick it up.
- `pub_get_ranking()` computes Q/T from `rank_pos_in_category` /
  `rank_num_in_category`; `my_print_pub_ranking()` prints it for articles.
- Userfields are deliberately not exported to BibTeX
  (`helpers/export_helper.php`).

If you change the export URL segments, also update `mapir_pub_export.php`,
`HowTo_Use_It.md`, the share links in `views/publications/list.php` and this
file.

## PHP and MySQL compatibility

Production runs PHP 8.4 (dedicated PHP-FPM pool) and MySQL 8.0. The README
states PHP 7.4 to 8.4; recent commits also remove PHP 8.5 deprecations. The
PHP 8 port was validated with differential tests (original code on PHP 7.4 vs
patched code on PHP 8.4, same database), so behavior should not change.

When touching legacy code, do not reintroduce:

- PHP4-style constructors (use `__construct`), `${var}` interpolation,
  `$str{0}` offsets, call-time pass-by-reference, `ereg*`,
  `get_magic_quotes_gpc()`, `E_STRICT`, `(double)` / `(boolean)` casts,
  `xml_parser_free()` / `imagedestroy()`.
- `count()`/`sizeof()` on non-arrays, or implicit creation of objects from
  null.
- Loose comparisons whose PHP 8 result differs from PHP 7 (`0 == ""` is now
  false). Where old behavior matters, spell it out (see
  `helpers/maintenance_helper.php`).
- Calls to `mysql_*`: the DB driver is `mysqli`, and the few leftover calls
  are emulated by `helpers/mysql_compat_helper.php` (autoloaded).

MySQL 8 is stricter than the 5.x it was written for: with `SELECT DISTINCT`,
every `ORDER BY` column must be selected, and regular expressions are ICU
(word boundary `\b`, not `[[:<:]]`, see `libraries/search_lib.php`).

## Known quirks

- Export URL segments are used unescaped: `css` is echoed into the HTML and
  `<view>` is appended to the view path. CodeIgniter's `permitted_uri_chars`
  (`aigaionengine/config/config.php`) is the only guard; keep it restrictive.
- `codeigniter/libraries/Xmlrpc.php` still calls `each()` (removed in PHP 8).
  The app does not load that library; port it before ever using it.
- The CodeIgniter "Disallowed Key Characters" check in
  `codeigniter/libraries/Input.php` is disabled on purpose.
- In `mapir_formatted_image_list.php`, the end of each entry opens new
  `<li>`/`<div>` tags instead of closing them. A broad rewrite to fix it was
  reverted, so check the result on real embedding pages before changing it.
- `mapir_pub_export.php` always passes `filtertype` as the 6th segment, but
  `byid` reads that segment as the view name, so `mode=byid` through that
  script does not work.
- The default thumbnail URL is hard-coded to the production host in both
  image views.

## Working on it

- There are no automated tests or build step. Check syntax with
  `php -l <file>`; if PHP is not installed locally, use a container, e.g.
  `docker run --rm -v "$PWD":/app -w /app php:8.4-cli php -l <file>`.
- For behavior changes in the export views, compare the HTML of the export
  URLs before and after on a test database. Never test against the production
  database.
- Code style is legacy and mixed (tabs/spaces, Spanish/English comments). Match
  the surrounding code, write new comments in English, and avoid mass
  reformatting, which hides real changes in diffs.
- Deployment: the server holds a plain git checkout of `master` from GitHub
  (owned by the web server user) with its own untracked `index.php`;
  deploying means pushing to GitHub and pulling there.
