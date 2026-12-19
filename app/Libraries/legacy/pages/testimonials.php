<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/models/Testimonial.php';

$testimonialModel = new Testimonial();
$page_title = "Testimonials";
$current_page = "testimonials.php";

// Get all testimonials
$testimonials = $testimonialModel->getAllTestimonials();
?>
<?php require_once dirname(__DIR__) . '/includes/header.php'; ?>
<style>
/* Corona style overrides for testimonials.php */
.corona-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    padding: 1.5rem;
}

.testimonial-photo {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    background: var(--bg-card-hover);
    border: 1px solid var(--border-color);
}
.testimonial-photo-placeholder {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: var(--bg-input);
    border: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-weight: 600;
    font-size: 1.1rem;
}
.rating {
    color: var(--warning);
}

/* Status Badges */
.status-badge {
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 0.72rem;
    font-weight: 600;
    text-transform: uppercase;
}
.status-active { background: rgba(var(--success-rgb), 0.1); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.15); }
.status-inactive { background: rgba(var(--danger-rgb), 0.1); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.15); }

/* Tables styling */
.data-table {
    width: 100%;
    overflow-x: auto;
}
.data-table table {
    width: 100%;
    border-collapse: collapse;
}
.data-table th {
    background: var(--bg-darker);
    border-bottom: 1px solid var(--border-color);
    color: var(--text-muted);
    font-size: 0.72rem;
    text-transform: uppercase;
    font-weight: 700;
    padding: 12px 15px;
    letter-spacing: 0.5px;
    text-align: left;
}
.data-table td {
    border-bottom: 1px solid var(--border-color);
    color: #fff;
    padding: 12px 15px;
    font-size: 0.85rem;
}
.data-table tr:hover td {
    background: rgba(0,0,0,0.15);
}

/* Modal Styling */
.modal-overlay {
    position: fixed;
    top: 0; left: 0; right: 0; bottom: 0;
    background: rgba(0, 0, 0, 0.7);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1050;
    padding: 1rem;
    backdrop-filter: blur(4px);
}
.modal-overlay.active { display: flex; }
.modal {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    width: 100%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 15px 40px rgba(0,0,0,0.5);
}
.modal-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    justify-content: space-between;
    align-items: center;
}
.modal-header h2 { margin: 0; font-size: 1.1rem; color: #fff; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
.modal-close {
    background: none; border: none;
    font-size: 1.5rem; cursor: pointer; color: var(--text-muted);
    transition: color 0.2s;
}
.modal-close:hover { color: #fff; }
.modal-body { padding: 1.5rem; }
.modal-footer {
    padding: 1.25rem 1.5rem;
    border-top: 1px solid var(--border-color);
    display: flex; gap: 0.75rem;
    justify-content: flex-end;
}

.form-group { margin-bottom: 1rem; }
.form-group label {
    display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted);
    margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;
}
.form-group input:not([type="checkbox"]):not([type="file"]),
.form-group textarea,
.form-group select {
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    border-radius: 10px !important;
    padding: 8px 12px !important;
    color: #ffffff !important;
    font-size: 0.88rem !important;
    width: 100%;
    transition: border-color 0.25s, box-shadow 0.25s;
    height: 38px;
    outline: none;
}
.form-group textarea {
    height: auto !important;
    min-height: 80px;
    resize: vertical;
}
.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2);
}

.photo-preview {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid var(--border-color);
    display: none;
    margin-top: 0.5rem;
}
.photo-preview.has-image { display: block; }

/* Accent Buttons */
.corona-btn-primary {
    background: var(--primary) !important;
    border: 1px solid var(--primary) !important;
    color: #fff !important;
    transition: all 0.25s;
}
.corona-btn-primary:hover {
    background: var(--primary-dark) !important;
    border-color: var(--primary-dark) !important;
}

/* Custom Checkbox Design */
.checkbox-container {
    display: block;
    position: relative;
    cursor: pointer;
    user-select: none;
}
.checkbox-container input {
    position: absolute;
    opacity: 0;
    cursor: pointer;
    height: 0; width: 0;
}
.checkmark {
    background-color: var(--bg-input);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    transition: all 0.2s;
}
.checkbox-container:hover input ~ .checkmark {
    border-color: var(--primary);
}
.checkbox-container input:checked ~ .checkmark {
    background-color: var(--primary);
    border-color: var(--primary);
}
.checkmark:after {
    content: "";
    position: absolute;
    display: none;
}
.checkbox-container input:checked ~ .checkmark:after {
    display: block;
}
.checkbox-container .checkmark:after {
    left: 6px;
    top: 2px;
    width: 4px;
    height: 8px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

.toast {
    position: fixed;
    bottom: 20px; right: 20px;
    padding: 0.85rem 1.25rem;
    border-radius: 10px;
    color: white;
    font-weight: 600;
    font-size: 0.88rem;
    z-index: 2000;
    transform: translateY(100px);
    opacity: 0;
    transition: all 0.3s;
}
.toast.show { transform: translateY(0); opacity: 1; }
.toast.success { background: var(--success); box-shadow: 0 4px 15px rgba(var(--success-rgb), 0.25); }
.toast.error { background: var(--danger); box-shadow: 0 4px 15px rgba(var(--danger-rgb), 0.25); }
</style>
    
    <div class="main-content">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
            <div>
                <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Feedback // Customer Reviews</p>
                <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;"><?php echo $page_title; ?></h1>
                <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Manage user review logs, client companies, quotes, star ratings, and approvals.</p>
            </div>
            <div>
                <button class="btn btn-primary corona-btn-primary" onclick="openModal()" style="font-weight: 600; font-size: 0.88rem; border-radius: 10px; padding: 10px 20px; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-plus"></i> Add Testimonial
                </button>
            </div>
        </div>
        
        <?php if (empty($testimonials)): ?>
        <div class="corona-card">
            <div style="text-align: center; padding: 3rem; color: var(--text-muted);">
                <i class="fas fa-quote-left" style="font-size: 3rem; margin-bottom: 1rem; color: var(--text-muted);"></i>
                <p style="margin: 0; font-size: 0.95rem;">No testimonials found. Click "Add Testimonial" to create one.</p>
            </div>
        </div>
        <?php else: ?>
        <div class="corona-card" style="padding: 0;">
            <div class="data-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>Company</th>
                            <th>Quote</th>
                            <th>Rating</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($testimonials as $t): ?>
                        <tr>
                            <td style="color: var(--text-muted);">#<?php echo $t['id']; ?></td>
                            <td>
                                <?php if (!empty($t['photo'])): ?>
                                    <img src="<?php echo SITE_URL . '/' . htmlspecialchars($t['photo']); ?>" 
                                         alt="<?php echo htmlspecialchars($t['name']); ?>" 
                                         class="testimonial-photo">
                                <?php else: ?>
                                    <div class="testimonial-photo-placeholder">
                                        <?php echo strtoupper(substr($t['name'], 0, 1)); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td style="font-weight: 600; color: #fff;"><?php echo htmlspecialchars($t['name']); ?></td>
                            <td style="color: #e4e6fc;">
                                <?php echo htmlspecialchars($t['company'] ?? '-'); ?>
                                <?php if (!empty($t['position'])): ?>
                                    <br><small style="color: var(--text-muted);"><?php echo htmlspecialchars($t['position']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td style="max-width: 300px; font-style: italic; color: var(--text-muted);">"<?php echo htmlspecialchars(substr($t['quote'], 0, 100)); ?><?php echo strlen($t['quote']) > 100 ? '...' : ''; ?>"</td>
                            <td>
                                <div class="rating">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <?php if($i <= $t['rating']): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $t['is_active'] ? 'status-active' : 'status-inactive'; ?>">
                                    <?php echo $t['is_active'] ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px;">
                                    <button class="btn-mini edit" title="Edit" onclick="editTestimonial(<?php echo $t['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn-mini delete" title="Delete" onclick="deleteTestimonial(<?php echo $t['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Add/Edit Modal -->
    <div class="modal-overlay" id="testimonialModal">
        <div class="modal">
            <div class="modal-header">
                <h2 id="modalTitle">Add Testimonial</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <form id="testimonialForm" onsubmit="saveTestimonial(event)">
                <div class="modal-body">
                    <input type="hidden" id="testimonialId" name="id" value="">
                    
                    <div class="form-group">
                        <label for="name">Name *</label>
                        <input type="text" id="name" name="name" required placeholder="Enter name">
                    </div>
                    
                    <div class="form-group">
                        <label for="company">Company</label>
                        <input type="text" id="company" name="company" placeholder="Company name">
                    </div>
                    
                    <div class="form-group">
                        <label for="position">Position</label>
                        <input type="text" id="position" name="position" placeholder="e.g., CEO, Manager">
                    </div>
                    
                    <div class="form-group">
                        <label for="quote">Quote *</label>
                        <textarea id="quote" name="quote" required placeholder="Testimonial quote..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="photo">Photo URL</label>
                        <input type="text" id="photo" name="photo" placeholder="uploads/testimonials/photo.jpg">
                        <input type="file" id="photoFile" accept="image/*" onchange="handlePhotoUpload(this)" style="margin-top: 0.5rem; background: transparent !important; border: none !important; height: auto !important; padding: 0 !important; color: var(--text-muted);">
                        <img id="photoPreview" class="photo-preview" src="" alt="Preview">
                    </div>
                    
                    <div class="form-group">
                        <label for="rating">Rating</label>
                        <select id="rating" name="rating">
                            <option value="5">5 Stars</option>
                            <option value="4">4 Stars</option>
                            <option value="3">3 Stars</option>
                            <option value="2">2 Stars</option>
                            <option value="1">1 Star</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="display_order">Display Order</label>
                        <input type="number" id="display_order" name="display_order" value="0" min="0">
                    </div>
                    
                    <div class="form-group">
                        <label class="checkbox-container" style="display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" id="is_active" name="is_active" checked>
                            <span class="checkmark" style="position: relative; display: block; margin: 0; width: 18px; height: 18px; flex-shrink: 0;"></span>
                            <span style="color: #fff; font-size: 0.82rem; cursor: pointer; user-select: none;">Active Status</span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()" style="font-size: 0.85rem; border-radius: 10px; padding: 6px 15px; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff;">Cancel</button>
                    <button type="submit" class="btn btn-primary corona-btn-primary" id="submitBtn" style="font-size: 0.85rem; border-radius: 10px; padding: 6px 15px;">
                        <i class="fas fa-save"></i> Save Testimonial
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Notification -->
    <div class="toast" id="toast"></div>

    <script>
        const API_URL = '<?php echo ADMIN_URL; ?>/api/testimonials.php';
        const SITE_URL = '<?php echo SITE_URL; ?>';
        console.log('Testimonials API URL:', API_URL);
        
        function openModal(id = null) {
            const modal = document.getElementById('testimonialModal');
            const title = document.getElementById('modalTitle');
            const form = document.getElementById('testimonialForm');
            
            if (id) {
                title.textContent = 'Edit Testimonial';
                loadTestimonial(id);
            } else {
                title.textContent = 'Add Testimonial';
                form.reset();
                document.getElementById('testimonialId').value = '';
                document.getElementById('photoPreview').classList.remove('has-image');
            }
            
            modal.classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('testimonialModal').classList.remove('active');
        }
        
        function loadTestimonial(id) {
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
                    const t = data.data;
                    document.getElementById('testimonialId').value = t.id;
                    document.getElementById('name').value = t.name || '';
                    document.getElementById('company').value = t.company || '';
                    document.getElementById('position').value = t.position || '';
                    document.getElementById('quote').value = t.quote || '';
                    document.getElementById('photo').value = t.photo || '';
                    document.getElementById('rating').value = t.rating || 5;
                    document.getElementById('display_order').value = t.display_order || 0;
                    document.getElementById('is_active').checked = t.is_active == 1;
                    
                    previewPhoto();
                } else {
                    showToast(data.message || 'Failed to load', 'error');
                }
            })
            .catch(err => {
                console.error(err);
                showToast('Error loading testimonial', 'error');
            });
        }
        
        function editTestimonial(id) {
            openModal(id);
        }
        
        function saveTestimonial(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            
            const form = document.getElementById('testimonialForm');
            const formData = new FormData(form);
            
            const id = document.getElementById('testimonialId').value;
            formData.append('action', id ? 'update' : 'create');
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
                showToast('Error saving testimonial: ' + err.message, 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-save"></i> Save Testimonial';
            });
        }
        
        async function deleteTestimonial(id) {
            if (!(await window.NurDialog.confirm('Are you sure you want to delete this testimonial?', { danger: true, confirmLabel: 'Delete' }))) {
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
                showToast('Error deleting testimonial', 'error');
            });
        }
        
        function handlePhotoUpload(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const formData = new FormData();
                formData.append('photo', file);
                
                fetch('<?php echo ADMIN_URL; ?>/api/upload_photo.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('photo').value = data.path;
                        previewPhoto();
                    } else {
                        alert(data.message || 'Upload failed');
                    }
                })
                .catch(err => {
                    console.error(err);
                    document.getElementById('photo').value = 'uploads/testimonials/' + file.name;
                    previewPhoto();
                });
            }
        }
        
        function previewPhoto() {
            const photoUrl = document.getElementById('photo').value;
            const preview = document.getElementById('photoPreview');
            
            if (photoUrl) {
                preview.src = '<?php echo SITE_URL; ?>/' + photoUrl;
                preview.classList.add('has-image');
            } else {
                preview.classList.remove('has-image');
            }
        }
        
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'toast ' + type + ' show';
            
            setTimeout(() => {
                toast.classList.remove('show');
            }, 3000);
        }
        
        document.getElementById('testimonialModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
        
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeModal();
            }
        });
    </script>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
