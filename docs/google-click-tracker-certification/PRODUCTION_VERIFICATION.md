# Production verification log

## Deployed revision

| Item | Value |
|------|-------|
| Production directory | `/var/www/Promotix` |
| Branch | `revamp` |
| Deployed commit | `6d4f9f3` |
| Rollback reference | `10c22ad` |
| Remote | `origin` / `https://github.com/i-zee13/Promotix.git` |
| Operator HTTP verification (UTC) | 2026-11-30 **05:34:19** and **05:35:30** |
| Follow-up nested/docs check (UTC) | 2026-11-30 **05:36:48** |

## Production configuration (operator-confirmed)

```
CLICK_TRACKER_URL=https://app.clickronix.com
CLICK_TRACKER_CREATE_BROWSER_VISIT=false
CLICK_TRACKER_RATE_LIMIT_PER_MINUTE=600
CLICK_TRACKER_FINAL_URL_SUFFIX=
```

Laravel config/route/view caches cleared. Route uses `throttle:click-tracker`.

## Operator-provided first-hop HTTP results (post-deploy)

QA host: `https://app.clickronix.com` · destinations under `https://clickronix.com/...` · GET · `--max-redirs 0`

| Test ID | Result | Evidence notes |
|---------|--------|----------------|
| RED-01 valid HTTPS | **PASS** | HTTP **302**; immediate Location = declared destination |
| Destination preservation | **PASS** | UTM preserved; duplicate query keys preserved; fragment preserved |
| Conditional `cxtrk` | **PASS** | Generated `CXTRK_…` appended when absent |
| Existing `cxtrk` | **PASS** | Preserved without duplication |
| Foreign request-side injection | **PASS** | Blocked (not independently appended) |
| RED-02 missing redirect | **PASS** | HTTP **400** |
| RED-03 duplicate redirect | **PASS** | HTTP **400** |
| RED-04 conflicting alias | **PASS** | HTTP **400** |
| HTTP (non-HTTPS) destination | **PASS** | HTTP **400** |
| Rate-limit header | **PASS** | `X-RateLimit-Limit: **600**` |
| Session / XSRF cookies | **PASS** | Absent in tested `/click` responses |
| Docs endpoint | **PASS** | `GET /docs/click-tracker` → HTTP **200**, no auth |
| Unexpected auth / WAF / intermediary | **PASS (observed)** | No unexpected challenges/intermediaries in tested responses |

## Follow-up verification (agent, post-operator deploy)

### 1) Live documentation content — 2026-11-30T05:36:48Z

`https://app.clickronix.com/docs/click-tracker` → **200**

Confirmed present in live HTML:

- Template: `https://app.clickronix.com/click?redirect={lpurl}`
- Org: Clickronix LLC · contact `support@clickronix.com` · host `app.clickronix.com`
- Full registry: `cx_account`, `cx_campaign`, `cx_adgroup`, `cx_creative`, `cx_keyword`, `cx_device`, `cx_network`, `cx_matchtype`, `cx_placement`
- `redirect`, `cxtrk`, destination aliases `final_url` / `url` / `lpurl`
- Legacy aliases including `campaign_id`, `campaignid`, `gad_campaignid`, `adgroup_id`, `adgroupid`, `creative`, `keyword`, `device`, `network`, `matchtype`, `placement`
- Parallel tracking disclosure; tracker-side metadata not independently appended; Google Ads API ≠ certification

### 2) Nested tracking URL + fragment — 2026-11-30T05:36:48Z

Request destination (declared `redirect`):

`https://example.org/outer?redirect=https%3A%2F%2Fclickronix.com%2Finner%3Fx%3D1#frag`

Immediate response:

- HTTP **302**
- `Location: https://example.org/outer?redirect=https%3A%2F%2Fclickronix.com%2Finner%3Fx%3D1&cxtrk=CXTRK_66F4F9A3482BB457#frag`
- Nested `redirect=` target **unchanged**; fragment preserved; only `cxtrk` added
- `X-RateLimit-Limit: 600`
- **No** `Set-Cookie`

Sanitized fragment recheck:

- `Location: https://clickronix.com/?utm_source=qa&a=1&a=2&cxtrk=CXTRK_…#section` · **302** · limit 600

QA destination ownership check (direct, not via `/click` follow): `https://clickronix.com/?utm_source=qa` → HTTP **200**, 0 redirects.

**Full multi-hop chain following from `/click` was not executed** (first-hop transparency is the certification evidence; operator/agent used `--max-redirs 0`).

### 3) Live Google Ads tracking templates

**NOT VERIFIED** — no authorized Google Ads API/UI read access from this session; no live DB tunnel. Repo generators emit the correct template; live account/campaign settings require manual/UI confirmation.

### 4) Production origin logs / 403 / 429 / WAF keywords — **DONE** (operator)

| Item | Value |
|------|--------|
| Deployed SHA at review | `12137f5e80df448a106f059dd9df329a782c5172` |
| Verification date | **2026-11-30** |
| Scope | Origin Hostinger **nginx** access logs for tracking path + post-deploy **Laravel** `storage/logs` classification |
| Not claimed | Comprehensive external CDN/WAF provider panels; load/stress testing |

**Nginx tracking-request counts (operator):**

| Metric | Count |
|--------|------:|
| Total tracking requests | 37 |
| HTTP 302 | 24 |
| HTTP 400 | 13 |
| HTTP 403 | **0** |
| HTTP 429 | **0** |
| WAF/challenge keyword matches | **0** |

**Post-deployment Laravel log classification (operator):**

| Class | Count |
|-------|------:|
| Production error matches | **0** |
| Production warning matches | **0** |
| Tracker-related entries | **0** |
| Throttle-related entries | **0** |
| Invalid redirect log entries | **0** |
| Forbidden entries | **0** |

## Isolated automated tests (not production DB)

| Run | Result |
|-----|--------|
| Certification PHPUnit | **PASS 41/41** |
| Full suite on sqlite `:memory:` | 321 tests · 16 failures · **0 cert-related** |
| Full MySQL RefreshDatabase suite | **OUTSTANDING** — requires isolated MySQL/CI; **must not** use production DB |
| Baseline unrelated failures on `10c22ad` | Confirmed (`SessionBehaviorTimelineTest`, `ExampleTest`) |

## Deployment status

| Step | Status |
|------|--------|
| Code on production | **`6d4f9f3`** (includes `52f20af` hardening) |
| Production pull | **DONE** (operator) |
| Env + cache clear | **DONE** (operator) |
| Post-deploy HTTP matrix | **DONE** (operator + nested/docs/TLS/edge follow-up) |

## Additional edge verification — 2026-11-30 ~07:06 UTC

External network: agent egress to `167.172.159.224` (app.clickronix.com). No `curl -k`.

### TLS (G2)

| Field | Value |
|-------|--------|
| Subject CN | `app.clickronix.com` |
| SAN | `app.clickronix.com`, `www.app.clickronix.com` |
| Issuer | Let's Encrypt YE1 (US) |
| notBefore | Oct 20 09:26:01 2026 GMT |
| notAfter | Jan 18 09:26:00 2027 GMT |
| Protocol | TLS 1.3 |

### Extra first-hop cases

| Case | HTTP | Location notes |
|------|------|----------------|
| Encoded example `redirect=https%3A%2F%2Fclickronix.com%2F` | 302 | `https://clickronix.com/?cxtrk=CXTRK_…` · limit 600 |
| `javascript:` | 400 | |
| `data:` | 400 | |
| `file:` | 400 | |
| `http://` | 400 | |
| `https://user:pass@…` | 400 | |
| Existing `%63xtrk=existing` | 302 | Location unchanged (no second cxtrk) |
| Existing `CXTRK=existing` | 302 | Location unchanged |
| Nested + `#frag` | 302 | Nested redirect target preserved |

### Privacy

`https://clickronix.com/privacy-policy` → **200**

### Automated named suite (local, not prod DB)

```text
OK (41 tests, 92 assertions)
```

Full list: see `PHASE_A_B_HANDOVER.md` §B5.

### Still outstanding / NOT VERIFIED

- Live Google Ads installed templates / built-in Test  
- Full MySQL PHPUnit on isolated CI (never production DB)  
- External CDN/WAF console verification **if** traffic terminates behind a provider not covered by origin nginx logs  
- Dedicated non-clickronix advertiser QA Final URL campaign test 
