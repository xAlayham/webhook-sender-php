# Webhook sender

A minimal PHP webhook sender for Drimify game results: signs each event with
HMAC-SHA256, retries failures with growing delays and logs every attempt.
My reasoning for each choice is in [DECISIONS.md](DECISIONS.md).

## Setup

Needs PHP 8.1 or newer (tested on 8.3) with curl and SQLite. No Composer.

    sudo apt install php-cli php-curl php-sqlite3

Create a `.env` file in the project folder:

    DRIMIFY_BASE_URL="https://digitaservice.com/crm"
    DRIMIFY_ENDPOINT_ID="your-id"
    DRIMIFY_SECRET="your-secret"

## Running it

    php send.php            # normal endpoint
    php send.php flaky      # or fail, slow

It prints each attempt and the final status. To see the log:

    sqlite3 -header webhooks.db "SELECT * FROM events; SELECT * FROM attempts;"

## How I tested it

- `php tests/signing_test.php` checks the signing against the example in
  the brief.
- Real runs against the test endpoint:
  - normal: 200, delivered
  - flaky: 503, 503, 200, delivered
  - fail: 503 three times, failed after 7 seconds
  - slow: timed out three times, failed after 21 seconds
- Not tested: the 401 and 404 path against the real endpoint.

## Where data is

`webhooks.db`, a SQLite file that git ignores. `events` has one row per
event with its body, status and failure reason. `attempts` has one row per
send with its status code and error.

## What isn't done and what I'd do next

- A queue with a separate worker, so a crash mid-retry doesn't leave an
  event stuck as pending.
- Reading `Retry-After` on a 429.
- Longer retry schedules in production.
- PHPUnit tests with a fake server for the 401 and 404 paths.
- One secret per client, with a way to rotate it.
