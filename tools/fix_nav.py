"""Sticky top nav: move .nav out of the hero, fix it to the top, frost it after scroll. Usage: fix_nav.py <html>"""
import sys,re
p=sys.argv[1]; s=open(p).read()
if 'class="nav sticky"' in s: print('already'); sys.exit()
i=s.find('    <div class="nav">'); j=s.find('    <div class="hero-copy">')
nav=s[i:j]; s=s[:i]+s[j:]
nav=nav.replace('<div class="nav">','<div class="nav sticky" id="topnav">',1)
h=s.find('<header class="hero"'); s=s[:h]+'<div class="navwrap">\n'+nav.rstrip()+'\n</div>\n'+s[h:]
css='''
/* sticky top nav */
.navwrap{position:fixed;top:0;left:0;right:0;z-index:45;padding:0 var(--gutter);transition:background .35s,box-shadow .35s,backdrop-filter .35s}
.navwrap .nav{transition:height .35s var(--ease)}
.navwrap.stuck{background:rgba(255,255,255,.78);-webkit-backdrop-filter:blur(16px) saturate(150%);backdrop-filter:blur(16px) saturate(150%);box-shadow:0 1px 0 rgba(0,0,0,.07)}
.navwrap.stuck .nav{height:64px}
.navwrap.stuck .pill-glass{background:rgba(0,0,0,.05)}
.hero-ui{padding-top:84px}
'''
s=s.replace('</style>',css+'</style>',1)
js='''<script>(()=>{const w=document.querySelector('.navwrap');let t=0;const f=()=>{const on=scrollY>40;if(on!==t){t=on;w.classList.toggle('stuck',on)}};addEventListener('scroll',f,{passive:true});f()})()</script>
'''
s=s.replace('</body>',js+'</body>',1)
open(p,'w').write(s); print('ok',p)
