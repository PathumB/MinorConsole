# Miner Console

A small Laravel 12 + React (Inertia) app where a logged-in user manages mining machines, built for the MM International practical task.

[![CI](https://github.com/PathumB/MinorConsole/actions/workflows/ci.yml/badge.svg)](https://github.com/PathumB/MinorConsole/actions/workflows/ci.yml)

**Stack:** PHP 8.2+, Laravel 12, Breeze (React/Inertia/Tailwind), Pest, Sanctum (mobile API). SQLite by default, MySQL via `docker-compose.yml` (the full test suite passes on both).

## Screenshots

| Landing | Log in |
|---|---|
| ![Landing](docs/screenshots/01-landing.png) | ![Login](docs/screenshots/02-login.png) |

| My miners | Miner detail: validation error and audit history |
|---|---|
| ![Miners](docs/screenshots/03-miners.png) | ![Miner detail](docs/screenshots/05-miner-detail.png) |

| Password re-confirmation before a pool change | Account and security: TOTP 2FA setup, avatar |
|---|---|
| ![Confirm password](docs/screenshots/04-confirm-password.png) | ![Account](docs/screenshots/06-account-2fa-setup.png) |

Mobile (responsive):

<p>
  <img src="docs/screenshots/07-mobile-miners.png" width="260" alt="Mobile miners list">
  <img src="docs/screenshots/08-mobile-miner-detail.png" width="260" alt="Mobile miner detail">
</p>

## Run it

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # demo users: alice@example.com / bob@example.com, password: "password"
npm run build                       # or: npm run dev
php artisan serve                   # http://localhost:8000
php artisan queue:work              # sends the "pool changed" e-mail (MAIL_MAILER=log by default)
```

MySQL instead of SQLite: `docker compose up -d`, then set `DB_CONNECTION=mysql` and the `DB_*` values shown in `docker-compose.yml`, and run `php artisan migrate --seed`. To run the tests on MySQL: `DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=miners DB_USERNAME=miners DB_PASSWORD=secret php artisan test`.

**Design:** colours, typeface (Instrument Sans) and the icon style (Lucide line icons) follow the company's public website; the UI is responsive down to phone width.

**Tests:** `php artisan test` (Pest, 82 tests, in-memory SQLite by default). CI also runs `composer audit` and `npm audit`.

## Quick check for reviewers (5 minutes)

1. Log in as `alice@example.com` / `password`. Under **Account**, enable 2FA, scan the QR code with any authenticator app (Google Authenticator, Authy, 1Password) and confirm with the 6-digit code. Save the recovery codes. Log out and in again: the code is now required.
2. Open one of Alice's miners and change the pool URL. Try `http://x` (rejected), then `stratum+tcp://pool.example.com:3333` (accepted after password re-confirmation). The change appears in the audit history with user, time, old/new value and IP.
3. Log in as `bob@example.com` and open Alice's miner URL directly (e.g. `/miners/1`): **403**. Posting to its pool route is also **403**.
4. Upload a text/PHP file renamed to `.jpg` as an avatar: it is rejected. A real image is re-encoded to a 400x400 JPEG and stored outside `public/`.
5. `php artisan test` runs all of the above automatically.

## Where each requirement lives

| Task item | Implementation | Proof |
|---|---|---|
| **1. Register / login** | Laravel Breeze | `tests/Feature/Auth/*` |
| **1. 2FA (TOTP)** | `TwoFactorService`, `TwoFactorSettingsController`, `TwoFactorChallengeController`, `EnsureTwoFactorPassed`. QR code, confirm-before-activate, replay protection, 8 single-use hashed recovery codes, encrypted secret, throttled challenge | `tests/Feature/TwoFactorTest.php` |
| **2. Add miner** | `StoreMinerRequest`, `MinerController` | `MinerOwnershipTest` |
| **2. Change pool of OWN miners only** | `MinerPolicy` + `can:update,miner` route middleware + FormRequest `authorize()` (defence in depth) | `MinerOwnershipTest` |
| **2. Pool URL validation** | `App\Rules\StratumPoolUrl`: `stratum+tcp://` or `stratum+ssl://`, valid host, port 1-65535, no credentials/path/whitespace | `PoolUpdateTest`, `StratumPoolUrlTest` |
| **2. Rate limit** | named limiter `pool-update`: 10/min per user + IP | `PoolUpdateTest` (429) |
| **2. Audit log** | `pool_change_logs` (user, time, old, new, IP, user agent), written in the **same DB transaction** as the update, append-only model | `PoolUpdateTest` |
| **3. Safe avatar upload** | `UpdateAvatarRequest` + `AvatarProcessor` + `AvatarController` (see below) | `AvatarUploadTest` |
| **4. Tests** | IDOR 403 and fake image tests | `MinerOwnershipTest`, `AvatarUploadTest` |
| **Part 2: code review** | [CODE_REVIEW.md](CODE_REVIEW.md) | |
| **Bonus** | Sanctum mobile API reusing the same action/policy, password re-confirmation for pool changes, owner e-mail alert via queue, scheduled maintenance jobs, device-gateway seam | `ApiTest`, [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) |

### How a PHP file renamed to `.jpg` can never run (Part 1.3)

1. **Validate** (`UpdateAvatarRequest`): `image|mimes:jpg,jpeg,png|max:2048|dimensions:max_width=3000,max_height=3000`. First gate only; the client's name and MIME type are never trusted.
2. **Sniff** real content with `getimagesizefromstring()`; accept only JPEG/PNG.
3. **Decode and re-encode** (`AvatarProcessor`): `imagecreatefromstring()` turns the upload into raw pixels (this fails for a PHP file), then a **new 400×400 JPEG is drawn and encoded**. Metadata, comments and appended payloads cannot survive. A real JPEG with `<?php …` appended comes out clean (tested).
4. **Random name, forced extension:** `{uuid}.jpg`. The client file name is never used (no `shell.php`, no `../`, no overwrite).
5. **Store outside the web root** on a private disk (`storage/app/private/avatars`), never in `public/`.
6. **Serve through a controller** (`GET /avatar`, login required) with fixed `Content-Type: image/jpeg`, `X-Content-Type-Options: nosniff` and a sandbox CSP.
7. **Defence in depth** in nginx (`deploy/nginx.conf`): only `index.php` is executed; any `.php` under upload-like paths gets 403.

## Part 3: Deploying on a fresh Ubuntu server

1. **Users and SSH:** create a non-root `deploy` sudo user, SSH keys only (`PasswordAuthentication no`, `PermitRootLogin no`), `unattended-upgrades`.
2. **Firewall:** `ufw default deny incoming`, allow only `22` (ideally from a fixed IP/VPN), `80`, `443`; `fail2ban` for sshd and nginx.
3. **Web stack:** `nginx` + `php8.3-fpm` (`gd mbstring xml curl mysql sqlite3`), MySQL bound to `127.0.0.1`. Web root is `public/` only ([deploy/nginx.conf](deploy/nginx.conf)). The app is owned by `deploy`; only `storage/` and `bootstrap/cache` are writable by `www-data`.
4. **SSL:** `certbot --nginx -d miners.example.com` (auto-renewal timer), redirect 80→443, HSTS.
5. **Secrets:** `.env` mode `640` (`deploy:www-data`), `APP_DEBUG=false`, never in git. Deploy with [deploy/deploy.sh](deploy/deploy.sh) (git pull, `composer install --no-dev`, migrate, cache, queue restart). Queue worker via [systemd unit](deploy/miners-queue.service); cron `* * * * * php artisan schedule:run`.
6. **Hardening:** `server_tokens off`, `expose_php=Off`, no PHP execution outside `index.php`, dependency updates through Dependabot + CI audit.

### Backups that someone with web-server access cannot read or delete

- **What:** nightly DB dump, `.env` and `storage/app/private` ([scripts/backup.sh](scripts/backup.sh)).
- **Cannot read:** the data is encrypted on the server with an `age` **public** key; the private key lives offline (password manager / hardware token). A restic/borg repo password would also decrypt on the server, so it is not used for this reason.
- **Cannot delete:** the ciphertext is uploaded to a bucket in a **separate cloud account** with **S3 Object Lock (compliance mode, 30 days)** and versioning. The server's credential allows `PutObject` only (no `Get*`/`Delete*`/lifecycle changes). An append-only `restic rest-server --append-only` or a borg append-only SSH key is an equivalent alternative.
- **Operations:** the privileged read/delete keys are used only from an admin machine; MFA on the backup account; a dead-man's-switch ping (healthchecks.io) alerts when a backup does *not* run.
- **Tested restores:** monthly, restore the latest archive into a scratch VM with the offline key, load the dump and compare row counts. A backup that was never restored is not a backup.

## Part 4: AI workflow

**Tool:** Claude Code (Claude Sonnet) for scaffolding, tests and documentation. Every change was reviewed and gated by the test suite. Security-sensitive code (validation, upload pipeline, 2FA) was reviewed line by line.

**A real mistake and how it was caught:** the AI's first version of TOTP verification used `Google2FA::verifyKeyNewer()` for replay protection and looked correct on read-through. When no previous timestamp exists, that method returns plain `true` rather than a time-step, so the stored counter became `1` and **the same code could be replayed**. My replay test (`does not accept the same TOTP code twice`) failed with "Failed asserting that true is false". I replaced it with explicit time-step checks (`oathTotp` for steps −1/0/+1, accept only if newer than the last step).

More catches (an `$this->authorize()` that doesn't exist in Laravel 12's base controller, a Fortify+Breeze conflict in the plan, a non-installable QR package, a test that contradicted the `TrimStrings` middleware) are in [docs/AI_LOG.md](docs/AI_LOG.md).

## Further reading

[CODE_REVIEW.md](CODE_REVIEW.md) · [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) · [docs/AI_LOG.md](docs/AI_LOG.md)
