# Known limitations

1. **Production HTTP evidence** — not captured in this session (authorization required).
2. **Live Google Ads templates** — customer account configurations not readable from the repo.
3. **Parallel tracking E2E** — isolation/unit covered; not verified with live Ads parallel traffic.
4. **PaidMarketingVisit/Click** — still written from eligible `/click` server capture; only `visits` insert is gated off by default.
5. **Rate limit** — default 600/min/IP is an engineering assumption without production traffic telemetry; abuse protection retained via named limiter (not removed).
6. **Final URL suffix** — empty by default; do not invent fake GCLIDs.
7. **Google certification approval** — remains pending until Google grants it.
8. **Local broader PHPUnit** — MySQL unavailable → RefreshDatabase errors; re-run on CI/staging.
9. **True DB-level concurrency locks** — concurrent-style tests serialize two joins; production relies on `whereNull('landing_visit_id')` conditional updates (no row lock migration added).
10. **Config cache** — stale `bootstrap/cache/config.php` can force DB cache/session locally; clear before verification.
