# Follow-up prompt

Used in the `Write Follow-up` node.

```
Write follow-up number {{ Number($json.followup_count || 0) + 1 }} to a lead who has not replied.
Lead first name: {{ String($json.name || '').split(' ')[0] }}
Their company: {{ $json.company_summary }}
What they wanted: {{ $json.need_summary }}
Our first email: {{ $json.reply_body }}
Sender name: Shaarif

Rules: max 60 words, plain text, no guilt lines like "just bumping this", no em dashes, no subject line.
Follow-up 1: add one small useful idea for their problem, then ask one easy yes or no question.
Follow-up 2: short and polite, say you will close the request for now and they can reply any time.
Sign off with the sender name. Return only the email body.
```
