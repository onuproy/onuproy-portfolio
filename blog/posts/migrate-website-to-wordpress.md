Moving to WordPress usually means easier editing, better tools and more control over your site. But a careless move can wipe out years of Google rankings in a week. You can migrate a website to WordPress without losing SEO if you plan the move around one idea: every page Google knows today must still lead somewhere useful tomorrow.

This is the process I follow, in order. It works whether you are coming from Wix, Squarespace, Joomla, a custom site or an old WordPress build.

## Before the move: know what you have

### 1. List every URL that matters

Start with a full list of your current pages. Three sources together give you almost everything:

- **Your sitemap**, usually at yoursite.com/sitemap.xml.
- **Google Search Console**, under Pages and Performance. Export the pages that get clicks and impressions.
- **A crawler** such as Screaming Frog (free up to 500 URLs), which finds pages the sitemap forgot.

Put them in one spreadsheet. Add columns for the page title, meta description, main heading, monthly clicks and links from other sites if you know them.

### 2. Mark your most valuable pages

Sort the list by clicks. On most sites, a small number of pages bring in most of the search traffic. These pages need the most care: same content, same main heading, same title and description, and ideally the same URL.

### 3. Save a copy of the old site

Take a full backup or at least save the HTML of your key pages. Also export your analytics data and note your current rankings for a handful of important search terms. When something drops after launch, you want to compare old and new side by side, not rely on memory.

## Build the new site the SEO-safe way

### 4. Keep URLs the same wherever you can

The safest redirect is the one you never need. WordPress lets you set the permalink structure and the slug of every page and post, so you can often copy the old URLs exactly. If the old blog lived at /blog/post-name/, set WordPress to the same pattern.

### 5. Move content, not just design

Bring over the full text of each page, including the parts that look boring: FAQs, long descriptions, product details. Thin new pages that replace rich old ones are a common reason for ranking drops after a redesign. Keep the image alt text, and keep the internal links between pages. If you merge several old pages into one, make sure the new page covers everything the old ones did, and redirect each old page to it.

### 6. Rebuild titles, descriptions and structured data

Copy each page's title tag and meta description into the new site. If the old site had structured data, such as reviews, products, FAQs or local business details, add the same on the new site. An SEO plugin or a well-built theme can handle this.

### 7. Work on a staging copy that Google cannot see

Build on a staging address, and block it from search engines while you work. In WordPress, that is the "Discourage search engines from indexing this site" box under Settings > Reading, or a password on the whole staging site, which is safer.

## Launch day

### 8. Set up 301 redirects for every changed URL

For every old URL that changes, add a permanent (301) redirect to the closest new page. Map one to one: the old pricing page goes to the new pricing page, not to the home page. Redirecting everything to the home page is treated much like a missing page and throws away the value of those old links.

You can add redirects with a redirect plugin, in your server settings or at your host. Test a sample of old URLs from your spreadsheet after launch, and make sure each one lands on the right page in a single step. Update your internal links to the new URLs, and keep the redirects in place for at least a year.

### 9. Turn indexing back on

This is one of the most common launch mistakes. The staging setting that hides the site from Google gets copied to the live site. Check Settings > Reading right after launch, and look at the page source of your home page for a "noindex" tag.

### 10. Tell Google about the new site

Submit your new sitemap in Search Console and use URL Inspection to request indexing for your most important pages. If the domain itself changed, for example from oldname.com to newname.com, also use the Change of Address tool in Search Console for the old domain.

## The first eight weeks after launch

### 11. Watch for 404 errors and fix them fast

Check Search Console's Pages report and your redirect plugin's 404 log every few days at first. Every old URL that now shows "not found" needs a redirect. Pages with links from other websites matter most.

### 12. Compare traffic page by page

Compare clicks for your top pages with the same weeks before the move. A small dip in the first weeks is normal while Google processes the changes, and for a small or medium site most pages usually settle within a few weeks if the redirects and content are right. Larger sites take longer. A page that drops sharply and does not recover usually points to a missing redirect, missing content or a changed title.

### 13. Check speed and mobile layout

A new site should be faster, not slower. Run your main templates through [PageSpeed Insights](https://pagespeed.web.dev/) and fix anything in the red. My guide to [Core Web Vitals](/blog/core-web-vitals-explained/) explains what each score means. My list of [why WordPress sites get slow](/blog/why-is-my-wordpress-site-slow/) covers the usual causes.

## Quick checklist to migrate a website to WordPress

- All important old URLs listed, with clicks
- URLs kept the same where possible
- Full content, titles and descriptions moved
- 301 redirects mapped one to one and tested
- Staging hidden, live site indexable
- New sitemap submitted, key pages inspected
- 404s and traffic checked weekly for two months

## When to get help

If your site brings in a large share of your leads from Google, the migration is worth doing carefully, even if it takes a little longer. If you want a second pair of eyes on your plan, or someone to handle the move for you, [book a free call](/book-a-call/). If you are still deciding between WordPress and a custom build, read [WordPress vs a custom website](/blog/wordpress-vs-custom-website/) first, or see [what a WordPress website costs](/blog/wordpress-website-cost/).
