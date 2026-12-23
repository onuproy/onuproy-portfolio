I have built and looked after WordPress sites since 2018, at an agency and as a freelancer. Most of them use Elementor, ACF, WooCommerce and a few custom plugins. Over those years I kept running into the same small risk, so I built SnipTidy, a WordPress snippet plugin that puts safety first. This post explains why I made it, what it does, what it does not do yet, and what building it taught me.

## The small changes that keep breaking sites

Small changes are part of everyday work on a client site. Someone wants a CSS fix for a button on mobile. A shop needs a notice bar for a holiday sale. A client asks for a new line in the footer, or a video embed on one page.

None of these jobs are big. But look at where that code usually goes:

- **functions.php** in the theme, which runs as PHP on every page load.
- **The theme customizer**, where extra CSS sits in one long box with no history.
- **Code snippet plugins** that can run any PHP you paste into them.

All three work. All three have the same weak spot. One typo or a bad paste can break a live site. And in many setups there is no draft, no preview and no easy way back. You save, you refresh, and you find out.

When the site is fine, nobody thinks about this. When it is not, you are trying to find a missing bracket while visitors see a broken page. If you cannot reach the admin area, you need FTP or file manager access just to undo one line. I did not want small changes to carry that kind of risk.

## What I wanted from a WordPress snippet plugin

Before I wrote any code, I wrote down a short list of rules. Every feature in SnipTidy comes back to one of them.

### 1. Never run the user's code as PHP or JavaScript

This is the big one. SnipTidy never runs the code you type as PHP or JavaScript. Every snippet is checked against a strict allow-list before it can be published.

For CSS, that means modern CSS works, including media queries, custom properties, grid, flexbox, animations and @font-face. Risky rules such as @import, script breakouts and expressions are blocked. For HTML, content markup, images, tables and YouTube or Vimeo embeds are fine. Scripts and event handlers are never allowed.

Your code is checked and turned into safe output. It is never run as code on your server.

### 2. Draft first

Saving never touches your live site. Every change starts as a draft, and visitors keep seeing the live version until you publish. That sounds simple, but it changes how you work. You can save half-finished work, come back tomorrow, and nothing on the front end moves.

### 3. Preview before anyone else sees it

You can preview any draft privately in a sandboxed window, at desktop, tablet and mobile size. Your site is not changed. For me this matters most on mobile, because that is where a small CSS change most often surprises you.

### 4. Keep every version

Every version is kept. You can compare the live version, the editor and any saved version side by side, both settings and code, line by line. If an older version was better, you restore it as a new draft in one click. No more guessing what the CSS looked like last week.

### 5. A way to stop everything at once

There is an **Emergency Stop** on every SnipTidy screen and as a Dashboard widget. It pauses every snippet on the site at once. When you have fixed the problem, Resume brings everything back.

### 6. Recover on its own, and say what happened

If published output fails on the server, SnipTidy restores the last working version or pauses that snippet. It also logs it. The **Recovery Log** lists every automatic restore or pause, so you can see what happened instead of wondering why something disappeared.

### 7. Safe mode without logging in

Sometimes you cannot reach the admin area at all. For that case, you can add a SNIPTIDY_SAFE_MODE constant set to true in wp-config.php. That turns on safe mode without logging in, so you have a way out even on a bad day.

## Where snippets go and when they show

Safety is the main idea, but a WordPress snippet plugin also has to be useful. You choose where a snippet is inserted: the site head, after the body opens, the footer, before or after the post content, after a chosen paragraph, theme footer and sidebar hooks, or anywhere with a shortcode.

Then you choose when it shows:

- On the whole site, the front page, or one chosen page or post.
- On all screens, desktop only or mobile only, with your own breakpoint.
- For everyone, logged-in users or guests.
- On pages only or posts only, with chosen pages or posts excluded.
- Between a start and end date and time, in your site time zone.

If a rule can never match, SnipTidy shows a clear warning, so nothing fails silently. That last part came straight from experience. A snippet that quietly does nothing wastes as much time as one that breaks something.

## The snippet types

SnipTidy supports these types:

- **CSS**, with the limits I described above.
- **HTML**, for content markup, images, tables and video embeds.
- **Plain text**, shown exactly as written.
- **PHP text output**, a small, safe interpreter for simple dynamic text such as the site name or a copyright line. Your PHP is read, never executed, and the result is always escaped.
- **JavaScript DOM actions**, for simple page changes such as setting text, toggling a class or changing a colour, one action per line. Your lines become data for a fixed, built-in script.
- **XML**, as draft-only storage with syntax checks.

The editor has syntax highlighting, line numbers and live error checks as you type, with the exact line and a plain-language fix. It also keeps a private recovery copy of unsaved edits if your browser closes, and two people editing the same snippet cannot overwrite each other.

## The honest limits

I want to be clear about what SnipTidy is not, yet.

It does not run real PHP or real JavaScript. The PHP text output and DOM action types are deliberately small. If you need real PHP hooks or custom JavaScript today, use a plugin built for that purpose.

Advanced features are planned for later versions. The current list includes advanced PHP snippets for hooks and functions with error protection, advanced JavaScript beyond DOM actions, more HTML elements and CSS features, and more conditional logic rules such as user role, URL and post category.

I would rather ship a smaller tool that is safe than a bigger one that brings back the risk I was trying to remove.

## Who it is for, and who should use something else

SnipTidy is a good fit if you:

- Look after client sites and make small CSS, HTML or text changes often.
- Want drafts, previews and history for those changes.
- Want a way to stop everything quickly if something looks wrong.

It is not the right tool if you need to add PHP functions, hooks or custom scripts. For that, use a WordPress snippet plugin that is built to run code, and keep good backups. Also note that only administrators who can edit plugins can create, edit or publish snippets. If your site disables file editing in wp-config.php, SnipTidy shows a notice and editing is turned off.

## What building it taught me

A few lessons stayed with me, and they apply to client work as much as to plugins.

1. **Design for the failure case first.** It is easy to plan the happy path. The harder questions are what happens when a snippet fails, when the admin area is down, or when two people edit at once. Answering those first shaped the whole plugin.
2. **Make the safe path the default.** Drafts are not an option you turn on. Saving is always a draft. People follow the default, so the default has to be safe.
3. **Never fail silently.** Warnings for rules that cannot match, a Recovery Log for automatic fixes, and plain-language error messages all come from the same idea. People should know what happened and why.
4. **Saying no is part of the design.** Leaving out real code execution was the hardest decision. It also made everything else possible.

These are the same habits I try to bring to client sites. If you are wondering why care after launch matters so much, I wrote about [what WordPress maintenance really costs](/blog/wordpress-maintenance-cost/). And if a site feels heavy, here is [why a WordPress site gets slow](/blog/why-is-my-wordpress-site-slow/).

## Where SnipTidy is now

SnipTidy is at version 0.1.0. It needs WordPress 6.8 or later and PHP 8.2 or later, and it is licensed under GPLv2 or later. It does not contact any external service, does not track you and does not add credit links to your site.

I have submitted it to the WordPress.org plugin directory, and it is waiting for review. Until then, you can read the [SnipTidy source code on GitHub](https://github.com/onuproy/sniptidy). When it is approved, I will write a launch post.

## Tell me what you think

If you try SnipTidy, or you have a snippet workflow that works well for you, I would like to hear about it. Ideas and bug reports help the next version. And if you need help with your own site, I offer [WordPress development](/services/wordpress-developer/) for custom builds and fixes. You can [book a call](/book-a-call/) and we can talk it through.
