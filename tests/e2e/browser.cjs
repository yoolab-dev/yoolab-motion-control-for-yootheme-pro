// Runs a check file in Firefox or WebKit inside Playwright's image, with the contract of "playwright-cli run-code".
// Usage: node browser.cjs <firefox|webkit> <code file>; /pw is playwright-core.
const pw = require('/pw'); const fs = require('fs');
(async () => {
  const b = await pw[process.argv[2]].launch();
  const page = await (await b.newContext()).newPage();
  const fn = (0, eval)('(' + fs.readFileSync(process.argv[3], 'utf8') + ')');
  try { console.log(JSON.stringify(await fn(page))); } finally { await b.close(); }
})().catch(e => { console.error(e.message.slice(0, 800)); process.exit(1); });
