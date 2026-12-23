You built something with Lovable, Bolt, v0, Base44, Replit or Cursor, and it works. Friends have tried it. Now you want real users, and maybe real payments. Before you flip that switch, it is worth asking a plain question: is your vibe coded app production ready? This post gives you a checklist to answer it, section by section, from data security to who owns the code.

A working demo and a production app are not the same thing. A demo only has to work when you click through it. A production app has to keep working when strangers use it in ways you did not plan, when a payment fails at 2 a.m., and when you are not watching. None of the items below are exotic. They are the same things a developer checks on any app before launch. AI tools just tend to skip them, because they are focused on making the feature you asked for appear on screen.

If your app is already broken, start with my guide on [how to fix an AI-generated app](/blog/fix-ai-generated-app/). This checklist is for the step after that, when the app works and you want to know if it is safe to open the doors.

## How to use this vibe coded app production ready checklist

Go through each section below and mark every item as done, not done, or not sure. Be honest. "Not sure" counts as not done until someone checks it. At the end, the section on failed items explains what to do with your list.

You do not need to read code to use most of this. Where an item needs a developer, the list says so.

## 1. Security and data

This is the section that matters most. A slow app loses some users. A leaky app can expose all of them.

### Row Level Security on every table

If your app uses Supabase, Row Level Security (RLS) is what keeps each user's data private.

- **RLS is on for every table** in the public schema.
- **Policies match how the app should work,** for example "users can only see their own orders".
- **The Security Advisor in the Supabase dashboard shows no errors.**

Why this matters, the common mistakes and how to test policies are all in the guide to [Supabase Row Level Security](/blog/supabase-row-level-security/). Read it before you launch.

### Secret keys stay on the server

Some keys are meant to be public. Others must never reach the browser: the Supabase service role or secret key, the Stripe secret key, and API keys for OpenAI, Claude or other paid services.

- **No secret key is in front-end code** or in an environment variable with a public prefix like VITE_ or NEXT_PUBLIC_.
- **Any key that was ever exposed has been rotated.**
- **Keys are not committed to your Git repository.**

How keys leak and how to clean them up is covered in the post on [vibe coding security risks](/blog/vibe-coding-security-risks/), along with the other gaps worth checking before launch.

### Auth that holds up

- **Email confirmation and password reset work** on the live domain, not only in the preview.
- **Auth emails actually arrive.** Supabase's [production checklist](https://supabase.com/docs/guides/deployment/going-into-prod) recommends your own SMTP provider, so you control how reliably auth emails are delivered.
- **Admin pages check the user's role on the server,** not just by hiding a button in the interface.
- **Rate limits are set** so one person cannot hammer your sign-up or login forms.

## 2. Payments

If money moves through your app, a mistake here costs you directly. A common problem is a checkout that works while the step after payment does not.

### Live keys and live objects

- **The live site uses Stripe live keys,** and the preview or staging site uses test keys. Never mix them.
- **Products and prices exist in live mode.** Stripe's [go-live checklist](https://docs.stripe.com/get-started/checklist/go-live) points out that objects you create in a sandbox, such as products and coupons, are not usable in live mode. You need to recreate them.
- **No API keys are written into the code.** Stripe's checklist also suggests rotating your keys before launch in case they were saved somewhere during development.

### Webhooks

Stripe tells your app "this customer paid" or "this subscription was cancelled" through webhooks. Without them, a user can pay and never get access, or cancel and keep access forever.

- **A live webhook endpoint is registered** in your Stripe account, separate from the test one.
- **The live endpoint uses the live signing secret,** and your code verifies the signature on every event.
- **Your code handles duplicate and delayed events,** and does not assume events arrive in order. Stripe lists all three in its go-live checklist.
- **You tested the full flow:** a successful card, a declined card, a cancelled subscription and a refund.

## 3. Reliability

Things will break. What matters is whether you find out before your users email you.

### Error tracking and logging

- **Front-end errors are reported somewhere you can see them.** An error tracking tool collects crashes from real users' browsers, with the page and the error message.
- **Server and function logs are switched on and kept.** Vercel, Netlify, Replit and Supabase all have logs. Know where yours are before you need them.
- **Logs do not store sensitive data** like passwords, full card details or private messages.

### Backups

- **You know what backups your plan includes.** Database backups depend on your provider and plan. On Supabase, for example, Free plan projects cannot download backups, and the production checklist suggests Point-in-Time Recovery if you need to lose less data in a failure.
- **You have tried a restore,** or at least know the steps. A backup you have never restored is a hope, not a plan.
- **Files that users upload are covered too,** not only the database.

### Staging vs production

- **You have a separate staging environment** with its own database and test keys. New features go there first.
- **Changes reach production in a known way,** for example by merging to a main branch, not by prompting directly on the live app.
- **Database changes are saved as migrations,** so you can repeat them on production in the same order.

## 4. Performance

Most early apps do not need deep performance work. They do need to avoid the obvious traps.

- **Pages load in a reasonable time on a phone** over a normal mobile connection. Test on a real device, not just your laptop.
- **Images are resized and compressed.** AI tools often drop full-size images straight into the page.
- **Database queries have indexes** on the columns you filter by, such as user_id. Supabase's Performance Advisor helps you find slow queries.
- **Lists are paginated.** A page that loads every row in a table works with ten users and falls over with ten thousand.
- **No duplicate components or libraries.** After many prompts, the same thing often ships three times.

## 5. SEO for public pages

This section only applies to pages you want people to find on Google: your landing page, pricing page, blog or public profiles. Your logged-in dashboard does not need SEO.

The main issue is rendering. Many vibe-coded apps are single-page React apps. The server sends an almost empty page, and JavaScript builds the content in the browser. Search engines can often process JavaScript, but it is slower and less reliable than plain HTML. Many link preview tools for social apps and chat apps do not run JavaScript at all, so a shared link can show a blank card.

- **Public pages send real content in the HTML,** through server rendering or pre-rendering. A framework like Next.js can do this, or you can keep marketing pages on a separate site.
- **Each public page has its own title and meta description.**
- **You have a sitemap and a robots.txt,** and private areas are not indexed.
- **Shared links show a proper preview image and title.**

## 6. Legal basics

This is a developer's list, not legal advice. It covers what should exist. What it should say depends on where you and your users are, so ask a qualified person about the wording.

- **A privacy policy** that explains what data you collect, why, and which services you share it with, such as your database host, payment provider and analytics.
- **Terms of service,** especially if you take payments or host user content.
- **Cookie consent** if you use analytics or ad tracking cookies and have users in places that require it.
- **A way for users to delete their account** and their data.

## 7. Ownership

This one is easy to skip and painful to fix later. If you do not control the accounts, you do not really own the app.

- **The code is in a GitHub repository you own,** not only inside the AI tool. Lovable, Bolt and v0 can all sync or export to GitHub.
- **You are the owner of every service account:** hosting, database, Stripe, email, domain registrar and analytics. Freelancers and agencies should be added as members, not owners.
- **The domain is registered in your name,** with auto-renew turned on.
- **You have a list of every service the app uses,** with who can log in to each one and where the bills go.

## 8. Maintainability

You will want to change the app after launch. Maintainability decides whether that is a small job or a scary one.

- **Someone other than the AI can read the code.** Folders make sense, names are clear, and there is not a 2,000-line file holding half the app.
- **There is a short README** that explains how to run the app locally and where the environment variables come from.
- **Key flows have tests.** You do not need tests for everything. Start with sign-up, login, payment and the one action your app exists for.
- **Dead code and unused packages are removed.**

## What to do when items fail

Almost every vibe-coded app fails some of this list. That is normal. The point is to know which failures matter now and which can wait.

1. **Fix security and payment items first.** Open tables, exposed keys and broken webhooks can hurt users and cost money. Do not launch with these open.
2. **Then ownership and backups.** They are quick to fix and protect you from losing the whole project.
3. **Then reliability.** Error tracking and staging make every later fix safer.
4. **Leave performance, SEO and maintainability for after launch** unless they block your users or your marketing.

For each failed item, decide who will fix it. Some you can do yourself in the dashboard, like turning on RLS or registering a live webhook. Others need someone who reads code. If you are not sure where you stand, [a vibe-coded app audit](/services/vibe-code-audit/) gives you a clear list of what is wrong and what to fix first.

If the list is long, or the app keeps breaking as you fix it, that is when a developer saves time. I [fix and finish AI-built apps](/services/fix-ai-built-app/) and keep the parts that work. If the core of the app needs rethinking before you grow, [MVP development](/services/mvp-development/) may be the better fit.

## FAQ

### How do I make my vibe coded app production ready?

Work through the checklist in order of risk. Lock down your data and keys first, then make payments reliable, then set up backups, error tracking and a staging environment. After that, look at speed, SEO for public pages and code quality. Get a developer to check anything you are not sure about.

### Is my vibe coded app production ready if it works in the preview?

Not necessarily. The preview proves the features work for you. It does not prove your data is private, that payments complete when webhooks are involved, or that you will know when something breaks. Those checks need to be done on the live setup.

### Can I launch with some items still failing?

Yes, for some items. Slow pages or messy code can wait a little. Open database tables, secret keys in the browser and payments without working webhooks should not. Fix those before real users arrive.

### How long does it take to make an app production ready?

It depends on how many items fail and which ones. Turning on RLS or registering a live webhook can take minutes. Untangling auth or payments that were built across many prompts takes longer. Going through the list first tells you which case you are in.

## Want someone to check your app before launch?

If you want a second pair of eyes before real users and payments arrive, I can go through this list with you and tell you what needs fixing first. [Book a call](/book-a-call/) and we can look at your app together.
