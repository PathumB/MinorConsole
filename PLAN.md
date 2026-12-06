# MM International – Assessment Execution Plan

Target: public GitHub repo, sent within 3 days. Budget 3–4 h of actual work. Aim: look like someone they can trust with **production infrastructure that controls money-making hardware**, not like someone who finished a checklist.

---

## 1. What the company actually is (and why it changes the plan)

- "MM International" = **MM International Trading F.Z.CO**, trading as **MillionMiner** (millionminer.com). Dubai Silicon Oasis HQ, offices in Berlin and Wyoming, founded 2020. Sells ASIC miners (Bitmain Antminer, MicroBT Whatsminer) and offers Bitcoin mining hosting. Their hosting facilities appear to be in the US. *(All self-reported; no independent verification found.)*
- Sources: [llms.txt](https://millionminer.com/llms.txt), [About](https://millionminer.com/about).
- The role is probably an internal/customer platform for managing miners (pool config, hosting, accounts).

**What this means for the task:**

| Insight | How to use it |
|---|---|
| Changing a miner's pool URL redirects its hashrate, so **the money**. A hijacked account or IDOR = direct theft. | Treat "change pool URL" as the crown-jewel action: policy + audit log + rate limit + **password re-confirmation (step-up)** + 2FA. Say this explicitly in the README. |
| Customers own miners on **private LAN IPs** (192.168.x.x, 10.x.x.x) inside hosting sites. | Do **not** reject private IPs in validation (a classic AI mistake: `FILTER_FLAG_NO_PRIV_RANGE`). Just require a valid IPv4/IPv6. |
| Their email praised "upload security and tested backups". | Those two areas are where you must be visibly deep: re-encoding + non-executable storage, and **append-only/off-site backups with a restore test**. |
| Job title says "AI-First… Claude Code". | Part 4 is weighted heavily. Log real AI mistakes as they happen (see §6). |
| Title also says React + Mobile. | Use the React (Inertia) stack, not Blade, so the submission shows React. Keep UI minimal; backend rigor matters more. |

---

## 2. Review of the Claude plan

**Good, keep:** policy-based 403, FormRequest, transaction around update + audit log, GD/Intervention re-encode, random filename, private disk, test list, CODE_REVIEW.md, restic/borg + append-only backups, "don't invent Part 4".

**Gaps and fixes:**

| # | Issue in Claude plan | Fix |
|---|---|---|
| 1 | "Breeze for login" **plus** "Fortify for 2FA" conflicts: Fortify owns auth routes (that's Jetstream's model). | Breeze (React/Inertia) + **`pragmarx/google2fa`** (Fortify's own TOTP engine) + `bacon/qr-code` for the QR. Own the flow: secret, confirm, challenge middleware, recovery codes. |
| 2 | Pool URL regex only. `^stratum\+(tcp\|ssl)://` accepts `stratum+tcp://` + garbage, newlines, JS, 5000 chars. | Regex **and** `parse_url` check: scheme in allow-list, host present and valid, port 1–65535, no userinfo, `max:255`, no whitespace/control chars. Use `\z` not `$`. Test the edge cases. |
| 3 | `throttle:10,1` is per-IP (unauthenticated key) by default. | Named limiter in `AppServiceProvider` keyed on **user id + IP**. Return 429 test. |
| 4 | Doesn't mention **step-up auth** for the pool change. | Add `password.confirm` (or require fresh TOTP) on the update route. Cheap, and it's the differentiator for this business. |
| 5 | Upload: `mimes:jpg,png` only checks content sniffing; polyglot files pass. | Layered: `image` + `mimes` + `max` + **dimension cap** (`dimensions:max_width=4000,max_height=4000`, avoids decompression bombs) → decode with GD → re-encode to JPEG (strips EXIF/PHP/payloads) → random name → private disk → serve through controller with `X-Content-Type-Options: nosniff` and a fixed `Content-Type: image/jpeg`. Delete the old avatar. |
| 6 | Re-encode to JPEG drops PNG transparency. | Fill white background before encoding. Mention as a conscious trade-off. |
| 7 | Audit log "IP" captured but no mention of tamper resistance. | Append-only model (no update/delete routes; model blocks `update`/`delete`), `miner_id` kept even if miner deleted (`nullOnDelete` + snapshot of miner name), plus `user_agent`. README: in production, ship logs to off-box storage. |
| 8 | Code review list misses items (below). | See §5. |
| 9 | README has no length discipline: the email says "half a page". | Keep Part 3 in README short (~25 lines); put detail in `docs/DEPLOY.md` and `docs/BACKUPS.md`, linked. |
| 10 | No CI. | Add a GitHub Actions workflow running the tests; green badge in README. Cheap and credible. |
| 11 | Backups: only names tools. | Be concrete about *how the server is unable to delete* (see §4). |
| 12 | Plan says "mimes validation alone" as the AI mistake candidate. | Don't pre-pick. Only write what really happened. Keep a running `docs/AI_LOG.md` from minute one. |

---

## 3. Build plan (≈3.5 h)

### Step 0: Setup (15 min)
- `composer create-project laravel/laravel` (v11/12), PHP 8.2+, **SQLite**.
- `composer require laravel/breeze --dev` → `php artisan breeze:install react` (Inertia + React). Tests: Pest or PHPUnit (default is fine).
- Public repo, commit small and often, meaningful messages (they will read history). Never commit `.env`.
- Create `docs/AI_LOG.md` now. Append a line every time the AI is wrong.

### Step 1: 2FA TOTP (40 min)
- `composer require pragmarx/google2fa bacon/qr-code`.
- Migration: `two_factor_secret` (encrypted cast), `two_factor_confirmed_at`, `two_factor_recovery_codes` (hashed, 8 single-use codes).
- Endpoints: enable (show QR + secret) → confirm with a valid code → show recovery codes once; disable (requires password).
- Login flow: after password success, if 2FA is confirmed, set `session('2fa_passed') = false` and a `EnsureTwoFactorPassed` middleware blocks the app until the code is verified. Throttle the challenge route (brute-forcing 6 digits).
- Replay protection: store last used timestep, reject reuse. Window = 1.
- Tests: wrong code rejected, correct code passes, unconfirmed secret doesn't enforce 2FA, recovery code is single-use.
- **Fallback if over time:** README section with exact steps (still lists the above). But do the real thing; it's worth the 30 min.

### Step 2: Miners + pool change (60 min)
- Migrations: `miners` (user_id FK cascade, name, ip_address, pool_url, worker, timestamps); `pool_change_logs` (miner_id nullable, user_id, miner_name snapshot, old_pool_url, new_pool_url, ip_address, user_agent, created_at; no `updated_at`).
- `MinerPolicy::update` → `$user->id === $miner->user_id`. Route-model binding + `$this->authorize()`; **index/show scoped to `auth()->user()->miners()`** so other users' miners are not even enumerable (404 vs 403 reasoning in README: 403 on update as required by the task; scoping on lists).
- `StoreMinerRequest`, `UpdatePoolRequest` (rules from §2 #2; `worker`: `regex:/^[A-Za-z0-9._-]{1,64}$/`; IP: `ip`, **allow private**).
- Controller: `DB::transaction(fn() => [lock row, capture old, update, create log])`. Skip the log write if value unchanged.
- Rate limiting + `password.confirm`.
- Mass assignment: `$fillable` explicit, never `user_id`.
- React pages: Miners list, add form, edit-pool form with inline errors, plus audit log table on the miner page. Minimal Tailwind.

### Step 3: Avatar upload (30 min)  ← the showpiece
Code lives in one readable class, e.g. `App\Services\AvatarProcessor`, heavily commented.

```
validate  → image|mimes:jpg,jpeg,png|max:2048|dimensions:max_width=4000,max_height=4000
verify    → getimagesize() succeeds, type is IMAGETYPE_JPEG/PNG (ignores filename & client MIME)
decode    → imagecreatefromstring($file->get())   // fails for a PHP file with image headers
re-encode → imagejpeg($canvas, quality 85)        // new pixels only; metadata + trailing payload gone
name      → Str::uuid().'.jpg'                    // never client-supplied
store     → Storage::disk('local') (storage/app/private/avatars), NOT public/
serve     → GET /avatars/{user} controller, auth'd, Content-Type: image/jpeg, nosniff
cleanup   → delete previous avatar
```
Defence in depth to document: nginx `location ~* /uploads/.*\.php$ { deny all; }` and `php-fpm` `security.limit_extensions`, in case someone later moves files to a public disk.

### Step 4: Tests (30 min) – feature tests
1. User B `PATCH` on User A's miner → **403**, DB unchanged, no log row.
2. Owner can update → 200/redirect, log row has correct user, old, new, IP.
3. Invalid pool URLs (data provider: `http://`, `stratum+udp://`, newline injection, no host, huge string, `javascript:`) → 422, no log.
4. Rate limit → 11th request 429.
5. **Fake image:** file containing `<?php system($_GET['c']); ?>` named `shell.jpg` (and one with a valid JPEG header + PHP appended) → rejected (422) **or** stored output is a real re-encoded JPEG that does not contain `<?php`. Assert: stored extension `.jpg`, stored name ≠ client name, stored file bytes don't contain `<?php`, file is not under `public/`.
6. 2FA tests (Step 1) and unauthenticated access → redirect to login.

### Step 5: CODE_REVIEW.md (15 min) – see §5.

### Step 6: README (20 min) – see §4. **Step 7:** AI section – see §6. **Step 8:** Submit – see §7.

---

## 4. README Part 3: deploy + backups (content outline)

**Deploy (Ubuntu 24.04 LTS):**
1. Non-root `deploy` sudo user, SSH keys only, `PermitRootLogin no`, `PasswordAuthentication no`; `unattended-upgrades`.
2. UFW: default deny in, allow 22 (ideally restricted to office/VPN IP), 80, 443. `fail2ban` for sshd + nginx.
3. Nginx + PHP 8.3-FPM (+ `pdo_sqlite`/`pdo_mysql`, `gd`, `mbstring`, `xml`). App in `/var/www/app` owned by `deploy`; only `storage/` and `bootstrap/cache` writable by `www-data`. Web root = `public/` only.
4. HTTPS: `certbot --nginx`, auto-renew timer, HSTS, redirect 80→443.
5. `.env` mode `640`, owner `deploy:www-data`; `APP_DEBUG=false`; `php artisan config:cache route:cache`; `composer install --no-dev -o`.
6. No PHP execution in upload dirs; uploads on private disk; `server_tokens off`; `expose_php=Off`.
7. DB: production should be MariaDB/Postgres bound to localhost (SQLite is for the assessment).
8. Queue/scheduler via systemd + cron.

**Backups that a web-server compromise cannot read or delete:**
- Tool: **restic** (client-side encrypted, deduplicated) pushing off-box.
- Repo on an **append-only** backend, so the web server's credentials can only *add* data:
  - `rest-server --append-only` on a separate host, **or**
  - S3/B2 bucket with **Object Lock (compliance mode, e.g. 30-day retention)** + versioning, with an IAM key allowed `PutObject` only (no `Delete*`, no `Get*` on the repo).
- **"Cannot read" subtlety:** restic/borg need the repo password on the server to write, and that password also decrypts, so a compromised server could read its own backup history. To truly prevent reads, **encrypt with an `age`/GPG *public* key before upload** (server holds only the public key; private key stays offline) and push the ciphertext to the append-only/Object Lock target. State this trade-off in the README; getting it right stands out.
- Pruning/deletion done **only** from a separate admin machine with the privileged key (offline/hardware token).
- What's backed up: DB dump (consistent), `.env`, `storage/app` (avatars), nginx config.
- Different cloud account, MFA on it, alerts via dead-man's-switch (healthchecks.io) when a backup does *not* run.
- **Restore drill:** scripted monthly restore into a scratch VM + checksum/row-count check; log results. (They praised "tested backups" so mention a real procedure.)
- Include a 3-line `scripts/backup.sh` as a sample.

---

## 5. CODE_REVIEW.md: full problem list

**`updatePool`:**
1. No authentication/authorization → **IDOR**: anyone can change anyone's miner.
2. `find()` returns null → fatal 500 (`findOrFail`/route-model binding → 404).
3. No validation: any string as pool URL (`http://`, `javascript:`, huge, newlines); stratum-hijack.
4. `worker` unvalidated and silently updated (not asked for; scope creep = attack surface).
5. No audit log (who/when/old/new/IP) and no transaction.
6. No rate limiting; no step-up auth for a high-value action.
7. `$request->pool_url` can be null → writes NULL.
8. `back()` gives no success/failure feedback; type-hinted `$minerId` is untyped.
9. Race condition (read-modify-write without lock) → log could record the wrong old value.
10. Mass assignment risk if `$fillable`/`$guarded` is sloppy; use `$request->validated()`.

**`avatar`:**
1. `getClientOriginalName()` is attacker-controlled → `shell.php`, `../` traversal, overwrite existing files (e.g. another user's avatar), double extensions.
2. Saved into `public/uploads` → directly web-accessible and, with default PHP-FPM config, **executable** (RCE).
3. No validation (type, size, dimensions) → polyglots, giant files, SVG/HTML (stored XSS), disk fill.
4. No auth check; not associated with the user; old avatar not removed.
5. `$file` may be null → 500; no check `isValid()`.
6. No re-encoding → EXIF/embedded payloads remain.
7. No rate limit; extension/MIME trusted from the client.

Provide fixed code for both (matching the real implementation in the repo, not a separate toy version).

---

## 6. Part 4: AI workflow section (do honestly)

- Tool: Claude Code (name the model/version actually used).
- Keep `docs/AI_LOG.md` live. Likely real catches to watch for and verify **by test, not by reading**:
  - `FILTER_FLAG_NO_PRIV_RANGE` rejecting legit LAN miner IPs.
  - `mimes:` treated as sufficient for uploads.
  - Policy registered/auto-discovered but `authorize()` forgotten on one route.
  - `throttle` placed on the wrong route group or keyed only by IP.
  - Regex using `$` (allows trailing newline).
  - Package/version mismatches (e.g. Intervention v2 API on v3, Fortify with Breeze).
  - Auto-generated tests that pass but don't assert the DB is unchanged.
- In README: one real example, **what it did wrong, how you caught it (which failing test/review), what you changed**. Also a sentence on your process: AI drafts, you review diffs, tests as the gate, security-sensitive code hand-reviewed.
- If nothing wrong happens, say so and use the closest real near-miss; do not fabricate (they'll probe it in the interview).

---

## 7. Submission checklist

- [ ] `php artisan test` all green locally **and** in GitHub Actions
- [ ] Fresh clone works: `composer install && cp .env.example .env && php artisan key:generate && php artisan migrate --seed && npm i && npm run build`
- [ ] Seeder with 2 demo users (A and B) and miners, so reviewers can try the IDOR themselves
- [ ] No secrets, `.env`, or database file committed; `.gitignore` correct
- [ ] README top: 5-line overview, how to run, how to test, map "requirement → file" (Part 1.1–1.4 with links to the exact code)
- [ ] README: Part 3 (half page), Part 4, security decisions + known limitations/trade-offs (shows maturity)
- [ ] CODE_REVIEW.md with both fixed functions
- [ ] Screenshots (login+2FA, miners, audit log) – optional but quick
- [ ] Meaningful commit history; repo is **public**
- [ ] Reply to the email with the link and a short summary:

> Hi, here is the repo: <link>. Laravel 12 + React (Inertia): TOTP 2FA, owner-only miner updates (policy, FormRequest, per-user rate limit, transactional audit log, password step-up), avatar upload that re-encodes to JPEG and stores outside the web root, with feature tests (IDOR, fake image, validation, 2FA) running in CI. README covers the Ubuntu deployment and append-only backups; CODE_REVIEW.md has the Part 2 fixes; AI usage is in the README. Happy to walk through any part.

## 8. Time boxes and priority if you run short

1. Miners + policy + audit + tests (must)
2. Avatar pipeline + tests (must)
3. CODE_REVIEW.md, README Part 3/4 (must)
4. Real TOTP (strongly recommended; else exact README steps)
5. CI, step-up auth, screenshots (polish)

---

## 9. JD addendum (supersedes earlier points where they conflict)

**What the JD tells us:** one developer for a group of businesses: crypto-mining hardware shop (EU/US customers), a **hosting dashboard + mobile app where customers control their miners**, UAE vehicle/number-plate marketplace, watch and mobile-number marketplaces. Founder-direct, fast, on-site (Business Bay). Process: screening → this task → office interview → trial week. They care about: Laravel + MySQL + queues + scheduled jobs, 2FA, safe uploads, rate limiting, secrets, dependency updates, Nginx/Linux, off-server backups, device/pool APIs (Foreman, Antminer, Whatsminer), docs so "the business never depends on one person", and judgment about AI errors.

**Changes to the plan:**

| # | Change | Why |
|---|---|---|
| 1 | **Use MySQL (or MariaDB) as the dev/prod DB**, via `docker compose` or Sail; keep SQLite in-memory only for the test run. Say so in the README. | MySQL is a must-have; SQLite alone looks like a toy. |
| 2 | **Queue one thing for real:** after a pool change, dispatch a queued notification/email ("Your pool was changed from X to Y from IP Z"). Use the `database` queue driver and test with `Queue::fake()`/`Notification::fake()`. | Shows queues, and is a genuine anti-hijack control. |
| 3 | **Add a scheduled job**, e.g. a daily `miners:prune-stale-2fa-attempts` or an audit-log retention/integrity command, registered in `routes/console.php`. Keep it 10 lines. | Covers "scheduled jobs" with minimal time. |
| 4 | **Thin REST API for the mobile app** (Sanctum tokens): `GET /api/miners`, `PATCH /api/miners/{miner}/pool` reusing the same policy, FormRequest and action class. One test proving the IDOR 403 also holds over the API. | Their product is a dashboard *and an app*; one shared action class across web/API is the senior move. |
| 5 | **Device gateway seam (stretch, only if time remains):** `MinerGateway` interface with a `FakeMinerGateway` and a documented Antminer/Whatsminer driver sketch; the pool change dispatches a `PushPoolToDevice` job. README says: real devices are LAN-reachable only via a hosting-site agent/VPN; never let user input choose the target host beyond the stored, validated IP (SSRF). | Directly mirrors their "device/pool APIs" nice-to-have and screening Q4. Don't build real device calls. |
| 6 | **Work in feature branches with real PRs in your own repo** (e.g. `feat/2fa`, `feat/miners`, `feat/avatar`), merge with descriptive PR bodies. | JD asks for "Git workflow with pull requests and code review". The history is visible proof. |
| 7 | **CI also runs `composer audit` and `npm audit`, and add `.github/dependabot.yml`.** Add a short `docs/SECURITY.md` (secrets via env, rotation, no secrets in git). | JD lists dependency updates and secrets management. |
| 8 | **Docs for handover:** `docs/ARCHITECTURE.md` (1 page: flow diagram of pool change, tables, where security controls live) and `docs/RUNBOOK.md` (deploy, rollback, restore). | "Document what you build so the business never depends on one person." |
| 9 | **Deploy artefacts:** include a sample `deploy/nginx.conf`, `deploy/php-fpm` snippet, `deploy/backup.sh`, and a `deploy.sh` (git pull, composer, migrate, cache, reload). Optional `Dockerfile`/compose. | They run their own servers; concrete files beat prose. |
| 10 | **Consistency check:** the application form already asks Q2 (upload steps), Q3 (backups) and Q7 (AI example). The README answers must **match what you wrote there**, and the AI mistake should ideally be a *different, real* one or the same one told consistently. | They will compare. |

**Scope guard:** items 2, 3, 4, 6, 7 are cheap (≈45 min total). Items 5, 8, 9 are only if time remains. The core (Parts 1–3 + tests) still comes first. Never let polish cost you the 2FA/IDOR/upload tests.

**Revised priority when short on time:** (1) miners + policy + audit + tests, (2) avatar pipeline + tests, (3) CODE_REVIEW + README Parts 3/4, (4) real TOTP, (5) queued notification + API endpoint + CI/audit, (6) docs/runbook, (7) device gateway stretch.

**Interview prep hooks** (trial week likely): be ready to explain every line, why 403 vs 404, why re-encode beats a blocklist, how you'd restore from backup at 3 a.m., how you would integrate Foreman/Antminer (cgminer-style JSON over TCP 4028 with LAN-only access) and what went wrong in your own past integrations (Q4).

Sources: [MillionMiner llms.txt](https://millionminer.com/llms.txt), [MillionMiner About](https://millionminer.com/about), [pragmarx/google2fa-laravel on Packagist](https://packagist.org/packages/pragmarx/google2fa-laravel).
