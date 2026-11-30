<?php

return [

    /*
    | Dedicated Google Ads tracking-template host (Transparent Click Tracker).
    | DNS for this host should point at the same app. Empty = use APP_URL.
    */
    'url' => rtrim((string) env('CLICK_TRACKER_URL', 'https://app.clickronix.com'), '/'),

    /*
    | Optional Final URL suffix for Google Ads (parameter string, no leading ?).
    | Leave empty unless an integration explicitly requires tracker-side params
    | on the Final URL. Do not put {lpurl} or fake GCLIDs here.
    */
    'final_url_suffix' => (string) env('CLICK_TRACKER_FINAL_URL_SUFFIX', ''),

    /*
    | Rate limit for GET /click (requests per minute per IP).
    | Higher than generic API throttles to absorb parallel-tracking bursts.
    */
    'rate_limit_per_minute' => (int) env('CLICK_TRACKER_RATE_LIMIT_PER_MINUTE', 600),

    /*
    | When false (default), /click server capture must not insert a visits row.
    | Parallel tracking background hits are tracker events, not browser sessions.
    | PaidMarketingVisit / PaidMarketingClick capture remains separate.
    */
    'create_browser_visit_on_server_click' => filter_var(
        env('CLICK_TRACKER_CREATE_BROWSER_VISIT', false),
        FILTER_VALIDATE_BOOLEAN
    ),

];
