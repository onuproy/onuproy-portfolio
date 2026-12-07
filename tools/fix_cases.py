# Swap CSS mockups in case study cards for real screenshots. Run after fix_seo.py:  python3 fix_cases.py <site_dir>
import sys, re, os
P = os.path.join(sys.argv[1], 'index.html'); s = open(P, encoding='utf-8').read()
cases = [('Handball Diddeleng','hbd','sports club website and shop'),('Lux-Immo','lux-immo','real estate website'),
         ('Max Kremer Photography','maxkremer','photography portfolio website'),('Foto Box','foto-box','photo booth rental website')]
for name, slug, kind in cases:
    pat = re.compile(r'(<div class="mock" style="[^"]*") role="img" aria-label="Illustration of the ' + re.escape(name) +
                     r' website">(.*?)<div class="pg">.*?</div>\n      </div></div></div>', re.S)
    m = pat.search(s); assert m, name
    alt = f'Homepage of {name}, a {kind} in Luxembourg built with WordPress by Onup Roy'
    pos = ' style="object-position:8% top"' if slug == 'hbd' else ''
    new = (f'{m.group(1)}>{m.group(2)}<img class="shot"{pos} src="assets/case-{slug}.webp" width="1568" height="698" '
           f'loading="lazy" decoding="async" alt="{alt}">\n      </div></div></div>')
    s = s[:m.start()] + new + s[m.end():]
s = s.replace('.mock .pg{', '.case .mock img.shot{position:relative;inset:auto;flex:1;min-height:0;width:100%;height:auto;object-fit:cover;object-position:center top}\n.mock .pg{', 1)
s = s.replace('dpr = Math.min(devicePixelRatio||1, 2);', 'dpr = Math.min(devicePixelRatio||1, innerWidth<900 ? 1 : 2);')  # mobile perf: hero canvas at 1x
open(P, 'w', encoding='utf-8').write(s); print('ok')
