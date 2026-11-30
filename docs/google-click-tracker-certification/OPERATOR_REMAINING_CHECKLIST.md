# Consolidated operator checklist — remaining gaps only

Do **not** re-run the already-passing RED redirect matrix unless investigating a regression.

---

## A) G6 — Public docs — **DONE**

Verified **2026-11-30 07:12:05 UTC** @ SHA `12137f5e80df448a106f059dd9df329a782c5172`: HTTP 200; non-clickable template; encoded example; registry; aliases/rejection rules.  
Google form consistency still owner-pending.

---

## B) G5 / G4 — Google Ads tracking templates + built-in Test — **OUTSTANDING (owner)**

For each certification-relevant Google Ads **account**:

1. Open **Google Ads → Settings (account) → Tracking** (account-level URL options).  
2. Open each relevant **Campaign → Settings → Additional settings → Tracking template**.  
3. Check **ad group** / **ad** overrides if used.

**Required value (exact):**

```text
https://app.clickronix.com/click?redirect={lpurl}
```

**Fail / remediate if you see:** `track.clickronix.com`, `/click?url=`, `/click?final_url=`, or any undisclosed third-party tracker host.

4. On one authorized ad with a real Final URL, run Google Ads **Tracking template → Test**.  
5. Capture sanitized screenshot (pass/fail + resolved URL).  
6. Answer “do customers use Clickronix tracker?” based on **installed template**, not OAuth/API or JS tag alone.

**Do not change live Ads** without separate written permission.

---

## C) G9 — Production origin 403 / 429 / WAF log verification — **DONE**

| Field | Value |
|-------|--------|
| Date | **2026-11-30** |
| SHA | `12137f5e80df448a106f059dd9df329a782c5172` |
| Scope | Origin nginx tracking requests + Laravel post-deploy log classification |
| Not claimed | Full CDN/WAF provider coverage; load testing |

**Nginx:** total **37** · 302 **24** · 400 **13** · 403 **0** · 429 **0** · WAF/challenge keywords **0**  

**Laravel:** errors **0** · warnings **0** · tracker **0** · throttle **0** · invalid redirect **0** · forbidden **0**

Reference commands (already executed; do not re-run unless investigating a regression):

```bash
ssh -p 65002 u124720530@145.79.26.215
cd /var/www/Promotix
git rev-parse HEAD

sudo rg -n ' (/click|docs/click-tracker) .*( 403 | 429 )' /var/log/nginx/*.log 2>/dev/null | tail -200
sudo rg -n ' 403 | 429 |challenge|captcha|cf-ray|waf' /var/log/nginx/*.log 2>/dev/null | rg '/click' | tail -200

rg -n 'throttle|429|Invalid redirect|Invalid or missing|Forbidden' storage/logs/laravel*.log | tail -200

sudo awk '$7 ~ /\/click/ && $9 ~ /^(403|429)$/ {c[$9]++} END {for (k in c) print k, c[k]}' /var/log/nginx/access.log 2>/dev/null
```

---

## D) Full PHPUnit on isolated MySQL (never production DB) — **OUTSTANDING (developer)**

```bash
# Example throwaway MySQL (CI or local Docker — NOT Hostinger live DB / live-db-tunnel)
export DB_CONNECTION=mysql
export DB_HOST=127.0.0.1
export DB_PORT=3308
export DB_DATABASE=promotix_testing
export DB_USERNAME=promotix
export DB_PASSWORD=testing
export CACHE_STORE=array
export SESSION_DRIVER=array
export APP_ENV=testing

php vendor/bin/phpunit 2>&1 | tee phpunit-full-isolated.txt
```

Forbidden: pointing RefreshDatabase at the live `u124720530_*` database.

Optional: if an external CDN/WAF sits in front of origin, review that provider’s console for `/click` 403/429/challenge counts for the same window and attach results.

---

## E) Record after each remaining step

| Field | Value |
|-------|--------|
| UTC | |
| Ads Test screenshot filename | |
| Full PHPUnit summary line | |
| External CDN/WAF notes (if any) | |
