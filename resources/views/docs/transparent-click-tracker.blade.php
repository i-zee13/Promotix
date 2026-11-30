<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Clickronix Transparent Click Tracker</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; max-width: 880px; margin: 2rem auto; padding: 0 1rem; color: #111; line-height: 1.5; }
        h1, h2 { line-height: 1.25; }
        code, pre { background: #f4f4f5; border-radius: 6px; }
        code { padding: 0.1rem 0.35rem; font-size: 0.92em; }
        pre { padding: 0.85rem 1rem; overflow-x: auto; }
        ul { padding-left: 1.25rem; }
        .note { color: #52525b; font-size: 0.95rem; }
        table { border-collapse: collapse; width: 100%; margin: 0.75rem 0 1.25rem; font-size: 0.95rem; }
        th, td { border: 1px solid #e4e4e7; padding: 0.45rem 0.6rem; text-align: left; vertical-align: top; }
        th { background: #fafafa; }
    </style>
</head>
<body>
    <h1>Clickronix Transparent Click Tracker</h1>
    <p class="note">
        Organization: <strong>Clickronix LLC</strong> · Contact: <a href="mailto:support@clickronix.com">support@clickronix.com</a><br>
        Certification host: <code>app.clickronix.com</code> · Public method: <code>GET</code> · Endpoint: <code>https://app.clickronix.com/click</code>
    </p>
    <p class="note">Public tracker documentation. Landing-page fraud detection and analytics are separate product features and are not claimed as Google click-tracker certification.</p>

    <h2>Tracking template</h2>
    <p class="note">Copy the template below as plain text into Google Ads. Do not treat unresolved <code>{lpurl}</code> as a browser link.</p>
    <pre>{{ $template }}</pre>
    <p>Place this value in the Google Ads <strong>Tracking template</strong> field. Transparency parameter: <code>redirect</code>. Only the visible <code>redirect</code> parameter selects the immediate next-hop destination. Alias-only templates (<code>final_url</code> / <code>url</code> / <code>lpurl</code> without <code>redirect</code>) are rejected.</p>
    <h3>Working encoded example</h3>
    <pre>https://app.clickronix.com/click?redirect=https%3A%2F%2Fclickronix.com%2F</pre>
    <p class="note">This example uses an encoded HTTPS destination for manual testing. It is not the Ads tracking template.</p>

    <h2>Flow</h2>
    <p>Google Ads tracking template → <code>{{ $trackerHost }}/click</code> → server-side HTTP 302 to the declared landing URL → optional Clickronix JavaScript tag on the landing page.</p>
    <p>Under Google Ads <strong>parallel tracking</strong>, Google may send the visitor directly to the Final URL while executing this tracker in the background. That is expected. Correlation between a tracker event and a browser visit depends on available reliable identifiers and verified domain ownership; missing identifiers leave events unjoined. Not every Google Ads click is guaranteed to join to a browser session.</p>

    <h2>Parameter disclosure</h2>
    <table>
        <thead>
            <tr><th>Parameter</th><th>Role</th></tr>
        </thead>
        <tbody>
            <tr><td><code>redirect</code></td><td>Authoritative next-hop destination (transparency parameter). Not independently appended by Clickronix.</td></tr>
            <tr><td><code>cxtrk</code></td><td>Clickronix-generated audit/correlation id (<code>CXTRK_</code>…). Conditionally appended to the destination only when generated and not already present (including case/encoded key variants).</td></tr>
            <tr><td><code>cx_account</code>, <code>cx_campaign</code>, <code>cx_adgroup</code>, <code>cx_creative</code>, <code>cx_keyword</code>, <code>cx_device</code>, <code>cx_network</code>, <code>cx_matchtype</code>, <code>cx_placement</code></td><td>Optional tracker-side registry metadata for server logging. Not independently appended to the destination.</td></tr>
        </tbody>
    </table>

    <h2>Legacy metadata aliases (tracker-side)</h2>
    <p>Mapped into the registry when the <code>cx_*</code> key is absent: <code>campaign_id</code>, <code>campaignid</code>, <code>gad_campaignid</code>, <code>adgroup_id</code>, <code>adgroupid</code>, <code>creative</code>, <code>keyword</code>, <code>device</code>, <code>network</code>, <code>matchtype</code>, <code>placement</code>.</p>

    <h2>Destination compatibility aliases</h2>
    <p><code>final_url</code>, <code>url</code>, <code>lpurl</code> may appear only when they match the authoritative <code>redirect</code> value. Conflicting, duplicated, array-style, or alias-only destinations are rejected (HTTP 400).</p>

    <h2>Preserved destination parameters</h2>
    <p>Existing advertiser-owned or Google-owned query values already on the declared destination (for example <code>gclid</code>, <code>gbraid</code>, <code>wbraid</code>, UTM parameters, fragments, duplicate keys, and encoding) are preserved. Outer request campaign metadata is not independently injected onto the landing URL.</p>

    <h2>What this endpoint does not do</h2>
    <ul>
        <li>No fingerprint / bot scoring on <code>/click</code> (those run on the landing tag only).</li>
        <li>Valid HTTPS destinations receive a server-side 302. Invalid, missing, unsafe, or ambiguous destinations receive 400. Rate limits may return 429.</li>
        <li>Google Ads API account linking is not click-tracker certification approval.</li>
        <li>No Google-certified badge or approval claim is displayed while certification is pending.</li>
    </ul>

    <p class="note">Support: <a href="mailto:support@clickronix.com">support@clickronix.com</a></p>
</body>
</html>
