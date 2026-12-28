You want to add an AI chatbot to your website so visitors get quick answers about your products, prices, policies or docs. Getting a chatbot to reply is the easy part. The real work is getting it to answer only from your own content, admit when it does not know, and not leak anything it should not. This guide covers your options, what a good chatbot needs, and how a custom build works step by step.

## Two ways to add an AI chatbot to your website

### Option 1: a hosted no-code widget

Tools like Chatbase and Intercom Fin let you point the bot at your content and paste a script on your site. Chatbase, for example, can crawl your site, take PDFs and Q&A pairs, and hand off to a person through a helpdesk.

The pricing models differ. Chatbase sells plans that come with a monthly allowance of message credits. Intercom charges Fin [per successful outcome](https://www.intercom.com/help/en/articles/8205718-fin-ai-agent-pricing), such as a resolved conversation. Check the vendor's current pricing page before you decide, because these plans change often.

Hosted widgets fit when your content is simple and you are fine with the vendor's design and data terms.

### Option 2: a custom build on the OpenAI or Claude API

Here a developer connects your site to a model through its API and adds retrieval: a step that finds the right parts of your content for each question and gives only those to the model. People call this RAG (retrieval-augmented generation).

A custom build costs more up front. In return you control the prompt, the look, the data you send, the logging and how it connects to your forms, CRM or product database. You pay the AI provider per token (small pieces of text in and out). Both [OpenAI](https://developers.openai.com/api/docs/pricing) and [Anthropic](https://platform.claude.com/docs/en/about-claude/pricing) publish per-token rates that vary by model.

## What a good website chatbot needs

Whichever route you pick, check for these.

- **Answers only from your content.** The bot should use your pages, docs and FAQ, not its general knowledge. Otherwise it may invent a return policy you never had.
- **Source links.** Every answer should link to the page it came from. OpenAI's file search returns file citations, and Claude has a [Citations feature](https://platform.claude.com/docs/en/build-with-claude/citations) that points to the exact passage used.
- **Saying "I don't know".** When the content does not cover a question, the bot should say so plainly instead of guessing.
- **A handoff to a human.** Offer an email form, a booking link or live chat when the bot cannot help or the visitor asks for a person.
- **Logging.** Keep questions and answers so you can see what people ask and where the bot fails. Tell users you log chats.
- **Rate limiting.** Limit messages per visitor and per day. Without limits, one script sending message after message can push your API bill up fast.
- **API keys on the server.** The key must never ship in your site's JavaScript. The browser talks to your server, and your server talks to the AI provider. I cover this and similar mistakes in my post on [vibe coding security risks](/blog/vibe-coding-security-risks/).
- **Care with private data.** Decide what you send to the provider. Do not feed it customer records or internal notes unless the bot truly needs them. OpenAI says API data is [not used to train its models by default](https://developers.openai.com/api/docs/guides/your-data), and Anthropic [says the same](https://privacy.claude.com/en/articles/7996868-is-my-data-used-for-model-training) for its commercial API. How long each one keeps API data depends on the provider and your plan, so read their data terms and update your privacy policy.
- **Basic prompt injection defense.** Visitors, or text inside your own content, can try to tell the bot to ignore its rules. OWASP lists [prompt injection](https://genai.owasp.org/llm2026/llm012026-prompt-injection/) first in its [Top 10 for LLM Applications](https://genai.owasp.org/top-10-for-llm-applications-2026/) and says there is no reliable way to prevent it fully. So give the bot no power it does not need. A FAQ bot should read content, not issue refunds or query your full database.

## How a custom build works, step by step

Here is the usual outline.

1. **Collect your content.** Gather the pages, FAQ, product data, PDFs and help docs the bot should use. Remove old or conflicting pages first. Conflicting pages lead to conflicting answers.
2. **Split and index it.** Break content into short chunks, such as one FAQ answer or one section of a doc. Then either create embeddings (number versions of each chunk that make search by meaning possible) and store them in a vector database, or upload files to a provider tool like OpenAI's [file search](https://developers.openai.com/api/docs/guides/tools-file-search), which stores your files and runs the search for you. Anthropic does not offer its own embedding model and [points to Voyage AI](https://platform.claude.com/docs/en/build-with-claude/embeddings) and other vendors, so a Claude build pairs the model with a separate embedding service or search tool.
3. **Build retrieval.** For each question, find the few most relevant chunks. Keyword search plus meaning-based search often works better than either alone. Keep the chunk's page URL so you can link to it.
4. **Write the system prompt.** This is the standing instruction to the model. Tell it to answer only from the provided content, link the source, say "I don't know" when the content is silent, offer the handoff, and keep answers short. Mark the retrieved content clearly as reference material, not instructions.
5. **Build the chat widget.** A small window with a message box, streaming replies, source links and a "talk to a person" button.
6. **Test with real questions.** Pull 30 to 50 questions from your inbox, support tickets or sales calls. Check each answer against your content. Add tricky ones: questions you cannot answer, questions in other languages, and attempts to make the bot ignore its rules.
7. **Launch and monitor.** Read the logs every week at first. Look for wrong answers, "I don't know" replies that point to missing content, and spend per day.

If you are handing this to a developer, my guide on [how to brief a web developer](/blog/how-to-brief-a-web-developer/) helps you write down the scope, content sources and handoff rules before work starts.

## WordPress vs React/Next.js

### On WordPress

You have two paths. A plugin such as [AI Engine](https://wordpress.org/plugins/ai-engine/) connects to OpenAI, Anthropic and other providers, and its Pro version can turn posts and PDFs into a knowledge base for the chatbot.

For more control, a developer can build a small custom plugin. It adds a REST endpoint that holds the API key, does the retrieval, applies rate limits and logs chats. The front end is a light script that loads the widget. This also works well with WooCommerce, since the plugin can read product data straight from your store. If you want this done on your site, see my [WordPress developer](/services/wordpress-developer/) service.

### On React or Next.js

In Next.js the usual setup is a route handler on the server that holds the key and calls the model, plus a client component for the chat window. The [AI SDK](https://ai-sdk.dev/docs/ai-sdk-ui/chatbot) gives you a useChat hook and streaming helpers that work with OpenAI, Anthropic and other providers. Retrieval runs in the same server code. My [React and Next.js developer](/services/react-nextjs-developer/) page covers this kind of work.

If your site was built with an AI app builder and the chat feature already exists but breaks, start with my post on how to [fix an AI-generated app](/blog/fix-ai-generated-app/).

## When you do not need a chatbot

A chatbot is not always the right fix.

- **You get few questions.** If you answer five emails a week, a clear FAQ page and a contact form are cheaper and safer.
- **Your content is thin or out of date.** The bot can only be as good as what you give it. Fix the content first.
- **Your answers need judgment.** Legal, medical or pricing quotes that depend on each case should go to a person.
- **Visitors cannot find things.** Sometimes the real problem is navigation or search. A better menu or a site search may solve it.

## FAQ

### How much does it cost to add an AI chatbot to a website?

It depends on the route. Hosted tools charge a monthly plan or a fee per outcome. A custom build has a one-time development cost plus API usage billed per token, and sometimes storage or search fees. Set a spending limit with the provider.

### Can a chatbot answer only from my website content?

Yes, if it is set up for that. Retrieval gives the model only your content for each question, and the system prompt tells it to stay inside that content and say when it does not know.

### Is it safe to send my website content to OpenAI or Claude?

Public pages are usually low risk. Be careful with private data like customer details. Both OpenAI and Anthropic say they do not train on API data by default. How long they keep it depends on the provider and plan, so read their data terms and send only what the bot needs.

### Should I use ChatGPT or Claude for my website chatbot?

Both the OpenAI API (the models behind ChatGPT) and Claude work well for this. The bigger factors are your retrieval, your content and your prompt. A custom build can be written so you can switch providers later without rebuilding the widget.

### Can I add a chatbot to WordPress without coding?

Yes. Plugins and hosted widgets let you add a chatbot with a script or a few settings. You still need to choose the content it uses, test its answers and check where your data goes.

## Want help adding a chatbot to your site?

If you want a chatbot that answers from your own content, links its sources and hands off to you when it should, take a look at my [AI integration service](/services/ai-integration/). Or [book a call](/book-a-call/) and we can talk through your site, your content and whether a chatbot is the right step.
