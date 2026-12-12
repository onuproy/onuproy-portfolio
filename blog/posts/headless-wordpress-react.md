Headless WordPress with React means WordPress stores and manages your content, while a separate React front end shows it to visitors. It is a popular idea, and for some projects it is the right one. For many business sites, though, it adds cost and complexity without a clear payoff.

This guide explains how a headless setup works, when it makes sense, when it does not, and what it changes for your budget and your team. I build both classic WordPress sites and React front ends, so the aim here is a fair comparison, not a sales pitch for either.

## What "headless" actually means

A normal WordPress site does two jobs. It stores your pages, posts and products in the admin, and it turns them into the HTML pages visitors see, using a theme.

A headless setup splits those jobs. WordPress keeps the first job only. Your editors still log in to the familiar dashboard and write content there. The second job moves to a separate application, usually built with React and a framework such as Next.js. That application asks WordPress for content through an API and builds the pages itself.

WordPress offers two common ways to share content:

- The built-in **REST API**, which has been part of WordPress core since version 4.7.
- **GraphQL**, usually added with the free WPGraphQL plugin, which lets the front end ask for exactly the fields it needs.

The "head" in headless is the theme layer. You remove it and replace it with your own front end.

## How the pieces fit together

A typical headless project has three parts:

1. **WordPress** on normal hosting, used only as the content admin and the API.
2. **A React front end**, often Next.js, hosted on a platform such as Vercel, Netlify or your own server.
3. **The connection** between them: API calls, plus a way to rebuild or refresh pages when content changes.

Pages can be built ahead of time and served as static files, built on each request, or a mix of both. Next.js supports all of these, which is one reason it is so common in headless projects.

## When headless WordPress makes sense

Headless is worth the extra work when at least one of these is true.

### You need one content source for several channels

If the same content feeds a website, a mobile app, a kiosk screen or a partner's site, a headless setup lets every channel pull from one place. Editors write once, and each channel shows the content its own way.

### The front end is really an application

Some projects need dashboards, live filters, logged-in areas or complex interactions that feel more like an app than a website. React is built for that kind of interface. WordPress can still manage the marketing pages and blog behind it.

### You already have a React team

If your developers work in React every day, a headless setup lets them use the tools they know, while your marketing team keeps an editor they already understand.

### You want to keep WordPress out of public view

With a static or server-rendered front end, the WordPress admin can sit on a separate domain that visitors never touch. This reduces how much of WordPress is exposed to the public internet. It does not remove the need to keep WordPress updated.

## When it does not make sense

For a typical business site with a home page, service pages, a blog and a contact form, headless usually costs more than it returns.

### Plugins stop working on the front end

Many WordPress plugins add features by printing HTML through the theme: form builders, sliders, popups, SEO meta tags, cookie banners. In a headless setup there is no theme, so those features must be rebuilt in React or replaced with other services. Page builders such as Elementor are built around the theme, so their layouts do not carry over to a React front end without awkward workarounds.

### Editors lose the live preview

Classic WordPress shows editors exactly what a page will look like. Headless setups need extra work to offer a proper preview, and some never get one. That can slow content teams down more than any speed gain helps.

### You run two systems instead of one

Two codebases, two hosting accounts, two sets of updates and two places where something can break. A small change, such as adding a new block type, often needs a developer on both sides.

### Speed is not automatic

A headless site can be very fast, but so can a well-built classic WordPress site. I explain how in my post on [reaching a PageSpeed score of 100 on WordPress](/blog/wordpress-pagespeed-100/). A heavy React bundle can even make a headless site slower on phones. Speed comes from careful building, not from the architecture alone.

## Cost and team comparison

| Factor | Classic WordPress | Headless WordPress with React |
|---|---|---|
| Build cost | Lower | Usually much higher |
| Skills needed | WordPress, PHP, CSS | WordPress, React, a framework, hosting setup |
| Plugins on the front end | Work as normal | Must be rebuilt or replaced |
| Editor preview | Built in | Needs extra work |
| Hosting | One server | WordPress host plus front-end host |
| Best for | Most business sites, blogs, stores | Apps, multi-channel content, React teams |

If you are still deciding between WordPress and a fully custom build, my comparison of [WordPress and custom websites](/blog/wordpress-vs-custom-website/) covers that wider choice.

## What about WooCommerce?

Headless WooCommerce is possible, using the Store API or WPGraphQL extensions. It is also one of the harder versions of headless. The Store API covers cart and checkout, but many payment gateways, shipping tools and store plugins still expect a normal theme. Unless you have a clear reason and a budget to match, a fast classic WooCommerce store is usually the better choice for a small or medium shop.

## A middle path: React inside WordPress

You do not have to pick one side. The WordPress block editor is built with React, and a developer can add React-powered parts, such as a calculator, a filter or a booking widget, inside a normal WordPress page. You keep themes, plugins and live preview, and still get an app-like feature where you need it. For many projects this gives most of the benefit at a fraction of the cost.

## Questions to ask before going headless

- Which plugins do we rely on, and what replaces them on the front end?
- How will editors preview content before publishing?
- Who maintains the front end after launch, and what does that cost per month?
- What exactly does headless give us that a fast classic site cannot?

If the last question does not have a clear answer, a classic WordPress site is probably the right call. You can read the official [WordPress REST API handbook](https://developer.wordpress.org/rest-api/) to see what the API offers out of the box.

## Summary

- Headless WordPress with React keeps WordPress as the content admin and moves the front end to a separate React app.
- It makes sense for multi-channel content, app-like front ends and teams that already work in React.
- For typical business sites it often costs more, breaks many plugins and makes editing harder.
- Adding React features inside a normal WordPress site is a strong middle path.

Not sure which setup fits your project? [Book a free call](/book-a-call/) and we can talk through your goals, your team and your budget before you commit to an architecture.
