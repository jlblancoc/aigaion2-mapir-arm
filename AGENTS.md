# AGENTS.md

Notes for coding agents working on this repository.

## What this is

A customized fork of [Aigaion 2](http://www.aigaion.de/) (a PHP/MySQL
bibliography manager built on a vendored CodeIgniter 1.7) used by the MAPIR
and ARM research groups. It is deployed at `https://ingmec.ual.es/aigaion/`
(`/aigaion2/` redirects there).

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
- `webcontent/`: themes and JavaScript, plain (no framework).
  `javascript/updater.js`, loaded by every page of the app, holds
  `updateFrom()` (posts and puts the answer in an element), which the links
  of `libraries/Ajax.php` (`$this->ajax`) call.
- `attachments/`: uploaded files. `nbproject/`: NetBeans metadata, ignore it.
- `README.md` and `HowTo_Use_It.md` are end-user docs, in Spanish.

## Custom features and where they live

Export controller methods (`aigaionengine/controllers/export.php`), all
parameters as URL segments after `index.php/export/`:

| Method | Segments |
|---|---|
| `bytopic`, `byauthor`, `bygroup` | `<id>/<withlinks>/<css>/<filtertype>/<view>/<orderby>/<maxyearsfromnow>` |
| `byid` | `<pub_id>/<withlinks>/<css>/<view>` |
| `byauthor_tabbed`, `bytopic_tabbed`, `bygroup_tabbed` | `<id>/<withlinks>/<css>/<filtertype>/<list_type>/<maxyearsfromnow>[/<firsttab>]` |
| `summary` | `<author\|topic\|group>/<id>/<all\|years\|ranking>/<maxyearsfromnow>/<RRGGBB\|default>` |
| `selected` | `<bibtex\|ris\|formatted\|citations>`, POST `pub_ids`, `list_title`, `style`, `format` |

- `filtertype` and `maxyearsfromnow` use the literal `none` for "no filter";
  `orderby` is `type` or `year`, and so is `firsttab`, the tab the tabbed views
  open on (`type` when left out; the embed builder takes it from its order).
- `selected` exports the rows a list shows (after its filter, in its order),
  from the Export menu of every list (`views/publications/listexport.php`,
  `webcontent/javascript/listexport.js`). `citations` (`views/export/citations.php`)
  is a page of numbered references in an OSBib style, to copy into Word or
  download as RTF.
- `summary` renders `views/export/summary.php`: the cards shown above a list
  (`views/publications/yearstats.php` and `rankingstats.php`, styled by
  `webcontent/themes/default/css/stats.css`), on their own.
- `<view>` is loaded as `views/export/<view>.php`: `mapir_formatted_list`
  (text) or `mapir_formatted_image_list` (thumbnail per entry). Each
  publication gets `firstattachment` (URL of its first attachment) added by
  the controller.
- The lists share `_list()` and the tabbed views `_tabbed()`; each method only
  finds its publications. `bygroup*` take a research group id.
- `byauthor_tabbed` (and the other `*_tabbed`) renders `views/export/author_tabbed_view.php`: "By Type"
  and "By Year" tabs with collapsible type sections (inline CSS and JS). Both
  tabs use `mapir_formatted_image_list_embed.php`, the body-only twin of
  `mapir_formatted_image_list.php`; `list_type` only decides `hide_bullets`.
  Both draw each entry with `mapir_export_image_entry()`, and all three
  lists their links with `mapir_export_links()`. The section title of each publication type
  (`mapir_export_typenames()`, every type has one) and the short author
  names (`mapir_export_short_name()`) are shared by all three list views, in
  `helpers/export_helper.php`. BibTeX, RIS and format-choice pages send
  `X-Robots-Tag: noindex`.
- Ordering and type filtering: `getForTopicAsOrderedMap()` and
  `getForAuthorAsOrderedMap()` in `libraries/publication_db.php`, and
  `getPublicationsAsOrderedMap()` in `libraries/researchgroup_db.php`.
- `mapir_pub_export.php` (and the older `jafmaexport.php`): standalone scripts
  that take query-string parameters (documented in `HowTo_Use_It.md`) and
  redirect to, or iframe, the export URLs above (modes `bytopic`, `byauthor`,
  `bygroup`, `byid`). They do not go through `index.php`, so they derive
  `AIGAION_ROOT_URL` from the request, and must URL-encode and HTML-escape
  every parameter they copy into the page.
- The export controller only accepts a `<view>` that exists in
  `views/export/` and a plain file name as `css` (`_export_view_name()`,
  `_export_css_name()`).
- The start page (`topics`, where `front` and the login lead) is
  `views/site/home.php`: figures linking to the lists, quick links, the
  research groups and the latest publications, above the user's topics.
- `views/publications/list.php`: on author, topic and research group pages,
  adds cards with the publications per year and type (`yearstats.php`), the
  quartiles and terciles (`rankingstats.php`) and an embed-link builder that
  writes the export URLs (`embedbuilder.php` and
  `webcontent/javascript/embedbuilder.js`). Every list gets a filter bar
  (`listfilter.php`), which works on the `data-*` attributes of the rows
  (year, type, quartile...) and redraws those charts for the rows shown.
  A list split in pages (the user's `liststyle`) renders only its page: a
  filter there moves to its page `all` (the page segment of the URL).

Research groups (`controllers/researchgroups.php`,
`libraries/researchgroup_db.php`, tables `researchgroup` and
`researchgroupmember`, created when first needed): named sets of authors
with a role and optional years of membership. Their publications are those of
the members from those years. Merging or deleting an author carries its
memberships, identifiers and photo along (`author_db->authorGone()`). Not to be confused
with the user groups of the access levels (`groups`, `group_db`). Research
projects are topics with details in `topicproject`
(`libraries/project_db.php`, edited in the topic form, listed by
`topics/projects`). Author
photos: `helpers/authorphoto_helper.php`, files in
`AIGAION_ATTACHMENT_DIR/authorphotos/`, served by `export/authorphoto`, set
by `authors/photo`. Group logos use the same helper (`grouplogo_*`, files in
`grouplogos/`, served by `export/grouplogo`, set in the group form), padded
with white to a square. ORCID, Scholar and OpenAlex ids: table `authorprofile`
(`libraries/authorprofile_db.php`), in the author form (several OpenAlex
ids, as OpenAlex splits some authors). They feed the
import from OpenAlex (`import/works`, `helpers/openalex_helper.php`), whose
works go through the usual import review. The dev stack defines
`AIGAION_OPENALEX_FIXTURES`, so tests read OpenAlex from
`tests/fixtures/openalex_works.json`; production may define
`AIGAION_OPENALEX_KEY` in `index.php`. The import review has some 60 fields
per entry, and PHP drops those past `max_input_vars` (1000): `worksreview`
reviews only as many works as fit, and `import/commit` refuses a cut post.

Preprints are stored as `Unpublished` (BibTeX's type for them), titled
"Preprints" in the lists, with a note such as "arXiv preprint <id>" shown
in place of the venue. Both the OpenAlex import and the prefill from an
arXiv id write them so.

Userfields (`aigaionengine/helpers/my_userfields.php`):

- Stored in the publication `userfields` column as
  `key=<urlencoded value>,key=...`. A legacy value that is a bare URL is read
  as `img_url`.
- Thumbnails (`helpers/thumbnail_helper.php`): the image views show an
  uploaded image, else `img_url` (its local copy once made), else the first
  page of the first PDF or remote attachment, of the `url` when it is a
  PDF, or of an open access PDF of the DOI that OpenAlex knows
  (`pdftoppm`), else `export_css/default_pub_icon.png`. The files live in
  `AIGAION_ATTACHMENT_DIR/thumbnails/` and are served by `export/thumbnail`.
  Copies of `img_url` are made on save; the maintenance page fills in the
  rest, a part per click or on its own until done.
- `$USERFIELDS_DEFINITIONS` lists the known keys (`img_url`, `rank_*`,
  `impact_factor`). Adding an entry there is enough: the edit form
  (`views/publications/edit.php`) and `getAllUserFields()` in
  `webcontent/javascript/publications.js` pick it up.
- `pub_get_ranking()` computes Q/T from `rank_pos_in_category` /
  `rank_num_in_category`; `my_print_pub_ranking()` prints it for articles.
  They are filled in from JCR exports with `dev/jcr/jcr.py`, yearly
  (`docs/jcr-rankings.md`).
  In the edit form, `webcontent/javascript/rankinghelper.js` shows Q/T while
  typing and offers the ranking of another article of the same journal
  (`publications/rankingfor`).
- Userfields are deliberately not exported to BibTeX
  (`helpers/export_helper.php`).

Logins: passwords and the "remember me" cookie go through
`helpers/password_helper.php` (autoloaded). Never compare or store password
hashes directly.

Requests from other sites: `filters/origin.php` refuses posts from other
sites, and GET requests from them to the routes that change data, listed in
`config/filters.php`. Add new GET actions that change data to that list (or,
better, make them forms). In views, escape with `e()` / `e_js()`
(`helpers/escape_helper.php`).

Visitors' load: searches take at most 10 words from 200 characters, each a
regular expression with its symbols escaped (`search_lib->queryToKeywords()`,
`keywordsToLikeQuery()`). The checkout's `.htaccess` hides `.git`, the
scripts of `tests/`, `dev/` and `docs/`, and folder listings; the dev stack
reads it too. Server measures that need root: `docs/server-hardening.md`.
The pages guests see (the export views, group, author and project pages,
the lists of all authors, publications and topics, quick searches) are
cached on disk (`helpers/pagecache_helper.php`, filter
`pagecache`, files in `AIGAION_ATTACHMENT_DIR/cache/`) until a day passes or
anything writes to the database (hooked in `DB_driver::query()`) or to the
photos, logos and thumbnails, or the code is pulled (`.git/FETCH_HEAD`), or
`custom/` changes. After changing the database by hand, delete that folder. The export routes serve visitors that are not logged in as the
guest at once (`filters/guest.php`); without a session cookie, as in frames
of other sites, which do not get the `SameSite=Lax` cookie, with a session of
that request only (`guest_session()` in `hooks/filters/init.php`).

If you change the export URL segments, also update `mapir_pub_export.php`,
`HowTo_Use_It.md`, the embed-link builder and this file.

## PHP and MySQL compatibility

Production runs PHP 8.4 (dedicated PHP-FPM pool, moving to 8.5 soon) and
MySQL 8.4. PHP 8.4 is
the minimum, so new code may use its features; keep the code free of PHP 8.5
deprecations. The PHP 8 port was validated with differential tests (original code on PHP 7.4 vs
patched code on PHP 8.4, same database), so behavior should not change.

When touching legacy code, do not reintroduce:

- PHP4-style constructors (use `__construct`), `${var}` interpolation,
  `$str{0}` offsets, call-time pass-by-reference, `ereg*`, `split()`,
  `each()`, `create_function()`, the `/e` regex modifier (use
  `preg_replace_callback`), `get_magic_quotes_gpc()`, `E_STRICT`,
  `(double)` / `(boolean)` casts, `xml_parser_free()` / `imagedestroy()`.
- `count()`/`sizeof()` on non-arrays, or implicit creation of objects from
  null.
- Loose comparisons whose PHP 8 result differs from PHP 7 (`0 == ""` is now
  false). Where old behavior matters, spell it out (see
  `helpers/maintenance_helper.php`).
- Calls to `mysql_*`: the DB driver is `mysqli`, and the few leftover calls
  are emulated by `helpers/mysql_compat_helper.php` (autoloaded).

Schema changes: raising the schema version (`helpers/schema_helper.php`)
logs out every user, including the anonymous guest that the embedded lists
use, until a user with `database_manage` logs in and the upgrade runs. Prefer
additive changes that the code applies itself when first needed (`CREATE
TABLE IF NOT EXISTS`, as `userlogin->loginAttemptsTable()` does).

MySQL 8 is stricter than the 5.x it was written for: with `SELECT DISTINCT`,
every `ORDER BY` column must be selected, and regular expressions are ICU
(word boundary `\b`, not `[[:<:]]`, see `libraries/search_lib.php`).

## Known quirks

- The CodeIgniter "Disallowed Key Characters" check in
  `codeigniter/libraries/Input.php` is disabled on purpose. Keep
  `permitted_uri_chars` (`aigaionengine/config/config.php`) restrictive.
- The vertical spacing of the image list is tuned in
  `export_css/aigaion_pubs_for_joomlawrapper_images.css`; the tabbed view
  overrides it with its own inline styles. Check both, on real embedding
  pages, after changing the markup of a list entry.
- `site/backup/unix` (users with `database_manage`) downloads a SQL dump
  of the database, restorable with `mysql`. Attachments are only files.
- Upstream CodeIgniter libraries the app never loads (XML-RPC, Encrypt with
  mcrypt) were only ported as far as needed to stop fatal errors; they are
  untested.
- New publications can start from a DOI, arXiv id or BibTeX entry
  (`publications/prefill`, metadata from doi.org in
  `helpers/metadata_lookup_helper.php`). In the edit form, authors not
  stored yet travel as `new:<encoded parts>` instead of an id
  (`author_db->formValue()` / `getFromFormValue()`) and are created on save.
- Possible duplicate authors are found with `author_match_score()`
  (`helpers/author_match_helper.php`), used by the import review, the
  author picker, the author page and `authors/duplicates`. Names written
  "First Last" are split by `author_db->guessNameParts()` (picker) and
  `getOrSetByParsedName()` (import), not by the BibTeX rule. Change the
  unit tests along with them. Possible duplicate publications (same DOI,
  or `title_match_similar()` in the same year) come from
  `publication_db->findDuplicates()`, checked on prefill and on save.
  `publications/duplicates` (menu "Duplicate Publications") also pairs
  similar titles of any year and preprints with a later version
  (`helpers/publication_match_helper.php`), and merges them field by field
  (`libraries/publicationmerge_db.php`; any two from `publications/mergewith`).
- Merging authors deletes the merged id and records it in `authorredirect`.
  Pages that show an author load it with `author_db->getCurrentByID()`, so
  old links keep working; code that changes data uses `getByID()`. Merged
  publications work the same way (`publicationredirect`,
  `publication_db->getCurrentByID()`).
- Author synonyms (`synonym_of`) are stored, but no publication list includes
  a synonym's publications yet.

## Working on it

- Ongoing work is tracked in `docs/modernization-plan.md`: mark tasks done
  there as they land, and keep the plan's constraints (stable export URLs and
  ids, additive schema changes, no build step on the server).

- Tests (CI runs them on every push, `.github/workflows/tests.yml`):
  - `tests/lint.sh`: `php -l` on every PHP file. Any output fails,
    deprecations included. CI runs it on PHP 8.4 and 8.5.
  - `php tests/run_unit.php`: unit tests in `tests/unit/*_test.php`, with
    `check_same()` / `check_contains()` from `tests/bootstrap.php`. Warnings
    and notices fail a test; deprecations are ignored, as the app's own error
    handler does (`_exception_handler` in `codeigniter/codeigniter/Common.php`).
  - Without a local PHP: `docker run --rm -v "$PWD":/app -w /app php:8.4-cli
    sh tests/lint.sh` (or `php tests/run_unit.php`).
- Local stack (`dev/`): `docker compose -f dev/compose.yaml up -d --build
  --wait` serves the app at `http://localhost:8088/aigaion2/` with PHP 8.4
  and MySQL 8.4.
  The repository is mounted read-only and the container generates its own
  `index.php` from `index.php.templ`, so your local `index.php` is never
  touched. Never test against the production database.
  - The database is created from `dev/db/`: `01-base.sql` is a fresh install
    at schema V2.23 (logins `admin`/`admin` and an anonymous `guest`, as in
    production), and `02-seed.sql` holds synthetic publications. To change
    the seed, edit `dev/seed/` and run `dev/make-seed.sh` (its header says
    how).
  - `AIGAION_PHP_VERSION=8.5` or `AIGAION_MYSQL_VERSION=8.0` run it on other
    versions (add `--build` when changing PHP).
  - `tests/golden.sh` compares the export views and a few pages with
    `tests/golden/expected/`. After an intended change of output, run
    `tests/golden.sh --update` and review the diff of the stored pages.
    CSS and JS are linked with `webcontent_url()` (`helpers/theme_helper.php`),
    which adds the file's time as `?v=`, so browsers fetch them again after
    a deploy; golden.sh normalizes it.
  - `python3 tests/functional.py` submits the edit, import, merge and other
    forms as a browser would and checks the database. It changes the data:
    run it after the golden tests and recreate the stack afterwards
    (`up -d --wait --force-recreate`).
  - `node tests/browser_test.mjs` drives the author picker in headless
    Chrome (Node 22 or later, no packages). It also changes the data.
  - `node dev/screenshots.mjs <dir> <page>...` saves screenshots of pages
    (logged in as admin, or `--guest`; `--width=390` for a phone).
  - CI runs these three on PHP 8.4 and 8.5, and the unit tests on both.
- About 300 PHP/JS files use CRLF line endings. Keep each file's endings when
  editing: tools that rewrite whole files can silently convert them, which
  turns a one-line change into a whole-file diff.
- Interface texts go through `__()` / `_e()`. Translations are
  `aigaionengine/language/locale/<lang>/LC_MESSAGES/messages.mo`, built from
  the `.po` next to it (Spanish has one): after changing texts, run `xgettext
  --language=PHP --keyword=__ --keyword=_e` over `aigaionengine/`, then
  `msgmerge` and `msgfmt --check`. The languages offered are
  `$AIGAION_SUPPORTED_LANGUAGES` (`config/config.php`).
- Code style is legacy and mixed (tabs/spaces, Spanish/English comments). Match
  the surrounding code, write new comments in English, and avoid mass
  reformatting, which hides real changes in diffs.
- Releases: the version is `AIGAION_RELEASE` (`config/constants.php`), shown
  on the about page (`views/help/about.php`) next to a row of the version
  history; the older rows come from the `changehistory` table.
- Deployment: the server holds a plain git checkout of `master` from GitHub,
  owned by the deploy account, with its own untracked `index.php` and
  `attachments/` owned by the web server user. Deploying means pushing to
  GitHub and running `git pull --ff-only` there. HTML of that install only
  (the web analytics) goes in the untracked `custom/head.html` and
  `custom/footer.html` (`custom_html()` in `helpers/theme_helper.php`), added
  to the pages of the app but not to the export views. `index.php` and
  `aigaionengine/config/database.php` are mode 640 there: after any change of
  ownership or permissions, the web server must still be able to read them.
  Restart PHP-FPM before re-testing, as opcache keeps serving files it can no
  longer read. The web server must deny direct access to `aigaionengine/`
  and `codeigniter/` (the server's Apache configuration does, and so does
  `dev/apache-aigaion.conf`).
