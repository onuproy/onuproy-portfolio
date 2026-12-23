You built an app with Lovable, Bolt, v0, Replit or Cursor. It worked in the preview, people started using it, and now something is broken. Maybe a page is blank, logins fail, or every new prompt seems to break two other things. This is the point where many founders get stuck, and it is one of the jobs I take on as a developer. Here is how to fix an AI-generated app without making it worse.

An AI-generated app is still normal code. React, Next.js, Supabase, Stripe and Vercel work the same way no matter who wrote the code. You can fix an AI-generated app with the same steps a developer uses on any project. This guide shows you those steps in order.

## How to fix an AI-generated app: the short version

1. Stop prompting and save a working copy in Git.
2. Read the real error in the browser console and the server logs.
3. Find the last change that worked, and compare it with the broken one.
4. Fix one problem at a time, and test after each fix.
5. Check your database rules and secret keys before you launch.

The rest of this post explains each step, plus the most common problems in AI-built projects.

## Step 1: Stop prompting and save what you have

When an app breaks, the natural reaction is to ask the AI to fix it. Sometimes that works. Often the tool rewrites a large part of the code to fix one line, and the app ends up worse than before.

Before you change anything else:

- **Connect the project to GitHub** if it is not already. Lovable, Bolt and v0 can all sync or export code to a repository.
- **Make one commit or export of the current state,** even if it is broken. You need a fixed point to compare against.
- **Write down what broke and when.** "Login stopped working after I asked it to add a profile page" is very useful. "It broke" is not.

## Step 2: Read the real error

AI tools often show a friendly message like "Something went wrong". The real reason is almost always written down somewhere else.

- **The browser console.** Open your app, press F12 (or right-click and choose Inspect), and open the Console tab. Red lines usually say what failed and often point to the file.
- **The Network tab.** Reload the page and look for requests in red. A 401 or 403 usually means a login or permission problem. A 500 means the server side failed.
- **Your hosting logs.** Vercel, Netlify and Replit all keep build and function logs. A build error here explains why the live site is old or blank.
- **Your database logs.** Supabase has logs for the API, the database and auth in its dashboard.

Copy the exact error text. It is the single most useful thing you can give to a developer, or to the AI tool if you try again.

## Step 3: Find the last version that worked

If your code is in Git, you can see exactly what changed between the version that worked and the one that does not. Most AI tools also keep their own history of versions.

Go back to the last good version and check that it still works. If it does, the bug is somewhere in the changes after it. Now you are looking at a few files instead of the whole app. If even the old version is broken, the cause is outside the code: an expired API key, a changed database setting or a hosting change.

## Step 4: Fix one thing at a time

AI-generated apps often have several small problems at once. Fixing them all in one big change makes it hard to know what helped. Fix one, test it, commit it, then move to the next.

If you keep using the AI tool for fixes, give it narrow instructions. Name the file, paste the exact error, and ask it to change nothing else. This stops most of the "fix one thing, break two" loop.

## Common problems in AI-built apps and how to fix them

### Data that anyone can read

This is the most serious one, and the app usually looks fine while it happens. Many AI-built apps use Supabase, and the browser talks to the database directly with a public key. What protects your data is Row Level Security (RLS): rules in the database that decide who can read or change each row.

If a table has no RLS, or has a rule that allows everyone, anyone can read or change that table, because the public key ships with your site. Check every table in the Supabase dashboard. Each one should have RLS turned on and policies that match how the app should work, for example "users can only see their own orders". Supabase explains this in its [Row Level Security guide](https://supabase.com/docs/guides/database/row-level-security).

### "Permission denied" on new tables

This one is new, so it catches people out. Since late 2026, Supabase [no longer exposes new tables to its Data API automatically](https://supabase.com/changelog/45329-breaking-change-tables-not-exposed-to-data-and-graphql-api-automatically). Existing tables keep their access, but each new table in the public schema needs an explicit grant for the anon, authenticated and service_role roles. If your AI tool created a table without those grants, the app gets a "permission denied for table" error, even though the code looks right. The fix is a short SQL migration that adds the grants, together with the right RLS policies.

### Secret keys in the browser

AI tools sometimes put a secret key in front-end code to make a feature work quickly: a Stripe secret key, an OpenAI or Claude API key, or the Supabase service role key. Anything in front-end code can be seen by visitors. Move those calls to a server function or edge function, keep the keys in server-side environment variables, and replace any key that was exposed. Anything prefixed with VITE_ or NEXT_PUBLIC_ still ends up in the browser. If your app calls OpenAI or Claude, this is part of [a secure AI integration](/services/ai-integration/).

### Payments that half work

Stripe checkout often works in the preview, but the step after payment does not. The usual cause is a missing or wrong [Stripe webhook](https://docs.stripe.com/webhooks). Stripe tells your app "this customer paid" through a webhook. If it is not set up for the live site, or it uses the test-mode signing secret on the live site, people pay but never get access. Test the full flow in Stripe's test mode, including a failed card and a cancelled subscription.

### It works in the tool but not on the live site

Common causes are missing environment variables on the host, a different Node version, routes that only work in the preview, and build errors that the tool ignored. Compare the environment variables in the tool with the ones on Vercel, Netlify or your server, one by one.

### Slow and fragile front ends

After many prompts, the same component often exists three times with small differences. Pages load huge bundles, and layouts break on phones. Cleaning this up is not urgent on day one, but it makes every future change safer and faster.

## When to bring in a developer

You can fix a lot yourself with the steps above. It is worth getting [help to fix an AI-built app](/services/fix-ai-built-app/) when:

- Real users or payments are involved and you are not sure your data is protected.
- You have tried to fix the same bug for days and the app keeps getting worse.
- You want to launch and need someone to check security, payments and deploys first.
- The app has grown past what the AI tool can keep in its head, and changes break unrelated pages.

A good developer will not throw away your app and start again unless that is really cheaper. Most AI-built projects can be cleaned up and kept. If you want help, start with a clear description of the problem. My guide on [how to brief a web developer](/blog/how-to-brief-a-web-developer/) shows what to include.

## Frequently asked questions

### Can I keep using Lovable or Bolt after a developer fixes the code?

Usually, yes. As long as the code stays in the same Git repository, you can keep using the tool for new features. Ask the developer to tell you which parts are sensitive, such as auth and payments, so you can avoid prompting changes there.

### Is AI-generated code safe to launch?

It can be, but it should be checked first. The code itself is often fine. The usual risks are database rules, exposed keys and missing checks on the server. A developer can usually check those before launch.

### Should I rebuild my AI-built app from scratch?

Rarely. Rebuilding throws away work that often runs well. It makes sense only when the core data model is wrong, or when the code is so tangled that every change breaks something. A short code review tells you which case you are in.

### Why does my vibe-coded app break every time I add a feature?

The AI often rewrites shared code to add one thing, and there are no tests to catch what else changed. Narrow prompts, one change at a time, and a Git commit after each working step stop most of this.

### How much does it cost to fix an AI-built app?

It depends on what is wrong. A login bug and a full security clean-up are very different jobs. A short review of the code comes first, so you know the real problems before you pay for fixes.

## Get help fixing your AI-built app

Built with Lovable? See [how to fix a Lovable app that keeps breaking](/blog/fix-lovable-app/). Not broken yet but about to launch? Run through the [production-ready checklist](/blog/vibe-coded-app-production-ready/), or ask for a [vibe-coded app audit](/services/vibe-code-audit/) before real users arrive.

Fixing apps built with AI tools is one of my main services. I fix the cause, check security and payments, and get the app ready to launch. See [how I fix AI-built apps](/services/fix-ai-built-app/), or [book a free call](/book-a-call/) and we can look at yours together.
