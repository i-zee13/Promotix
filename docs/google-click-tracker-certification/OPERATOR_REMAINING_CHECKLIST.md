# Consolidated operator checklist (remaining evidence only)

Do these once. Do not re-run already-passing first-hop RED matrix unless investigating a regression.

## 1) Deploy docs-only tweak (when authorized)

Local/repo change adds:

- Non-clickable note for `{lpurl}` template
- Working encoded example block

On server after pull of the docs commit:

```bash
cd /var/www/Promotix
git rev-parse HEAD
git pull origin revamp
php artisan view:clear
# optional: php artisan config:clear
curl -sS https://app.clickronix.com/docs/click-tracker | head
```

Confirm page shows the encoded example in `<pre>`, not as an `<a href>` with `{lpurl}`.

## 2) Google Ads configuration (G4/G5) — authorized account owner

For each certification-relevant Google Ads account:

1. **Settings → Account settings → Tracking** (account URL options)  
2. Each relevant **Campaign → Settings → Tracking template**  
3. Ad group / ad overrides if used  

Must equal exactly:

```text
https://app.clickronix.com/click?redirect={lpurl}
```

Reject if you find: `track.clickronix.com`, `/click?url=`, `/click?final_url=`, or foreign trackers undisclosed.

4. Google Ads **Tracking template Test** on one authorized ad/Final URL — capture sanitized screenshot (pass/fail).  
5. Record: customer uses Clickronix tracker **yes/no** based on **installed template**, not merely API/OAuth or JS tag.

**Do not mutate** live Ads without separate permission.

## 3) Production logs / WAF (G9) — SSH

```bash
ssh -p 65002 u124720530@145.79.26.215
cd /var/www/Promotix
git rev-parse HEAD   # expect app SHA 6d4f9f3 or later docs SHA if pulled

# Adjust log paths to your nginx/laravel layout:
sudo rg -n "\" (403|429) \"|/click|challenge|cf-|waf" /var/log/nginx/*.log 2>/dev/null | tail -100
rg -n "throttle|429|Invalid redirect|Invalid or missing" storage/logs/laravel.log | tail -100
```

Record unexpected 403/429/WAF/auth redirects. Do not run stress tests.

## 4) Optional dedicated advertiser QA destination (G3 enhancement)

Using a **registered** customer/test domain Final URL (not only clickronix.com):

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  --get --data-urlencode 'redirect=https://YOUR-QA-DOMAIN/?utm_source=qa&a=1&a=2#t' \
  'https://app.clickronix.com/click'
```

Then separately inspect the destination site (not via aggressive paid clicks).

## 5) Isolated MySQL full PHPUnit (never production DB)

```bash
# On CI/staging with throwaway MySQL:
export DB_CONNECTION=mysql
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_DATABASE=promotix_testing
export DB_USERNAME=...
export DB_PASSWORD=...
export CACHE_STORE=array
export SESSION_DRIVER=array
php vendor/bin/phpunit
```

Do **not** point at Hostinger live DB / `scripts/live-db-tunnel.sh` for RefreshDatabase.

## 6) TLS re-check anytime

```bash
echo | openssl s_client -servername app.clickronix.com -connect app.clickronix.com:443 2>/dev/null | openssl x509 -noout -subject -issuer -dates
curl -vI https://app.clickronix.com/docs/click-tracker 2>&1 | rg -i 'subject:|issuer:|expire|HTTP/'
```
