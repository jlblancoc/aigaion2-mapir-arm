"""JCR rankings (quartile, tercile, impact factor) of the articles of an Aigaion install, from the CSV exports of
Clarivate's Journal Citation Reports. The steps, explained in docs/jcr-rankings.md:

  jcr.py survey [--since YEAR]       the articles to rank: journal, year, DOI, ISSN    -> survey.json
  jcr.py issns                       their journals and ISSNs (Crossref for missing)  -> journals.json, issns.txt
  jcr.py plan FILE.csv... [--extra F] best category of each article in its JCR year   -> plan.json
  jcr.py import dry|run [--replace-since YEAR]   writes them through the edit form of each article

Files go to the working folder (--work, default ~/aigaion-jcr). They hold JCR data: keep them out of git.
The site is AIGAION_URL (default the group's install) and the account, one with edit rights, is read from
AIGAION_CREDENTIALS (default ~/.aigaion-agent, lines "user: ..." and "pass: ..."), never printed."""
import argparse
import collections
import csv
import html
import json
import os
import re
import sys
import time
import unicodedata
import urllib.parse
import urllib.request

sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'tests'))
import functional as f  # noqa: E402  (its Client and Form, pointed at the site below)

KNOWN = ['img_url', 'rank_indexname', 'rank_pos_in_category', 'rank_num_in_category', 'rank_cat_name', 'impact_factor']
FIRST_JCR = 1997  # the oldest edition in the JCR web site


def client():
    f.ROOT = os.environ.get('AIGAION_URL', 'https://ingmec.ual.es/aigaion/index.php/')
    values = {}
    with open(os.path.expanduser(os.environ.get('AIGAION_CREDENTIALS', '~/.aigaion-agent'))) as fh:
        for line in fh:
            if ':' in line:
                key, value = line.split(':', 1)
                values[key.strip().lower()] = value.strip()
    return f.Client(values['user'], values['pass'])


def text(cell):
    return re.sub(r'\s+', ' ', html.unescape(re.sub(r'<[^>]+>', ' ', cell))).strip()


def norm(name):
    """A journal name for grouping: no accents, case, articles or punctuation."""
    name = unicodedata.normalize('NFKD', html.unescape(name or ''))
    name = ''.join(ch for ch in name if not unicodedata.combining(ch)).lower().replace('&', ' and ')
    return re.sub(r'[^a-z0-9]', '', re.sub(r'^the\s+', '', name))


def survey(args):
    """The articles without ranking, and all of those from --since on, read from their pages."""
    c = client()
    rows = c.request('publications/showlist/year/all').split("class='publication_summary")[1:]
    todo = []
    for row in rows:
        year = re.search(r"data-year='(\d*)'", row)
        if "data-type='Article'" not in row:
            continue
        ranked = "data-q=" in row
        if not ranked or (args.since and year and year.group(1) and int(year.group(1)) >= args.since):
            todo.append(re.search(r"publications/show/(\d+)", row).group(1))
    out = {}
    for pid in todo:
        fields = {}
        for tr in re.findall(r'<tr[^>]*>(.*?)</tr>', c.request('publications/show/' + pid), re.S):
            cells = re.findall(r'<td[^>]*>(.*?)</td>', tr, re.S)
            if len(cells) >= 2 and text(cells[0]).endswith(':'):
                fields[text(cells[0])[:-1].lower()] = text(' '.join(cells[1:]))
        out[pid] = {k: fields.get(k, '') for k in ('journal', 'year', 'doi', 'issn')}
        time.sleep(0.2)
    json.dump(out, open(os.path.join(args.work, 'survey.json'), 'w'), ensure_ascii=False, indent=0)
    print(len(out), 'articles to rank')


def issns(args):
    """Groups the articles by journal with their ISSNs: the stored ones, else Crossref's from a DOI."""
    articles = json.load(open(os.path.join(args.work, 'survey.json')))
    cache_path = os.path.join(args.work, 'crossref_cache.json')
    cache = json.load(open(cache_path)) if os.path.exists(cache_path) else {}

    def crossref(doi):
        doi = re.sub(r'^https?://(dx\.)?doi\.org/', '', doi.strip())
        if doi not in cache:
            request = urllib.request.Request('https://api.crossref.org/works/' + urllib.parse.quote(doi),
                                             headers={'User-Agent': 'bibliography-rankings/1.0'})
            try:
                with urllib.request.urlopen(request, timeout=30) as r:
                    m = json.load(r)['message']
                cache[doi] = [x['value'] for x in m.get('issn-type', [])] or m.get('ISSN', [])
            except Exception:
                cache[doi] = []
            time.sleep(0.2)
        return cache[doi]

    journals = collections.defaultdict(lambda: {'names': set(), 'issns': set(), 'pubs': []})
    for pid, a in articles.items():
        j = journals[norm(a['journal'])]
        j['names'].add(a['journal'].strip())
        j['pubs'].append([pid, a['year']])
        for issn in re.findall(r'\d{4}-?\d{3}[\dXx]', a['issn']):
            j['issns'].add(issn.upper() if '-' in issn else issn[:4] + '-' + issn[4:].upper())
        if a['doi'].strip() and len(j['issns']) < 2:
            j['issns'].update(x.upper() for x in crossref(a['doi']))
    json.dump(cache, open(cache_path, 'w'))
    out = {k: {'names': sorted(v['names']), 'issns': sorted(v['issns']), 'pubs': v['pubs']} for k, v in journals.items()}
    json.dump(out, open(os.path.join(args.work, 'journals.json'), 'w'), ensure_ascii=False, indent=0)
    all_issns = sorted({i for v in out.values() for i in v['issns']})
    open(os.path.join(args.work, 'issns.txt'), 'w').write('; '.join(all_issns) + '\n')
    print(len(out), 'journals,', len(all_issns), 'ISSNs in issns.txt (for the ISSN filter of JCR)')
    for v in out.values():
        if not v['issns']:
            print('  without ISSN:', v['names'][0][:70], '(%d articles)' % len(v['pubs']))


def read_exports(files, extra):
    """The rows of the JCR exports (one CSV per JCR year) and of the extra file, by year."""
    rows = collections.defaultdict(list)
    for path in files:
        lines = open(path, encoding='utf-8-sig').read().splitlines()
        year = re.search(r'JCR Year: (\d{4})', lines[0])
        start = next(i for i, line in enumerate(lines) if line.startswith('Journal name,'))
        for r in csv.DictReader(lines[start:]):
            jif = next((v for k, v in r.items() if k and k.endswith(' JIF')), '')
            rank = re.match(r'\s*(\d+)/(\d+)', r.get('JIF Rank') or '')
            if year and rank:
                rows[int(year.group(1))].append({'issn': r['ISSN'], 'eissn': r['eISSN'], 'name': r['Journal name'],
                                                 'cat': r['Category'], 'jif': jif.strip(),
                                                 'pos': int(rank.group(1)), 'num': int(rank.group(2))})
    # Journals the ISSN filter does not find (renamed, delisted), read from their profile page:
    # year|issn|eissn|name|category|jif|pos/num
    for line in open(extra) if extra else []:
        if line.strip() and not line.startswith('#'):
            y, issn, eissn, name, cat, jif, rank = line.rstrip('\n').split('|')
            pos, num = rank.split('/')
            rows[int(y)].append({'issn': issn, 'eissn': eissn, 'name': name, 'cat': cat, 'jif': jif,
                                 'pos': int(pos), 'num': int(num)})
    return rows


def plan(args):
    """The best category of each article in the JCR of its year (the latest JCR for newer articles)."""
    journals = json.load(open(os.path.join(args.work, 'journals.json')))
    rows = read_exports(args.files, args.extra)
    latest = max(rows)
    out = {}
    missing = collections.defaultdict(list)
    for key, j in journals.items():
        for pid, year in j['pubs']:
            year = int(year or 0)
            jcr = min(year, latest)
            found = [r for r in rows.get(jcr, []) if r['issn'] in j['issns'] or r['eissn'] in j['issns']]
            if year < FIRST_JCR or not found:
                missing[key].append(year)
                continue
            best = min(found, key=lambda r: r['pos'] / r['num'])
            out[pid] = dict(year=year, jcr=jcr, journal=j['names'][0], **best)
    json.dump(out, open(os.path.join(args.work, 'plan.json'), 'w'), ensure_ascii=False, indent=0)
    quartiles = collections.Counter('Q%d' % -(-4 * p['pos'] // p['num']) for p in out.values())
    print(len(out), 'articles ranked, JCR', min(rows), '-', latest, sorted(quartiles.items()))
    print('Journals left (articles, years), for their profile page or because they are not in JCR:')
    for key, years in sorted(missing.items(), key=lambda kv: -len(kv[1])):
        print('  %3d %s %s %s' % (len(years), journals[key]['names'][0][:60], journals[key]['issns'], sorted(years)[:8]))


def write(args):
    """Writes the plan through the edit form, as an editor would. Other userfields (the image) are kept;
    articles already ranked are left alone, except JCR rankings of articles from --replace-since on."""
    c = client()
    dry = args.mode != 'run'
    todo = json.load(open(os.path.join(args.work, 'plan.json')))
    log = open(os.path.join(args.work, 'import_log.txt'), 'a')
    counts = collections.Counter()

    def note(kind, line):
        counts[kind] += 1
        print('%-7s %s' % (kind, line), flush=True)
        if not dry:
            log.write(time.strftime('%Y-%m-%d %H:%M:%S ') + '%-7s %s\n' % (kind, line))
            log.flush()

    def edit_form(pid):
        form = f.Form(c.request('publications/edit/' + pid), 'publications/commit')
        form.set('pubform_authors', ','.join(form.options.get('selectedauthors', [])))
        form.set('pubform_editors', ','.join(form.options.get('selectededitors', [])))
        return form

    def plain(form):
        return [(n, v) for n, v in form.fields if not n.startswith('userfields')]

    for pid in sorted(todo, key=int):
        p = todo[pid]
        form = edit_form(pid)
        if form.get('pub_id') != pid or form.get('pub_type') != 'Article':
            note('skip', '%s: not found or not an article' % pid)
            continue
        stored = (form.get('userfields') or '').strip()
        other = sorted(set(re.findall(r'([^,= ]+)=', 'img_url=' + stored if stored.startswith('http') else stored)) - set(KNOWN))
        if other:
            note('skip', '%s: userfields with other keys %s' % (pid, other))
            continue
        if (form.get('year') or '').strip() != str(p['year']):
            note('skip', '%s: its year is now %r' % (pid, form.get('year')))
            continue
        current = {k: (form.get('userfields_' + k) or '').strip() for k in KNOWN}
        replace = args.replace_since and p['year'] >= args.replace_since and current['rank_indexname'] in ('', 'JCR')
        if current['rank_pos_in_category'] and current['rank_num_in_category'] and not replace:
            note('skip', '%s: already ranked' % pid)
            continue
        new = {'rank_indexname': 'JCR', 'rank_pos_in_category': str(p['pos']), 'rank_num_in_category': str(p['num']),
               'rank_cat_name': p['cat'], 'impact_factor': p['jif'] if p['jif'] != 'N/A' else ''}
        what = '%s %s (JCR %s): %s %d/%d Q%d IF %s' % (pid, p['journal'][:40], p['jcr'], p['cat'], p['pos'], p['num'],
                                                    -(-4 * p['pos'] // p['num']), p['jif'])
        if dry:
            note('would', what)
            continue
        before = plain(form)
        for k, v in new.items():
            form.set('userfields_' + k, v)
        form.set('userfields', ','.join('%s=%s' % (n[len('userfields_'):], urllib.parse.quote(v.strip(), safe="-_.!~*'()"))
                                        for n, v in form.fields if n.startswith('userfields_')))
        page = c.request('publications/commit', form.fields)
        if 'The cite id is not unique' in page:  # shared with another publication: the next free suffix
            cite = form.get('bibtex_id')
            n = 2
            while cite + str(n) in page:
                n += 1
            form.set('bibtex_id', cite + str(n))
            before = [(k, cite + str(n) if k == 'bibtex_id' else v) for k, v in before]
            what += '  [cite id %s -> %s%d]' % (cite, cite, n)
            page = c.request('publications/commit', form.fields)
        if 'may already be in the database' in page:  # possible duplicate warning: save anyway, as a user would
            page = c.request('publications/commit', f.Form(page, 'publications/commit').fields)
        after = edit_form(pid)
        got = {k: (after.get('userfields_' + k) or '').strip() for k in KNOWN}
        if got != dict(current, **new) or plain(after) != before:
            note('FAIL', '%s: stored %s' % (pid, got))
            sys.exit(1)
        note('ok', what)
        time.sleep(0.2)
    print(dict(counts))


def main():
    parser = argparse.ArgumentParser(description=__doc__.split('\n')[0])
    parser.add_argument('--work', default=os.path.expanduser('~/aigaion-jcr'), help='working folder')
    steps = parser.add_subparsers(dest='step', required=True)
    p = steps.add_parser('survey')
    p.add_argument('--since', type=int, help='also the ranked articles from this year on')
    p.set_defaults(run=survey)
    steps.add_parser('issns').set_defaults(run=issns)
    p = steps.add_parser('plan')
    p.add_argument('files', nargs='+', help='the CSV exports of JCR, one per year')
    p.add_argument('--extra', help='rows read from journal profile pages (see read_exports())')
    p.set_defaults(run=plan)
    p = steps.add_parser('import')
    p.add_argument('mode', choices=['dry', 'run'])
    p.add_argument('--replace-since', type=int, help='also replace the JCR ranking of articles from this year on')
    p.set_defaults(run=write)
    args = parser.parse_args()
    os.makedirs(args.work, exist_ok=True)
    args.run(args)


if __name__ == '__main__':
    main()
