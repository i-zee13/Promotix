# Revised release gates G1–G9 (updated 2026-11-30)

## Version record

| Role | Full SHA | Notes |
|------|----------|--------|
| **Deployed / HTTP-tested application** | `6d4f9f35264eaea8cbb447d22b6ac11cf87e4174` | Production `/var/www/Promotix` · branch `revamp` |
| **Rollback** | `10c22ad6d0ce92581e1786c129cbf853c79e235e` | Pre-hardening baseline |
| **Docs encoded-example commit (repo)** | `12137f5e80df448a106f059dd9df329a782c5172` | Not confirmed on production public docs yet |
| **Dashboard isolation tests + handover** | `3e7fc49e15945dd36f58f8334f3d4c12079354ec` | Adds `PaidDashboardTenantIsolationTest` + FINAL_HANDOVER |

**Operator production HTTP verification timestamps (UTC):** 2026-11-30 **05:34:19** and **05:35:30**  
**TLS / edge follow-up (UTC):** 2026-11-30 ~**07:06**  
**Release note:** Application redirect behavior verified on **`6d4f9f3`**. Later commits are evidence and/or docs until operator pulls and re-verifies public docs.

| Gate | Status | Evidence / justification |
|------|--------|--------------------------|
| **G1** Exact tested/deployed SHA, release time, rollback | **PASS** | Prod SHA **`6d4f9f3`** (full above); rollback **`10c22ad`**; operator deploy + cache clear |
| **G2** External TLS | **PASS** | CN/SAN `app.clickronix.com` (+ www); Let's Encrypt YE1; expires **2027-01-18**; TLS 1.3; no `-k` |
| **G3** First-hop 302/400 + integrity | **PASS** | Operator matrix + edge cases (js/data/file/http/creds; encoded/case cxtrk; nested) |
| **G4** Ads path inventory | **PASS (repo)** / **NOT VERIFIED (live Ads)** | Generators canonical only; live accounts need owner UI audit |
| **G5** Installed template + Google Test | **NOT VERIFIED** | See operator Ads instructions |
| **G6** Public docs / disclosure / form consistency | **PENDING** | Live docs previously had registry; **encoded-example commit `12137f5` not verified publicly deployed**. Keep PENDING until operator pulls views and confirms live HTML |
| **G7** Tenant isolation + dashboard/API/export | **PASS** | `ClickTrackerIsolationTest` (10) + **`PaidDashboardTenantIsolationTest` (5)** — foreign `domain_id` / Ads account scope rejected; export domain query scoped by `user_id` |
| **G8** Background vs browser visit | **PASS** | `CREATE_BROWSER_VISIT=false`; gated visits insert; join suite |
| **G9** Full automation + WAF/403/429 review | **PARTIAL** | Cert + isolation suites PASS locally; **full MySQL PHPUnit BLOCKED** (no isolated MySQL in agent); **prod log/WAF NOT VERIFIED** (SSH) — commands provided |

## Genuine outstanding blockers (Google form)

1. **G5** — Live Google Ads tracking template + built-in Test (owner).  
2. **G6** — Deploy/verify docs commit `12137f5` on production public URL.  
3. Owner business/privacy/screenshot fields in Google’s form.  
4. Optional: SSH log review; isolated CI MySQL full suite.
