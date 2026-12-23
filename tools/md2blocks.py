"""Convert a simple blog markdown file to Gutenberg block HTML (paragraphs, h2/h3, lists, bold, links)."""
import html, re, sys

def inline(t):
    t = html.escape(t, quote=False)
    t = re.sub(r'\*\*(.+?)\*\*', r'<strong>\1</strong>', t)
    t = re.sub(r'\[([^\]]+)\]\(([^)]+)\)', lambda m: '<a href="%s">%s</a>' % (m.group(2).replace('&amp;', '&'), m.group(1)), t)
    return t

def convert(md):
    out = []
    for block in re.split(r'\n\s*\n', md.strip()):
        lines = block.strip().split('\n')
        if lines[0].startswith('### '):
            out.append('<!-- wp:heading {"level":3} -->\n<h3 class="wp-block-heading">%s</h3>\n<!-- /wp:heading -->' % inline(lines[0][4:]))
        elif lines[0].startswith('## '):
            out.append('<!-- wp:heading -->\n<h2 class="wp-block-heading">%s</h2>\n<!-- /wp:heading -->' % inline(lines[0][3:]))
        elif all(re.match(r'- ', l) for l in lines):
            items = ''.join('<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->' % inline(l[2:]) for l in lines)
            out.append('<!-- wp:list -->\n<ul class="wp-block-list">%s</ul>\n<!-- /wp:list -->' % items)
        elif all(re.match(r'\d+\. ', l) for l in lines):
            items = ''.join('<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->' % inline(re.sub(r'^\d+\. ', '', l)) for l in lines)
            out.append('<!-- wp:list {"ordered":true} -->\n<ol class="wp-block-list">%s</ol>\n<!-- /wp:list -->' % items)
        else:
            out.append('<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->' % inline(' '.join(lines)))
    return '\n\n'.join(out) + '\n'

if __name__ == '__main__':
    src = sys.argv[1]
    open(src[:-3] + '.html', 'w').write(convert(open(src).read()))
