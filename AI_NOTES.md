## AI_NOTES.md template

A few lines per prompt is enough. We read it at your presentation.

```markdown
# AI notes

Tools I used: Claude Code

## The 3 prompts that mattered most

### 1.
What I asked: to check my PHP setup and give me a short Python-to-PHP cheat sheet covering only what this task needs, with general examples and no code for the task itself.
What it gave me: install commands and a cheat sheet covering arrays, functions, json_encode flags, hash_hmac, curl, PDO with SQLite and time.
What I kept, changed or threw away, and why: I kept it as a reference while writing each file myself. Asking for generic examples meant I still had to work out how each piece applied to this task.

### 2.
What I asked: to help me review bugs I ran into while writing the code.
What it gave me:explanations of what was going wrong, such as a signing function that ran without errors but produced the wrong signature, test inputs I had copied wrongly and a file that wouldn't load because I ran it from the wrong folder.
What I kept, changed or threw away, and why: I fixed each one and learnt to check against a known answer, rather than blindly trusting the code because it runs.

### 3.
What I asked: to write the retry loop. I had already decided what to retry, the number of attempts and the delays, but due to time constraints I asked the AI to write the code instead of writing it myself.
What it gave me: a loop in send.php that retries with growing delays, fails 4xx errors other than 429 straight away and logs every attempt.
What I kept, changed or threw away, and why: I ran it against /flaky, /fail and /slow to check it before committing. 

## One thing the AI got wrong
What it was, and how I noticed: It estimated that a failing event would give up after about 25 seconds. I measured from the attempt time in my database and it showed 7 seconds on /fail and 21 on /slow. I used the measured numbers in DECISIONS.md

## Where I didn't use AI, and why
```
I wrote the signing function and its test, config.php, event.php, sender.php, db.php and the database code in send.php myself, with the AI reviewing them. I wanted to understand every part I'd be explaining. I also made the design decisions myself.
