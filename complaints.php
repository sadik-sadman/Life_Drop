<?php
session_start();
require_once 'includes/db.php';

// Checking if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

// Fetch Current User
$sqlUser = "SELECT * FROM Users WHERE Id = ?";
$stmtUser = query($conn, $sqlUser, array($userId));
$currentUser = sqlsrv_fetch_array($stmtUser, SQLSRV_FETCH_ASSOC);

$page_title = "File a Complaint";
include 'templates/header.php';
?>
<style>
    .complaint-page-container {
        max-width: 800px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .page-header {
        text-align: center;
        margin-bottom: 40px;
    }

    .page-header h1 {
        color: var(--fl-heading);
        font-size: 2.5rem;
        margin-bottom: 10px;
    }

    .page-header p {
        color: var(--fl-text);
        font-size: 1.1rem;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--fl-primary);
        text-decoration: none;
        font-weight: 500;
        margin-bottom: 20px;
        transition: all 0.3s ease;
    }

    .back-link:hover {
        gap: 12px;
    }

    .form-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
    }

    .form-actions button,
    .form-actions a {
        flex: 1;
        text-align: center;
    }

    .image-preview {
        display: none;
        margin-top: 20px;
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        border: 1px solid #eee;
    }

    .image-preview.active {
        display: block;
    }

    .image-preview img {
        width: 100%;
        max-height: 300px;
        object-fit: contain;
        background: #f8f9fa;
    }

    .remove-image-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        background: rgba(255, 255, 255, 0.9);
        border: none;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        font-size: 20px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        transition: all 0.2s;
    }

    .remove-image-btn:hover {
        background: #ff4757;
        color: white;
    }

    .image-upload-area {
        border: 2px dashed #ddd;
        border-radius: 18px;
        padding: 40px 20px;
        text-align: center;
        cursor: pointer;
        transition: all 0.3s ease;
        background: #fafafa;
    }

    .image-upload-area:hover,
    .image-upload-area.dragover {
        border-color: var(--fl-primary);
        background: #fffafa;
    }

    .image-upload-area p {
        margin: 5px 0;
        color: #666;
    }

    .file-info {
        font-size: 0.85rem !important;
        color: #999 !important;
    }
</style>

<div class="complaint-page-container">
    <a href="dashboard.php" class="back-link">← Back to Dashboard</a>

    <div class="page-header">
        <h1>📢 File a Complaint</h1>
        <p>Help us maintain a safe and trustworthy community by reporting any issues or concerns.</p>
    </div>

    <div class="fl-card">
        <form id="complaintForm" enctype="multipart/form-data">
            <div class="fl-form-group">
                <label class="fl-label">Complaint Description *</label>
                <textarea name="description" id="complaint_description" class="fl-textarea"
                    placeholder="Describe your complaint in detail (minimum 10 characters)..." required minlength="10"
                    maxlength="5000"></textarea>
                <small style="color: #999; font-size: 0.85rem;">
                    <span id="charCount">0</span>/5000 characters
                </small>
            </div>

            <div class="fl-form-group">
                <label class="fl-label">Image Proof (Optional)</label>
                <div class="image-upload-area" id="uploadArea">
                    <p><strong>Click to upload</strong></p>
                    <p class="file-info">JPG, PNG, GIF, WEBP (Max 5MB)</p>
                    <input type="file" name="image_proof" id="complaint_image"
                        accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" style="display: none;">
                </div>
                <div class="image-preview" id="imagePreview">
                    <img id="previewImg" src="" alt="Preview">
                    <button type="button" class="remove-image-btn" onclick="removeImage()">&times;</button>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="fl-btn" id="submitBtn">
                    Submit Complaint
                </button>
                <a href="dashboard.php" class="fl-btn"
                    style="background: #999; border-color: #999; text-decoration: none;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Notification Toast -->
<div class="notification-toast" id="notificationToast">
    <div class="notification-icon" id="notificationIcon"></div>
    <div class="notification-content">
        <strong id="notificationTitle"></strong>
        <p id="notificationMessage"></p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Character counter
        const descriptionTextarea = document.getElementById('complaint_description');
        const charCount = document.getElementById('charCount');

        if (descriptionTextarea && charCount) {
            descriptionTextarea.addEventListener('input', function () {
                charCount.textContent = this.value.length;
            });
        }

        // Image upload handling
        const uploadArea = document.getElementById('uploadArea');
        const fileInput = document.getElementById('complaint_image');
        const imagePreview = document.getElementById('imagePreview');
        const previewImg = document.getElementById('previewImg');

        if (uploadArea && fileInput) {
            uploadArea.addEventListener('click', () => fileInput.click());

            fileInput.addEventListener('change', function () {
                if (this.files && this.files[0]) {
                    handleImageFile(this.files[0]);
                }
            });

            // Drag and drop photo
            uploadArea.addEventListener('dragover', function (e) {
                e.preventDefault();
                this.classList.add('dragover');
            });

            uploadArea.addEventListener('dragleave', function () {
                this.classList.remove('dragover');
            });

            uploadArea.addEventListener('drop', function (e) {
                e.preventDefault();
                this.classList.remove('dragover');

                if (e.dataTransfer.files && e.dataTransfer.files[0]) {
                    fileInput.files = e.dataTransfer.files;
                    handleImageFile(e.dataTransfer.files[0]);
                }
            });
        }

        function handleImageFile(file) {
            const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                showNotification('error', 'Invalid File Type', 'Please upload a JPG, PNG, GIF, or WEBP image.');
                return;
            }

            if (file.size > 5 * 1024 * 1024) {
                showNotification('error', 'File Too Large', 'Image must be less than 5MB.');
                return;
            }

            const reader = new FileReader();
            reader.onload = function (e) {
                if (previewImg && imagePreview && uploadArea) {
                    previewImg.src = e.target.result;
                    imagePreview.classList.add('active');
                    uploadArea.style.display = 'none';
                }
            };
            reader.readAsDataURL(file);
        }

        // Form submission
        const complaintForm = document.getElementById('complaintForm');
        if (complaintForm) {
            complaintForm.addEventListener('submit', function (e) {
                e.preventDefault();

                const submitBtn = document.getElementById('submitBtn');
                if (submitBtn) {
                    submitBtn.classList.add('btn-loading');
                    submitBtn.textContent = 'Submitting...';
                }

                const formData = new FormData(this);

                fetch('submit_complaint.php', {
                    method: 'POST',
                    body: formData
                })
                    .then(response => response.json())
                    .then(data => {
                        if (submitBtn) {
                            submitBtn.classList.remove('btn-loading');
                            submitBtn.textContent = 'Submit Complaint';
                        }

                        if (data.success) {
                            showNotification('success', 'Success!', data.message);
                            // Redirect to dashboard after 2 seconds
                            setTimeout(() => {
                                window.location.href = 'dashboard.php';
                            }, 2000);
                        } else {
                            showNotification('error', 'Error', data.message);
                        }
                    })
                    .catch(error => {
                        if (submitBtn) {
                            submitBtn.classList.remove('btn-loading');
                            submitBtn.textContent = 'Submit Complaint';
                        }
                        showNotification('error', 'Error', 'An unexpected error occurred. Please try again.');
                        console.error('Error:', error);
                    });
            });
        }
    });

    function removeImage() {
        const fileInput = document.getElementById('complaint_image');
        const previewImg = document.getElementById('previewImg');
        const imagePreview = document.getElementById('imagePreview');
        const uploadArea = document.getElementById('uploadArea');

        if (fileInput) fileInput.value = '';
        if (previewImg) previewImg.src = '';
        if (imagePreview) imagePreview.classList.remove('active');
        if (uploadArea) uploadArea.style.display = 'block';
    }

    function showNotification(type, title, message) {
        const toast = document.getElementById('notificationToast');
        const icon = document.getElementById('notificationIcon');
        const titleEl = document.getElementById('notificationTitle');
        const messageEl = document.getElementById('notificationMessage');

        if (toast && icon && titleEl && messageEl) {
            toast.className = 'notification-toast ' + type + ' active';
            icon.textContent = type === 'success' ? '✓' : '✕';
            titleEl.textContent = title;
            messageEl.textContent = message;

            setTimeout(() => {
                toast.classList.remove('active');
            }, 5000);
        }
    }
</script>

<?php include 'templates/footer.php'; ?>