# Parameter disclosure

## Transparency

| Parameter | Role |
|-----------|------|
| `redirect` | Authoritative next-hop destination |

## Destination addition (Clickronix-generated)

| Parameter | Role |
|-----------|------|
| `cxtrk` | Conditionally appended correlation id (`CXTRK_` + 16 hex). Not taken from untrusted request as generated id. |

## Tracker-side registry (not appended to destination)

`cx_account`, `cx_campaign`, `cx_adgroup`, `cx_creative`, `cx_keyword`, `cx_device`, `cx_network`, `cx_matchtype`, `cx_placement`

## Legacy metadata aliases → registry

| Registry | Aliases |
|----------|---------|
| `cx_campaign` | `campaign_id`, `campaignid`, `gad_campaignid` |
| `cx_adgroup` | `adgroup_id`, `adgroupid` |
| `cx_creative` | `creative` |
| `cx_keyword` | `keyword` |
| `cx_device` | `device` |
| `cx_network` | `network` |
| `cx_matchtype` | `matchtype` |
| `cx_placement` | `placement` |

## Destination compatibility aliases

`final_url`, `url`, `lpurl` — only accepted when they match `redirect`. Alias-only / conflict / duplicate → reject.

## Forward allowlist

`FORWARD_QUERY_KEYS = ['cxtrk']`
