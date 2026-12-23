Tools like Lovable, Bolt, v0, Base44, Replit and Cursor can turn an idea into a working app in a weekend. That speed is real, and so are the vibe coding security risks that come with it. The AI is trained to make features work. It is not trained to ask who else can use them. This guide walks through the problems that show up most often in AI-built apps, and how to fix each one.

None of this means your app is doomed. Many of these issues are quick to fix once you find them. The hard part is knowing where to look.

## Why AI-built apps have their own security gaps

An app made by prompting is still normal code. React, Next.js, Supabase and Stripe behave the same no matter who wrote the code. The difference is in how the code gets written.

When you ask an AI tool to "make the dashboard load", it changes whatever it needs to make the dashboard load. If a permission check is in the way, it may remove it. If a query fails, it may reach for a more powerful key. The preview works, so nobody notices. The [OWASP Top 10:2025](https://owasp.org/Top10/2025/A01_2025-Broken_Access_Control/) lists broken access control as the number one web application risk. Several of the issues below are forms of it.

## The main vibe coding security risks and how to fix them

Below are the issues in rough order of how often they cause real damage. You do not need to fix everything on day one. Start at the top.

### 1. Missing or loose database rules

In Supabase apps, Row Level Security (RLS) is what keeps one user out of another user's data. A table with RLS off, or with a policy that lets every row through, can be read or changed by anyone who has your public key, and that key ships with your site.

The fix is to turn RLS on for every table and write owner-only policies for each action. The details, including views, insert rules and how to test, are in the guide to [Supabase Row Level Security](/blog/supabase-row-level-security/). If you only read one other post, make it that one.

### 2. Secrets in frontend code or public repos

A secret key is anything that gives full access to a service: a Stripe secret key, an OpenAI key, a Supabase service role key, an email provider key. These must only live on a server.

AI tools sometimes paste these keys straight into a component, or put them in an environment variable with a public prefix like NEXT_PUBLIC_ or VITE_. Anything with those prefixes ends up in the JavaScript that every visitor downloads. Keys also leak when a project is pushed to a public GitHub repo with a .env file inside.

How to fix it:

- **Move every secret to a server function** or your host's server-side environment variables.
- **Rotate any key that has ever been in the browser or a public repo.** Deleting the line is not enough, because the old value is still in the history and in anyone's copy.
- **Turn on secret scanning.** GitHub's [secret scanning and push protection](https://docs.github.com/en/code-security/secret-scanning/introduction) can detect exposed credentials and block a push that contains one.

### 3. Auth done only in the UI

This one is easy to miss because the app looks right. The AI hides the "Delete user" button for normal users, or redirects them away from the admin page. But the request behind that button still works for anyone who sends it.

A hidden button is not a permission check. Anyone can open the browser's developer tools and call the same API or database query directly. Every action that matters must be checked on the server or in the database. That means checking who the user is, and whether they are allowed to do this specific thing to this specific record.

A good habit: for every admin or paid feature, ask "what stops a logged-in free user from calling this directly?" If the answer is "they cannot see the button", it is not protected.

### 4. Missing input validation and injection

AI-generated forms often trust whatever the browser sends. The frontend may check that an email looks like an email, but the server accepts anything. That opens the door to bad data, and in worse cases to injection, where user input gets treated as code or as part of a database query.

How to fix it:

- **Validate on the server,** not only in the form. Check type, length and allowed values.
- **Use parameterised queries** or your database client's normal query builder. Never build SQL by gluing strings together with user input.
- **Escape output** that shows user content, and be careful with any code that renders raw HTML.
- **Do not let users set fields they should not control,** such as role, price, user_id or is_admin.

### 5. Insecure file uploads and storage buckets

Profile pictures, invoices and documents usually go into a storage bucket. Generated code often makes the bucket public so images load without fuss. That is fine for a logo. It is not fine for passports, contracts or private files.

Supabase Storage uses the same RLS idea as the database. Its [storage access control docs](https://supabase.com/docs/guides/storage/security/access-control) explain how to write policies on uploads. In practice:

- **Keep private files in private buckets** and serve them with short-lived signed URLs.
- **Scope paths by user,** for example a folder named after the user ID, and match that in your policies.
- **Limit file types and sizes** on the server, not just in the file picker.
- **Do not trust the file name or the type the browser reports.**

### 6. Unprotected API routes and serverless functions

Next.js API routes, Supabase Edge Functions and Netlify or Vercel functions are where your app does its private work. AI tools often create them without any check on who is calling.

Each route should verify the user's session or token at the start, then check that the user owns the thing they are asking about. Routes that should only be called by another service, such as a Stripe webhook, should verify the signature that service sends. Routes that are only for testing should be deleted before launch. If you have no idea how many routes your app has, that is a good first thing to find out.

### 7. Dependency risks and slopsquatting

Every package your app installs is code you did not write. AI tools add packages freely, and some of them are old, unmaintained or carry known vulnerabilities.

There is a newer problem too. Language models sometimes suggest packages that do not exist. A [USENIX Security 2025 paper](https://www.usenix.org/conference/usenixsecurity25/presentation/spracklen) tested 16 code-generating models and found that the average share of hallucinated package names was at least 5.2% for commercial models and 21.7% for open-source models. If an attacker registers one of those made-up names, the next person who runs the AI's install command gets the attacker's code. This is often called slopsquatting. The older version of the same trick, typo-squatting, uses names one letter away from a popular package.

How to fix it:

- **Check every package name before installing it.** Look at the registry page, the download count, the repo and how long it has existed.
- **Commit your lock file** so installs are repeatable.
- **Run your package manager's audit command** and update what it flags.
- **Remove packages you do not use.** Fewer packages means fewer surprises.

### 8. Prompt injection if your app uses an LLM

If your app sends user text, uploaded files or web pages to a language model, someone can hide instructions in that content. The model may follow them. [OWASP ranks prompt injection first](https://genai.owasp.org/llmrisk/llm01-prompt-injection/) in its Top 10 for LLM Applications.

There is no perfect fix, so the goal is to limit what a tricked model can do:

- **Treat model output as untrusted input,** the same as anything a user types.
- **Give the model the least access it needs.** If it can call tools, keep them narrow and check permissions on the server for every call.
- **Keep secrets and other users' data out of the prompt.**
- **Ask a human to confirm** before the model sends emails, moves money or deletes anything.

If you are adding AI features and want them built safely from the start, that is what my [AI integration service](/services/ai-integration/) covers.

### 9. Over-permissive CORS

CORS settings tell browsers which websites may call your API. Generated code often sets it to allow every origin, usually to silence an error during development. On its own this is not always a disaster, but combined with cookie-based logins it can let other sites make requests as your users.

Set CORS to the exact domains your app uses. Do not allow every origin together with credentials. Review it again when you add a new domain.

### 10. No rate limiting

Without limits, anyone can hit your login form thousands of times, flood your sign-up page, or run up your AI and email bills overnight. AI tools rarely add rate limits unless asked.

Add limits to login, sign-up, password reset, contact forms and any route that calls a paid API. Your host, your auth provider or a small middleware can usually handle it. Also set spending caps and usage alerts with every paid provider, so a problem shows up as an email and not a huge invoice.

### 11. Verbose errors that leak data

When something fails, generated code often sends the full error back to the browser. That can include stack traces, SQL queries, table names, file paths or even keys. It is useful while building. In production it hands an attacker a map.

Show users a short, plain message. Log the full error on the server where only you can see it. Check that your production build is not running in debug mode.

## How to check your own app this week

You do not need a full audit to make progress. Set aside an afternoon and work through this list:

1. Open your Supabase dashboard, check that RLS is on for every table, and run the Security Advisor.
2. Search your code for words like secret, service_role, sk_live and api_key, and check which files run in the browser.
3. Check whether your repo is public. If it is, look for .env files in the history and rotate anything you find.
4. Log in as a normal user, open developer tools, and try calling an admin action directly.
5. List your API routes and serverless functions, and confirm each one checks who is calling.
6. Look at your storage buckets and confirm private files are not in a public bucket.
7. Review your package list for names you do not recognise, and run an audit.
8. Trigger an error on purpose and see what the browser receives.
9. Set spending limits on every paid API.

If something on this list turns up a problem and you are not sure how deep it goes, my guide on [how to fix an AI-generated app](/blog/fix-ai-generated-app/) explains how to work through fixes safely without breaking the rest of the app. Before launch, the [vibe coded app production ready checklist](/blog/vibe-coded-app-production-ready/) covers payments, backups and ownership as well.

## FAQ

### Are vibe-coded apps less secure than hand-written ones?

Not by nature. A careful developer using AI tools can ship secure code. The problem is that vibe coding makes it easy to ship without anyone checking access rules, keys and server logic. The vibe coding security risks in this post are the same risks any web app has. They just slip through more often when nobody reviews the code.

### Can I ask the AI tool to fix these issues itself?

Sometimes, yes. Narrow requests work best, such as "add an owner-only RLS policy to the orders table". But the same tool created the gap, and it cannot always tell what your app should allow. Always test the result yourself, for example by logging in as a different user and trying to read their data.

### Do I need a security review before launch?

If your app stores personal data, takes payments or has paying users, a review before launch is worth it. It is far cheaper than cleaning up after a leak. If your app is a private prototype with test data only, the checklist above is a reasonable start.

### What should I fix first?

Start with database rules and secret keys. Those are the two issues that most often expose real user data. After that, check server-side auth on your API routes, then work down the list.

## Get a second pair of eyes on your app

I have been building and fixing web apps since 2018, and I also work on apps built with AI tools. If you want me to look at yours, go through the findings with you and fix what matters, [book a call](/book-a-call/) and tell me what you have built. For a full written review of each area above, see the [vibe code audit](/services/vibe-code-audit/). If you already know what is wrong, see the service to [fix an AI-built app](/services/fix-ai-built-app/).
