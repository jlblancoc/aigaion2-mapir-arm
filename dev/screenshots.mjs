// Screenshots of pages of the local stack, to review the look of a change:
// headless Chrome driven through the DevTools protocol (Node 22 or later, no
// packages), as tests/browser_test.mjs does.
//
// Usage: node dev/screenshots.mjs <output dir> [--guest] [--width=1280] [--height=900] page...
//   page: a path after index.php/ (for instance "authors/show/1"), optionally
//   followed by "=name" to choose the file name, and "@js" to run some
//   JavaScript before the capture ("publications/add=new@document.querySelector('a').click()"), or
//   "@@js" for JavaScript that loads another page (a form submit), to capture that page.
// Logs in as admin/admin unless --guest is given.
import { spawn } from 'node:child_process';
import { mkdtempSync, rmSync, mkdirSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';

// AIGAION_URL: another site than the local stack, such as the production one (with --guest)
const ROOT = process.env.AIGAION_URL || `http://localhost:${process.env.AIGAION_DEV_PORT || 8088}/aigaion2/index.php/`;

async function startChrome() {
  const profile = mkdtempSync(join(tmpdir(), 'aigaion-chrome-'));
  const chrome = spawn(process.env.CHROME || 'google-chrome', ['--headless=new', '--remote-debugging-port=0',
    `--user-data-dir=${profile}`, '--no-first-run', '--no-default-browser-check', '--hide-scrollbars', 'about:blank'],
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
    const exited = new Promise((resolve) => chrome.once('exit', resolve));
    const ws = new WebSocket(browserUrl);
    ws.onopen = () => ws.send(JSON.stringify({ id: 1, method: 'Browser.close' }));
    const timer = setTimeout(() => chrome.kill(), 5000);
    await exited;
    clearTimeout(timer);
    rmSync(profile, { recursive: true, force: true, maxRetries: 20, retryDelay: 250 });
  };
  return { url: page.webSocketDebuggerUrl, stop };
}

class Page {
  constructor(url) {
    this.ws = new WebSocket(url);
    this.next = 1;
    this.pending = new Map();
    this.waiters = [];
    this.ws.onmessage = (event) => {
      const msg = JSON.parse(event.data);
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
        console.log('  JavaScript error: ' + msg.params.exceptionDetails.exception?.description);
      } else if (msg.method === 'Page.javascriptDialogOpening') {
        this.send('Page.handleJavaScriptDialog', { accept: true });
      }
      this.waiters = this.waiters.filter((w) => !(w.method === msg.method && (w.resolve(msg.params), true)));
    };
  }

  async open() {
    await new Promise((resolve) => { this.ws.onopen = resolve; });
    await this.send('Page.enable');
    await this.send('Runtime.enable');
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
    const start = Date.now();
    const loaded = this.event('Page.loadEventFired');
    await this.send('Page.navigate', { url: path.startsWith('http') ? path : ROOT + path });
    await loaded;
    await this.loadedSince(start);
  }

  // Waits until a document loaded after `start` is complete: a load event may still come from the previous one
  async loadedSince(start) {
    for (let i = 0; i < 100; i++) {
      try {
        if (await this.eval(`document.readyState === 'complete' && performance.timeOrigin >= ${start - 50}`)) {
          return;
        }
      } catch (e) {
        // the page is changing
      }
      await new Promise((r) => setTimeout(r, 100));
    }
  }

  async eval(expression) {
    const r = await this.send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (r.exceptionDetails) {
      throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
    }
    return r.result.value;
  }
}

async function main() {
  const args = process.argv.slice(2);
  const opt = (name, def) => {
    const a = args.find((x) => x.startsWith(`--${name}=`));
    return a ? a.split('=')[1] : def;
  };
  const outDir = args.shift();
  const guest = args.includes('--guest');
  if (!guest && !/^https?:\/\/(localhost|127\.0\.0\.1)[:/]/.test(ROOT)) {
    throw new Error('Use --guest for a site other than the local stack: the admin login is only for that');
  }
  const width = Number(opt('width', 1280));
  const height = Number(opt('height', 900));
  const pages = args.filter((a) => !a.startsWith('--'));
  mkdirSync(outDir, { recursive: true });

  const chrome = await startChrome();
  const page = new Page(chrome.url);
  try {
    await page.open();
    await page.send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: width < 700 });
    await page.goto('login');
    if (!guest) {
      const loaded = page.event('Page.loadEventFired');
      await page.eval(`(f => { f.loginName.value = 'admin'; f.loginPass.value = 'admin'; f.submit(); })
                       (document.querySelector("form[action$='login/dologin']"))`);
      await loaded;
    }
    for (const spec of pages) {
      const at = spec.indexOf('@');
      const target = at < 0 ? spec : spec.slice(0, at);
      const navigates = at >= 0 && spec[at + 1] === '@';
      const script = at < 0 ? '' : spec.slice(at + (navigates ? 2 : 1));
      const [path, name] = target.split('=');
      await page.goto(path);
      if (navigates) {
        const start = Date.now();
        const loaded = page.event('Page.loadEventFired');
        await page.eval(script);
        await loaded;
        await page.loadedSince(start);
      } else if (script) {
        const value = await page.eval(script);
        if (value !== undefined) {
          console.log('  ' + JSON.stringify(value));
        }
      }
      await new Promise((r) => setTimeout(r, 400));
      const shot = await page.send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: true,
        clip: { x: 0, y: 0, width, height: Math.min(await page.eval('document.documentElement.scrollHeight'), 4000), scale: 1 } });
      const file = join(outDir, (name || path.replace(/[^a-z0-9]+/gi, '_') || 'front') + '.png');
      writeFileSync(file, Buffer.from(shot.data, 'base64'));
      console.log(file);
    }
  } finally {
    await chrome.stop();
  }
}

main().catch((e) => {
  console.error(e);
  process.exit(1);
});
