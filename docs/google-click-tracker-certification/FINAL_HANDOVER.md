# Final handover — remaining-gap closure (2026-11-30)

## Confirmed versions

| Item | Value |
|------|--------|
| Production directory | `/var/www/Promotix` |
| Branch | `revamp` |
| **Deployed + HTTP-tested app SHA (full)** | `6d4f9f35264eaea8cbb447d22b6ac11cf87e4174` |
| Operator HTTP verification (UTC) | **2026-11-30 05:34:19** and **05:35:30** |
| Rollback SHA (full) | `10c22ad6d0ce92581e1786c129cbf853c79e235e` |
| Docs encoded-example SHA (repo) | `12137f5e80df448a106f059dd9df329a782c5172` |
| Isolation tests + this handover SHA | `3e7fc49e15945dd36f58f8334f3d4c12079354ec` |
| Public G6 docs verify | **PENDING** until `12137f5` (or later) is on production and live HTML confirmed |

## What was completed in this pass (only remaining gaps)

1. **Dashboard/API/export tenant isolation tests** — added `tests/Feature/PaidDashboardTenantIsolationTest.php`  
   - Result: **OK (5 tests, 7 assertions)**  
   - Covers foreign `domain_id`, foreign `google_ads_account_id`, export domain filter, all-domains scope.
2. **Operator commands** — exact SSH/nginx/laravel 403/429/WAF greps in `OPERATOR_REMAINING_CHECKLIST.md` §C.  
3. **Isolated MySQL full suite** — **BLOCKED** in this agent (Docker socket permission denied; no throwaway MySQL). Procedure documented §D. **Not** run against production DB.  
4. **Google Ads manual instructions** — `OPERATOR_REMAINING_CHECKLIST.md` §B.  
5. **G1–G9 matrix updated** — `GATES_G1_G9.md` (**G6 = PENDING**).

## Already confirmed (not re-tested this pass)

- Core redirect 302/400 matrix, rate-limit 600, sessionless `/click`, nested preservation, TLS — see `PRODUCTION_VERIFICATION.md`  
- Click-tracker join isolation suite (10 tests) — previously PASS  
- Cert suite 41 tests — previously PASS  

## Revised G1–G9 snapshot

| Gate | Status |
|------|--------|
| G1 | **PASS** |
| G2 | **PASS** |
| G3 | **PASS** |
| G4 | **PASS (repo)** / live Ads **NOT VERIFIED** |
| G5 | **NOT VERIFIED** |
| G6 | **PENDING** (docs commit not publicly verified) |
| G7 | **PASS** (join + dashboard/export scoping tests) |
| G8 | **PASS** |
| G9 | **PARTIAL** (automation local PASS for focused suites; MySQL full + log review open) |

## Genuine outstanding blockers

1. Operator: pull/verify docs → clear **G6**.  
2. Owner: live Ads template + Google built-in Test → clear **G5**.  
3. Owner: Google form business fields.  
4. Optional: SSH log review; CI isolated MySQL full `phpunit`.

## Attachments / filenames (sanitized)

- `docs/google-click-tracker-certification/GATES_G1_G9.md`  
- `docs/google-click-tracker-certification/OPERATOR_REMAINING_CHECKLIST.md`  
- `docs/google-click-tracker-certification/FINAL_HANDOVER.md`  
- `docs/google-click-tracker-certification/SUBMISSION_PACKAGE.md`  
- `docs/google-click-tracker-certification/PRODUCTION_VERIFICATION.md`  
- `tests/Feature/PaidDashboardTenantIsolationTest.php`  

**Application not submitted.** Google approval remains pending Google’s decision.
