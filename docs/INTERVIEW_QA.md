# Questions and answers

Part A answers the seven screening questions from the job application. Items marked **[FILL IN]** are personal facts only you can state truthfully. Part B is likely interview questions about this repository.

---

## Part A: application screening questions

**1. Where are you based, what is your UAE visa status, can you work on-site in Business Bay 5 days a week?**
**[FILL IN]** Be direct: current city and country, visa type and expiry (or "no UAE visa, can relocate within X weeks"), and a clear "yes, full-time on-site, 5 days a week".

**2. Exact steps so a PHP file disguised as an image can never run.**
1. Validate in a FormRequest: `image|mimes:jpg,jpeg,png|max:2048|dimensions:max_width=3000,max_height=3000`. Never trust the client file name or MIME type.
2. Sniff the real content with `getimagesizefromstring()`; accept only JPEG/PNG.
3. Decode with GD (`imagecreatefromstring`) into raw pixels, then draw onto a new canvas and encode a **new JPEG**. EXIF, comments and appended PHP do not survive.
4. Name the file myself: `uuid.jpg`. Forced extension, no client name, so no `shell.php`, no `../`, no overwrites.
5. Store on a private disk outside `public/`, never in the web root.
6. Serve through an authenticated controller with fixed `Content-Type: image/jpeg`, `X-Content-Type-Options: nosniff` and a sandbox CSP.
7. Defence in depth: nginx executes only `index.php`; `.php` under upload-like paths returns 403; PHP-FPM `security.limit_extensions=.php`; a test uploads a PHP file and a polyglot JPEG and asserts the stored bytes contain no `<?php`.

**3. Backups that someone with web-server access cannot read or delete.**
Encrypt on the server with an `age` **public** key (private key offline) so the server cannot read; upload to a bucket in a **separate cloud account** with **S3 Object Lock** (compliance mode, e.g. 30 days) using an upload-only credential (no Get/Delete) so it cannot delete; keep the privileged keys on an admin machine/hardware token with MFA; a dead-man's-switch alert if a backup does not arrive; and a **monthly restore test** into a scratch server. Append-only restic `rest-server` or borg append-only SSH keys are equivalents. Note: a restic/borg password lives on the server and also decrypts, which is why I encrypt with a public key for the "cannot read" requirement.

**4. An integration with an external API or physical device you built, and what went wrong.**
**[FILL IN]** with a real one from your own experience (payment provider, SMS/WhatsApp bot, courier API, IoT device...). Structure: what it integrated, the stack, **what failed** (e.g. rate limits, webhook retries/duplicates, timeouts, idempotency, auth token expiry, unreliable device network), how you diagnosed it, and what you changed (queues with retries and backoff, idempotency keys, signature verification, logging). Do not invent one; they will ask follow-ups. If you have none with mining hardware, say so and explain how you would approach Antminer/Whatsminer (see B9).

**5. Expected monthly salary in AED?**
**[FILL IN]** The advertised salary is AED 10,000. State a number or range you are comfortable with, plus that you are open to discussing it with the visa/benefits package.

**6. Link to a live app you built or maintain; what you built; stack.**
**[FILL IN]** Real link, what part you built, stack. If nothing public: say what is private and offer a walkthrough or screenshots. This repo (with screenshots) can serve as the demo.

**7. How do you use Claude Code daily, with one real example where AI was wrong?**
I use Claude Code to scaffold, write tests and docs, and to review diffs; I treat its output as a draft, read every diff, and let tests gate merges. Security-sensitive code (validation, uploads, auth) I review line by line. Real example from this project: the AI's TOTP code used `Google2FA::verifyKeyNewer()` for replay protection and looked correct, but with no previous timestamp that method returns plain `true`, so the stored counter became 1 and the same code could be replayed. My replay test failed ("Failed asserting that true is false"); I replaced it with explicit time-step comparison. More in `docs/AI_LOG.md`.

---

## Part B: likely interview questions about this repo

**B1. Why re-encode the image instead of checking the extension or MIME type?**
Extension and MIME are attacker-controlled; even content sniffing can be fooled by polyglots (valid JPEG + trailing PHP). Re-encoding discards everything that is not pixel data, so there is nothing left to execute. It is an allow-list by construction rather than a blocklist.

**B2. Why 403 and not 404 for another user's miner?**
The task asked for 403. 404 hides existence (better against enumeration). I return 403 on direct access, but lists are scoped to the owner's miners so other users' miners are never enumerable, and ids are not secrets anyway. In another project I might choose 404 via scoped route binding.

**B3. How does the audit log stay trustworthy?**
Written in the same DB transaction as the update (both commit or neither), row locked so "old value" is correct, append-only model (update/delete throw), FKs `nullOnDelete` with name snapshots, IP and user agent recorded. In production also revoke UPDATE/DELETE on the table for the app DB user and ship logs off-box.

**B4. Why password re-confirmation on pool change, and why also a rate limit?**
Changing a pool redirects hashrate, i.e. money. A stolen session cookie should not be enough. The limiter (10/min per user+IP) stops automated abuse and brute force.

**B5. How does your TOTP implementation work, and what are the risks?**
Secret generated server-side (encrypted at rest), confirmed with a valid code before activation, ±1 time-step window, accepted step must be newer than the last used (replay protection), challenge route throttled, 8 recovery codes shown once and stored as HMAC hashes, single use. Disabling 2FA needs the password. Yes, it works with a real phone: any RFC 6238 app (Google Authenticator, Authy, 1Password, Microsoft Authenticator) scans the QR code. Remaining risks: phishing of the code in real time (WebAuthn would fix it), and device clock drift.

**B6. What would you add for production?**
Email verification, login notifications, WebAuthn/passkeys, DB user without UPDATE/DELETE on the audit table, log shipping, Sentry/uptime monitoring, WAF/Cloudflare, secrets in a manager, automated restore tests, per-device agents for hardware.

**B7. How do you deploy and roll back?**
`deploy/deploy.sh`: pull, `composer install --no-dev`, build, `php artisan down`, migrate, cache, queue restart, `up`. Rollback: previous release/commit plus backward-compatible migrations (expand/contract), restore from backup only as a last resort.

**B8. How would you tell if the AI is wrong?**
Tests that assert behaviour (not just that code runs), reading diffs, checking the framework docs for any API the AI uses, deliberately trying to break security features (fake image, other user's id), and being suspicious of code that looks too clean. Examples are in `docs/AI_LOG.md`.

**B9. How would you integrate with Antminer / Whatsminer / Foreman?**
Antminer exposes a cgminer-style JSON API (TCP 4028) and a web/HTTP digest API; Whatsminer has its own encrypted TCP API; Foreman offers a REST API for fleets. The device network is private, so I would put a small agent or VPN at each hosting site, call devices from queued jobs with timeouts and retries, only target the stored validated IP (never a request-supplied host: SSRF), store results idempotently, and alert on failures. This repo's `MinerGateway` interface and `PushPoolToDevice` job are the seam for that.

**B10. Why GD and not Imagick/Intervention?**
No extra system dependency, and the job (decode to pixels, crop, encode JPEG) is simple. Imagick would add formats but also a larger attack surface (ImageMagick policy issues).

**B11. What does CI do here, and was it required?**
It runs the tests, builds the frontend and audits dependencies on every push. The assessment did not require it; it is a cheap signal of professional workflow. If it fails on their side, the README test command is the source of truth.

**B12. Walk me through one request end to end.**
`PATCH /miners/{miner}/pool` → auth + two-factor middleware → route model binding → `can:update,miner` (403 for non-owners) → rate limiter → password confirmation → FormRequest validation (`StratumPoolUrl`) → `ChangeMinerPool` action (transaction, lock, update, audit row) → after commit: queued email to the owner and `PushPoolToDevice` job → redirect with a flash message.
