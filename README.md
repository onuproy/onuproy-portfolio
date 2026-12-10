# onuproy.pro.bd

Personal portfolio of Onup Roy, WordPress developer in Dhaka, Bangladesh.

Static HTML. No build step needed to deploy.

## Deploy (cPanel)
1. Back up the current `public_html`.
2. Upload `index.html`, `robots.txt`, `sitemap.xml` and the `assets/` folder to `public_html`.
3. Submit `https://onuproy.pro.bd/sitemap.xml` in Google Search Console.

## tools/
Scripts used to generate the page: `build.py` (from the template), then `fix_seo.py` and `fix_cases.py` (SEO, accessibility, performance and case study screenshots). `shot.mjs` takes test screenshots with Playwright.

## WordPress (onuproy.dev)
`wp-plugin/onup-portfolio-home.zip` is a small plugin that shows this page on the WordPress front page (URLs set to onuproy.dev). Since 2.0 the text, projects, numbers and links are ACF fields on the front page (Pages > Home in WP Admin). An empty field shows the current content. Keep the plugin active: it also serves the Search Console verification file. `wp-plugin/src/` is the plugin code without images; `tools/acfify.py` turns index.html into the plugin template and fields.json.

### Book-a-call page (plugin 2.7.0)
`https://onuproy.dev/book-a-call/` is served by the same plugin from `wp-plugin/src/book.html` (no WP page needed). Its text and the Cal.com link (`https://cal.com/onuproy/30min`) are in the "Book a call" ACF tab on Pages > Home. The Cal.com calendar loads after the first scroll, tap or key press (or after 5 seconds) to keep PageSpeed high. With an empty or broken link the page shows WhatsApp and email buttons instead.

### Blog (plugin 3.0.0)
`https://onuproy.dev/blog/` is served by the same plugin (`wp-plugin/src/blog.php` + `blog.html`, built by `tools/make_blog_shell.py` from contact.html's base CSS and `tools/blog.css`). Posts are normal WordPress posts at `/blog/<slug>/`. Topics are categories at `/blog/topic/<slug>/`. On first admin load after install the plugin sets permalinks to `/blog/%postname%/`, creates the 5 topics and keeps "Posts page" empty. Each post has an ACF "SEO" box (focus keyword, SEO title, meta description, share image, end CTA, hide contents list) and an "SEO checklist" box. Blog texts (heading, intro, CTAs, author box) are in the "Blog" ACF tab on Pages > Home. `/blog/` returns 404 and the nav has no Blog link until the first post is published. Posts, topics and `/blog/` are added to `/sitemap.xml`; RSS at `/blog/feed/`. Tag, author and date archives redirect to `/blog/`.
