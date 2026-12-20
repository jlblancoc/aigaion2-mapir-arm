# JCR rankings of the articles

The lists show the quartile (Q1-Q4) and tercile (T1-T3) of each article, computed from its position in
its category of the Journal Citation Reports (JCR) of Clarivate. They are stored in the userfields of each
article (`rank_indexname=JCR`, `rank_pos_in_category`, `rank_num_in_category`, `rank_cat_name`,
`impact_factor`), and can be typed in the edit form. This is how to fill them in for many articles at
once, with `dev/jcr/jcr.py`.

Last full run: December 2026, about 590 of 767 articles ranked. The rest are in journals that are not in
JCR, or older than its first edition (1997).

## What is needed

- Access to JCR (`jcr.clarivate.com`), through the university. Its terms forbid automated or systematic
  downloading: use its **Export** button, one export per JCR year, and look up the few remaining journals
  by hand. Do not save settings or lists in the account.
- An Aigaion account with edit rights. Its login goes in a file outside the repository, readable only
  by you, with the lines `user: ...` and `pass: ...` (default `~/.aigaion-agent`, or the path in
  `AIGAION_CREDENTIALS`).
- Python 3. The site is `AIGAION_URL` (default the group's install, ending in `index.php/`).
- A working folder (default `~/aigaion-jcr`, or `--work DIR`). Its files hold JCR data: never add them to
  git, as this repository is public.

## Steps

1. Back up the database first: `site/backup/unix`, logged in with `database_manage` rights.
2. `python3 dev/jcr/jcr.py survey` lists the articles without a ranking, with their journal, year, DOI and
   ISSN (`survey.json`).
3. `python3 dev/jcr/jcr.py issns` groups them by journal and finds the ISSNs that are missing from their
   DOI in Crossref (`journals.json`). It writes `issns.txt`, the list for the JCR filter, and names the
   journals without any ISSN: fix those in Aigaion, or add their ISSN to `journals.json` by hand.
4. In JCR, for each year that the articles need (from 1997 to the latest edition):
   - Journals, filter "ISSN/eISSN": paste `issns.txt` (up to 600 at once).
   - Choose the JCR year, all editions.
   - Customize the columns (indicators "Custom") and add **JIF Rank**.
   - Export, CSV. Save it in the working folder, for instance `jcr_2021.csv`.
5. `python3 dev/jcr/jcr.py plan jcr_*.csv` picks, for each article, its best category in the JCR of its
   year (the latest edition for newer articles) and writes `plan.json`. It lists the journals left.
   The ISSN filter only knows current journals: for one renamed or delisted, open its profile page
   (`jcr-jp/journal-profile?journal=<JCR abbreviation>&year=<year>`), read "Rank by Journal Impact
   Factor" (not the JCI rank) and add a line to a text file, passed with `--extra extra.txt`:
   `year|ISSN|eISSN|journal|category|impact factor|position/total`.
6. `python3 dev/jcr/jcr.py import dry` shows what would change. `import run` writes it through the edit
   form of each article, as an editor would, keeping its other userfields (the image). It skips articles
   that already have a ranking, whose year changed, or with other userfields, and logs everything to
   `import_log.txt`. A cite id shared with another publication gets a numeric suffix, as the form asks.

## Every year

A new JCR edition comes out each June. Articles newer than the last edition were ranked with it, so
rank them again with the new one, say JCR 2026:

```
python3 dev/jcr/jcr.py survey --since 2026
python3 dev/jcr/jcr.py issns
# export JCR 2026 only (step 4)
python3 dev/jcr/jcr.py plan jcr_2026.csv
python3 dev/jcr/jcr.py import dry --replace-since 2026
python3 dev/jcr/jcr.py import run --replace-since 2026
```

`--replace-since` only replaces rankings written as JCR. The survey also takes the articles of earlier
years that still have no ranking: `plan` lists them as left unless the exports of their years are given
too.
