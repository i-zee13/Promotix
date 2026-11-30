# Known limitations

1. **Live Google Ads tracking templates** — account/campaign UI settings **NOT VERIFIED** from this package (manual check required).
2. **Production log / 429 / WAF scan** — **NOT VERIFIED** without SSH from the verification agent; curl scope showed none.
3. **Full MySQL PHPUnit suite** — **OUTSTANDING** on isolated CI/MySQL; **forbidden** against production DB.
4. **Full redirect-chain follow** — certification evidence uses first-hop `--max-redirs 0`; multi-hop follow not required for transparency proof and was not recorded as a full chain dump.
5. **PaidMarketingVisit/Click** — may still be written from eligible `/click` server capture; browser `visits` insert remains off when `CLICK_TRACKER_CREATE_BROWSER_VISIT=false`.
6. **Rate limit 600/min/IP** — configured and observed in headers; not load-tested.
7. **True DB row-lock concurrency** — isolation tests cover conditional updates; no new DB lock migration.
8. **Google certification approval** — pending Google; do not display a certified badge.
9. **Baseline unrelated test failures** — `SessionBehaviorTimelineTest`, `ExampleTest` fail on `10c22ad` as well; left untouched.
