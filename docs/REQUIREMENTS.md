# Original employer requirements

| Requirement | Implementation | Verification and status | Remaining limitation |
|---|---|---|---|
| Laravel 11+ registration/login with TOTP or guide | Laravel 13, FortifyServiceProvider, settings/security, User | Auth and Settings feature suites passed, including TotpLifecycleTest for confirmation, authenticator login and recovery | Real authenticator and mail delivery require operator acceptance |
| Create miner with name, IP, pool and worker | POST /miners, StoreMinerRequest, MinerController | MinerTest checks stored fields, IPv6, forged user_id and rejected input. Passed | Stores desired configuration only |
| Change only own miner's pool | PATCH /miners/{minerId}/pool, UpdatePoolRequest, MinerPolicy, PoolUpdateService | MinerTest checks exact untouched foreign row, hidden detail page, 404 and no audit. Passed | None within assessment scope |
| Validate Stratum and rate-limit | ValidStratumUrl, config/minerguard.php, AppServiceProvider | StratumTest and MinerTest verify authority, whitespace, user isolation, cross-miner 429 and retry header. Passed | Explicit port and case policy documented |
| Audit actor, timestamp, old/new URLs and IP | PoolUpdateService and create_miner_tables migration | Exact record, no-op, untrusted forwarding header, rollback and PoolConcurrencyTest. Passed | Application-level append-only history |
| Safe profile picture, PHP renamed to JPEG | UploadAvatarRequest, AvatarService, AvatarController, private disk, Nginx | AvatarTest and scripts/smoke passed for content, path, owner access, rollback and direct-path denial | Process crashes can leave orphan files |
| Feature tests for IDOR and fake upload | MinerTest::test_foreign_miner_is_hidden_and_mutation_has_no_side_effects and AvatarTest::test_php_bytes_disguised_as_jpeg_leave_previous_avatar_intact | Both passed on isolated MySQL 8.4 | Chrome also uploaded and retrieved a PNG through Nginx on a fresh volume |
| Review original snippets and fix them | CODE_REVIEW.md and linked controllers, rules and services | Source compared with included corrected controllers | Independent reviewer sign-off pending |
| Half-page Ubuntu deployment and off-server backups | README.md and DEPLOYMENT.md | Documentation delivered, with separate trust boundaries, grants, TLS and restore procedure | Deployment, compliance retention and restore drill unverified |
| AI tool, real mistake, how caught | AI_WORKFLOW.md, AvatarTest | Codex and failed test documented with framework source evidence | Personal human verification pending |
| Public GitHub submission | Local commits on main, CI workflow | Workflow lint passed | Publication requires explicit approval. Hosted CI pending |
