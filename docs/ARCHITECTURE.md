# Architecture and browser contracts
MinerGuard stores desired configuration in MySQL. It makes no network calls to miner addresses or pools. Laravel handles sessions, CSRF, validation and authorization. Livewire renders account settings and counts for the authenticated user. Changes to miner configuration and avatars go through explicit controllers.

| Method and path | Result |
|---|---|
| GET /dashboard | Owned miners, pool changes and confirmed TOTP status |
| GET /miners | Paginated owner listing |
| GET /miners/create, POST /miners | Form and creation through the authenticated relationship |
| GET /miners/{minerId} | Owner-only detail and pool form |
| PATCH /miners/{minerId}/pool | Owner lookup, policy, validation, then transactional write and audit |
| GET /audit-logs | Paginated actor history with its miner |
| GET /profile | Private picture form and account security link |
| POST /profile/avatar, GET /profile/avatar | Store sanitized pixels and serve the current user's PNG |
| GET /settings/profile, GET /settings/security | Livewire account settings. Security requires verified email and recent password confirmation. |
| GET/POST /register, GET/POST /login, POST /logout | Fortify session authentication |
| GET/POST /two-factor-challenge | Fortify login challenge |
| POST/DELETE /user/two-factor-authentication | Start setup or disable TOTP |
| POST /user/confirmed-two-factor-authentication | Confirm a valid authenticator code |
| GET /user/two-factor-qr-code, GET /user/two-factor-secret-key | Authenticated enrollment data |
| GET/POST /user/two-factor-recovery-codes | View or regenerate codes after password confirmation |

Use `php artisan route:list -v` for the installed route table. Browser mutations redirect with status or field errors. Guests receive login redirects or JSON 401, invalid JSON requests receive 422, missing/foreign resources receive 404, CSRF failures receive 419 and throttling returns 429 with Retry-After. Production hides exception details.

PoolUpdateService reads the owner-scoped row under an InnoDB write lock, checks MinerPolicy, then commits the old and new URL together with the actor, miner, timestamp and request IP. Bounded retries handle deadlocks. Foreign keys restrict deletion. Independent PHP processes exercise the serialization in PoolConcurrencyTest.

AvatarService checks file content, decodes pixels and stores a new UUID-named PNG. The user row lock serializes path changes. Old files are eligible for deletion only after commit and a current-reference check. A failed cleanup is reported. Crashes between operations can leave unreferenced files. During maintenance, take a backup and compare old disk objects against live references before reclaiming space.
