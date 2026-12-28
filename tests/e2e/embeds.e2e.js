// Real YouTube and Vimeo background players (needs the internet): reads the <video> inside each player's frame.
// run.sh fills SITE, BASE_URL and PAGE.
async main => {
  const site = 'SITE', url = 'BASE_URL' + 'PAGE';
  const results = [];
  const check = (name, pass, detail = '') => results.push({ name: `${site} embeds ${name}`, pass: !!pass, detail: pass ? '' : JSON.stringify(detail) });
  const browser = main.context().browser();
  for (const reduce of [false, true]) {
    const ctx = await browser.newContext({ reducedMotion: reduce ? 'reduce' : 'no-preference', viewport: { width: 1280, height: 800 } });
    const page = await ctx.newPage();
    const show = (id, wait) => page.evaluate(id => document.getElementById(id).scrollIntoView({ block: 'center', behavior: 'instant' }), id).then(() => page.waitForTimeout(wait));
    const player = async (id, host) => {
      await show(id, 6000);
      const frame = page.frames().find(f => f.url().includes(host));
      if (!frame) return 'no frame';
      return frame.evaluate(async () => { const v = document.querySelector('video'); if (!v) return 'no video'; const t = v.currentTime; await new Promise(r => setTimeout(r, 1200)); return v.currentTime !== t ? 'moving' : 'still'; }).catch(e => e.message.slice(0, 80));
    };
    const all = async () => {
      const youtube = await player('t-youtube', 'youtube'), vimeo = await player('t-vimeo', 'vimeo');
      await show('t-native', 1500);
      return { youtube, vimeo, native: await page.evaluate(() => document.querySelector('#t-native video').paused ? 'still' : 'moving') };
    };
    const expect = async (name, want) => { const got = await all(); check(`${reduce ? 'reduced' : 'allowed'}: ${name}`, Object.values(got).every(v => v === want), got); };
    const press = () => page.evaluate(() => document.querySelector('#t-toggle button').click());
    try {
      await page.goto(url);
      await expect('start', reduce ? 'still' : 'moving');
      await press(); await expect('button', reduce ? 'moving' : 'still');
      await press(); await expect('button again', reduce ? 'still' : 'moving');
    } catch (e) { check(`${reduce ? 'reduced' : 'allowed'}: ran`, false, e.message.slice(0, 200)); } finally { await ctx.close(); }
  }
  return JSON.stringify(results);
}
