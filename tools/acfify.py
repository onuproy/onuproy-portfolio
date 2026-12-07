# Turn the plugin's static index.html into template.html with {{tokens}} + fields.json (ACF defaults).
import json, re, sys, html as H
D = sys.argv[1]
s = open(D + '/index.html', encoding='utf-8').read()
F = {}  # key -> dict
def field(key, label, typ, default, tab):
    F[key] = {'label': label, 'type': typ, 'default': default, 'tab': tab}
def sub1(old, new, scope=None):
    global s
    assert s.count(old) >= 1, 'missing: ' + old[:90]
    s = s.replace(old, new, 1)
def suball(old, new):
    global s
    assert old in s, 'missing: ' + old[:90]
    s = s.replace(old, new)

# --- JSON-LD first (json tokens)
m = re.search(r'<script type="application/ld\+json">(.*?)</script>', s, re.S); ld = m.group(1)
for k, v in [('email', 'mailto:anupme01@gmail.com'), ('phone', '+8801738654752'), ('linkedin', 'https://www.linkedin.com/in/onuproy/'),
             ('github', 'https://github.com/onuproy'), ('fiverr', 'https://www.fiverr.com/onuproy'), ('facebook', 'https://www.facebook.com/onuproy0'), ('x', 'https://x.com/onuproy')]:
    tok = '{{email:jsonmail}}' if k == 'email' else '{{%s:json}}' % k
    assert v in ld, k; ld = ld.replace('"%s"' % v, '"%s"' % tok)
s = s[:m.start(1)] + ld + s[m.end(1):]

# --- SEO
T = 'Onup Roy | WordPress Developer in Dhaka, Bangladesh'
Dsc = re.search(r'<meta name="description" content="([^"]*)">', s).group(1)
field('seo_title', 'Page title (Google + share)', 'text', T, 'SEO')
field('seo_desc', 'Meta description', 'textarea', H.unescape(Dsc), 'SEO')
suball('<title>%s</title>' % T, '<title>{{seo_title}}</title>')
suball('content="%s"' % T, 'content="{{seo_title:attr}}"')
suball('content="%s"' % Dsc, 'content="{{seo_desc:attr}}"')

# --- Hero
h1 = 'WordPress Developer in Dhaka, Bangladesh · WooCommerce &amp; Elementor'
field('hero_h1', 'Small top line (this is the H1, keep keywords)', 'text', H.unescape(h1), 'Hero')
sub1('<i class="dot"></i>%s</h1>' % h1, '<i class="dot"></i>{{hero_h1}}</h1>')
hl = '420+ websites. One obsession: clean, fast code.'
field('hero_headline', 'Big headline', 'text', hl, 'Hero')
sub1('<p class="headline">%s</p>' % hl, '<p class="headline">{{hero_headline}}</p>')
rt = '4.9 rating from 145 Fiverr reviews'
field('hero_rating', 'Rating line', 'text', rt, 'Hero')
sub1('\n        %s\n' % rt, '\n        {{hero_rating}}\n')

# --- Case studies
cases = [('case-hbd', 'hbd.lu', 'case-hbd.webp'), ('case-luximmo', 'lux-immo.lu', 'case-lux-immo.webp'),
         ('case-maxkremer', 'maxkremer.lu', 'case-maxkremer.webp'), ('case-fotobox', 'foto-box.lu', 'case-foto-box.webp')]
for i, (cid, host, img) in enumerate(cases, 1):
    a = s.index('id="%s"' % cid); b = s.index('</section>', a); sec = s[a:b]
    t = re.search(r'<h3>([^<]*)</h3>', sec).group(1); c = re.search(r'<div class="cat">([^<]*)</div>', sec).group(1)
    p = re.search(r'<p>([^<]*)</p>', sec).group(1)
    tab = 'Project %d' % i
    field('case%d_title' % i, 'Name', 'text', H.unescape(t), tab)
    field('case%d_cat' % i, 'Type line', 'text', H.unescape(c), tab)
    field('case%d_desc' % i, 'Description', 'textarea', H.unescape(p), tab)
    field('case%d_url' % i, 'Website URL', 'url', 'https://%s/' % host, tab)
    field('case%d_image' % i, 'Screenshot (wide, about 1600x700). Leave empty for the current one', 'image', '%%ASSETS%%' + img, tab)
    sec = sec.replace('<h3>%s</h3>' % t, '<h3>{{case%d_title}}</h3>' % i, 1).replace('<div class="cat">%s</div>' % c, '<div class="cat">{{case%d_cat}}</div>' % i, 1)
    sec = sec.replace('<p>%s</p>' % p, '<p>{{case%d_desc}}</p>' % i, 1)
    sec = sec.replace('href="https://%s/" target="_blank" rel="noopener">Visit %s' % (host, host), 'href="{{case%d_url:url}}" target="_blank" rel="noopener">Visit {{case%d_url:host}}' % (i, i), 1)
    assert '{{case%d_url:url}}' % i in sec, host
    sec = sec.replace('src="%%ASSETS%%' + img + '"', 'src="{{case%d_image:url}}"' % i, 1)
    assert '{{case%d_image:url}}' % i in sec
    sec = re.sub(r'alt="Homepage of [^,]*,', 'alt="Homepage of {{case%d_title:attr}},' % i, sec, 1)
    s = s[:a] + sec + s[b:]

# --- Services
for i, (t, p) in enumerate(re.findall(r'<h3>([^<{]*)</h3><p>([^<]*)</p>', s), 1):
    field('svc%d_title' % i, 'Title', 'text', H.unescape(t), 'Service %d' % i if False else 'Services')
    field('svc%d_text' % i, 'Text', 'text', H.unescape(p), 'Services')
    sub1('<h3>%s</h3><p>%s</p>' % (t, p), '<h3>{{svc%d_title}}</h3><p>{{svc%d_text}}</p>' % (i, i))
for i in range(1, 7):
    F['svc%d_title' % i]['label'] = 'Service %d title' % i; F['svc%d_text' % i]['label'] = 'Service %d text' % i

# --- Stats
for i, (n, suf, lab) in enumerate(re.findall(r'<b data-to="(\d+)" data-suffix="([^"]*)">\d+[^<]*</b><span>([^<]*)</span>', s), 1):
    field('stat%d_number' % i, 'Number %d' % i, 'number', n, 'Numbers'); field('stat%d_suffix' % i, 'Number %d suffix (like +)' % i, 'text', suf, 'Numbers')
    field('stat%d_label' % i, 'Number %d label' % i, 'text', H.unescape(lab), 'Numbers')
    sub1('<b data-to="%s" data-suffix="%s">%s%s</b><span>%s</span>' % (n, suf, n, suf, lab),
         '<b data-to="{{stat%d_number:attr}}" data-suffix="{{stat%d_suffix:attr}}">{{stat%d_number}}{{stat%d_suffix}}</b><span>{{stat%d_label}}</span>' % ((i,) * 5))

# --- Review
q1, q2 = 'Perfect job everytime. ', 'Real pro in CSS.'
field('review_quote', 'Quote (first part)', 'text', q1.strip(), 'Review'); field('review_quote_hl', 'Quote (colored part)', 'text', q2, 'Review')
sub1('“%s<span class="grad-text">%s</span>”' % (q1, q2), '“{{review_quote}} <span class="grad-text">{{review_quote_hl}}</span>”')
ra = 'myteam, Malaysia, 5 stars. One of 145 reviews on Fiverr, with a 4.9 average rating.'
field('review_author', 'Who and where', 'text', ra, 'Review'); sub1('<p>%s</p>' % ra, '<p>{{review_author}}</p>')

# --- CTA
cta = 'Need a new WordPress site, a WooCommerce shop or a faster one? Send me a message.'
field('cta_text', 'Bottom call to action text', 'text', cta, 'Contact'); sub1('<p>%s</p>' % cta, '<p>{{cta_text}}</p>')

# --- Contact (global)
field('email', 'Email', 'email', 'anupme01@gmail.com', 'Contact')
suball('mailto:anupme01@gmail.com', 'mailto:{{email:attr}}'); suball('<span>anupme01@gmail.com</span>', '<span>{{email}}</span>')
field('phone', 'Phone (international, no spaces)', 'text', '+8801738654752', 'Contact')
field('phone_display', 'Phone (as shown)', 'text', '+880 1738-654752', 'Contact')
suball('tel:+8801738654752', 'tel:{{phone:attr}}'); suball('<span>+880 1738-654752</span>', '<span>{{phone_display}}</span>')
for k, lab, v in [('linkedin', 'LinkedIn URL', 'https://www.linkedin.com/in/onuproy/'), ('github', 'GitHub URL', 'https://github.com/onuproy'),
                  ('fiverr', 'Fiverr URL', 'https://www.fiverr.com/onuproy'), ('facebook', 'Facebook URL', 'https://www.facebook.com/onuproy0'), ('x', 'X (Twitter) URL', 'https://x.com/onuproy')]:
    field(k, lab, 'url', v, 'Contact'); suball('href="%s"' % v, 'href="{{%s:url}}"' % k)

used = set(re.findall(r'\{\{(\w+)(?::\w+)?\}\}', s)); assert used == set(F), (used ^ set(F))
open(D + '/template.html', 'w', encoding='utf-8').write(s)
json.dump(F, open(D + '/fields.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print(len(F), 'fields', len(re.findall(r'\{\{', s)), 'tokens')
