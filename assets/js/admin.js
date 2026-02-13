// Modern Admin JavaScript

document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            alert.style.transition = 'all 0.3s ease';
            setTimeout(function() {
                alert.remove();
            }, 300);
        }, 5000);
    });

    // Slug generation from title
    const titleInput = document.getElementById('title');
    if (titleInput) {
        titleInput.addEventListener('input', function() {
            const slugInput = document.getElementById('slug');
            if (slugInput && !slugInput.dataset.manual) {
                slugInput.value = this.value.toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/(^-|-$)/g, '');
            }
        });
    }

    const slugInput = document.getElementById('slug');
    if (slugInput) {
        slugInput.addEventListener('input', function() {
            this.dataset.manual = 'true';
        });
    }

    // Password confirmation validation
    const newPasswordInput = document.getElementById('new_password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    if (newPasswordInput && confirmPasswordInput) {
        function validatePassword() {
            if (newPasswordInput.value !== confirmPasswordInput.value) {
                confirmPasswordInput.setCustomValidity('Passwords do not match');
            } else {
                confirmPasswordInput.setCustomValidity('');
            }
        }

        newPasswordInput.addEventListener('input', validatePassword);
        confirmPasswordInput.addEventListener('input', validatePassword);
    }

    // File input display
    const fileInputs = document.querySelectorAll('input[type="file"]');
    fileInputs.forEach(function(input) {
        input.addEventListener('change', function() {
            const fileName = this.files[0]?.name;
            if (fileName) {
                const label = this.parentElement.querySelector('label');
                if (label) {
                    label.textContent = fileName;
                }
            }
        });
    });

    // Toggle section content with animation
    window.toggleSectionContent = function(sectionId) {
        const contentDiv = document.getElementById('section-content-' + sectionId);
        if (contentDiv) {
            const isHidden = contentDiv.style.display === 'none';
            contentDiv.style.display = isHidden ? 'block' : 'none';
            if (isHidden) {
                contentDiv.style.opacity = '0';
                contentDiv.style.transform = 'translateY(-10px)';
                setTimeout(function() {
                    contentDiv.style.transition = 'all 0.2s ease';
                    contentDiv.style.opacity = '1';
                    contentDiv.style.transform = 'translateY(0)';
                }, 10);
            }
        }
    };

    // Add fade-in animation to content cards
    const cards = document.querySelectorAll('.stat-card, .content-card, .editor-card');
    cards.forEach(function(card, index) {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        setTimeout(function() {
            card.style.transition = 'all 0.3s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 50);
    });

    // Confirm dialog for delete actions
    const deleteButtons = document.querySelectorAll('a[href*="delete"], a.btn-danger, .delete-btn');
    deleteButtons.forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!this.dataset.noConfirm) {
                e.preventDefault();
                if (confirm('Are you sure you want to delete this item?')) {
                    window.location.href = this.href;
                }
            }
        });
    });

    // Smooth scroll for main content
    const mainContent = document.querySelector('.editor-main');
    if (mainContent) {
        mainContent.scrollTop = 0;
    }

    // Initialize color pickers
    initColorPickers();

    // Initialize image upload buttons
    initImageUpload();
});

// Color Picker Initialization
function initColorPickers() {
    const colorPickers = document.querySelectorAll('.color-picker-wrapper');
    colorPickers.forEach(function(wrapper) {
        const colorInput = wrapper.querySelector('.color-picker-input');
        const colorDisplay = wrapper.querySelector('.color-picker-display');
        const hexInput = wrapper.querySelector('.color-hex-input');
        
        if (colorInput && colorDisplay) {
            // Set initial color
            if (colorInput.value) {
                colorDisplay.style.backgroundColor = colorInput.value;
            }
            
            // Color input change
            colorInput.addEventListener('input', function() {
                colorDisplay.style.backgroundColor = this.value;
                if (hexInput) {
                    hexInput.value = this.value;
                }
            });
            
            // Hex input change
            if (hexInput) {
                hexInput.addEventListener('input', function() {
                    if (/^#[0-9A-Fa-f]{6}$/.test(this.value)) {
                        colorInput.value = this.value;
                        colorDisplay.style.backgroundColor = this.value;
                    }
                });
            }
            
            // Click on display to open color picker
            colorDisplay.addEventListener('click', function() {
                colorInput.click();
            });
        }
    });
}

// Image Upload Initialization
function initImageUpload() {
    const uploadBtns = document.querySelectorAll('.image-upload-btn');
    console.log('[Upload] Found ' + uploadBtns.length + ' upload buttons');
    
    uploadBtns.forEach(function(btn, index) {
        console.log('[Upload] Setting up button #' + index + ':', btn);
        
        // Also set onclick directly as backup
        btn.onclick = function(e) {
            console.log('[Upload] Button #' + index + ' clicked (onclick)');
            handleUploadClick(e, btn, index);
        };
    });
}

// Separate function for handling upload click
function handleUploadClick(e, btn, index) {
    e.preventDefault();
    
    const inputId = btn.dataset.input;
    const input = document.getElementById(inputId);
    const previewId = btn.dataset.preview;
    const preview = document.getElementById(previewId);
    const uploadType = btn.dataset.type || 'image';
    
    console.log('[Upload] inputId:', inputId, 'input:', input);
    console.log('[Upload] previewId:', previewId, 'preview:', preview);
    console.log('[Upload] uploadType:', uploadType);
    
    if (!input) {
        console.error('[Upload] Input element not found:', inputId);
        alert('Error: Input element not found. Please refresh the page.');
        return;
    }
    
    // Create hidden file input
    const fileInput = document.createElement('input');
    fileInput.type = 'file';
    fileInput.accept = 'image/*';
    fileInput.style.display = 'none';
    
    fileInput.onchange = function() {
        console.log('[Upload] File input changed');
        if (this.files && this.files[0]) {
            const file = this.files[0];
            console.log('[Upload] Selected file:', file.name, 'Size:', file.size, 'Type:', file.type);
            
            // Validate file type
            const allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                alert('Please select a valid image file (JPEG, PNG, GIF, or WebP)');
                if (preview) {
                    preview.innerHTML = '<span style="color: #999;">Click to upload image</span>';
                }
                return;
            }
            
            // Validate file size (max 5MB)
            if (file.size > 5 * 1024 * 1024) {
                alert('File size must be less than 5MB');
                if (preview) {
                    preview.innerHTML = '<span style="color: #999;">Click to upload image</span>';
                }
                return;
            }
            
            // Show loading state
            if (preview) {
                preview.innerHTML = '<i class="fas fa-spinner fa-spin" style="font-size: 24px;"></i><br><span>Uploading...</span>';
            }
            
            // Upload image using AJAX handler
            const formData = new FormData();
            
            // Determine the action based on upload type
            if (uploadType === 'logo') {
                formData.append('action', 'upload_logo');
                formData.append('logo', file);
            } else {
                formData.append('action', 'upload_image');
                formData.append('image', file);
            }
            
            // Use relative path for AJAX handler
            // Since JS is loaded from /mini_builder/assets/js/, go up one level and into admin
            const ajaxUrl = '../admin/ajax.php';
            console.log('[Upload] AJAX URL:', ajaxUrl);
            console.log('[Upload] Uploading to:', ajaxUrl);
            
            fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
            .then(response => {
                console.log('[Upload] Response status:', response.status);
                if (!response.ok) {
                    throw new Error('Upload failed: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                console.log('[Upload] Response data:', data);
                if (data.success) {
                    // Update input value
                    if (input) {
                        input.value = data.url;
                    }
                    
                    // Update preview
                    if (preview) {
                        if (uploadType === 'logo') {
                            preview.innerHTML = '<img src="' + data.url + '" alt="Logo" style="max-width: 100%; max-height: 100%; object-fit: contain;">';
                        } else {
                            preview.innerHTML = '<img src="' + data.url + '" alt="Preview" style="max-width: 100%; max-height: 150px;">';
                        }
                    }
                    
                    // Visual feedback
                    if (preview) {
                        preview.style.borderColor = '#28a745';
                        setTimeout(function() {
                            preview.style.borderColor = '';
                        }, 500);
                    }
                    
                    alert('Image uploaded successfully!');
                } else {
                    alert(data.error || 'Upload failed. Please try again.');
                    if (preview) {
                        preview.innerHTML = '<span style="color: #999;">Click to upload image</span>';
                    }
                }
            })
            .catch(error => {
                console.error('[Upload] Error:', error);
                alert('Upload failed: ' + error.message + '. Please check that the uploads directory exists and is writable.');
                if (preview) {
                    preview.innerHTML = '<span style="color: #999;">Click to upload image</span>';
                }
            });
        }
    };
    
    document.body.appendChild(fileInput);
    console.log('[Upload] Triggering file input click');
    fileInput.click();
    document.body.removeChild(fileInput);
}

// Debug: Log when DOM is ready
console.log('[Admin] DOM ready, initializing...');

// Debug: Check if initImageUpload is defined
console.log('[Admin] initImageUpload defined:', typeof initImageUpload === 'function');

// Fallback: Also try to initialize after a short delay in case DOMContentLoaded already fired
setTimeout(function() {
    console.log('[Admin] Fallback initialization');
    initColorPickers();
    initImageUpload();
}, 100);

// Page transition handler
window.addEventListener('beforeunload', function() {
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.2s ease';
});

// AJAX helpers
const AdminAjax = {
    post: function(url, data, callback) {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        xhr.onload = function() {
            if (xhr.status === 200) {
                callback(JSON.parse(xhr.responseText));
            }
        };
        xhr.send(this.encodeData(data));
    },

    encodeData: function(data) {
        const params = new URLSearchParams();
        for (const key in data) {
            if (data.hasOwnProperty(key)) {
                params.append(key, data[key]);
            }
        }
        return params.toString();
    }
};

// Page transition handler
window.addEventListener('beforeunload', function() {
    document.body.style.opacity = '0';
    document.body.style.transition = 'opacity 0.2s ease';
});

if (typeof tinymce !== 'undefined') {
    tinymce.init({
        selector: '.tinymce-editor',
        height: 550,

        menubar: 'file edit view insert format tools table help',

        plugins: [
            'advlist autolink lists link image charmap preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table help wordcount',
            'emoticons codesample autosave template',
            'quickbars paste markdown'
        ],

        toolbar: `
            undo redo | blocks fontfamily fontsize |
            bold italic underline strikethrough forecolor backcolor |
            alignleft aligncenter alignright alignjustify |
            bullist numlist outdent indent |
            link image media table |
            codesample emoticons |
            preview fullscreen code help
        `,

        toolbar_mode: 'wrap',
        branding: false,

        // ✅ Dark mode
        skin: 'oxide-dark',
        content_css: 'dark',

        // ✅ Custom fonts
        font_family_formats: `
            System=system-ui;
            Arial=arial,helvetica,sans-serif;
            Roboto=roboto,sans-serif;
            Courier New=courier new,courier,monospace;
            Georgia=georgia,palatino,serif;
        `,

        // ✅ Autosave
        autosave_ask_before_unload: true,
        autosave_interval: '30s',

        // ✅ Drag & drop images
        paste_data_images: true,
        automatic_uploads: true,

        // ✅ Image upload to server
        images_upload_url: '/mini_builder/admin/upload.php',

        images_upload_handler: function (blobInfo, success, failure) {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/mini_builder/admin/upload.php');

            const formData = new FormData();
            formData.append('file', blobInfo.blob(), blobInfo.filename());

            xhr.onload = function () {
                if (xhr.status !== 200) {
                    failure('Upload failed: ' + xhr.status);
                    return;
                }

                const json = JSON.parse(xhr.responseText);
                success(json.location);
            };

            xhr.send(formData);
        },

        // ✅ Templates
        templates: [
            { title: 'Hero Section', content: '<section class="hero"><h1>Hero Title</h1><p>Hero text</p></section>' },
            { title: 'Call to Action', content: '<div class="cta"><h2>Join Us</h2><button>Click Here</button></div>' }
        ],

        // ✅ Quick edit bar
        quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote',

        content_style: `
            body {
                font-family: system-ui, sans-serif;
                font-size: 15px;
                line-height: 1.6;
                padding: 10px;
            }
        `
    });
}



// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl/Cmd + S to save
    if ((e.ctrlKey || e.metaKey) && e.key === 's') {
        e.preventDefault();
        const saveBtn = document.querySelector('[data-save]');
        if (saveBtn) {
            saveBtn.click();
        }
    }
});
