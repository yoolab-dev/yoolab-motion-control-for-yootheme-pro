// What a visitor reaches with the keyboard and with assistive technology, on the page with every kind of motion (layout.php)
// and the pause button in both headers and twice in the layout. run.sh runs this on that page with the plugin off (PART
// without: the measure; what is wrong there is the theme's or the content's, and is only told), then with it on (PART with),
// each time for a visitor whose system asks for less motion ("still") and for one whose system does not ("moving"), at 1280 px
// and at 390 px. The plugin may add its buttons, and nothing else: no finding for axe, no other stop for the Tab key, no lost
// sign of the focus. A link that scrolls must leave the focus where UIkit leaves it, although the plugin replaces the scroll by
// a jump. Then the button is used with the keyboard alone, and the page must really stop and move again.
// run.sh fills the page's address, PART, WANTED (the browser) and what the run without the plugin saw.
async main => {
  const url = 'BASE_URL' + 'PAGE', part = 'PART', before = BEFORE_JSON;
  const ours = '[data-motion-toggle]'; // a button of the plugin
  // Known defects, each with its reason: [rule of axe, selector of the elements, why]. They are told in every run and not
  // counted. Take a line out when the plugin has dealt with it. None now.
  const known = [];
  const sizes = { desktop: { width: 1280, height: 800 }, mobile: { width: 390, height: 800 } };
  const wishes = { moving: 'no-preference', still: 'reduce' };
  const PAUSE = 'Pause animations', PLAY = 'Play animations';
  const results = [], notes = [], seen = {};
  const check = (name, pass, detail = '') => results.push({ name: `SITE a11y ${name}`, pass: !!pass, detail: pass ? '' : JSON.stringify(detail).slice(0, 900) });
  const browser = main.context().browser();
  // A runner that quietly falls back to Chrome would record a test that never ran.
  const agent = await main.evaluate(() => navigator.userAgent);
  check('runs in WANTED', (/Firefox\//.test(agent) ? 'firefox' : /Chrome\//.test(agent) ? 'chrome' : 'webkit') === 'WANTED', agent);
  const until = (page, timeout, test, value) => page.waitForFunction(test, value, { timeout, polling: 20 }).then(() => true, () => false);

  // A new visitor's page, with axe-core in it (not as a script element: a Content-Security-Policy does not stop this). It is
  // finished when UIkit has started and its observers have run for two frames; this page never stands still by itself.
  async function open(viewport, reducedMotion) {
    const context = await browser.newContext({ viewport, reducedMotion });
    await context.addInitScript({ path: 'axe.min.js' });
    const page = await context.newPage(); page.setDefaultNavigationTimeout(120000);
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    await page.goto(url, { waitUntil: 'load' });
    await until(page, 8000, () => document.readyState === 'complete' && window.UIkit && window.UIkit._initialized && window.UIkit.getComponent(document.querySelector('#show [uk-slideshow]') ?? document.getElementById('show'), 'slideshow'));
    await page.evaluate(() => new Promise(done => requestAnimationFrame(() => requestAnimationFrame(done))));
    // The page counts for itself how often the slideshow moves on.
    await page.evaluate(() => { window.e2eSlides = 0; document.getElementById('show').addEventListener('itemshow', () => { window.e2eSlides++; }); });
    return { context, page, errors };
  }

  // The element that has the focus: its number on this page, what it is for assistive technology, whether the focus shows. Of
  // the dots below a slideshow Tab reaches only the one of the slide on the screen, and which one that is at this moment is chance.
  const focused = page => page.evaluate(ours => {
    const el = document.activeElement;
    if (!el || el === document.body || el === document.documentElement) return null;
    const stops = window.e2eStops ??= [];
    const n = stops.includes(el) ? stops.indexOf(el) : stops.push(el) - 1;
    const style = getComputedStyle(el), box = el.getBoundingClientRect();
    return {
      n, ours: !!el.closest(ours), tag: el.localName, role: el.getAttribute('role') ?? '',
      name: (el.getAttribute('aria-label') || el.textContent || el.getAttribute('title') || '').trim().replace(/\s+/g, ' ').replace(/^Slide \d+$/, 'the slide on the screen').slice(0, 40), href: el.getAttribute('href') ?? '',
      ring: `${style.outlineStyle} ${style.outlineWidth}`,
      shown: box.width > 0 && box.height > 0 && el.checkVisibility({ opacityProperty: true, visibilityProperty: true }) && style.outlineStyle !== 'none' && parseFloat(style.outlineWidth) > 0,
    };
  }, ours);
  const what = s => `${s.tag} "${s.name}"${s.href && ` ${s.href}`}`;
  // A key, and then the focus has moved: Firefox moves it a moment after the key.
  async function tab(page) {
    await page.evaluate(() => { window.e2eWas = document.activeElement; });
    await page.keyboard.press('Tab');
    await until(page, 500, () => document.activeElement !== window.e2eWas);
    return focused(page);
  }
  // Tab, on a page that was just loaded, until the focus leaves the page or is back at the first element. Once per page: a
  // second walk does not start at the top again in every browser.
  async function walk(page) {
    const stops = [];
    let end = 'no end after 100 elements';
    while (stops.length < 100) {
      const stop = await tab(page);
      if (!stop || stop.n === stops[0]?.n) { end = ''; break; }
      if (stops.some(s => s.n === stop.n)) { end = `after ${what(stops.at(-1))} the focus is on ${what(stop)} again`; break; }
      stops.push(stop);
    }
    return { stops, end };
  }

  // axe-core, every rule it runs by default and the size of what a finger must hit (WCAG 2.2, 2.5.8). A finding is named by its
  // rule and by the place of its element: tag names from the body down, each with its number among the siblings of that tag. The
  // plugin's buttons and what holds nothing else are not counted as siblings: the place is the same with the plugin off. A slide
  // has no number: which one is on the screen at this moment is chance.
  // Before it, the whole page was on the screen once: content that waits to come in is hidden from axe, and with the plugin
  // off it would wait for ever.
  const audit = page => page.evaluate(async ([ours, known]) => {
    const hidden = () => [...document.querySelectorAll('#spy1, #spy2, #spy3')].filter(el => getComputedStyle(el).opacity !== '1');
    const waits = () => hidden().some(el => { const box = el.getBoundingClientRect(); return box.bottom > 0 && box.top < innerHeight; });
    for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight / 2) {
      scrollTo({ top: y, behavior: 'instant' });
      await new Promise(done => setTimeout(done, 100));
      for (let n = 0; n < 60 && waits(); n++) await new Promise(done => setTimeout(done, 50)); // a busy machine shows it later
    }
    scrollTo({ top: 0, behavior: 'instant' });
    for (let n = 0; n < 100 && hidden().length; n++) await new Promise(done => setTimeout(done, 50));
    const added = el => el.matches(ours) || (!!el.querySelector(ours) && !el.querySelector(`a, img, h1, h2, h3, video, button:not(${ours} *)`));
    const place = el => {
      const steps = [];
      for (let node = el; node.parentElement && node !== document.body; node = node.parentElement) {
        steps.unshift(node.parentElement.matches('.uk-slideshow-items, .uk-slider-items') ? 'slide' : `${node.localName}:${[...node.parentElement.children].filter(c => c.localName === node.localName && (c === node || !added(c))).indexOf(node) + 1}`);
      }
      return steps.join(' ');
    };
    const found = await window.axe.run(document, { resultTypes: ['violations'], elementRef: true, rules: { 'target-size': { enabled: true } } });
    return {
      hidden: hidden().length, rules: found.passes.length + found.violations.length,
      violations: found.violations.flatMap(v => v.nodes.map(node => ({
        rule: v.id, impact: v.impact, help: v.help, at: node.element ? place(node.element) : node.target.join(' '), html: node.html.replace(/\s+/g, ' ').slice(0, 160),
        known: known.find(([rule, selector]) => rule === v.id && node.element?.matches(selector))?.[2] ?? '',
      }))),
    };
  }, [ours, known]);

  // Enter on the link that scrolls to a section, on a page of its own: where the focus is after it, and what Tab reaches next.
  async function follow(viewport, reducedMotion) {
    const { context, page } = await open(viewport, reducedMotion);
    let stop = null;
    for (let n = 0; n < 40 && stop?.href !== '#t-parallax'; n++) stop = await tab(page);
    await page.keyboard.press('Enter');
    const there = await until(page, 8000, () => document.activeElement?.id === 't-parallax');
    const focus = await page.evaluate(() => document.activeElement?.id || document.activeElement?.localName);
    const next = await tab(page);
    const top = await page.evaluate(() => Math.round(document.getElementById('t-parallax').getBoundingClientRect().top));
    await context.close();
    return { from: stop?.href ?? 'not reached', there, focus, next: next && what(next), scrolled: top < viewport.height };
  }

  // The plugin on the page: every visible button as assistive technology has it, and where the focus is.
  const plugin = page => page.evaluate(ours => ({
    api: !!window.yoolabMotion, motion: document.documentElement.getAttribute('data-motion'),
    names: [...document.querySelectorAll(`${ours} button`)].filter(b => b.getClientRects().length).map(b => b.getAttribute('aria-label') ?? b.textContent.trim()),
    on: document.activeElement?.closest(ours) ? (document.activeElement.closest('header, .tm-header, .tm-header-mobile') ? 'header' : document.activeElement.closest('#m-text, #m-icon')?.id ?? 'other') : document.activeElement?.localName ?? 'nothing',
    video: document.querySelector('#t-video video').paused ? 'paused' : 'playing',
    live: document.querySelector('#show .uk-slideshow-items').getAttribute('aria-live'),
  }), ours);
  // Whether the slideshow stands still or goes on, measured by the page while it is on the screen. The focus stays where it is.
  const inView = page => page.evaluate(() => { document.getElementById('show').scrollIntoView({ block: 'center', behavior: 'instant' }); window.e2eSlides = 0; });
  async function stands(page) { await inView(page); return await page.evaluate(() => new Promise(done => setTimeout(() => done(window.e2eSlides), 2600))) === 0; }
  async function moves(page) { await inView(page); return until(page, 15000, () => window.e2eSlides >= 2); }

  // The button with the keyboard alone, on a page of its own: what a key does, what assistive technology is told, whether the
  // focus stays and shows. A step that did not get where it wanted ends this: the next key would act on another element.
  async function operate(viewport, wish, name) {
    const { context, page } = await open(viewport, wishes[wish]);
    const first = wish === 'still' ? { motion: 'reduced', says: PLAY } : { motion: 'full', says: PAUSE };
    const second = wish === 'still' ? { motion: 'full', says: PAUSE } : { motion: 'reduced', says: PLAY };
    const is = (state, want, on) => state.motion === want.motion && state.names.length === 3 && state.names.every(n => n === want.says) && state.on === on;
    const behaves = async want => want.motion === 'reduced' ? await stands(page) : moves(page);
    async function reach(target) {
      for (let n = 0; n < 40; n++) { const stop = await tab(page); if ((await plugin(page)).on === target) return stop; }
      return null;
    }
    async function press(key, want) {
      await page.keyboard.press(key);
      await until(page, 2000, motion => document.documentElement.getAttribute('data-motion') === motion, want.motion);
      return plugin(page);
    }
    const start = await plugin(page);
    check(`${name}: the three buttons say "${first.says}"`, start.api && is(start, first, start.on), start);
    const there = await reach('header');
    check(`${name}: Tab reaches the header's button, and the focus shows`, there?.shown, there);
    if (there) {
      check(`${name}: before a key is pressed the page ${first.motion === 'reduced' ? 'is still' : 'moves'}`, await behaves(first));
      const enter = await press('Enter', second), ring = await focused(page);
      check(`${name}: Enter changes every button to "${second.says}", the focus stays and shows`, is(enter, second, 'header') && ring.shown, { enter, ring });
      check(`${name}: and the page ${second.motion === 'reduced' ? 'is still' : 'moves'}`, await behaves(second));
      const change = await plugin(page);
      check(`${name}: slides that change by themselves are not read out, others are`, change.live === (second.motion === 'reduced' ? 'polite' : 'off'), change);
      const space = await press('Space', first);
      check(`${name}: Space changes it back, the focus stays`, is(space, first, 'header'), space);
      check(`${name}: and the page ${first.motion === 'reduced' ? 'is still' : 'moves'} again`, await behaves(first));
      for (const id of ['m-text', 'm-icon']) {
        const element = await reach(id);
        const pressed = element && await press(id === 'm-text' ? 'Space' : 'Enter', id === 'm-text' ? second : first);
        check(`${name}: Tab reaches the button ${id} of the layout and a key works on it, the focus stays and shows`, element?.shown && is(pressed, id === 'm-text' ? second : first, id), { element, pressed });
        if (!element) break;
      }
    }
    await context.close();
  }

  // Each visitor has a browser context of their own, so the four look at the page at the same time.
  async function visit(size, viewport, wish) {
    const key = `${size} ${wish}`, was = before?.[key], name = `${part === 'without' ? 'without the plugin, ' : ''}${size}, ${wish}`;
    const { context, page, errors } = await open(viewport, wishes[wish]);
    const state = await page.evaluate(ours => ({ api: !!window.yoolabMotion, motion: document.documentElement.getAttribute('data-motion'), buttons: document.querySelectorAll(ours).length }), ours);
    const { stops, end } = await walk(page);
    const found = await audit(page);
    await context.close();
    const link = await follow(viewport, wishes[wish]);
    check(`${name}: axe looked at the whole page`, found.rules > 0 && found.hidden === 0, { rules: found.rules, hidden: found.hidden });
    check(`${name}: the walk with Tab has an end, nothing holds the focus`, end === '' && stops.length > 0, end || 'no element takes the focus');
    check(`${name}: no script error`, errors.length === 0, errors);
    check(`${name}: Enter on a link that scrolls takes the focus to its section`, link.there && link.scrolled, link);

    if (part === 'without') {
      check(`${name}: the page carries nothing of the plugin`, !state.api && state.motion === null && state.buttons === 0, state);
      const rules = {};
      for (const v of found.violations) rules[v.rule] = { ...v, times: (rules[v.rule]?.times ?? 0) + 1 };
      for (const v of Object.values(rules)) notes.push(`SITE ${name}: axe, ${v.rule} (${v.impact}), ${v.times} times: ${v.help}`);
      const dim = stops.filter(s => !s.shown);
      if (dim.length) notes.push(`SITE ${name}: no outline shows the focus on ${dim.length} of ${stops.length} elements: ${[...new Set(dim.map(what))].join(', ')}`);
      seen[key] = { stops: stops.map(({ tag, role, name, href, ring, shown }) => ({ tag, role, name, href, ring, shown })), violations: found.violations.map(({ rule, at }) => ({ rule, at })), link };
      return;
    }

    check(`${name}: the page ${wish === 'still' ? 'is still' : 'moves'} and has the buttons`, state.api && state.motion === (wish === 'still' ? 'reduced' : 'full') && state.buttons >= 3, state);
    // The walk: the elements of the page without the plugin, in their order, and the three buttons.
    const theirs = stops.filter(s => !s.ours), mine = stops.filter(s => s.ours);
    const same = JSON.stringify(theirs.map(what)) === JSON.stringify(was.stops.map(what));
    check(`${name}: Tab reaches the same elements in the same order as without the plugin`, same, { without: was.stops.map(what), with: theirs.map(what) });
    const look = s => `${s.role}, focus ${s.shown ? 'shown' : 'not shown'}, ${s.ring}`;
    const other = same ? theirs.filter((s, n) => look(s) !== look(was.stops[n])) : [];
    check(`${name}: each is the same for assistive technology and shows the focus as without the plugin`, other.length === 0, other.map(s => `${what(s)}: ${look(s)}`));
    const says = wish === 'still' ? PLAY : PAUSE;
    check(`${name}: Tab reaches the three buttons, each with a name that says what a press does`, JSON.stringify(mine.map(what)) === JSON.stringify(Array(3).fill(`button "${says}"`)), mine.map(what));
    check(`${name}: the focus shows on each button`, mine.length === 3 && mine.every(s => s.shown), mine.map(s => `${what(s)}: ${s.ring}`));
    const { from, there, focus, next } = link;
    check(`${name}: a link that scrolls leaves the focus where it does without the plugin`, JSON.stringify([from, there, focus, next]) === JSON.stringify([was.link.from, was.link.there, was.link.focus, was.link.next]), { without: was.link, with: link });

    const more = found.violations.filter(v => !was.violations.some(w => w.rule === v.rule && w.at === v.at));
    const counted = more.filter(v => !v.known);
    check(`${name}: nothing more for axe than without the plugin`, counted.length === 0, counted.map(v => `${v.rule} (${v.impact}): ${v.html}`));
    for (const [rule, , why] of known) {
      const times = more.filter(v => v.known === why).length;
      if (times) notes.push(`SITE ${name}: known, ${rule} on ${times} elements: ${why}`);
    }
    await operate(viewport, wish, name);
  }
  await Promise.all(Object.entries(sizes).flatMap(([size, viewport]) => Object.keys(wishes).map(wish => visit(size, viewport, wish))));
  return JSON.stringify({ results, notes, seen: part === 'without' ? seen : undefined });
}
