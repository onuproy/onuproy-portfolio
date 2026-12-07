import { createRequire } from 'module';
const require = createRequire('/opt/node22/lib/node_modules/');
const { chromium } = require('playwright');
const [,, url, out, w, h, ...ps] = process.argv;
const b = await chromium.launch({ executablePath: '/usr/bin/google-chrome' });
const pg = await b.newPage({ viewport: { width: +w, height: +h } });
const errs = [];
pg.on('console', m => { if (m.type() === 'error') errs.push(m.text()); });
pg.on('pageerror', e => errs.push('PAGEERR ' + e.message));
await pg.goto(url, { waitUntil: 'networkidle' });
await pg.waitForTimeout(800);
for (const spec of ps) {
  // spec: name@selector@p  (p = fraction through pinned section) or name@hero@mx,my
  const [name, sel, val] = spec.split('@');
  if (sel === 'hero') {
    await pg.evaluate(() => scrollTo({ top: 0, behavior: 'instant' }));
    const [mx, my] = val.split(',').map(Number);
    await pg.mouse.move(mx * +w - 40, my * +h);
    await pg.mouse.move(mx * +w, my * +h, { steps: 8 });
    await pg.waitForTimeout(1300);
  } else {
    await pg.evaluate(([sel, p]) => {
      const el = document.querySelector(sel); const r = el.getBoundingClientRect();
      const top = scrollY + r.top + p * (el.offsetHeight - innerHeight);
      scrollTo({ top, behavior: 'instant' }); dispatchEvent(new Event('resize'));
    }, [sel, +val]);
    await pg.waitForTimeout(900);
  }
  await pg.screenshot({ path: `${out}/${name}.png` });
}
const ov = await pg.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
console.log('overflow', ov, 'errors', JSON.stringify(errs));
await b.close();
