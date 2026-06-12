/**
 * Mmogo Marketplace – Client-side JavaScript
 */

document.addEventListener('DOMContentLoaded', () => {

    /* ── Mobile nav toggle ──────────────────────────── */
    const toggle = document.getElementById('navToggle');
    const links  = document.getElementById('navLinks');
    if (toggle && links) {
        toggle.addEventListener('click', () => {
            const isOpen = links.classList.toggle('open');
            toggle.classList.toggle('open', isOpen);
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    /* ── Auto-dismiss flash alerts after 5 s ────────── */
    document.querySelectorAll('[data-magic-form]').forEach(form => {
        form.addEventListener('submit', event => {
            const source = document.querySelector(form.dataset.emailSource);
            const target = form.querySelector('input[name="email"]');
            const email = source ? source.value.trim() : '';
            if (target) target.value = email;
            if (!email) {
                event.preventDefault();
                if (source) {
                    source.focus();
                    showFieldError(source, 'Enter your email first.');
                }
            }
        });
    });

    document.querySelectorAll('.alert').forEach(el => {
        setTimeout(() => { el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }, 5000);
    });

    /* ── Listing form – show/hide fields by type ────── */
    const typeSelect = document.getElementById('listing_type');
    if (typeSelect) {
        const saleFields   = document.getElementById('sale-fields');
        const swapFields   = document.getElementById('swap-fields');
        const timeFields   = document.getElementById('time-fields');

        function toggleTypeFields() {
            const val = typeSelect.value;
            if (saleFields) saleFields.classList.toggle('hidden', val !== 'SALE');
            if (swapFields) swapFields.classList.toggle('hidden', val !== 'SWAP');
            if (timeFields) timeFields.classList.toggle('hidden', val !== 'TIME_SERVICE');
        }
        typeSelect.addEventListener('change', toggleTypeFields);
        toggleTypeFields(); // run on page load
    }

    /* ── Client-side form validation ────────────────── */
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', e => {
            let valid = true;
            // Clear old errors
            form.querySelectorAll('.field-error').forEach(el => el.remove());

            // Required fields
            form.querySelectorAll('[required]').forEach(input => {
                if (!input.value.trim()) {
                    valid = false;
                    showFieldError(input, 'This field is required.');
                }
            });

            // Email format
            form.querySelectorAll('input[type="email"]').forEach(input => {
                if (input.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
                    valid = false;
                    showFieldError(input, 'Enter a valid email address.');
                }
            });

            // Password minimum length
            form.querySelectorAll('input[data-minlength]').forEach(input => {
                const min = parseInt(input.dataset.minlength, 10);
                if (input.value && input.value.length < min) {
                    valid = false;
                    showFieldError(input, `Minimum ${min} characters.`);
                }
            });

            // Password match
            const pw  = form.querySelector('input[name="password"]');
            const pw2 = form.querySelector('input[name="confirm_password"]');
            if (pw && pw2 && pw.value !== pw2.value) {
                valid = false;
                showFieldError(pw2, 'Passwords do not match.');
            }

            // Price positive number
            form.querySelectorAll('input[data-positive]').forEach(input => {
                if (input.value && (isNaN(input.value) || parseFloat(input.value) < 0)) {
                    valid = false;
                    showFieldError(input, 'Enter a positive number.');
                }
            });

            if (!valid) e.preventDefault();
        });
    });

    function showFieldError(input, msg) {
        const err = document.createElement('div');
        err.className = 'field-error';
        err.style.color = '#dc2626';
        err.style.fontSize = '.8rem';
        err.style.marginTop = '2px';
        err.textContent = msg;
        input.parentNode.appendChild(err);
        input.style.borderColor = '#dc2626';
    }

    /* ── Image preview on file select ───────────────── */
    const imageInput = document.getElementById('listing_images');
    const preview    = document.getElementById('image-preview');
    if (imageInput && preview) {
        imageInput.addEventListener('change', () => {
            preview.innerHTML = '';
            const files = imageInput.files;
            if (files.length > 5) {
                alert('Maximum 5 images allowed.');
                imageInput.value = '';
                return;
            }
            Array.from(files).forEach(file => {
                if (!file.type.startsWith('image/')) return;
                const reader = new FileReader();
                reader.onload = e => {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.style.width = '100px';
                    img.style.height = '100px';
                    img.style.objectFit = 'cover';
                    img.style.borderRadius = '6px';
                    preview.appendChild(img);
                };
                reader.readAsDataURL(file);
            });
        });
    }

    /* ── Gallery thumbnail click ────────────────────── */
    document.querySelectorAll('.listing-gallery-thumbs img').forEach(thumb => {
        thumb.addEventListener('click', () => {
            const mainImg = document.getElementById('gallery-main');
            if (mainImg) {
                mainImg.src = thumb.dataset.full || thumb.src;
                document.querySelectorAll('.listing-gallery-thumbs img').forEach(t => t.classList.remove('active'));
                thumb.classList.add('active');
            }
        });
    });

    /* ── Confirm dangerous actions ──────────────────── */
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => {
            if (!confirm(el.dataset.confirm)) e.preventDefault();
        });
    });

    /* ── Browse filters – live URL update ───────────── */
    const filterForm = document.getElementById('filter-form');
    if (filterForm) {
        filterForm.querySelectorAll('select, input').forEach(el => {
            el.addEventListener('change', () => filterForm.submit());
        });
    }

    /* ── Scroll chat to bottom ──────────────────────── */
    const msgThread = document.querySelector('.msg-thread');
    if (msgThread) {
        msgThread.scrollTop = msgThread.scrollHeight;
    }

});
