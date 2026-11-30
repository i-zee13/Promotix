# Release gates — post-deploy (2026-11-30)

**Production:** `/var/www/Promotix` · `revamp` @ **`6d4f9f3`** · rollback **`10c22ad`**

| Gate | Status | Notes |
|------|--------|-------|
| G1 Baseline / rollback | **PASS** | Rollback `10c22ad`; deployed `6d4f9f3`; no migrations |
| G2 Redirect compliance | **PASS** | Operator HTTP matrix PASS incl. duplicate→400, preservation, `cxtrk`; nested Location verified |
| G3 Tracking path coverage | **PASS (repo + public docs)** | Live Google Ads account templates **NOT VERIFIED** (manual) |
| G4 Parameter disclosure | **PASS** | Live `/docs/click-tracker` contains full registry + aliases + template |
| G5 Production reliability | **PASS (tested scope)** | Limit 600; no session/XSRF cookies on tested `/click`; no WAF/auth on tested curls; log scan **NOT VERIFIED** (no SSH) |
| G6 Tenant isolation | **PASS (local suite)** | Isolation PHPUnit; not re-proven via production DB |
| G7 Regression safety | **PARTIAL** | Cert suite 41/41; full MySQL suite **OUTSTANDING** (isolated CI only — never prod DB) |
| G8 Evidence delivery | **PASS** | Updated production verification + `SUBMISSION_PACKAGE.md` |

## Genuine remaining blockers for Google form submission

1. Manual verification of **live Google Ads tracking templates** in customer/accounts under review.  
2. Non-engineering Google form fields (business info, privacy/terms, screenshots) as required by Google.  
3. Optional CI MySQL full regression (engineering hygiene; not a substitute for HTTP evidence).

## Explicit non-claims

- Google certification **approval** is pending Google’s decision.  
- Full MySQL PHPUnit against production DB was **not** run and must not be run.
