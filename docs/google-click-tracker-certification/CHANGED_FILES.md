# Changed-file inventory (vs baseline `10c22ad`)

## Application / config

| File | Change |
|------|--------|
| `app/Support/TransparentClickTracker.php` | Ambiguous redirect rejection; safe `joinLandingVisit`; registry constants |
| `app/Support/GoogleAdsClickRedirect.php` | `finalUrlSuffix()` helper |
| `app/Http/Controllers/TrackingController.php` | Gate `visits` insert behind `create_browser_visit_on_server_click` |
| `app/Providers/AppServiceProvider.php` | `RateLimiter::for('click-tracker')` |
| `config/click-tracker.php` | URL, suffix, rate limit, browser-visit flag |
| `routes/web.php` | `throttle:click-tracker`; session/CSRF exclusions **only** on `/click` + `/docs/click-tracker` |
| `.env.example` | Document new env keys |

## UI / docs

| File | Change |
|------|--------|
| `resources/views/docs/transparent-click-tracker.blade.php` | Full disclosure + parallel tracking notes |
| `resources/views/domains/setup.blade.php` | Template + optional Final URL suffix |
| `resources/views/paid-marketing/dashboard.blade.php` | Correct tracking template + suffix |
| `resources/views/integrations.blade.php` | Modal proposed template/suffix |

## Tests / evidence

| File | Change |
|------|--------|
| `tests/Unit/TransparentClickTrackerTest.php` | Expanded |
| `tests/Unit/GoogleAdsClickRedirectTest.php` | Expanded |
| `tests/Feature/TransparentClickTrackerHttpTest.php` | Expanded |
| `tests/Feature/ClickTrackerIsolationTest.php` | **New** |
| `docs/google-click-tracker-certification/*` | Evidence pack |

## Explicitly unchanged (spot-checked)

- Fraud / tag ingest paths (`/t/collect`, `/ingest/visit`, `/tag/*`)
- Auth / 2FA / onboarding / protection middleware on all other routes
- PaidMarketingVisit / PaidMarketingClick creation on eligible `/click` (still present)
- No DB migrations
