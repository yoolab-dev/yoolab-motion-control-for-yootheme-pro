// The customizer, for one site: the element in the builder, "Settings → Motion Control" and the header fields.
// Saves the settings and reads the public page. run.sh fills SITE, BASE_URL, PAGE and STYLE_ID.
async main => {
  const site = 'SITE', base = 'BASE_URL', url = base + 'PAGE', wp = site.startsWith('wordpress');
  const results = [], errors = [];
  const check = (name, pass, detail = '') => results.push({ name: `${site} builder ${name}`, pass: !!pass, detail: pass ? '' : JSON.stringify(detail) });
  const page = await main.context().newPage(); // own tab: closing it skips the "leave page?" prompt
  page.setDefaultNavigationTimeout(120000);
  // The "ResizeObserver loop" notice is the browser postponing a layout step (YOOtheme's editor), not a script that failed.
  page.on('pageerror', e => /^ResizeObserver loop/.test(e.message) || errors.push(e.message.slice(0, 160)));
  const open = section => page.goto(wp
    ? `${base}/wp-admin/admin-ajax.php?action=yootheme&yootheme=customizer&section=${section}&site=${encodeURIComponent(url)}`
    : `${base}/administrator/index.php?option=com_ajax&p=customizer&templateStyle=STYLE_ID&format=html&section=${section}&site=${encodeURIComponent(url)}`);
  const text = t => page.getByText(t, { exact: true });
  const news = page.getByText("What's New in YOOtheme Pro"); // greets the first visit of a new site
  await page.addLocatorHandler(news, async () => { await page.keyboard.press('Escape'); await news.waitFor({ state: 'hidden' }); });
  // What a screen reader says for the controls beside this one: YOOtheme draws them from what the plugin describes, and names
  // some kinds of field by itself and others not. axe-core knows whether the name counts.
  async function names(locator) {
    if (!await page.evaluate(() => !!window.axe)) await page.addScriptTag({ path: 'axe.min.js' });
    return locator.evaluate(async el => {
      const panel = el.closest('.yo-sidebar-fields') ?? el.closest('form') ?? el.parentElement;
      const found = await window.axe.run(panel, { resultTypes: ['violations'], runOnly: { type: 'rule', values: ['label', 'select-name', 'button-name', 'link-name', 'aria-input-field-name'] } });
      const said = c => (c.getAttribute('aria-label') || [...c.labels ?? []].map(l => l.textContent).join(' ') || '').trim().replace(/\s+/g, ' ');
      return { controls: [...panel.querySelectorAll('input, select, textarea')].filter(c => c.checkVisibility()).map(c => `${c.type}: ${said(c)}`), nameless: found.violations.flatMap(v => v.nodes.map(n => `${v.id}: ${n.html.replace(/\s+/g, ' ').slice(0, 120)}`)) };
    });
  }

  try {
    const [admin, user, pass, submit] = wp
      ? [`${base}/wp-login.php`, '#user_login', '#user_pass', '#wp-submit']
      : [`${base}/administrator/index.php`, '#mod-login-username', '#mod-login-password', '#btn-login-submit'];
    await page.setViewportSize({ width: 1400, height: 900 });
    await page.emulateMedia({ reducedMotion: 'reduce' }); // the editor's own preference must not freeze the preview
    await page.goto(admin);
    if (await page.locator(user).count()) {
      // WordPress puts the focus into the user field 200 ms after its login page was read. A fill that is under way at that
      // moment types into that field, and the form, with an empty password, is not sent. So: fill until both hold their text.
      const values = [[user, 'admin'], [pass, 'yootheme-local-123']];
      for (let filled = false, tries = 0; !filled && tries < 5; tries++) {
        for (const [field, value] of values) await page.fill(field, value);
        filled = await page.evaluate(values => values.every(([field, value]) => document.querySelector(field)?.value === value), values);
      }
      await page.click(submit);
      await page.locator(user).waitFor({ state: 'detached', timeout: 30000 });
    }

    // The element. Not saved: the public page keeps its layout.
    await open('builder');
    const preview = page.frameLocator('iframe').first(), toggles = preview.locator('[data-motion-toggle]');
    await toggles.first().waitFor({ timeout: 30000 });
    check('preview: button visible', await toggles.first().locator('button').isVisible());
    check('preview: animations untouched', await preview.locator('html').evaluate(() => !window.yoolabMotion));
    const before = await toggles.count();
    // The element list is drawn again while the preview loads: a click during that is lost, so repeat it.
    const search = page.getByRole('searchbox').first();
    for (let i = 0; i < 12 && !await search.isVisible(); i++) {
      await page.getByRole('link', { name: 'Add Element', exact: true }).last().click({ timeout: 5000 }).catch(() => {});
      await search.waitFor({ timeout: 3000 }).catch(() => {});
    }
    if (!await search.isVisible()) check('picker opens', false, (await page.locator('body').innerText()).replace(/\s+/g, ' ').slice(0, 600));
    await page.getByRole('searchbox').first().fill('Motion');
    const icon = page.getByRole('img', { name: 'Motion Toggle' });
    await icon.waitFor({ timeout: 10000 });
    check('picker: icon in the Yoolab colour', await icon.evaluate(e => getComputedStyle(e.querySelector('circle')).stroke === 'rgb(79, 91, 240)'));
    await icon.locator('xpath=..').locator('a').first().click();
    await toggles.nth(before).waitFor({ timeout: 10000 });
    await page.locator('.yo-builder-element:has(:text-is("Motion Toggle"))').last().locator(':scope > a[aria-label="Edit"]').click();
    const style = page.locator('select:has(option:text-is("Icon only"))').first();
    await style.waitFor({ timeout: 10000 }); await style.selectOption({ label: 'Icon only' });
    const element = await names(style); // the fields after these three are YOOtheme's
    check('element: every field of its own has a name for a screen reader', ['select-one: Style', 'text: Pause label', 'text: Play label'].every(n => element.controls.includes(n)), element);
    check('preview: new element follows its style field', await toggles.nth(before).locator('button.uk-icon-button').waitFor({ timeout: 10000 }).then(() => true, () => false));

    // The settings panel. A fresh page, so the unsaved element is gone.
    page.on('dialog', d => d.accept().catch(() => {}));
    await open('settings');
    await text('Motion Control').last().click();
    const box = label => page.getByRole('checkbox', { name: label });
    await box('Parallax').waitFor({ timeout: 15000 });
    const kinds = ['Slideshow and slider autoplay, slow zoom', 'Background and autoplay videos', 'Parallax', 'Entrance animations', 'Smooth scrolling'];
    const on = []; for (const k of kinds) on.push(await box(k).isChecked());
    check('panel: everything ticked before the first save', on.every(Boolean), on);
    const labels = await page.locator('input[type="text"]:visible').evaluateAll(l => l.map(e => e.value));
    check('panel: default labels shown', labels.includes('Pause animations') && labels.includes('Play animations'), labels);
    const panel = await names(box('Parallax'));
    check('panel: every field has a name for a screen reader', !panel.nameless.length && JSON.stringify(panel.controls) === JSON.stringify([...kinds.map(k => `checkbox: ${k}`), 'text: Header button: pause label', 'text: Header button: play label']), panel);
    await box('Background and autoplay videos').uncheck();

    const pause = page.locator('input:visible').and(page.locator('input:not([type="checkbox"])')).first();
    await pause.fill('Stop it'); await pause.press('Tab');

    // The header field, next to YOOtheme's own positions.
    for (const back of ['Settings', 'Layout']) {
      if (back === 'Layout') { await text('Layout').first().click(); await text('Header').first().click(); } else { await text(back).first().click(); await text('Back').first().click(); }
      await page.waitForTimeout(500);
    }
    const position = page.locator('select:has(option[value="navbar:end"])').last();
    const label = await position.evaluate(e => { let n = e; while (n && !/motion toggle/i.test(n.innerText.split('\n').slice(0, 2).join())) n = n.parentElement; return !!n; });
    check('header panel: Motion Toggle position', label);
    check('header panel: the position has a name for a screen reader', await position.getAttribute('aria-label') === 'Motion Toggle', await names(position));
    await position.selectOption({ label: 'Navbar End' });
    check('preview: button in the header', await preview.locator('header [data-motion-toggle], .tm-header [data-motion-toggle]').first().waitFor({ state: 'attached', timeout: 20000 }).then(() => true, () => false));

    const save = page.getByRole('button', { name: 'Save', exact: true }).first();
    // YOOtheme takes the button away first and sends the settings after that. Only the answer says that they are stored: on a busy
    // machine the public page was read before, and still had the old ones.
    const answer = page.waitForResponse(r => r.request().method() === 'POST' && /[?&](yootheme|p)=customizer\b/.test(r.url()), { timeout: 30000 }).then(r => r.status(), () => 'no answer');
    await save.click();
    const status = await answer, gone = await save.waitFor({ state: 'hidden', timeout: 20000 }).then(() => true, () => false);
    check('saved', status === 200 && gone, { status, gone });
    const html = await (await page.request.get(url)).text();
    const head = (html.match(/<script[^>]*id="yoolab-motion"[^>]*>[\s\S]*?<\/script>/) || [''])[0];
    check('public page: videos may move, the rest stops', head.includes('slides parallax entrance scroll') && !head.includes('videos parallax'), head.slice(0, 200));
    check('public page: header button with the saved label', /<header[\s\S]*?data-pause="Stop it"[\s\S]*?<\/header>/.test(html));
  } catch (e) { check('flow completed', false, e.message.slice(0, 300)); }
  check('no script errors', !errors.length, errors);
  await page.close();
  return JSON.stringify(results);
}
