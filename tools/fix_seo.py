# Post-build QA/SEO fixes. Run after build.py:  python3 fix_seo.py <site_dir>
import sys, re, json, os
D = sys.argv[1]; P = os.path.join(D, 'index.html')
s = open(P, encoding='utf-8').read()
URL = 'https://onuproy.pro.bd/'
def rep(old, new, count=1):
    global s
    n = s.count(old)
    assert n >= 1, 'missing: ' + old[:80]
    s = s.replace(old, new) if count == 0 else s.replace(old, new, count)

# 1 leftover build meta
s = re.sub(r'\n<meta name="claude:search"[^>]*>', '', s)
# 2 title / description / canonical / OG / Twitter / icons / JSON-LD
title = 'Onup Roy | WordPress Developer in Dhaka, Bangladesh'
desc = ('Hire Onup Roy, a WordPress developer in Dhaka, Bangladesh. 7+ years and 420+ websites: '
        'custom themes, WooCommerce shops, Elementor sites and speed optimization.')
rep('<title>Onup Roy · WordPress &amp; Front-End Developer</title>', f'<title>{title}</title>')
s = re.sub(r'<meta name="description" content="[^"]*">', f'<meta name="description" content="{desc}">', s)
person = {
  "@context": "https://schema.org",
  "@graph": [
    {"@type": "Person", "@id": URL + "#person", "name": "Onup Chandra Roy", "alternateName": "Onup Roy",
     "jobTitle": "Senior WordPress Developer", "url": URL, "image": URL + "assets/og-image.jpg",
     "email": "mailto:anupme01@gmail.com", "telephone": "+8801738654752",
     "address": {"@type": "PostalAddress", "addressLocality": "Dhaka", "addressCountry": "BD"},
     "knowsAbout": ["WordPress", "WooCommerce", "Elementor", "WPBakery", "Webflow", "React", "Next.js", "Website speed optimization"],
     "sameAs": ["https://www.linkedin.com/in/onuproy/", "https://github.com/onuproy", "https://www.fiverr.com/onuproy",
                "https://www.facebook.com/onuproy0", "https://x.com/onuproy"]},
    {"@type": "WebSite", "@id": URL + "#website", "url": URL, "name": "Onup Roy", "publisher": {"@id": URL + "#person"}, "inLanguage": "en"}
  ]}
head_extra = f'''<link rel="canonical" href="{URL}">
<meta name="robots" content="index, follow">
<meta name="author" content="Onup Chandra Roy">
<meta name="theme-color" content="#0b0b0c">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Onup Roy">
<meta property="og:title" content="{title}">
<meta property="og:description" content="{desc}">
<meta property="og:url" content="{URL}">
<meta property="og:image" content="{URL}assets/og-image.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Onup Roy, WordPress developer in Dhaka, Bangladesh">
<meta property="og:locale" content="en_US">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@onuproy">
<meta name="twitter:title" content="{title}">
<meta name="twitter:description" content="{desc}">
<meta name="twitter:image" content="{URL}assets/og-image.jpg">
<link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
<link rel="preload" as="image" href="assets/me.webp" type="image/webp" fetchpriority="high">
<script type="application/ld+json">{json.dumps(person, ensure_ascii=False)}</script>
'''
rep('<link rel="icon" href="assets/logo.svg" type="image/svg+xml">\n',
    '<link rel="icon" href="assets/logo.svg" type="image/svg+xml">\n' + head_extra)

# 3 hero image: WebP with PNG fallback, fixed size, high priority
rep('<img id="me" src="assets/me.png" alt="Onup Roy, black and white portrait">',
    '<picture><source srcset="assets/me.webp" type="image/webp"><img id="me" src="assets/me.png" width="1600" height="1600" fetchpriority="high" decoding="async" alt="Onup Roy, WordPress developer in Dhaka, Bangladesh"></picture>')
rep('.portrait img{', '.portrait picture{display:block;width:100%;height:100%}\n.portrait img{')

# 4 keyword h1: eyebrow becomes h1, headline becomes styled <p>
rep('<span class="eyebrow"><i class="dot"></i>Sr. Web Developer · WordPress &amp; Front-End · Dhaka</span>',
    '<h1 class="eyebrow"><i class="dot"></i>WordPress Developer in Dhaka, Bangladesh · WooCommerce &amp; Elementor</h1>')
rep('<h1>420+ websites. One obsession: clean, fast code.</h1>', '<p class="headline">420+ websites. One obsession: clean, fast code.</p>')
s = s.replace('.hero-copy h1{', '.hero-copy .headline{')
rep('.eyebrow .dot{', 'h1.eyebrow{line-height:1.3;letter-spacing:0}\n.eyebrow .dot{')

# 5 services h4 -> h3
s = re.sub(r'<h4>(.*?)</h4>', r'<h3>\1</h3>', s)
rep('.svc h4{', '.svc h3{')

# 6 stats: real numbers in HTML, JS zeroes them only for the animation
s = re.sub(r'(<b data-to="(\d+)" data-suffix="([^"]*)">)0(</b>)', lambda m: m.group(1) + m.group(2) + m.group(3) + m.group(4), s)
rep("document.querySelectorAll('.rv,.stat,#pills').forEach(",
    "if (!reduce) document.querySelectorAll('.stat b[data-to]').forEach(b => { if (!('plain' in b.dataset)) b.textContent = '0' + (b.dataset.suffix||''); });\n  document.querySelectorAll('.rv,.stat,#pills').forEach(")

# 7 menu a11y: aria-expanded, inert when closed, focus in/out
rep('<button class="pill-glass menu-btn" id="openMenu">', '<button class="pill-glass menu-btn" id="openMenu" aria-expanded="false" aria-controls="menu">')
rep('<div class="menu" id="menu" aria-hidden="true">', '<div class="menu" id="menu" aria-hidden="true" inert role="dialog" aria-modal="true" aria-label="Site menu">')
rep("const setMenu = o => { menu.classList.toggle('open',o); menu.setAttribute('aria-hidden',!o); document.body.style.overflow = o?'hidden':''; };",
    "const openBtn = document.getElementById('openMenu');\n"
    "  const setMenu = o => { if (menu.classList.contains('open') === o) return; menu.classList.toggle('open',o); menu.setAttribute('aria-hidden',!o); menu.inert = !o; openBtn.setAttribute('aria-expanded', o); document.body.style.overflow = o?'hidden':''; "
    "(o ? menu.querySelector('nav a') : openBtn).focus({preventScroll:true}); };")

# 8 logo link + small tap targets
s = s.replace('<a class="brand" href="#" aria-label="Onup Roy, home">', '<a class="brand" href="#hero" aria-label="Onup Roy, home">')
rep('footer nav{display:flex;gap:22px;flex-wrap:wrap}', 'footer nav{display:flex;gap:10px 22px;flex-wrap:wrap}\nfooter nav a{display:inline-block;padding:12px 0}')

open(P, 'w', encoding='utf-8').write(s)
print('ok', len(s))
