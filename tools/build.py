import re, sys
src = open('/home/claude/build/template.html', encoding='utf-8').read()
s = src

def cut(s, start, end, repl='', keep_end=True):
    a = s.index(start); b = s.index(end, a)
    return s[:a] + repl + (s[b:] if keep_end else s[b+len(end):])

def rep(s, old, new, count=1):
    n = s.count(old)
    assert n >= 1, ('missing', old[:80])
    if count == 1: assert n == 1, ('ambiguous', n, old[:80])
    return s.replace(old, new)

# ── head
s = rep(s, '<title>Jan Mráz · UX/UI Designer</title>', '<title>Onup Roy · WordPress &amp; Front-End Developer</title>\n<meta name="claude:search" content="A cinematic, scroll-driven personal portfolio for a WordPress and front-end developer. Visitors move a hover reveal over a portrait, then scroll through story chapters, client case studies, services, numbers and contact links. Light and dark sections with blue to violet gradients, in the style of an Apple product page.">')
s = rep(s, '<meta name="description" content="Jan Mráz — UX/UI designer, content creator and co-founder of Atheros, based in Prague.">',
        '<meta name="description" content="Onup Roy, senior WordPress and front-end developer in Dhaka. 7+ years, 420+ websites, custom themes, WooCommerce and Elementor.">')

# ── remove Atheros CSS, bros CSS
s = cut(s, '/* ═════════ ATHEROS · full-screen 3D mark', '/* ───────── RESPONSIVE')
s = cut(s, '/* 02 · atheros: three brothers come together */', '/* 03 · community')
for l in ['  .bros{width:min(88vw,360px)}\n','  .bros .tag{display:none}\n','  .bro .sig{height:22px}\n','  .bro figcaption b{font-size:14px}\n','  .bro figcaption span{font-size:10px}\n']:
    s = rep(s, l, '')

# extra CSS for new bits
EXTRA_CSS = r'''
/* ═════════ ONUP ADDITIONS ═════════ */
.mock{position:absolute;inset:0;background:#fff;display:flex;flex-direction:column;color:#141418}
.mock .bar{flex:0 0 auto;display:flex;align-items:center;gap:10px;padding:14px 16px;background:#f2f2f5;border-bottom:1px solid rgba(0,0,0,.06)}
.mock .bar .dots{display:flex;gap:6px}.mock .bar .dots i{width:10px;height:10px;border-radius:50%;display:block}
.mock .bar .url{flex:1;text-align:center;font-size:13px;font-weight:600;color:#55555c;background:#fff;border-radius:8px;padding:6px 10px}
.mock .pg{flex:1;position:relative;padding:5% 6%;display:flex;flex-direction:column;gap:4%}
.mock .nav{display:flex;align-items:center;justify-content:space-between}
.mock .nav b{font-size:clamp(12px,1.4vw,17px);letter-spacing:-.02em}
.mock .nav span{display:flex;gap:10px}.mock .nav span i{width:38px;height:6px;border-radius:3px;background:#dcdce4;display:block}
.mock .hero-b{flex:0 0 44%;border-radius:18px;background:var(--mk);position:relative;overflow:hidden;display:flex;flex-direction:column;justify-content:flex-end;padding:6%;color:#fff}
.mock .hero-b::after{content:"";position:absolute;inset:0;background:radial-gradient(circle at 80% 10%,rgba(255,255,255,.35),transparent 55%)}
.mock .hero-b small{font-size:clamp(10px,1vw,12px);font-weight:600;letter-spacing:.12em;text-transform:uppercase;opacity:.85;position:relative;z-index:1}
.mock .hero-b strong{font-size:clamp(20px,3vw,40px);letter-spacing:-.04em;line-height:1;margin-top:8px;position:relative;z-index:1}
.mock .row3{flex:1;display:grid;grid-template-columns:repeat(3,1fr);gap:4%}
.mock .row3 > div{border-radius:14px;background:#f4f4f7;position:relative;overflow:hidden}
.mock .row3 > div::before{content:"";position:absolute;left:0;right:0;top:0;height:55%;background:var(--mk);opacity:.28}
.mock .row3 > div::after{content:"";position:absolute;left:10%;right:30%;bottom:16%;height:7px;border-radius:4px;background:#c9c9d2;box-shadow:0 -14px 0 #141418}
.mock .tagm{position:absolute;right:5%;top:22%;font-size:12px;font-weight:600;padding:8px 12px;border-radius:999px;background:#fff;box-shadow:0 12px 30px -12px rgba(0,0,0,.35);opacity:clamp(0,calc((var(--p) - .35) * 5),1)}
.case .visit{display:inline-flex;align-items:center;gap:8px;margin-top:26px;font-size:15px;font-weight:600;border-bottom:1.5px solid currentColor;padding-bottom:3px}
.case .visit svg{width:14px;height:14px}
.more{padding:110px 0 0}
.more-list{display:flex;flex-wrap:wrap;gap:10px;margin-top:34px}
.more-list a{font-size:15px;font-weight:600;padding:12px 18px;border-radius:999px;background:var(--soft);transition:background .3s,color .3s}
.more-list a:hover{background:var(--ink);color:#fff}
@media (max-width:900px){.prompt-stage{width:100%;min-width:0}.tools{flex-wrap:wrap}.prompt{font-size:14px}}
.bmk{display:inline-grid;place-items:center;border-radius:50%;color:#fff;font-weight:700;font-style:normal;line-height:1}
.tools .bmk{width:16px;height:16px;font-size:9px}
.facts .bm .bmk{width:22px;height:22px;font-size:11px}
'''
s = rep(s, '/* ───────── RESPONSIVE', EXTRA_CSS + '\n/* ───────── RESPONSIVE')

# ── sprite: logo, flags, brands, socials
LOGO_D = 'M566 96A470 470 0 1 1 566 1036A470 470 0 1 1 566 96ZM566 266A300 300 0 1 0 566 866A300 300 0 1 0 566 266ZM802 72H952L330 1060H180Z'
s = re.sub(r'<symbol id="logo" viewBox="0 0 1132 1132"><path d="[^"]+"/></symbol>',
           f'<symbol id="logo" viewBox="0 0 1132 1132"><path d="{LOGO_D}"/></symbol>', s)
# drop unused flags/brands/atheros symbols
s = re.sub(r'\s*<symbol id="(fl-un|fl-ch|fl-cz|fl-ng|fl-th|fl-jp|fl-br|br-claude|br-figma|br-higgsfield|ath-hex|ath-a|ath-iso|so-instagram|so-tiktok|so-youtube|so-threads)".*?</symbol>', '', s, flags=re.S)
s = re.sub(r'\s*<linearGradient id="athGrad".*?</linearGradient>', '', s, flags=re.S)
NEW_SYM = '''
  <symbol id="fl-bd" viewBox="0 0 30 30"><rect width="30" height="30" fill="#006a4e"/><circle cx="13.5" cy="15" r="7" fill="#f42a41"/></symbol>
  <symbol id="fl-lu" viewBox="0 0 30 30"><rect width="30" height="10" fill="#ed2939"/><rect y="10" width="30" height="10" fill="#fff"/><rect y="20" width="30" height="10" fill="#00a1de"/></symbol>
  <symbol id="fl-fr" viewBox="0 0 30 30"><rect width="10" height="30" fill="#002395"/><rect x="10" width="10" height="30" fill="#fff"/><rect x="20" width="10" height="30" fill="#ed2939"/></symbol>
  <symbol id="fl-gr" viewBox="0 0 30 30"><rect width="30" height="30" fill="#0d5eaf"/><path d="M0 5h30M0 11.7h30M0 18.3h30M0 25h30" stroke="#fff" stroke-width="3.3"/><rect width="15" height="15" fill="#0d5eaf"/><path d="M7.5 0v15M0 7.5h15" stroke="#fff" stroke-width="3"/></symbol>
  <symbol id="fl-my" viewBox="0 0 30 30"><rect width="30" height="30" fill="#fff"/><path d="M0 2h30M0 6.3h30M0 10.6h30M0 14.9h30M0 19.2h30M0 23.5h30M0 27.8h30" stroke="#cc0001" stroke-width="2.15"/><rect width="16" height="16" fill="#010066"/><circle cx="7" cy="8" r="4.6" fill="#fc0"/><circle cx="8.4" cy="8" r="3.8" fill="#010066"/></symbol>
  <symbol id="so-github" viewBox="0 0 24 24"><path fill="currentColor" d="M12 .297c-6.63 0-12 5.373-12 12 0 5.303 3.438 9.8 8.205 11.385.6.113.82-.258.82-.577 0-.285-.01-1.04-.015-2.04-3.338.724-4.042-1.61-4.042-1.61C4.422 18.07 3.633 17.7 3.633 17.7c-1.087-.744.084-.729.084-.729 1.205.084 1.838 1.236 1.838 1.236 1.07 1.835 2.809 1.305 3.495.998.108-.776.417-1.305.76-1.605-2.665-.3-5.466-1.332-5.466-5.93 0-1.31.465-2.38 1.235-3.22-.135-.303-.54-1.523.105-3.176 0 0 1.005-.322 3.3 1.23.96-.267 1.98-.399 3-.405 1.02.006 2.04.138 3 .405 2.28-1.552 3.285-1.23 3.285-1.23.645 1.653.24 2.873.12 3.176.765.84 1.23 1.91 1.23 3.22 0 4.61-2.805 5.625-5.475 5.92.42.36.81 1.096.81 2.22 0 1.606-.015 2.896-.015 3.286 0 .315.21.69.825.57C20.565 22.092 24 17.592 24 12.297c0-6.627-5.373-12-12-12"/></symbol>
  <symbol id="so-fiverr" viewBox="0 0 24 24"><circle cx="12" cy="12" r="12" fill="currentColor" opacity=".18"/><text x="12" y="16.6" text-anchor="middle" font-family="Arial,Helvetica,sans-serif" font-weight="700" font-size="12.5" fill="currentColor">fi</text></symbol>
  <symbol id="so-mail" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"><rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/></g></symbol>
  <symbol id="so-phone" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z"/></symbol>'''
s = rep(s, '<symbol id="arrow" viewBox', NEW_SYM.strip() + '\n  <symbol id="arrow" viewBox')

# ── HERO
s = rep(s, '<img id="jan" src="assets/jan.png" alt="Jan Mráz, black and white portrait">',
        '<img id="jan" src="assets/me.png" alt="Onup Roy, black and white portrait">')
s = rep(s, '<div class="wordmark" aria-hidden="true">JAN MRÁZ</div>', '<div class="wordmark" aria-hidden="true">ONUP ROY</div>')
s = s.replace('aria-label="Jan Mráz, home"', 'aria-label="Onup Roy, home"')
s = s.replace('<a href="#learn">Learn</a>', '<a href="#learn">Reviews</a>')
s = rep(s, '<a href="#work">Work</a><a href="#prologue">About</a><a href="#ch-2016">Story</a>', '<a href="#work">Work</a><a href="#prologue">About</a><a href="#ch-2018">Story</a>')
s = rep(s, '<a href="#prologue">About</a><a href="#ch-2016">Story</a><a href="#work">Work</a>', '<a href="#prologue">About</a><a href="#ch-2018">Story</a><a href="#work">Work</a>')
s = rep(s, '<span class="k">Prague</span><b id="clock">4:30pm</b><i class="sep"></i><b id="date">26 November, 2026</b>',
        '<span class="k">Dhaka</span><b id="clock">9:30pm</b><i class="sep"></i><b id="date">7 December, 2026</b>')
s = rep(s, '<span class="eyebrow"><i class="dot"></i>UX/UI designer &amp; content creator · Prague</span>',
        '<span class="eyebrow"><i class="dot"></i>Sr. Web Developer · WordPress &amp; Front-End · Dhaka</span>')
s = rep(s, '<h1>Designing digital products, and teaching every lesson along the way</h1>',
        '<h1>420+ websites. One obsession: clean, fast code.</h1>')
s = rep(s, '        500k+ people learn with me\n', '        4.9 rating from 145 Fiverr reviews\n')
s = rep(s, '<a class="btn btn-ghost" href="https://learning.atheros.ai" target="_blank" rel="noopener">Learn with me</a>',
        '<a class="btn btn-ghost" href="https://www.fiverr.com/onuproy" target="_blank" rel="noopener">Hire me on Fiverr</a>')
s = rep(s, '<span class="lbl swap" id="cLbl">New tutorial</span>', '<span class="lbl swap" id="cLbl">Recent project</span>')
s = rep(s, '<span class="ttl swap" id="cTtl">Cinematic scroll sites with Claude × Higgsfield</span>',
        '<span class="ttl swap" id="cTtl">Handball Diddeleng · club site and shop</span>')
FIND = '''<ul>
        <li><a href="https://www.linkedin.com/in/onuproy/" target="_blank" rel="noopener"><svg><use href="#ring"/></svg><span>LinkedIn</span></a></li>
        <li><a href="https://github.com/onuproy" target="_blank" rel="noopener"><svg><use href="#ring"/></svg><span>GitHub</span></a></li>
        <li><a href="https://www.fiverr.com/onuproy" target="_blank" rel="noopener"><svg><use href="#ring"/></svg><span>Fiverr</span></a></li>
        <li><a href="https://www.facebook.com/onuproy0" target="_blank" rel="noopener"><svg><use href="#ring"/></svg><span>Facebook</span></a></li>
      </ul>'''
s = re.sub(r'<ul>\s*<li><a href="https://www.instagram.com/janm_ux/".*?</ul>', FIND, s, count=1, flags=re.S)
s = rep(s, '<span>10+ years in IT</span>\n    <span>Prague, Czechia</span>', '<span>7+ years in WordPress</span>\n    <span>Dhaka, Bangladesh</span>')

# ── PROLOGUE
s = rep(s, 'One goal, every day: get 1% better at UX/UI.', 'Diploma in Engineering, 2018 · BSc in CSE, 2024')
s = re.sub(r'<p class="scrub" id="scrub">.*?</p>',
  '<p class="scrub" id="scrub">Hey, I’m Onup. I am a WordPress and front-end developer from Dhaka. In seven years I have built more than 420 websites, from custom Elementor widgets to full WooCommerce stores, for clients in Bangladesh, Europe and beyond. I care about speed, clean code and sites that people enjoy using.</p>', s, count=1, flags=re.S)
s = rep(s, '<a class="btn-line begin" href="#ch-2016">', '<a class="btn-line begin" href="#ch-2018">')

# ── CHAPTERS: grab template blocks
def block(s, start, end):
    a = s.index(start); b = s.index(end, a); return s[a:b]
craft = block(s, '<!-- ═════════ 01 · FREELANCE', '<!-- ═════════ 02 · ATHEROS')
curve = block(s, '<!-- ═════════ 03 · COMMUNITY', '<!-- ═════════ 04 · UNITED NATIONS')
globe = block(s, '<!-- ═════════ 04 · UNITED NATIONS', '<!-- ═════════ 05 · NOW')
now   = block(s, '<!-- ═════════ 05 · NOW', '<!-- ═════════ WORK')

# chapter 01 · Fiverr → globe
g = globe
g = rep(g, '<!-- ═════════ 04 · UNITED NATIONS ═════════ -->', '<!-- ═════════ 01 · FIVERR ═════════ -->')
g = rep(g, 'id="ch-2020" data-year="2020"', 'id="ch-2018" data-year="2018"')
g = rep(g, '<div class="ghost" aria-hidden="true">2020</div>', '<div class="ghost" aria-hidden="true">2018</div>')
g = rep(g, 'Chapter 04 · United Nations', 'Chapter 01 · Freelance')
g = rep(g, '<div class="year rv">2020</div>', '<div class="year rv">2018</div>')
g = rep(g, '<h2 class="rv">Designing for the whole world.</h2>', '<h2 class="rv">Clients across the world.</h2>')
g = re.sub(r'<p class="rv">Working as a UX designer.*?</p>',
  '<p class="rv">In 2018 I started taking WordPress and front-end projects on Fiverr. Since then I have turned Figma, XD and even blurry JPG designs into clean, responsive sites for clients from Europe to Asia.</p>', g, flags=re.S)
g = rep(g, '<div><b>UX</b><span>Designer</span></div><div><b>Global</b><span>Audience</span></div>',
        '<div><b>4.9</b><span>Fiverr rating</span></div><div><b>145</b><span>Client reviews</span></div>')
g = rep(g, '<span>Many countries</span><span>Many languages</span><span>One interface</span>',
        '<span>Luxembourg</span><span>France</span><span>Greece</span><span>Malaysia</span><span>India</span><span>Kenya</span>')

# chapter 02 · Coder IT → craft
c = craft
c = rep(c, '<!-- ═════════ 01 · FREELANCE ═════════ -->', '<!-- ═════════ 02 · CODER IT ═════════ -->')
c = rep(c, 'id="ch-2016" data-year="2016"', 'id="ch-2019" data-year="2019"')
c = rep(c, '<div class="ghost" aria-hidden="true">2016</div>', '<div class="ghost" aria-hidden="true">2019</div>')
c = rep(c, 'Chapter 01 · Freelance', 'Chapter 02 · Coder IT Solution')
c = rep(c, '<div class="year rv">2016</div>', '<div class="year rv">2019</div>')
c = rep(c, '<h2 class="rv">Learning the craft, one client at a time.</h2>', '<h2 class="rv">Custom themes, built to sell.</h2>')
c = re.sub(r'<p class="rv">I started out as a freelance.*?</p>',
  '<p class="rv">In 2019 I joined Coder IT Solution as a front-end and WordPress developer. I build custom e-commerce themes and Elementor widgets, and I care that every one of them is fast, stable and easy to scale.</p>', c, flags=re.S)
c = rep(c, '<div><b>UX + UI</b><span>From research to pixels</span></div><div><b>Prague</b><span>Home base</span></div>',
        '<div><b>Themes</b><span>Custom e-commerce</span></div><div><b>Widgets</b><span>Custom Elementor</span></div>')
c = rep(c, '<span class="file">Client project · Mobile app</span>', '<span class="file">Client store · WooCommerce theme</span>')
c = rep(c, '>J</i><i style="background:#ff5fc8">C</i>', '>O</i><i style="background:#ff5fc8">C</i>')
c = rep(c, '<div class="row" data-f="0"><i></i>Onboarding</div><div class="row sub">Illustration</div><div class="row sub">Get started</div>',
        '<div class="row" data-f="0"><i></i>Home</div><div class="row sub">Hero banner</div><div class="row sub">Shop now</div>')
c = rep(c, '<div class="row" data-f="1"><i></i>Home</div><div class="row sub">Balance card</div><div class="row sub">Activity</div>',
        '<div class="row" data-f="1"><i></i>Shop</div><div class="row sub">Product grid</div><div class="row sub">Filters</div>')
c = rep(c, '<div class="row" data-f="2"><i></i>Checkout</div><div class="row sub">Product</div><div class="row sub">Pay button</div>',
        '<div class="row" data-f="2"><i></i>Checkout</div><div class="row sub">Cart</div><div class="row sub">Place order</div>')
c = rep(c, '<em>Component</em><span>Get started</span>', '<em>Elementor widget</em><span>Product card</span>')
c = rep(c, 'Love it, let’s ship it!', 'Looks great, let’s go live!')
c = rep(c, '<b>Jan</b>', '<b>Onup</b>')
c = c.replace('curJan', 'curOnup')

# chapter 03 · BSc → curve
u = curve
u = rep(u, '<!-- ═════════ 03 · COMMUNITY ═════════ -->', '<!-- ═════════ 03 · UNIVERSITY ═════════ -->')
u = rep(u, 'id="ch-2019" data-year="2019"', 'id="ch-2021" data-year="2021"')
u = rep(u, '<div class="ghost" aria-hidden="true">1%</div>', '<div class="ghost" aria-hidden="true">CSE</div>')
u = rep(u, 'Chapter 03 · Community', 'Chapter 03 · University')
u = rep(u, '<div class="year rv">2019</div>', '<div class="year rv">2021</div>')
u = rep(u, '<h2 class="rv">1% better, <span class="grad-text">every single day.</span></h2>', '<h2 class="rv">Learning while <span class="grad-text">building.</span></h2>')
u = re.sub(r'<p class="rv">I started sharing one small.*?</p>',
  '<p class="rv">Next to client work, I studied for a BSc in Computer Science and Engineering at European University of Bangladesh from 2021 to 2024. I finished with a 3.92 CGPA, and the theory made my everyday code better.</p>', u, flags=re.S)
u = rep(u, '<div><b>500k+</b><span>Across social media</span></div><div><b>15k+</b><span>Learning members</span></div>',
        '<div><b>3.92</b><span>CGPA out of 4.0</span></div><div><b>BSc</b><span>Computer Science</span></div>')
u = rep(u, '<span>Daily tips</span>', '<span>Daily practice</span>')
u = rep(u, '<i class="step" style="--at:.3">Instagram</i><i class="step" style="--at:.42">LinkedIn</i><i class="step" style="--at:.54">TikTok</i><i class="step" style="--at:.66">YouTube</i><i class="step" style="--at:.78">Atheros Learning</i>',
        '<i class="step" style="--at:.3">HTML &amp; CSS</i><i class="step" style="--at:.42">JavaScript</i><i class="step" style="--at:.54">PHP</i><i class="step" style="--at:.66">React</i><i class="step" style="--at:.78">WordPress</i>')

# chapter 04 · Now → prompt
WP = '<i class="bmk" style="background:#21759b">W</i>'
EL = '<i class="bmk" style="background:#92003b">E</i>'
WO = '<i class="bmk" style="background:#7f54b3">W</i>'
RE = '<i class="bmk" style="background:#149eca">R</i>'
n = now
n = rep(n, 'Chapter 05 · Today', 'Chapter 04 · Today')
n = rep(n, '<div class="ghost" aria-hidden="true">AI</div>', '<div class="ghost" aria-hidden="true">420+</div>')
n = rep(n, '<h2 class="rv">Designing <span class="grad-text">with AI</span>, not around it.</h2>', '<h2 class="rv"><span class="grad-text">420+ websites</span>, and counting.</h2>')
n = re.sub(r'<p class="rv">Today I explore.*?</p>',
  '<p class="rv">Today I build WordPress themes, WooCommerce shops, Elementor and WPBakery sites, Webflow sites and React front ends. Speed optimization is part of every project, not an extra.</p>', n, flags=re.S)
n = re.sub(r'<div class="facts rv brands">.*?</div></div>\n',
  f'<div class="facts rv brands"><div><i class="bm">{WP}</i><b>WordPress</b><span>Themes</span></div><div><i class="bm">{EL}</i><b>Elementor</b><span>Widgets</span></div><div><i class="bm">{RE}</i><b>React</b><span>Next.js</span></div></div>\n', n, flags=re.S)
n = re.sub(r'<div class="tools">.*?</div>\n',
  f'<div class="tools"><span>{WP}WordPress</span><span>{EL}Elementor</span><span>{WO}WooCommerce</span></div>\n', n, count=1, flags=re.S)

chapters = g + c + u + n
a = s.index('<!-- ═════════ 01 · FREELANCE'); b = s.index('<!-- ═════════ WORK')
s = s[:a] + chapters + s[b:]

# ── WORK
cases = [
 ('hbd', 'hbd.lu', 'Handball Diddeleng', 'Sports club website and shop · WordPress', 'The official site of a Luxembourg handball club: team pages, training times, match schedule and results, membership sign-up, sponsors and a WooCommerce fan shop.', ['Custom theme','WooCommerce','Club pages','Luxembourgish'], 'linear-gradient(135deg,#00c2ff,#3d7bff)', '#eaf6ff', '#0a1a2e', 'Match schedule'),
 ('luximmo', 'lux-immo.lu', 'Lux-Immo', 'Real estate agency · Custom WordPress theme', 'A property site for a real estate agency in Esch-Belval. Houses, apartments and rentals by category, a rental application form and clear fee pages in French, German and Luxembourgish.', ['Custom theme','Property listings','Forms','Multilingual'], 'linear-gradient(135deg,#3d7bff,#6b4dff)', '#eef0ff', '#14123a', 'Property listings'),
 ('maxkremer', 'maxkremer.lu', 'Max Kremer Photography', 'Photo and video studio · WordPress &amp; WooCommerce', 'A portfolio site for a Luxembourg photographer, with a works gallery, appointment booking and gift cards that customers can buy online.', ['Portfolio','Booking','Gift cards','WooCommerce'], 'linear-gradient(135deg,#1a1a22,#4f63ff)', '#f2f2f6', '#141418', 'Book a shoot'),
 ('fotobox', 'foto-box.lu', 'Foto Box', 'Photo booth rental · WordPress', 'A rental site for a photo booth business: booths, props, backdrops and personalised prints, with product categories and a clear booking call to action.', ['Rentals','Product catalogue','Booking','Luxembourgish'], 'linear-gradient(135deg,#00c2ff,#7b4dff)', '#effaff', '#0c1a24', 'Book now'),
]
N = len(cases)
work = '''  <!-- ═════════ WORK ═════════ -->
  <div class="wrap" id="work">
    <section class="work-intro">
      <div class="rv">
        <span class="eyebrow"><i class="dot"></i>Selected work</span>
        <h2 class="h2">Real sites for real businesses, built to load fast.</h2>
      </div>
      <p class="rv">Four recent WordPress builds for clients in Luxembourg: a sports club, a real estate agency, a photographer and a photo booth rental.</p>
    </section>
  </div>
'''
for i,(cid,dom,name,cat,desc,chips,mk,bg,fg,tag) in enumerate(cases):
    chips_h = ''.join(f'<span>{x}</span>' for x in chips)
    work += f'''
  <section class="case" id="case-{cid}" style="--bg:{bg};--fg:{fg};--halo:radial-gradient(circle,#3d7bff,#00c2ff 55%,transparent 72%);--shadow:rgba(30,80,200,.45)">
    <div class="stick">
      <div class="copyc">
        <div class="num">0{i+1} / 0{N}</div>
        <h3>{name}</h3>
        <div class="cat">{cat}</div>
        <p>{desc}</p>
        <div class="chips">{chips_h}</div>
        <a class="visit" href="https://{dom}/" target="_blank" rel="noopener">Visit {dom} <svg><use href="#arrow-ur"/></svg></a>
      </div>
      <div class="media"><div class="halo"></div><div class="vcard"><div class="mock" style="--mk:{mk}" role="img" aria-label="Illustration of the {name} website">
        <div class="bar"><span class="dots"><i style="background:#ff5f57"></i><i style="background:#febc2e"></i><i style="background:#28c840"></i></span><span class="url">{dom}</span></div>
        <div class="pg"><div class="nav"><b>{name}</b><span><i></i><i></i><i></i></span></div>
          <div class="hero-b"><small>{cat.split(' · ')[0]}</small><strong>{name}</strong></div>
          <div class="row3"><div></div><div></div><div></div></div>
          <span class="tagm">{tag}</span></div>
      </div></div></div>
      <div class="progress"><i></i></div>
    </div>
  </section>
'''
more = ['mikekremer.lu','cliqo.lu','cliqomat.lu','kiddyevent.lu','cad-power.lu','nskids.lu','mdb.lu','coiffureexclusive.lu','sportkine.lu']
work += '''
  <div class="wrap">
    <section class="more">
      <div class="rv">
        <span class="eyebrow"><i class="dot"></i>More sites I built</span>
        <h2 class="h2">A few more from Luxembourg.</h2>
      </div>
      <div class="more-list rv">''' + ''.join(f'<a href="https://{d}/" target="_blank" rel="noopener">{d}</a>' for d in more) + '''</div>
    </section>
  </div>

'''
a = s.index('  <!-- ═════════ WORK'); b = s.index('  <!-- ═════════ SERVICES')
s = s[:a] + work + s[b:]

# ── SERVICES
s = rep(s, '<h2 class="h2">From the first question to the final pixel.</h2>', '<h2 class="h2">From the first design file to a fast, live site.</h2>')
svc = [('Product &amp; UX strategy','Find the problem worth solving and the shortest path to solving it.','WordPress themes','Custom themes built from your design, fast and easy to edit.'),
       ('UX research','Interviews, testing and analysis that replace opinions with evidence.','E-commerce shops','WooCommerce stores with clean product pages and a smooth checkout.'),
       ('Brand identity','Logos, type and colour systems with a clear point of view.','Speed optimization','Better Core Web Vitals and faster load times on any WordPress site.'),
       ('UI design','Interfaces that look sharp and stay consistent as the product grows.','Elementor &amp; WPBakery','Custom widgets and full site builds, including Divi.'),
       ('Prototypes &amp; motion','Interactive prototypes and UI motion you can feel before it’s built.','Webflow websites','Responsive Webflow sites with tidy, reusable components.'),
       ('UX audits &amp; consulting','A clear, prioritised list of what to fix, and why it matters.','React &amp; Next.js','Front ends with React, REST APIs and headless CMS setups.')]
for oh,op,nh,np in svc:
    s = rep(s, f'<h4>{oh}</h4><p>{op}</p>', f'<h4>{nh}</h4><p>{np}</p>')
# speed glyph instead of logo glyph
s = rep(s, '<svg viewBox="-60 -60 1252 1252" fill="currentColor"><use href="#logo"/></svg>',
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>')
# code glyph for React (replace motion cursor glyph)
s = rep(s, '<svg viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"><path d="M5 3l6 16 2.3-6.7L20 10z"/></svg></span></span><h4>Webflow',
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M3 9h18"/></svg></span></span><h4>Webflow')
s = rep(s, '<path d="M9 11l3 3 8-8"/><path d="M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9"/>', '<path d="m8 8-4 4 4 4M16 8l4 4-4 4M13.5 5l-3 14"/>')

# ── NUMBERS + review callout
s = rep(s, '<h2 class="h2 rv" style="margin-top:22px">A community built from the ground up, one tip at a time.</h2>',
        '<h2 class="h2 rv" style="margin-top:22px">Seven years of shipping, one site at a time.</h2>')
s = re.sub(r'<div class="stats">.*?</div>\n      </div>',
  '''<div class="stats">
          <div class="stat"><b data-to="7" data-suffix="+">0</b><span>Years with WordPress</span></div>
          <div class="stat"><b data-to="420" data-suffix="+">0</b><span>Websites built</span></div>
          <div class="stat"><b data-to="145" data-suffix="">0</b><span>Fiverr reviews</span></div>
          <div class="stat"><b data-to="13" data-suffix="">0</b><span>Sites for Luxembourg clients</span></div>
        </div>
      </div>''', s, count=1, flags=re.S)
s = rep(s, '<span class="eyebrow"><i class="dot"></i>Atheros Learning</span>', '<span class="eyebrow"><i class="dot"></i>Client review · Fiverr</span>')
s = rep(s, '<h3 style="margin-top:18px">Learn UX/UI with me, <span class="grad-text">1% at a time.</span></h3>',
        '<h3 style="margin-top:18px">“Perfect job everytime. <span class="grad-text">Real pro in CSS.</span>”</h3>')
s = rep(s, '<p>Courses and resources I build with my brothers for designers who want to grow. Join more than 15,000 members already learning.</p>',
        '<p>myteam, Malaysia, 5 stars. One of 145 reviews on Fiverr, with a 4.9 average rating.</p>')
s = rep(s, '<a class="btn btn-dark" href="https://learning.atheros.ai" target="_blank" rel="noopener">Start learning',
        '<a class="btn btn-dark" href="https://www.fiverr.com/onuproy" target="_blank" rel="noopener">Read all reviews')

# ── CONTACT / socials
s = rep(s, '<span class="eyebrow"><i class="dot"></i>Follow along</span>', '<span class="eyebrow"><i class="dot"></i>Contact</span>')
s = rep(s, '<h2 class="h2">Daily UX/UI tips, wherever you scroll.</h2>', '<h2 class="h2">Find me here, or just say hello.</h2>')
def srow(href, glyph, name, sub, ext=True):
    t = ' target="_blank" rel="noopener"' if ext else ''
    return f'        <a class="srow rv" href="{href}"{t}><i class="sico" aria-hidden="true"><i class="blob"></i><i class="glass"><svg><use href="#so-{glyph}"/></svg></i></i><b>{name}</b><span>{sub}</span><i class="go"><svg><use href="#arrow"/></svg></i></a>\n'
rows = (srow('mailto:anupme01@gmail.com','mail','Email','anupme01@gmail.com',False) +
        srow('tel:+8801738654752','phone','Phone','+880 1738-654752',False) +
        srow('https://www.linkedin.com/in/onuproy/','linkedin','LinkedIn','in/onuproy') +
        srow('https://github.com/onuproy','github','GitHub','@onuproy') +
        srow('https://www.fiverr.com/onuproy','fiverr','Fiverr','4.9 from 145 reviews') +
        srow('https://www.facebook.com/onuproy0','facebook','Facebook','onuproy0') +
        srow('https://x.com/onuproy','x','X','@onuproy'))
s = re.sub(r'<div class="social-list">\n.*?      </div>', '<div class="social-list">\n' + rows + '      </div>', s, count=1, flags=re.S)
s = rep(s, '<h2>Let’s make something<br><span class="grad-text">people love.</span></h2>', '<h2>Let’s build something<br><span class="grad-text">fast.</span></h2>')
s = rep(s, '<p>Have a product that deserves better design, or want to learn how to build one? Say hello.</p>',
        '<p>Need a new WordPress site, a WooCommerce shop or a faster one? Send me a message.</p>')
s = rep(s, '<a class="btn btn-dark" href="https://www.linkedin.com/in/jan-mraz/" target="_blank" rel="noopener">Message me on LinkedIn',
        '<a class="btn btn-dark" href="mailto:anupme01@gmail.com">Email me')
s = rep(s, '<span>© 2026 Jan Mráz · UX/UI designer, Prague</span>', '<span>© 2026 Onup Chandra Roy · WordPress &amp; front-end developer, Dhaka</span>')
s = rep(s, '<a href="#ch-2016">Story</a><a href="#services">Services</a><a href="https://learning.atheros.ai" target="_blank" rel="noopener">Atheros Learning</a>',
        '<a href="#ch-2018">Story</a><a href="#services">Services</a><a href="https://www.fiverr.com/onuproy" target="_blank" rel="noopener">Fiverr</a>')

# ── SCRIPT
s = rep(s, "const tz = 'Europe/Prague';", "const tz = 'Asia/Dhaka';")
s = re.sub(r"const slides = \[.*?\];", """const slides = [
    ['Recent project','Handball Diddeleng · club site and shop'],
    ['Real estate','Lux-Immo · custom WordPress theme'],
    ['Photography','Max Kremer · booking and gift cards'],
  ];""", s, count=1, flags=re.S)
# adapt glasses HUD to Onup's sunglasses (coords in the 1600px me.png)
s = rep(s, 'const IW = 2000, IH = 2000;', 'const IW = 1600, IH = 1600;')
s = rep(s, "const tilt = -.16;", "const tilt = -.04;")
s = rep(s, "const lenses = [{x:747,y:747,rx:146,ry:127},{x:1132,y:686,rx:142,ry:128}];", "const lenses = [{x:678,y:441,rx:66,ry:45},{x:831,y:434,rx:64,ry:46}];")
s = rep(s, "const u = w/706;", "const u = w/1270;\n    const lensPath = (cx,cy,rx,ry) => { o.save(); o.translate(cx,cy); o.rotate(tilt); o.roundRect(-rx,-ry,2*rx,2*ry,[ry*.2,ry*.2,ry*.6,ry*.6]); o.restore(); };")
s = rep(s, "o.beginPath(); o.moveTo(890*sx,652*sy); o.quadraticCurveTo(940*sx,618*sy,992*sx,630*sy);", "o.beginPath(); o.moveTo(744*sx,402*sy); o.quadraticCurveTo(755*sx,396*sy,767*sx,398*sy);")
s = rep(s, "[[[600,724],[556,716]],[[1272,610],[1312,602]]]", "[[[612,400],[596,404]],[[895,388],[912,386]]]")
s = s.replace("o.beginPath(); o.ellipse(cx,cy,rx,ry,tilt,0,Math.PI*2);", "o.beginPath(); lensPath(cx,cy,rx,ry);")
s = rep(s, "o.fillText('320 × 640', bx+bw*.5, by+bh+11.6*u);", "o.fillText('1440 × 900', bx+bw*.5, by+bh+11.6*u);")
s = rep(s, "o.save(); o.translate(940*sx, 598*sy); o.rotate(tilt*.8); o.fillText('1% BETTER EVERY DAY', 0, 0); o.restore();", "o.save(); o.translate(756*sx, 378*sy); o.rotate(tilt*.8); o.fillText('CLEAN, FAST CODE', 0, 0); o.restore();")
# chapter hooks
s = rep(s, "const c1 = document.getElementById('ch-2016');", "const c1 = document.getElementById('ch-2019');")
s = rep(s, "const jan = document.getElementById('curJan')", "const jan = document.getElementById('curOnup')")
s = rep(s, "['Onboarding', [", "['Home', [")
s = rep(s, "      ['Home', [[8,5,13,", "      ['Shop', [[8,5,13,")
s = cut(s, '  // 02 · three circles drift together into one studio', '  // 03 · the 1% curve')
s = rep(s, "const c3 = document.getElementById('ch-2019');", "const c3 = document.getElementById('ch-2021');")
s = rep(s, "const c4 = document.getElementById('ch-2020');", "const c4 = document.getElementById('ch-2018');")
s = re.sub(r"const pins = \[.*?\]\.map", """const pins = [
      ['Dhaka','bd',23.8,90.4],['Luxembourg','lu',49.6,6.1,'l'],['Athens','gr',37.98,23.7],
      ['Nairobi','ke',-1.3,36.8],['Kuala Lumpur','my',3.1,101.7]
    ].map""", s, count=1, flags=re.S)
s = rep(s, "const routes = [[0,2],[0,1],[2,3],[2,4],[2,5],[0,6],[6,7],[7,8],[5,6]];", "const routes = [[0,1],[0,2],[0,3],[0,4]];")
s = rep(s, "const rot = 1.35 - p*3.9; // spin from the Americas to Asia", "const rot = .35 - p*2.2; // spin from Europe to Asia")
s = rep(s, "msg = 'Design a cinematic, scroll-driven portfolio with a hover reveal'", "msg = 'Build a fast WooCommerce store with custom Elementor widgets'")
s = s.replace("while Jan (and later the client)", "while Onup (and later the client)")
s = s.replace("// which screen Jan is on", "// which screen Onup is on")

s = s.replace('id="jan"','id="me"').replace("getElementById('jan')","getElementById('me')")
s = re.sub(r'\bjan\b', 'onup', s)
s = rep(s, '--pw:min(76vw,1120px);', '--pw:min(62vw,920px);')
s = rep(s, '.hero-copy{max-width:560px}\n.hero-copy h1{font-size:clamp(36px,3.9vw,56px)}', '.hero-copy{max-width:520px}\n.hero-copy h1{font-size:clamp(36px,3.6vw,52px)}')
s = rep(s, 'const LOGO = { h:.9, top:-.06, ar:1 };', 'const LOGO = { h:.56, top:-.02, ar:1 };')
# ── palette: Electric → Ocean
pal = {'#ff5fc8':'#00c2ff','#8a5cff':'#2d9bff','#3d7bff':'#4f63ff','#2de0ff':'#7b4dff','#7b5cff':'#4f63ff',
       '#ff6fd0':'#00c2ff','#ff4fbf':'#00c2ff','#d34cff':'#1fb0ff','#9a5cff':'#2d9bff','#6a5cff':'#4f63ff','#1fa8ff':'#6a55ff',
       '#ffb3e2':'#b3ecff','#ffd1ec':'#d1f3ff','#ffe8f6':'#e6f7ff','#c9b6ff':'#b6d2ff','#ff9a6b':'#00c2ff','#c06bff':'#6b8bff','#fbeefa':'#eef6ff','#efe9ff':'#e9f4ff'}
s = re.sub(r'#[0-9a-fA-F]{6}\b', lambda m: pal.get(m.group(0).lower(), m.group(0)), s)
s = s.replace('255,95,200', '0,194,255').replace('138,92,255', '45,155,255').replace('255,111,208', '0,194,255')
open('/home/claude/site/index.html','w',encoding='utf-8').write(s)

bad = [w for w in ['Jan','Mráz','Mraz','Atheros','Prague','janm_ux','Matchday','STORS','Higgsfield','brothers','United Nations'] if re.search(r'\b'+w+r'\b', s)]
print('leftovers:', bad, len(s))
