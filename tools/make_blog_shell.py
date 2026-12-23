"""Build wp-plugin/src/blog.html (the shell for /blog/ pages) from contact.html's base CSS,
nav and icons plus tools/blog.css. Run from the repo root: python3 tools/make_blog_shell.py"""
import re

SRC = 'wp-plugin/src/contact.html'
s = open(SRC, encoding='utf-8').read()
css = s[s.index('<style>') + len('<style>'):s.index('</style>')]

base = css[:css.index('/* contact hero */')]
foot = re.search(r'footer\{.*?\nfooter a:hover\{[^}]*\}\n', css, re.S).group()
blog = open('tools/blog.css', encoding='utf-8').read()

icons = ''.join(re.search(r'<symbol id="%s".*?</symbol>' % i, s, re.S).group() + '\n  '
                for i in ['logo', 'arrow', 'arrow-l', 'arrow-ur'])
grad = re.search(r'<linearGradient id="gradLogo".*?</linearGradient>', s, re.S).group()

out = f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
%%HEAD%%
<link rel="icon" href="%%ASSETS%%favicon-48.png" sizes="48x48" type="image/png">
<link rel="icon" href="%%ASSETS%%logo.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="%%ASSETS%%apple-touch-icon.png">
<link rel="alternate" type="application/rss+xml" title="Onup Roy blog" href="https://onuproy.dev/blog/feed/">
<meta name="author" content="Onup Chandra Roy">
<meta name="theme-color" content="#0b0b0c">
<style>
{base.strip()}

{foot.strip()}

{blog.strip()}
</style>
</head>
<body>
<!--email_off-->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  {icons}{grad}
</svg>

<header class="navwrap">
  <div class="nav">
    <a class="brand" href="/" aria-label="Onup Roy, home"><svg><use href="#logo"/></svg></a>
    <nav class="links" aria-label="Main">
      <a href="/#work">Work</a><a href="/services/">Services</a><a href="/blog/" aria-current="true">Blog</a><a href="/contact/">Contact</a>
    </nav>
    <a class="bk-home" href="/book-a-call/">BOOK A CALL<svg><use href="#arrow"/></svg></a>
  </div>
</header>

<main class="wrap">
%%MAIN%%
</main>
<div class="wrap">
  <footer class="bl-foot">
    <span>© 2026 Onup Chandra Roy · WordPress &amp; front-end developer</span>
    <nav aria-label="Footer"><a href="/">Home</a><a href="/#work">Work</a><a href="/services/">Services</a><a href="/blog/">Blog</a><a href="/book-a-call/">Book a call</a><a href="/contact/">Contact</a><a href="{{{{fiverr:url}}}}" target="_blank" rel="noopener">Fiverr</a></nav>
  </footer>
</div>
</body>
</html>
'''
open('wp-plugin/src/blog.html', 'w', encoding='utf-8').write(out)
print('blog.html', len(out), 'bytes')
