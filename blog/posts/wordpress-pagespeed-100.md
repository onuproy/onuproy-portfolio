This site, onuproy.dev, runs on WordPress. It has a large hero photo, scroll animations, a booking calendar and a contact form with file upload. Every page gets a WordPress PageSpeed 100 score for Performance, Accessibility, Best Practices and SEO in [PageSpeed Insights](https://pagespeed.web.dev/), on mobile and desktop.

A perfect score is not magic, and it does not need a special host. It came from a handful of small decisions. Here are the ones that mattered most, in the order I made them.

[[PSI_SCREENSHOT]]

## Why the mobile PageSpeed score is the hard one

PageSpeed Insights runs a Lighthouse lab test on your page twice. The desktop test uses a fast computer. The mobile test pretends to be a mid-range phone on a slow mobile connection, so every extra file and every slow script hurts much more. That is why many sites score well on desktop and much lower on mobile.

So every step below was tested on the mobile score first. If a change helped mobile, desktop followed.

## The steps, in the order I took them

### Step 1: Decide what the page actually needs

Most slow sites load things "just in case". I started by listing what each page must show in the first second: the headline, the photo and the main button. Everything else could wait. That one rule drove every step below.

### Step 2: Skip the heavy theme

The pages are rendered by a small custom plugin, not a multi-purpose theme or a page builder. The HTML is hand-written, the CSS for each page sits inside the page itself, and there are no extra stylesheets to download. Content is still editable in WordPress through custom fields, so the site is easy to update.

You do not need to go this far on every site. But every file you do not load is a file that cannot slow you down.

### Step 3: Host the font yourself, and stop the text from jumping

Google Fonts adds a connection to another server before text can show. I host one Inter font file on the site itself, containing only the Latin character set.

There is a second, quieter problem. When the web font finishes loading, the text can change size and push the layout around. That counts as layout shift (CLS), and it cost the contact page points on mobile. The fix was a fallback font with adjusted size settings, so the system font takes almost exactly the same space as Inter. When Inter arrives, the text does not visibly move.

### Step 4: Serve the right image size to every screen

The hero photo exists in three WebP sizes (800, 1,200 and 1,600 pixels wide). The browser picks the smallest one that looks sharp on that screen. A phone never downloads the desktop file.

The hero image is also marked as high priority, so the browser fetches it ahead of other images. Images further down the page load lazily, only when the visitor scrolls near them. Every image has a width and height, so the browser reserves its space before the file arrives.

### Step 5: Do not hide the main content behind an animation

The first version of the hero faded in with a blur effect. It looked nice, but Google measures when the largest element becomes visible (LCP), and a fade-in delays that moment. I removed the intro animation from the hero. The scroll animations further down the page stayed, because they do not affect the first view.

### Step 6: Load third-party tools only when someone needs them

The booking page uses a Cal.com calendar. Loading it right away would add a large amount of JavaScript from another server. Instead, it loads after the visitor's first scroll, tap or key press, or after five seconds. Visitors do not notice the difference, but the PageSpeed test does.

The same idea works for chat widgets, video players and maps. On the blog, YouTube videos show as a light preview image and only load the real player when someone clicks play.

### Step 7: Let the server and the cache do their job

The site uses LiteSpeed Cache, so visitors get a ready-made copy of each page instead of WordPress building it again. After every update I clear the cache, so nobody sees an old version. A good cache will not fix a heavy page, but a fast page without a cache still wastes time on the server.

### Step 8: Fix the small accessibility items

The last points came from small things, mostly text with too little colour contrast against its background. Each one is a five-minute fix, and together they took Accessibility to 100.

### Step 9: Test like a visitor, not like a robot

A perfect score means nothing if the menu breaks on a tablet. After every change I test every page at phone, tablet, laptop and wide-screen sizes, click every button, open every menu and send a real form. Then I run PageSpeed again. Scores change a little from run to run, so I check more than once.

## Mistakes that cost me points

Not every step worked the first time. These are the ones worth knowing about:

- **The blur intro on the hero.** It made the page feel polished, but it pushed LCP back on mobile.
- **Fonts from Google's servers.** The first version loaded Inter from Google Fonts. The extra connection to another server cost time before any text could show.
- **A font swap that moved the text.** The contact page looked fine on my screen but lost points for layout shift on the mobile test. It only showed up in the report, not to the eye.

The lesson from all three: test on the mobile score after every change, because some problems are invisible on a fast laptop.

## Do you need a 100 too?

No. A perfect score is a nice proof of quality, but your visitors care about how fast the page feels, and Google Search looks at Core Web Vitals from real visitors, not at the Lighthouse score. Moving a mobile score from the 30s into the 80s or 90s already makes the site feel noticeably faster.

If your site is slow and you are not sure why, start with my list of [12 common reasons a WordPress site is slow](/blog/why-is-my-wordpress-site-slow/). Or [book a free call](/book-a-call/) and we will go through your PageSpeed report together.
