# PageSpeed fixes: self-hosted Inter, responsive hero image, Cloudflare email_off, accessible scrub text.
# python3 fix_perf.py <html file> <assets prefix, e.g. "assets/" or "%%ASSETS%%">
import sys, re
p, A = sys.argv[1], sys.argv[2]
s = open(p, encoding='utf-8').read()
def rep(old, new):
    global s
    assert old in s, 'missing: ' + old[:80]
    s = s.replace(old, new, 1)
# 1 fonts: drop Google Fonts (render-blocking, third party), self-host Inter latin variable font
s = re.sub(r'<link rel="preconnect" href="https://fonts\.googleapis\.com">\n<link rel="preconnect" href="https://fonts\.gstatic\.com" crossorigin>\n<link href="https://fonts\.googleapis\.com/css2[^"]*" rel="stylesheet">\n',
           f'<link rel="preload" href="{A}fonts/inter-latin.woff2" as="font" type="font/woff2" crossorigin>\n', s)
assert 'fonts.googleapis' not in s
rep('<style>\n', '<style>\n@font-face{font-family:"Inter";font-style:normal;font-weight:400 700;font-display:swap;src:url("' + A + 'fonts/inter-latin.woff2") format("woff2");unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}\n.sr-only{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}\n')
# 2 responsive hero portrait
SET = f'{A}me-800.webp 800w, {A}me-1200.webp 1200w, {A}me.webp 1600w'
SIZES = '(max-width:900px) 132vw, min(62vw, 920px)'
rep(f'<link rel="preload" as="image" href="{A}me.webp" type="image/webp" fetchpriority="high">',
    f'<link rel="preload" as="image" href="{A}me-1200.webp" imagesrcset="{SET}" imagesizes="{SIZES}" type="image/webp" fetchpriority="high">')
rep(f'<source srcset="{A}me.webp" type="image/webp">', f'<source srcset="{SET}" sizes="{SIZES}" type="image/webp">')
# 3 stop Cloudflare email obfuscation (extra JS, breaks plain mailto for crawlers)
rep('<body>', '<body>\n<!--email_off-->'); rep('</body>', '<!--/email_off-->\n</body>')
# 4 scroll-scrubbed paragraph: dim words at 48% (not 16%) so they pass 3:1 contrast for large text
rep('.scrub .w{transition:opacity .25s,color .25s;opacity:.16}', '.scrub .w{transition:opacity .25s,color .25s;opacity:.48}')
rep('Math.max(.16,', 'Math.max(.48,')
open(p, 'w', encoding='utf-8').write(s); print('ok', p)
# 5 numbers: no pre-fade (Lighthouse does not scroll, faded labels failed contrast); counters still animate
s = open(p, encoding='utf-8').read()
s = s.replace('.stat{opacity:.25;transition:opacity 1s var(--ease)}', '.stat{opacity:1}')
open(p, 'w', encoding='utf-8').write(s)
# 6 Speed Index / LCP for 100 on mobile:
#   no blur-in on the hero (it kept the first screen changing for ~2 s),
#   reveal demo starts on first interaction or after 6 s idle,
#   phones get the 800/1200 portrait via 100vw sizes.
s = open(p, encoding='utf-8').read()
s = s.replace('<header class="hero loading" id="hero">', '<header class="hero" id="hero">', 1)
s = s.replace("const onImg = () => { layout(); setTimeout(startDemo, 1500); };",
              "const onImg = () => { layout(); let go = false; const kick = () => { if (go) return; go = true; setTimeout(startDemo, 400); };"
              " ['pointerdown','touchstart','scroll','keydown'].forEach(e => addEventListener(e, kick, {once:true, passive:true})); setTimeout(kick, 6000); };", 1)
s = s.replace('(max-width:900px) 132vw, min(62vw, 920px)', '(max-width:900px) 100vw, min(62vw, 920px)')
open(p, 'w', encoding='utf-8').write(s)
# 7 no font preload: on slow 4G it competed with the hero image (font-display:swap keeps text visible)
s = open(p, encoding='utf-8').read()
s = re.sub(r'<link rel="preload" href="[^"]*fonts/inter-latin\.woff2" as="font" type="font/woff2" crossorigin>\n', '', s)
open(p, 'w', encoding='utf-8').write(s)
# 8 tiny blurred placeholder of the portrait (inline, ~1 KB) so the first screen looks complete sooner (Speed Index)
LQIP = open('/tmp/lqip.txt').read().strip() if __import__('os').path.exists('/tmp/lqip.txt') else None
s = open(p, encoding='utf-8').read()
if LQIP and '.portrait::before' not in s:
    s = s.replace('.portrait img{', '.portrait::before{content:"";position:absolute;inset:0;background:url(data:image/webp;base64,' + LQIP + ') center/100% 100% no-repeat;filter:blur(14px);transition:opacity .6s}\n.portrait.ready::before{opacity:0}\n.portrait img{', 1)
    s = s.replace("const ready = () => requestAnimationFrame(() => hero.classList.remove('loading'));",
                  "const ready = () => requestAnimationFrame(() => { hero.classList.remove('loading'); document.getElementById('portrait').classList.add('ready'); });", 1)
open(p, 'w', encoding='utf-8').write(s)
# 9 Figma-panel field labels: .45 -> .7 opacity (contrast on desktop)
s = open(p, encoding='utf-8').read().replace('.craft .fld em{font-style:normal;opacity:.45;', '.craft .fld em{font-style:normal;opacity:.7;')
open(p, 'w', encoding='utf-8').write(s)
# 10 hero card slider: '.out' clashed with the '.out' grid (130px+90px rows) and made the card 4x taller mid-slide
s = open(p, encoding='utf-8').read()
s = s.replace('.swap.out{opacity:0;transform:translateY(6px)}', '.swap.is-out{opacity:0;transform:translateY(6px)}')
s = s.replace("[lbl,ttl].forEach(el=>el.classList.add('out'))", "[lbl,ttl].forEach(el=>el.classList.add('is-out'))")
s = s.replace("[lbl,ttl].forEach(el=>el.classList.remove('out'))", "[lbl,ttl].forEach(el=>el.classList.remove('is-out'))")
open(p, 'w', encoding='utf-8').write(s)
