Core Web Vitals explained in one sentence: they are three numbers Google uses to measure how a page feels to a real visitor. How fast the main content appears, how quickly the page reacts when someone taps, and whether things jump around while it loads.

You do not need to be a developer to understand them. Below is each one in plain words, what a good score is, where to find your own numbers, and what usually fixes them.

## The three Core Web Vitals

| Metric | What it measures | Good | Needs work | Poor |
|---|---|---|---|---|
| LCP (Largest Contentful Paint) | How fast the main content appears | 2.5 s or less | 2.5 to 4 s | Over 4 s |
| INP (Interaction to Next Paint) | How fast the page reacts to taps and clicks | 200 ms or less | 200 to 500 ms | Over 500 ms |
| CLS (Cumulative Layout Shift) | How much the layout jumps unexpectedly | 0.1 or less | 0.1 to 0.25 | Over 0.25 |

Google looks at these numbers for real visitors over the last 28 days, and judges a page by the experience of the slower visitors, not the average one. To pass, at least 75 percent of visits must be in the "good" range for each of the three metrics.

### LCP: does the page look ready quickly?

LCP is the moment the biggest thing on the screen appears. On most business sites that is the hero photo, a large heading or a product image. Until it shows, the visitor is looking at a half-empty page and wondering whether to wait.

Common causes of a slow LCP are a slow server, a large image that is not compressed, a slider or video at the top of the page, and fonts or scripts that block the page from showing.

### INP: does the page react when I tap?

INP measures the delay between a tap or click and the moment the page shows a response. Think of tapping "Add to cart" and nothing happening for half a second. Visitors tap again, or give up. On shops this hits sales directly, which is why it is a big part of [WooCommerce speed optimization](/blog/woocommerce-speed-optimization/).

INP replaced an older metric called FID in March 2024. It is stricter, because it looks at every interaction on the page, not just the first one. Slow INP almost always comes from heavy JavaScript: page builders, chat widgets, tracking scripts and pop-up tools that keep the browser busy.

### CLS: does the page stay still?

CLS measures unexpected movement. You start reading, an image loads above the text, and everything jumps down. Or you go to tap a button and an ad pushes it away at the last moment.

The usual causes are images and videos without a set width and height, banners and cookie notices that appear on top of the content, and web fonts that change the size of the text when they load.

## Why business owners should care

Core Web Vitals are part of how Google ranks pages, but they are not the biggest part. Great content on a slow page can still rank, and a fast page with weak content will not rank just because it is fast.

The bigger reason is your visitors. A page that appears quickly, reacts instantly and does not jump feels trustworthy. A page that does the opposite feels broken, and people leave before they read your offer. Good Core Web Vitals are less about pleasing Google and more about not losing the people you already paid to bring in.

## Where to find your own numbers

You have two free places to look:

- **[PageSpeed Insights](https://pagespeed.web.dev/).** Enter any page. The top section, "Discover what your real users are experiencing", shows real visitor data if your site has enough traffic. The section below it is a lab test on a simulated phone. It is useful for finding problems, but it is not what Google uses to judge your site.
- **Google Search Console.** If you have verified your site, the Core Web Vitals report groups your pages into good, needs improvement and poor, for mobile and desktop separately. It groups similar pages together and rates each group by its worst metric, so one slow metric is enough to mark it as failing. This is the best overview for a whole site.

On small sites, PageSpeed Insights often shows data for the whole site instead of the single page, or "No data" if the site is too new. That simply means not enough visits have been recorded yet. In that case, use the lab test as your guide and aim for green there.

## Lab data and field data are different

This confuses many site owners. The lab test in PageSpeed Insights runs once, on a simulated mid-range phone with a slow connection. Field data comes from real Chrome users on all kinds of phones and networks over four weeks.

A page can score 95 in the lab and still fail in the field, for example when real visitors are on older phones. It can also score 70 in the lab and pass in the field. When you have field data, trust it first. Use the lab test to find what to fix.

## Core Web Vitals optimization: what fixes each one

| Problem | Usual fixes |
|---|---|
| Slow LCP | Faster hosting and page caching, compressed WebP images, no slider or video at the top, load the main image first |
| Slow INP | Fewer plugins and scripts, delay chat widgets and tracking until needed, lighter page builder setup |
| High CLS | Set width and height on images and embeds, reserve space for banners, use a matching fallback font |

For a full list in the order I work through it, see [why is my WordPress site slow](/blog/why-is-my-wordpress-site-slow/). If your site uses Elementor, the [Elementor speed guide](/blog/speed-up-elementor-website/) covers the builder settings that affect all three numbers.

## How long until Google notices?

Field data covers the last 28 days, so improvements show up slowly. After a fix, expect two to four weeks before the Search Console report changes. Do not undo a good change because the report has not moved after a few days. Keep a short note of what you changed and when, so you can match it to the report later.

## Core Web Vitals questions

### What are Core Web Vitals?

Core Web Vitals are three measurements from Google of how a page feels to real visitors: LCP for loading speed, INP for how fast the page reacts, and CLS for how stable the layout is. Google collects them from Chrome users who visit your site.

### Do Core Web Vitals affect SEO?

Yes, but they are one signal among many. Google uses them in its ranking systems, and it also says a good page experience does not replace relevant, helpful content. A fast page with weak content will not outrank a slower page that answers the question better.

### What does Core Web Vitals optimisation involve?

Optimisation (or optimization, in US spelling) means fixing what slows each metric down: a heavy hero image or slow server for LCP, too much JavaScript for INP, and images or ads without reserved space for CLS. On WordPress it usually also means fewer plugins and a lighter theme or page builder setup.

## A realistic goal

Aim for all three metrics in the green on mobile for your most important pages: the home page, your main service or product pages and your contact page. That is enough for most businesses. A perfect 100 lab score is a nice bonus, and you can see what it takes in [how I got this site to PageSpeed 100](/blog/wordpress-pagespeed-100/), but it is not required.

If you would rather hand the work over, my [website speed optimization service](/services/website-speed-optimization/) covers Core Web Vitals on WordPress, WooCommerce and custom sites.

Not sure what your numbers mean for your site? [Book a free call](/book-a-call/) and we will go through your report together.
