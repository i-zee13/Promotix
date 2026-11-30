# Test results

## Certification suite (2026-11-30)

**Environment:** local PHP 8.5.8 · Laravel 11.48.0 · PHPUnit 11.5.55  
**Result:** **PASS — 41 tests, 92 assertions**

```text
OK (41 tests, 92 assertions)
```

### Mapping

| Requirement area | Coverage |
|------------------|----------|
| P0 redirect parse / duplicates / aliases | `TransparentClickTrackerTest`, HTTP feature |
| P0 302 / 400 / no foreign inject | `TransparentClickTrackerHttpTest` |
| P0 preserve UTM / dupes / fragment / nested / encoded cxtrk | `GoogleAdsClickRedirectTest` |
| P0.4 / P1.2 config defaults | `test_production_defaults_keep_browser_visit_creation_off` |
| P0.5 docs disclosure | HTTP docs tests |
| P1.1 cross-tenant / null-domain / duplicates / invalid visit | `ClickTrackerIsolationTest` |
| P1.1 conflicting IDs / idempotent repeat / concurrent steal | `ClickTrackerIsolationTest` (added in pre-release) |

## Broader application suite (same host)

```text
Tests: 317, Assertions: 787, Errors: 43, Failures: 2
```

- **43 errors:** MySQL connection refused (`RefreshDatabase` / DB tests) — environment blocker, not tracker regression.
- **2 failures:** `SessionBehaviorTimelineTest`, `ExampleTest` — files untouched by this change.

Re-run full suite on CI or a host with MySQL before calling G7 PASS.
