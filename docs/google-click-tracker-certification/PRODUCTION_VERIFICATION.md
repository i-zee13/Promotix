# Production verification log

## Rollback checkpoint (pre-release)

| Item | Value |
|------|-------|
| Local branch | `revamp` |
| Pre-change baseline | `10c22ad6d0ce92581e1786c129cbf853c79e235e` |
| Remote | `origin` / `https://github.com/i-zee13/Promotix.git` |
| Production SSH target | `u124720530@145.79.26.215:65002` (Hostinger) |
| Live DB tunnel note | `scripts/live-db-tunnel.sh` — **never** run RefreshDatabase against live DB |

## Baseline unrelated failures (confirmed on `10c22ad`)

| Test | On baseline? |
|------|----------------|
| `SessionBehaviorTimelineTest::test_builds_named_timeline_from_mixed_events` | **Yes — fails** |
| `ExampleTest::test_the_application_returns_a_successful_response` | **Yes — fails** |

Do not change unrelated code to force these green.

## Isolated regression (this machine)

| Run | Result |
|-----|--------|
| Certification suite | **PASS 41/41** (92 asserts) |
| Full suite + `DB_CONNECTION=sqlite DB_DATABASE=:memory:` | 321 tests · **16 failures** · **0 cert-related** (Auth/Profile/onboarding/Example/SessionBehaviorTimeline) |
| Docker MySQL isolated | **BLOCKED** — Docker socket permission denied in agent environment |
| Live Hostinger MySQL for PHPUnit | **FORBIDDEN** by `scripts/live-db-tunnel.sh` safety note |

## Live production probe (pre-deploy of this release) — 2026-11-30T05:27:53Z

Environment: `https://app.clickronix.com` · QA destination `https://clickronix.com/...` · `--max-redirs 0`

| Test ID | Result | Notes |
|---------|--------|-------|
| RED-01 valid | **PASS** | `302` · `Location: https://clickronix.com/?utm_source=qa&a=1&a=2&cxtrk=CXTRK_…` |
| RED-02 missing | **PASS** | `400` |
| RED-04 conflict | **PASS** | `400` |
| RED-03 duplicate redirect | **FAIL (live pre-deploy)** | `302` — duplicate rejection **not** on live yet |
| Docs HTTP | **PASS** `200` | Content still **old** docs (not full Nov-30 disclosure) |
| Rate limit header | **OLD** | `X-RateLimit-Limit: 120` (expected post-deploy: `600` via `click-tracker`) |
| Cookie side effects | **PRESENT** | `Set-Cookie: XSRF-TOKEN` + session — session/CSRF exclusion **not** live yet |
| Unexpected auth/WAF | **None observed** | Direct 302/400 from app |

**Conclusion:** Live already has core transparent redirect + conflict rejection from earlier deploys. This release still needs deploy for: duplicate-key rejection, 600/min limiter, sessionless `/click`, P1.1/P1.2, updated docs/UI.

## Deployment status

| Step | Status |
|------|--------|
| Rollback checkpoint | `10c22ad` |
| Release commit | `52f20af` — *Harden transparent click tracker for Google certification.* |
| Push to `origin/revamp` | **DONE** (`10c22ad..52f20af`) |
| SSH pull on Hostinger | **BLOCKED** — agent has no SSH password/key auth (`Permission denied (publickey,password)`) |
| Post-deploy re-curl | **NOT RUN** (awaiting server pull) |

### Operator deploy (run with SSH access)

```bash
ssh -p 65002 u124720530@145.79.26.215
# cd to the live app root (commonly /var/www/Promotix or Hostinger domain path)
git fetch origin
git rev-parse HEAD   # record pre-pull rollback SHA
git checkout revamp
git pull origin revamp   # expect 52f20af
# ensure .env has the four CLICK_TRACKER_* values; preserve everything else
php artisan migrate --force   # expect nothing pending
php artisan config:clear && php artisan route:clear && php artisan view:clear
# php artisan config:cache   # only after env verified
php artisan queue:restart    # if used
git rev-parse HEAD           # confirm 52f20af
```

Then re-run RED curls from `DEPLOYMENT_AND_POSTDEPLOY.md` and append results here.

## Required production env (apply on server before `config:cache`)

```
CLICK_TRACKER_URL=https://app.clickronix.com
CLICK_TRACKER_CREATE_BROWSER_VISIT=false
CLICK_TRACKER_RATE_LIMIT_PER_MINUTE=600
CLICK_TRACKER_FINAL_URL_SUFFIX=
```

Preserve all other env vars.

## Post-deploy commands (run after SSH deploy succeeds)

See `DEPLOYMENT_AND_POSTDEPLOY.md`. Re-run the same RED matrix and confirm:

- `X-RateLimit-Limit: 600` (or configured value)
- No `Set-Cookie` session/XSRF on `/click` and `/docs/click-tracker`
- RED-03 duplicate → `400`
- Docs contain full `cx_*` registry table
