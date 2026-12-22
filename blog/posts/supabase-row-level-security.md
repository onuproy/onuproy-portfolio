If your app runs on Supabase, one setting decides whether your users' data is private or open to the whole internet. That setting is Supabase Row Level Security, or RLS. Many apps built with Lovable, Bolt or Cursor ship with it turned off or set up badly. This guide explains what RLS does, the mistakes I see most often, and how to check and fix your own project.

You do not need to be a database expert to follow it. Founders can use the checklist to ask the right questions. Developers can use the policy examples as a starting point.

## What Row Level Security is

Row Level Security is a Postgres feature. Supabase is built on Postgres, so every Supabase table can use it. A policy is a rule attached to a table. The [Supabase docs on Row Level Security](https://supabase.com/docs/guides/database/postgres/row-level-security) describe a policy as working like a WHERE clause that is added to every query on that table.

So when a user asks for "all rows in the orders table", Postgres quietly adds the rule. If the rule says "only rows where the owner is the current user", that is all they get back. The user cannot skip the rule, because it runs inside the database and not in your frontend code.

Policies have two parts you should know:

- **using** decides which existing rows a select, update or delete can see or touch.
- **with check** decides what a new or changed row is allowed to look like, for insert and update.

## Why an app with RLS off is open to anyone

A Supabase app talks to the database from the browser. To do that, the frontend ships with a public key. In older projects it is called the anon key. Newer projects use a publishable key that starts with sb_. Either way, anyone can open your site, press F12 and copy it.

That is fine by design. The [Supabase API keys guide](https://supabase.com/docs/guides/api/api-keys) says the publishable key is safe to expose, but only because Row Level Security limits what it can reach. The same page advises enabling RLS on every table before you deploy.

Now think about what happens when RLS is off. The public key plus your project URL is enough to call the API directly. If a table in the public schema has no RLS, a stranger can often read every row, and in many cases insert, change or delete rows too. They do not need your app. They do not need to log in. A short script is enough.

This is why RLS is not an optional extra. It is the main lock on the door.

## Common Supabase Row Level Security mistakes in AI-built apps

AI coding tools are good at getting a feature to work. They are less careful about who else can use it. These are the problems I find most often when I review a project. If your app has other issues too, my guide on [how to fix an AI-generated app](/blog/fix-ai-generated-app/) covers the wider process.

### 1. RLS is disabled on some tables

The tool creates a table to make a feature work, and RLS is never switched on. Sometimes it was on, then a prompt like "fix the permission error" turned it off. That makes the error go away, and opens the table to everyone.

### 2. Policies that allow everything

A policy with **using (true)** means "every row passes". It is common in generated code because it makes queries succeed. If that policy applies to the anon role, every visitor can read every row. It looks like security because a policy exists, but it protects nothing.

A related trap is adding **or auth.uid() is null** to a rule. The Supabase docs warn against this, because auth.uid() is null for every request without a logged-in user. That branch hands all rows to anonymous visitors.

### 3. The service_role key in frontend code

The service_role key (or the newer secret key) bypasses every RLS policy. It is meant for your server only. The docs say never to put a secret key in a browser, a shipped app or source control.

AI tools sometimes reach for this key when a query fails, because it makes the failure disappear. If you find it in a file that runs in the browser, or in an environment variable with a public prefix such as NEXT_PUBLIC_ or VITE_, treat it as leaked. Rotate it in the dashboard and move that logic to a server function.

### 4. Forgetting with check on insert and update

Generated policies often get the read rule right and the write rules wrong. An insert policy needs a with check clause that ties the new row to the user, such as the user_id matching the logged-in user. A rule like **with check (true)**, or one that only checks that someone is logged in, lets any user create rows that claim to belong to someone else.

Update policies need the same care. The using clause picks which rows a user may edit. The with check clause decides what the row may look like after the edit. If you leave with check out, Postgres reuses the using rule, which is usually what you want. The danger is a loose with check, like true, next to a strict using. Then a user can edit their own row and hand it to another account by changing the owner column.

### 5. Views and functions that bypass RLS

This one surprises a lot of developers. By default, a Postgres view runs with the rights of the person who created it. On Supabase that is usually the postgres role, which can bypass RLS. So a view over a protected table can leak the very rows your policies hide.

On Postgres 15 and later, the docs recommend creating views with **security_invoker = true**, so the view obeys the policies of the tables underneath. Functions marked **security definer** have the same issue. They run as their creator. If you need one, set the search_path to an empty string, use full schema names inside it, and do not expose it to roles that should not call it.

## How to check your Supabase project

You can do a first check in about fifteen minutes.

1. **Look at every table in the public schema.** In the dashboard, check whether RLS is enabled on each one. Write down any table where it is off.
2. **Run the Security Advisor.** In the dashboard, open Advisors and then Security Advisor. The [Supabase Advisors docs](https://supabase.com/docs/guides/database/database-advisors) list the checks, including "RLS disabled in public", "Policy exists RLS disabled", "RLS enabled no policy", "Security definer view" and "Permissive RLS policy". Fix every error before you look at the warnings.
3. **Read your policies.** In the SQL Editor, select from the pg_policies view and filter by schemaname = 'public'. You get each policy's table, command, roles and the using and with check expressions. Look for "true", missing with check on insert and update, and policies that apply to the public role.
4. **Search your code for keys.** Search the repository for service_role, sb_secret_ and any long key that starts with eyJ. Check which files run in the browser.

If you are not technical, you can ask your developer to send you the Security Advisor results and the list of policies. A clean report there is a good sign.

## Writing basic owner-only policies with auth.uid()

The most common pattern is "users can only see and change their own rows". It needs a column that stores the owner, usually user_id, set to the ID of the user from Supabase Auth.

First, turn on RLS for the table with alter table, then enable row level security. Then add one policy per action. In plain words:

- **Select:** for select, to authenticated, using (select auth.uid()) = user_id.
- **Insert:** for insert, to authenticated, with check (select auth.uid()) = user_id.
- **Update:** for update, to authenticated, using (select auth.uid()) = user_id, and with check (select auth.uid()) = user_id.
- **Delete:** for delete, to authenticated, using (select auth.uid()) = user_id.

auth.uid() returns the ID of the logged-in user making the request. The "to authenticated" part matters. The Supabase docs point out that a policy without a "to" clause applies to the public role, which includes anonymous visitors.

Once RLS is on, a table with no policies returns nothing through the API. That is the safe default. Add only the access you need.

For tables that really should be public, like a list of blog posts or product prices, a select policy for anon is fine. Keep insert, update and delete closed for anon unless you have a clear reason.

## How to test your policies as different users

A policy you have not tested is a guess. Testing is the part of Supabase Row Level Security that most projects skip. Here are three ways to test, from simple to thorough.

- **Use two real accounts.** Sign up as user A, create some data, then log in as user B in a private window. Try to load, edit and delete A's data. Also try while logged out.
- **Use impersonation in Studio.** The Supabase dashboard has a [user impersonation feature](https://supabase.com/features/user-impersonation) for the Table Editor, SQL Editor and GraphiQL, so you can run queries as a chosen role or user. Run the same query as anon, as user A and as user B, and compare.
- **Write automated tests.** The RLS docs show pgTAP tests run with supabase test db. They switch identity with set local role and a set local request.jwt.claim.sub value. This is the best way to keep policies correct as the app grows.

Do not test only through your app's screens. The app may hide data that the API still returns. Test the API itself, the same way an attacker would.

## Performance tips for RLS policies

A policy runs on every query, so a slow policy makes the whole app slow. Two habits from the Supabase docs make a big difference.

- **Index the columns used in policies.** If your policy filters on user_id, add an index on user_id. Without one, Postgres may scan the whole table to find a user's rows.
- **Wrap auth.uid() in a select.** Write (select auth.uid()) = user_id instead of auth.uid() = user_id. Postgres can then work out the value once per statement instead of once per row. Supabase's advisors include a check called "Auth RLS initplan" that flags policies written the slow way.

## The 2026 change to table grants

RLS decides which rows a role can see. Grants decide whether a role can use a table at all. For a long time, Supabase granted select, insert, update and delete on every table in the public schema to anon, authenticated and service_role automatically.

That changed in 2026. According to the [Supabase changelog](https://supabase.com/changelog/45329-breaking-change-tables-not-exposed-to-data-and-graphql-api-automatically), from May 30, 2026 for new projects (rolled out over a few weeks), and from October 30, 2026 for all existing projects, new tables in the public schema are not reachable through the Data API until you add explicit grants for the roles that need them, such as anon, authenticated and service_role. Tables that already existed keep their grants. The change does not touch the auth, storage or realtime schemas, or direct Postgres connections.

Two things follow from this:

- If a new table "does not work" from your frontend, a missing grant is a likely cause. Grant only what each role needs, then turn on RLS in the same migration.
- Do not "fix" it by granting everything to anon. Grants and RLS work together. You still need policies on every table.

## FAQ

### Is the Supabase anon key safe to put in my frontend?

Yes, if RLS is enabled with sensible policies on every exposed table. The key is meant to be public. Without RLS, the same key lets anyone call your API.

### How do I know if RLS is enabled on my Supabase tables?

Open the Security Advisor in the dashboard and look for "RLS disabled in public". You can also query pg_policies in the SQL Editor to see which tables have policies.

### Why do I get "new row violates row-level security policy"?

The insert or update failed a with check rule. Usually the row's user_id does not match the logged-in user, the user is not logged in, or there is no insert policy at all. Fix the data or the policy. Do not switch RLS off to make the error go away.

### Does the service_role key bypass Row Level Security?

Yes. The service_role key and the newer secret key bypass RLS. Use them only on a server, never in browser code.

## Want a second pair of eyes on your policies?

Supabase Row Level Security is simple once you see the pattern, but one wrong policy can expose every user's data. If your app was built with Lovable, Bolt or Cursor and you are not sure what it ships with, I can help. Read how I [fix AI-built apps](/services/fix-ai-built-app/), or [book a call](/book-a-call/) and I will review your tables, policies and keys with you before you launch.
