Elementor is the reason many business owners can edit their own website, and that matters. It also has a reputation for slow pages, and that is only partly deserved. Elementor adds some weight, but most slow Elementor sites are slow because of how they were built, not because of Elementor itself.

If you want to speed up an Elementor website without paying for a rebuild, this is the order I work in. Make a full backup or a staging copy before you start, and test the site after every change.

## First, find out what is actually slow

Run your home page and your most important landing page through [PageSpeed Insights](https://pagespeed.web.dev/) on mobile. Then open the "Diagnose performance issues" section and look at two things:

- **Which element is the LCP (Largest Contentful Paint).** On Elementor sites this is almost always the hero image, a background image or the main headline. That tells you where to start.
- **Which files appear under "Reduce unused JavaScript" and "Reduce unused CSS".** The file names usually show which plugin they come from. If you see five add-on packs there, you already know part of the answer.

If the server itself is slow to answer, fix that first. My guide to [why a WordPress site is slow](/blog/why-is-my-wordpress-site-slow/) covers hosting and caching in more detail.

## Elementor settings and layout

### 1. Turn on Elementor's own performance features

Go to Elementor > Editor > Settings (Elementor > Settings in older versions) and open the Performance and Features tabs. Depending on your version, you will find options such as Optimized Image Loading, Lazy Load Background Images and Inline Font Icons. Turn them on one at a time and check the site after each one.

Newer versions also have Element Caching, which saves the finished HTML of a widget so it does not have to be built again on every visit. It is still marked as experimental, and Elementor itself warns not to use it on widgets with dynamic content, such as a shortcode or anything that changes per visitor. Use it only on static widgets. You can switch it on or off for each widget under Advanced > Cache Settings.

### 2. Use containers, not nested sections

Old Elementor layouts put sections inside columns inside sections. Each level adds more HTML for the browser to read. Flexbox containers do the same job with far fewer elements.

You do not have to convert the whole site. Start with the heaviest pages, usually the home page and the main landing pages. They become lighter and easier to edit at the same time.

### 3. Fix the hero section

The top of the page decides your LCP. The usual problems are:

- a background video or a slider
- a large background image set in CSS, which the browser discovers late
- an entrance animation on the headline or the image

Use one optimized image, add it as a normal image widget when the design allows it, and remove entrance animations from anything above the fold. The animation may look nice, but it delays the moment Google counts the page as loaded. I removed exactly this kind of intro on my own site, and I explain why in [how I got this site to PageSpeed 100](/blog/wordpress-pagespeed-100/).

### 4. Keep fonts and icons simple

Every font family and weight you choose in Elementor is another file to download. Pick two fonts and two or three weights in Site Settings, and use them everywhere. If you host the fonts on your own site, set Google Fonts to Disable under Elementor > Editor > Settings > Advanced, so they are not loaded twice.

Icon fonts such as Font Awesome load a full set of icons to show a few. Inline Font Icons or simple SVG icons are much lighter.

## Plugins, images and scripts

### 5. Remove add-on packs you barely use

Elementor add-on plugins often load the CSS and JavaScript for all of their widgets on every page, even if you only use one widget. List your add-ons, find which widgets you actually use, and replace or remove the rest. Many add-ons also have their own setting to turn off unused widgets, which is the quickest win.

### 6. Optimize images before Elementor sees them

Upload images at roughly the size they are shown, and use WebP. Set image widgets to a real size instead of "Full". For background images, use the responsive settings to give mobile a smaller image than desktop. A phone should never download a 2,500-pixel background.

### 7. Add proper caching

Elementor pages benefit a lot from page caching. Use the cache your host recommends, such as LiteSpeed Cache on LiteSpeed servers. After you change Elementor settings, regenerate its CSS files (Elementor > Editor > Home > Tools > Clear Files & Data; older versions call it Regenerate CSS & Data under Elementor > Tools) and clear the cache, so visitors get the new files.

### 8. Delay what is not needed at first

Pop-ups, chat widgets, sliders far down the page and tracking scripts can wait until the visitor scrolls or taps. Most cache plugins have a "delay JavaScript" option for this. Test forms, menus and pop-ups carefully after turning it on, because this is the setting most likely to break something.

## How much faster will it get?

That depends on where the site starts. A site with a slow host, ten add-ons and a video hero has a lot of room to improve. A site that is already clean will gain less. What matters is that you measure before and after each step, so you know which changes helped and which ones you can undo.

You also do not need a perfect score. Getting the mobile Performance score into the 80s or 90s, with a good LCP and no layout shift, is a healthy target for most Elementor sites.

## When a rebuild is the better choice

Sometimes fixing costs more than starting fresh. A rebuild makes sense when:

- the site depends on many add-ons and an old theme that is no longer updated
- layouts break on mobile and every fix creates a new problem
- the design no longer fits your business, so you would change most pages anyway

In most other cases, the steps above get an Elementor site to a fast and healthy state without losing the editor your team already knows.

Not sure if your Elementor site should be fixed or rebuilt? [Book a free call](/book-a-call/) and I will tell you honestly which costs less.
