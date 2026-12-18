<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

require_once dirname(__DIR__) . '/models/Payment.php';
$paymentModel = new Payment();

$page = 'payment_gateways';
$page_title = 'Payment Gateways';
require_once dirname(__DIR__) . '/includes/header.php';

// Fetch current settings for gateways
$db = new Database();
$conn = $db->getConnection();
$stmt = $conn->query("SELECT * FROM settings WHERE setting_key LIKE 'gateway_%'");
$gateway_settings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$settings = [];
foreach ($gateway_settings as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

$tab = $_GET['tab'] ?? 'uddoktapay';
$manual_gateways = $paymentModel->getAllManualGateways();
?>

<div class="main-content">
    <div class="admin-header reveal" style="padding-bottom: 1rem;">
        <div>
            <h1 class="text-premium-glow"><?php echo $tab == 'manual' ? 'Manual Payment Gateways' : 'Payment Gateways'; ?></h1>
            <p style="font-size: 1.1rem; color: var(--text-muted);">
                <?php echo $tab == 'manual' ? 'Manage payment methods for customers to pay for subscriptions manually.' : 'Configure your secure payment providers and manual transaction details.'; ?>
            </p>
        </div>
        <?php if ($tab == 'manual'): ?>
        <button class="btn btn-primary" id="addManualBtn" style="border-radius: 12px; padding: 0.8rem 1.5rem;">
            Add Gateway
        </button>
        <?php endif; ?>
    </div>

    <!-- Tabs Nav -->
    <div class="tab-nav reveal">
        <a href="?tab=uddoktapay" class="tab-btn <?php echo $tab == 'uddoktapay' ? 'active' : ''; ?>">
            <i class="fas fa-rocket mr-2"></i> UddoktaPay
        </a>
        <a href="?tab=sslcommerz" class="tab-btn <?php echo $tab == 'sslcommerz' ? 'active' : ''; ?>">
            <i class="fas fa-shield-halved mr-2"></i> SSLCommerz
        </a>
        <a href="?tab=amarpay" class="tab-btn <?php echo $tab == 'amarpay' ? 'active' : ''; ?>">
            <i class="fas fa-credit-card mr-2"></i> Amar Pay
        </a>
        <a href="?tab=manual" class="tab-btn <?php echo $tab == 'manual' ? 'active' : ''; ?>">
            <i class="fas fa-money-bill-transfer mr-2"></i> Manual Gateway
        </a>
    </div>

    <?php if ($tab != 'manual'): ?>
    <div class="admin-card glass reveal" style="padding: 3rem; background: rgba(15, 15, 15, 0.8);">
        <form id="gatewayForm" class="admin-form">
            <input type="hidden" name="gateway_type" value="<?php echo $tab; ?>">
            
            <?php if ($tab == 'uddoktapay'): ?>
            <div class="gateway-config">
                <div style="margin-bottom: 2.5rem; border-left: 4px solid var(--primary); padding-left: 1.5rem;">
                    <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--text-primary);">UddoktaPay Integration</h2>
                    <p style="color: var(--text-muted);">Manage your UddoktaPay checkout API settings.</p>
                </div>
                
                <div class="form-group">
                    <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">API Key</label>
                    <input type="text" name="gateway_uddoktapay_api_key" class="form-control" value="<?php echo htmlspecialchars($settings['gateway_uddoktapay_api_key'] ?? ''); ?>" placeholder="Enter your secret API key">
                </div>
                
                <div class="form-group">
                    <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">API Base URL</label>
                    <input type="text" name="gateway_uddoktapay_api_url" class="form-control" value="<?php echo htmlspecialchars($settings['gateway_uddoktapay_api_url'] ?? 'https://sandbox.uddoktapay.com/api/checkout-v2'); ?>">
                    <small style="color: var(--text-muted); margin-top: 0.5rem; display: block;">Default: https://checkout.uddoktapay.com/api/checkout-v2</small>
                </div>
                
                <div class="form-group" style="max-width: 300px;">
                    <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Gateway Status</label>
                    <select name="gateway_uddoktapay_status" class="form-control">
                        <option value="1" <?php echo ($settings['gateway_uddoktapay_status'] ?? '') == '1' ? 'selected' : ''; ?>>Active (Visible to users)</option>
                        <option value="0" <?php echo ($settings['gateway_uddoktapay_status'] ?? '') == '0' ? 'selected' : ''; ?>>Inactive (Hidden)</option>
                    </select>
                </div>
            </div>

            <?php elseif ($tab == 'sslcommerz'): ?>
            <div class="gateway-config">
                <div style="margin-bottom: 2.5rem; border-left: 4px solid var(--primary); padding-left: 1.5rem;">
                    <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--text-primary);">SSLCommerz Integration</h2>
                    <p style="color: var(--text-muted);">Official payment gateway settings for SSLCommerz.</p>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 1.5rem;">
                    <div class="form-group">
                        <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Store ID</label>
                        <input type="text" name="gateway_ssl_store_id" class="form-control" value="<?php echo htmlspecialchars($settings['gateway_ssl_store_id'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Store Password</label>
                        <input type="password" name="gateway_ssl_store_password" class="form-control" value="<?php echo htmlspecialchars($settings['gateway_ssl_store_password'] ?? ''); ?>">
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <div class="form-group">
                        <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Environment Mode</label>
                        <select name="gateway_ssl_sandbox" class="form-control">
                            <option value="1" <?php echo ($settings['gateway_ssl_sandbox'] ?? '') == '1' ? 'selected' : ''; ?>>Sandbox (Testing Mode)</option>
                            <option value="0" <?php echo ($settings['gateway_ssl_sandbox'] ?? '') == '0' ? 'selected' : ''; ?>>Live (Real Transactions)</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Gateway Status</label>
                        <select name="gateway_ssl_status" class="form-control">
                            <option value="1" <?php echo ($settings['gateway_ssl_status'] ?? '') == '1' ? 'selected' : ''; ?>>Enabled</option>
                            <option value="0" <?php echo ($settings['gateway_ssl_status'] ?? '') == '0' ? 'selected' : ''; ?>>Disabled</option>
                        </select>
                    </div>
                </div>
            </div>

            <?php elseif ($tab == 'amarpay'): ?>
            <div class="gateway-config">
                <div style="margin-bottom: 2.5rem; border-left: 4px solid var(--primary); padding-left: 1.5rem;">
                    <h2 style="font-size: 1.5rem; margin-bottom: 0.5rem; color: var(--text-primary);">Amar Pay Integration</h2>
                    <p style="color: var(--text-muted);">Connect your business with Amar Pay dashboard.</p>
                </div>

                <div class="form-group">
                    <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Merchant Store ID</label>
                    <input type="text" name="gateway_amarpay_store_id" class="form-control" value="<?php echo htmlspecialchars($settings['gateway_amarpay_store_id'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Signature (API Key)</label>
                    <input type="text" name="gateway_amarpay_signature" class="form-control" value="<?php echo htmlspecialchars($settings['gateway_amarpay_signature'] ?? ''); ?>">
                </div>
                <div class="form-group" style="max-width: 300px;">
                    <label style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 0.75rem;">Gateway Status</label>
                    <select name="gateway_amarpay_status" class="form-control">
                        <option value="1" <?php echo ($settings['gateway_amarpay_status'] ?? '') == '1' ? 'selected' : ''; ?>>Active</option>
                        <option value="0" <?php echo ($settings['gateway_amarpay_status'] ?? '') == '0' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
            </div>
            <?php endif; ?>

            <div class="form-actions mt-5" style="border-top: 1px solid var(--glass-border); padding-top: 2rem;">
                <button type="submit" class="btn btn-primary btn-lg" style="padding: 1rem 2.5rem; font-size: 1.1rem; border-radius: 14px;">
                    <i class="fas fa-save mr-2"></i> Deploy Global Settings
                </button>
            </div>
        </form>
    </div>
    <?php else: ?>
    <!-- Manual Gateways Table -->
    <div class="admin-card glass reveal" style="padding: 1.5rem; background: rgba(15, 15, 15, 0.8);">
        <h3 style="margin-bottom: 1.5rem; padding-left: 1rem;">Active Gateways</h3>
        <div class="data-table">
            <table style="width: 100%; border-collapse: separate; border-spacing: 0 10px;">
                <thead>
                    <tr style="background: transparent;">
                        <th style="padding-left: 1.5rem; color: var(--text-muted); font-weight: 500;">Gateway</th>
                        <th style="color: var(--text-muted); font-weight: 500;">Account No.</th>
                        <th style="color: var(--text-muted); font-weight: 500;">Type</th>
                        <th style="color: var(--text-muted); font-weight: 500;">Status</th>
                        <th style="text-align: center; color: var(--text-muted); font-weight: 500;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($manual_gateways)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 3rem; color: var(--text-muted);">No manual gateways configured yet.</td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($manual_gateways as $mg): ?>
                    <tr style="background: rgba(255, 255, 255, 0.03); border-radius: 14px;">
                        <td style="padding: 1.5rem; border-top-left-radius: 12px; border-bottom-left-radius: 12px; font-weight: 600;">
                            <?php echo htmlspecialchars($mg['name']); ?>
                        </td>
                        <td style="color: var(--text-secondary);"><?php echo htmlspecialchars($mg['account_no']); ?></td>
                        <td>
                            <span style="font-size: 0.9rem; color: var(--text-muted);"><?php echo ucfirst($mg['type']); ?></span>
                        </td>
                        <td>
                            <span style="background: rgba(var(--success-rgb), 0.1); color: var(--success); padding: 4px 12px; border-radius: 20px; font-size: 0.8rem; font-weight: 600;">
                                <?php echo ucfirst($mg['status']); ?>
                            </span>
                        </td>
                        <td style="text-align: center; border-top-right-radius: 12px; border-bottom-right-radius: 12px;">
                            <button class="btn-icon edit-manual-btn" style="color: var(--text-muted); margin-right: 10px;" 
                                data-id="<?php echo $mg['id']; ?>" 
                                data-name="<?php echo htmlspecialchars($mg['name']); ?>" 
                                data-account="<?php echo htmlspecialchars($mg['account_no']); ?>" 
                                data-type="<?php echo $mg['type']; ?>" 
                                data-status="<?php echo $mg['status']; ?>"
                                data-order="<?php echo $mg['display_order']; ?>">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-icon delete-manual-btn" style="color: var(--primary);" data-id="<?php echo $mg['id']; ?>">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Manual Gateway Modal -->
<div id="manualModal" class="modal glass">
    <div class="modal-content glass-card" style="max-width: 550px; margin: 5% auto; padding: 3rem; background: var(--bg-card); border: 1px solid var(--glass-border); border-radius: 24px; position: relative;">
        <span class="close-modal" style="position: absolute; top: 1.5rem; right: 1.5rem; font-size: 1.5rem; color: var(--text-muted); cursor: pointer;">&times;</span>
        <h2 id="modalTitle" style="margin-bottom: 2rem; color: var(--text-primary);">Add Manual Gateway</h2>
        
        <form id="manualGatewayForm" class="admin-form">
            <input type="hidden" name="id" id="manualId">
            <div class="form-group mb-4">
                <label style="color: var(--text-secondary); margin-bottom: 0.75rem; display: block;">Gateway Name</label>
                <input type="text" name="name" class="form-control" placeholder="e.g. Cellfin Personal" required style="background: rgba(255,255,255,0.03);">
            </div>
            
            <div class="form-group mb-4">
                <label style="color: var(--text-secondary); margin-bottom: 0.75rem; display: block;">Account Number / Details</label>
                <input type="text" name="account_no" class="form-control" placeholder="017XXXXXXXX" required style="background: rgba(255,255,255,0.03);">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; margin-bottom: 1.5rem;">
                <div class="form-group">
                    <label style="color: var(--text-secondary); margin-bottom: 0.75rem; display: block;">Type</label>
                    <select name="type" class="form-control" style="background: rgba(255,255,255,0.03);">
                        <option value="Personal">Personal</option>
                        <option value="Merchant">Merchant</option>
                        <option value="Agent">Agent</option>
                        <option value="Bank">Bank</option>
                    </select>
                </div>
                <div class="form-group">
                    <label style="color: var(--text-secondary); margin-bottom: 0.75rem; display: block;">Status</label>
                    <select name="status" class="form-control" style="background: rgba(255,255,255,0.03);">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <div class="form-group mb-5">
                <label style="color: var(--text-secondary); margin-bottom: 0.75rem; display: block;">Display Order</label>
                <input type="number" name="display_order" class="form-control" value="0" style="background: rgba(255,255,255,0.03);">
            </div>

            <button type="submit" class="btn btn-primary w-100" style="padding: 1rem; font-size: 1.1rem; border-radius: 14px; height: auto;">
                <i class="fas fa-save mr-2"></i> Save Payment Gateway
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Gateway Tabs Settings form
    const gatewayForm = document.getElementById('gatewayForm');
    if (gatewayForm) {
        gatewayForm.onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(gatewayForm);
            formData.append('action', 'save');
            try {
                const response = await fetch('../api/settings.php', { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) alert('Success: Global settings deployed.');
                else alert('Error: Failed to save settings.');
            } catch (error) { console.error('Error:', error); }
        };
    }

    // Modal Control
    const modal = document.getElementById('manualModal');
    const addBtn = document.getElementById('addManualBtn');
    const closeBtn = document.querySelector('.close-modal');
    
    if (addBtn) addBtn.onclick = () => {
        document.getElementById('modalTitle').innerText = 'Add New Gateway';
        document.getElementById('manualGatewayForm').reset();
        document.getElementById('manualId').value = '';
        modal.style.display = 'block';
    };
    
    if (closeBtn) closeBtn.onclick = () => modal.style.display = 'none';
    window.onclick = (event) => { if (event.target == modal) modal.style.display = 'none'; };

    // CRUD Ops for Manual Gateways
    document.querySelectorAll('.edit-manual-btn').forEach(btn => {
        btn.onclick = function() {
            document.getElementById('modalTitle').innerText = 'Update Gateway Info';
            const f = document.getElementById('manualGatewayForm');
            document.getElementById('manualId').value = this.dataset.id;
            f.elements['name'].value = this.dataset.name;
            f.elements['account_no'].value = this.dataset.account;
            f.elements['type'].value = this.dataset.type;
            f.elements['status'].value = this.dataset.status;
            f.elements['display_order'].value = this.dataset.order;
            modal.style.display = 'block';
        };
    });

    const manualForm = document.getElementById('manualGatewayForm');
    if (manualForm) {
        manualForm.onsubmit = async (e) => {
            e.preventDefault();
            const formData = new FormData(manualForm);
            formData.append('action', 'save');
            try {
                const response = await fetch('../api/manual_gateways.php', { method: 'POST', body: formData });
                const data = await response.json();
                if (data.success) location.reload();
                else alert('Error saving gateway.');
            } catch (error) { console.error('Error:', error); }
        };
    }

    document.querySelectorAll('.delete-manual-btn').forEach(btn => {
        btn.onclick = async function() {
            if (confirm('Permanently delete this payment method?')) {
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', this.dataset.id);
                try {
                    const response = await fetch('../api/manual_gateways.php', { method: 'POST', body: formData });
                    const data = await response.json();
                    if (data.success) location.reload();
                } catch (error) { console.error('Error:', error); }
            }
        };
    });
});
</script>

<style>
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.85);
    backdrop-filter: blur(8px);
}
.btn-icon { background: none; border: none; cursor: pointer; transition: transform 0.2s; font-size: 1.1rem; }
.btn-icon:hover { transform: scale(1.15); }
.w-100 { width: 100%; }
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
