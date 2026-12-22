You built your site with Lovable, Bolt, Base44, v0 or Replit. It looked good and went live fast. Now you want a blog, an easier editor, or a site your team can update without prompts. So you want to migrate AI website to WordPress, and you are worried about the Google traffic you already have. That worry is fair. This guide shows how to move without throwing that traffic away.

I build in WordPress, React and Laravel, and I also [fix apps made with AI tools](/services/fix-ai-built-app/). Moves like this tend to go wrong for the same few reasons. None of them are hard to avoid if you plan first.

## Why people move an AI-built site to WordPress

AI builders are great for getting a first version out. The pain starts when the site needs to grow. These are the reasons I hear most:

- **Editing content.** Changing a headline or a price should not need a prompt and a rebuild. In WordPress you open the page and type.
- **A real blog.** Writing posts, adding categories and scheduling content is what WordPress was made for.
- **SEO control.** Plugins like Yoast or Rank Math let you set titles, descriptions, redirects and sitemaps for every page in one place.
- **Plugins.** Forms, bookings, newsletters, multiple languages and online stores are a plugin away.
- **Cost.** Some people want to stop paying for an AI tool subscription just to keep a marketing site online. Check your own plans and hosting before you decide this one.
- **Team handover.** A marketing team or a new agency can pick up a WordPress site easily. Fewer people know how to work inside an AI builder project.

If your reason is one of these, a move can make sense. If you are not sure WordPress is the right base at all, read [WordPress vs a custom website](/blog/wordpress-vs-custom-website/) first.

## When you should not move to WordPress

This part matters more than any step below. An AI tool can build two very different things: a website and an app.

A website is pages people read. Home, services, about, pricing, blog, contact. WordPress handles this well.

An app is something people log in to and use. It has user accounts, a database, payments, dashboards and saved data. Turning that into WordPress usually means rebuilding the whole product with plugins that were never meant for it. That is slow, risky and often worse than what you had.

If you have a real app, keep it as a custom app. If it is broken or messy, it can be fixed. My guide on [how to fix an AI-generated app](/blog/fix-ai-generated-app/) covers that, and I also work as a [React and Next.js developer](/services/react-nextjs-developer/) on these projects.

A common middle path works well. Move only the marketing pages and the blog to WordPress on your main domain. Keep the app where it is, on a subdomain like app.yourdomain.com. Visitors read and sign up on WordPress, then log in to the app. Each part does what it is good at.

## The SEO risks of leaving an AI builder

Rankings drop after a move for clear reasons. Here are the four I watch for.

### 1. URLs change

AI tools pick their own paths, like /features or /about-us. A new WordPress theme may create /features-2/ or /about/. To Google, a new URL is a new page. The old one now shows a 404 error and its rankings fade away.

### 2. Titles and meta descriptions get lost

Many AI-built sites have one generic title on every page, or titles set in code that nobody can see. When you rebuild, it is easy to forget them. Then every page starts with weak or missing meta data.

### 3. Content gets cut

A redesign is a tempting time to shorten pages. But the text on a page is often why it ranks. Cutting sections, FAQs or headings can take rankings with them.

### 4. Client-side rendering hides what Google saw

This one is specific to AI builders. Many of these sites are single-page apps. The browser downloads JavaScript and then builds the page. That changes how the old site looked to search engines, and it makes the content harder to copy out.

The platforms handle this in different ways:

- **Lovable.** Older Lovable projects are React and Vite single-page apps. Visitors get the single-page app, but when a verified crawler such as Google or Bing visits, Lovable renders the page on the fly and returns HTML. Content that loads late can be missing from that copy. Newer projects use TanStack Start with server-side rendering, so people and crawlers get the same full HTML. The [Lovable SEO docs](https://docs.lovable.dev/features/seo) explain both setups.
- **Base44.** Apps run in the browser. Base44 serves crawlers a rendered HTML copy of each page. It also creates /sitemap.xml for you, adds canonical tags, and marks your custom domain as preferred over the .base44.app address. Details are in the [Base44 SEO guide](https://docs.base44.com/Guides/SEO-and-search-visibility).
- **Bolt, v0 and Replit.** These give you real code, and how it renders depends on how the project was built and hosted. Do not assume. Check what a crawler actually receives.

The point is simple. What Google indexed may not be exactly what you see in your browser. You need to check both before you rebuild.

## How to migrate AI website to WordPress, step by step

This is the order I follow. If you want the general version for any platform, see my guide to [migrating a website to WordPress](/blog/migrate-website-to-wordpress/).

### Step 1: Crawl the site and list every URL

Start with a full list of every page Google knows about. Use these sources together:

- The live sitemap. On Base44 that is /sitemap.xml. Other tools may or may not have one.
- A crawler like Screaming Frog. Turn on JavaScript rendering, because many AI-built pages are empty without it.
- Google Search Console. The Pages report and the Performance report show URLs that get clicks, including ones your crawler missed.

Put every URL in a spreadsheet. Next to each one, write its title, meta description, main heading and clicks from Search Console. Mark the pages that bring the most traffic. Those get extra care.

### Step 2: Export your content and images

You need the real text and images, not a screenshot of them.

- **Bolt.** On desktop, open the project, click the project title in the top left and choose Download to get a ZIP file. It does not work from a phone. Bolt's [projects and files guide](https://support.bolt.new/building/using-bolt/projects-files) shows how.
- **Base44.** Code export to ZIP or GitHub needs the Builder plan or higher. The ZIP holds your frontend code and backend functions, but not your app's data, which you export as CSV. The code still uses the Base44 SDK to reach Base44 for data, logins and functions, and Base44 does not support self-hosting, so it will not run on its own. For a marketing site that is fine, because you only need the content.
- **Lovable, v0 and Replit.** Connect the project to GitHub or download the code so you have a copy.

Text often sits inside code files or comes from a database. Copy it page by page into a document or straight into WordPress drafts. Download every image in full size. Keep the alt text too.

### Step 3: Rebuild the design in WordPress

You have two main options:

- **A custom theme.** Built to match your design exactly, with clean code and good speed. Best when the site is a long-term asset.
- **Elementor or the block editor.** Faster to build and easy for your team to edit visually. Fine for most marketing sites if it is built with care.

Build on a staging site first, and block search engines from it while you work. Keep your speed in check from day one. [Core Web Vitals](/blog/core-web-vitals-explained/) are easier to protect than to fix later. If you want an idea of budget, read [how much a WordPress website costs](/blog/wordpress-website-cost/).

### Step 4: Keep URLs the same, or set 301 redirects

The best redirect is the one you never need. Set WordPress permalinks so each page keeps its old path. WordPress adds a trailing slash by default, so /pricing becomes /pricing/. That is fine as long as the old version redirects to the new one.

For every URL that has to change, add a 301 redirect from the old path to the new one. Use a plugin like Redirection or your SEO plugin. Go through your spreadsheet line by line. Every old URL needs to land on the right new page, not the home page.

### Step 5: Copy titles, meta descriptions and structured data

Use your spreadsheet again. For each page, copy the title and meta description into your SEO plugin. If the old ones were generic, now is a good time to write better ones. Do not change the main topic of a page that already ranks.

If the old site had structured data, like FAQ, product, local business or article schema, add the same types in WordPress. Check them with Google's Rich Results Test.

### Step 6: Set canonicals and a sitemap

Each page should have a canonical tag that points to itself on your real domain. Most SEO plugins do this by default. Check a few pages by hand anyway.

Turn on the XML sitemap in your SEO plugin. Make sure it lists only the pages you want indexed. Leave out thank-you pages, test pages and tag archives you do not use.

### Step 7: Switch DNS

When staging is ready, test it one last time. Click every page, submit every form and check it on a phone. Then point your domain to the new host.

Right after the switch:

- Turn off "discourage search engines" in WordPress settings.
- Check that robots.txt does not block the site.
- Make sure HTTPS works with no warnings.
- Test a handful of old URLs to confirm each redirect works.
- Disconnect the custom domain in the AI tool so the old site does not keep answering on it.

### Step 8: Check Google Search Console

Submit the new sitemap in Search Console. Use the URL Inspection tool on your most important pages and request indexing. Watch the Pages report for new 404 errors and redirect problems over the next days.

### Step 9: Watch rankings for a few weeks

Some movement after a move is normal while Google crawls the new pages. What you want to see is your top pages coming back to similar positions. If a page drops and stays down, compare the old and new versions. Look for missing text, a changed title or a broken redirect. Fix it and inspect the URL again.

After launch, keep the site updated. My post on [WordPress maintenance cost](/blog/wordpress-maintenance-cost/) explains what that involves.

## Migration checklist

Use this list when you migrate AI website to WordPress, before and after launch:

- Every old URL is in a spreadsheet with its title, description and traffic.
- All text, images and alt text are copied out of the AI tool.
- The app part, if any, stays on its own subdomain.
- The new site is built on a staging site that search engines cannot see.
- Permalinks match the old URLs where possible.
- Every changed URL has a 301 redirect to the right page.
- Titles, meta descriptions and structured data are copied or improved.
- Canonical tags point to the real domain.
- The XML sitemap lists only real pages.
- Search engine blocking is off after launch.
- The domain is disconnected from the AI tool.
- The new sitemap is submitted in Search Console.
- 404 errors and rankings are checked every week for a few weeks.

## FAQ

### Can I migrate a Base44 site to WordPress without losing SEO?

Yes, if you keep your URLs, copy your titles and descriptions, and redirect any URL that changes. Use the Base44 sitemap as your starting list of pages. Keep in mind that exported Base44 code still depends on Base44 to run, so you are moving the content and design, not running the old code on WordPress.

### How do I move a Bolt site to WordPress?

Download the Bolt project, or open it in Bolt, and copy each page's text and images. Rebuild the pages in WordPress with the same URLs. Then set redirects, copy the meta data and submit a new sitemap. The Bolt code itself does not go into WordPress. It is only your source for content.

### Can I convert a Lovable site to WordPress automatically?

I do not know of a reliable one-click converter. Lovable builds a React app, and WordPress uses PHP themes and its own database. You rebuild the design in WordPress and move the content across. The good part is that the new site is fully editable from the WordPress dashboard.

### Will I lose rankings when I migrate an AI website?

There is no guarantee either way. Some short-term movement is common while Google crawls the new site. The steps in this guide remove the usual causes of lasting drops: lost URLs, missing meta data and cut content.

## Need a hand with the move?

If you want a second pair of eyes on your plan, or someone to do the whole move, I can help. I work as a [WordPress developer](/services/wordpress-developer/) and can tell you whether your project should move at all, or stay as an app. [Book a call](/book-a-call/) and we will look at your site together.
