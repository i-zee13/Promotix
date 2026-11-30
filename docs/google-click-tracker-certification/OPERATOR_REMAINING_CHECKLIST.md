# Consolidated operator checklist — remaining gaps only

Do **not** re-run the already-passing RED redirect matrix unless investigating a regression.

---

## A) G6 — Deploy docs commit and verify publicly

```bash
ssh -p 65002 u124720530@145.79.26.215
cd /var/www/Promotix
git fetch origin
git rev-parse HEAD
git pull origin revamp
# Expect HEAD to include 12137f5 (docs encoded example) or later
php artisan view:clear
php artisan config:clear   # if needed
```

Public verify (from any machine, no `-k`):

```bash
curl -sS https://app.clickronix.com/docs/click-tracker | rg -n 'Working encoded example|Do not treat unresolved|redirect=https%3A%2F%2Fclickronix.com%2F'
```

**G6 → PASS** only when those strings appear on the live page.

---

## B) G5 / G4 — Google Ads tracking templates + built-in Test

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

## C) G9 — Production 403 / 429 / WAF log verification (SSH)

```bash
ssh -p 65002 u124720530@145.79.26.215
cd /var/www/Promotix
git rev-parse HEAD

# Nginx access (adjust paths if Hostinger layout differs)
sudo rg -n ' (/click|docs/click-tracker) .*( 403 | 429 )' /var/log/nginx/*.log 2>/dev/null | tail -200
sudo rg -n ' 403 | 429 |challenge|captcha|cf-ray|waf' /var/log/nginx/*.log 2>/dev/null | rg '/click' | tail -200

# Laravel
rg -n 'throttle|429|Invalid redirect|Invalid or missing|Forbidden' storage/logs/laravel*.log | tail -200

# Optional last 24h summary counts (if access log format is combined):
sudo awk '$7 ~ /\/click/ && $9 ~ /^(403|429)$/ {c[$9]++} END {for (k in c) print k, c[k]}' /var/log/nginx/access.log 2>/dev/null
```

Record: UTC time, log path, counts of 403/429 on `/click`, any WAF/challenge lines.  
**Do not** run load/stress tests.

---

## D) Full PHPUnit on isolated MySQL (never production DB)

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

---

## E) Record after each step

| Field | Value |
|-------|--------|
| UTC | |
| `git rev-parse HEAD` on server | |
| G6 live docs grep result | |
| Ads Test screenshot filename | |
| `/click` 403/429 counts | |
| Full PHPUnit summary line | |
