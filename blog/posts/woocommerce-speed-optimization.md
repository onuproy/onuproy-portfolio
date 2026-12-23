A slow store loses sales at every step: on the product page, in the cart and at checkout. WooCommerce speed optimization is harder than speeding up a normal WordPress site, because much of a store has to stay live. Carts, stock and sometimes prices change for each visitor, so you cannot simply cache everything.

This checklist is written for store owners. It follows the order I work in, starting with the changes that usually help the most.

## How to speed up WooCommerce: the short version

If you only have an hour, do these in order. Each step is explained in more detail below.

1. Test your home, product and cart pages in PageSpeed Insights on a phone.
2. Make sure your hosting has enough PHP workers and object caching.
3. Cache product and category pages, but never the cart, checkout or My Account pages.
4. Resize product photos to about 1,200 to 1,600 pixels wide and serve them as WebP.
5. Remove plugins that load on every page but only help on one.
6. Cut checkout fields you do not need and load payment scripts only where they are used.
7. Clean the database and move to HPOS once your plugins support it.

## Signs your store needs speed work

You do not always need a test to know something is wrong. These are the signs store owners usually notice first:

- Product pages take more than a few seconds to show the main photo on a phone.
- Adding to cart or applying a coupon makes the page hang for a moment.
- The WooCommerce admin is slow, especially the Orders and Products screens.
- Many visitors add products to the cart but never finish checkout.
- Your mobile score in PageSpeed Insights is far lower than your desktop score.

If two or more of these sound familiar, start with the checklist below.

## Before you start: measure three pages

Test three pages in [PageSpeed Insights](https://pagespeed.web.dev/) on mobile: your home page, a typical product page and the cart page. Write down the Performance score and the LCP (how long the main content takes to appear) for each one.

Test the same three pages after every group of changes below. That way you know what helped, and you can undo anything that did not. If you are not sure what the numbers mean, my guide to [why a WordPress site gets slow](/blog/why-is-my-wordpress-site-slow/) explains them.

## Hosting and server

- **Enough PHP workers for your traffic.** Cart and checkout pages cannot be cached, so every visitor there needs the server to do real work. Cheap shared plans often slow down exactly here.
- **The newest PHP version your plugins support.** Ask your host to switch, then test checkout and your payment method straight away.
- **Object caching (Redis or Memcached)** if your host offers it. It can speed up the cart, checkout and the admin area, where page caching does not help.
- **A CDN** for images and static files if many of your buyers are far from your server.

## Caching, done the WooCommerce way

- **Cache product, category and content pages.** These look the same for every visitor and benefit the most.
- **Never cache the cart, checkout and My Account pages.** Good cache plugins exclude them by default, but check that yours does. A cached cart can show one customer's items to another.
- **Check the cart fragments script.** Older themes and plugins load it on every page to update the mini cart, which adds an extra request for every visitor. Since version 7.8, WooCommerce only loads it on pages that show the classic Cart widget (some themes, like Storefront, build that widget into the header). The newer Mini-Cart block does not use it at all. If your store still loads it everywhere, find out which theme or plugin asks for it, or consider switching to the Mini-Cart block. ([WooCommerce explains the change here.](https://developer.woocommerce.com/2023/06/16/best-practices-for-the-use-of-the-cart-fragments-api/))

## Product images

Product photos are usually the heaviest part of a store.

- **Upload at a sensible size,** about 1,200 to 1,600 pixels wide, and use WebP.
- **Check the image sizes** your theme and WooCommerce use for product, catalog and thumbnail images, and regenerate thumbnails after changing them.
- **Lazy load gallery images, but not the main product image.** The main photo is often the LCP element, so it should load first.
- **Use zoom, 360 views and gallery videos only where they help sales.** Each one adds scripts to the product page.

## Plugins

Stores tend to collect plugins over the years.

- **List every plugin and what it does for sales.** Remove the ones that no longer earn their place.
- **Watch for plugins that load on every page** but are only needed on one: wishlists, size charts, product filters, review widgets and pop-ups.
- **Check your theme and page builder.** A heavy theme or builder adds scripts and styles to every product page. If your store uses Elementor, see [how to speed up an Elementor site](/blog/speed-up-elementor-website/).
- **Replace heavy all-in-one plugins** with lighter single-purpose ones, or with a few lines of custom code where that is safer.

## Category and search pages

- **Show a reasonable number of products per page,** usually 12 to 24, with pagination or a "load more" button instead of hundreds at once.
- **Check your product filters.** Some filter plugins run slow database queries on every click. If filtering feels slow, try a filter plugin that builds its own index.

## Cart and checkout

This is where a slow store loses the most money.

- **Remove checkout fields you do not need.** Every extra field is a reason to leave, and some add scripts.
- **Load payment scripts only where they are needed,** if your payment plugin allows it. Some load on every page by default.
- **Test the full checkout on a real phone** with a slow mobile connection. Buy something cheap yourself, from start to finish.

## Database and housekeeping

- **Clean expired sessions, old transients and post revisions,** but only after a full backup.
- **Look at the Action Scheduler** (WooCommerce > Status > Scheduled Actions). Thousands of failed or pending tasks can slow down the admin and background jobs.
- **Use High-Performance Order Storage (HPOS)** if all your plugins support it. It stores orders in their own tables instead of mixing them with posts. Stores created on WooCommerce 8.2 or later use it by default. Older stores can switch under WooCommerce > Settings > Advanced > Features: turn on compatibility mode first, let the orders sync, then switch.

## What to expect

In my experience, hosting, caching and images give the biggest gains. Plugins and checkout clean-up make the store feel faster where it matters most. The database work keeps it fast over time.

Speed is also not a one-time job. New plugins, theme updates and seasonal pop-ups slowly add weight again. Run the same three tests every few months, and again after any big change to the store, so you catch problems before your customers do.

Do not chase a perfect score on every page. A product page that appears quickly and a checkout that responds instantly to every tap are worth far more than a 100 on your About page. If you are curious what a perfect score takes, I wrote up [how I got this site to PageSpeed 100](/blog/wordpress-pagespeed-100/).

If you would rather have someone do this for you, that is what my [WooCommerce development](/services/woocommerce-developer/) and [speed optimization](/services/website-speed-optimization/) services cover.

## WooCommerce performance questions

### Why is my WooCommerce site so slow?

Most slow stores share the same three causes: hosting that runs out of PHP workers, product photos that are far too large, and plugins that load on every page. Cart and checkout pages cannot be cached, so a weak server shows up there first.

### Which cache plugin works best with WooCommerce?

Use the one that matches your server. On LiteSpeed hosting that is LiteSpeed Cache. On other hosts, the host’s own cache or a well-known plugin works fine. Whichever you pick, check that the cart, checkout and My Account pages are excluded.

### Can I speed up WooCommerce without changing hosting?

Often, yes. Caching, image clean-up and removing heavy plugins can make a big difference on their own. But if the cart and checkout still slow down when several people shop at once, the server is usually the limit.

### Does WooCommerce itself slow WordPress down?

A store does more work than a blog: it adds scripts, database tables and background jobs. That means it needs more server power. Set up with care, a WooCommerce store can still load fast on a phone.

Running a store that feels slow? [Book a free call](/book-a-call/) and I will look at your product and checkout pages with you.
