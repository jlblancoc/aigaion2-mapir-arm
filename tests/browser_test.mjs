// Browser test of the author picker of the publication edit form, in the local
// stack: headless Chrome driven through the DevTools protocol, so it needs only
// Node 22 or later and Chrome. It changes the database, like tests/functional.py.
//
// Usage: node tests/browser_test.mjs   (CHROME=/path/to/chrome to choose the browser)
import { spawn, execFileSync } from 'node:child_process';
import { mkdtempSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = `http://localhost:${process.env.AIGAION_DEV_PORT || 8088}/aigaion2/index.php/`;
const COMPOSE = ['compose', '-f', join(dirname(fileURLToPath(import.meta.url)), '..', 'dev', 'compose.yaml')];
const failures = [];

function check(condition, what) {
  console.log((condition ? '  ok   ' : '  FAIL ') + what);
  if (!condition) {
    failures.push(what);
  }
}

function sql(query) {
  return execFileSync('docker', [...COMPOSE, 'exec', '-T', 'db', 'mysql', '-uaigaion', '-paigaion', '-N', '-B', '--default-character-set=utf8mb4',
    'aigaion', '-e', query], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim();
}

async function startChrome() {
  const profile = mkdtempSync(join(tmpdir(), 'aigaion-chrome-'));
  const chrome = spawn(process.env.CHROME || 'google-chrome', ['--headless=new', '--remote-debugging-port=0',
    `--user-data-dir=${profile}`, '--no-first-run', '--no-default-browser-check', 'about:blank'],
    { stdio: ['ignore', 'ignore', 'pipe'] });
  const browserUrl = await new Promise((resolve, reject) => {
    let err = '';
    chrome.stderr.on('data', (d) => {
      err += d;
      const m = err.match(/DevTools listening on (ws:\S+)/);
      if (m) {
        resolve(m[1]);
      }
    });
    chrome.on('exit', () => reject(new Error('Chrome exited: ' + err)));
  });
  const pages = await (await fetch(`http://${new URL(browserUrl).host}/json/list`)).json();
  const page = pages.find((p) => p.type === 'page');
  const stop = async () => {
    // Ask Chrome to quit, so that its helper processes stop writing to the profile too
    const exited = new Promise((resolve) => chrome.once('exit', resolve));
    const ws = new WebSocket(browserUrl);
    ws.onopen = () => ws.send(JSON.stringify({ id: 1, method: 'Browser.close' }));
    const timer = setTimeout(() => chrome.kill(), 5000);
    await exited;
    clearTimeout(timer);
    try {
      // Chrome's helper processes may still write to the profile for a moment
      rmSync(profile, { recursive: true, force: true, maxRetries: 20, retryDelay: 250 });
    } catch (e) {
      console.log(`  (could not remove ${profile}: ${e.code})`);
    }
  };
  return { url: page.webSocketDebuggerUrl, stop };
}

class Page {
  constructor(url) {
    this.ws = new WebSocket(url);
    this.next = 1;
    this.pending = new Map();
    this.waiters = [];
    this.ws.onmessage = (event) => this.receive(JSON.parse(event.data));
  }

  async open() {
    await new Promise((resolve) => { this.ws.onopen = resolve; });
    await this.send('Page.enable');
    await this.send('Runtime.enable');
  }

  receive(msg) {
    if (msg.id && this.pending.has(msg.id)) {
      const { resolve, reject } = this.pending.get(msg.id);
      this.pending.delete(msg.id);
      if (msg.error) {
        reject(new Error(msg.error.message));
      } else {
        resolve(msg.result);
      }
      return;
    }
    if (msg.method === 'Runtime.exceptionThrown') {
      check(false, 'no JavaScript error: ' + msg.params.exceptionDetails.exception?.description);
    } else if (msg.method === 'Page.javascriptDialogOpening') {
      check(false, 'no dialog: ' + msg.params.message);
      this.send('Page.handleJavaScriptDialog', { accept: true });
    }
    this.waiters = this.waiters.filter((w) => !(w.method === msg.method && (w.resolve(msg.params), true)));
  }

  send(method, params = {}) {
    const id = this.next++;
    this.ws.send(JSON.stringify({ id, method, params }));
    return new Promise((resolve, reject) => this.pending.set(id, { resolve, reject }));
  }

  event(method) {
    return new Promise((resolve) => this.waiters.push({ method, resolve }));
  }

  async goto(path) {
    const loaded = this.event('Page.loadEventFired');
    await this.send('Page.navigate', { url: ROOT + path });
    await loaded;
  }

  async eval(expression) {
    const r = await this.send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) {
      throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
    }
    return r.result.value;
  }

  // Runs an expression that makes the page load another one, and waits for it
  async submit(expression) {
    const loaded = this.event('Page.loadEventFired');
    await this.eval(expression);
    await loaded;
  }

  async waitFor(expression, what) {
    for (let i = 0; i < 50; i++) {
      if (await this.eval(expression)) {
        return true;
      }
      await new Promise((r) => setTimeout(r, 100));
    }
    check(false, 'timed out waiting for ' + what);
    return false;
  }

  // Types into a field key by key, as the picker filters on keyup
  async type(id, text) {
    await this.eval(`(e => { e.focus(); e.value = ''; })(document.getElementById(${JSON.stringify(id)}))`);
    for (const ch of text) {
      await this.send('Input.dispatchKeyEvent', { type: 'keyDown', text: ch, key: ch });
      await this.send('Input.dispatchKeyEvent', { type: 'keyUp', key: ch });
    }
  }
}

const SELECTED = `Array.from(document.getElementById('selectedauthors').options).map(o => [o.value, o.text])`;
const RESULTS = `Array.from(document.getElementById('authorinputselect').options).map(o => o.text)`;
// The picker's own buttons: "<< add" next to the author list, and "Create as new name"
const CLICK_ADD = `document.querySelector("a[onclick*='AddAuthor()']").click()`;
const CLICK_CREATE = `document.querySelector("#addnewauthorbutton a").click()`;
// The panel that "Create as new name" opens, to check the name parts and similar authors
const PANEL_SHOWN = `document.getElementById('newauthorpanel').style.display != 'none'`;
const PANEL = `[document.getElementById('newauthorfirst').value, document.getElementById('newauthorlast').value,
  Array.from(document.querySelectorAll('#newauthorsimilar div')).map(d => d.textContent),
  document.getElementById('newauthorcreate').textContent]`;
const LAST_RESULT = `(s => s.selectedIndex >= 0 ? s.options[s.selectedIndex].text : '')(document.getElementById('authorinputselect'))`;

// Types a name, clicks "Create as new name" and waits for the panel, or for a direct selection
async function startCreate(page, name, panel = true) {
  await page.type('authorinputtext', name);
  await page.eval(CLICK_CREATE);
  return page.waitFor(panel ? PANEL_SHOWN : `document.getElementById('authorinputselect').selectedIndex >= 0`,
    panel ? 'the new author panel' : 'the existing name');
}

async function pickFirstResult(page, search) {
  await page.type('authorinputtext', search);
  await page.eval(`document.getElementById('authorinputselect').selectedIndex = 0`);
  await page.eval(CLICK_ADD);
}

async function main() {
  const chrome = await startChrome();
  const page = new Page(chrome.url);
  try {
    await page.open();
    await page.goto('login');
    await page.submit(`(f => { f.loginName.value = 'admin'; f.loginPass.value = 'admin'; f.submit(); })
                       (document.querySelector("form[action$='login/dologin']"))`);
    console.log('Author picker of the publication edit form');
    await page.goto('publications/edit/1');
    const before = await page.eval(SELECTED);
    check(before.map((o) => o[0]).join() === '1,2,3', 'the form lists the current authors');

    await page.type('authorinputtext', 'núñez');
    let results = await page.eval(RESULTS);
    check(results.length > 0 && results.every((r) => r.startsWith('Núñez')), 'the search ignores accents');
    await page.type('authorinputtext', 'del campo');
    check((await page.eval(RESULTS)).some((r) => r.startsWith('Núñez del Campo, Pilar')),
      'it finds second surnames and particles');
    await page.type('authorinputtext', 'javier herrera');
    results = await page.eval(RESULTS);
    check(results.length === 2 && /^Herrera, Javier \[\d+ pubs, \d{4}-\d{4}\]$/.test(results[0])
      && results[1].startsWith('Herrera, J. ['), 'a full first name also finds its initial, best match first');
    check((await page.eval(`document.getElementById('authorinputselect').options[0].title`)).startsWith('Frequent coauthors: '),
      'each match tells its frequent coauthors');
    await page.type('authorinputtext', 'Herrera, J. A.');
    check((await page.eval(RESULTS)).length === 2, 'an initial that no name has does not hide the others');

    await page.type('authorinputtext', 'Zed, Newton');
    check((await page.eval(RESULTS)).length === 0, 'an unknown name has no matches');
    await startCreate(page, 'Zed, Newton');
    check(JSON.stringify(await page.eval(PANEL)) === JSON.stringify(['Newton', 'Zed', [], 'create']),
      'creating a name shows its parts to check');
    await page.eval(`document.getElementById('newauthorcreate').click()`);
    await page.waitFor(`document.getElementById('authorinputselect').selectedIndex >= 0`, 'the created name');
    await page.eval(CLICK_ADD);
    const newId = sql("SELECT author_id FROM author WHERE surname = 'Zed'");
    check(/^\d+$/.test(newId), 'Create as new name stores the author');

    await pickFirstResult(page, 'kowal');
    await page.type('authorinputtext', 'zed');
    check((await page.eval(RESULTS)).join() === 'Zed, Newton', 'the created name is found by a later search');
    await startCreate(page, 'Kowalski, Jan', false);
    await page.eval(CLICK_ADD);
    const selected = await page.eval(SELECTED);
    check(JSON.stringify(selected.slice(3)) === JSON.stringify([[newId, 'Zed, Newton'], ['11', 'Kowalski, Jan']]),
      'after creating a name, picking another author adds that author, once');
    check(sql("SELECT COUNT(*) FROM author WHERE surname = 'Kowalski'") === '1', 'an existing name is not created again');

    await startCreate(page, 'Laura Gómez Sánchez');
    check(JSON.stringify((await page.eval(PANEL)).slice(0, 2)) === JSON.stringify(['Laura', 'Gómez Sánchez']),
      'a name typed as "First Last" is split before two surnames');
    await page.eval(`document.getElementById('newauthorcreate').click()`);
    await page.waitFor(`document.getElementById('authorinputselect').selectedIndex >= 0`, 'the created name');
    check(sql("SELECT COUNT(*) FROM author WHERE firstname = 'Laura' AND surname = 'Gómez Sánchez'") === '1',
      'and stored with that split');

    const authors = sql('SELECT COUNT(*) FROM author');
    await startCreate(page, 'Ana María Ruiz Moreno', false);
    check(await page.eval(LAST_RESULT) === 'Ruiz Moreno, Ana María' && sql('SELECT COUNT(*) FROM author') === authors,
      'a known name typed as "First Last" picks that author');

    await startCreate(page, 'Herrera, J. A.');
    const panel = await page.eval(PANEL);
    check(panel[2].length === 2 && panel[2][0].startsWith('Herrera, J') && panel[2][1].startsWith('Herrera, J')
      && panel[2].every((line) => /\[\d+ pubs?, \d{4}(-\d{4})?\] \[use this one\]$/.test(line)) && panel[3] === 'create anyway',
      'a name like known authors lists them, with their publications, before creating it');
    await page.eval(`Array.from(document.querySelectorAll('#newauthorsimilar a')).find(a => a.parentNode.textContent.startsWith('Herrera, Javier')).click()`);
    check(await page.eval(LAST_RESULT) === 'Herrera, Javier' && sql('SELECT COUNT(*) FROM author') === authors
      && !(await page.eval(PANEL_SHOWN)), 'and one of them can be used instead');

    await page.submit(`submitPublicationForm('publication_1_edit')`);
    check(sql('SELECT GROUP_CONCAT(author_id ORDER BY `rank`) FROM publicationauthorlink WHERE pub_id = 1 AND is_editor = "N"')
      === `1,2,3,${newId},11`, 'saving stores the authors in that order');

    console.log('Prefilled form with new names');
    await page.goto('publications/add');
    const bibtex = '@article{browsertest2025, title={Browser Prefill}, journal={J}, year={2025}, author={T. Ortega-Vidal and Nora Newname}}';
    await page.submit(`(f => { f.startfrom.value = ${JSON.stringify(bibtex)}; f.submit(); })(document.querySelector('form.startfrom'))`);
    // Whether the known author is chosen at first depends on the merges done by tests/functional.py
    check((await page.eval(SELECTED))[1].join() === 'new:Nora||Newname|,Newname, Nora (new)', 'a new name is listed by its parts');
    await page.eval(`document.querySelector("input[name='writerhint_authors_0'][onclick*='(new)']").click()`);
    check((await page.eval(SELECTED))[0].join() === 'new:T.||Ortega-Vidal|,Ortega-Vidal, T. (new)', 'a likely known name can be kept as new');
    await page.eval(`document.querySelector("input[name='writerhint_authors_0'][onclick*='Ortega Vidal, Tom']").click()`);
    check((await page.eval(SELECTED))[0].join() === '2,Ortega Vidal, Tomás', 'choosing a known author replaces the new name');
    await page.eval(`document.getElementById('selectedauthors').selectedIndex = 1`);
    await page.eval(`document.querySelector("a[onclick*='AuthorUp()']").click()`);
    check((await page.eval(SELECTED)).map((o) => o[0]).join() === 'new:Nora||Newname|,2', 'a new name can be moved up');
    await page.submit(`submitPublicationForm('publication_0_edit')`);
    const nora = sql("SELECT author_id FROM author WHERE surname = 'Newname'");
    check(/^\d+$/.test(nora) && sql(`SELECT GROUP_CONCAT(l.author_id ORDER BY l.rank) FROM publicationauthorlink l, publication p
      WHERE p.pub_id = l.pub_id AND p.bibtex_id = 'browsertest2025'`) === `${nora},2`, 'saving creates the new author and keeps the order');

    console.log('Suggestions of the header search');
    await page.goto('topics');
    await page.eval(`document.querySelector('#quicksearch input[name=searchstring]').id = 'qs_input'`);
    await page.type('qs_input', 'solar');
    await page.waitFor(`!document.getElementById('quicksearch_results').hidden`, 'the suggestions');
    const groups = await page.eval(`Array.from(document.querySelectorAll('#quicksearch_results .qs_group')).map(g => g.textContent)`);
    check(groups.join() === 'Publications,Topics', 'matching publications and topics are listed, grouped');
    const first = await page.eval(`document.querySelector('#quicksearch_results a').href`);
    await page.send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'ArrowDown', code: 'ArrowDown', windowsVirtualKeyCode: 40 });
    await page.submit(`document.getElementById('qs_input').dispatchEvent(new KeyboardEvent('keydown', {key: 'Enter', bubbles: true}))`);
    check(await page.eval('location.href') === first, 'the arrow keys and Enter open a suggestion');

    console.log('Embed-link builder of the author page');
    await page.goto('authors/show/2');
    const built = await page.eval(`(() => {
      const box = document.getElementById('embedbuilder');
      box.open = true;
      const set = (name, value) => {
        const f = box.querySelector('[name=' + name + ']');
        if (f.type === 'checkbox') { f.checked = value; } else { f.value = value; }
        f.dispatchEvent(new Event('change', {bubbles: true}));
      };
      const urls = [document.getElementById('embed_url').value];
      set('embed_layout', 'mapir_formatted_list');
      set('embed_order', 'year');
      set('embed_type', 'Article');
      set('embed_years', '20');
      set('embed_links', false);
      urls.push(document.getElementById('embed_url').value, document.getElementById('embed_html').value,
        document.getElementById('embed_open').getAttribute('href'));
      set('embed_layout', 'tabbed');
      urls.push(document.getElementById('embed_url').value);
      return urls;
    })()`);
    const exp = 'http://localhost:8088/aigaion2/index.php/export/';
    check(built[0] === exp + 'byauthor_tabbed/2/1/aigaion_pubs_for_joomlawrapper_images.css/none/mapir_formatted_image_list/50',
      'the default is the tabbed list');
    check(built[1] === exp + 'byauthor/2/0/aigaion_pubs_for_joomlawrapper_images.css/Article/mapir_formatted_list/year/20',
      'every choice goes to its URL segment');
    check(built[2] === '<iframe src="' + built[1] + '" style="width:100%;height:900px;border:0" loading="lazy"></iframe>'
      && built[3] === built[1], 'the HTML code and the open link follow');
    const shown = await page.eval(`fetch(${JSON.stringify(built[1])}).then(r => r.text())`);
    check(shown.includes('Large-Scale Mapping') && !shown.includes('Device for Cleaning'), 'the built URL lists the chosen publications');
    check(built[4] === exp + 'byauthor_tabbed/2/0/aigaion_pubs_for_joomlawrapper_images.css/Article/mapir_formatted_image_list/20/year',
      'in the tabbed list, the order chooses the tab shown first');
    const tabs = await page.eval(`fetch(${JSON.stringify(built[4])}).then(r => r.text())`);
    check(/id="tab-btn-year"\s+class="aigaion-tab-btn active"/.test(tabs) && /id="tab-content-type" class="aigaion-tab-content"/.test(tabs),
      'and the tabbed list opens on that tab');

    console.log('Filter bar of the publication lists');
    await page.goto('publications');
    const all = await page.eval(`document.querySelectorAll('.publication_summary').length`);
    const counted = (expr) => page.eval(`(async () => {
      const f = document.getElementById('listfilter');
      ${expr};
      await new Promise(r => setTimeout(r, 300));
      const rows = Array.from(document.querySelectorAll('.publication_summary')).filter(r => !r.hidden);
      return [rows.length, document.querySelector('.listfilter_count').textContent, location.hash,
        Array.from(document.querySelectorAll('.publication_list > .header.sub, .publication_list > .header')).filter(h => !h.hidden).length,
        rows.map(r => r.dataset.type + r.dataset.year)];
    })()`);
    let r = await counted(`f.elements.q.value = 'nunez solar'; f.elements.q.dispatchEvent(new Event('input'))`);
    check(r[0] === 2 && r[1] === '2 of ' + all + ' publications' && r[2] === '#q=nunez+solar',
      'words match titles and authors, without accents, and go to the address');
    r = await counted(`f.elements.q.value = ''; f.elements.q.dispatchEvent(new Event('input'));
      f.elements.type.value = 'Inproceedings'; f.elements.from.value = '2019'; f.elements.type.dispatchEvent(new Event('change', {bubbles: true}))`);
    check(r[0] > 0 && r[4].every(t => t.startsWith('Inproceedings') && parseInt(t.slice(13), 10) >= 2019),
      'type and years filter the rows');
    check(r[3] === new Set(r[4].map(t => t.slice(13))).size + 1, 'only the year headers with rows stay');
    await page.goto('topics');
    await page.goto('publications/showlist/type#doi=1');
    r = await counted(``);
    check(r[0] > 0 && r[0] < all && r[1].startsWith(r[0] + ' of'), 'the filter is restored from the address');
    check(await page.eval(`document.querySelector('#listfilter [name=order]').value`) === 'type', 'the order is shown');
    const exported = await page.eval(`(() => {
      const form = document.querySelector('form.listexport_form');
      form.addEventListener('submit', (ev) => ev.preventDefault());
      form.dispatchEvent(new Event('submit', { cancelable: true }));
      const shown = Array.from(document.querySelectorAll('.publication_summary')).filter(r => !r.hidden).map(r => r.id.replace(/\\D+/g, ''));
      return [form.elements.pub_ids.value, shown.join(',')];
    })()`);
    check(exported[1] !== '' && exported[0] === exported[1], 'the export menu sends the rows shown by the filter');

    console.log('Charts that follow the filter');
    await page.goto('authors/show/1');
    const chart = `(() => {
      let chips = 0;
      document.querySelectorAll('.yearstats .chip b').forEach(b => { chips += parseInt(b.textContent, 10); });
      const rows = Array.from(document.querySelectorAll('.publication_summary')).filter(r => !r.hidden);
      const hint = document.querySelector('.rankingstats .card_hint');
      return [chips, rows.length, document.querySelectorAll('.yearstats .year_col').length,
        rows.filter(r => r.dataset.type === 'Article').length, hint ? hint.textContent : ''];
    })()`;
    const unfiltered = await page.eval(chart);
    const bars = await page.eval(`Array.from(document.querySelectorAll('.rankingstats .rank_group')).map(g => {
      let longest = 0;
      let share = 0;
      g.querySelectorAll('.rank_row').forEach(r => {
        longest = Math.max(longest, parseInt(r.querySelector('.rank_fill').style.width, 10));
        share += parseInt(r.querySelector('.rank_pct').textContent, 10);
      });
      return [longest, share];
    })`);
    check(bars.length === 2 && bars.every(b => b[0] === 100 && b[1] >= 98 && b[1] <= 102),
      'the longest bar of the quartiles and terciles fills its track, and the shares add up to 100%');
    await page.eval(`(() => { const f = document.getElementById('listfilter'); f.elements.last.value = '3';
      f.elements.last.dispatchEvent(new Event('change', {bubbles: true})); })()`);
    const filtered = await page.eval(chart);
    check(unfiltered[0] === unfiltered[1] && filtered[0] === filtered[1] && filtered[1] < unfiltered[1], 'the charts count the publications shown');
    check(filtered[2] <= 3 && await page.eval(`location.hash`) === '#last=3', 'the last 3 years give at most 3 columns, kept in the address');
    check(filtered[4] === '' || filtered[4] === 'Article count: ' + filtered[3], 'the ranking counts the articles shown');

    console.log('Members of a research group');
    await page.goto('researchgroups/add');
    await page.eval(`document.querySelector('#researchgroup_form [name=name]').value = 'Browser Group'`);
    await page.type('member_search', 'kowal');
    await page.waitFor(`!document.getElementById('member_suggestions').hidden`, 'the author suggestions');
    await page.eval(`document.querySelector('#member_suggestions button').click()`);
    check(await page.eval(`document.getElementById('add_members').value`) === '11', 'a suggested author is added to the list');
    await page.submit(`document.getElementById('researchgroup_form').submit()`);
    check(await page.eval(`document.querySelector('.member_grid').textContent.includes('Jan Kowalski')`), 'and is a member once saved');

    console.log('Suggestions of the fields of the publication form');
    await page.goto('publications/add');
    await page.type('journal', 'agricul');
    await page.waitFor(`!document.getElementById('fieldsuggest_journal').hidden`, 'the journal suggestions');
    check(await page.eval(`document.querySelector('#fieldsuggest_journal [role=option] span').textContent`)
      === 'Computers and Electronics in Agriculture', 'stored journals that contain the words are offered');
    await page.send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'ArrowDown', code: 'ArrowDown', windowsVirtualKeyCode: 40 });
    await page.send('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
    check(await page.eval(`document.getElementById('journal').value`) === 'Computers and Electronics in Agriculture'
      && await page.eval(`document.getElementById('fieldsuggest_journal').hidden`), 'the arrow keys and Enter choose one');
    await page.eval(`(() => { const j = document.getElementById('journal'); j.value = 'The journal of field robotics (JFR)';
      j.dispatchEvent(new Event('blur')); })()`);
    await page.waitFor(`document.querySelector('.fieldsuggest_hint:not([hidden])')`, 'the spelling hint');
    await page.eval(`document.querySelector('.fieldsuggest_hint button').click()`);
    check(await page.eval(`document.getElementById('journal').value`) === 'Journal of Field Robotics',
      'a known journal written differently gets its usual spelling');

    console.log('Sections and checks of the publication form');
    await page.goto('publications/add');
    const rowState = `(name => { const r = document.querySelector('tr.field_row[data-field=' + name + ']');
      return r.hidden ? 'hidden' : r.className.replace('field_row ', ''); })`;
    const setType = async (t) => page.eval(`(() => { const s = document.getElementById('pub_type'); s.value = '${t}';
      s.dispatchEvent(new Event('change')); })()`);
    check(await page.eval(`[${rowState}('journal'), ${rowState}('school')].join()`) === 'field_required,hidden',
      'an article asks for the journal, and hides the school');
    await page.eval(`document.getElementById('journal').value = 'Some Journal'`);
    await setType('Phdthesis');
    check(await page.eval(`[${rowState}('journal'), ${rowState}('school')].join()`) === 'field_nonstandard,field_required',
      'a thesis asks for the school, and keeps the journal already typed, marked as unusual');
    check(await page.eval(`document.querySelector('.rankinghelper').hidden`), 'only articles show the journal ranking');
    await page.eval(`(() => { const y = document.getElementById('year'); y.value = '20xx'; y.dispatchEvent(new Event('change')); })()`);
    check(await page.eval(`document.getElementById('year').closest('td').querySelector('.field_msg').textContent`)
      === 'The year should have four digits.', 'a wrong year is pointed out');
    await page.eval(`submitPublicationForm('publication_0_edit')`);
    await new Promise(r => setTimeout(r, 300));
    check(await page.eval(`location.pathname.endsWith('/publications/add') && document.activeElement.id === 'title'`),
      'saving without a title is stopped at the title');

    console.log('Dropping a file on the publication page');
    await page.goto('publications/show/8');
    await page.submit(`(() => { const dt = new DataTransfer();
      dt.items.add(new File(['Some notes about the paper.'], 'dropped notes.txt', { type: 'text/plain' }));
      document.getElementById('attachdrop').dispatchEvent(new DragEvent('drop', { dataTransfer: dt, bubbles: true, cancelable: true })); })()`);
    const dropped = await page.eval(`document.querySelector('.attachmentlist').textContent.includes('dropped notes.txt')`);
    check(dropped, 'the dropped file is uploaded and listed');
    await page.eval(`(() => { const dt = new DataTransfer();
      dt.items.add(new File(['MZ'], 'program.exe', { type: 'application/octet-stream' }));
      document.getElementById('attachdrop').dispatchEvent(new DragEvent('drop', { dataTransfer: dt, bubbles: true, cancelable: true })); })()`);
    await page.waitFor(`/cannot be uploaded here/.test(document.querySelector('.dropzone_status').textContent)`, 'the upload error');
    check(await page.eval(`!document.querySelector('.attachmentlist').textContent.includes('program.exe')`),
      'a file of a type not allowed is refused, and the reason is shown');
    await page.eval(`(() => { document.querySelector('.dropzone_status').textContent = '';
      document.getElementById('attachdrop').dataset.allowed = ''; const dt = new DataTransfer();
      dt.items.add(new File(['MZ'], 'program.exe', { type: 'application/octet-stream' }));
      document.getElementById('attachdrop').dispatchEvent(new DragEvent('drop', { dataTransfer: dt, bubbles: true, cancelable: true })); })()`);
    if (await page.waitFor(`/^ERROR WHILE UPLOADING/.test(document.querySelector('.dropzone_status').textContent)`, 'the server error')) {
      check(true, 'the server refuses it too, and its message is shown');
    }

    console.log('Journal ranking in the publication form');
    await page.goto('publications/add');
    await page.eval(`(() => {
      const set = (id, v) => { const f = document.getElementById(id); f.value = v; f.dispatchEvent(new Event('change', {bubbles: true})); };
      set('journal', 'Computers and Electronics in Agriculture');
      set('year', '2024');
    })()`);
    await page.waitFor(`!document.querySelector('.ranking_offer').hidden`, 'the ranking offer');
    check((await page.eval(`document.querySelector('.ranking_offer').textContent`)).includes('journal and year has the ranking 14/21'),
      'the ranking of an article of the same journal and year is offered');
    await page.eval(`document.querySelector('.ranking_offer button').click()`);
    check(await page.eval(`[document.getElementById('userfields_rank_pos_in_category').value,
      document.getElementById('userfields_rank_num_in_category').value, document.getElementById('userfields_rank_cat_name').value].join()`)
      === '14,21,Agricultural Engineering', 'and copied into the userfields');
    check(await page.eval(`document.querySelector('.rank_badge').textContent`) === 'Q3 \u00b7 T2', 'which give Q3 and T2');
    await page.eval(`(() => { const f = document.getElementById('userfields_rank_pos_in_category'); f.value = '1';
      f.dispatchEvent(new Event('input')); })()`);
    check(await page.eval(`document.querySelector('.rank_badge').textContent`) === 'Q1 \u00b7 T1', 'updated while typing');

    console.log('Links and widgets of the pages, in plain JavaScript');
    const pause = () => new Promise((r) => setTimeout(r, 500));
    await page.goto('publications/show/1');
    check(await page.eval(`!Array.from(document.scripts).some(s => /prototype|scriptaculous|effects|dragdrop|controls|builder\.js/.test(s.src))
      && typeof Prototype === 'undefined' && typeof updateFrom === 'function'`), 'pages load no Prototype, but the updater');
    const BOOKMARK = `document.querySelector('#bookmark_pub_1 img').src`;
    for (const want of ['/bookmarked.gif', '/nonbookmarked.gif']) {
      const was = await page.eval(BOOKMARK);
      await page.eval(`document.querySelector('#bookmark_pub_1 a').click()`);
      await page.waitFor(`${BOOKMARK} !== ${JSON.stringify(was)}`, 'the bookmark icon');
      await page.goto('publications/show/1');
      check((await page.eval(BOOKMARK)).endsWith(want), want === '/bookmarked.gif'
        ? 'the bookmark icon bookmarks the publication, and it is stored' : 'and clicking it again removes it');
    }
    // The read level goes round public, intern, private; the edit level is raised with it, so it is put back after
    const RIGHTS = `document.getElementById('publication_rights_1').innerHTML`;
    const ICONS = `Array.from(document.querySelectorAll('#publication_rights_1 img')).map(i => i.src)`;
    const rights = await page.eval(ICONS);
    const clickLevel = async (which) => {
      const now = await page.eval(RIGHTS);
      await page.eval(`document.querySelectorAll('#publication_rights_1 a')[${which}].click()`);
      return page.waitFor(`${RIGHTS} !== ${JSON.stringify(now)}`, 'the access level icon');
    };
    const changed = await clickLevel(0);
    for (const which of [0, 1]) {
      for (let i = 0; i < 3 && (await page.eval(ICONS))[which] !== rights[which]; i++) {
        await clickLevel(which);
      }
    }
    check(changed && JSON.stringify(await page.eval(ICONS)) === JSON.stringify(rights), 'the access level icons change the levels');

    // Subscribed to a topic, it is in the tree of "My Topics", which keeps it collapsed or not
    const subscribe = async (want) => {
      await page.goto('users/topicreview/1');
      await page.eval(`document.querySelector('#subscription_2 a').click()`);
      const marked = await page.eval(`document.getElementById('subscription_2').className === ${JSON.stringify(want)}`);
      await pause();
      await page.goto('users/topicreview/1');
      check(marked && await page.eval(`document.getElementById('subscription_2').className === ${JSON.stringify(want)}`),
        want === 'subscribedtopic' ? 'a topic subscription is marked at once, and stored' : 'and unsubscribing too');
    };
    await subscribe('subscribedtopic');
    const CHILDREN = `document.getElementById('topic_children_2').style.display`;
    await page.goto('topics');
    await page.eval(`document.getElementById('min_topic_2').click()`);
    check(await page.eval(`${CHILDREN} === 'none' && document.getElementById('plus_topic_2').style.display === ''`),
      'a topic of the tree collapses');
    await pause();
    await page.goto('topics');
    check(await page.eval(`${CHILDREN} === 'none'`), 'and stays collapsed on the next visit');
    await page.eval(`document.getElementById('plus_topic_2').click()`);
    await pause();
    await page.goto('topics');
    check(await page.eval(`${CHILDREN} === ''`), 'expanding it is kept too');
    await subscribe('unsubscribedtopic');

    await page.goto('users/edit/1');
    const BOXES = `Array.from(document.querySelectorAll('.rightbox')).map(b => b.checked)`;
    const stored = await page.eval(BOXES);
    await page.eval(`document.querySelector("input[onclick='deselectAllRights();']").click()`);
    const cleared = await page.eval(BOXES);
    await page.eval(`document.querySelector("input[onclick='selectAllRights();']").click()`);
    const every = await page.eval(BOXES);
    await page.eval(`document.querySelector("input[onclick='restoreRights();']").click()`);
    check(stored.length > 5 && cleared.every((b) => !b) && every.every((b) => b) && JSON.stringify(await page.eval(BOXES)) === JSON.stringify(stored),
      'the rights can be checked all, none, or as stored');

    await page.goto('publications/edit/1');
    await page.eval(`document.querySelector('#monthbox input[type=button]').click()`);
    const special = await page.eval(`!!document.querySelector('#monthbox input[type=text][name=month]')`);
    await page.eval(`document.querySelector('#monthbox input[type=button]').click()`);
    check(special && await page.eval(`!!document.querySelector('#monthbox select[name=month]')`),
      'the month switches between the list and BibTeX');

    await page.goto('search/advanced');
    await page.eval(`document.querySelector('#moreconditions input[type=button]').click()`);
    check(await page.eval(`!!document.querySelector('[name=topicSelection1]') && !!document.querySelector('[name=topicSelection2]')
      && document.querySelector('[name=numberoftopicconditions]').value === '2'`), 'the advanced search adds topic conditions');
    await page.submit(`(f => { f.searchstring.value = 'mapping'; f.submit(); })(document.querySelector("form[action$='search/quicksearch']"))`);
    await page.eval(`document.querySelector("a[onclick*='result_titles']").click()`);
    check(await page.eval(`document.getElementById('result_titles').style.display === ''`), 'the tabs of the search results show their results');

    await page.goto('authors');
    await page.type('author_search', 'herr');
    await page.waitFor(`/Herrera/.test(document.getElementById('autocomplete_results').textContent)
      && !/Ruiz/.test(document.getElementById('autocomplete_results').textContent)`, 'the live author search');
    check(true, 'the author list follows what is typed');
    await page.goto('keywords');
    const keyword = await page.eval(`document.querySelector('#autocomplete_results a').textContent.trim()`);
    await page.type('keyword_search', 'qqzzxx');
    await page.waitFor(`document.querySelectorAll('#autocomplete_results a').length === 0`, 'the live keyword search');
    await page.type('keyword_search', keyword);
    await page.waitFor(`document.getElementById('autocomplete_results').textContent.includes(${JSON.stringify(keyword)})`,
      'the live keyword search');
    check(true, 'the keyword list follows what is typed');

    console.log('Filter of a list split in pages');
    sql("UPDATE users SET liststyle = 5 WHERE login = 'admin'");
    try {
      await page.send('Network.clearBrowserCookies');  // preferences are read at login
      await page.goto('login');
      await page.submit(`(f => { f.loginName.value = 'admin'; f.loginPass.value = 'admin'; f.submit(); })
                         (document.querySelector("form[action$='login/dologin']"))`);
      await page.goto('authors/show/1/year/all');
      const years = await page.eval(`Array.from(document.querySelectorAll('.publication_summary')).map(r => parseInt(r.dataset.year, 10) || 0)`);
      const since = new Date().getFullYear() - 2;
      await page.goto('authors/show/1');
      check(years.length > 5 && await page.eval(`document.querySelectorAll('.publication_summary').length`) === 5
        && await page.eval(`!!document.querySelector('.aligncenter a[href$="/all"]')`), 'the author page is split in pages, with one for all');
      await page.submit(`(() => { const f = document.getElementById('listfilter'); f.elements.last.value = '3';
        f.elements.last.dispatchEvent(new Event('change', {bubbles: true})); })()`);
      const paged = await page.eval(chart);
      check(await page.eval(`location.pathname.endsWith('/authors/show/1/year/all') && location.hash === '#last=3'`),
        'a filter goes to the page with the whole list');
      check(paged[1] === years.filter(y => y >= since).length && paged[0] === paged[1],
        'which filters every publication of the list, and the charts follow');
      await page.eval(`history.back()`);
      await page.waitFor(`location.pathname.endsWith('/authors/show/1') && document.readyState === 'complete'`, 'the page before');
      await new Promise((r) => setTimeout(r, 500));
      check(await page.eval(`location.pathname.endsWith('/authors/show/1') && document.getElementById('listfilter').elements.last.value === ''`),
        'going back returns to the page, without the filter');
    } finally {
      sql("UPDATE users SET liststyle = 50 WHERE login = 'admin'");
    }
  } finally {
    page.ws.close();
    await chrome.stop();
  }
  console.log(`browser: ${failures.length} failures`);
  process.exitCode = failures.length ? 1 : 0;
}

await main();
