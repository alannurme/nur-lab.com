<?php
/**
 * User panel - SMS API documentation.
 *
 * @var array      $user
 * @var array|null $smsClient
 * @var array      $packages
 * @var string     $baseUrl
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$apiKey = $smsClient ? trim((string) ($smsClient['api_key'] ?? '')) : '';
$hasKey = $apiKey !== '';
$keySample = $hasKey ? $apiKey : 'sms_your_api_key_here';
$credits = $smsClient ? (int) ($smsClient['sms_credits'] ?? 0) : 0;
$expiresAt = $smsClient && ! empty($smsClient['sms_expires_at']) ? (string) $smsClient['sms_expires_at'] : null;
$expiresTs = $expiresAt ? strtotime($expiresAt) : false;
$expired = $expiresTs && $expiresTs < time();
?>
<div class="up-sms-docs">

    <div class="up-card up-sms-docs-hero">
        <div class="up-sms-docs-hero-top">
            <div>
                <span class="up-sms-docs-pill"><i class="fas fa-book-open"></i> SMS API Documentation</span>
                <h2>Send SMS from your website or application</h2>
                <p>Use the NUR LAB SMS REST API to send single or bulk SMS, check your balance, and track delivery status. All responses are JSON.</p>
            </div>
            <div class="up-sms-docs-hero-actions">
                <a href="<?= $h(site_url('user/sms')) ?>" class="up-btn ghost"><i class="fas fa-arrow-left"></i> Back to SMS</a>
            </div>
        </div>

        <div class="up-sms-docs-meta">
            <div class="up-sms-docs-meta-item">
                <span class="up-sms-docs-meta-label">Base URL</span>
                <div class="up-sms-key">
                    <code id="smsDocsBaseUrl"><?= $h($baseUrl) ?></code>
                    <button type="button" class="up-btn ghost up-sms-docs-copy" data-copy="<?= $h($baseUrl) ?>" title="Copy base URL"><i class="fas fa-copy"></i></button>
                </div>
            </div>
            <div class="up-sms-docs-meta-item">
                <span class="up-sms-docs-meta-label">Your API Key</span>
                <?php if ($hasKey): ?>
                    <div class="up-sms-key">
                        <code id="smsDocsApiKey"><?= $h($apiKey) ?></code>
                        <button type="button" class="up-btn ghost up-sms-docs-copy" data-copy="<?= $h($apiKey) ?>" title="Copy API key"><i class="fas fa-copy"></i></button>
                    </div>
                <?php else: ?>
                    <div class="up-sms-docs-nokey">
                        <i class="fas fa-circle-info"></i>
                        <span>Your API key is generated automatically after your first SMS package purchase. <a href="#smsDocsPackages">View packages</a></span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="up-sms-docs-meta-item up-sms-docs-meta-compact">
                <span class="up-sms-docs-meta-label">Balance</span>
                <strong><?= number_format($credits) ?> SMS</strong>
                <span class="up-sms-docs-meta-sub">
                    <?php if ($expiresTs): ?>
                        <?= $expired ? 'Expired' : 'Valid until' ?> <?= $h(date('d M Y', $expiresTs)) ?>
                    <?php else: ?>
                        No expiry
                    <?php endif; ?>
                </span>
            </div>
        </div>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-bolt" style="color: #fbbf24; margin-right: 8px;"></i> Quick Start</h2>
        </div>
        <ol class="up-sms-docs-steps">
            <li>
                <span class="up-sms-docs-step-num">1</span>
                <div><strong>Get your API key</strong><span>Copy the key from the top of this page (or from the SMS Subscription page). Keep it secret.</span></div>
            </li>
            <li>
                <span class="up-sms-docs-step-num">2</span>
                <div><strong>Make a request</strong><span>Send a <code>POST</code> request to <code><?= $h($baseUrl) ?>/send</code> with <code>Content-Type: application/json</code> and your API key header.</span></div>
            </li>
            <li>
                <span class="up-sms-docs-step-num">3</span>
                <div><strong>Check the response</strong><span>A <code>200</code> response with <code>"success": true</code> means the SMS was accepted by the gateway. Track it later with <code>/status/{log_id}</code>.</span></div>
            </li>
        </ol>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-key" style="color: #38bdf8; margin-right: 8px;"></i> Authentication</h2>
        </div>
        <p class="up-sms-docs-text">Send your API key with every request using either of these headers:</p>
        <pre class="up-sms-pre">X-API-Key: <?= $h($keySample) ?></pre>
        <pre class="up-sms-pre" style="margin-top: 8px;">Authorization: Bearer <?= $h($keySample) ?></pre>
        <p class="up-sms-docs-text" style="margin-top: 12px;">Requests without a valid key return <code>401 Unauthorized</code>. Never expose your API key in client-side code or public repositories.</p>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-coins" style="color: #4ade80; margin-right: 8px;"></i> Credits &amp; Validity</h2>
        </div>
        <ul class="up-sms-docs-list">
            <li><strong>1 credit per SMS part.</strong> GSM-7 messages: 160 characters = 1 part, then 153 characters per extra part. Unicode messages: 70 characters = 1 part, then 67 characters per extra part.</li>
            <li><strong>Credits are deducted only for sent SMS.</strong> Failed gateway attempts do not reduce your balance.</li>
            <li><strong>Package validity:</strong> credits added from a package expire at the end of that package's validity period. When the validity ends, remaining credits are reset to zero.</li>
            <li><strong>Buying again:</strong> purchasing a new package adds its SMS to your existing balance and extends the expiry from the current expiry date.</li>
        </ul>
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-list-check" style="color: #a78bfa; margin-right: 8px;"></i> Endpoints</h2>
        </div>

        <div class="up-sms-docs-endpoint">
            <div class="up-sms-docs-endpoint-head">
                <span class="up-sms-method post">POST</span>
                <code>/send</code>
                <span class="up-sms-docs-endpoint-desc">Send a single SMS</span>
            </div>
            <p class="up-sms-docs-text"><strong>Request body</strong></p>
            <pre class="up-sms-pre">{
  "to": "+8801712345678",
  "message": "Hello from NUR LAB!",
  "sender_id": "NURLAB"
}</pre>
            <p class="up-sms-docs-text"><code>to</code> and <code>message</code> are required. <code>sender_id</code> is optional (the gateway default is used if omitted).</p>
            <p class="up-sms-docs-text"><strong>Success response (200)</strong></p>
            <pre class="up-sms-pre">{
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
        </div>

        <div class="up-sms-docs-endpoint">
            <div class="up-sms-docs-endpoint-head">
                <span class="up-sms-method post">POST</span>
                <code>/send-bulk</code>
                <span class="up-sms-docs-endpoint-desc">Send to multiple recipients (up to 500 per request)</span>
            </div>
            <p class="up-sms-docs-text"><strong>Request body</strong> — either a <code>messages</code> array or a <code>recipients</code> array with a shared <code>message</code>:</p>
            <pre class="up-sms-pre">{
  "messages": [
    { "to": "+8801712345678", "message": "Order #1001 confirmed." },
    { "to": "+8801812345678", "message": "Order #1002 confirmed.", "sender_id": "NURLAB" }
  ]
}</pre>
            <pre class="up-sms-pre" style="margin-top: 8px;">{
  "recipients": ["+8801712345678", "+8801812345678"],
  "message": "Flash sale today only!",
  "sender_id": "NURLAB"
}</pre>
            <p class="up-sms-docs-text"><strong>Success response (200)</strong></p>
            <pre class="up-sms-pre">{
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
        </div>

        <div class="up-sms-docs-endpoint">
            <div class="up-sms-docs-endpoint-head">
                <span class="up-sms-method get">GET</span>
                <code>/balance</code>
                <span class="up-sms-docs-endpoint-desc">Check remaining SMS credits</span>
            </div>
            <pre class="up-sms-pre">{
  "success": true,
  "data": {
    "client": "Your Name",
    "sms_credits": 997,
    "status": "active"
  }
}</pre>
        </div>

        <div class="up-sms-docs-endpoint">
            <div class="up-sms-docs-endpoint-head">
                <span class="up-sms-method get">GET</span>
                <code>/packages</code>
                <span class="up-sms-docs-endpoint-desc">List available SMS packages</span>
            </div>
            <pre class="up-sms-pre">{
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
        </div>

        <div class="up-sms-docs-endpoint">
            <div class="up-sms-docs-endpoint-head">
                <span class="up-sms-method get">GET</span>
                <code>/status/{log_id}</code>
                <span class="up-sms-docs-endpoint-desc">Get delivery status of a sent SMS</span>
            </div>
            <pre class="up-sms-pre">{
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
        </div>

        <div class="up-sms-docs-endpoint">
            <div class="up-sms-docs-endpoint-head">
                <span class="up-sms-method get">GET</span>
                <code>/logs?limit=50&amp;status=sent</code>
                <span class="up-sms-docs-endpoint-desc">List your recent SMS logs (max 200)</span>
            </div>
            <pre class="up-sms-pre">{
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
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-code" style="color: #38bdf8; margin-right: 8px;"></i> Code Examples</h2>
        </div>

        <div class="up-sms-tabs" role="tablist">
            <button type="button" class="up-sms-tab active" data-tab="curl" role="tab">cURL</button>
            <button type="button" class="up-sms-tab" data-tab="php" role="tab">PHP</button>
            <button type="button" class="up-sms-tab" data-tab="js" role="tab">JavaScript</button>
            <button type="button" class="up-sms-tab" data-tab="python" role="tab">Python</button>
        </div>

        <div class="up-sms-tab-panel active" id="smsTab-curl">
            <div class="up-sms-pre-wrap">
                <button type="button" class="up-sms-pre-copy up-sms-docs-copy" data-copy-target="smsTab-curl" title="Copy code"><i class="fas fa-copy"></i> Copy</button>
<pre class="up-sms-pre">curl -X POST "<?= $h($baseUrl) ?>/send" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: <?= $h($keySample) ?>" \
  -d '{
    "to": "+8801712345678",
    "message": "Hello from NUR LAB!",
    "sender_id": "NURLAB"
  }'</pre>
            </div>
        </div>

        <div class="up-sms-tab-panel" id="smsTab-php">
            <div class="up-sms-pre-wrap">
                <button type="button" class="up-sms-pre-copy up-sms-docs-copy" data-copy-target="smsTab-php" title="Copy code"><i class="fas fa-copy"></i> Copy</button>
<pre class="up-sms-pre">&lt;?php
$ch = curl_init('<?= $h($baseUrl) ?>/send');
curl_setopt_array($ch, [
    CURLOPT_POST           =&gt; true,
    CURLOPT_RETURNTRANSFER =&gt; true,
    CURLOPT_HTTPHEADER     =&gt; [
        'Content-Type: application/json',
        'X-API-Key: <?= $h($keySample) ?>',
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
        </div>

        <div class="up-sms-tab-panel" id="smsTab-js">
            <div class="up-sms-pre-wrap">
                <button type="button" class="up-sms-pre-copy up-sms-docs-copy" data-copy-target="smsTab-js" title="Copy code"><i class="fas fa-copy"></i> Copy</button>
<pre class="up-sms-pre">const res = await fetch('<?= $h($baseUrl) ?>/send', {
  method: 'POST',
  headers: {
    'Content-Type': 'application/json',
    'X-API-Key': '<?= $h($keySample) ?>'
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
        </div>

        <div class="up-sms-tab-panel" id="smsTab-python">
            <div class="up-sms-pre-wrap">
                <button type="button" class="up-sms-pre-copy up-sms-docs-copy" data-copy-target="smsTab-python" title="Copy code"><i class="fas fa-copy"></i> Copy</button>
<pre class="up-sms-pre">import requests

res = requests.post(
    '<?= $h($baseUrl) ?>/send',
    headers={'X-API-Key': '<?= $h($keySample) ?>'},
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
    </div>

    <div class="up-card">
        <div class="up-card-head">
            <h2><i class="fas fa-triangle-exclamation" style="color: #f87171; margin-right: 8px;"></i> Error Responses</h2>
        </div>
        <p class="up-sms-docs-text">Errors return a non-2xx HTTP status and a JSON body with <code>success: false</code> and <code>message</code>:</p>
        <pre class="up-sms-pre">{
  "success": false,
  "message": "Insufficient SMS credits."
}</pre>
        <div class="up-table-wrap" style="margin-top: 12px;">
            <table class="up-table">
                <thead>
                    <tr><th>HTTP</th><th>Meaning</th></tr>
                </thead>
                <tbody>
                    <tr><td class="up-strong">400</td><td>Invalid request — missing/invalid <code>to</code>, <code>message</code>, or malformed JSON.</td></tr>
                    <tr><td class="up-strong">401</td><td>Missing or invalid API key, or client is inactive.</td></tr>
                    <tr><td class="up-strong">402</td><td>Insufficient SMS credits.</td></tr>
                    <tr><td class="up-strong">405</td><td>Method not allowed (use GET/POST as documented).</td></tr>
                    <tr><td class="up-strong">502</td><td>Upstream gateway failed to send the SMS.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="up-card" id="smsDocsPackages">
        <div class="up-card-head">
            <h2><i class="fas fa-box-open" style="color: #1dbf73; margin-right: 8px;"></i> Available Packages</h2>
            <a href="<?= $h(site_url('user/sms')) ?>">Buy SMS packages <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if (empty($packages)): ?>
            <div class="up-empty">
                <i class="fas fa-box-open"></i>
                No active SMS packages are available right now.
            </div>
        <?php else: ?>
            <div class="up-table-wrap">
                <table class="up-table">
                    <thead>
                        <tr>
                            <th>Package</th>
                            <th>SMS Count</th>
                            <th>Price</th>
                            <th>Per SMS</th>
                            <th>Validity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($packages as $p): ?>
                            <?php
                            $per = (int) $p['sms_count'] > 0 ? ((float) $p['price'] / (int) $p['sms_count']) : 0;
                            $validityDays = max(0, (int) ($p['validity_days'] ?? 0));
                            $validityLabel = function_exists('sms_format_validity') ? sms_format_validity($validityDays) : ($validityDays > 0 ? $validityDays . ' Days' : 'No expiry');
                            ?>
                            <tr>
                                <td>
                                    <div class="up-strong"><?= $h($p['name'] ?? '') ?></div>
                                    <?php if (! empty($p['description'])): ?>
                                        <div class="up-sms-docs-meta-sub"><?= $h($p['description']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="up-strong"><?= number_format((int) ($p['sms_count'] ?? 0)) ?></td>
                                <td class="up-strong"><?= $h($p['currency'] ?? 'BDT') ?> <?= number_format((float) ($p['price'] ?? 0), 2) ?></td>
                                <td><?= $h($p['currency'] ?? 'BDT') ?> <?= number_format($per, 4) ?></td>
                                <td><span class="up-badge active"><?= $h($validityLabel) ?></span></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>

</div>

<script>
(function () {
    function copyText(text) {
        if (navigator.clipboard && navigator.clipboard.writeText) {
            return navigator.clipboard.writeText(text);
        }
        return new Promise(function (resolve, reject) {
            var ta = document.createElement('textarea');
            ta.value = text;
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            try { document.execCommand('copy'); resolve(); } catch (e) { reject(e); }
            document.body.removeChild(ta);
        });
    }

    document.querySelectorAll('.up-sms-docs-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy') || '';
            var targetId = btn.getAttribute('data-copy-target');
            if (targetId) {
                var el = document.getElementById(targetId);
                var pre = el ? el.querySelector('pre') : null;
                text = pre ? pre.textContent : '';
            }
            if (!text) return;
            copyText(text).then(function () {
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>' + (targetId ? ' Copied' : '');
                setTimeout(function () { btn.innerHTML = old; }, 1500);
            }).catch(function () {});
        });
    });

    document.querySelectorAll('.up-sms-tab').forEach(function (tab) {
        tab.addEventListener('click', function () {
            var name = tab.getAttribute('data-tab');
            document.querySelectorAll('.up-sms-tab').forEach(function (t) { t.classList.remove('active'); });
            document.querySelectorAll('.up-sms-tab-panel').forEach(function (p) { p.classList.remove('active'); });
            tab.classList.add('active');
            var panel = document.getElementById('smsTab-' + name);
            if (panel) panel.classList.add('active');
        });
    });
})();
</script>
