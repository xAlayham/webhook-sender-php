## 1. No Framework
What I had to decide: Whether to build on a framework or use plain PHP.

What I considered:
- Laravel: has queues with build-in retries, an HTTP client and an ORM
- Symfony: Similar to Laravel
- Slim: A small framework for handling incoming requests

What I chose and why: Plain PHP 8.3. The task is one script that sends webhooks, with no pages or routes, so a framework would add setup without removing any of the real decisions, such as what to retry, how long to wait and when to give up. Plain PHP keeps my deicisons visible in a few lines.

What I gave up: My tests are simpler than PHPUnit tests.

What would change my deicision: A real system with many clients. There i'd use a job queue with seperate workers, so one slow client doesn't hold up the rest.


## 2. Signing function design
What I had to decide: What the signing function takes in and returns

What I considered: reading the time, secret and event inside the function or passing them in.

What I chose: It takes the timestamp, the already encoded JSON body and the secret, it then returns the full header. Passing everything in means I can test it with a fixed value. Also, taking the body as a string means the exact bytes I sign are the bytes I send since the same data encoded twice could differ.

What I gave up: The caller has to get the timestamp and secret itself.


## 3. Testing the signing function
What I had to decide: How to check the signing is correct before using the real endpoint

What I considered: PHPUnit, or a plain PHP script

What I chose and why: a plain script, since its one function with a known answer. It checks the body is 256 bytes, the signature matches the briefs example exactly and it also  checks that changing one byte of the body gives a different signature.

What went worng: One of my versions ran without errors but left out the dot so the signature was wrong. Both were caught by running the function against the example.

## 4. How to load .env
What I had to decide: how to get the secret, endpoint ID and base URL into the script without putting them in the code.

What I considered: parse_ini_file (build into PHP and reads KEY="value" lines), vlucas/phpdotenv (through Composter, the usual library, but it would add Composer for one small job, which goes against my initial no-dependencies choice)

What I chose and why: parse_ini_file. It's one line and needs nothing installed. load_config stops with a clear error if the file is missing, a mistake shows up straight away.

How I checked it: it loads all three keys from my .env and a wrong path sends "Config file not found"


## 5. generating events
What I had to decide: making fake events and giving each a unique ID.

What I considered: a UUId v4 or evt_ plus random hex. I also considered how many random bytes to use.

What I chose: evt_ plus 16 hex characters from random_bytes(8). PHP has no built-in UUID function. Random 8 bytes make a collision practically impossible. I started with 4 bytes but made it larger, since the ID is the client's only protection against dupes. The ID is created once and reused on every retry, so a retry never looks like a ne wevent.


## 6. Encoding the body once
What I had to decide: when to turn the event into JSON.

What I chose and why: encode once and reuse that exact string for signing, sending and retry. The signature covers exact bytes, so encoding twice could send different bytes from the ones I signed. JSON_THROW_ON_ERROR was used to stop the script instead of sending a false if encoding fails.


## 7. Sending one attempt
What i had to decide: what one send does and returns

What I chose and why: send_attempt signs right before sending, using one timestamp for both the signature and the header so they always match. It times out after 5 seconds, with 2 to connect. It returns the status code, the curl error number and error message. This allows the retry logic to tell a timeout from a refused connection.


## 8. Splitting into files
What I had to decide: one script or several files

What I chose and why: each file does one job, and send.php ties them together. It meant I could test signing on its own without loading any network code, and when something failed I knew which file to look in. I split signing, config, event, sender and db, send.php ties them together.


## 9. Storage
What I chose and why: SQLite, in webhooks.db. It's built into PHP, needs no server, can be quiried. Two tables, because one event has many attempts: event holds the body, status and failure reason and attempt holds every send with its code and error. The event id is used as the primary key.


## 10. What to retry

What I choser and why: I retry when the same request could succeed later without changing anything: a 5xx, a timeout a connection error or a 429. A 401, 404 or other 4xx fail straight away, because it means the setup is wrong, so retrying would fail the same way and use up the rate limit. I also logged the reasons of the fail.

Limitation: a 429 is retired on my delays. I don't read the Retry-After header yet.


## 11. Attempts and delays:
What I chose: 3 attempts, waiting 2 then 4 seconds. /flaky needs atleast 3 to succeed. /slow allows 3 requests a minute and each attempt there times out after 5 seconds, so 3 attempts stay within the limit. After measuring from real runs, an event gives up after 7 seconds on /fail and 21 seconds on /slow

Limitation: no spare attempt on /flaky and in production i would retry for much longer.


## 12. Same ID, new signature on retry
What I chose: every attempt sends the same body with the same event ID, so the client can drop duplicates. After a timeout I can't know whether the client got it, so delivery is atleast once. Each attempt gets a new timestamp and signature, so a late retry isn't refused under the 5-minute rule.