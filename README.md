# MinerGuard

MinerGuard lets a hosting customer register, secure their account with TOTP, maintain a private miner inventory and see who changed each stored pool URL. It stores **desired configuration only**. It never resolves supplied hostnames, contacts mining hardware or sends pool commands.

Built with Laravel 13, PHP 8.4, the official Livewire 4 starter kit, Blade, Tailwind, Fortify, MySQL 8.4, GD and Nginx. The database backs sessions and shared rate limits.

## Run locally

From the repository root, with Docker Compose v2, Node 24+ with npm, and OpenSSL installed:

```sh
./scripts/start
```

Open **http://localhost:8080** and register. The script creates a private .env with random credentials on first run, builds PHP, installs locked dependencies, compiles assets, migrates the local database and waits for Nginx. Run it again after pulling changes. Stop with `docker compose stop`. Persistent volumes hold MySQL and private avatars. Keep the same .env across restarts.

Select **Add miner**. Try `Rack A`, `192.0.2.10`, `stratum+ssl://pool.example.com:443` and `rack-a.worker-01`. Open its detail page, submit and confirm a new pool URL, then check **Audit history**. **Profile picture** accepts JPEG or PNG up to 2 MiB and 2048 × 2048 pixels.

For TOTP, follow the verification email first. The local log mailer writes the verification link to the latest daily log in `storage/logs/`. Open **Account security**, confirm your password, scan the QR code and enter the authenticator code to activate. Save the recovery codes in a password manager. Sign out and sign in again to exercise the challenge.

## Verification

```sh
./scripts/test
./scripts/smoke
docker compose exec -T app vendor/bin/pint --test
docker compose exec -T app composer audit
npm audit --audit-level=high
```

The isolated MySQL 8.4 run passed **79 PHPUnit tests with 251 assertions**, including two independent pool writers, transaction rollback, cross-account denials, stale recovery-code redemption, disguised PHP bytes and JPEG re-encoding. A clean checkout also passed a headless Chrome walkthrough from registration through private avatar retrieval. Pint, the frontend build, dependency audits and the local Nginx smoke checks passed. CI fails on any Composer advisory or high/critical npm advisory. The GitHub workflow has been linted locally; its first hosted run is pending.

## Security and review

Miner mutations use authenticated routes, owner-scoped lookups and a policy. Pool updates are limited per account across miners. InnoDB commits each update and its audit together. Uploaded bytes are decoded and rebuilt into private PNGs. Nginx sends only /index.php to FPM. See the [original code review and corrected controllers](docs/CODE_REVIEW.md), [route contracts](docs/ARCHITECTURE.md), [security boundaries](docs/SECURITY.md) and [assessment matrix](docs/REQUIREMENTS.md).

## Ubuntu deployment and protected backups

On a patched Ubuntu LTS server, use a non-root deploy account with key-only SSH. Limit SSH to the management network and allow HTTP/HTTPS through UFW. Install Nginx, PHP 8.4 FPM and required extensions, Composer and private MySQL 8.4. Deploy a reviewed Git revision, install from lockfiles and build assets. Set production mode, debug off, secure cookies, HTTPS URL and SMTP in a protected .env. Generate APP_KEY once and preserve it. Migrate with a separate deployment identity. Give FPM write access to storage and bootstrap/cache. Point Nginx at public/, permit only the exact front controller, obtain a Certbot certificate and verify renewal.

Have an independent runner pull a consistent database dump and private avatars. Encrypt each archive to a recovery-system public key, then upload under a unique name into a separate versioned account with immutable retention. The web server holds no backup credentials or private decryption key. Separate writer, restore and retention-admin roles, escrow APP_KEY off-server, monitor missing backups externally and rehearse clean restores. Web-server compromise can still poison future exports or stop new backups. Retained historical versions remain available for recovery. Production TLS and restore drills await deployment. [Deployment and recovery runbook](docs/DEPLOYMENT.md)

## AI workflow and publication

Codex initially expected a JPEG named with a PHP suffix to reach GD. PHPUnit caught that Laravel rejects the filename earlier. The corrected tests verify rejection and successful sanitization separately. Independent human reproduction is pending. [AI workflow evidence](docs/AI_WORKFLOW.md)

After human review and explicit publication approval, create an empty **public** GitHub repository, add its URL with `git remote add origin <repository-url>`, then run `git push -u origin main`. Verify the hosted workflow and share the repository URL. [Decisions and limitations](docs/DECISIONS.md)
