#!/usr/bin/env python3
"""Functional tests: drive the application's forms in the local stack as its
admin user, the way a browser would submit them, and check the database.

They change the database: run them after tests/golden.sh, and recreate the
stack afterwards (see AGENTS.md). Usage: python3 tests/functional.py
"""
import copy
import html.parser
import http.cookiejar
import os
import re
import struct
import subprocess
import sys
import urllib.error
import urllib.parse
import urllib.request
import zlib

ROOT = 'http://localhost:%s/aigaion2/index.php/' % os.environ.get('AIGAION_DEV_PORT', '8088')
COMPOSE = ['docker', 'compose', '-f', os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'dev', 'compose.yaml')]
failures = []


def check(condition, what):
    print('  ok  ' if condition else '  FAIL', what)
    if not condition:
        failures.append(what)


def sql(query):
    """Rows of a query on the test database, each a list of strings."""
    out = subprocess.run(COMPOSE + ['exec', '-T', 'db', 'mysql', '-uaigaion', '-paigaion', '-N', '-B',
                                    '--default-character-set=utf8mb4', 'aigaion',
                                    '-e', query], check=True, capture_output=True, text=True).stdout
    if not query.lstrip().upper().startswith('SELECT'):
        clear_page_cache()  # the app does not see changes made behind its back
    return [line.split('\t') for line in out.splitlines()]


def clear_page_cache():
    subprocess.run(COMPOSE + ['exec', '-T', 'web', 'rm', '-rf', '/var/lib/aigaion/attachments/cache'], check=True)


def value(query):
    rows = sql(query)
    return rows[0][0] if rows else None


class Client:
    def __init__(self, login=None, password=None):
        self.jar = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.jar))
        self.request('login')
        if login:
            self.request('login/dologin', [('loginName', login), ('loginPass', password)])

    def status(self, path):
        try:
            self.request(path)
            return 200
        except urllib.error.HTTPError as e:
            return e.code

    def url(self, path):
        """The address that `path` ends at, after any redirects."""
        with self.opener.open(ROOT + path, timeout=60) as response:
            return response.geturl()[len(ROOT):]

    def request(self, path, fields=None, headers=None):
        data = urllib.parse.urlencode([tuple(f) for f in fields]).encode() if fields is not None else None
        with self.opener.open(urllib.request.Request(ROOT + path, data, headers or {}), timeout=60) as response:
            body = response.read().decode('utf-8', 'replace')
        if 'A PHP Error was encountered' in body:
            check(False, 'no PHP error in ' + path)
        return body


    def raw(self, path):
        """The bytes of a response, with its Content-Type and Cache-Control."""
        with self.opener.open(ROOT + path, timeout=60) as response:
            return response.read(), response.headers.get('Content-Type'), response.headers.get('Cache-Control')

    def upload(self, path, fields, files):
        """Posts a multipart form; files are (field name, file name, bytes, content type)."""
        boundary = 'aigaion-functional-test'
        body = b''
        for name, v in fields:
            body += ('--%s\r\nContent-Disposition: form-data; name="%s"\r\n\r\n%s\r\n' % (boundary, name, v)).encode()
        for name, filename, data, ctype in files:
            body += ('--%s\r\nContent-Disposition: form-data; name="%s"; filename="%s"\r\nContent-Type: %s\r\n\r\n'
                     % (boundary, name, filename, ctype)).encode() + data + b'\r\n'
        body += ('--%s--\r\n' % boundary).encode()
        request = urllib.request.Request(ROOT + path, body, {'Content-Type': 'multipart/form-data; boundary=' + boundary})
        with self.opener.open(request, timeout=60) as response:
            page = response.read().decode('utf-8', 'replace')
        if 'A PHP Error was encountered' in page:
            check(False, 'no PHP error in ' + path)
        return page


def png_image(width, height):
    """A plain red PNG image."""
    def chunk(kind, data):
        return struct.pack('>I', len(data)) + kind + data + struct.pack('>I', zlib.crc32(kind + data) & 0xffffffff)
    rows = b''.join(b'\x00' + b'\xff\x00\x00' * width for _ in range(height))
    return (b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', width, height, 8, 2, 0, 0, 0))
            + chunk(b'IDAT', zlib.compress(rows)) + chunk(b'IEND', b''))


def jpeg_size(data):
    """Width and height of a JPEG image, or None."""
    i = 2
    while data[:2] == b'\xff\xd8' and i + 9 < len(data):
        marker, length = data[i + 1], int.from_bytes(data[i + 2:i + 4], 'big')
        if marker in (0xc0, 0xc1, 0xc2):
            return int.from_bytes(data[i + 7:i + 9], 'big'), int.from_bytes(data[i + 5:i + 7], 'big')
        i += 2 + length
    return None


class Form(html.parser.HTMLParser):
    """The fields that a browser would submit for the form of a page whose action ends with `action`.
    `options` keeps the option values of each select, `fields` is a list of [name, value]."""

    def __init__(self, page, action):
        super().__init__()
        self.action = action
        self.inside = False
        self.found = False
        self.fields = []
        self.options = {}
        self.select = None
        self.textarea = None
        self.feed(page)
        if not self.found:
            raise AssertionError('no form for ' + action)

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag == 'form':
            self.inside = (a.get('action') or '').endswith(self.action)
            self.found = self.found or self.inside
        if not self.inside:
            return
        if tag == 'input':
            kind = (a.get('type') or 'text').lower()
            if not a.get('name') or kind in ('submit', 'button', 'image', 'file', 'reset'):
                return
            if kind in ('checkbox', 'radio') and 'checked' not in a:
                return
            self.fields.append([a['name'], a.get('value') or ''])
        elif tag == 'select':
            self.select = {'name': a.get('name'), 'list': 'multiple' in a or int(a.get('size') or 1) > 1,
                           'selected': [], 'first': None}
            self.options[a.get('name')] = []
        elif tag == 'option' and self.select:
            self.options[self.select['name']].append(a.get('value'))
            if self.select['first'] is None:
                self.select['first'] = a.get('value')
            if 'selected' in a:
                self.select['selected'].append(a.get('value'))
        elif tag == 'textarea':
            self.textarea = [a.get('name'), '']

    def handle_data(self, data):
        if self.textarea:
            self.textarea[1] += data

    def handle_endtag(self, tag):
        if tag == 'form':
            self.inside = False
        elif tag == 'select' and self.select:
            chosen = self.select['selected']
            if not chosen and not self.select['list'] and self.select['first'] is not None:
                chosen = [self.select['first']]
            self.fields += [[self.select['name'], v] for v in chosen]
            self.select = None
        elif tag == 'textarea' and self.textarea:
            self.fields.append(self.textarea)
            self.textarea = None

    def set(self, name, new_value):
        for field in self.fields:
            if field[0] == name:
                field[1] = new_value
                return
        self.fields.append([name, new_value])

    def get(self, name):
        return next((v for n, v in self.fields if n == name), None)


def publication_form(client, pub_id=''):
    """The edit form of a publication (a new one without pub_id), with what its JavaScript adds on submit."""
    form = Form(client.request('publications/edit/%s' % pub_id if pub_id else 'publications/add'), 'publications/commit')
    form.set('pubform_authors', ','.join(form.options.get('selectedauthors', [])))
    form.set('pubform_editors', ','.join(form.options.get('selectededitors', [])))
    form.set('userfields', ','.join('%s=%s' % (n[len('userfields_'):], urllib.parse.quote(v.strip(), safe="-_.!~*'()"))
                                    for n, v in form.fields if n.startswith('userfields_')))
    return form


def test_edit_publication(admin):
    print('Editing a publication')
    row = 'SELECT * FROM publication WHERE pub_id = 1'
    links = "SELECT author_id, `rank`, is_editor FROM publicationauthorlink WHERE pub_id = 1 ORDER BY is_editor = 'Y', `rank`"
    custom = 'SELECT value FROM customfields WHERE type_id = 1 AND object_id = 1'
    before = (sql(row), sql(links), sql(custom))
    page = admin.request('publications/commit', publication_form(admin, 1).fields)
    check('You just loaded' not in page, 'saving shows no developer note')
    check((sql(row), sql(links), sql(custom)) == before, 'saving the form unchanged keeps every column, author and custom field')

    form = publication_form(admin, 1)
    form.set('status', 'submitted')
    form.set('CUSTOM_FIELD_1', 'EX-2024-002')
    admin.request('publications/commit', form.fields)
    check(value('SELECT status FROM publication WHERE pub_id = 1') == 'submitted', 'the status is saved')
    check(sql(custom) == [['EX-2024-002']], 'a custom field is updated')

    form = publication_form(admin, 1)
    check(form.get('status') == 'submitted', 'the form shows the saved status')
    form.set('status', '')
    form.set('CUSTOM_FIELD_1', '')
    admin.request('publications/commit', form.fields)
    check(sql(custom) == [], 'an emptied custom field is removed')


def test_add_publication(admin):
    print('Adding a publication with the author picker')
    existing = admin.request('authors/quickcreate', [('authorname', 'Ruiz Moreno, Ana María')]).strip()
    check(existing == '1', 'quickcreate returns the existing author for a known name')
    new = admin.request('authors/quickcreate', [('authorname', 'Doe, Jane')]).strip()
    check(new.isdigit() and admin.request('authors/quickcreate', [('authorname', 'Doe, Jane')]).strip() == new,
          'quickcreate creates a new name once and then returns it')

    for bibtex_id, project in (('functest2025a', 'EX-2025-001'), ('functest2025b', '')):
        form = publication_form(admin)
        for name, v in (('title', 'Functional Test ' + bibtex_id), ('bibtex_id', bibtex_id), ('year', '2025'),
                        ('journal', 'Test Journal'), ('CUSTOM_FIELD_1', project), ('status', 'accepted'),
                        ('pubform_authors', '%s,%s' % (new, existing))):
            form.set(name, v)
        admin.request('publications/commit', form.fields)
    pub_id = value("SELECT pub_id FROM publication WHERE bibtex_id = 'functest2025a'")
    check(pub_id is not None, 'the publication is added')
    check(sql('SELECT author_id FROM publicationauthorlink WHERE pub_id = %s ORDER BY `rank`' % pub_id) == [[new], ['1']],
          'its authors are linked in the chosen order')
    check(value('SELECT cleanauthor FROM publication WHERE pub_id = %s' % pub_id) == 'Doe, Jane Ruiz Moreno, Ana Maria',
          'its cleanauthor lists them')
    check(value('SELECT status FROM publication WHERE pub_id = %s' % pub_id) == 'accepted', 'its status is saved')
    check(value('SELECT value FROM customfields WHERE type_id = 1 AND object_id = %s' % pub_id) == 'EX-2025-001',
          'its custom field is saved')
    other = value("SELECT pub_id FROM publication WHERE bibtex_id = 'functest2025b'")
    check(value('SELECT COUNT(*) FROM customfields WHERE object_id = %s' % other) == '0', 'an empty custom field is not stored')


def test_import_with_review(admin):
    print('Importing with the review step')
    bibtex = ("@article{functest2025import, author = {Brown, Jr., Robert and Ruiz Moreno, Ana Mar{\\'\\i}a},"
              " title = {Imported Functional Test}, journal = {Test Journal}, year = {2025},"
              " keywords = {zzfunctionalkeyword}}")
    page = admin.request('import/submit', [('formname', 'import'), ('submit_type', 'submit'), ('format', 'BibTeX'),
                                           ('import_data', bibtex)])
    form = Form(page, 'import/commit')
    check(value("SELECT COUNT(*) FROM keywords WHERE keyword = 'zzfunctionalkeyword'") == '0',
          'the review stores no keyword before the import is confirmed')
    admin.request('import/commit', form.fields)
    pub_id = value("SELECT pub_id FROM publication WHERE bibtex_id = 'functest2025import'")
    check(pub_id is not None, 'the reviewed publication is imported')
    check(sql("SELECT firstname, surname, jr FROM author WHERE surname = 'Brown'") == [['Robert', 'Brown', 'Jr.']],
          'a new author keeps the jr part of the name')
    check(sql('SELECT author_id FROM publicationauthorlink WHERE pub_id = %s AND author_id = 1' % pub_id) == [['1']],
          'a known author is reused')
    check(value('SELECT COUNT(*) FROM publicationkeywordlink l, keywords k WHERE l.pub_id = %s AND k.keyword_id = l.keyword_id'
                " AND k.keyword = 'zzfunctionalkeyword'" % pub_id) == '1', 'the keyword is stored and linked on import')
    title = 'A very long title ' * 20
    page = admin.request('import/submit', [('formname', 'import'), ('submit_type', 'submit'), ('format', 'BibTeX'),
                                           ('import_data', '@article{functestlongtitle, author = {Brown, Robert}, title = {%s},'
                                            ' journal = {Test Journal}, year = {2025}}' % title.strip())])
    admin.request('import/commit', Form(page, 'import/commit').fields)
    check(sql("SELECT LENGTH(title), LENGTH(cleantitle) FROM publication WHERE bibtex_id = 'functestlongtitle'") == [['359', '255']],
          'a title longer than its sorting column is imported whole')
    page = admin.request('import/submit', [('formname', 'import'), ('submit_type', 'submit'), ('format', 'BibTeX'),
                                           ('import_data', '@article{functestkeywords, author = {Brown, Robert}, title = {K},'
                                            ' journal = {Test Journal}, year = {2025}, keywords = {zzfunctionalkeywords}}')])
    check('similar' in page.lower() and 'data-suggest="keywords"' in page and 'javascript/fieldsuggest.js' in page,
          'a keyword like a stored one is reviewed, with the stored ones suggested while typing')


def test_import_review_names(admin):
    print('Names in the import review')
    bibtex = ("@article{functest2025names, title = {Names}, year = {2025}, author = {Pilar N{\\'u}{\\~n}ez del Campo"
              " and Laura G{\\'o}mez S{\\'a}nchez and Ruiz-Moreno, Ana Mar{\\'\\i}a and Herrera, J. A.}}")
    authors = value('SELECT COUNT(*) FROM author')
    page = admin.request('import/submit', [('formname', 'import'), ('submit_type', 'submit'), ('format', 'BibTeX'),
                                           ('import_data', bibtex)])
    form = Form(page, 'import/commit')
    check(form.get('author_0_0_alternative') == '8' and 'author_0_0_alternative' not in form.options,
          'a known author written "First Last" is found at another split point')
    check(form.get('author_0_1_alternative') == '-1'
          and (form.get('author_0_1_inputfirst'), form.get('author_0_1_inputlast')) == ('Laura', 'Gómez Sánchez'),
          'a new "First Last" name is split before two surnames, in editable fields')
    check(form.get('author_0_2_alternative') == '1', 'the best known author is chosen when it is clearly the same person')
    check(form.get('author_0_3_alternative') == '-1' and {'3', '5'} <= set(re.findall(r'name="author_0_3_alternative" value="(\d+)"', page))
          and re.search(r'Herrera, Javier \[\d+ pubs?, \d{4}(-\d{4})?\] \(same surnames and compatible first names\)', page),
          'otherwise the candidates are offered, with their publications, and a new author stays the default')
    form.set('author_0_1_inputfirst', 'Laura M.')
    form.set('author_0_3_alternative', '3')
    admin.request('import/commit', form.fields)
    pub_id = value("SELECT pub_id FROM publication WHERE bibtex_id = 'functest2025names'")
    laura = value("SELECT author_id FROM author WHERE firstname = 'Laura M.' AND surname = 'Gómez Sánchez'")
    check(laura is not None and int(value('SELECT COUNT(*) FROM author')) == int(authors) + 1,
          'the import creates only the new author, with the edited name')
    check(pub_id is not None and value('SELECT GROUP_CONCAT(author_id ORDER BY `rank`) FROM publicationauthorlink WHERE pub_id = '
                                       + pub_id) == '8,%s,1,3' % laura, 'and links the chosen authors in order')


def test_prefill(admin):
    print('Prefilling a new publication from a BibTeX entry')
    bibtex = ("@article{functest2025prefill, title = {Prefilled Functional Test}, journal = {Test Journal}, year = {2025},"
              " author = {T. Ortega-Vidal and Luc{\\'\\i}a Gonz{\\'a}lez and Kowalski, J. and Zoe Newperson}}")
    authors = value('SELECT COUNT(*) FROM author')
    page = admin.request('publications/prefill', [('startfrom', bibtex)])
    form = Form(page, 'publications/commit')
    check(form.get('title') == 'Prefilled Functional Test' and form.get('journal') == 'Test Journal'
          and form.get('edit_type') == 'add', 'the form is filled in')
    listed = form.options.get('selectedauthors', [])
    kowalski = value("SELECT author_id FROM author WHERE surname = 'Kowalski'")
    lucia = value("SELECT author_id FROM author WHERE firstname = 'Lucía'")
    check(len(listed) == 4 and listed[0].startswith('new:') and listed[1] == lucia and listed[2] == kowalski
          and listed[3] == 'new:Zoe||Newperson|', 'known authors are listed by id, the clearly same one chosen, new names by their parts')
    check(value('SELECT COUNT(*) FROM author') == authors, 'no author is stored before saving')
    ortega = sql("SELECT author_id FROM author WHERE surname IN ('Ortega Vidal', 'Ortega-Vidal') ORDER BY author_id")
    check('may be a known author' in page and all(re.search(r'ChooseWriter\(&quot;selectedauthors&quot;, &quot;authors_0&quot;, '
                                                             r'&quot;%s&quot;' % a[0], page) for a in ortega),
          'the likely known authors of a new name are offered')
    check('New authors, added when the publication is saved: Newperson, Zoe' in page, 'the other new names are listed')

    form.set('pubform_authors', ','.join([ortega[0][0]] + listed[1:]))
    form.set('pubform_editors', '')
    form.set('userfields', '')
    admin.request('publications/commit', form.fields)
    pub_id = value("SELECT pub_id FROM publication WHERE bibtex_id = 'functest2025prefill'")
    zoe = value("SELECT author_id FROM author WHERE firstname = 'Zoe' AND surname = 'Newperson'")
    check(pub_id is not None and zoe is not None and int(value('SELECT COUNT(*) FROM author')) == int(authors) + 1,
          'saving stores the publication and only the new author')
    check(pub_id is not None and value('SELECT GROUP_CONCAT(author_id ORDER BY `rank`) FROM publicationauthorlink WHERE pub_id = '
                                       + pub_id) == '%s,%s,%s,%s' % (ortega[0][0], lucia, kowalski, zoe), 'with the chosen authors in order')

    page = admin.request('publications/prefill', [('startfrom', bibtex)])
    check('may already be in the database' in page and 'publications/show/%s' % pub_id in page,
          'prefilling it again warns that it is already there')
    page = admin.request('publications/prefill', [('startfrom', 'not a reference')])
    check('Paste a DOI, an arXiv id or a BibTeX entry' in page and Form(page, 'publications/commit'),
          'other text gives a message and the empty form')


def test_duplicate_on_save(admin):
    print('Saving a publication that may already be there')
    count = value('SELECT COUNT(*) FROM publication')
    form = publication_form(admin)
    for name, v in (('title', 'Large-scale mapping and localization with sparse landmarks.'), ('year', '2024'),
                    ('bibtex_id', 'functestdup2024'), ('journal', 'Test Journal'), ('pubform_authors', '1')):
        form.set(name, v)
    page = admin.request('publications/commit', form.fields)
    check('may already be in the database' in page and 'publications/show/1' in page and 'similar title' in page
          and value('SELECT COUNT(*) FROM publication') == count, 'a similar title of the same year asks first')
    review = Form(page, 'publications/commit')
    check(review.get('submit_type') == 'review' and review.get('title') == form.get('title'), 'the review keeps the entry')
    admin.request('publications/commit', review.fields)
    check(value("SELECT COUNT(*) FROM publication WHERE bibtex_id = 'functestdup2024'") == '1',
          'and saves it when confirmed')

    form = publication_form(admin)
    doi = value('SELECT doi FROM publication WHERE pub_id = 1')
    for name, v in (('title', 'Another Functional Test Title'), ('year', '2025'), ('bibtex_id', 'functestdup2025'),
                    ('journal', 'Test Journal'), ('doi', doi.upper()), ('pubform_authors', '1')):
        form.set(name, v)
    page = admin.request('publications/commit', form.fields)
    check('same DOI' in page and 'publications/show/1' in page, 'the same DOI asks first, whatever its case')

    form = publication_form(admin, 1)
    form.set('note', 'saved again')
    page = admin.request('publications/commit', form.fields)
    check('may already be in the database' not in page, 'editing without changing title, year or DOI does not ask')


def test_field_values(admin):
    print('Stored values offered in the publication form')
    import json
    journals = json.loads(admin.request('publications/fieldvalues', [('field', 'journal')]))
    expected = sql("SELECT journal, COUNT(*) FROM publication WHERE journal != '' GROUP BY journal ORDER BY COUNT(*) DESC")
    check(sorted(journals) == sorted([j, int(n)] for j, n in expected)
          and [n for _, n in journals] == sorted([n for _, n in journals], reverse=True),
          'the journals come with how many publications use them, most used first')
    keywords = dict(json.loads(admin.request('publications/fieldvalues', [('field', 'keywords')])))
    check(keywords and all(isinstance(n, int) for n in keywords.values()), 'so do the keywords')
    check(json.loads(admin.request('publications/fieldvalues', [('field', 'title')])) == []
          and json.loads(admin.request('publications/fieldvalues', [('field', 'journal FROM author -- ')])) == [],
          'other fields give nothing')
    guest = Client()
    guest.request('topics')
    check(json.loads(guest.request('publications/fieldvalues', [('field', 'journal')])) == [],
          'nor to users who cannot edit')


def test_ranking_for(admin):
    print('Journal ranking of another article of the same journal')
    import json
    found = json.loads(admin.request('publications/rankingfor', [('journal', 'journal of field robotics'), ('year', '2026'), ('pub_id', '0')]))
    check(found and found['pub_id'] == 1 and found['year'] == '2024' and found['fields'] == {
        'rank_indexname': 'JCR', 'rank_pos_in_category': '3', 'rank_num_in_category': '40', 'rank_cat_name': 'Robotics',
        'impact_factor': '4.2'}, 'the ranking of the closest year is found, whatever the case of the journal')
    check(json.loads(admin.request('publications/rankingfor', [('journal', 'Journal of Field Robotics'), ('year', '2024'),
                                                               ('pub_id', '1')])) is None, 'but not the one of the article itself')
    check(json.loads(admin.request('publications/rankingfor', [('journal', 'Control Engineering Practice'), ('year', '2021')])) is None,
          'nor for journals without a ranking')
    guest = Client()
    guest.request('topics')
    check(json.loads(guest.request('publications/rankingfor', [('journal', 'Journal of Field Robotics')])) is None,
          'nor to users who cannot edit')


def test_thumbnails(admin):
    print('Thumbnails of the image lists')
    fixtures = 'http://localhost/aigaion2/tests/fixtures/'  # as the web server sees them
    export = 'export/byid/5/1/aigaion_pubs_for_joomlawrapper_images.css/mapir_formatted_image_list'

    def thumbnail():
        m = re.search(r"<img src='[^']*/index.php/(export/thumbnail/5/[0-9]+)'", admin.request(export))
        return jpeg_size(admin.raw(m.group(1))[0]) if m else None

    check('default_pub_icon.png' in admin.request(export), 'without image or attachment, the default icon')
    admin.request('attachments/commit', [('formname', 'attachment'), ('action', 'add'), ('pub_id', '5'), ('isremote', '1'),
                                         ('ismain', ''), ('user_id', '1'), ('location', fixtures + 'thumbnail.pdf'),
                                         ('name', 'paper.pdf'), ('note', '')])
    check(thumbnail() == (240, 180), 'adding a PDF attachment makes the thumbnail from its first page')
    m = re.search(r"/index.php/(export/thumbnail/5/[0-9]+)", admin.request(export))
    data, ctype, cache = Client().raw(m.group(1))
    check(data[:2] == b'\xff\xd8' and ctype == 'image/jpeg' and 'immutable' in cache, 'it is served to visitors, cached for long')
    check('The first page of the PDF.' in admin.request('publications/show/5'), 'the publication page says where it comes from')

    png = open(os.path.join(os.path.dirname(__file__), 'fixtures', 'thumbnail.png'), 'rb').read()
    admin.upload('publications/thumbnail', [('pub_id', '5'), ('action', 'upload')], [('image', 'cover.png', png, 'image/png')])
    check(thumbnail() == (240, 150), 'an uploaded image wins')
    page = admin.upload('publications/thumbnail', [('pub_id', '5'), ('action', 'upload')], [('image', 'x.png', b'not an image', 'image/png')])
    check('This is not an image' in page and thumbnail() == (240, 150), 'other files are refused')
    admin.request('publications/thumbnail', [('pub_id', '5'), ('action', 'remove')])
    check(thumbnail() == (240, 180), 'removing it shows the page of the PDF again')

    form = publication_form(admin, 5)
    form.set('userfields', 'img_url=' + urllib.parse.quote(fixtures + 'thumbnail.png', safe=''))
    admin.request('publications/commit', form.fields)
    check(thumbnail() == (240, 150), 'an img_url is copied when saved, and the copy is shown')
    form = publication_form(admin, 5)
    form.set('userfields', 'img_url=' + urllib.parse.quote(fixtures + 'missing.png', safe=''))
    page = admin.request('publications/commit', form.fields)
    check('could not be copied' in page and thumbnail() == (240, 180),
          'an img_url that is not found is reported, and the page of the PDF takes its place')
    check('not found any more' in admin.request('publications/show/5'), 'the publication page tells')
    check(Client().status('export/thumbnail/999999/1') == 404, 'unknown publications have no thumbnail')


def test_thumbnails_doi(admin):
    print('Thumbnails from the open access PDF of the DOI')
    export = 'export/byid/8/1/aigaion_pubs_for_joomlawrapper_images.css/mapir_formatted_image_list'
    make = [('pub_id', '8'), ('action', 'pdf')]
    check("value='pdf'" not in admin.request('publications/show/8'), 'without attachment, DOI or PDF url, nothing to try')
    sql("UPDATE publication SET doi = '10.1000/test.2018.002' WHERE pub_id = 8")
    try:
        check("value='pdf'" in admin.request('publications/show/8'), 'with a DOI it can be tried')
        page = admin.request('publications/thumbnail', make)
        check('No open access PDF was found for the DOI.' in page and 'default_pub_icon.png' in admin.request(export),
              'a DOI that OpenAlex has no PDF of is reported, and the default icon stays')
        # The fixture of OpenAlex has two copies of this DOI: the first is not found, the second is a PDF
        sql("UPDATE publication SET doi = '10.1000/TEST.2024.001' WHERE pub_id = 8")
        page = admin.request('publications/thumbnail', make)
        m = re.search(r"<img src='[^']*/index.php/(export/thumbnail/8/[0-9]+)'", admin.request(export))
        check('The thumbnail was updated.' in page and m is not None and jpeg_size(admin.raw(m.group(1))[0]) == (240, 180),
              'it is made from the first copy that is a PDF')
        page = admin.request('publications/show/8')
        check('The first page of the PDF.' in page and "href='http://localhost/aigaion2/tests/fixtures/thumbnail.pdf'" in page
              and 'could not be made' not in page, 'the publication page links where it comes from')
        admin.request('publications/thumbnail', [('pub_id', '8'), ('action', 'remove')])
        check("thumbnail.pdf'" not in admin.request('publications/show/8'), 'removing it forgets that too')
        # A DSpace 7 repository answers the old address of a file with its web application; its API gives the file
        old = 'http://localhost/aigaion2/tests/fixtures/dspace/bitstream/123/45/1/paper.pdf'
        sql("UPDATE publication SET doi = '', url = '%s' WHERE pub_id = 8" % old)
        page = admin.request('publications/thumbnail', make)
        check('The thumbnail was updated.' in page and "href='%s'" % old in admin.request('publications/show/8'),
              'a file of a DSpace repository at its old address is found through the API of the repository')
        admin.request('publications/thumbnail', [('pub_id', '8'), ('action', 'remove')])
    finally:
        sql("UPDATE publication SET doi = '', url = '' WHERE pub_id = 8")


def test_attachment_upload(admin):
    print('Uploading attachments')
    form = [('formname', 'attachment'), ('action', 'add'), ('pub_id', '7'), ('isremote', ''), ('ismain', ''),
            ('user_id', '1'), ('name', ''), ('note', '')]
    check('id="attachdrop"' in admin.request('publications/show/7'), 'the publication page has a drop zone')
    check('id="attachdrop"' not in Client().request('publications/show/7'), 'visitors do not see it')
    pdf = open(os.path.join(os.path.dirname(__file__), 'fixtures', 'thumbnail.pdf'), 'rb').read()
    admin.upload('attachments/commit', form, [('upload', 'paper.pdf', pdf, 'application/octet-stream')])
    check(sql("SELECT name, mime FROM attachments WHERE pub_id = 7") == [['paper.pdf', 'application/pdf']],
          'the type of an uploaded file comes from its content, not from the browser')
    admin.upload('attachments/commit', form, [('upload', 'notes.html', b'<html><script>alert(1)</script></html>', 'text/plain')])
    att_id = value("SELECT att_id FROM attachments WHERE pub_id = 7 AND name = 'notes.html'")
    check(value("SELECT mime FROM attachments WHERE att_id = %s" % att_id) == 'text/html', 'an HTML page is known as such')
    with admin.opener.open(ROOT + 'attachments/single/' + att_id, timeout=60) as response:
        disposition = response.headers.get('Content-Disposition', '')
        nosniff = response.headers.get('X-Content-Type-Options', '')
    check(disposition.startswith('attachment;') and nosniff == 'nosniff', 'and it is downloaded, not opened in this site')


def test_suggest(admin):
    print('Suggestions of the header search')
    import json
    found = json.loads(admin.request('search/suggest', [('q', 'ortega solar')]))
    check([p['title'] for p in found['publications']][:1] == ['Device for Cleaning Solar Collectors']
          and all('Ortega' in p['authors'] for p in found['publications']), 'every word must match a title or author word')
    found = json.loads(admin.request('search/suggest', [('q', 'ruiz')]))
    check(found['authors'] and found['authors'][0]['name'] == 'Ruiz Moreno, Ana María'
          and re.match(r'\d+ pubs, \d{4}-\d{4}$', found['authors'][0]['info']), 'authors come with publications and years')
    check(json.loads(admin.request('search/suggest', [('q', 'c++ (x')])) == {'authors': [], 'publications': [], 'topics': []},
          'characters of regular expressions are only text')
    guest = Client()
    guest.request('topics')  # the anonymous login, as when a visitor opens any page
    check(json.loads(guest.request('search/suggest', [('q', 'solar')]))['topics'][0]['name'] == 'Solar energy',
          'the guest gets them too')


def test_rename_keyword(admin):
    print('Renaming a keyword')
    keyword_id = value("SELECT keyword_id FROM keywords WHERE keyword = 'zzfunctionalkeyword'")
    count = value('SELECT COUNT(*) FROM keywords')
    form = Form(admin.request('keywords/edit/%s' % keyword_id), 'keywords/commit')
    form.set('keyword', 'zzrenamedkeyword')
    admin.request('keywords/commit', form.fields)
    check(sql("SELECT keyword_id FROM keywords WHERE keyword LIKE 'zz%keyword'") == [[keyword_id]]
          and value('SELECT COUNT(*) FROM keywords') == count, 'the keyword is renamed without adding a copy')


def test_similar_authors(admin):
    print('Possible duplicate authors')
    page = admin.request('authors/show/1')  # "Ruiz Moreno, Ana María"
    check(re.findall(r'authors/merge/1/(\d+)', page) == ['4', '7', '13'],
          'the author page offers the split, hyphenated and one-surname variants, best first')
    bibtex = '@article{functest2025similar, author = {Ruiz-Moreno, Ana María}, title = {Similar}, year = {2025}}'
    page = admin.request('import/submit', [('formname', 'import'), ('submit_type', 'submit'), ('format', 'BibTeX'),
                                           ('import_data', bibtex)])
    offered = re.findall(r"name=\"author_0_0_alternative\" value=\"(-?\d+)\"", page)
    check({'1', '4', '7', '13'} <= set(offered) and '2' not in offered,
          'the import review offers the same variants for a new spelling')


def test_backup(admin):
    print('Database backup')
    data, ctype, cache = admin.raw('site/backup/unix')
    text = data.decode('utf-8', 'replace')
    check('A PHP Error' not in text and 'Database Error' not in text, 'the backup downloads without errors')
    check('CREATE TABLE `publication`' in text and 'INSERT INTO `author` (' in text, 'it holds the tables and their rows')
    check(text.count('INSERT INTO `publication` (') == int(value('SELECT COUNT(*) FROM publication')), 'one insert per publication')
    data, ctype, cache = Client().raw('site/backup/unix')
    check(b'INSERT INTO' not in data, 'visitors cannot download it')


def test_author_profile(admin):
    print('Author identifiers and photo')
    form = Form(admin.request('authors/edit/9'), 'authors/commit')
    form.set('profile_orcid', 'https://orcid.org/0000-0002-1825-0097')
    form.set('profile_scholar', 'https://scholar.google.com/citations?user=AbCdEfGhIjKl&hl=en')
    form.set('profile_openalex', 'https://openalex.org/A5023888391 A5000000003')
    form.set('submit_type', 'review')
    admin.request('authors/commit', form.fields)
    check(sql('SELECT orcid, scholar, openalex FROM authorprofile WHERE author_id = 9')
          == [['0000-0002-1825-0097', 'AbCdEfGhIjKl', 'A5023888391 A5000000003']], 'identifiers are read from their addresses')
    form.set('profile_orcid', '0000-0002-1825-0098')
    page = admin.request('authors/commit', form.fields)
    check('ORCID iD not recognized' in page and value('SELECT orcid FROM authorprofile WHERE author_id = 9') == '0000-0002-1825-0097',
          'an ORCID iD with a wrong check digit is refused')
    page = Client().request('authors/show/9')
    check('https://orcid.org/0000-0002-1825-0097' in page and 'citations?user=AbCdEfGhIjKl' in page, 'the author page links them')
    check('authorphoto_form' not in page and 'authorphoto_form' in admin.request('authors/show/9'), 'only editors see the photo form')
    png = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'fixtures', 'thumbnail.png'), 'rb').read()
    Client().upload('authors/photo', [('author_id', '9'), ('photo_action', 'set')], [('photo', 'a.png', png, 'image/png')])
    check('export/authorphoto/9/' not in admin.request('authors/show/9'), 'visitors cannot set a photo')
    page = admin.upload('authors/photo', [('author_id', '9'), ('photo_action', 'set')], [('photo', 'a.png', png, 'image/png')])
    match = re.search(r'export/authorphoto/9/[0-9]+', page)
    check(match is not None, 'an uploaded image becomes the photo')
    if match:
        data, ctype, cache = admin.raw(match.group(0))
        check(ctype == 'image/jpeg' and jpeg_size(data) is not None and jpeg_size(data)[0] == jpeg_size(data)[1], 'cropped to a square JPEG')
    page = admin.upload('authors/photo', [('author_id', '9'), ('photo_action', 'set')], [('photo', 'a.txt', b'not an image', 'text/plain')])
    check('This is not an image' in page, 'other files are refused')
    page = admin.upload('authors/photo', [('author_id', '9'), ('photo_action', 'remove')], [])
    check('export/authorphoto/9/' not in page, 'the photo can be removed')
    admin.upload('authors/photo', [('author_id', '9'), ('photo_url', 'http://localhost/aigaion2/tests/fixtures/thumbnail.png')], [])
    check('export/authorphoto/9/' in admin.request('authors/show/9'), 'or taken from an address')


def test_import_openalex(admin):
    print('Importing from OpenAlex')
    # The dev stack reads OpenAlex from tests/fixtures/openalex_works.json
    form = Form(admin.request('authors/edit/1'), 'authors/commit')
    form.set('profile_openalex', 'A5000000001')
    form.set('submit_type', 'review')
    admin.request('authors/commit', form.fields)
    check('import/works' in admin.request('authors/show/1'), 'an author with identifiers offers the import')
    page = admin.request('import/works', [('author_id', '1')])
    statuses = dict((m.group(2), (m.group(1), re.search(r'publications/show/(\d+)', m.group(0))))
                    for m in re.finditer(r"<tr class='work status_(\w+)'.*?value='(W\d+)'.*?</tr>", page, re.S))
    check({k: (v[0], v[1].group(1) if v[1] else '') for k, v in statuses.items()} == {
        'W1001': ('new', ''), 'W1002': ('stored', '1'), 'W1003': ('stored', '11'), 'W1004': ('repeated', ''),
        'W1005': ('new', ''), 'W1006': ('other', ''), 'W1007': ('similar', '10')},
          'works are new, stored (same DOI or title), possibly stored, repeated or not publications')
    form = Form(page, 'import/worksreview')
    check(sorted(v for n, v in form.fields if n == 'work[]') == ['W1001', 'W1005'], 'only the new ones are chosen')
    page = admin.request('import/works', [('source', 'https://orcid.org/0000-0002-1825-0097'), ('from_year', '2025')])
    check(re.findall(r"value='(W\d+)'", page) == ['W1001'], 'an ORCID iD and a first year can be given')
    review = Form(admin.request('import/worksreview', form.fields), 'import/commit')
    check(review.get('author_0_0_alternative') == '1' and review.get('author_1_0_alternative') == '2',
          'the author with that OpenAlex id, and others by their names, are recognized')
    admin.request('import/commit', review.fields)
    row = sql("SELECT pub_id, pub_type, journal, doi, abstract FROM publication WHERE title = 'Robots for orchard harvesting'")
    check(len(row) == 1 and row[0][1:] == ['Article', 'Computers and Electronics in Agriculture', '10.9999/oa.2025.1', 'Robots pick fruit.'],
          'the article is imported with its journal, DOI and abstract')
    check(row and value('SELECT author_id FROM publicationauthorlink WHERE pub_id = %s AND `rank` = 1' % row[0][0]) == '1',
          'linked to the known author')
    check(sql("SELECT pub_type, booktitle FROM publication WHERE title = 'Coverage planning for greenhouse robots'")
          == [['Inproceedings', 'IEEE International Conference on Robotics and Automation (ICRA)']], 'a conference paper is imported as such')
    page = admin.request('import/works', [('author_id', '1')])
    check(re.search(r"<tr class='work status_stored'[^>]*>\s*<td><input type='checkbox' name='work\[\]' value='W1001'", page) is not None,
          'imported works are stored afterwards')
    check('work[]' not in Client().request('import/works', [('source', 'A5000000001')]), 'visitors cannot use it')
    before = value('SELECT COUNT(*) FROM publication')
    page = admin.request('import/commit', [('formname', 'import'), ('import_count', '1'), ('do_import_0', 'CHECKED'),
                                           ('pub_type_0', 'Article'), ('title_0', 'Cut short')] + [('x%d' % i, '1') for i in range(1100)])
    check('Too many publications at once' in page and value('SELECT COUNT(*) FROM publication') == before,
          'a review cut short by the limit of form fields imports nothing')


def test_projects(admin):
    print('Research projects')
    check('No topic is marked as a research project yet' in Client().request('topics/projects'), 'the list of projects starts empty')
    form = Form(admin.request('topics/edit/4'), 'topics/commit')
    check('is_project' in admin.request('topics/edit/4'), 'the topic form can mark it as a project')
    fields = [f for f in form.fields if not f[0].startswith('project_')] + [
        ['is_project', '1'], ['project_code', 'PID2021-000001'], ['project_title', 'Control of solar plants'],
        ['project_funder', 'Some agency'], ['project_pi', 'Someone'], ['project_start', '2021'], ['project_end', '2024'],
        ['project_role', 'lead']]
    admin.request('topics/commit', fields)
    check(sql('SELECT code, start_year, end_year, role FROM topicproject WHERE topic_id = 4') == [['PID2021-000001', '2021', '2024', 'lead']],
          'its details are stored')
    page = Client().request('topics/single/4')
    check('Control of solar plants' in page and 'Finished project' in page and 'bytopic_tabbed/4/' in page,
          'its page shows them, with the embed builder')
    listing = Client().request('topics/projects')
    check('Finished projects (1)' in listing and 'PID2021-000001' in listing, 'and so does the list of projects')
    admin.request('topics/commit', [f for f in form.fields if not f[0].startswith('project_')])
    check(sql('SELECT COUNT(*) FROM topicproject WHERE topic_id = 4') == [['0']], 'unmarking it removes the details')


def test_research_groups(admin):
    print('Research groups')
    guest = Client()
    check('Research groups' in guest.request('researchgroups'), 'visitors see the list of groups')
    guest.request('researchgroups/commit', [('group_id', ''), ('name', 'Not allowed'), ('add_members', '1')])
    check(value("SELECT COUNT(*) FROM researchgroup WHERE name = 'Not allowed'") in (None, '0'), 'and cannot make one')
    admin.request('researchgroups/commit', [('group_id', ''), ('name', 'Test Group'), ('shortname', 'TG-1'),
                                            ('url', 'example.org/group'), ('description', 'A group.'), ('add_members', '1,3,9,999')])
    group = value("SELECT group_id FROM researchgroup WHERE name = 'Test Group'")
    check(group is not None and value("SELECT url FROM researchgroup WHERE group_id = %s" % group) == 'https://example.org/group',
          'a group is made, and its address gets a scheme')
    check(sql("SELECT author_id FROM researchgroupmember WHERE group_id = %s ORDER BY author_id" % group) == [['1'], ['3'], ['9']],
          'with the members chosen, and no unknown ids')
    admin.request('researchgroups/commit', [('group_id', group), ('name', 'Test Group'), ('member_1_role', 'Principal investigator'),
                                            ('member_3_role', 'Member'), ('member_3_until', '2015'),
                                            ('member_9_role', 'Member'), ('member_9_since', '2018')])
    expected = sql("""SELECT DISTINCT p.pub_id FROM publication p, publicationauthorlink l WHERE l.pub_id = p.pub_id
                      AND (l.author_id = 1 OR (l.author_id = 3 AND p.actualyear <= 2015) OR (l.author_id = 9 AND p.actualyear >= 2018))
                      ORDER BY p.pub_id""")
    page = admin.request('researchgroups/show/' + group)
    shown = sorted(set(int(i) for i in re.findall(r"id='publicationsummary([0-9]+)'", page)))
    check(shown == [int(r[0]) for r in expected] and len(shown) > 0,
          'the page lists the publications of the members, from their years in the group')
    check('Former members (1)' in page and 'Principal investigator' in page, 'with the members, former ones apart')
    check('bygroup_tabbed/' + group + '/' in page, 'and the embed builder of the group')
    tabbed = guest.request('export/bygroup_tabbed/%s/1/aigaion_pubs_for_joomlawrapper_images.css/none/mapir_formatted_image_list/50' % group)
    listed = guest.request('export/bygroup/%s/1/aigaion_pubs_for_joomlawrapper_images.css/Article/mapir_formatted_list/year/none' % group)
    check('<title>Publications of Test Group' in tabbed and 'All publications of Test Group' in listed, 'its lists can be embedded')
    check('Research groups: <a' in admin.request('authors/show/1'), 'the author page names the groups of the author')
    admin.request('researchgroups/commit', [('group_id', group), ('name', 'Test Group'), ('member_3_remove', '1'), ('member_3_role', '')])
    check(sql("SELECT author_id FROM researchgroupmember WHERE group_id = %s ORDER BY author_id" % group) == [['1'], ['9']],
          'a member can be removed')
    wide = png_image(60, 20)
    page = admin.upload('researchgroups/commit', [('group_id', group), ('name', 'Test Group')], [('logo', 'logo.png', wide, 'image/png')])
    match = re.search(r'export/grouplogo/%s/[0-9]+' % group, page)
    check(match is not None and match.group(0) in guest.request('researchgroups'), 'a group gets a logo, shown in its page and the list')
    if match:
        data, ctype, cache = guest.raw(match.group(0))
        check(ctype == 'image/jpeg' and jpeg_size(data) == (60, 60), 'a wide logo is padded to a square')
    page = admin.upload('researchgroups/commit', [('group_id', group), ('name', 'Test Group'), ('logo_remove', '1')], [])
    check('export/grouplogo/' not in page, 'the logo can be removed')
    page = admin.upload('researchgroups/commit', [('group_id', group), ('name', 'Test Group'),
                                                   ('logo_url', 'http://localhost/aigaion2/tests/fixtures/thumbnail.png')], [])
    check('export/grouplogo/%s/' % group in page, 'or taken from an address')
    admin.request('researchgroups/commit', [('group_id', ''), ('name', 'Short-lived'), ('add_members', '1')])
    short = value("SELECT group_id FROM researchgroup WHERE name = 'Short-lived'")
    admin.request('researchgroups/delete', [('group_id', short)])
    check(value("SELECT COUNT(*) FROM researchgroup WHERE group_id = %s" % short) == '0'
          and value("SELECT COUNT(*) FROM researchgroupmember WHERE group_id = %s" % short) == '0', 'a group can be deleted')


def test_list_export(admin):
    print('Export of a list')
    guest = Client()
    page = guest.request('authors/show/1')
    shown = re.search(r"name='pub_ids' value='([0-9,]+)'", page)
    check(shown is not None, 'the lists offer an export of what they show')
    ids = shown.group(1).split(',') if shown else []
    picked = ','.join(reversed(ids[:2]))
    bib = guest.request('export/selected/bibtex', [('pub_ids', picked + ',99999,x'), ('list_title', 'Two of them')])
    keys = [value("SELECT bibtex_id FROM publication WHERE pub_id = %s" % i) for i in ids[:2]]
    check(all(k in bib for k in keys) and bib.count('@') == 2, 'BibTeX of the publications chosen, ignoring unknown ids')
    cites = guest.request('export/selected/citations', [('pub_ids', picked), ('list_title', 'Two of them'), ('style', 'APA')])
    items = re.findall(r'<li>(.*?)</li>', cites, re.S)
    titles = [value("SELECT title FROM publication WHERE pub_id = %s" % i) for i in reversed(ids[:2])]
    check(len(items) == 2 and all(t.split()[0].lower() in items[n].lower() for n, t in enumerate(titles)),
          'references to copy into a document, in the order given')
    check("<option value=\"APA\" title=" in cites and 'selected>APA<' in cites.replace('"', ''), 'in the style chosen')
    ris = guest.request('export/selected/ris', [('pub_ids', picked)])
    check(ris.count('TY  -') == 2, 'and RIS')
    try:
        guest.request('export/selected/other', [('pub_ids', picked)])
        check(False, 'other formats are not found')
    except urllib.error.HTTPError as e:
        check(e.code == 404, 'other formats are not found')


def test_merge_authors(admin):
    print('Merging authors')
    # Author 9 ("Nunez-del Campo, P.") also edits publication 3, where author 8 ("Nunez del Campo, Pilar") is an author
    sql("INSERT INTO publicationauthorlink (pub_id, author_id, `rank`, is_editor) VALUES (3, 9, 1, 'Y')")
    sql("INSERT INTO authorprofile (author_id, openalex) VALUES (8, 'A5000000004')")
    form = Form(admin.request('authors/merge/8/9'), 'authors/mergecommit')
    admin.request('authors/mergecommit', form.fields)
    check(value('SELECT COUNT(*) FROM author WHERE author_id = 9') == '0', 'the merged author is removed')
    roles = ('SELECT author_id, is_editor FROM publicationauthorlink WHERE pub_id = %d AND author_id IN (8, 9)'
             " ORDER BY is_editor = 'Y', author_id")
    check(sql(roles % 3) == [['8', 'N'], ['8', 'Y']], 'an author who also edits keeps both roles')
    check(sql(roles % 4) == [['8', 'N']], 'an author link moves to the kept author')
    check(sql(roles % 16) == [['8', 'Y']], 'an editor link moves to the kept author')
    check(value("SELECT COUNT(*) FROM publication WHERE cleanauthor LIKE '%Nunez-del Campo, P.%'") == '0'
          and value('SELECT cleanauthor FROM publication WHERE pub_id = 4') == 'Nunez del Campo, Pilar Ortega-Vidal, Tomas',
          'cleanauthor names the kept author')
    check(sql('SELECT author_id, orcid, openalex FROM authorprofile WHERE author_id IN (8, 9)')
          == [['8', '0000-0002-1825-0097', 'A5000000004 A5023888391 A5000000003']], 'its identifiers move to the kept author')
    check('export/authorphoto/8/' in admin.request('authors/show/8'), 'and its photo')
    check(sql("SELECT m.author_id, m.since_year FROM researchgroupmember m, researchgroup g WHERE g.group_id = m.group_id"
              " AND g.name = 'Test Group' ORDER BY m.author_id") == [['1', 'NULL'], ['8', '2018']],
          'the kept author takes the research groups of the merged one')


def test_guest_rights(admin):
    print('Rights of the anonymous guest')
    guest = Client()
    guest.request('topics')  # logs in as the guest account, as visitors are
    authors = value('SELECT COUNT(*) FROM author')
    check(guest.request('authors/quickcreate', [('authorname', 'Guest, Created')]).strip() == ''
          and value('SELECT COUNT(*) FROM author') == authors, 'the guest cannot create authors with the picker')
    sql('UPDATE author SET synonym_of = 2 WHERE author_id = 10')  # make "Ortega-Vidal" an alias of "Ortega Vidal"
    guest.request('authors/setPrimary/10')
    check(value('SELECT synonym_of FROM author WHERE author_id = 10') == '2', 'the guest cannot change the primary alias')
    admin.request('authors/setPrimary/10')
    check(value('SELECT synonym_of FROM author WHERE author_id = 10') == '0', 'an editor can')
    sql('UPDATE author SET synonym_of = 0 WHERE author_id IN (2, 10)')
    publications = value('SELECT COUNT(*) FROM publication')
    guest.request('import/submit', [('formname', 'import'), ('submit_type', 'submit'), ('format', 'BibTeX'),
                                    ('noreview', 'noreview'),
                                    ('import_data', '@article{guestimport, author = {Guest, G.}, title = {G}, year = {2025}}')])
    check(value('SELECT COUNT(*) FROM publication') == publications, 'the guest cannot import')
    check(guest.status('test') == 404 and guest.status('embeddingtest/embed/1') == 404, 'the old test pages are gone')


def test_duplicates(admin):
    print('Possible duplicates page')
    guest = Client()
    guest.request('topics')
    check('authors/distinct' not in guest.request('authors/duplicates'), 'the guest cannot see it')
    check('authors/duplicates' in admin.request('topics'), 'editors have a menu link')
    page = admin.request('authors/duplicates')
    check(all('authors/merge/%s/duplicates' % p in page for p in ('2/10', '2/6', '1/4', '1/7', '1/13')),
          'it lists the duplicates of the seed, keeping the most complete name by default')

    admin.request('authors/distinct', [('author_a', '13'), ('author_b', '1')])
    check('authors/merge/1/13/' not in admin.request('authors/duplicates')
          and re.findall(r'authors/merge/1/(\d+)', admin.request('authors/show/1')) == ['4', '7'],
          '"not the same person" stops proposing a pair')

    # Merges keep author 2, which the browser test uses
    export = 'export/byauthor/%d/1/aigaion_pubs_for_joomlawrapper_images.css/none/mapir_formatted_list/type/none'
    entries = lambda page: re.findall(r'<li class=.aigaion_publine.*?</li>', page, re.S)
    form = Form(admin.request('authors/merge/10/6/duplicates'), 'authors/mergecommit')
    before = entries(guest.request(export % 10))
    page = admin.request('authors/mergecommit', form.fields)
    check("Possible duplicate authors</div>" in page, 'merging from the page returns to it')
    check(value('SELECT COUNT(*) FROM author WHERE author_id = 6') == '0'
          and value('SELECT new_id FROM authorredirect WHERE old_id = 6') == '10', 'a merge records the old id')
    check(admin.url('authors/show/6') == 'authors/show/10/year/0', 'the page of a merged author redirects')
    merged = entries(guest.request(export % 6))
    check(merged == entries(guest.request(export % 10)) and len(merged) == len(before) + 1,
          'so does its embedded list, with the merged publications')

    admin.request('authors/distinct', [('author_a', '10'), ('author_b', '17')])
    admin.request('authors/mergecommit', Form(admin.request('authors/merge/2/10'), 'authors/mergecommit').fields)
    check(sql('SELECT old_id, new_id FROM authorredirect WHERE old_id IN (6, 10) ORDER BY old_id') == [['6', '2'], ['10', '2']]
          and admin.url('authors/show/6') == 'authors/show/2/year/0', 'merging the target again moves its old ids too')
    check(sql('SELECT author_a, author_b FROM authordistinct WHERE 2 IN (author_a, author_b) OR 10 IN (author_a, author_b)')
          == [['2', '17']], 'and the people it was marked different from')

    pubs = value('SELECT COUNT(*) FROM publicationauthorlink WHERE author_id = 1')
    form = Form(admin.request('authors/merge/1/4'), 'authors/mergecommit')
    form.set('simauthor_id', '1')
    admin.request('authors/mergecommit', form.fields)
    check(value('SELECT COUNT(*) FROM publicationauthorlink WHERE author_id = 1') == pubs != '0'
          and 'authors/mergecommit' not in admin.request('authors/merge/1/1'), 'an author cannot be merged with itself')


def test_merge_publications(admin):
    print('Merging duplicate publications')
    fixtures = 'http://localhost/aigaion2/tests/fixtures/'  # as the web server sees them
    guest = Client()
    guest.request('topics')

    def add(fields):
        form = publication_form(admin)
        for name, v in fields:
            form.set(name, v)
        page = admin.request('publications/commit', form.fields)
        if 'may already be in the database' in page:
            admin.request('publications/commit', Form(page, 'publications/commit').fields)
        return value("SELECT pub_id FROM publication WHERE bibtex_id = '%s'" % dict(fields)['bibtex_id'])

    # A preprint whose title changed when it was accepted, with its topics, keywords, note, attachment and bookmark
    kept = add([('pub_type', 'Article'), ('title', 'Hierarchical visual SLAM for tomato localization in greenhouses'),
                ('year', '2025'), ('journal', 'Test Journal'), ('doi', '10.9999/functest.merge'),
                ('bibtex_id', 'functestmerge2025'), ('pubform_authors', '1,2')])
    pre = add([('pub_type', 'Unpublished'),
               ('title', 'Tomato localization in greenhouses with hierarchical visual SLAM and active view planning'),
               ('year', '2024'), ('note', 'arXiv preprint 2401.99999'), ('abstract', 'The abstract of the preprint.'),
               ('url', 'https://arxiv.org/abs/2401.99999'), ('bibtex_id', 'functestmerge2024'), ('pubform_authors', '1')])
    topic = value('SELECT MIN(topic_id) FROM topics WHERE topic_id > 1')
    keyword = value('SELECT MIN(keyword_id) FROM keywords')
    sql('INSERT IGNORE INTO topicpublicationlink (topic_id, pub_id) VALUES (%s, %s)' % (topic, pre))
    sql('INSERT INTO publicationkeywordlink (pub_id, keyword_id) VALUES (%s, %s)' % (pre, keyword))
    sql("INSERT INTO notes (pub_id, user_id, rights, text, read_access_level, edit_access_level, group_id,"
        " derived_read_access_level, derived_edit_access_level)"
        " VALUES (%s, 1, 'public', 'A note of the preprint', 'intern', 'intern', 0, 'intern', 'intern')" % pre)
    sql('INSERT INTO userbookmarklists (user_id, pub_id) VALUES (1, %s)' % pre)
    admin.request('attachments/commit', [('formname', 'attachment'), ('action', 'add'), ('pub_id', pre), ('isremote', '1'),
                                         ('ismain', ''), ('user_id', '1'), ('location', fixtures + 'thumbnail.pdf'),
                                         ('name', 'preprint.pdf'), ('note', '')])

    check('publications/distinct' not in guest.request('publications/duplicates'), 'the guest cannot see the duplicates')
    check('publications/duplicates' in admin.request('topics'), 'editors have a menu link')
    page = admin.request('publications/duplicates')
    check('publications/merge/%s/%s/duplicates' % (kept, pre) in page,
          'a preprint and its published version are proposed, keeping the published one')
    dup = value("SELECT pub_id FROM publication WHERE bibtex_id = 'functestdup2024'")
    check(re.search(r'publications/merge/(1/%s|%s/1)/duplicates' % (dup, dup), page) is not None, 'and similar titles')
    admin.request('publications/distinct', [('pub_a', dup), ('pub_b', '1')])
    check(re.search(r'publications/merge/(1/%s|%s/1)/' % (dup, dup), admin.request('publications/duplicates')) is None,
          '"not the same publication" stops proposing a pair')

    form = Form(admin.request('publications/merge/%s/%s/duplicates' % (kept, pre)), 'publications/mergecommit')
    check(form.get('choice_abstract') == 'other' and form.get('choice_url') == 'other' and form.get('choice_note') == 'keep'
          and form.get('choice_pub_type') == 'keep' and form.get('choice_year') == 'keep' and form.get('choice_authors') == 'keep',
          'the form proposes what the kept one lacks, but not the note of the preprint')
    page = admin.request('publications/mergecommit', form.fields)
    check('Possible duplicate publications</div>' in page and 'was merged into' in page, 'merging from the page returns to it')
    check(value('SELECT COUNT(*) FROM publication WHERE pub_id = %s' % pre) == '0', 'the merged publication is deleted')
    check(sql('SELECT abstract, url, note, pub_type, year, doi FROM publication WHERE pub_id = %s' % kept)
          == [['The abstract of the preprint.', 'https://arxiv.org/abs/2401.99999', '', 'Article', '2025', '10.9999/functest.merge']],
          'the kept one takes the values chosen')
    moved = ['SELECT COUNT(*) FROM topicpublicationlink WHERE pub_id = %s AND topic_id = %s' % (kept, topic),
             'SELECT COUNT(*) FROM publicationkeywordlink WHERE pub_id = %s AND keyword_id = %s' % (kept, keyword),
             'SELECT COUNT(*) FROM notes WHERE pub_id = %s' % kept, 'SELECT COUNT(*) FROM attachments WHERE pub_id = %s' % kept,
             'SELECT COUNT(*) FROM userbookmarklists WHERE pub_id = %s' % kept]
    check([value(q) for q in moved] == ['1'] * 5, 'its topics, keywords, notes, attachments and bookmarks move')
    check(sql("SELECT author_id FROM publicationauthorlink WHERE pub_id IN (%s, %s) ORDER BY pub_id, `rank`" % (kept, pre))
          == [['1'], ['2']], 'the authors are those chosen')
    check(value('SELECT new_id FROM publicationredirect WHERE old_id = %s' % pre) == kept, 'the old id is recorded')
    check('Hierarchical visual SLAM for tomato' in admin.request('publications/show/%s' % pre),
          'the page of the merged publication shows the kept one')
    page = admin.request('export/byid/%s/1/aigaion_pubs_for_joomlawrapper_images.css/mapir_formatted_image_list' % pre)
    check('Hierarchical visual SLAM for tomato' in page and 'export/thumbnail/%s/' % kept in page,
          'so does its embedded entry, with the image made from the attachment of the merged one')
    check('publications/merge/%s/%s' % (kept, pre) not in admin.request('publications/duplicates'), 'the pair is gone')

    check('publications/mergewith/%s' % kept in admin.request('publications/show/%s' % kept), 'each publication links to a merge')
    page = admin.request('publications/mergewith/%s' % kept, [('other', ROOT + 'publications/show/1')])
    check(Form(page, 'publications/mergecommit').get('other_id') == '1', 'with any other one, by the address of its page')
    check('publications/mergecommit' not in admin.request('publications/merge/%s/%s' % (kept, kept)),
          'a publication cannot be merged with itself')
    guest.request('publications/mergecommit', [('keep_id', kept), ('other_id', '1')])
    check(value('SELECT COUNT(*) FROM publication WHERE pub_id = 1') == '1', 'the guest cannot merge')


def logged_in_as(client):
    """The login name shown in the user menu of the header, or None for the anonymous guest."""
    m = re.search(r'<summary class="button user_button"[^>]*>([^<]*)</summary>', client.request('topics'))
    return m.group(1) if m else None


def with_cookie(template, name, value, path=None):
    """A new client that holds only a copy of `template` renamed to `name`."""
    client = Client.__new__(Client)
    client.jar = http.cookiejar.CookieJar()
    client.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(client.jar))
    cookie = copy.copy(template)
    cookie.name, cookie.value = name, value
    if path:
        cookie.path = path
    client.jar.set_cookie(cookie)
    return client


def test_logins():
    print('Passwords and remembered logins')
    check(value("SELECT password FROM users WHERE login = 'admin'").startswith('$2y$'),
          'the old MD5 hash of a password is replaced at login')
    check(logged_in_as(Client('admin', 'admin')) == 'admin', 'the password works after that')
    check(logged_in_as(Client('admin', 'wrong')) is None, 'a wrong password is refused')

    client = Client()
    client.request('login/dologin', [('loginName', 'admin'), ('loginPass', 'admin'), ('remember', 'remember')])
    cookies = {c.name: c for c in client.jar}
    remember = next((c for n, c in cookies.items() if n.endswith('_remember')), None)
    check(remember is not None and remember.has_nonstandard_attr('HttpOnly') and remember.path == '/aigaion2/'
          and remember.get_nonstandard_attr('SameSite') == 'Lax', 'remember me sets a cookie for this site, hidden from scripts')
    check(all(c.has_nonstandard_attr('HttpOnly') and c.get_nonstandard_attr('SameSite') == 'Lax'
              for n, c in cookies.items() if not n.endswith('_remember')), 'so is the session cookie')
    check('admin' not in remember.value and '$2y$' not in remember.value, 'the cookie holds no name or password hash')
    check(logged_in_as(with_cookie(remember, remember.name, remember.value)) == 'admin',
          'a new browser session with the cookie is logged in')
    forged = remember.value[:-1] + ('1' if remember.value.endswith('0') else '0')
    check(logged_in_as(with_cookie(remember, remember.name, forged)) is None, 'a forged cookie is not')
    old_style = with_cookie(remember, 'loginname', 'admin', '/')
    old_style.jar.set_cookie(copy.copy(next(iter(with_cookie(remember, 'password',
                                                             value("SELECT MD5('admin')"), '/').jar))))
    check(logged_in_as(old_style) is None, 'nor are the cookies of older versions, which held the password hash')
    client.request('login/dologout')
    check(not any(c.name.endswith('_remember') for c in client.jar), 'logging out removes the cookie')


def test_login_throttle():
    print('Repeated failed logins')
    for _ in range(4):
        Client('admin', 'wrong')
    check(logged_in_as(Client('admin', 'admin')) == 'admin', 'four failures do not block the account')
    for _ in range(4):
        Client('admin', 'wrong')
    check(logged_in_as(Client('admin', 'admin')) == 'admin', 'a successful login starts the count again')
    for _ in range(5):
        Client('admin', 'wrong')
    client = Client()
    page = client.request('login/dologin', [('loginName', 'admin'), ('loginPass', 'admin')])
    check(logged_in_as(client) is None and 'Too many failed logins' in page,
          'after five failures even the right password is refused for a while, with a message')
    sql('DELETE FROM loginattempts')
    check(logged_in_as(Client('admin', 'admin')) == 'admin', 'the login works again once that time has passed')


def test_limits():
    print('Files that are not part of the site, and limits for visitors')
    base = ROOT[:-len('index.php/')]

    def status(path):
        try:
            return urllib.request.urlopen(base + path).status
        except urllib.error.HTTPError as e:
            return e.code
    check([status(p) for p in ('tests/run_unit.php', 'dev/compose.yaml', 'docs/modernization-plan.md', 'sample_index.php')]
          == [404, 404, 404, 404], 'tests, development files and documents are not served')
    check(status('export_css/') == 403 and status('tests/fixtures/thumbnail.png') == 200, 'nor folder listings; test images are')
    guest = Client()
    guest.request('topics')
    page = guest.request('search/quicksearch', [('formname', 'simplesearch'), ('searchstring', 'Robots (field [sensor * \\')])
    check('Database Error' not in page and 'A PHP Error' not in page, 'symbols in a search are searched as they are')
    page = guest.request('search/quicksearch', [('formname', 'simplesearch'), ('searchstring', ' '.join(['word%d' % i for i in range(3000)]))])
    check('Database Error' not in page and 'A PHP Error' not in page, 'a very long search is cut')


def test_page_cache(admin):
    print('Cache of the pages that guests see')
    guest = Client()
    guest.request('topics')

    def fetch(client, path, fields=None):
        data = urllib.parse.urlencode(fields).encode() if fields else None
        with client.opener.open(urllib.request.Request(ROOT + path, data), timeout=60) as response:
            return response.read().decode('utf-8', 'replace'), response.headers.get('X-Aigaion-Cache'), response.headers.get('Content-Type')

    embed = 'export/byauthor/1/1/aigaion_pubs_for_joomlawrapper_images.css/none/mapir_formatted_image_list/type/none'
    first, hit1, _ = fetch(guest, embed)
    second, hit2, ctype = fetch(guest, embed)
    check(hit1 is None and hit2 == 'hit' and first == second and ctype.startswith('text/html'),
          'an embedded list is stored the first time and served from the cache afterwards')
    other = Client()
    other.request('topics')
    check(fetch(other, embed)[1] == 'hit', 'for every visitor')
    check(fetch(admin, embed)[1] is None, 'but not for users who log in')
    group = fetch(guest, 'researchgroups/show/1')
    check(group[1] is None and fetch(guest, 'researchgroups/show/1')[1] == 'hit', 'group pages too')
    search = [('formname', 'simplesearch'), ('searchstring', 'control')]
    found = fetch(guest, 'search/quicksearch', search)
    again = fetch(guest, 'search/quicksearch', search)
    check(found[1] is None and again[1] == 'hit' and again[0] == found[0], 'searches too')
    check(fetch(guest, 'search/quicksearch', [('formname', 'simplesearch'), ('searchstring', 'model')])[1] is None,
          'each search its own')
    lists = ['authors', 'publications', 'publications/showlist/title', 'topics/all']
    first = [fetch(guest, path) for path in lists]
    again = [fetch(guest, path) for path in lists]
    check([h for _, h, _ in again] == ['hit'] * len(lists) and [p for p, _, _ in again] == [p for p, _, _ in first],
          'the lists of all authors, publications and topics too')
    check('Ortega' in first[0][0] and 'Large-Scale Mapping' in first[1][0], 'with their entries')
    links = sql('SELECT * FROM usertopiclink ORDER BY user_id, topic_id')
    guest.request('topics/collapse/2/0')
    guest.request('topics/collapse/2/1')
    check(sql('SELECT * FROM usertopiclink ORDER BY user_id, topic_id') == links and fetch(guest, 'topics/all')[1] == 'hit',
          'opening a topic of the tree changes nothing for the other guests')

    note = value('SELECT note FROM publication WHERE pub_id = 1')
    form = publication_form(admin, 1)
    form.set('note', 'changed after caching')
    admin.request('publications/commit', form.fields)
    page, hit, _ = fetch(guest, embed)
    check(hit is None and 'changed after caching' in page, 'a change of the data shows at once')
    form = publication_form(admin, 1)
    form.set('note', note)
    admin.request('publications/commit', form.fields)
    check('changed after caching' not in fetch(guest, embed)[0], 'and so does undoing it')
    check(fetch(guest, 'researchgroups/show/1')[1] is None, 'on every page')


def test_home(admin):
    print('Start page')
    guest = Client()
    page = guest.request('topics')
    tiles = re.findall(r"class='home_tile' href='[^']*index\.php/([^']+)'><span class='home_tile_number'>(\d+)<", page)
    count = sql("SELECT COUNT(*) FROM publication")[0][0]
    check(dict(tiles).get('publications') == count and len(tiles) == 5, 'figures that open the lists: %s' % tiles)
    admin_page = admin.request('topics')
    latest = re.findall(r"publications/show/(\d+)", admin_page.split("class='home_latest'")[1].split('</ul>')[0])
    expected = [r[0] for r in sql("SELECT pub_id FROM publication WHERE pub_type NOT IN ('Mastersthesis', 'Phdthesis', "
                                  "'Unpublished') "
                                  "ORDER BY actualyear DESC, pub_id DESC LIMIT 5")]
    check(latest == expected, 'the latest publications, without theses and preprints: %s' % latest)
    check('publications/add' not in page.split("class='home_links'")[1].split('</div>')[0],
          'no editing links for guests')
    check('publications/add' in admin_page.split("class='home_links'")[1].split('</div>')[0],
          'editing links for editors')


def test_embeds_without_session():
    print('Embedded lists for visitors without a session')

    class NoRedirect(urllib.request.HTTPRedirectHandler):
        def redirect_request(self, *args):
            return None
    bare = urllib.request.build_opener(NoRedirect)  # no cookies, as a frame of another site or a bot
    guest = Client()
    guest.request('topics')
    for path in ('export/byauthor/1/1/aigaion_pubs_for_joomlawrapper_images.css/none/mapir_formatted_image_list/type/none',
                 'export/bytopic_tabbed/1/1/aigaion_pubs_for_joomlawrapper_images.css/none/type/none',
                 'export/summary/author/1/all/none/default'):
        with bare.open(ROOT + path, timeout=60) as response:
            page = response.read().decode('utf-8', 'replace')
            cookies = response.headers.get_all('Set-Cookie') or []
            status = response.status
        check(status == 200 and not cookies and page == guest.request(path),
              'served at once, with no cookie, as to a guest with a session: ' + path.split('/')[1])
    try:
        bare.open(ROOT + 'topics', timeout=60)
        status = 200
    except urllib.error.HTTPError as e:
        status = e.code
    check(status in (301, 302, 303), 'the other pages keep the login of the guest')


def test_cross_site_posts(admin):
    print('Form posts from other sites')
    form = publication_form(admin, 2)
    form.set('title', 'Changed from another site')
    title = 'SELECT title FROM publication WHERE pub_id = 2'
    before = value(title)
    for headers in ({'Origin': 'https://evil.example.com'}, {'Sec-Fetch-Site': 'cross-site'},
                    {'Referer': 'https://evil.example.com/page.html'}):
        try:
            admin.request('publications/commit', form.fields, headers)
            status = 200
        except urllib.error.HTTPError as e:
            status = e.code
        check(status == 403 and value(title) == before, 'a post with %s from another site is refused' % list(headers)[0])
    try:
        Client().request('login/dologin', [('loginName', 'admin'), ('loginPass', 'admin')],
                         {'Origin': 'https://evil.example.com'})
        status = 200
    except urllib.error.HTTPError as e:
        status = e.code
    check(status == 403, 'so is a login form posted from another site')
    admin.request('publications/commit', form.fields, {'Origin': ROOT.split('/aigaion2/')[0]})
    check(value(title) == 'Changed from another site', 'a post from the site itself goes through')

    count = value('SELECT COUNT(*) FROM publication')
    for path in ('publications/delete/15/commit', 'publications/DELETE/15/commit'):
        try:
            admin.request(path, headers={'Sec-Fetch-Site': 'cross-site'})
        except urllib.error.HTTPError:
            pass
    check(value('SELECT COUNT(*) FROM publication') == count, 'a delete link followed from another site is refused')
    admin.request('publications/delete/15/commit', headers={'Sec-Fetch-Site': 'same-origin'})
    check(value('SELECT COUNT(*) FROM publication') == str(int(count) - 1), 'the same link within the site works')


def test_pagination():
    print('Paging a publication list')
    sql("UPDATE users SET liststyle = 5 WHERE login = 'admin'")
    try:
        admin = Client('admin', 'admin')  # preferences are read at login
        expected = {r[0] for r in sql('SELECT pub_id FROM topicpublicationlink WHERE topic_id = 1')}
        pages = []
        for page in range(0, (len(expected) + 4) // 5):
            body = admin.request('publications/showlist/year/%d' % page)  # the list of all publications
            pages.append(set(re.findall(r'publications/show/(\d+)', body)))
        check(all(len(p) <= 5 for p in pages), 'each page shows at most 5 publications')
        check(sum(len(p) for p in pages) == len(expected) and set().union(*pages) == expected,
              'the pages show every publication of the topic once')
        body = admin.request('publications/showlist/year/all')
        check(set(re.findall(r'publications/show/(\d+)', body)) == expected, 'the page "all" shows the whole list')
        first = admin.request('publications/showlist/year/0')
        check("data-all='" + ROOT + "publications/showlist/year/all'" in first,
              'the filter bar of a page goes to the whole list')
    finally:
        sql("UPDATE users SET liststyle = 50 WHERE login = 'admin'")


def test_thesis_note(admin):
    print('Supervisors of a thesis in the lists')
    sql("UPDATE publication SET note = 'Supervisors: Ada Lovelace' WHERE pub_id = 12")
    try:
        body = admin.request('publications/showlist/year')
        row = re.search(r"id='publicationsummary12'.*?</table>", body, re.S)
        check(row is not None and 'Supervisors: Ada Lovelace' in row.group(0),
              'the note of a thesis (its supervisors) is in its row, where the filter finds it')
    finally:
        sql("UPDATE publication SET note = '' WHERE pub_id = 12")


def test_custom_html(admin):
    print('HTML of this install (custom/)')
    folder = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'custom')
    if os.path.exists(folder):
        print('  skipped: the checkout has its own custom/')
        return
    guest = Client()
    guest.request('authors')  # cached for guests
    os.mkdir(folder)
    try:
        for name in ('head', 'footer'):
            with open(os.path.join(folder, name + '.html'), 'w') as fh:
                fh.write('<!-- custom %s marker -->\n' % name)
        check('custom footer marker' in guest.request('authors'), 'the pages cached before get it too')
        page = admin.request('topics')
        check(page.index('custom head marker') < page.index('</head>') and
              page.index('custom footer marker') < page.index('</body>') and
              page.index('custom footer marker') > page.index('main_holder'),
              'the pages of the app get custom/head.html and custom/footer.html')
        check('custom footer marker' not in admin.request('export/byid/1/1/none/mapir_formatted_list'),
              'the export views, embedded by other sites, do not')
        check(admin.status('../custom/footer.html') == 404, 'and the folder is not served')
    finally:
        for name in ('head', 'footer'):
            os.remove(os.path.join(folder, name + '.html'))
        os.rmdir(folder)


def test_languages(admin):
    print('Languages of the interface')
    try:
        page = admin.request('language/set/de/topics')
        check('Alle Publikationen' in page and 'A PHP Error' not in page, 'German translates the menu')
        page = admin.request('language/choose')
        check('A PHP Error' not in page and 'Sprache' in page, 'and the page to choose one works')
        check('Español' in page and 'Norsk' not in page, 'it offers Spanish, not languages without a translation')
        page = admin.request('language/set/es/topics')
        check('Todas las publicaciones' in page and '<html lang="es">' in page, 'Spanish translates the menu')
    finally:
        page = admin.request('language/set/en/topics')
    check('All Publications' in page, 'back to English')


def test_admin_link():
    print('The administrator in the welcome of guests')
    page = Client().request('topics')  # the first page of a guest session welcomes them
    check('you might ask Admin for a login account' in page and 'subject=' not in page,
          'the name, not linked while the address of the site configuration is not a valid one')
    sql("UPDATE config SET value = 'admin@example.org' WHERE setting = 'CFG_ADMINMAIL'")
    try:
        page = Client().request('topics')
        check("you might ask <a href='mailto:admin@example.org?subject=Access%20account%20for%20A%20Web%20Based%20"
              "Annotated%20Bibliography%20Aigaion%20database'>Admin</a> for a login account" in page,
              'and linked to it, with a subject, once it is one')
    finally:
        sql("UPDATE config SET value = 'admin@... (mail server)' WHERE setting = 'CFG_ADMINMAIL'")


def main():
    admin = Client('admin', 'admin')
    test_backup(admin)
    test_edit_publication(admin)
    test_add_publication(admin)
    test_import_with_review(admin)
    test_import_review_names(admin)
    test_prefill(admin)
    test_duplicate_on_save(admin)
    test_field_values(admin)
    test_ranking_for(admin)
    test_thumbnails(admin)
    test_thumbnails_doi(admin)
    test_attachment_upload(admin)
    test_suggest(admin)
    test_rename_keyword(admin)
    test_similar_authors(admin)
    test_author_profile(admin)
    test_import_openalex(admin)
    test_projects(admin)
    test_research_groups(admin)
    test_list_export(admin)
    test_merge_authors(admin)
    test_guest_rights(admin)
    test_logins()
    test_login_throttle()
    test_cross_site_posts(admin)
    test_limits()
    test_page_cache(admin)
    test_embeds_without_session()
    test_home(admin)
    test_pagination()
    test_thesis_note(admin)
    test_custom_html(admin)
    test_admin_link()
    test_languages(admin)
    test_duplicates(admin)
    test_merge_publications(admin)
    print('functional: %d failures' % len(failures))
    return 1 if failures else 0


if __name__ == '__main__':
    sys.exit(main())
