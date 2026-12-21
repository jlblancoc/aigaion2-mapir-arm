# Modernization plan

Status: in progress (see "Where to continue"). Mark each task `[x]` and add
"DONE" when it lands.

## Where to continue (2026-12-20)

- **Deployed:** production runs master (Ubuntu 26.04, PHP 8.4, MySQL 8.4),
  updated after each task. PHP 8.5 is planned for early 2027; CI already tests it.
- **Done:**
  - Phases 0 and 1, except comparing the production database structure,
    and moving the data-changing GET links to forms (left for Phase 4).
  - Phase 2, except the optional items (synonym publications in the lists,
    ORCID).
  - In Phase 4, a first CSS refresh of the default theme.
  - The type and accent fixes of Phase 5, and PHP 8.5 readiness in Phase 6.
- **Next, in this order:**
  1. DONE: Phase 3, the "Start from..." box.
  2. Phase 4 layout: DONE for the HTML5 doctype, a viewport and a layout
     for phones, the login and the instant search in the header, the
     author page with its embed-link builder, and the filter bar of the
     publication lists.
  3. The rest of Phase 3: DONE for the duplicate-publication check on
     save, the suggestions of journals and keywords, the ranking prefill
     and the thumbnails, the form layout except choosing topics in it,
     and attachments by drag and drop. Next the bulk import preview.
  4. Research groups and projects (requested by the group, see its
     section): DONE for research groups, projects, author photos,
     identifiers and the OpenAlex import, and for most of the production
     data (see its item), publication dedupe included.
  5. DONE: export of any list (BibTeX, RIS, text for Word), limits for
     visitors, the cache of guests' pages, and guests without a session
     on the export routes. Released as Aigaion 3.0.0. Next: the bulk
     import preview.
- **Way of working:**
  - One commit per task, pushed to master, with CI watched to the end.
  - Run lint, unit, golden, functional and browser tests before each push
    (AGENTS.md says how).
  - Deploy with `git pull --ff-only` in the server checkout, after asking,
    then smoke-test a few export URLs and the author list.
  - New tables are created by the code when first needed (`loginattempts`,
    `authorredirect`, `authordistinct`), never through a schema version
    change.

## Goals

1. Make entering and maintaining publications fast and hard to get wrong:
   prefill from a DOI or BibTeX, autocomplete from existing data, inline
   checks instead of a post-and-review loop.
2. Fix the duplicated authors (one vs two surnames, initials vs full first
   names) and stop new duplicates from being created.
3. A modern, responsive look, without rewriting the application.
4. Pay off the security and maintenance debt of a 2008 code base.

## Constraints

- **Embedded export URLs are a public API.** External web pages iframe
  `index.php/export/...` and `mapir_pub_export.php?...`. Their URL format, the
  author/topic ids in them and the CSS class names of the generated HTML must
  keep working. Author ids must survive merges.
- **Database:** additive changes only. New tables are created by the code
  when first needed (`CREATE TABLE IF NOT EXISTS`): raising the schema
  version (`helpers/schema_helper.php`) would log out the guest of the
  embedded lists until an admin runs the upgrade.
- BibTeX/RIS import and export keep their current behavior.
- Deployment stays a `git pull` on the server: no build step there. Any
  front-end library is vendored as a plain file.
- Anonymous read access (guest login) stays, since the export iframes rely
  on it.

## Current state

From a code survey (December 2026):

- **Layout and scripts:** a fixed-width 2008 layout with no responsive rules
  and small fonts. Prototype 1.5, script.aculo.us 1.7 and TinyMCE 3.
- **Publication form:**
  - Every field is a plain text box, with no autocomplete for journal,
    booktitle or publisher. Changing the type posts and reloads the whole
    form.
  - Topics can only be assigned after saving, from a separate tree.
- **Author picker:** loads the whole author table into JavaScript on every
  page load. Matching is a plain substring search on unaccented names.
- **Missing checks and lookups:** no DOI or online metadata lookup, and no
  duplicate-title check on manual entry. Import offers a radio list per
  author that defaults to "add new".
- **Lists:** about five queries per publication, and pagination is broken
  (every page shows everything).

Duplicate authors, measured on the public author list (528 authors):

| Cause | Likely-duplicate pairs |
|---|---|
| One vs two surnames ("X" vs "X Y" or "X-Y") | 49 |
| First name as initials vs spelled out ("A." vs "Antonio") | 32 |
| Hyphen vs space between the two surnames | 3 |
| Name parsed backwards (initials stored as surname) | 3 |

Together these form 42 groups covering 106 author records, about 20% of
all authors. This is an upper bound: a few groups are different people who
share a surname and initials.

Root causes in the code:

- **Name splitting.** `libraries/parsecreators.php` puts every word but the
  last into the first name in "First Last" form, so "José Luis Blanco
  Claraco" becomes surname "Claraco". In "Last, First" form, the same name
  keeps both surnames.
- **Identity matching.** An author matches only if all four name fields are
  equal (`author_db->getByExactName()`). Anything else creates a new author.
- **Similarity checks.** They use Levenshtein distance below 3-4 on the full
  normalized name (`author_db->review()`, `getSimilarAuthors1/2()`), which
  cannot connect any of the variants above.
- **Synonyms (aliases) exist but have no visible effect.** `getForAuthor()`
  ignores the "include synonyms" argument the author page passes, and the
  export queries never look at synonyms.
- **Merging breaks embedded pages.** It deletes the merged author, so any
  embedded `byauthor/<old id>` URL stops working.

## Approach

**Evolve in place**: keep CodeIgniter 1.7 and the server-rendered views, and
replace the front end piece by piece:

- Plain ES modules plus one small CSS layer.
- JSON endpoints only where a widget needs them (author/keyword pickers,
  metadata lookup, search).

**Not chosen:**

- A rewrite on a current framework: months of work, and every behavior
  would have to be validated again.
- A single-page app: needs a build pipeline and a full API surface.

## Phase 0: safety net and bug fixes (M)

- [x] DONE: local dev stack with Docker Compose (`dev/`): PHP 8.4 with the
  same extensions as production, and MySQL 8.0 or 8.4. Documented in
  AGENTS.md.
  - Web container: read-only checkout, generated `index.php`, Apache layout
    as in production.
  - Database: the Aigaion installer schema upgraded by the app itself to
    V2.23, plus synthetic seed data (imported through the app) that
    includes the author-name patterns above, userfields and rankings.
  - [ ] Compare with the production structure once a structure-only dump is
    available, in case local changes added columns or tables.
- [x] DONE: golden tests for the export URLs (`tests/golden.sh`, in CI on
  MySQL 8.0 and 8.4): the forms seen in the server logs, `byauthor` and
  `bytopic` with both `mapir_*` views and both orderings, type and year
  filters, `byauthor_tabbed`, `byid`, the BibTeX export, the standalone
  script, and the author and topic pages with their share links.
- [x] DONE: unit tests in plain PHP (`tests/run_unit.php`) for userfields
  and rankings, name parsing and the standalone export scripts. A GitHub
  Actions workflow lints on PHP 8.4 and 8.5 and runs them. Author matching
  gets its tests in Phase 2.
- [x] DONE: functional tests (`tests/functional.py`, in CI) that submit the
  edit, add, import-with-review, keyword rename and author merge forms and
  check the database. They cover the bugs below marked "tested".
  `tests/browser_test.mjs` drives the author picker in headless Chrome.
- [x] DONE: fix the bugs found by the survey, with a test where possible:
  - [x] DONE (tested): the publication `status` dropdown was never saved.
  - [x] DONE (tested): publication custom fields were shown in the form but
    never saved, nor deleted with the publication. Empty custom fields of
    authors and topics were stored as empty rows.
  - [x] DONE (tested): pagination. The lists showed page links but every
    page held the whole list. The view now shows only the current page;
    the quartile table above it still counts the whole list.
  - [x] DONE (tested in a browser): author picker
    (`webcontent/javascript/authorselection.js`):
    - `AUTHORIDS.unshift()` after "create as new name" shifted the indices,
      so picking another listed author added the wrong person.
    - The new author had no `CLEANAUTHORS` entry, so it vanished from the
      next search.
    - `quickcreate` returned an empty string when an exact match existed;
      it now returns that author.
    - Author names were written into JavaScript with `addslashes` and into
      the option lists without escaping; now `json_encode` and
      `htmlspecialchars`.
  - [x] DONE: `author_db->addSynonymForAuthor()` carried on after recursing
    to the primary author (missing `return`).
  - Import:
    - [x] DONE: text in an unrecognized format left `$publications`
      undefined, which is a TypeError on PHP 8.
    - [x] DONE: the no-review path used the `null` returned by a failed
      `add()`.
    - [x] DONE (tested): the `jr` name part was dropped for new authors
      created in the review step.
    - [x] DONE: the Keywords label was missing an `echo`.
    - [x] DONE: the similar-author message printed the institute where it
      meant the email.
  - [x] DONE: `publications/edit` with an unknown id was a fatal error. Topic
    `subscribe`/`unsubscribe` kept going after reporting an error.
  - [x] DONE (tested): reviewing stored new keywords before the user
    confirmed. Renaming a keyword to a new name also left a copy of it.
  - [x] DONE: `views/header_clean.php` was missing an `echo`, so the login
    page had an empty `<title>`.
  - [x] DONE: the author list's live filter put raw text into the URL, so
    commas or apostrophes gave a 400 error. The text is now posted.
  - [x] DONE (tested): `author_db->merge()` left the merged name in
    `publication.cleanauthor`, and handled author and editor links
    together, so an author who was also an editor could lose that role.
  - [x] DONE: `views/keywords/list_items.php` started with a UTF-8 BOM.
  - [x] DONE (found while writing tests): terciles were computed with an
    approximate 1/3, so positions exactly at 1/3, 2/3 or last place got the
    next tercile (even a "T4"), and a category size of 0 was a division by
    zero. Now exact integer arithmetic.
  - [x] DONE (found by the linter): removed the bundled UTF-8 library's test
    suite and docs and an unused copy of `Ajax.php`, which did not parse on
    PHP 8, and fixed four signatures with an optional parameter before a
    required one.

## Phase 1: security baseline (M)

Do this before adding new interactive endpoints.

- [x] DONE (tested): CSRF protection. `filters/origin.php` refuses form
  posts whose Origin, Sec-Fetch-Site or Referer header shows another site,
  and the same for the GET links that change data (deletions, subscribe,
  bookmarks, access levels, primary alias). The SameSite=Lax session cookie
  adds a second layer. The filter's route matcher now also checks the
  controller in "controller/a,b" lists and ignores the case of method names.
  - [ ] Move the GET links that change data to POST forms, as the UI is
    reworked (Phase 4).
- [x] DONE (tested): modern password hashing (`password_hash()`), upgraded
  transparently at each user's next login. The "remember me" cookie is now
  a signed token that holds neither the name nor the password hash; older
  cookies are dropped, so remembered users log in once more. Cookies are
  HttpOnly, SameSite=Lax and Secure over HTTPS, restricted to the site's
  path, and the session id changes at login.
- [x] DONE (tested): rights checks on every endpoint that creates or
  changes data. Audited all controllers and the `*_db` libraries they call:
  the author picker's quickcreate and `authors/setPrimary` had none, and the
  import submit and commit steps now check too, not only the form.
- [x] DONE (tested): throttle repeated failed logins: after 5 failures for
  one login name from one address, further attempts are refused for 15
  minutes. The counts live in a `loginattempts` table that the code creates
  when first needed.
- [x] DONE: deny direct web access to `aigaionengine/` and `codeigniter/`
  (in the server's Apache configuration, and in the dev stack's). Removed
  dead code reachable today: library docs and tests, the `test` and
  `embeddingtest` controllers, and the update checker that called a defunct
  server on admin logins.
- [x] DONE: `e()` and `e_js()` escaping helpers for views
  (`helpers/escape_helper.php`, autoloaded). Apply them to every view that a
  later phase touches. Do not mass-edit views.

- [x] DONE (tested): limits on what a visitor can make the server do,
  after a review of the public site: searches of at most 10 words, with
  their symbols escaped; at most 20 topic conditions in the advanced
  search and 100 entries in the RSS feed; forms are kept across a login
  only for visitors with a session; old failed logins are forgotten; and
  an `.htaccess` that hides `.git`, the test and development scripts, the
  docs and folder listings. What needs root (per-IP limits with mod_qos,
  PHP-FPM timeouts, robots.txt) is in `docs/server-hardening.md`.
- [x] DONE (tested): cache of the pages guests see (embedded lists,
  summary, group, author and project pages, quick searches), on disk, until
  the data changes or a day passes. In production the group page took 2.4 s
  and its tabbed embed 3.1 s.
- [x] DONE (tested): the export routes serve visitors as the guest at
  once, without the redirects of the login, and without a session when they
  have none: frames of sites outside ual.es never get the session cookie
  (SameSite=Lax), so their embedded lists went round the login redirect.

## Phase 2: authors and duplicates (L)

Decided: duplicates are merged, and old ids keep working through a
redirect. The surviving record uses the spelling the person prefers.

- [x] DONE (tested): `helpers/author_match_helper.php` scores two names.
  - Folds accents and case, reads hyphens and dots as spaces, ignores
    surname particles, reads "JA" as initials, and allows one typo in long
    first names (not in the last letter, as in Mario / María).
  - Scores: 100 same name; 90 same words split differently ("First Last"
    input); 80 same surnames with compatible first names; 60 one surname
    against two; 50 stored backwards ("A.J., Navarro").
  - Unit tests with made-up names on the patterns of the real duplicates.
    On the 528 real authors it flags 97 pairs: 41 of the 54 groups that
    share a first surname and initial are linked fully and 2 partly (the
    other 11 are different people), plus 12 split or backwards names
    outside those groups.
- [x] DONE (tested): the scorer replaces Levenshtein in `author_db->review()`
  (import review) and `getSimilarAuthors()` (author page), best match first.
  The "similar author test" preference no longer changes anything; remove
  it with the settings UI work.
- [x] DONE: name splitting for "First Last" input:
  - [x] DONE (tested): `author_db->guessNameParts()` splits a typed name.
    Initials go to the first name, particles to the surname, and other
    words where they are more frequent among known authors; otherwise the
    first name is one word, as two surnames are common. Creating an author
    from the picker shows the split in editable fields.
  - [x] DONE (tested): imports try a BibTeX name without a comma at every
    split point against the known authors, and otherwise split it the same
    way. The review shows the parts of each new name in editable fields.
- [x] DONE (tested): page "Possible duplicate authors" (`authors/duplicates`,
  menu "Duplicate Authors", for users with `publication_edit`).
  - Groups of authors linked by likely pairs, most likely first. Evidence:
    publication counts, year ranges, coauthors in common, and a warning when
    both are authors of the same publication. Topics are not shown.
  - Actions: merge either way (the default keeps the most complete name; the
    merge form picks the spelling of each field), or "not the same person",
    stored in `authordistinct` and also respected on the author page.
  - Scoring all pairs of the 528 real authors takes 0.08 s, so nothing is
    cached.
- [x] DONE (tested): merges keep old ids working. `authorredirect(old_id,
  new_id)` is created when first needed (a schema version change would log
  out the embedded lists' guest until an admin logs in). Merging a target
  again moves its old ids along. `author_db->getCurrentByID()` resolves
  them for the author page (301 to the new address), the export views,
  `authors/embed` and the read API. Changes keep using `getByID()`, so a
  delete or merge never acts on another author. Merging an author with
  itself, which deleted it, is refused.
- [ ] Existing synonyms (aliases):
  - [x] DONE: listed on the duplicates page with a merge link.
  - [ ] Low priority: make `getForAuthor()` and `getForAuthorAsOrderedMap()`
    include synonym publications, for the rare real name change.
- [x] DONE: prevention when entering data:
  - [x] DONE (tested): the author picker ranks matches as you type,
    accent-insensitive, on any word of the name: surnames before first
    names, whole words before beginnings, and a full first name also finds
    its initial ("javier herrera" lists "Herrera, J."). Ties go to the
    author with more publications.
  - [x] DONE (tested): each match shows its publications and years, and its
    frequent coauthors on hover.
  - [x] DONE (tested): "Create as new name" lists the authors that are likely
    the same person, with their publications, and offers to use one; the
    create button reads "create anyway". An exact name is picked directly.
- [x] DONE (tested): the import review lists, for each author or editor not
  known by exactly that name, the likely matches with their publications
  and the reason. The best one is preselected when it shares the surnames,
  its first names fit and no other is as good; otherwise "new author" stays
  the default, as an initial alone does not tell people apart.
- [ ] Optional: an ORCID field on authors, used as the strongest identity
  key when metadata comes from Crossref.

## Phase 3: faster data entry (L)

- [x] DONE (tested): "Start from..." box on the new-publication page
  (`publications/prefill`). Paste a DOI, DOI URL, arXiv id or link, or a
  BibTeX entry, and the form is filled in.
  - DOIs are asked from doi.org in CSL-JSON, which answers for Crossref,
    DataCite and the other agencies; arXiv ids through their DataCite DOI,
    written as the group does ("arXiv preprint <id> [cs.RO]"). Timeouts, a
    2 MB limit, and redirects only to the metadata services
    (`helpers/metadata_lookup_helper.php`, with unit tests on saved records).
  - Crossref and DataCite give surnames apart, so names are not guessed.
    Authors go through the Phase 2 matcher: known names are used, the
    clearly same person is chosen, and other likely matches are offered
    next to the author list. New names are stored only when the form is
    saved (`author_db->formValue()`).
  - Warns when a publication with the same DOI, or the same title and year,
    is already there (`publication_db->findDuplicates()`).
- [x] DONE (tested): duplicate-publication check on save: the same DOI, or
  a similar title in the same year (`helpers/title_match_helper.php`: markup,
  accents and punctuation ignored, a few typos or a missing subtitle, but
  other numbers tell parts apart). The review step lists them, with "Save
  anyway". Edits are checked only when the title, year or DOI change. The
  bulk import still compares exact titles.
- [x] DONE (tested): page "Possible duplicate publications"
  (`publications/duplicates`, menu "Duplicate Publications", for users with
  `publication_edit`).
  - Pairs: the same DOI, similar titles in any year (imports may date a
    paper by its copy in a repository), and a preprint with a later version
    that shares authors and most of the rare words of its title. Titles
    shorter than three words are not compared.
  - Merging picks the value of each differing field (by default the kept
    one's, filling what it lacks), moves topics, keywords, attachments,
    notes, bookmarks and images, and records the old id, which keeps
    leading to the kept publication. "Not the same publication" stops
    proposing a pair. Any two can be merged from a publication's page.
- [x] DONE (tested): suggestions from the stored values for journal,
  booktitle, publisher, series, school, institution, location, address,
  organization, howpublished and keywords (`publications/fieldvalues`,
  `webcontent/javascript/fieldsuggest.js`), most used first. After leaving a
  field written like a stored value but not quite (case, accents, "The",
  "&", an abbreviation in parentheses), the most used spelling is offered.
- [x] DONE (tested): ranking prefill (`publications/rankingfor`,
  `webcontent/javascript/rankinghelper.js`): for an article, the form offers
  to copy `rank_*` and `impact_factor` from another article of the same
  journal, of the same year or else the closest one (and says which year),
  and shows the resulting quartile and tercile while typing. JCR data
  cannot be fetched automatically, because of its license.
- [x] DONE (tested): thumbnails (`helpers/thumbnail_helper.php`, files in
  `AIGAION_ATTACHMENT_DIR/thumbnails/`, served by `export/thumbnail` with a
  long cache):
  - Upload an image, resized with GD, from the "Thumbnail" section of the
    publication page (the edit form is not a multipart form). It wins over
    everything else.
  - The first page of the first PDF or remote attachment (local, or
    downloaded with a size limit and a timeout) is rendered with `pdftoppm`
    when an attachment is added, or with a button; the top of the page is
    kept.
    `img_url` still wins over it.
  - The maintenance page fills in what is missing, newest first, for 20
    seconds per click, and lists the attachments that gave no thumbnail.
  - [x] DONE (tested): without attachment, or when it gives no page, the
    `url` of the publication when it is a PDF, then up to three open access
    PDFs of its DOI (OpenAlex, asked only then). The page links the PDF used.
    The maintenance can go on by itself until done. Publishers that refuse
    scripts (403) are left with the default icon. Old file addresses of DSpace 7
    repositories, which answer with their web application, are asked to their
    API (found in the `assets/config.json` of the application).
  - Each external `img_url` is copied when the publication is saved (or by
    the maintenance), and the lists show the copy. An address not found
    (404/403/410) is reported there and on the publication page, and the
    lists show the page of the PDF instead.
- [ ] Form layout:
  - [x] DONE (tested): one page with sections (basics, authors and editors,
    where it was published, identifiers and links, abstract and note, image
    and ranking, keywords and more), `webcontent/javascript/pubform.js`.
  - [x] DONE: the publication type shows or hides fields without reloading.
    Every field stays in the form, so a value typed under another type is
    kept and marked "(*)". "Show also the fields..." shows all of them.
  - [x] DONE: required markers, and checks while typing for the year, pages
    and DOI (a pasted doi.org address becomes the DOI). Only a missing
    title stops the save; the rest warn.
  - [x] DONE: month as a select (it already was; "Special" for BibTeX
    strings). Keywords use the new suggestions instead of the old
    Prototype autocompleter.
  - [ ] Topics chosen in the form from a searchable tree.
- [x] DONE (tested): attachments by drag and drop, on the publication page
  rather than in the form (the form is not multipart, and a new publication
  has no id yet to attach to): `views/attachments/dropzone.php` and
  `webcontent/javascript/attachdrop.js`, with a progress bar, the size limit
  and allowed extensions shown and checked, and a box for links. The MIME
  type comes from the content (`finfo`), and downloads are sent with
  `nosniff`, only PDFs, images and text open in the browser.
- [ ] Bulk import preview: a table with a status per entry (new, duplicate of
  #id, needs author review) where you choose what to import.
- [ ] Remember per-user defaults (last topic, type) to prefill new entries.

## Phase 4: look and feel (L)

- [ ] New base layout:
  - [x] DONE: a first refresh of the default theme, in CSS only (a "modern
    look" section at the end of `styling.css`): 14px system font instead
    of 10px Verdana, colors as CSS variables, a white page card, a lighter
    menu, section headers with an accent rule, messages with a colored
    edge, rounded inputs, primary-colored buttons and visible keyboard
    focus. The embedded export lists keep their own style sheets.
  - [x] DONE: HTML5 doctype and a viewport meta tag.
  - [x] DONE: CSS grid with a collapsible sidebar and a system font stack.
    Below 800px the menu hides behind a button of the header, and the
    publication form stacks its fields.
  - [x] DONE: colors as CSS variables, readable sizes, and print rules
    (only the content is printed). A dark variant is still to do.
  - [x] DONE: one maintained theme instead of three. A user preference for
    a removed theme falls back to the default one silently.
- [x] DONE (tested): a start page (`views/site/home.php`, on `topics`, the
  first page after login and for guests): figures that open the lists of
  publications, authors, groups, projects and topics, quick links (new
  publication and import for editors), the research groups, and the latest
  publications without theses and preprints. On phones it was nearly empty: the menu
  hides there, and guests subscribe to no topics.
- [x] DONE (tested): header search with instant results grouped by authors,
  publications and topics (`search/suggest`, `search_lib->suggest()`,
  `webcontent/javascript/quicksearch.js`). Every typed word must start a
  word of the name, or of the title, authors, journal or cite id (or be the
  year); six of each at most, authors with most publications first. Arrow
  keys and Enter open one; Enter alone runs the full search as before.
- [x] DONE (tested): publication lists get a filter bar
  (`views/publications/listfilter.php`, `webcontent/javascript/listfilter.js`):
  words (title, authors, journal, accents ignored), type, years, with PDF,
  with DOI, the order, and compact rows. It filters the rows of the page in
  the browser and keeps the filter in the address (`#q=...&type=...`).
  Pagination (a user preference) only shows the current page since the PHP
  8 port; a filter there moves to the page `all` of the list (an "All"
  link next to the pages), so that it and the charts cover every
  publication. Topics are not a filter: each has its own page. The rows
  of theses show their note (the supervisors), so the words find them too.
- [x] DONE: JCR rankings of 500 more articles (Dec 2026), from the JCR
  exports of each publication year (1997-2025; the latest one for newer
  articles), best category per journal and year, saved through the edit
  form. The articles left are older than 1997 or from journals without a JIF
  rank that year. Two had their abstract cut at ", CO3=" by the BibTeX
  parser (`parseentries->fieldSplit()`, which now splits fields only outside
  braces and quotes); restored from Crossref.
- [x] DONE (tested): author page:
  - Profile header (initials, institute, email, web, publication count and
    years, actions as buttons), plus cards with the publications per year
    (columns) and type, and the quartiles and terciles as bars. Topic pages
    get the same cards.
  - An embed-link builder (layout, sort, type, years, style, links, live
    preview, copy buttons for the URL and an iframe) replacing the static
    links box, on author and topic pages.
- [x] DONE (tested): replace Prototype/script.aculo.us widgets one at a time
  (pickers, topic tree, AJAX links), and remove both libraries once nothing
  uses them. Plain JavaScript throughout: `fetch` through `updater.js`, the
  keyword suggestions of the import review from `fieldsuggest.js`.
- [ ] Notes: a textarea with Markdown preview instead of TinyMCE 3.
- [ ] Vendor the widget libraries as plain files with pinned versions and
  their licenses under `webcontent/vendor/`: Tom Select (search-as-you-type
  pickers) and SortableJS (author order). Both are MIT-licensed and have no
  dependencies.
- [ ] Accessibility: labels on every input, visible focus,
  keyboard-operable pickers, enough contrast.
- [x] DONE: move the login form out of the sidebar into a header button
  (a dropdown, `views/usermenu.php`), with the user's own pages in the same
  place once logged in. Languages moved to the footer, and the dead
  SourceForge banner shown after each login is gone.
- [x] DONE (tested): new strings go through gettext (`__()`) like the existing ones.
  The `.mo` files load again (they never did with 64-bit PHP), and Spanish was
  added; languages without a translation are no longer offered.

## Research groups, projects and imports (M)

Requested by the group: its own pages and embeddable lists, and the
publications of all its members loaded and deduplicated.

- [x] DONE (tested): research groups (`researchgroups`, tables
  `researchgroup` and `researchgroupmember`): members with a role and
  optional years, a page with the members (former ones apart), the charts
  and the embed builder, and `export/bygroup` and `bygroup_tabbed`. Merging an
  author moves its memberships. The charts of every list follow the filter
  bar, which can also show the last N years.
- [x] DONE: `export/bytopic_tabbed`, and tabs as the default embed for topics.
- [x] DONE (tested): projects. In production the projects are topics
  (CHROMAE, CALRESI, HYCO2BIO...): the topic form marks one as a project,
  with code, title, funder, years, principal investigator and whether the
  group leads it (`libraries/project_db.php`, table `topicproject`). Topic
  pages got a profile head like authors and groups, with those details, and
  `topics/projects` lists current and finished projects.
- [x] DONE (tested): author photos (upload, from an address or from the
  Google Scholar profile, in a box of the author page) and identifiers
  (ORCID with its check digit, Google Scholar, OpenAlex) in the author form,
  read from an address or the bare id and linked from the author page
  (`libraries/authorprofile_db.php`, table `authorprofile`). Both follow
  merges.
- [x] DONE (tested): import from OpenAlex, by OpenAlex author id or ORCID iD
  (`import/works`, also a button on the author page), with a preview table:
  new, already stored (same DOI, or same title and year), possibly stored
  (same title a year apart), repeated in the list (a preprint of a listed
  paper) or not a publication. The chosen works become BibTeX and go
  through the usual import review; authors with stored identifiers are
  recognized (`helpers/openalex_helper.php`). The dev stack reads OpenAlex
  from `tests/fixtures/openalex_works.json`.
- [x] DONE (tested): preprints are imported as `Unpublished`, titled
  "Preprints" in the lists with the arXiv id in place of the venue; the
  prefill from an arXiv id does the same (it made them journal articles).
- [x] DONE (tested): long OpenAlex imports no longer fail: the review takes
  only as many works as fit in PHP's limit of form fields, each entry gets
  its own time limit, and titles longer than their index column are cut
  there.
- [x] DONE (tested): group logos, uploaded or taken from an address in the
  group form, padded with white to a square, on the group page and card.
- [x] DONE: production data, after the group approves the member list: the
  group, its members and photos, author merges, imports and publication
  dedupe. The list of 33 people was approved on 2026-12-20, and a backup
  of the database was taken before any change. DONE: the group with its
  logo, members, photos and identifiers; the works of the members from
  OpenAlex, preprints included; two rounds of author merges, with the
  doubtful cases decided by the group; the PhD theses of the members and
  those they supervised, in the topic "Tesis doctorales ARM"; the dedupe
  of publications (32 copies merged into the entry they repeated, which
  took the fields it lacked), and an author record that mixed two people
  split between them.

## Phase 5: embedded export views (S)

URLs and CSS class names stay as they are.

- [x] DONE (tested): HTML5 doctype, `https://doi.org/` links,
  `loading="lazy"` and `alt` text on thumbnails, `rel="noopener"` on links
  that open a new tab, and escaped addresses.
- [x] DONE (tested): the per-entry code of `mapir_formatted_image_list.php`
  and `mapir_formatted_image_list_embed.php` is one helper,
  `mapir_export_image_entry()`, and the links of the three lists another.
- [x] DONE: responsive image list (thumbnail above the text, left-aligned,
  in pages or frames narrower than 480px).
- [x] DONE (tested): the summary above a list (count, chart per year and
  type, quartiles and terciles) can be embedded on its own:
  `export/summary/<kind>/<id>/<parts>/<maxyearsfromnow>/<accent>`, offered
  by the embed builder, with a color for the bars.
- [x] DONE: CSS and JS addresses carry the file's time (`?v=`), so a deploy
  never leaves browsers with old styles and new pages.
- [x] DONE (tested): the messages at the top of a page can be closed, and
  the login card no longer cuts its fields and button.
- [x] DONE (tested): every publication list (searches, authors, topics,
  groups...) has an Export menu for the rows it shows: references in a
  style (IEEE, APA...) on a page to copy into Word or download as RTF,
  BibTeX or RIS (`export/selected`).
- [x] DONE (tested): cache the rendered export pages (and the other pages
  guests see), invalidated by any change of the data (see Phase 1).
- [ ] Optional: a JSON variant of `byauthor`/`bytopic` for sites that render
  their own lists.
- [x] DONE: every publication type gets its own section in the embedded
  lists. Only nine types had one, so `incollection` (a chapter in an edited
  book), `proceedings`, `booklet` and `unpublished` entries never appeared.
  The existing titles stay, including "Patents" for Misc.
- [x] DONE: author names in the embedded lists keep their accents and put
  "Jr." after the surname; they were built from the accent-free search key.
  Page ranges print as "45-60" instead of BibTeX's "45--60".
- [x] DONE: about 26,000 of the 41,000 export requests in two weeks were
  BibTeX links and "choose export format" pages, mostly with no referrer,
  which looks like crawlers. Those links are `rel="nofollow"` and those
  pages (and RIS) send `X-Robots-Tag: noindex`.

## Phase 6: platform and maintenance (ongoing)

- [ ] Load authors, editors and attachments for a whole list in a few
  queries instead of several per publication.
- [ ] Move the database and connection to `utf8mb4`.
- [ ] Remove `nbproject/`, unused CodeIgniter libraries (XML-RPC, Encrypt)
  and the duplicated index templates.
- [x] DONE: the documented minimum is PHP 8.4 (README). New code may use
  PHP 8.4 features.
- [x] DONE (tested): ready for PHP 8.5. CI runs every test on PHP 8.4 and
  8.5 (with MySQL 8.4, as production since the move to Ubuntu 26.04).
  Logging the deprecations the app's error handler hides, while running
  every test, shows the same 864 places on 8.4 and 8.5, so 8.5 adds none.
- [ ] Before PHP 9, which turns those deprecations into errors:
  - 861 are dynamic properties, from the framework's design (controllers,
    `CI_Loader`, the OSBib classes). Add `#[\AllowDynamicProperties]` to
    their base classes.
  - 3 pass null to string functions (`htmlspecialchars`, and `str_replace`
    in `codeigniter/libraries/Output.php`).
- [ ] Backups: a documented database dump plus a copy of the attachments,
  with the restore tested in the dev stack. DONE for the database:
  `site/backup` works again with the mysqli driver (a restored copy in the
  dev stack has every table identical). Pending: the attachments.
- [ ] A deployment checklist in AGENTS.md: pull, run the schema upgrade,
  smoke-test a few export URLs.

## Decisions (2026-12-19)

1. **Duplicate authors are merged**, with redirects from the old ids.
2. **Double surnames:** each person's own preferred form is the surviving
   record.
3. **External metadata APIs** (Crossref, arXiv, DataCite) may be called from
   the server.
4. **Front-end libraries:** vendored libraries are fine where they give
   better results (see Phase 4).
5. **Minimum PHP version:** 8.4.
6. **Thumbnails** are generated from the PDF when the user gave none.
7. **Embedded URLs in use** (server logs, 14 days to 2026-12-19, about
   41,000 export requests):
   - `byauthor` with 8 segments (9,400 hits), `byauthor_tabbed` (4,700) and
     `bytopic` (260).
   - All of them use `aigaion_pubs_for_joomlawrapper_images.css` with
     `mapir_formatted_list` or `mapir_formatted_image_list`.
   - `mapir_pub_export.php` had 5 hits, and `byid` none.
   - The embedding pages are on ingmec.ual.es, www2.ual.es and arm.ual.es.

## Order

Phase 0, then 1, then 2 (the most visible win), then 3 and 4. Phase 5 can go
in parallel with any phase. Sizes are relative: S is a few days, M about a
week, L several weeks.
