// The page in a browser, for one site and one settings mode. run.sh fills SITE, BASE_URL, PAGE and MODE.
// Every scenario has its own context (own storage), so several run at the same time. Baseline scenarios prove that the checks can fail.
async main => {
  const site = 'SITE', url = 'BASE_URL' + 'PAGE', mode = 'MODE';
  const results = [], errors = [];
  const check = (name, pass, detail = '') => results.push({ name: `${site} ${mode} ${name}`, pass: !!pass, detail: pass ? '' : JSON.stringify(detail) });
  const browser = main.context().browser();
  const SCRIPT = /<script[^>]*id="yoolab-motion"[^>]*>([\s\S]*?)<\/script>/;

  // Optimisers that delay scripts load UIkit on the visitor's first move, so the checks make one.
  async function open(page, scripts = true) {
    await page.goto(url); await page.mouse.move(5, 5); await page.mouse.move(8, 8);
    if (scripts) await page.waitForFunction(() => window.UIkit && window.UIkit._initialized, null, { timeout: 60000 });
    await page.waitForTimeout(700);
  }
  // Runs the scenarios, at most five at a time: with more, a slow moment of the machine reaches the checks that measure motion.
  const waiting = [];
  const scenario = (...args) => { waiting.push(args); };
  const runAll = () => Promise.all(Array.from({ length: 5 }, async () => { while (waiting.length) await run(...waiting.shift()); }));
  // rewrite: changes the HTML the way another tool would.
  async function run(name, { reduce = false, rewrite = null, ...options }, fn) {
    const ctx = await browser.newContext({ reducedMotion: reduce ? 'reduce' : 'no-preference', viewport: { width: 1280, height: 800 }, ...options });
    const page = await ctx.newPage(); page.setDefaultNavigationTimeout(120000); // all suites start at once: the first page comes late
    page.on('pageerror', e => errors.push(`${name}: ${e.message}`));
    if (rewrite) await page.route(u => u.href === url, async route => { const r = await route.fetch(); const html = await r.text(); const next = rewrite(html); if (next === html) errors.push(`${name}: nothing rewritten, HTTP ${r.status()}`); await route.fulfill({ response: r, body: next }); });
    try { await open(page, options.javaScriptEnabled !== false); await fn(page, name); } catch (e) { check(`${name}: ran`, false, e.message.slice(0, 200)); } finally { await ctx.close(); }
  }

  const state = page => page.evaluate(() => {
    const U = window.UIkit;
    const cmp = (id, name) => { const e = document.getElementById(id); const s = `[uk-${name}]`; return U.getComponent(e.matches(s) ? e : e.querySelector(s), name); };
    const v = document.querySelector('#t-video video');
    return {
      show: cmp('show', 'slideshow').index,
      zoom: [...document.querySelectorAll('#show .uk-animation-kenburns')].flatMap(e => e.getAnimations()).some(a => a.animationName === 'uk-kenburns' && a.playState === 'running'),
      playing: !v.paused, frame: v.readyState >= 2, live: document.querySelector('#show .uk-slideshow-items').getAttribute('aria-live'),
    };
  });
  const at = (page, id) => page.evaluate(id => document.getElementById(id).scrollIntoView({ block: 'center', behavior: 'instant' }), id);
  const plays = page => page.waitForFunction(() => !document.querySelector('#t-video video').paused, null, { timeout: 5000 }).catch(() => {});
  const turned = (page, was) => page.waitForFunction(was => { const e = document.getElementById('show'); return window.UIkit.getComponent(e.matches('[uk-slideshow]') ? e : e.querySelector('[uk-slideshow]'), 'slideshow').index !== was; }, was, { timeout: 5000 }).then(() => page.waitForTimeout(900), () => {}); // and the change is over
  const top = page => page.evaluate(() => scrollTo({ top: 0, behavior: 'instant' }));
  // The page itself counts and keeps the times: a look from outside comes late on a busy machine. Two changes show that it moves,
  // and may take their time; only standing still needs the whole window.
  async function changes(page, id, moving) {
    await at(page, id);
    return page.evaluate(([id, moving]) => new Promise(done => {
      const e = document.getElementById(id), name = id === 'slider' ? 'slider' : 'slideshow', s = `[uk-${name}]`;
      const c = window.UIkit.getComponent(e.matches(s) ? e : e.querySelector(s), name), from = performance.now();
      let n = 0, last = c.index;
      const timer = setInterval(() => {
        if (c.index !== last) { n++; last = c.index; }
        if (n >= 2 || performance.now() - from > (moving ? 15000 : 3400)) { clearInterval(timer); done(n); }
      }, 40);
    }), [id, moving]);
  }
  const goes = async (page, id) => await changes(page, id, true) >= 2;
  const stays = async (page, id) => await changes(page, id, false) === 0;
  // Whether an element moves with the scroll position.
  async function follows(page, id, selector, moving = true) {
    const read = () => page.evaluate(s => getComputedStyle(document.querySelector(s)).transform, selector);
    await at(page, id); await page.waitForTimeout(250); const a = await read(); await page.evaluate(() => scrollBy({ top: 150, behavior: 'instant' }));
    if (moving) return page.waitForFunction(([s, a]) => getComputedStyle(document.querySelector(s)).transform !== a, [selector, a], { timeout: 5000 }).then(() => true, () => false);
    await page.waitForTimeout(250); return a !== await read();
  }
  async function scrollShow(page) {
    const [from, to] = await page.evaluate(() => { const r = document.getElementById('t-scrollshow').getBoundingClientRect(); return [r.top + scrollY - innerHeight, r.bottom + scrollY]; });
    const seen = new Set(); let between = 0;
    for (let i = 0; i <= 40; i++) {
      const shown = await page.evaluate(async y => { scrollTo({ top: y, behavior: 'instant' }); await new Promise(done => setTimeout(() => requestAnimationFrame(() => requestAnimationFrame(done)), 50)); const items = [...document.querySelectorAll('#scrollshow .uk-slideshow-items > *')], box = items[0].parentElement.getBoundingClientRect(); return items.flatMap((e, n) => { const r = e.getBoundingClientRect(); return getComputedStyle(e).display !== 'none' && r.right > box.left + 2 && r.left < box.right - 2 ? [n] : []; }); }, from + (to - from) * i / 40);
      if (shown.length > 1) between++; else shown.forEach(n => seen.add(n));
    }
    return { seen: seen.size, between };
  }
  async function toTop(page) {
    await page.evaluate(() => scrollTo({ top: 1e6, behavior: 'instant' })); await page.waitForTimeout(200);
    // Every frame from the click to the top: a smooth scroll has places in between, a jump has none.
    return page.evaluate(() => new Promise(done => {
      const start = scrollY, from = performance.now(); let between = 0;
      const look = () => {
        if (scrollY > 0 && scrollY < start) between++;
        if ((scrollY === 0 && document.activeElement.tagName === 'HTML') || performance.now() - from > 8000) done({ between, end: scrollY, focus: document.activeElement.tagName }); else requestAnimationFrame(look);
      };
      document.querySelector('#totop [uk-totop], [uk-totop]').click(); look();
    }));
  }

  // What each kind of motion does on the page. stops = the kinds expected to be still.
  async function audit(page, name, stops) {
    const still = kind => stops.includes(kind);
    const moving = !still('slides'), show = await changes(page, 'show', moving), zoom = (await state(page)).zoom, slider = await changes(page, 'slider', moving), keep = await changes(page, 'keep', true);
    check(`${name}: slideshow, slider, slow zoom`, still('slides') ? !show && !slider && !zoom : show >= 2 && slider >= 2 && zoom, { show, slider, zoom });
    check(`${name}: excepted slideshow moves`, keep >= 2, keep);
    await at(page, 't-video'); await (still('videos') ? page.waitForTimeout(700) : plays(page)); await page.waitForFunction(() => document.querySelector('#t-video video').readyState >= 2, null, { timeout: 8000 }).catch(() => {}); const v = await state(page);
    check(`${name}: background video`, still('videos') ? !v.playing && v.frame : v.playing, v);
    // Before the grid check: scrolling past the headings would reveal them. Read in the moment they come on the screen.
    const hidden = await page.evaluate(() => { document.getElementById('spy2').scrollIntoView({ block: 'center', behavior: 'instant' }); return ['spy1', 'spy2', 'spy3'].filter(i => getComputedStyle(document.getElementById(i)).opacity === '0').length; });
    check(`${name}: entrance content`, still('entrance') ? hidden === 0 : hidden > 0, hidden);
    const par = await follows(page, 'parallax', '#parallax', !still('parallax')), grid = await follows(page, 'grid', '#grid [uk-grid] > :nth-child(2)', !still('parallax'));
    check(`${name}: parallax, grid parallax`, still('parallax') ? !par && !grid : par && grid, { par, grid });
    const s = await scrollShow(page);
    check(`${name}: scroll-driven slides`, still('parallax') ? s.seen === 4 && !s.between : s.between > 0, s);
    const t = await toTop(page);
    check(`${name}: back to top`, (still('scroll') ? !t.between : t.between > 0) && t.end === 0 && t.focus === 'HTML', t);
  }

  const ALL = ['slides', 'videos', 'parallax', 'entrance', 'scroll'];
  const press = (page, n = 0) => page.evaluate(n => document.querySelectorAll('#t-toggle button')[n].click(), n);
  // An optimiser holds our script back until UIkit has been running for a while.
  const late = html => html.replace(SCRIPT, (_, js) => `<script type="text/plain" id="held">${js}</script><script>addEventListener('load', () => setTimeout(() => { const s = document.createElement('script'); s.textContent = document.getElementById('held').textContent; document.head.append(s); window.__late = UIkit._initialized; }, 1200));</script>`);
  const deferred = html => html.replace(/<script (?=[^>]*src="[^"]*\/(?:uikit[^"/]*|theme)\.js)/g, '<script defer ');

  if (mode === 'default') {
    // Our script is cut out by its place in the text. Whether that worked is read in the page: with the script still there, or
    // never there, this scenario would prove nothing about the others.
    let cut = 0;
    const without = html => {
      const found = SCRIPT.exec(html);
      if (!found) return html;
      cut++;
      return html.slice(0, found.index) + html.slice(found.index + found[0].length);
    };
    scenario('baseline without the plugin', { reduce: true, rewrite: without }, async (page, name) => {
      const left = await page.evaluate(() => ({ tag: !!document.getElementById('yoolab-motion'), runs: !!window.yoolabMotion }));
      check(`${name}: our script was in the page and is gone`, cut > 0 && !left.tag && !left.runs, { cut, ...left });
      await audit(page, name, []);
    });
    scenario('motion allowed', {}, (page, name) => audit(page, name, []));
    scenario('motion reduced', { reduce: true }, (page, name) => audit(page, name, ALL));
    scenario('UIkit deferred', { reduce: true, rewrite: deferred }, (page, name) => audit(page, name, ALL));
    scenario('script held back', { reduce: true, rewrite: late }, async (page, name) => {
      await page.waitForFunction(() => window.__late !== undefined, null, { timeout: 8000 }).catch(() => {}); await page.waitForTimeout(300);
      check(`${name}: UIkit was already running`, await page.evaluate(() => window.__late === true));
      await audit(page, name, ALL);
      await top(page); await press(page); await page.waitForTimeout(300);
      check(`${name}: button gives motion back`, await goes(page, 'show') && await follows(page, 'parallax', '#parallax') && await follows(page, 'grid', '#grid [uk-grid] > :nth-child(2)'));
    });

    scenario('button', {}, async (page, name) => {
      const label = () => page.textContent('#t-toggle [data-motion-label]');
      check(`${name}: says pause, both styles named`, await label() === 'Pause animations' && await page.getAttribute('#t-toggle button >> nth=1', 'aria-label') === 'Pause animations');
      const size = await page.evaluate(() => [...document.querySelectorAll('#t-toggle button')].map(b => { const r = b.getBoundingClientRect(); return Math.min(r.width, r.height); }));
      check(`${name}: at least 24 px`, size.length === 2 && size.every(s => s >= 24), size);
      await follows(page, 'grid', '#grid [uk-grid] > :nth-child(2)'); await top(page);
      await page.click('#t-toggle button >> nth=0'); await page.waitForTimeout(700);
      check(`${name}: then says play`, await label() === 'Play animations');
      await audit(page, `${name} pressed`, ALL);
      const before = (await state(page)).show; await at(page, 'show'); await page.evaluate(() => document.querySelector('#show [uk-slidenav-next]').click()); await turned(page, before);
      const after = await state(page);
      check(`${name}: arrows still work, changes are announced`, after.show !== before && after.live === 'polite', after);
      const dragged = (await state(page)).show; const at0 = await page.evaluate(() => { const r = document.querySelector('#show .uk-slideshow-items').getBoundingClientRect(); return { x: r.left + r.width * 0.7, y: r.top + r.height * 0.3 }; });
      await page.mouse.move(at0.x, at0.y); await page.mouse.down(); for (let i = 1; i <= 10; i++) { await page.mouse.move(at0.x - i * 30, at0.y); await page.waitForTimeout(20); } await page.mouse.up(); await turned(page, dragged);
      check(`${name}: dragging still works`, (await state(page)).show !== dragged, dragged);
      await open(page);
      check(`${name}: choice survives a new page`, await stays(page, 'show') && await label() === 'Play animations');
      await top(page); await page.focus('#t-toggle button >> nth=1'); await page.keyboard.press('Enter'); await page.waitForTimeout(300);
      await at(page, 't-video'); await plays(page); const v = await state(page);
      check(`${name}: keyboard gives motion back`, v.playing && v.live === 'off' && await goes(page, 'show') && await follows(page, 'parallax', '#parallax'), v);
    });
    scenario('touch', { hasTouch: true, viewport: { width: 390, height: 800 } }, async (page, name) => { await page.tap('#t-toggle button >> nth=0'); await page.waitForTimeout(700); check(`${name}: a tap pauses`, await stays(page, 'show')); });
    scenario('against the system', { reduce: true }, async (page, name) => { await press(page, 1); check(`${name}: visitor can choose motion`, await goes(page, 'show')); });
    scenario('no JavaScript', { javaScriptEnabled: false }, async (page, name) => { check(`${name}: button stays hidden`, await page.locator('#t-toggle button').first().isHidden()); });
    scenario('head', {}, async (page, name) => {
      const html = await (await page.request.get(url)).text(); const tag = (html.match(SCRIPT) || [''])[0];
      check(`${name}: script marked for optimisers, printed once, no comments`, /data-no-defer="1"/.test(tag) && /data-no-optimize="1"/.test(tag) && /data-cfasync="false"/.test(tag) && !tag.includes('/*') && html.split('id="yoolab-motion"').length === 2, tag.slice(0, 200));
    });
  }

  if (mode === 'limited') scenario('videos and parallax not managed', { reduce: true }, (page, name) => audit(page, name, ['slides', 'entrance', 'scroll']));

  if (mode === 'header') {
    for (const [device, width, root] of [['desktop', 1280, '.tm-header'], ['mobile', 390, '.tm-header-mobile']]) scenario(`${device} header`, { viewport: { width, height: 800 } }, async (page, name) => {
      const button = page.locator(`${root} [data-motion-toggle] button`);
      check(`${name}: one visible button inside YOOtheme's own item`, await button.count() === 1 && await button.isVisible() && await button.evaluate(b => !!b.closest('.uk-navbar-item')), await page.evaluate(r => document.querySelector(r)?.innerHTML.slice(0, 300), root));
      check(`${name}: own label, shown as text`, await button.getAttribute('aria-label') === 'Pausar <b>animações</b>', await button.getAttribute('aria-label'));
      await button.click(); await page.waitForTimeout(300);
      check(`${name}: pauses`, await button.getAttribute('aria-label') === 'Tocar animações' && await stays(page, 'show'));
    });
  }

  await runAll();
  check('no script errors', errors.length === 0, [...new Set(errors)]);
  return JSON.stringify(results);
}
