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
`wp-plugin/onup-portfolio-home.zip` is a small plugin that shows this page on the WordPress front page (URLs set to onuproy.dev). Deactivate it to get the normal WordPress front page back.
