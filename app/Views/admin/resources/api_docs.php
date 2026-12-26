<?php
/**
 * Admin - Resource License API Docs.
 *
 * @var string $baseUrl
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$baseUrl = rtrim((string) ($baseUrl ?? site_url('api/license')), '/');
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // Developer API</p>
            <h1>License Verification API</h1>
            <p class="ao-subtitle">Buyers activate and verify their resource license keys from their own project using these endpoints.</p>
        </div>
        <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> All Resources</a>
    </div>

    <div class="ao-card">
        <div class="ao-card-head">
            <h2><i class="fas fa-link" style="color:#6366f1;"></i> Base URL</h2>
        </div>
        <div style="padding: 0 20px 20px;">
            <div class="ao-brief" style="font-family:monospace;"><?= $h($baseUrl) ?></div>
            <p class="ao-muted" style="margin-top:10px; font-size:0.82rem; line-height:1.7;">
                All endpoints accept <strong>GET</strong> or <strong>POST</strong> (JSON body or form data) and return JSON.
                No separate API key is required — the buyer's <code>license_key</code> authenticates the request.
                Requests are rate limited to 120 requests per minute per IP.
            </p>
        </div>
    </div>

    <div class="ao-card" style="margin-top:20px;">
        <div class="ao-card-head">
            <h2><i class="fas fa-plug" style="color:#10b981;"></i> Endpoints</h2>
        </div>
        <div class="ao-table-wrap">
            <table class="ao-table" style="min-width:760px;">
                <thead>
                    <tr>
                        <th>Method</th>
                        <th>Endpoint</th>
                        <th>Purpose</th>
                        <th>Required Parameters</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="ao-badge confirmed">GET / POST</span></td>
                        <td style="font-family:monospace;"><?= $h($baseUrl) ?>/verify</td>
                        <td>Verify a license key (optionally bind a domain).</td>
                        <td style="font-family:monospace;">license_key</td>
                    </tr>
                    <tr>
                        <td><span class="ao-badge confirmed">GET / POST</span></td>
                        <td style="font-family:monospace;"><?= $h($baseUrl) ?>/activate</td>
                        <td>Activate the license on a domain (respects max activations).</td>
                        <td style="font-family:monospace;">license_key, domain</td>
                    </tr>
                    <tr>
                        <td><span class="ao-badge confirmed">GET / POST</span></td>
                        <td style="font-family:monospace;"><?= $h($baseUrl) ?>/deactivate</td>
                        <td>Remove a domain activation from the license.</td>
                        <td style="font-family:monospace;">license_key, domain</td>
                    </tr>
                    <tr>
                        <td><span class="ao-badge confirmed">GET / POST</span></td>
                        <td style="font-family:monospace;"><?= $h($baseUrl) ?>/status</td>
                        <td>Read-only license status, expiry and active domains.</td>
                        <td style="font-family:monospace;">license_key</td>
                    </tr>
                    <tr>
                        <td><span class="ao-badge confirmed">GET / POST</span></td>
                        <td style="font-family:monospace;"><?= $h($baseUrl) ?>/update</td>
                        <td>Verify license and return the latest version, changelog and download URL for auto-updates.</td>
                        <td style="font-family:monospace;">license_key</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="ao-card" style="margin-top:20px;">
        <div class="ao-card-head">
            <h2><i class="fas fa-list-check" style="color:#38bdf8;"></i> Parameters</h2>
        </div>
        <div style="padding: 0 20px 20px;">
            <div class="ao-table-wrap">
                <table class="ao-table" style="min-width:680px;">
                    <thead>
                        <tr><th>Parameter</th><th>Type</th><th>Description</th></tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="font-family:monospace;">license_key</td>
                            <td>string (required)</td>
                            <td>The license key shown in the buyer's panel after purchase (alias: <code>license</code> or <code>key</code>).</td>
                        </tr>
                        <tr>
                            <td style="font-family:monospace;">domain</td>
                            <td>string</td>
                            <td>Buyer's project domain, e.g. <code>example.com</code>. Required for <code>activate</code> and <code>deactivate</code>. Optional for <code>verify</code> and <code>status</code> (if supplied to <code>verify</code>, it is bound like an activation).</td>
                        </tr>
                        <tr>
                            <td style="font-family:monospace;">resource</td>
                            <td>string (optional)</td>
                            <td>Resource slug or ID. If supplied, the API confirms the license belongs to that resource (alias: <code>product</code> or <code>slug</code>).</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="ao-card" style="margin-top:20px;">
        <div class="ao-card-head">
            <h2><i class="fas fa-terminal" style="color:#f59e0b;"></i> Examples</h2>
        </div>
        <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
            <div>
                <h3 style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ao-muted); margin-bottom:6px;">cURL — Activate</h3>
                <pre class="ao-brief" style="font-family:monospace; font-size:0.78rem; overflow-x:auto; white-space:pre;">curl -X POST "<?= $h($baseUrl) ?>/activate" \
  -H "Content-Type: application/json" \
  -d '{"license_key":"RLAB-XXXX-XXXX-XXXX-XXXX","domain":"example.com","resource":"my-resource-slug"}'</pre>
            </div>
            <div>
                <h3 style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ao-muted); margin-bottom:6px;">PHP — Verify</h3>
                <pre class="ao-brief" style="font-family:monospace; font-size:0.78rem; overflow-x:auto; white-space:pre;">$ch = curl_init('<?= $h($baseUrl) ?>/verify');
curl_setopt_array($ch, [
    CURLOPT_POST           =&gt; true,
    CURLOPT_RETURNTRANSFER =&gt; true,
    CURLOPT_HTTPHEADER     =&gt; ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     =&gt; json_encode([
        'license_key' =&gt; 'RLAB-XXXX-XXXX-XXXX-XXXX',
        'domain'      =&gt; $_SERVER['HTTP_HOST'] ?? 'example.com',
    ]),
]);
$result = json_decode(curl_exec($ch), true);
if (!empty($result['valid'])) {
    // License is valid — run your application.
}</pre>
            </div>
            <div>
                <h3 style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ao-muted); margin-bottom:6px;">Successful Response</h3>
                <pre class="ao-brief" style="font-family:monospace; font-size:0.78rem; overflow-x:auto; white-space:pre;">{
  "ok": true,
  "success": true,
  "valid": true,
  "code": "activated",
  "message": "License activated successfully.",
  "action": "activate",
  "resource": {
    "id": 1,
    "title": "Premium Dashboard UI Kit",
    "slug": "premium-dashboard-ui-kit",
    "version": "1.0.0"
  },
  "license": {
    "license_key": "RLAB-XXXX-XXXX-XXXX-XXXX",
    "status": "active",
    "client_name": "Buyer Name",
    "client_email": "buyer@example.com",
    "expires_at": "2027-12-19 12:00:00",
    "max_activations": 1,
    "activations_used": 1,
    "active_domains": ["example.com"],
    "allowed_domain": ""
  }
}</pre>
            </div>
            <div>
                <h3 style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ao-muted); margin-bottom:6px;">cURL — Check for Update</h3>
                <pre class="ao-brief" style="font-family:monospace; font-size:0.78rem; overflow-x:auto; white-space:pre;">curl -X POST "<?= $h($baseUrl) ?>/update" \
  -H "Content-Type: application/json" \
  -d '{"license_key":"RLAB-XXXX-XXXX-XXXX-XXXX","domain":"example.com","resource":"shopcart"}'</pre>
            </div>
            <div>
                <h3 style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ao-muted); margin-bottom:6px;">Update Response</h3>
                <pre class="ao-brief" style="font-family:monospace; font-size:0.78rem; overflow-x:auto; white-space:pre;">{
  "ok": true,
  "success": true,
  "valid": true,
  "code": "update_checked",
  "action": "update",
  "latest_version": "1.1.0",
  "version": "1.1.0",
  "download_url": "https://nur-lab.com/uploads/resources/shopcart-1.1.0.zip",
  "changelog": "Bug fixes and performance improvements.",
  "released_at": "2026-12-26 12:00:00",
  "resource": { "id": 1, "title": "ShopCart", "slug": "shopcart", "version": "1.1.0" },
  "license": { "license_key": "RLAB-XXXX-XXXX-XXXX-XXXX", "status": "active" }
}</pre>
            </div>
            <div>
                <h3 style="font-size:0.78rem; text-transform:uppercase; letter-spacing:0.06em; color:var(--ao-muted); margin-bottom:6px;">Error Response</h3>
                <pre class="ao-brief" style="font-family:monospace; font-size:0.78rem; overflow-x:auto; white-space:pre;">{
  "ok": false,
  "success": false,
  "valid": false,
  "code": "invalid_license",
  "message": "License key is invalid.",
  "action": "verify"
}</pre>
                <p class="ao-muted" style="font-size:0.78rem; margin-top:8px; line-height:1.7;">
                    Error codes: <code>missing_license_key</code>, <code>invalid_license</code>, <code>expired</code>, <code>suspended</code>, <code>revoked</code>,
                    <code>domain_mismatch</code>, <code>limit_reached</code>, <code>missing_domain</code>, <code>resource_inactive</code>, <code>resource_mismatch</code>, <code>invalid_action</code>.
                </p>
            </div>
        </div>
    </div>
</div>
