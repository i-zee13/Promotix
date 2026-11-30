# HTTP verification guide (production — authorize first)

Full deploy + post-deploy command list: see `DEPLOYMENT_AND_POSTDEPLOY.md`.

Use GET and **do not follow** redirects for first-hop checks (`--max-redirs 0`).

## RED-01 valid

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  --get --data-urlencode 'redirect=https://clickronix.com/?utm_source=qa&a=1&a=2' \
  'https://app.clickronix.com/click'
```

Expect: HTTP 302 · Location starts with declared URL · only added `cxtrk` · fragment/query preserved.

## RED-02 missing

```bash
curl -sS -D - -o /dev/null --max-redirs 0 'https://app.clickronix.com/click'
```

Expect: HTTP 400.

## RED-04 conflict

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  --get --data-urlencode 'redirect=https://clickronix.com/' \
  --data-urlencode 'final_url=https://example.org/' \
  'https://app.clickronix.com/click'
```

Expect: HTTP 400.

## RED-03 duplicate redirect

```bash
curl -sS -D - -o /dev/null --max-redirs 0 \
  'https://app.clickronix.com/click?redirect=https%3A%2F%2Fclickronix.com%2F&redirect=https%3A%2F%2Fclickronix.com%2F'
```

Expect: HTTP 400.

## Record for each run

UTC time · environment · deployed revision · test ID · sanitized request · status · Location · pass/fail.

**Production status in this handoff:** NOT VERIFIED (no authorized production curl executed from this session).
