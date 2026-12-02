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