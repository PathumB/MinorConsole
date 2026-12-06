# Architecture (one page)

```
Browser (React/Inertia)  ─┐                      ┌─> Notification (queued mail: "pool changed")
Mobile app (Sanctum API) ─┴─> routes ──> middleware: auth → two-factor → can:update → throttle → password.confirm
                                             │
                                             v
                          FormRequest (UpdatePoolRequest + StratumPoolUrl rule)
                                             │
                                             v
                     ChangeMinerPool action  (single code path for web + API)
                       DB::transaction { lock miner row; update pool_url; insert pool_change_logs }
                                             │ afterCommit
                                             └─> PushPoolToDevice job ──> MinerGateway (LogMinerGateway placeholder)
```

| Concern | Where |
|---|---|
| Ownership | `MinerPolicy`, `can:update,miner` route middleware, lists scoped to `auth()->user()->miners()` |
| Pool URL validation | `App\Rules\StratumPoolUrl` |
| Rate limiting | named limiter `pool-update` (user+IP), `throttle:5,1` on 2FA, `throttle:10,1` on token/avatar |
| Audit log | `pool_change_logs` (append-only model; FKs `nullOnDelete` so history survives deletions) |
| 2FA | `TwoFactorService` (TOTP via `pragmarx/google2fa`, replay protection, hashed single-use recovery codes, encrypted secret), `EnsureTwoFactorPassed` middleware |
| Uploads | `AvatarProcessor` (decode → re-encode → random name → private disk), `AvatarController` serves it |
| Mobile | `routes/api.php`: `POST /api/tokens` (password + TOTP), `GET /api/miners`, `PATCH /api/miners/{miner}/pool` |
| Device control | `MinerGateway` interface. Only a logging driver ships; a real driver (Antminer/Whatsminer/Foreman) must target the stored IP only, over the site's private network/VPN |

## Decisions and trade-offs

- **403 vs 404:** the task requires 403 for another user's miner, so non-owners get 403 on direct access; list endpoints are scoped so other users' miners are never enumerated.
- **Password re-confirmation on pool change:** changing a pool redirects hashrate (money). A stolen session alone is not enough.
- **GD, not Imagick:** no extra system dependency; it is sufficient for JPEG/PNG avatars.
- **SQLite by default, MySQL for real use:** migrations are portable; `docker-compose.yml` provides MySQL.
- **Known limitations:** no email verification flow, no per-device agent for real hardware, avatars are served only to their owner, and the audit table is protected by the application layer (in production also revoke `UPDATE/DELETE` on it for the DB user).
