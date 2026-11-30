# Revised release gates G1–G9 (client matrix, 2026-11-30)

**UTC verification window:** 2026-11-30 (operator 05:34–05:35 UTC; follow-up TLS/edge/docs ~07:06 UTC)  
**Production app SHA (deployed):** `6d4f9f35264eaea8cbb447d22b6ac11cf87e4174`  
**Rollback:** `10c22ad6d0ce92581e1786c129cbf853c79e235e`  
**Evidence/docs commits after deploy (not required for redirect behavior):** `7afe308`…`5731c9b` + subsequent docs-only encoded-example commit if present on `revamp`.

| Gate | Status | Evidence |
|------|--------|----------|
| **G1** Exact tested/deployed SHA, release time, rollback | **PASS** | Prod `/var/www/Promotix` · `revamp` @ **`6d4f9f3`**; rollback **`10c22ad`**; operator deploy + cache clear confirmed |
| **G2** External TLS chain, SAN, expiry, independent network | **PASS** | CN=`app.clickronix.com`; SAN=`app.clickronix.com`,`www.app.clickronix.com`; Issuer=Let's Encrypt YE1; notBefore=2026-10-20; notAfter=**2027-01-18**; TLS 1.3; verify via system trust (no `-k`) |
| **G3** First-hop 302/400 + parameter integrity | **PASS** | Operator matrix + follow-up: valid 302; missing/duplicate/conflict/HTTP/js/data/file/credentials → 400; UTM/dupes/fragment/`cxtrk` preservation; nested Location; foreign inject blocked; rate-limit **600**; no session cookies on tested `/click` |
| **G4** Inventory of actual Google Ads tracking paths/templates | **PASS (repo generators)** / **NOT VERIFIED (live Ads)** | Repo generators → canonical template only; live account/campaign/ad templates require Ads UI/API read |
| **G5** Installed Ads template + Google built-in Test | **NOT VERIFIED** | No authorized live Ads access this session |
| **G6** Public docs, disclosure, form consistency | **PASS (content)** / **PARTIAL (encoded example on live)** | Live docs contain full registry/aliases/parallel notes; Phase A adds non-clickable note + encoded example (deploy docs when authorized). Privacy https://clickronix.com/privacy-policy → **200** |
| **G7** Tenant isolation + dashboard/API/export | **PASS (joinLandingVisit suite)** / **PARTIAL (dashboard/API/export)** | Isolation testdox PASS (10 tests); PaidAdvertisingDashboard scopes `user_id`; dedicated cross-tenant dashboard/API/export feature suite **not newly expanded** |
| **G8** Background vs browser visit + missing-ID handling | **PASS** | `CLICK_TRACKER_CREATE_BROWSER_VISIT=false` (config + unit assert); `/click` visits insert gated; join requires verified domain; null-domain/conflict/duplicate unjoined tests PASS |
| **G9** Full automated output + WAF/403/429 review | **PARTIAL** | Cert suite **41/41** named output captured; full MySQL suite **OUTSTANDING** (isolated CI only); prod log/WAF review **NOT VERIFIED** (no SSH) — curl scope showed Laravel 400 for unsafe schemes, not WAF challenge pages |

## Never marked PASS without execution

- Live Google Ads template Test (G5)
- Production log grep for 403/429/WAF (G9 partial)
- Full MySQL PHPUnit (G9 / regression)
- Dedicated non-clickronix advertiser QA Final URL ownership beyond first-hop synthetic destinations
