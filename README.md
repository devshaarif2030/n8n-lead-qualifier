# AI Lead Qualifier + Auto Follow-up (n8n)

An n8n system that qualifies inbound leads, replies to them in under a minute and follows up on its own when they go quiet.

![Lead scoring result](docs/03-result-score.png)

## The problem

Agencies and small businesses lose good leads for a boring reason: nobody replies fast, and nobody follows up. Someone has to open every form, check the company, decide if it is worth it, write a reply and remember to chase it 3 days later.

## What it does

1. **Lead comes in** through an n8n form (or any webhook).
2. **Reads the lead's website** and cleans it down to plain text.
3. **AI qualifies the lead** with Gemini and returns structured JSON: company summary, need, fit, budget and urgency scores, reasons, red flags and a reply draft.
4. **Code calculates the final score**, not the AI (see Scoring below).
5. **Logs everything to Google Sheets.**
6. **Hot leads trigger an alert** (email, Slack node included but disabled).
7. **Warm and hot leads get a personal reply** that mentions their actual problem.
8. **No reply in 3 days?** A second workflow writes and sends a follow-up. Max 2, then the lead is closed.
9. **Lead replies?** A third workflow watches the inbox over IMAP and marks the lead `replied`, so follow-ups stop.

## Demo

Demo run with a test lead (not a client): a Shopify store asking for speed fixes before a sale.

| | |
|---|---|
| Score | 94 / 100 (hot) |
| Fit / Budget / Urgency | 95 / 95 / 90 |
| Form to reply sent | 31 seconds |

![Auto reply](docs/04-auto-reply.png)

Short video: [docs/demo-reel.mp4](docs/demo-reel.mp4)

Full case study: [devshaarif.com/case-studies/n8n-lead-qualifier](https://devshaarif.com/case-studies/n8n-lead-qualifier/)

## Workflows

| File | What it does |
|---|---|
| `workflows/00-setup-leads-tab.json` | Run once. Creates the `Leads` tab in your Google Sheet |
| `workflows/01-lead-intake.json` | Form, website fetch, AI qualification, score, Sheet, alert, reply |
| `workflows/02-follow-up.json` | Daily at 10 AM. Follow-up after 3 days, max 2 |
| `workflows/03-reply-watcher.json` | IMAP trigger. Marks leads as replied |

![Intake workflow](docs/01-intake-workflow.png)
![Follow-up workflow](docs/02-follow-up-workflow.png)

## Scoring

The AI returns three sub scores from 0 to 100. The final score is plain JavaScript in the `Calculate Score` node:

```
lead_score = fit × 0.40 + budget × 0.35 + urgency × 0.25
-10 if free email domain and no website
-10 if 2 or more red flags

hot  >= 75
warm  45 to 74
cold  < 45   (logged as "nurture", no auto reply)
```

Why: the same lead always gets the same score, you can tune the weights without touching the prompt, and you can explain every score to a client.

Prompts are in [`prompts/`](prompts) and the output schema is in [`schema/lead-output.schema.json`](schema/lead-output.schema.json).

## Stack

- n8n (self-hosted, Docker, tested on 2.44)
- Google Gemini (`gemini-flash-lite-latest`) via the n8n Gemini Chat Model node
- Google Sheets (service account)
- SMTP for sending, IMAP for reply detection

## Setup

1. **Google Sheet**: create a sheet and share it with your Google service account email (Editor).
2. **Import** the 4 JSON files in n8n: Workflows > Add workflow > `...` > Import from File.
3. **Credentials** (create in n8n, then select on each red node):
   - Google Service Account (Sheets nodes)
   - Google Gemini (PaLM) API (Gemini Chat Model nodes). Free key from Google AI Studio.
   - SMTP (email send nodes)
   - IMAP (Reply Watcher)
4. **Replace placeholders**:
   - `YOUR_SHEET_ID` in every Google Sheets node
   - `you@yourdomain.com` and `Your Name` in the email nodes
   - Services, minimum budget and sender name in the `Agency Profile` node
   - In `03-reply-watcher.json`, set the `SINCE` date in the IMAP node to the day you start, so it does not scan your whole inbox
5. Run `00 Setup` once. Your `Leads` tab is ready (the header row is written by the first lead).
6. Test with the form (`Execute workflow`, then open the test form URL).
7. Publish `01`, `02` and `03`.

Want Slack alerts? Add a Slack credential and enable the `Slack Alert` node (channel `#hot-leads`).

Demo tip: set `DAYS = 0.002` in the `Due for Follow-up` node to test follow-ups after about 3 minutes. Set it back to `3` after.

## Limits

- Some websites block scraping. The flow continues and the AI gets `WEBSITE NOT AVAILABLE`, so confidence drops.
- AI scores are a first pass, not a final sales decision.
- Gemini free tier can return 503 "high demand". The AI nodes retry 4 times, 5 seconds apart.
- Follow-ups are new emails with a `Re:` subject (SMTP), not replies in the same thread.
- Reply detection matches the sender email. A reply from a different address will not be matched.
- The form runs on your n8n URL. To use it on a public site you need a public n8n URL (for example a Cloudflare Tunnel or a hosted n8n).

## Sheet columns

See [`sheet/columns.tsv`](sheet/columns.tsv). Status values: `new`, `nurture`, `contacted`, `followed_up`, `replied`, `closed_no_reply`.

## Author

Built by **Muhammad Shaarif**, developer building AI-assisted software for real businesses.
[devshaarif.com](https://devshaarif.com)

Demo data only. No client data in this repo.

## License

MIT
