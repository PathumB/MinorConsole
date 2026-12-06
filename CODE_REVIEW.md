# Part 2: Code review

## Original code

```php
public function updatePool(Request $request, $minerId)
{
    $miner = Miner::find($minerId);
    $miner->pool_url = $request->pool_url;
    $miner->worker = $request->worker;
    $miner->save();
    return back();
}

public function avatar(Request $request)
{
    $file = $request->file('avatar');
    $file->move(public_path('uploads'), $file->getClientOriginalName());
    return back();
}
```

## Problems in `updatePool`

| # | Problem | Impact |
|---|---|---|
| 1 | **No authorization (IDOR).** Any user, or even anyone if the route has no `auth`, can change any miner by guessing `$minerId`. | Attacker redirects someone else's hashrate to their own pool = direct theft. |
| 2 | `Miner::find()` returns `null` for an unknown id, then `->pool_url =` is a fatal error. | HTTP 500, noisy errors, information leak with `APP_DEBUG=true`. Use `findOrFail`/route-model binding (404). |
| 3 | **No validation.** `pool_url` can be `null`, `http://…`, `javascript:…`, newline-injected, or 10 MB long. | Broken miner config, injection into device config, DB errors. |
| 4 | `worker` is also taken unvalidated from the request, although only the pool URL should be changeable here. | Extra attack surface and silent scope creep. |
| 5 | **No audit log** (who, when, old value, new value, IP). | After an incident there is no evidence; no accountability. |
| 6 | **No transaction / no row lock.** Read–modify–write races; if logging were added separately, update and log could diverge. | Wrong "old value" in history, or change without a log row. |
| 7 | **No rate limiting** and no step-up authentication for a high-value action. | Automated abuse and brute forcing; a stolen session can silently redirect hashrate. |
| 8 | `$request->pool_url` reads from query string *and* body; `$minerId` is untyped. | Parameter confusion. Use `validated()` and typed model binding. |
| 9 | `back()` gives the user no success/failure feedback and no owner notification. | The legitimate owner never learns the pool was changed. |

## Problems in `avatar`

| # | Problem | Impact |
|---|---|---|
| 1 | Uses **`getClientOriginalName()`**, which is attacker-controlled. `shell.php`, `x.php.jpg`, `../../index.php`, or an existing file's name. | **Remote code execution**, path traversal, overwriting other users' files. |
| 2 | Saves into **`public/uploads`**, which is web-reachable and usually PHP-executable. | An uploaded `.php` is run by visiting its URL. |
| 3 | **No validation** (type, size, dimensions), no `isValid()`; `$file` can be `null` (→ 500). | Polyglot files, SVG/HTML stored XSS, decompression bombs, disk exhaustion. |
| 4 | No authentication check and the file isn't tied to a user; old avatar is never removed. | Anonymous uploads, orphaned files, storage abuse. |
| 5 | The upload is stored as sent (no re-encoding), so EXIF/PHP/trailing payloads remain. | Payloads survive for later abuse (e.g. LFI/include bugs elsewhere). |
| 6 | No rate limit. | Upload flooding. |
| 7 | Client MIME type / extension trusted. | Trivial to spoof. |

## Fixed versions

These are the real implementations used in this repo, trimmed only for brevity.

### `updatePool` → [`MinerPoolController`](app/Http/Controllers/MinerPoolController.php) + [`ChangeMinerPool`](app/Actions/ChangeMinerPool.php)

```php
// routes/web.php  (and the equivalent route in routes/api.php)
Route::patch('/miners/{miner}/pool', [MinerPoolController::class, 'update'])
    ->middleware(['auth', 'two-factor',
        'can:update,miner',      // MinerPolicy: owner only, otherwise 403 (404 if the id doesn't exist)
        'throttle:pool-update',  // 10 / min per user+IP
        'password.confirm']);    // step-up authentication

// UpdatePoolRequest: only pool_url is accepted, and it is strictly validated
public function rules(): array
{
    return ['pool_url' => ['required', 'string', new StratumPoolUrl]];  // scheme, host, port, no creds/path/space
}

// MinerPoolController
public function update(UpdatePoolRequest $request, Miner $miner, ChangeMinerPool $changePool): RedirectResponse
{
    $log = $changePool($miner, $request->user(), $request->validated('pool_url'),
                       $request->ip(), $request->userAgent());

    return back()->with('status', $log ? 'Pool URL updated.' : 'Pool URL is unchanged.');
}

// ChangeMinerPool: update + audit row in ONE transaction, with a row lock
DB::transaction(function () use (...) {
    $locked = Miner::whereKey($miner->id)->lockForUpdate()->firstOrFail();
    $old = $locked->pool_url;
    if ($old === $newPoolUrl) return null;

    $locked->update(['pool_url' => $newPoolUrl]);

    return PoolChangeLog::create([
        'miner_id' => $locked->id, 'user_id' => $actor->id, 'miner_name' => $locked->name,
        'old_pool_url' => $old, 'new_pool_url' => $newPoolUrl,
        'ip_address' => $ip, 'user_agent' => $userAgent,
    ]);
});
// after commit: queued e-mail to the owner ("pool changed from X to Y from IP Z")
```

### `avatar` → [`AvatarController`](app/Http/Controllers/AvatarController.php) + [`AvatarProcessor`](app/Services/AvatarProcessor.php)

```php
// UpdateAvatarRequest
'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:2048',
             'dimensions:max_width=3000,max_height=3000'],

// AvatarProcessor::store()
$bytes  = $file->get();                                   // the client file name is never used
$info   = getimagesizefromstring($bytes);                 // real content sniffing
abort_unless(in_array($info[2] ?? null, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true), 422);
$source = imagecreatefromstring($bytes);                  // decode to raw pixels (fails on non-images)
$jpeg   = /* draw onto a NEW 400x400 canvas, imagejpeg() */;   // brand-new bytes: no EXIF, no payload
$path   = Str::uuid().'.jpg';                             // random name, forced extension
Storage::disk('avatars')->put($path, $jpeg);              // storage/app/private/avatars, NOT public/

// Served via GET /avatar (auth required) with fixed headers:
// Content-Type: image/jpeg, X-Content-Type-Options: nosniff, CSP: default-src 'none'; sandbox
```

Proven by [`tests/Feature/AvatarUploadTest.php`](tests/Feature/AvatarUploadTest.php) and [`tests/Feature/MinerOwnershipTest.php`](tests/Feature/MinerOwnershipTest.php).
