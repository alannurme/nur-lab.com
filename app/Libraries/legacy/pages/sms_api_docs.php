<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/sms_manager.php';

$conn = sms_pdo();
sms_ensure_tables($conn);

$page_title   = 'SMS API Docs';
$current_page = 'sms_api_docs.php';

$packages = [];
try {
    $packages = $conn->query("SELECT * FROM sms_packages WHERE status = 'active' ORDER BY display_order ASC, id ASC")->fetchAll();
} catch (Throwable $e) {
    $packages = [];
}

$baseUrl = rtrim(SITE_URL, '/') . '/api/sms';

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">SMS Manager // Documentation</p>
            <h1>SMS API Docs</h1>
            <p>REST API for sending SMS through your NUR LAB SMS Manager account using an API key.</p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_clients.php" class="sms-btn"><i class="fas fa-key"></i> API Clients</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_manager.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Overview</a>
        </div>
    </div>

    <div class="sms-card">
        <div class="sms-doc-section">
            <h2><i class="fas fa-link"></i> Base URL</h2>
            <div class="sms-key-box">
                <span class="sms-key" id="smsBaseUrl"><?php echo sms_h($baseUrl); ?></span>
                <button type="button" class="sms-btn sm" data-copy="<?php echo sms_h($baseUrl); ?>"><i class="fas fa-copy"></i> Copy</button>
            </div>
            <p style="margin-top: 0.75rem;">All endpoints accept and return JSON. Requests must be sent with <span class="sms-code">Content-Type: application/json</span>.</p>
        </div>

        <div class="sms-doc-section">
            <h2><i class="fas fa-key"></i> Authentication</h2>
            <p>Create an API client in <a href="<?php echo ADMIN_URL; ?>/pages/sms_clients.php" style="color: var(--primary-light);">SMS API Clients</a> to get an API key. Send the key with every request using either header:</p>
            <pre class="sms-pre">X-API-Key: sms_your_api_key_here</pre>
            <pre class="sms-pre" style="margin-top: 0.6rem;">Authorization: Bearer sms_your_api_key_here</pre>
            <p style="margin-top: 0.75rem;">Each successful SMS deducts credits from the client's balance: <strong>1 credit per SMS part</strong> (GSM-7: 160 chars = 1 part, then 153 chars per part; Unicode: 70 chars = 1 part, then 67 chars per part). Credits added from a package expire at the end of the package's validity period and are reset to zero when it ends.</p>
        </div>

        <div class="sms-doc-section">
            <h2><i class="fas fa-list-check"></i> Endpoints</h2>

            <div class="sms-endpoint">
                <span class="sms-method post">POST</span>
                <code>/api/sms/send</code>
                <span class="sms-sub">Send a single SMS</span>
            </div>
            <p><strong>Request body</strong></p>
            <pre class="sms-pre">{
  "to": "+8801712345678",
  "message": "Hello from NUR LAB!",
  "sender_id": "NURLAB"
}</pre>
            <p style="margin-top: 0.6rem;"><span class="sms-code">to</span> and <span class="sms-code">message</span> are required. <span class="sms-code">sender_id</span> is optional (gateway default is used if omitted).</p>
            <p><strong>Success response (200)</strong></p>
            <pre class="sms-pre">{
  "success": true,
  "message": "SMS sent successfully.",
  "data": {
    "log_id": 123,
    "recipient": "+8801712345678",
    "status": "sent",
    "parts": 1,
    "credits_remaining": 999
  }
}</pre>

            <div class="sms-endpoint" style="margin-top: 1.25rem;">
                <span class="sms-method post">POST</span>
                <code>/api/sms/send-bulk</code>
                <span class="sms-sub">Send to multiple recipients (up to 500 per request)</span>
            </div>
            <p><strong>Request body</strong> — either a <span class="sms-code">messages</span> array or <span class="sms-code">recipients</span> array with a shared <span class="sms-code">message</span>:</p>
            <pre class="sms-pre">{
  "messages": [
    { "to": "+8801712345678", "message": "Order #1001 confirmed." },
    { "to": "+8801812345678", "message": "Order #1002 confirmed.", "sender_id": "NURLAB" }
  ]
}</pre>
            <pre class="sms-pre" style="margin-top: 0.6rem;">{
  "recipients": ["+8801712345678", "+8801812345678"],
  "message": "Flash sale today only!",
  "sender_id": "NURLAB"
}</pre>
            <p><strong>Success response (200)</strong></p>
            <pre class="sms-pre">{
  "success": true,
  "message": "Bulk request processed.",
  "data": {
    "total": 2,
    "sent": 2,
    "failed": 0,
    "credits_remaining": 997,
    "results": [
      { "to": "+8801712345678", "success": true, "log_id": 124, "status": "sent", "parts": 1 },
      { "to": "+8801812345678", "success": true, "log_id": 125, "status": "sent", "parts": 1 }
    ]
  }
}</pre>

            <div class="sms-endpoint" style="margin-top: 1.25rem;">
                <span class="sms-method get">GET</span>
                <code>/api/sms/balance</code>
                <span class="sms-sub">Check remaining SMS credits</span>
            </div>
            <pre class="sms-pre">{
  "success": true,
  "data": {
    "client": "ABC Traders",
    "sms_credits": 997,
    "status": "active"
  }
}</pre>

            <div class="sms-endpoint" style="margin-top: 1.25rem;">
                <span class="sms-method get">GET</span>
                <code>/api/sms/packages</code>
                <span class="sms-sub">List available SMS packages</span>
            </div>
            <pre class="sms-pre">{
  "success": true,
  "data": [
    {
      "id": 1,
      "name": "Starter 1000 SMS",
      "slug": "starter-1000-sms",
      "sms_count": 1000,
      "price": 500.00,
      "currency": "BDT",
      "description": "Best for small businesses"
    }
  ]
}</pre>

            <div class="sms-endpoint" style="margin-top: 1.25rem;">
                <span class="sms-method get">GET</span>
                <code>/api/sms/status/{log_id}</code>
                <span class="sms-sub">Get delivery status of a sent SMS</span>
            </div>
            <pre class="sms-pre">{
  "success": true,
  "data": {
    "id": 123,
    "recipient": "+8801712345678",
    "sender_id": "NURLAB",
    "message": "Hello from NUR LAB!",
    "sms_parts": 1,
    "status": "sent",
    "error": null,
    "created_at": "2026-12-20 16:30:00",
    "sent_at": "2026-12-20 16:30:01"
  }
}</pre>

            <div class="sms-endpoint" style="margin-top: 1.25rem;">
                <span class="sms-method get">GET</span>
                <code>/api/sms/logs?limit=50&amp;status=sent</code>
                <span class="sms-sub">List your recent SMS logs (max 200)</span>
            </div>
            <pre class="sms-pre">{
  "success": true,
  "data": {
    "total": 2,
    "limit": 50,
    "items": [
      { "id": 125, "recipient": "+8801812345678", "status": "sent", "sms_parts": 1, "created_at": "2026-12-20 16:31:00" }
    ]
  }
}</pre>
        </div>

        <div class="sms-doc-section">
            <h2><i class="fas fa-triangle-exclamation"></i> Error Responses</h2>
            <p>Errors return a non-2xx HTTP status and a JSON body with <span class="sms-code">success: false</span> and <span class="sms-code">message</span>:</p>
            <pre class="sms-pre">{
  "success": false,
  "message": "Insufficient SMS credits."
}</pre>
            <div class="sms-table-wrap" style="margin-top: 0.75rem;">
                <table class="sms-table">
                    <thead>
                        <tr><th>HTTP</th><th>Meaning</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>400</td><td>Invalid request — missing/invalid <span class="sms-code">to</span>, <span class="sms-code">message</span>, or malformed JSON.</td></tr>
                        <tr><td>401</td><td>Missing or invalid API key, or client is inactive.</td></tr>
                        <tr><td>402</td><td>Insufficient SMS credits.</td></tr>
                        <tr><td>405</td><td>Method not allowed (use GET/POST as documented).</td></tr>
                        <tr><td>502</td><td>Upstream gateway failed to send the SMS.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="sms-doc-section">
            <h2><i class="fas fa-code"></i> Code Examples</h2>
            <div class="sms-tabs">
                <button type="button" class="sms-tab active" data-tab="curl">cURL</button>
                <button type="button" class="sms-tab" data-tab="php">PHP</button>
                <button type="button" class="sms-tab" data-tab="js">JavaScript</button>
                <button type="button" class="sms-tab" data-tab="python">Python</button>
            </div>

            <div class="sms-tab-panel active" id="smsTab-curl">
<pre class="sms-pre">curl -X POST "<?php echo sms_h($baseUrl); ?>/send" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: sms_your_api_key_here" \
  -d '{
    "to": "+8801712345678",
    "message": "Hello from NUR LAB!",
    "sender_id": "NURLAB"
  }'</pre>
            </div>

            <div class="sms-tab-panel" id="smsTab-php">
<pre class="sms-pre">&lt;?php
$ch = curl_init('<?php echo sms_h($baseUrl); ?>/send');
curl_setopt_array($ch, [
    CURLOPT_POST           =&gt; true,
    CURLOPT_RETURNTRANSFER =&gt; true,
    CURLOPT_HTTPHEADER     =&gt; [
        'Content-Type: application/json',
        'X-API-Key: sms_your_api_key_here',
    ],
    CURLOPT_POSTFIELDS =&gt; json_encode([
        'to'        =&gt; '+8801712345678',
        'message'   =&gt; 'Hello from NUR LAB!',
        'sender_id' =&gt; 'NURLAB',
    ]),
]);
$response = curl_exec($ch);
curl_close($ch);
$data = json_decode($response, true);
print_r($data);</pre>
            </div>

            <div class="sms-tab-panel" id="smsTab-js">
<pre class="sms-pre">const res = await fetch('<?php echo sms_h($baseUrl); ?>/send', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-API-Key': 'sms_your_api_key_here'
  },
  body: JSON.stringify({
    to: '+8801712345678',
    message: 'Hello from NUR LAB!',
    sender_id: 'NURLAB'
  })
});
const data = await res.json();
console.log(data);</pre>
            </div>

            <div class="sms-tab-panel" id="smsTab-python">
<pre class="sms-pre">import requests

res = requests.post(
    '<?php echo sms_h($baseUrl); ?>/send',
    headers={'X-API-Key': 'sms_your_api_key_here'},
    json={
        'to': '+8801712345678',
        'message': 'Hello from NUR LAB!',
        'sender_id': 'NURLAB',
    },
    timeout=30,
)
print(res.json())</pre>
            </div>
        </div>

        <div class="sms-doc-section">
            <h2><i class="fas fa-box-open"></i> Available Packages</h2>
            <?php if (empty($packages)): ?>
                <p>No active SMS packages yet. <a href="<?php echo ADMIN_URL; ?>/pages/sms_packages.php" style="color: var(--primary-light);">Create a package</a>.</p>
            <?php else: ?>
                <div class="sms-table-wrap">
                    <table class="sms-table">
                        <thead>
                            <tr><th>ID</th><th>Package</th><th>SMS Count</th><th>Price</th><th>Per SMS</th><th>Validity</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($packages as $p): ?>
                                <?php $per = (int) $p['sms_count'] > 0 ? ((float) $p['price'] / (int) $p['sms_count']) : 0; ?>
                                <tr>
                                    <td class="sms-sub">#<?php echo (int) $p['id']; ?></td>
                                    <td>
                                        <div class="sms-strong"><?php echo sms_h($p['name']); ?></div>
                                        <?php if (! empty($p['description'])): ?><div class="sms-sub"><?php echo sms_h($p['description']); ?></div><?php endif; ?>
                                    </td>
                                    <td class="sms-strong"><?php echo number_format((int) $p['sms_count']); ?></td>
                                    <td class="sms-strong"><?php echo sms_h($p['currency']); ?> <?php echo number_format((float) $p['price'], 2); ?></td>
                                    <td class="sms-sub"><?php echo sms_h($p['currency']); ?> <?php echo number_format($per, 4); ?></td>
                                    <td class="sms-sub"><?php echo sms_h(sms_format_validity((int) ($p['validity_days'] ?? 0))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>
</div>

<div class="sms-toast-inline" id="smsToast"></div>

<script>
(function () {
    var toast = document.getElementById('smsToast');
    function showToast(msg, ok) {
        if (!toast) return;
        toast.textContent = msg;
        toast.className = 'sms-toast-inline ' + (ok ? 'ok' : 'err');
        toast.style.display = 'flex';
        setTimeout(function () { toast.style.display = 'none'; }, 2200);
    }
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-copy') || '';
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val).then(function () { showToast('Copied.', true); }, function () { fallback(val); });
            } else {
                fallback(val);
            }
        });
    });
    function fallback(val) {
        var ta = document.createElement('textarea');
        ta.value = val;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        try { document.execCommand('copy'); showToast('Copied.', true); } catch (e) { showToast('Copy failed.', false); }
        document.body.removeChild(ta);
    }

    document.querySelectorAll('.sms-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            var name = tab.getAttribute('data-tab');
            document.querySelectorAll('.sms-tab').forEach(function (t) { t.classList.remove('active'); });
            document.querySelectorAll('.sms-tab-panel').forEach(function (p) { p.classList.remove('active'); });
            tab.classList.add('active');
            var panel = document.getElementById('smsTab-' + name);
            if (panel) panel.classList.add('active');
        });
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
