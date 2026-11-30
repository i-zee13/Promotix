# Production deployment & post-deploy verification

**Do not run against production until explicitly authorized.**  
These commands do not modify Google Ads accounts or customer data beyond creating a tracker event row on valid `/click` GETs.

## Pre-deploy checklist

1. Confirm deploy revision includes baseline `10c22ad` + this certification diff.
2. Set env (or confirm defaults):
   - `CLICK_TRACKER_URL=https://app.clickronix.com`
   - `CLICK_TRACKER_CREATE_BROWSER_VISIT=false`
   - `CLICK_TRACKER_RATE_LIMIT_PER_MINUTE=600` (or measured value)
   - `CLICK_TRACKER_FINAL_URL_SUFFIX=` (empty unless required)
3. Backup / note current release tag for rollback.
4. Run certification PHPUnit on a host with working cache (array/redis/file):

```bash
cd /var/www/Promotix   # or deploy path
php vendor/bin/phpunit \
  tests/Unit/TransparentClickTrackerTest.php \
  tests/Unit/GoogleAdsClickRedirectTest.php \
  tests/Feature/TransparentClickTrackerHttpTest.php \
  tests/Feature/ClickTrackerIsolationTest.php
```

5. Prefer also: full `php vendor/bin/phpunit` on CI/staging with MySQL.

## Deploy commands (example — adjust to your process)

```bash
cd /var/www/Promotix
git fetch origin
git checkout <release-commit-or-tag>
composer install --no-dev --optimize-autoloader
php artisan migrate --force   # expect: nothing pending for this change
php artisan config:clear
php artisan route:clear
php artisan view:clear
# If you use config cache in prod, rebuild AFTER env is correct:
# php artisan config:cache
php artisan queue:restart     # if applicable
```

**Migrations required for this certification change:** none.

## Post-deploy — first-hop HTTP (do not follow redirects)

### Valid 302

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  --get --data-urlencode 'redirect=https://clickronix.com/?utm_source=qa&a=1&a=2' \
  'https://app.clickronix.com/click'
```

Expect: `HTTP/1.1 302` · `Location:` starts with `https://clickronix.com/?utm_source=qa&a=1&a=2&cxtrk=CXTRK_` · no campaign params injected.

### Missing → 400

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  'https://app.clickronix.com/click'
```

### Conflict → 400

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  --get --data-urlencode 'redirect=https://clickronix.com/' \
  --data-urlencode 'final_url=https://example.org/' \
  'https://app.clickronix.com/click'
```

### Duplicate redirect → 400

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  'https://app.clickronix.com/click?redirect=https%3A%2F%2Fclickronix.com%2F&redirect=https%3A%2F%2Fclickronix.com%2F'
```

### Docs reachable

```bash
curl -sS -o /dev/null -w '%{http_code}\n' 'https://app.clickronix.com/docs/click-tracker'
```

Expect: `200`. Confirm page lists full `cx_*` registry.

### Record for evidence

UTC timestamp · deploy revision (`git rev-parse HEAD`) · test ID · sanitized request · status · `Location` · pass/fail.

## Live Google Ads tracking template verification (manual / account UI)

For each certification-relevant account / campaign:

1. Google Ads → Settings → **Tracking template** must equal:

```text
https://app.clickronix.com/click?redirect={lpurl}
```

2. **Final URL suffix** must **not** contain `{lpurl}` or a full tracker URL. Empty is acceptable.
3. Auto-tagging **ON**.
4. Screenshot or export settings for the evidence pack.
5. Do **not** apply account changes from this document unless separately authorized.

## Parallel-tracking note

A background `/click` hit must remain a tracker event (`click_tracker_events` / paid server capture) and must **not** create a genuine `visits` browser row when `CLICK_TRACKER_CREATE_BROWSER_VISIT=false`.
