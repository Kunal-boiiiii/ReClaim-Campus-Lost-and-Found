/**
 * ReClaim — Vanilla JavaScript Interactions
 */
document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Navigation Toggle
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', () => {
            const isOpen = navMenu.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // 2. Dismissible Flash Alerts
    document.querySelectorAll('.alert').forEach((alertEl) => {
        const closeBtn = alertEl.querySelector('.alert-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                alertEl.remove();
            });
        }
        if (alertEl.dataset.autoDismiss === 'true') {
            setTimeout(() => {
                alertEl.style.opacity = '0';
                alertEl.style.transition = 'opacity 0.3s ease';
                setTimeout(() => alertEl.remove(), 300);
            }, 6000);
        }
    });

    // 3. Login Demo Credentials Quick Fill
    document.querySelectorAll('.fill-demo-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            if (emailInput && passInput) {
                emailInput.value = btn.dataset.email || '';
                passInput.value = btn.dataset.pass || '';
                emailInput.focus();
            }
        });
    });

    // 4. Client-side Password Match Check on Register Page
    const registerForm = document.querySelector('form[data-validate-register="true"]');
    if (registerForm) {
        const passInput = document.getElementById('password');
        const confirmInput = document.getElementById('confirm_password');
        const checkMatch = () => {
            if (!passInput || !confirmInput) return;
            if (confirmInput.value && passInput.value !== confirmInput.value) {
                confirmInput.setCustomValidity('Passwords do not match.');
            } else {
                confirmInput.setCustomValidity('');
            }
        };
        if (passInput && confirmInput) {
            passInput.addEventListener('input', checkMatch);
            confirmInput.addEventListener('input', checkMatch);
        }
    }

    // 5. Image Upload Preview & Drag-over Feedback on Report Page
    const imageInput = document.getElementById('image');
    const imagePreview = document.getElementById('imagePreview');
    const fileNameLabel = document.getElementById('fileNameLabel');
    const fileUploadBox = document.getElementById('fileUploadBox');

    if (imageInput && imagePreview && fileNameLabel && fileUploadBox) {
        imageInput.addEventListener('change', () => {
            const file = imageInput.files && imageInput.files[0];
            if (!file) {
                imagePreview.classList.add('hidden');
                imagePreview.removeAttribute('src');
                fileNameLabel.textContent = 'Choose an image file or drag & drop here';
                return;
            }

            fileNameLabel.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onload = (e) => {
                    imagePreview.src = e.target.result;
                    imagePreview.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            }
        });

        ['dragenter', 'dragover'].forEach((evt) => {
            fileUploadBox.addEventListener(evt, () => fileUploadBox.classList.add('dragover'));
        });
        ['dragleave', 'drop'].forEach((evt) => {
            fileUploadBox.addEventListener(evt, () => fileUploadBox.classList.remove('dragover'));
        });
    }

    // 6. Admin Panel Tabs + Hash Persistence
    const adminTabs = document.querySelectorAll('.admin-tab');
    const adminPanels = document.querySelectorAll('.admin-tab-panel');
    if (adminTabs.length && adminPanels.length) {
        const activateTab = (tabName) => {
            let found = false;
            adminTabs.forEach((tab) => {
                const isTarget = tab.dataset.tabTarget === tabName;
                tab.classList.toggle('active', isTarget);
                if (isTarget) found = true;
            });
            adminPanels.forEach((panel) => {
                panel.classList.toggle('active', panel.id === 'tab-' + tabName);
            });
            if (found) {
                history.replaceState(null, '', '#' + tabName);
            }
        };

        adminTabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                activateTab(tab.dataset.tabTarget);
            });
        });

        const hash = window.location.hash.replace('#', '');
        if (hash && document.getElementById('tab-' + hash)) {
            activateTab(hash);
        }
    }
});
