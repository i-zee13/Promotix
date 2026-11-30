# Revised release gates G1–G9 (updated 2026-11-30)

## Version record

| Role | Full SHA | Notes |
|------|----------|--------|
| **Deployed / HTTP-tested application** | `6d4f9f35264eaea8cbb447d22b6ac11cf87e4174` | Production `/var/www/Promotix` · branch `revamp` |
| **Rollback** | `10c22ad6d0ce92581e1786c129cbf853c79e235e` | Pre-hardening baseline |
| **Deployed + publicly verified docs / log-review SHA** | `12137f5e80df448a106f059dd9df329a782c5172` | Docs verified 07:12:05 UTC; nginx/laravel log review 2026-11-30 |
| **Dashboard isolation tests + handover** | `3e7fc49e15945dd36f58f8334f3d4c12079354ec` | Adds `PaidDashboardTenantIsolationTest` + FINAL_HANDOVER |

**Operator production HTTP verification timestamps (UTC):** 2026-11-30 **05:34:19** and **05:35:30** (app) · **07:12:05** (docs G6)  
**Production origin log review:** 2026-11-30 (SHA `12137f5`)  
**TLS / edge follow-up (UTC):** 2026-11-30 ~**07:06**  
**Release note:** Application redirect behavior verified on **`6d4f9f3`**. Public documentation and origin log review on **`12137f5`**.

| Gate | Status | Evidence / justification |
|------|--------|--------------------------|
| **G1** Exact tested/deployed SHA, release time, rollback | **PASS** | App **`6d4f9f3`**; docs/log SHA **`12137f5`**; rollback **`10c22ad`** |
| **G2** External TLS | **PASS** | CN/SAN `app.clickronix.com` (+ www); Let's Encrypt YE1; expires **2027-01-18**; TLS 1.3; no `-k` |
| **G3** First-hop 302/400 + integrity | **PASS** | Operator matrix + edge cases (js/data/file/http/creds; encoded/case cxtrk; nested) |
| **G4** Ads path inventory | **PASS (repo)** / **NOT VERIFIED (live Ads)** | Generators canonical only; live accounts need owner UI audit |
| **G5** Installed template + Google Test | **NOT VERIFIED** | See operator Ads instructions |
| **G6** Public docs / disclosure | **PASS** | Live docs HTTP 200; non-clickable template; encoded example; registry; aliases/rejection rules. **Form consistency still PENDING** until owner completes Google application fields. |
| **G7** Tenant isolation + dashboard/API/export | **PASS** | Isolation suites **15/15** — `ClickTrackerIsolationTest` (10) + `PaidDashboardTenantIsolationTest` (5) |
| **G8** Background vs browser visit | **PASS** | `CREATE_BROWSER_VISIT=false`; gated visits insert; join suite |
| **G9** Automation + origin 403/429/WAF log review | **PARTIAL** | Origin nginx/laravel log checks **DONE** (0×403, 0×429, 0 WAF/challenge keywords; Laravel tracker/throttle/error matches 0). **Outstanding:** full isolated MySQL PHPUnit; external CDN/WAF panel verification if applicable. Not a load test; not claimed as comprehensive edge-provider coverage. |

## Genuine outstanding blockers (Google form)

1. **G5** — Live Google Ads tracking template + built-in Test (owner).  
2. Owner business/privacy/screenshot fields + form consistency with live docs.  
3. **G9 remaining:** isolated MySQL full `phpunit` (never production DB); optional external CDN/WAF console review if traffic terminates behind a provider not covered by origin nginx logs.
