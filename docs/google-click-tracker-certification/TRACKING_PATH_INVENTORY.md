# Tracking path inventory

## Google Ads certification path (supported)

| Path | Generator | Status |
|------|-----------|--------|
| `GET /click?redirect={lpurl}` | `GoogleAdsClickRedirect::trackingTemplateUrl()` | **Canonical** |
| Public docs | `GET /docs/click-tracker` | Reviewer-accessible, no auth |
| Domain setup copy | `resources/views/domains/setup.blade.php` | Uses `trackingTemplateUrl()` |
| Paid Advertising dashboard copy | `resources/views/paid-marketing/dashboard.blade.php` | Corrected to `trackingTemplateUrl()` |
| Integrations template modal | `resources/views/integrations.blade.php` | Corrected proposed template |

## Related non-certification paths (unchanged)

| Path | Purpose |
|------|---------|
| `POST/GET /t/collect`, `/ingest/visit` | Landing-page JS tag ingest |
| `/tag/{domainKey}.js` | Tag script |
| `/ip-check` | IP filter |

## External verification required

Live Google Ads campaign/ad-group/ad tracking templates in customer accounts are **NOT VERIFIED** from this repository. Confirm they use `https://app.clickronix.com/click?redirect={lpurl}` before submission.
