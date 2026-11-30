# Google Transparent Click Tracker — certification submission package

**Status:** Ready for **manual** Google application completion.  
**Do not auto-submit.** Approval remains pending until Google grants it.

**Deployed production (app):** `app.clickronix.com` · `/var/www/Promotix` · `revamp` @ `6d4f9f3`  
**Deployed production (docs + log review):** `12137f5` · docs **07:12:05 UTC** · origin logs **2026-11-30**  
**Evidence folder:** `docs/google-click-tracker-certification/`  
**Public docs:** https://app.clickronix.com/docs/click-tracker  
**Tracker endpoint:** https://app.clickronix.com/click  
**Contact:** support@clickronix.com · **Org:** Clickronix LLC  
**Tenant isolation:** **15/15 PASS**

---

## Copy-ready application answers

### Organization / product

- **Company / organization:** Clickronix LLC  
- **Product name:** Clickronix Transparent Click Tracker  
- **Support / contact email:** support@clickronix.com  
- **Certification / tracking host:** app.clickronix.com  
- **Public documentation URL:** https://app.clickronix.com/docs/click-tracker  

### Tracking template (paste into Google Ads Tracking template field)

```text
https://app.clickronix.com/click?redirect={lpurl}
```

### How the tracker works (short)

Google Ads sends the click to Clickronix `GET /click` with a visible `redirect` parameter containing the Final URL (`{lpurl}`). Clickronix validates the destination and returns a **server-side HTTP 302** to that declared URL. Fraud detection and analytics on the landing page are separate and are **not** claimed as Google click-tracker certification.

### Transparency parameter

`redirect` — the only parameter that selects the immediate next-hop destination. It is visible in the tracking template.

### Destination addition (disclosed)

`cxtrk` — Clickronix-generated correlation id (`CXTRK_` + 16 hex), appended to the landing URL only when generated and not already present (including case/encoded key variants). Existing destination query parameters and fragments are preserved.

### Tracker-side metadata (not appended to destination)

`cx_account`, `cx_campaign`, `cx_adgroup`, `cx_creative`, `cx_keyword`, `cx_device`, `cx_network`, `cx_matchtype`, `cx_placement`

### Legacy metadata aliases (tracker-side)

`campaign_id`, `campaignid`, `gad_campaignid`, `adgroup_id`, `adgroupid`, `creative`, `keyword`, `device`, `network`, `matchtype`, `placement`

### Destination compatibility aliases

`final_url`, `url`, `lpurl` — accepted only when they match `redirect`. Alias-only or conflicting values are rejected (HTTP 400).

### Parallel tracking

Google Ads parallel tracking may execute the tracker in the background while the visitor goes directly to the Final URL. Missing `cxtrk` in the browser is expected in that mode; correlation uses available reliable identifiers under verified domain ownership, or leaves events unjoined.

### What we do **not** claim

- Google Ads API / OAuth connection ≠ click-tracker certification  
- Not every Google click is joined to a browser session  
- Fraud / bot scoring on `/click` is not performed  
- No “Google certified” badge while pending approval  

---

## Sanitized HTTP evidence (production)

First-hop only (`--max-redirs 0`). Timestamps: operator **2026-11-30 05:34:19 / 05:35:30 UTC**; nested/docs follow-up **05:36:48 UTC**. Deployed commit **`6d4f9f3`**.

### Valid redirect (sanitized)

```text
GET /click?redirect=https%3A%2F%2Fclickronix.com%2F%3Futm_source%3Dqa%26a%3D1%26a%3D2
HTTP/1.1 302
Location: https://clickronix.com/?utm_source=qa&a=1&a=2&cxtrk=CXTRK_<redacted>
X-RateLimit-Limit: 600
(no Set-Cookie in verified responses)
```

### Nested destination (sanitized)

```text
Location: https://example.org/outer?redirect=https%3A%2F%2Fclickronix.com%2Finner%3Fx%3D1&cxtrk=CXTRK_<redacted>#frag
HTTP/1.1 302
X-RateLimit-Limit: 600
```

### Rejected cases

| Case | Status |
|------|--------|
| Missing `redirect` | 400 |
| Duplicate `redirect` | 400 |
| Conflicting `final_url` | 400 |
| `http://` destination | 400 |

### Public docs (G6 — verified 2026-11-30 07:12:05 UTC @ `12137f5`)

```text
GET https://app.clickronix.com/docs/click-tracker → 200 (unauthenticated)
```

Confirmed live: tracking template as non-clickable plain text; working encoded redirect example; metadata registry + parameter disclosures; destination aliases and rejection rules. Full registry also in `PRODUCTION_VERIFICATION.md`.  
**Google application form field consistency:** pending owner completion.

---

## Parameter disclosure (submission table)

| Parameter | Role |
|-----------|------|
| `redirect` | Transparency / next-hop destination |
| `cxtrk` | Conditional Clickronix destination addition |
| `cx_*` (9 keys) | Tracker-side registry metadata only |
| Legacy aliases | Map into registry; not forwarded to landing |
| `final_url` / `url` / `lpurl` | Compatibility aliases; must match `redirect` |

See also: `PARAMETER_DISCLOSURE.md`

---

## Revised gates

See **`GATES_G1_G9.md`** (client G1–G9 matrix). Do not use the older G1–G8 numbering for this handover.

Operator remaining steps (single checklist): **`OPERATOR_REMAINING_CHECKLIST.md`**

## Remaining genuine blockers before clicking “Submit” in Google’s form

1. **G5 — Live Google Ads Tracking template + built-in Test** for accounts under review (owner).  
2. **Google form business fields** + consistency with live docs (legal entity, screenshots, privacy/terms as required) (owner).  
3. **Developer outstanding:** isolated MySQL full PHPUnit (never production DB); external CDN/WAF console review if applicable.

See **`FINAL_HANDOVER.md`** and **`GATES_G1_G9.md`**.

**Confirmed (not blockers for transparency evidence):**

- Core P0 redirect matrix (prod @ `6d4f9f3`)  
- Public docs G6 (prod @ `12137f5`, 07:12:05 UTC)  
- Origin nginx/laravel log review (2026-11-30 @ `12137f5`: 37 tracking reqs → 24×302, 13×400, **0×403**, **0×429**, **0** WAF keywords; Laravel error/throttle/invalid-redirect **0**) — origin scope only; not a load test / not full CDN claim  
- TLS for `app.clickronix.com`  
- Rate limit 600 + sessionless `/click`  
- Nested URL preservation  
- Tenant isolation **15/15**