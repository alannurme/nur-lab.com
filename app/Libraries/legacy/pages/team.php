<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/models/Team.php';

$teamModel = new Team();
$page_title = "Team Members";
$current_page = "team.php";

// Get all team members
$team_members = $teamModel->getAllMembers();

// Stats
$totalMembers = count($team_members);
$activeMembers = 0;
$inactiveMembers = 0;
$departmentSet = [];
foreach ($team_members as $member) {
    if (!empty($member['is_active'])) {
        $activeMembers++;
    } else {
        $inactiveMembers++;
    }
    $dept = trim((string) ($member['department'] ?? ''));
    if ($dept !== '') {
        $departmentSet[$dept] = true;
    }
}
$totalDepartments = count($departmentSet);

$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<?php require_once dirname(__DIR__) . '/includes/header.php'; ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/team-admin.css?v=<?php echo time(); ?>">

<div class="main-content">
    <div class="tm-page">
        <div class="tm-head">
            <div>
                <div class="tm-eyebrow">Organization // Management</div>
                <h1 class="tm-title"><?php echo $h($page_title); ?></h1>
                <p class="tm-subtitle">Manage, verify, edit details, and crop photos for your company team members.</p>
            </div>
            <div class="tm-head-actions">
                <button type="button" class="tm-btn tm-btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> Add Team Member
                </button>
            </div>
        </div>

        <div class="tm-stats">
            <div class="corona-card tm-stat">
                <div class="tm-stat-icon"><i class="fas fa-users"></i></div>
                <div>
                    <div class="tm-stat-num"><?php echo $totalMembers; ?></div>
                    <div class="tm-stat-label">Total Members</div>
                </div>
            </div>
            <div class="corona-card tm-stat is-success">
                <div class="tm-stat-icon"><i class="fas fa-circle-check"></i></div>
                <div>
                    <div class="tm-stat-num"><?php echo $activeMembers; ?></div>
                    <div class="tm-stat-label">Active Members</div>
                </div>
            </div>
            <div class="corona-card tm-stat is-muted">
                <div class="tm-stat-icon"><i class="fas fa-circle-pause"></i></div>
                <div>
                    <div class="tm-stat-num"><?php echo $inactiveMembers; ?></div>
                    <div class="tm-stat-label">Inactive Members</div>
                </div>
            </div>
            <div class="corona-card tm-stat is-accent">
                <div class="tm-stat-icon"><i class="fas fa-building"></i></div>
                <div>
                    <div class="tm-stat-num"><?php echo $totalDepartments; ?></div>
                    <div class="tm-stat-label">Departments</div>
                </div>
            </div>
        </div>

        <div class="corona-card tm-card">
            <div class="tm-card-head">
                <h2><i class="fas fa-users"></i> All Team Members <span class="tm-count-pill" id="teamVisibleCount"><?php echo $totalMembers; ?></span></h2>
                <div class="tm-toolbar">
                    <div class="tm-search">
                        <i class="fas fa-magnifying-glass"></i>
                        <input type="text" id="teamSearch" placeholder="Search members..." oninput="filterTeamTable()">
                    </div>
                    <select id="teamStatusFilter" class="tm-filter" onchange="filterTeamTable()">
                        <option value="">All Status</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>

            <?php if (empty($team_members)): ?>
            <div class="tm-empty">
                <i class="fas fa-users"></i>
                <h3>No team members yet</h3>
                <p>Add your first team member to showcase your organization on the website.</p>
                <div class="tm-empty-actions">
                    <button type="button" class="tm-btn tm-btn-primary tm-btn-sm" onclick="openModal()">
                        <i class="fas fa-plus"></i> Add Team Member
                    </button>
                </div>
            </div>
            <?php else: ?>
            <div class="tm-table-wrap">
                <table class="admin-table" id="teamTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Designation</th>
                            <th>Contact</th>
                            <th>Social</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($team_members as $member):
                            $memberName = (string) ($member['name'] ?? '');
                            $initial = strtoupper(mb_substr(trim($memberName), 0, 1));
                            if ($initial === '') {
                                $initial = '?';
                            }
                            $searchText = implode(' ', [
                                $memberName,
                                (string) ($member['designation'] ?? ''),
                                (string) ($member['department'] ?? ''),
                                (string) ($member['email'] ?? ''),
                                (string) ($member['phone'] ?? ''),
                            ]);
                            $hasSocial = !empty($member['linkedin']) || !empty($member['twitter']) || !empty($member['facebook'])
                                || !empty($member['instagram']) || !empty($member['youtube']) || !empty($member['skype'])
                                || !empty($member['website']);
                        ?>
                        <tr data-status="<?php echo !empty($member['is_active']) ? 'active' : 'inactive'; ?>" data-search="<?php echo $h($searchText); ?>">
                            <td><span class="tm-id">#<?php echo (int) $member['id']; ?></span></td>
                            <td>
                                <?php if (!empty($member['photo'])): ?>
                                    <img src="<?php echo SITE_URL . '/' . $h($member['photo']); ?>"
                                         alt="<?php echo $h($memberName); ?>"
                                         class="tm-avatar">
                                <?php else: ?>
                                    <div class="tm-avatar tm-avatar-placeholder">
                                        <?php echo $h($initial); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="tm-name"><?php echo $h($memberName); ?></div>
                                <?php if (!empty($member['department'])): ?>
                                    <span class="tm-dept"><i class="fas fa-building"></i> <?php echo $h($member['department']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="tm-designation"><?php echo $h($member['designation'] ?? '—'); ?></span>
                            </td>
                            <td>
                                <?php if (!empty($member['email']) || !empty($member['phone'])): ?>
                                <div class="tm-contact-list">
                                    <?php if (!empty($member['email'])): ?>
                                    <a href="mailto:<?php echo $h($member['email']); ?>" class="tm-contact-item">
                                        <i class="fas fa-envelope"></i> <?php echo $h($member['email']); ?>
                                    </a>
                                    <?php endif; ?>
                                    <?php if (!empty($member['phone'])): ?>
                                    <a href="tel:<?php echo $h($member['phone']); ?>" class="tm-contact-item">
                                        <i class="fas fa-phone"></i> <?php echo $h($member['phone']); ?>
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php else: ?>
                                    <span class="tm-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($hasSocial): ?>
                                <div class="tm-social">
                                    <?php if (!empty($member['linkedin'])): ?>
                                        <a href="<?php echo $h($member['linkedin']); ?>" target="_blank" rel="noopener" class="linkedin" title="LinkedIn">
                                            <i class="fab fa-linkedin-in"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($member['twitter'])): ?>
                                        <a href="<?php echo $h($member['twitter']); ?>" target="_blank" rel="noopener" class="twitter" title="Twitter">
                                            <i class="fab fa-twitter"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($member['facebook'])): ?>
                                        <a href="<?php echo $h($member['facebook']); ?>" target="_blank" rel="noopener" class="facebook" title="Facebook">
                                            <i class="fab fa-facebook-f"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($member['instagram'])): ?>
                                        <a href="<?php echo $h($member['instagram']); ?>" target="_blank" rel="noopener" class="instagram" title="Instagram">
                                            <i class="fab fa-instagram"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($member['youtube'])): ?>
                                        <a href="<?php echo $h($member['youtube']); ?>" target="_blank" rel="noopener" class="youtube" title="YouTube">
                                            <i class="fab fa-youtube"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($member['skype'])): ?>
                                        <a href="skype:<?php echo $h($member['skype']); ?>" class="skype" title="Skype">
                                            <i class="fab fa-skype"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($member['website'])): ?>
                                        <a href="<?php echo $h($member['website']); ?>" target="_blank" rel="noopener" class="website" title="Website">
                                            <i class="fas fa-globe"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <?php else: ?>
                                    <span class="tm-muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="tm-badge <?php echo !empty($member['is_active']) ? 'is-active' : 'is-inactive'; ?>">
                                    <span class="tm-dot"></span> <?php echo !empty($member['is_active']) ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div class="tm-row-actions">
                                    <button type="button" class="tm-icon-btn" title="Edit" onclick="editMember(<?php echo (int) $member['id']; ?>)">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <button type="button" class="tm-icon-btn is-danger" title="Delete" onclick="deleteMember(<?php echo (int) $member['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="tm-empty" id="teamNoResults" style="display:none;">
                <i class="fas fa-magnifying-glass"></i>
                <h3>No matching team members</h3>
                <p>Try adjusting your search or status filter.</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="tm-modal-overlay" id="memberModal">
    <div class="tm-modal">
        <div class="tm-modal-head">
            <h2 id="modalTitle"><i class="fas fa-user-plus"></i> Add Team Member</h2>
            <button type="button" class="tm-modal-close" onclick="closeModal()" aria-label="Close">&times;</button>
        </div>
        <form id="memberForm" onsubmit="saveMember(event)">
            <div class="tm-modal-body">
                <input type="hidden" id="memberId" name="id" value="">

                <div class="tm-form-grid">
                    <div class="tm-field">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" placeholder="Enter name">
                    </div>
                    <div class="tm-field">
                        <label for="designation">Designation</label>
                        <input type="text" id="designation" name="designation" placeholder="e.g., CEO, Developer">
                    </div>
                    <div class="tm-field">
                        <label for="department">Department</label>
                        <input type="text" id="department" name="department" placeholder="e.g., Engineering, Marketing">
                    </div>
                    <div class="tm-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="email@example.com">
                    </div>
                    <div class="tm-field">
                        <label for="phone">Phone</label>
                        <input type="text" id="phone" name="phone" placeholder="+1 234 567 8900">
                    </div>
                    <div class="tm-field">
                        <label for="location">Location / Address</label>
                        <input type="text" id="location" name="location" placeholder="City, Country">
                    </div>
                    <div class="tm-field">
                        <label for="joining_date">Joining Date</label>
                        <input type="date" id="joining_date" name="joining_date">
                    </div>
                    <div class="tm-field">
                        <label for="display_order">Display Order</label>
                        <input type="number" id="display_order" name="display_order" value="0" min="0">
                    </div>
                    <div class="tm-field full">
                        <label for="skills">Skills / Expertise</label>
                        <input type="text" id="skills" name="skills" placeholder="PHP, JavaScript, Python, etc.">
                    </div>
                    <div class="tm-field full">
                        <label for="bio">Bio / Description</label>
                        <textarea id="bio" name="bio" placeholder="Short biography..."></textarea>
                    </div>

                    <div class="tm-field full">
                        <label for="photoFile">Photo Upload</label>
                        <div class="tm-photo-row">
                            <div style="flex: 1 1 260px;">
                                <input type="file" id="photoFile" accept="image/*" onchange="handlePhotoUpload(this)">
                                <input type="hidden" id="photo" name="photo" value="">
                                <span class="tm-hint">Or enter an image path/URL manually:</span>
                                <input type="text" id="photoUrl" name="photoUrl" placeholder="uploads/team/photo.jpg" onchange="document.getElementById('photo').value = this.value; previewPhoto();" style="margin-top: 6px;">
                            </div>
                            <div style="position: relative; display: inline-block; flex-shrink: 0;">
                                <img id="photoPreview" class="tm-photo-preview" src="" alt="Preview">
                                <button type="button" id="adjustBtn" class="tm-btn tm-btn-secondary tm-btn-sm" style="position: absolute; bottom: -6px; right: -10px; display: none; padding: 4px 8px; font-size: 0.7rem; min-height: 26px; border-radius: 8px;" onclick="startCropping()">
                                    <i class="fas fa-crop-simple"></i> Adjust
                                </button>
                            </div>
                        </div>

                        <div id="cropperWrapper" class="tm-cropper-wrap">
                            <img id="cropperImage" src="" style="max-width: 100%;">
                        </div>
                        <div id="cropperControls" class="tm-cropper-controls">
                            <button type="button" class="tm-btn tm-btn-primary tm-btn-sm" onclick="applyCrop()">
                                <i class="fas fa-check"></i> Apply Adjustment
                            </button>
                            <button type="button" class="tm-btn tm-btn-secondary tm-btn-sm" onclick="cancelCrop()">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                        </div>
                    </div>

                    <div class="tm-section-label"><i class="fas fa-share-nodes"></i> Social Media Links</div>
                    <div class="tm-field">
                        <label for="linkedin"><i class="fab fa-linkedin"></i> LinkedIn</label>
                        <input type="url" id="linkedin" name="linkedin" placeholder="https://linkedin.com/in/username">
                    </div>
                    <div class="tm-field">
                        <label for="twitter"><i class="fab fa-twitter"></i> Twitter</label>
                        <input type="url" id="twitter" name="twitter" placeholder="https://twitter.com/username">
                    </div>
                    <div class="tm-field">
                        <label for="facebook"><i class="fab fa-facebook"></i> Facebook</label>
                        <input type="url" id="facebook" name="facebook" placeholder="https://facebook.com/username">
                    </div>
                    <div class="tm-field">
                        <label for="instagram"><i class="fab fa-instagram"></i> Instagram</label>
                        <input type="url" id="instagram" name="instagram" placeholder="https://instagram.com/username">
                    </div>
                    <div class="tm-field">
                        <label for="youtube"><i class="fab fa-youtube"></i> YouTube</label>
                        <input type="url" id="youtube" name="youtube" placeholder="https://youtube.com/@username">
                    </div>
                    <div class="tm-field">
                        <label for="skype"><i class="fab fa-skype"></i> Skype</label>
                        <input type="text" id="skype" name="skype" placeholder="live:username">
                    </div>
                    <div class="tm-field">
                        <label for="website"><i class="fas fa-globe"></i> Website</label>
                        <input type="url" id="website" name="website" placeholder="https://personal-website.com">
                    </div>

                    <div class="tm-field full">
                        <label class="tm-check">
                            <input type="checkbox" id="is_active" name="is_active" checked>
                            <span class="tm-check-box"></span>
                            <span class="tm-check-text">Active Status</span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="tm-modal-foot">
                <button type="button" class="tm-btn tm-btn-secondary" onclick="closeModal()">Cancel</button>
                <button type="submit" class="tm-btn tm-btn-primary" id="submitBtn">
                    <i class="fas fa-floppy-disk"></i> Save Member
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Toast Notification -->
<div class="tm-toast" id="toast"></div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script>
    const API_URL = '<?php echo ADMIN_URL; ?>/api/team.php';
    let cropper = null;
    let originalFile = null;

    function filterTeamTable() {
        var searchEl = document.getElementById('teamSearch');
        var statusEl = document.getElementById('teamStatusFilter');
        var q = searchEl ? searchEl.value.toLowerCase().trim() : '';
        var status = statusEl ? statusEl.value : '';
        var rows = document.querySelectorAll('#teamTable tbody tr');
        var visible = 0;

        rows.forEach(function (row) {
            var hay = (row.getAttribute('data-search') || '').toLowerCase();
            var st = row.getAttribute('data-status') || '';
            var ok = (q === '' || hay.indexOf(q) !== -1) && (status === '' || st === status);
            row.style.display = ok ? '' : 'none';
            if (ok) { visible++; }
        });

        var noRes = document.getElementById('teamNoResults');
        if (noRes) { noRes.style.display = visible === 0 ? '' : 'none'; }
        var countEl = document.getElementById('teamVisibleCount');
        if (countEl) { countEl.textContent = visible; }
    }

    function openModal(memberId = null) {
        const modal = document.getElementById('memberModal');
        const title = document.getElementById('modalTitle');
        const form = document.getElementById('memberForm');

        cancelCrop(); // Reset cropper state

        if (memberId) {
            title.innerHTML = '<i class="fas fa-user-pen"></i> Edit Team Member';
            loadMember(memberId);
        } else {
            title.innerHTML = '<i class="fas fa-user-plus"></i> Add Team Member';
            form.reset();
            document.getElementById('memberId').value = '';
            document.getElementById('photo').value = '';
            document.getElementById('photoUrl').value = '';
            document.getElementById('photoPreview').classList.remove('has-image');
            document.getElementById('photoPreview').src = '';
            document.getElementById('adjustBtn').style.display = 'none';
        }

        modal.classList.add('is-open');
    }

    function closeModal() {
        document.getElementById('memberModal').classList.remove('is-open');
        cancelCrop();
    }

    function loadMember(id) {
        const formData = new FormData();
        formData.append('action', 'get');
        formData.append('id', id);

        fetch(API_URL, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                const member = data.data;
                document.getElementById('memberId').value = member.id;
                document.getElementById('name').value = member.name || '';
                document.getElementById('designation').value = member.designation || '';
                document.getElementById('department').value = member.department || '';
                document.getElementById('email').value = member.email || '';
                document.getElementById('phone').value = member.phone || '';
                document.getElementById('location').value = member.location || '';
                document.getElementById('bio').value = member.bio || '';
                document.getElementById('skills').value = member.skills || '';
                document.getElementById('photo').value = member.photo || '';
                document.getElementById('photoUrl').value = member.photo || '';
                document.getElementById('linkedin').value = member.linkedin || '';
                document.getElementById('twitter').value = member.twitter || '';
                document.getElementById('facebook').value = member.facebook || '';
                document.getElementById('instagram').value = member.instagram || '';
                document.getElementById('youtube').value = member.youtube || '';
                document.getElementById('skype').value = member.skype || '';
                document.getElementById('website').value = member.website || '';
                document.getElementById('joining_date').value = member.joining_date || '';
                document.getElementById('display_order').value = member.display_order || 0;
                document.getElementById('is_active').checked = member.is_active == 1;

                previewPhoto();
            } else {
                showToast(data.message || 'Failed to load member', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Error loading member', 'error');
        });
    }

    function editMember(id) {
        openModal(id);
    }

    function saveMember(e) {
        e.preventDefault();

        const submitBtn = document.getElementById('submitBtn');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

        const form = document.getElementById('memberForm');
        const formData = new FormData(form);

        const memberId = document.getElementById('memberId').value;
        formData.append('action', memberId ? 'update' : 'create');
        formData.set('is_active', document.getElementById('is_active').checked ? 1 : 0);

        fetch(API_URL, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            console.log('Response:', data);
            if (data.success) {
                showToast(data.message, 'success');
                closeModal();
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message || 'Failed to save', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Error saving member: ' + err.message, 'error');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-floppy-disk"></i> Save Member';
        });
    }

    async function deleteMember(id) {
        if (!(await window.NurDialog.confirm('Are you sure you want to delete this team member?', { danger: true, confirmLabel: 'Delete' }))) {
            return;
        }

        const formData = new FormData();
        formData.append('action', 'delete');
        formData.append('id', id);

        fetch(API_URL, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                setTimeout(() => location.reload(), 1000);
            } else {
                showToast(data.message || 'Failed to delete', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Error deleting member', 'error');
        });
    }

    function previewPhoto() {
        const photoUrl = document.getElementById('photo').value || document.getElementById('photoUrl').value;
        const preview = document.getElementById('photoPreview');
        const adjustBtn = document.getElementById('adjustBtn');

        if (photoUrl) {
            preview.src = '<?php echo SITE_URL; ?>/' + photoUrl;
            preview.classList.add('has-image');
            adjustBtn.style.display = 'block';
        } else {
            preview.classList.remove('has-image');
            adjustBtn.style.display = 'none';
        }
    }

    function handlePhotoUpload(input) {
        if (input.files && input.files[0]) {
            const file = input.files[0];
            originalFile = file;

            const reader = new FileReader();
            reader.onload = function(e) {
                initCropper(e.target.result);
            };
            reader.readAsDataURL(file);
        }
    }

    function initCropper(imageSrc) {
        const cropperWrapper = document.getElementById('cropperWrapper');
        const cropperControls = document.getElementById('cropperControls');
        const cropperImage = document.getElementById('cropperImage');

        cropperImage.src = imageSrc;
        cropperWrapper.classList.add('active');
        cropperControls.classList.add('active');

        if (cropper) {
            cropper.destroy();
        }

        cropper = new Cropper(cropperImage, {
            aspectRatio: 1,
            viewMode: 2,
            dragMode: 'move',
            autoCropArea: 1,
            restore: false,
            guides: false,
            center: false,
            highlight: false,
            cropBoxMovable: true,
            cropBoxResizable: true,
            toggleDragModeOnDblclick: false,
        });
    }

    function startCropping() {
        const photoPreview = document.getElementById('photoPreview');
        if (photoPreview.src) {
            initCropper(photoPreview.src);
        }
    }

    function applyCrop() {
        if (!cropper) return;

        const canvas = cropper.getCroppedCanvas({
            width: 500,
            height: 500
        });

        canvas.toBlob((blob) => {
            const formData = new FormData();
            formData.append('photo', blob, originalFile ? originalFile.name : 'cropped.jpg');

            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;

            fetch('<?php echo ADMIN_URL; ?>/api/upload_photo.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('photo').value = data.path;
                    previewPhoto();
                    cancelCrop();
                    showToast('Adjustment applied!', 'success');
                } else {
                    showToast(data.message || 'Upload failed', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error uploading adjusted photo', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
            });
        }, 'image/jpeg', 0.9);
    }

    function cancelCrop() {
        if (cropper) {
            cropper.destroy();
            cropper = null;
        }
        document.getElementById('cropperWrapper').classList.remove('active');
        document.getElementById('cropperControls').classList.remove('active');
    }

    function showToast(message, type = 'success') {
        const toast = document.getElementById('toast');
        if (!toast) return;
        toast.textContent = message;
        toast.className = 'tm-toast ' + type + ' show';

        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }

    // Close modal on outside click
    document.getElementById('memberModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal();
        }
    });

    // Close modal on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
</script>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
