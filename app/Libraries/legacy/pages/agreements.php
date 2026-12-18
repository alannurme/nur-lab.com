<?php
// admin/pages/agreements.php - Agreement Management Page
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

// Initialize agreement model
require_once dirname(__DIR__) . '/models/Agreement.php';
$agreementModel = new Agreement();

// Initialize category model
require_once dirname(__DIR__) . '/models/AgreementCategory.php';
$categoryModel = new AgreementCategory();

$page_title = 'Agreements Management';

require_once dirname(__DIR__) . '/includes/header.php';

// Handle form submissions
$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                $data = [
                    'title' => $_POST['title'] ?? '',
                    'agreement_type' => $_POST['agreement_type'] ?? 'service',
                    'party_name' => $_POST['party_name'] ?? '',
                    'party_email' => $_POST['party_email'] ?? '',
                    'party_phone' => $_POST['party_phone'] ?? '',
                    'party_address' => $_POST['party_address'] ?? '',
                    'party_type' => $_POST['party_type'] ?? 'individual',
                    'company_name' => $_POST['company_name'] ?? '',
                    'content' => $_POST['content'] ?? '',
                    'terms' => $_POST['terms'] ?? '',
                    'effective_date' => $_POST['effective_date'] ?? '',
                    'expiry_date' => $_POST['expiry_date'] ?? '',
                    'amount' => $_POST['amount'] ?? 0,
                    'currency' => $_POST['currency'] ?? 'USD',
                    'status' => $_POST['status'] ?? 'draft',
                    'created_by' => $_SESSION['user_id'] ?? null
                ];
                
                if (!empty($data['title']) && !empty($data['party_name'])) {
                    $result = $agreementModel->create($data);
                    if ($result) {
                        $message = 'Agreement created successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Failed to create agreement.';
                        $messageType = 'error';
                    }
                } else {
                    $message = 'Please fill in required fields.';
                    $messageType = 'error';
                }
                break;
                
            case 'update':
                $id = $_POST['id'] ?? 0;
                $data = [
                    'title' => $_POST['title'] ?? '',
                    'agreement_type' => $_POST['agreement_type'] ?? 'service',
                    'party_name' => $_POST['party_name'] ?? '',
                    'party_email' => $_POST['party_email'] ?? '',
                    'party_phone' => $_POST['party_phone'] ?? '',
                    'party_address' => $_POST['party_address'] ?? '',
                    'party_type' => $_POST['party_type'] ?? 'individual',
                    'company_name' => $_POST['company_name'] ?? '',
                    'content' => $_POST['content'] ?? '',
                    'terms' => $_POST['terms'] ?? '',
                    'effective_date' => $_POST['effective_date'] ?? '',
                    'expiry_date' => $_POST['expiry_date'] ?? '',
                    'amount' => $_POST['amount'] ?? 0,
                    'currency' => $_POST['currency'] ?? 'USD',
                    'status' => $_POST['status'] ?? 'draft'
                ];
                
                if (!empty($id)) {
                    $result = $agreementModel->update($id, $data);
                    if ($result) {
                        $message = 'Agreement updated successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Failed to update agreement.';
                        $messageType = 'error';
                    }
                }
                break;
                
            case 'delete':
                $id = $_POST['id'] ?? 0;
                if (!empty($id)) {
                    $result = $agreementModel->delete($id);
                    if ($result) {
                        $message = 'Agreement deleted successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Failed to delete agreement.';
                        $messageType = 'error';
                    }
                }
                break;
                
            case 'update_status':
                $id = $_POST['id'] ?? 0;
                $status = $_POST['status'] ?? 'draft';
                if (!empty($id)) {
                    $result = $agreementModel->updateStatus($id, $status);
                    if ($result) {
                        $message = 'Status updated successfully!';
                        $messageType = 'success';
                    }
                }
                break;
        }
    }
}

// Get filters
$filters = [];
if (isset($_GET['status'])) {
    $filters['status'] = $_GET['status'];
}
if (isset($_GET['agreement_type'])) {
    $filters['agreement_type'] = $_GET['agreement_type'];
}
if (isset($_GET['category'])) {
    $filters['category'] = $_GET['category'];
}
if (isset($_GET['search'])) {
    $filters['search'] = $_GET['search'];
}

// Get all agreements
$agreements = $agreementModel->getAll($filters);
$stats = $agreementModel->getStats();

// Get all categories for dropdown
$categories = $categoryModel->getAll(['status' => 'active']);

// Store categories in a format for JavaScript
$categoryTemplates = [];
foreach ($categories as $cat) {
    $categoryTemplates[$cat['id']] = [
        'name' => $cat['name'],
        'template' => $cat['content_template'] ?? ''
    ];
}

// Get agreement for editing
$editAgreement = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $editAgreement = $agreementModel->getById($_GET['id']);
}
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
/* Agreement Management Styles */
.agreement-wizard {
    display: none;
    position: fixed;
    top: 0; left: 0; width: 100%; height: 100%;
    background: rgba(0, 0, 0, 0.7);
    z-index: 1000;
    overflow-y: auto;
    padding: 2rem 1rem;
    backdrop-filter: blur(4px);
}

.agreement-wizard.active {
    display: block;
}

.wizard-container {
    max-width: 900px;
    margin: 0 auto;
    background: var(--bg-card);
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid var(--border-color);
    box-shadow: 0 15px 40px rgba(0, 0, 0, 0.5);
}

.wizard-header {
    background: var(--bg-darker);
    padding: 1.5rem 2rem;
    text-align: left;
    position: relative;
    border-bottom: 1px solid var(--border-color);
}

.wizard-header .close-btn {
    position: absolute;
    right: 1.5rem;
    top: 50%;
    transform: translateY(-50%);
    background: var(--bg-input);
    border: 1px solid var(--border-color);
    color: white;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.wizard-header .close-btn:hover {
    background: var(--danger);
    border-color: var(--danger);
}

.wizard-header h2 {
    color: white;
    margin: 0;
    font-size: 1.25rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.wizard-header p {
    color: var(--text-muted);
    margin: 0.35rem 0 0 0;
    font-size: 0.85rem;
}

/* Wizard Steps */
.wizard-steps {
    display: flex;
    justify-content: center;
    padding: 1rem;
    background: var(--bg-darker);
    border-bottom: 1px solid var(--border-color);
    gap: 0.5rem;
}

.wizard-step {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 1rem;
    color: var(--text-muted);
    position: relative;
    font-size: 0.82rem;
    font-weight: 600;
}

.wizard-step::after {
    content: '';
    position: absolute;
    right: -0.5rem;
    top: 50%;
    transform: translateY(-50%);
    width: 1rem;
    height: 1px;
    background: var(--border-color);
}

.wizard-step:last-child::after {
    display: none;
}

.wizard-step.active {
    color: var(--primary);
}

.wizard-step .step-number {
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: var(--bg-input);
    border: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.75rem;
    color: var(--text-muted);
}

.wizard-step.active .step-number {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
}

.wizard-step.completed .step-number {
    background: var(--success);
    border-color: var(--success);
    color: white;
}

.wizard-step.completed::after {
    background: var(--success);
}

/* Wizard Content */
.wizard-content {
    padding: 2rem;
}

.wizard-step-content {
    display: none;
}

.wizard-step-content.active {
    display: block;
    animation: fadeIn 0.25s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(5px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Form Styles */
.form-section {
    margin-bottom: 1.5rem;
}

.form-section h3 {
    font-size: 0.72rem;
    color: var(--primary);
    margin-bottom: 12px;
    padding-bottom: 6px;
    border-bottom: 1px solid var(--border-color);
    text-transform: uppercase;
    letter-spacing: 1px;
    font-weight: 700;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 1.25rem;
}

.form-group {
    margin-bottom: 1rem;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    color: var(--text-muted);
    font-weight: 700;
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.form-group label .required {
    color: var(--danger);
}

.form-control {
    width: 100%;
    padding: 8px 12px;
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    border-radius: 10px !important;
    color: #ffffff !important;
    font-size: 0.88rem !important;
    transition: all 0.2s;
    height: 38px;
    outline: none;
}

.form-control:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2) !important;
}

.form-control::placeholder {
    color: var(--text-muted);
}

textarea.form-control {
    height: auto !important;
    min-height: 100px;
    resize: vertical;
}

/* Wizard Footer */
.wizard-footer {
    display: flex;
    justify-content: space-between;
    padding: 1.25rem 2rem;
    background: var(--bg-darker);
    border-top: 1px solid var(--border-color);
}

/* Stats Cards */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 1rem;
    margin-bottom: 2rem;
}

.stat-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 1.25rem;
    text-align: center;
    transition: all 0.25s;
}

.stat-card:hover {
    border-color: var(--primary);
}

.stat-card .stat-value {
    font-size: 1.8rem;
    font-weight: 700;
    color: #fff;
    font-family: 'Outfit', sans-serif;
}

.stat-card .stat-label {
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--text-muted);
    margin-top: 0.25rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Filters */
.filters-bar {
    display: flex;
    gap: 0.75rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}

.filter-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.filter-group input,
.filter-group select {
    padding: 8px 12px;
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    border-radius: 10px !important;
    color: #ffffff !important;
    font-size: 0.85rem !important;
    height: 38px;
    outline: none;
}
.filter-group input:focus,
.filter-group select:focus {
    border-color: var(--primary) !important;
}

/* Agreement Table */
.data-table-container {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    width: 100%;
}

.agreement-table {
    width: 100%;
    border-collapse: collapse;
}

.agreement-table th {
    background: var(--bg-darker);
    padding: 12px 15px;
    text-align: left;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    border-bottom: 1px solid var(--border-color);
}

.agreement-table td {
    padding: 12px 15px;
    border-bottom: 1px solid var(--border-color);
    vertical-align: middle;
    color: #fff;
    font-size: 0.85rem;
}

.agreement-table tr:hover td {
    background: rgba(0,0,0,0.15);
}

.agreement-title-cell {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.agreement-title-cell .title {
    font-weight: 600;
    color: #fff;
}

.agreement-title-cell .party {
    font-size: 0.8rem;
    color: var(--text-muted);
}

/* Status Badges */
.status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: 700;
    text-transform: uppercase;
}

.status-draft {
    background: rgba(var(--text-muted-rgb), 0.1);
    color: var(--text-muted);
    border: 1px solid rgba(var(--text-muted-rgb), 0.15);
}

.status-active {
    background: rgba(var(--success-rgb), 0.1);
    color: var(--success);
    border: 1px solid rgba(var(--success-rgb), 0.15);
}

.status-signed {
    background: rgba(var(--primary-rgb), 0.1);
    color: var(--primary);
    border: 1px solid rgba(var(--primary-rgb), 0.15);
}

.status-expired {
    background: rgba(var(--danger-rgb), 0.1);
    color: var(--danger);
    border: 1px solid rgba(var(--danger-rgb), 0.15);
}

/* Action Buttons */
.action-btns {
    display: flex;
    gap: 4px;
}

.action-btn {
    width: 28px;
    height: 28px;
    border-radius: 10px;
    border: 1px solid var(--border-color);
    background: var(--bg-input);
    color: var(--text-muted);
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
}

.action-btn:hover {
    background: var(--primary);
    border-color: var(--primary);
    color: white;
    transform: translateY(-2px);
}

.action-btn.delete:hover {
    background: var(--danger);
    border-color: var(--danger);
}

.action-btn.pdf {
    background: rgba(var(--primary-rgb), 0.1);
    color: var(--primary);
    border-color: rgba(var(--primary-rgb), 0.15);
}

.action-btn.pdf:hover {
    background: var(--primary);
    color: white;
    border-color: var(--primary);
}

/* Page Header */
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    border-bottom: 1px solid var(--border-color);
    padding-bottom: 1.5rem;
    gap: 1.5rem;
    flex-wrap: wrap;
}

.page-title {
    font-size: 1.8rem;
    font-weight: 700;
    color: #fff;
    margin: 0;
    letter-spacing: -0.5px;
}

.page-title span {
    color: var(--primary);
}

/* Corona custom buttons */
.corona-btn-primary {
    background: var(--primary) !important;
    border: 1px solid var(--primary) !important;
    color: #fff !important;
    padding: 10px 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    border-radius: 10px !important;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}
.corona-btn-primary:hover {
    background: var(--primary-dark) !important;
    border-color: var(--primary-dark) !important;
}

.corona-btn-secondary {
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    color: #fff !important;
    padding: 10px 20px !important;
    font-size: 0.88rem !important;
    font-weight: 600 !important;
    border-radius: 10px !important;
}

/* Responsive */
@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .wizard-steps {
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    
    .wizard-step::after {
        display: none;
    }
    
    .wizard-footer {
        flex-direction: column;
        gap: 0.75rem;
    }
    
    .wizard-footer button {
        width: 100%;
    }
}
</style>

<div class="main-content">
    <?php if ($message): ?>
    <div class="alert alert-<?php echo $messageType; ?> mb-4">
        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($message); ?>
    </div>
    <?php endif; ?>
    
    <!-- Stats Section -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['total']; ?></div>
            <div class="stat-label">Total Agreements</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['draft']; ?></div>
            <div class="stat-label">Draft</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['active']; ?></div>
            <div class="stat-label">Active</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['signed']; ?></div>
            <div class="stat-label">Signed</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo $stats['expired']; ?></div>
            <div class="stat-label">Expired</div>
        </div>
    </div>
    
    <!-- Page Header -->
    <div class="page-header">
        <h1 class="page-title">Agreement <span>Management</span></h1>
        <button class="btn btn-primary corona-btn-primary" onclick="openWizard()">
            <i class="fas fa-plus"></i>
            Create Agreement
        </button>
    </div>
    
    <!-- Filters -->
    <div class="filters-bar">
        <div class="filter-group">
            <input type="text" id="searchInput" placeholder="Search agreements..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
        </div>
        <div class="filter-group">
            <select id="statusFilter" onchange="applyFilters()">
                <option value="">All Status</option>
                <option value="draft" <?php echo (($_GET['status'] ?? '') === 'draft') ? 'selected' : ''; ?>>Draft</option>
                <option value="active" <?php echo (($_GET['status'] ?? '') === 'active') ? 'selected' : ''; ?>>Active</option>
                <option value="signed" <?php echo (($_GET['status'] ?? '') === 'signed') ? 'selected' : ''; ?>>Signed</option>
                <option value="expired" <?php echo (($_GET['status'] ?? '') === 'expired') ? 'selected' : ''; ?>>Expired</option>
            </select>
        </div>
        <div class="filter-group">
            <select id="typeFilter" onchange="applyFilters()">
                <option value="">All Types</option>
                <option value="service" <?php echo (($_GET['agreement_type'] ?? '') === 'service') ? 'selected' : ''; ?>>Service</option>
                <option value="employment" <?php echo (($_GET['agreement_type'] ?? '') === 'employment') ? 'selected' : ''; ?>>Employment</option>
                <option value="nda" <?php echo (($_GET['agreement_type'] ?? '') === 'nda') ? 'selected' : ''; ?>>NDA</option>
                <option value="partnership" <?php echo (($_GET['agreement_type'] ?? '') === 'partnership') ? 'selected' : ''; ?>>Partnership</option>
            </select>
        </div>
        <div class="filter-group">
            <select id="categoryFilter" onchange="applyFilters()">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo (($_GET['category'] ?? '') == $cat['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($cat['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    
    <!-- Agreements Table -->
    <div class="data-table-container">
        <table class="agreement-table">
            <thead>
                <tr>
                    <th>Agreement</th>
                    <th>Party</th>
                    <th>Type</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($agreements)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 3rem; color: var(--text-muted);">
                        <i class="fas fa-folder-open" style="font-size: 2rem; margin-bottom: 1rem;"></i>
                        <p>No agreements found</p>
                    </td>
                </tr>
                <?php else: ?>
                    <?php foreach ($agreements as $agreement): ?>
                    <tr>
                        <td>
                            <div class="agreement-title-cell">
                                <span class="title"><?php echo htmlspecialchars($agreement['title']); ?></span>
                                <span class="party"><?php echo htmlspecialchars($agreement['company_name'] ?: $agreement['party_name']); ?></span>
                            </div>
                        </td>
                        <td><?php echo htmlspecialchars($agreement['party_name']); ?></td>
                        <td><?php echo ucfirst(htmlspecialchars($agreement['agreement_type'])); ?></td>
                        <td><?php echo $agreement['amount'] > 0 ? '$' . number_format($agreement['amount'], 2) : '-'; ?></td>
                        <td><?php echo htmlspecialchars($agreement['effective_date'] ?? 'N/A'); ?></td>
                        <td>
                            <span class="status-badge status-<?php echo $agreement['status']; ?>">
                                <?php echo ucfirst(htmlspecialchars($agreement['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <a href="agreement_pdf.php?id=<?php echo $agreement['id']; ?>" target="_blank" class="action-btn pdf" title="View PDF">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="agreement_pdf.php?id=<?php echo $agreement['id']; ?>&action=print" target="_blank" class="action-btn pdf" title="Print PDF">
                                    <i class="fas fa-print"></i>
                                </a>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this agreement?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $agreement['id']; ?>">
                                    <button type="submit" class="action-btn delete" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Agreement Wizard Modal -->
<div class="agreement-wizard" id="agreementWizard">
    <div class="wizard-container">
        <div class="wizard-header">
            <button class="close-btn" onclick="closeWizard()">
                <i class="fas fa-times"></i>
            </button>
            <h2><i class="fas fa-file-signature"></i> নতুন চুক্তি তৈরি করুন</h2>
            <p>একটি পেশাদার চুক্তি তৈরি করতে ধাপগুলি অনুসরণ করুন</p>
        </div>
        
        <div class="wizard-steps">
            <div class="wizard-step active" data-step="1">
                <span class="step-number">১</span>
                <span>মৌলিক তথ্য</span>
            </div>
            <div class="wizard-step" data-step="2">
                <span class="step-number">২</span>
                <span>পক্ষের বিবরণ</span>
            </div>
            <div class="wizard-step" data-step="3">
                <span class="step-number">৩</span>
                <span>শর্ত ও বিষয়বস্তু</span>
            </div>
            <div class="wizard-step" data-step="4">
                <span class="step-number">৪</span>
                <span>পর্যালোচনা ও সংরক্ষণ</span>
            </div>
        </div>
        
        <form method="POST" id="agreementForm">
            <input type="hidden" name="action" value="create">
            
            <!-- Step 1: Basic Information -->
            <div class="wizard-content">
                <div class="wizard-step-content active" data-step="1">
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> মৌলিক তথ্য</h3>
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label>চুক্তির শিরোনাম <span class="required">*</span></label>
                                <input type="text" class="form-control" name="title" placeholder="যেমন: সার্ভিস চুক্তি, কর্মচারী চুক্তি" required>
                            </div>
                            <div class="form-group">
                                <label>চুক্তির ধরন</label>
                                <select class="form-control" name="agreement_type">
                                    <option value="service">সার্ভিস চুক্তি</option>
                                    <option value="employment">কর্মচারী চুক্তি</option>
                                    <option value="nda">গোপনীয়তা চুক্তি (NDA)</option>
                                    <option value="partnership">অংশীদারী চুক্তি</option>
                                    <option value="consulting">পরামর্শক চুক্তি</option>
                                    <option value="other">অন্যান্য</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>ক্যাটাগরি টেমপ্লেট</label>
                                <select class="form-control" name="category_id" id="categorySelect" onchange="loadTemplate()">
                                    <option value="">-- টেমপ্লেট নির্বাচন করুন --</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small style="color: var(--text-muted);">নির্বাচিত টেমপ্লেট থেকে বিষয়বস্তু স্বয়ংক্রিয়ভাবে লোড হবে</small>
                            </div>
                            <div class="form-group">
                                <label>স্ট্যাটাস</label>
                                <select class="form-control" name="status">
                                    <option value="draft">খসড়া</option>
                                    <option value="active">সক্রিয়</option>
                                    <option value="signed">স্বাক্ষরিত</option>
                                    <option value="expired">মেয়াদ উত্তীর্ণ</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>কার্যকর তারিখ</label>
                                <input type="date" class="form-control" name="effective_date" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="form-group">
                                <label>মেয়াদ তারিখ</label>
                                <input type="date" class="form-control" name="expiry_date">
                            </div>
                            <div class="form-group">
                                <label>মুদ্রা</label>
                                <select class="form-control" name="currency">
                                    <option value="USD">USD ($)</option>
                                    <option value="BDT">BDT (৳)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>পরিমাণ</label>
                                <input type="number" class="form-control" name="amount" placeholder="0.00" step="0.01">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Step 2: Party Details -->
                <div class="wizard-step-content" data-step="2">
                    <div class="form-section">
                        <h3><i class="fas fa-users"></i> পক্ষ খ-এর বিবরণ (ক্লায়েন্ট/অংশীদার)</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>পক্ষের ধরন</label>
                                <select class="form-control" name="party_type" id="partyType">
                                    <option value="individual">ব্যক্তি</option>
                                    <option value="company">কোম্পানি/প্রতিষ্ঠান</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>নাম <span class="required">*</span></label>
                                <input type="text" class="form-control" name="party_name" placeholder="সম্পূর্ণ নাম বা কোম্পানির নাম" required>
                            </div>
                            <div class="form-group" id="companyField" style="display: none;">
                                <label>কোম্পানির নাম</label>
                                <input type="text" class="form-control" name="company_name" placeholder="কোম্পানি নিবন্ধন নাম">
                            </div>
                            <div class="form-group">
                                <label>ইমেইল</label>
                                <input type="email" class="form-control" name="party_email" placeholder="email@example.com">
                            </div>
                            <div class="form-group">
                                <label>ফোন</label>
                                <input type="text" class="form-control" name="party_phone" placeholder="+৮৮০১৭XXXXXXXX">
                            </div>
                            <div class="form-group full-width">
                                <label>ঠিকানা</label>
                                <textarea class="form-control" name="party_address" placeholder="সম্পূর্ণ ঠিকানা" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Step 3: Terms & Content -->
                <div class="wizard-step-content" data-step="3">
                    <div class="form-section">
                        <h3><i class="fas fa-copy"></i> Agreement Templates</h3>
                        <div class="form-group full-width">
                            <label>টেমপ্লেট নির্বাচন করুন (ঐচ্ছিক)</label>
                            <select class="form-control" id="templateSelect" onchange="applyTemplate()">
                                <option value="">-- টেমপ্লেট নির্বাচন করুন --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo (isset($selectedCategoryId) && $selectedCategoryId == $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 0.5rem;">
                                <i class="fas fa-info-circle"></i> এই টেমপ্লেটগুলো <a href="agreement_categories.php" style="color: var(--primary);">Agreement Categories</a> পেজ থেকে সেট/এডিট করা যায়
                            </p>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-file-alt"></i> Services/Content Description <span class="required">*</span></h3>
                        <div class="form-group full-width">
                            <textarea class="form-control" name="content" id="agreementContent" rows="8" placeholder="Describe the services, deliverables, or terms of this agreement..." required></textarea>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-list-ul"></i> Terms & Conditions</h3>
                        <div class="form-group full-width">
                            <label>Additional Terms (one per line)</label>
                            <textarea class="form-control" name="terms" rows="6" placeholder="Enter each term on a new line:
1. Payment terms
2. Delivery timeline
3. Confidentiality
4. Termination clause"></textarea>
                        </div>
                    </div>
                </div>
                
                <!-- Step 4: Review -->
                <div class="wizard-step-content" data-step="4">
                    <div class="form-section">
                        <h3><i class="fas fa-clipboard-check"></i> Review Your Agreement</h3>
                        <div id="reviewContent" style="background: rgba(255, 255, 255, 0.02); padding: 1.5rem; border-radius: 14px; border: 1px solid var(--glass-border);">
                            <!-- Review content will be populated by JavaScript -->
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 1.5rem;">
                        <label style="display: flex; align-items: center; gap: 0.75rem; cursor: pointer;">
                            <input type="checkbox" required style="width: 20px; height: 20px; accent-color: var(--primary);">
                            <span>I confirm that the information provided is correct and I want to save this agreement</span>
                        </label>
                    </div>
                </div>
            </div>
            
            <!-- Wizard Footer -->
            <div class="wizard-footer">
                <button type="button" class="btn" id="prevBtn" onclick="prevStep()" style="visibility: hidden;">
                    <i class="fas fa-arrow-left"></i> Previous
                </button>
                <button type="button" class="btn btn-primary" id="nextBtn" onclick="nextStep()">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
                <button type="submit" class="btn btn-primary" id="submitBtn" style="display: none;">
                    <i class="fas fa-save"></i> Save Agreement
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentStep = 1;
const totalSteps = 4;
let selectedCategoryId = null; // Track selected category for template loading

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Party type change handler
    document.getElementById('partyType').addEventListener('change', function() {
        const companyField = document.getElementById('companyField');
        if (this.value === 'company') {
            companyField.style.display = 'block';
        } else {
            companyField.style.display = 'none';
        }
    });
    
    // Search functionality
    document.getElementById('searchInput').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            applyFilters();
        }
    });
});

// Wizard navigation
function nextStep() {
    if (currentStep < totalSteps) {
        // Validate current step
        if (!validateStep(currentStep)) {
            return;
        }
        
        currentStep++;
        updateWizard();
        
        // Auto-load category template when reaching Step 3 (Terms & Content)
        if (currentStep === 3) {
            loadCategoryTemplateToContent();
        }
        
        if (currentStep === totalSteps) {
            updateReview();
        }
    }
}

function prevStep() {
    if (currentStep > 1) {
        currentStep--;
        updateWizard();
    }
}

function updateWizard() {
    // Update step indicators
    document.querySelectorAll('.wizard-step').forEach((step, index) => {
        step.classList.remove('active', 'completed');
        if (index + 1 < currentStep) {
            step.classList.add('completed');
        } else if (index + 1 === currentStep) {
            step.classList.add('active');
        }
    });
    
    // Update step content
    document.querySelectorAll('.wizard-step-content').forEach((content, index) => {
        content.classList.remove('active');
        if (index + 1 === currentStep) {
            content.classList.add('active');
        }
    });
    
    // Update buttons
    document.getElementById('prevBtn').style.visibility = currentStep === 1 ? 'hidden' : 'visible';
    
    if (currentStep === totalSteps) {
        document.getElementById('nextBtn').style.display = 'none';
        document.getElementById('submitBtn').style.display = 'inline-flex';
    } else {
        document.getElementById('nextBtn').style.display = 'inline-flex';
        document.getElementById('submitBtn').style.display = 'none';
    }
}

function validateStep(step) {
    const currentContent = document.querySelector(`.wizard-step-content[data-step="${step}"]`);
    const requiredFields = currentContent.querySelectorAll('[required]');
    
    for (let field of requiredFields) {
        if (!field.value.trim()) {
            field.focus();
            field.style.borderColor = '#ef4444';
            setTimeout(() => {
                field.style.borderColor = '';
            }, 2000);
            return false;
        }
    }
    
    return true;
}

// Category templates from database (dynamically loaded)
const categoryTemplates = <?php echo json_encode($categoryTemplates, JSON_UNESCAPED_UNICODE); ?>;

function applyTemplate() {
    const templateSelect = document.getElementById('templateSelect');
    const categoryId = templateSelect.value;
    const contentField = document.getElementById('agreementContent');
    
    if (categoryId && typeof categoryTemplates !== 'undefined' && categoryTemplates[categoryId]) {
        const template = categoryTemplates[categoryId].template;
        
        // Safely get field values with fallbacks
        const partyNameEl = document.querySelector('input[name="party_name"]');
        const companyNameEl = document.querySelector('input[name="company_name"]');
        const amountEl = document.querySelector('input[name="amount"]');
        const currencyEl = document.querySelector('select[name="currency"]');
        const effectiveDateEl = document.querySelector('input[name="effective_date"]');
        const expiryDateEl = document.querySelector('input[name="expiry_date"]');
        
        const partyName = (partyNameEl && partyNameEl.value) ? partyNameEl.value : '{{party_name}}';
        const companyName = (companyNameEl && companyNameEl.value) ? companyNameEl.value : '{{company_name}}';
        const amount = (amountEl && amountEl.value) ? amountEl.value : '{{amount}}';
        const currency = (currencyEl && currencyEl.value) ? currencyEl.value : '{{currency}}';
        const effectiveDate = (effectiveDateEl && effectiveDateEl.value) ? effectiveDateEl.value : '{{effective_date}}';
        const expiryDate = (expiryDateEl && expiryDateEl.value) ? expiryDateEl.value : '{{expiry_date}}';
        
        let filledContent = template
            .replace(/\{\{party_name\}\}/g, partyName)
            .replace(/\{\{company_name\}\}/g, companyName)
            .replace(/\{\{amount\}\}/g, amount)
            .replace(/\{\{currency\}\}/g, currency)
            .replace(/\{\{effective_date\}\}/g, effectiveDate)
            .replace(/\{\{expiry_date\}\}/g, expiryDate);
        
        contentField.value = filledContent;
        
        // Show notification
        showNotification('টেমপ্লেট প্রয়োগ হয়েছে: ' + categoryTemplates[categoryId].name);
    }
}

function showNotification(message) {
    // Create notification element
    const notification = document.createElement('div');
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: #10b981;
        color: white;
        padding: 15px 25px;
        border-radius: 8px;
        z-index: 10000;
        animation: slideInRight 0.3s ease;
        font-weight: 500;
    `;
    notification.innerHTML = '<i class="fas fa-check-circle"></i> ' + message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function loadTemplate() {
    const categorySelect = document.getElementById('categorySelect');
    if (!categorySelect) return;
    
    selectedCategoryId = categorySelect.value;
    
    // Sync with Step 3 template select
    const templateSelect = document.getElementById('templateSelect');
    if (templateSelect) {
        templateSelect.value = selectedCategoryId;
    }
    
    if (selectedCategoryId && typeof categoryTemplates !== 'undefined' && categoryTemplates[selectedCategoryId]) {
        showNotification('টেমপ্লেট নির্বাচিত: ' + categoryTemplates[selectedCategoryId].name + ' - Step 3 এ কন্টেন্ট লোড হবে');
    }
}

// Load category template content into the content textarea (called when reaching Step 3)
function loadCategoryTemplateToContent() {
    const contentField = document.getElementById('agreementContent');
    if (!contentField) return;
    
    // Only load if content field is empty and a category was selected
    if (contentField.value.trim() !== '') return;
    
    const categoryId = selectedCategoryId || (document.getElementById('categorySelect') ? document.getElementById('categorySelect').value : null);
    
    if (categoryId) {
        // Sync the template select in Step 3
        const templateSelect = document.getElementById('templateSelect');
        if (templateSelect) {
            templateSelect.value = categoryId;
        }
        // Apply the template
        applyTemplate();
    }
}

function updateReview() {
    const form = document.getElementById('agreementForm');
    const formData = new FormData(form);
    
    let reviewHTML = `
        <div style="display: grid; gap: 1rem;">
            <div style="display: grid; grid-template-columns: 150px 1fr; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--glass-border);">
                <strong style="color: var(--text-muted);">Title:</strong>
                <span>${formData.get('title') || '-'}</span>
            </div>
            <div style="display: grid; grid-template-columns: 150px 1fr; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--glass-border);">
                <strong style="color: var(--text-muted);">Type:</strong>
                <span>${formData.get('agreement_type') || '-'}</span>
            </div>
            <div style="display: grid; grid-template-columns: 150px 1fr; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--glass-border);">
                <strong style="color: var(--text-muted);">Party Type:</strong>
                <span>${formData.get('party_type') || '-'}</span>
            </div>
            <div style="display: grid; grid-template-columns: 150px 1fr; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--glass-border);">
                <strong style="color: var(--text-muted);">Party Name:</strong>
                <span>${formData.get('party_name') || '-'}</span>
            </div>
            <div style="display: grid; grid-template-columns: 150px 1fr; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--glass-border);">
                <strong style="color: var(--text-muted);">Email:</strong>
                <span>${formData.get('party_email') || '-'}</span>
            </div>
            <div style="display: grid; grid-template-columns: 150px 1fr; gap: 0.5rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--glass-border);">
                <strong style="color: var(--text-muted);">Amount:</strong>
                <span>${formData.get('amount') ? '$' + parseFloat(formData.get('amount')).toFixed(2) : '-'}</span>
            </div>
            <div style="display: grid; grid-template-columns: 150px 1fr; gap: 0.5rem; padding-bottom: 0.75rem;">
                <strong style="color: var(--text-muted);">Effective Date:</strong>
                <span>${formData.get('effective_date') || '-'}</span>
            </div>
        </div>
        <div style="margin-top: 1.5rem;">
            <strong style="color: var(--text-muted);">Content:</strong>
            <p style="margin-top: 0.5rem; white-space: pre-wrap;">${formData.get('content') || '-'}</p>
        </div>
    `;
    
    document.getElementById('reviewContent').innerHTML = reviewHTML;
}

function openWizard() {
    document.getElementById('agreementWizard').classList.add('active');
    currentStep = 1;
    updateWizard();
}

function closeWizard() {
    document.getElementById('agreementWizard').classList.remove('active');
    document.getElementById('agreementForm').reset();
}

function applyFilters() {
    const search = document.getElementById('searchInput').value;
    const status = document.getElementById('statusFilter').value;
    const type = document.getElementById('typeFilter').value;
    
    let url = 'agreements.php?';
    if (search) url += 'search=' + encodeURIComponent(search) + '&';
    if (status) url += 'status=' + encodeURIComponent(status) + '&';
    if (type) url += 'agreement_type=' + encodeURIComponent(type) + '&';
    
    window.location.href = url.replace(/&$/, '');
}

// Close wizard on outside click
document.getElementById('agreementWizard').addEventListener('click', function(e) {
    if (e.target === this) {
        closeWizard();
    }
});
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
