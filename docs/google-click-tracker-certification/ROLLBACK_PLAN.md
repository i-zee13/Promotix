# Rollback plan

No destructive migrations were added in this task.

## Code rollback

Revert or checkout pre-change commit `10c22ad` for:

- `app/Support/TransparentClickTracker.php`
- `app/Support/GoogleAdsClickRedirect.php`
- `app/Http/Controllers/TrackingController.php` (visits gate only)
- `app/Providers/AppServiceProvider.php`
- `config/click-tracker.php`
- `routes/web.php`
- Docs / UI blades listed in IMPLEMENTATION_SUMMARY
- Related tests

## Config rollback

Remove or restore env keys if set:

- `CLICK_TRACKER_RATE_LIMIT_PER_MINUTE`
- `CLICK_TRACKER_CREATE_BROWSER_VISIT`
- `CLICK_TRACKER_FINAL_URL_SUFFIX`

Then `php artisan config:clear` (or rebuild config cache intentionally).

## Behavioral notes

- Restoring `create_browser_visit_on_server_click=true` re-enables `visits` inserts from `/click` (not recommended under parallel tracking).
- Restoring old `joinLandingVisit` reintroduces cross-tenant ownership risk — treat as security regression.
