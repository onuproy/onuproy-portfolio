Why is my WordPress site slow? Almost never because of WordPress itself. It is what was added on top of it: a heavy theme, too many plugins, oversized images and cheap hosting. Most slow sites can be fixed without a rebuild.

Below are the 12 causes I check on every speed job, grouped by where they live and listed in the order I check them. Start at the top, because the first few fixes usually give the biggest gains.

## First, measure your site

Open [PageSpeed Insights](https://pagespeed.web.dev/) and test your home page and one inner page on **mobile**. Write down these numbers:

- **Performance score:** the overall grade out of 100.
- **LCP (Largest Contentful Paint):** how long the main content takes to appear. 2.5 seconds or less is good.
- **CLS (Cumulative Layout Shift):** how much the page jumps while it loads. Under 0.1 is good.
- **INP (Interaction to Next Paint):** how quickly the page reacts when someone taps or clicks. Under 200 milliseconds is good. You will see it in the "Discover what your real users are experiencing" section if your site has enough visitors.

Test again after each fix. That way you know what actually helped, and you can undo anything that did not.

## Server and caching

### 1. Slow hosting

If your server takes more than about 0.6 seconds to answer (PageSpeed Insights flags this under "Document request latency"; you may also see it called TTFB), no plugin will save you. A $2-a-month shared plan is often the cause. Moving to a better plan or a better host is usually the single biggest win, and it helps every page at once. If your visitors are spread across countries, a CDN (many hosts include one) also serves files from a server close to each visitor.

### 2. No page caching

Without caching, WordPress builds every page from scratch for every visitor. A cache plugin, such as LiteSpeed Cache, WP Rocket or the one your host recommends, serves a ready-made copy instead. Use one cache plugin only. Two cache plugins fight each other and often make things worse.

### 3. Old PHP and an outdated WordPress

Newer PHP versions run WordPress noticeably faster than old ones. Ask your host to switch to the newest PHP version your plugins support, and keep WordPress, your theme and your plugins up to date.

## Images and media

### 4. Oversized images

A 4 MB photo from a phone, shown at 600 pixels wide, is the most common problem I find. Resize images before you upload them, save them as WebP, and make sure your theme serves smaller versions to phones. One page full of large photos can weigh more than the rest of the site together.

### 5. Videos and sliders at the top of the page

A hero slider or an autoplay video is often the heaviest thing on the page and the slowest to appear. A single strong image with a clear headline loads faster and, in my experience, usually converts better too.

## Themes, plugins and scripts

### 6. Too many plugins, or the wrong ones

The number of plugins matters less than what each one loads. One slider plugin can add more weight than ten small ones. Deactivate plugins one at a time on a staging copy and test again. Remove what you no longer use.

### 7. A heavy theme or page builder

Multi-purpose themes load code for features you never use, and page builders add extra HTML, CSS and JavaScript. You can make them faster, but a lighter setup starts faster. If you use Elementor, its own performance settings are the first place to look.

### 8. Render-blocking CSS and JavaScript

The browser has to download some files before it can show anything at all. Defer scripts that are not needed right away (heavy scripts also hurt INP, because they make the page slow to respond to taps), and load only the CSS each page actually uses. Most good cache plugins have settings for both. Test menus and forms after changing them.

### 9. Google Fonts and icon fonts

Every font family and weight is another download, often from another server. Host your fonts on your own site, use two weights or fewer, and swap icon fonts for small SVG icons.

### 10. Third-party scripts

Chat widgets, heatmaps, pop-ups, extra tracking pixels and embedded social feeds each load code from someone else's server. Keep the ones that bring in money, delay the rest until the visitor scrolls or taps, and remove anything nobody looks at.

## Layout and database

### 11. Layout shift

If text jumps while the page loads, you have a CLS problem. Give every image and embed a width and height, reserve space for banners and ads, and make sure your web font does not change the size of your text when it loads.

### 12. A bloated database

Years of post revisions, spam comments, expired temporary data and tables left behind by old plugins slow down your admin and some pages. Clean them up with a trusted plugin, but only after a full backup.

## What a fast WordPress site looks like

This site, onuproy.dev, runs on WordPress. It has a large photo at the top, scroll animations, a booking calendar and a contact form, and it scores 100 for Performance on both mobile and desktop in PageSpeed Insights. Most of the steps above are why: good caching, right-sized WebP images, a self-hosted font, no heavy page builder, and the booking calendar loading only after the visitor interacts.

You do not need a perfect 100 to win more visitors. Moving a mobile score from the 30s into the 80s or 90s is already a big change for your visitors and for Google.

## Is WordPress itself slow?

No. A clean WordPress install on decent hosting loads quickly. Sites get slow because of what is added on top: the theme, plugins, images and third-party scripts.

## Fix it yourself or get help?

Fixes 1 to 4 are the safest place to start, though you should check your forms and key pages after switching PHP versions. Fixes 5 to 12 can break a layout, a menu or a form if they are done wrong, so always work on a staging copy with a fresh backup.

If you want a second pair of eyes, [book a free call](/book-a-call/). We will go through your PageSpeed report together, and I will tell you which three fixes will help your site the most. If you are also planning a new site, my guide to [WordPress website cost](/blog/wordpress-website-cost/) explains what to budget.
