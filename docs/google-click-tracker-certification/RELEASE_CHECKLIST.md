# Release gates (pre-release verification 2026-11-30)

| Gate | Status | Notes |
|------|--------|-------|
| G1 Baseline / rollback | **PASS** | Baseline `10c22ad`; rollback documented; no migrations |
| G2 Redirect compliance | **PARTIAL** | Local PASS; live RED-01/02/04 PASS pre-deploy; live RED-03 duplicate still FAIL until this release is on server |
| G3 Tracking path coverage | **PASS (repo)** | Live Ads account templates **NOT VERIFIED** |
| G4 Parameter disclosure | **PASS (code)** | Live docs still old until deploy |
| G5 Production reliability | **PARTIAL** | No WAF/auth surprises; live still sets session cookies + limit 120 |
| G6 Tenant isolation | **PASS (local)** | Isolation suite including conflict / idempotent / concurrent-style |
| G7 Regression safety | **PARTIAL** | sqlite full suite: 16 unrelated failures; cert suite 41/41; Docker MySQL blocked |
| G8 Evidence delivery | **PASS** | Includes `PRODUCTION_VERIFICATION.md` |

## Outstanding blockers

1. **SSH deploy to Hostinger** — currently blocked (no key/password in agent).
2. Post-deploy re-verification of RED-03, rate-limit 600, cookie-free `/click`, updated docs.
3. Live Google Ads tracking-template audit (manual).
4. Optional: isolated MySQL/CI full PHPUnit (not live DB).

## Not a blocker for the code change itself

- Unrelated baseline failures (`SessionBehaviorTimelineTest`, `ExampleTest`) — confirmed on `10c22ad`.
- Auth/Profile onboarding redirects under sqlite RefreshDatabase.