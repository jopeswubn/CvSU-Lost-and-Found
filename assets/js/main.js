// assets/js/main.js - client-side helpers (the server still validates everything).
// Function names use camelCase.

// Show a red message under a form field
function showFieldError(field, message) {
    clearFieldError(field);
    const note = document.createElement('div');
    note.className = 'field-error js-error';
    note.textContent = message;
    field.insertAdjacentElement('afterend', note);
}

function clearFieldError(field) {
    const next = field.nextElementSibling;
    if (next && next.classList.contains('js-error')) {
        next.remove();
    }
}

// Check required fields, min length, e-mail format and matching passwords
function validateForm(form) {
    let isValid = true;
    form.querySelectorAll('input, select, textarea').forEach(function (field) {
        clearFieldError(field);
        const value = field.value.trim();
        if (field.hasAttribute('required') && value === '') {
            showFieldError(field, 'This field is required.');
            isValid = false;
            return;
        }
        const minLength = parseInt(field.getAttribute('minlength'), 10);
        if (value !== '' && minLength && value.length < minLength) {
            showFieldError(field, 'Please enter at least ' + minLength + ' characters.');
            isValid = false;
            return;
        }
        if (field.type === 'email' && value !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
            showFieldError(field, 'Please enter a valid e-mail address.');
            isValid = false;
        }
    });

    const password = form.querySelector('input[name="password"][data-confirm-with]');
    const confirm = form.querySelector('input[name="confirm_password"]');
    if (password && confirm && password.value !== confirm.value) {
        showFieldError(confirm, 'Passwords do not match.');
        isValid = false;
    }
    return isValid;
}

// Check the chosen photo (type + size) and show a preview
function setupPhotoPreview(input) {
    const preview = document.getElementById('photoPreview');
    input.addEventListener('change', function () {
        clearFieldError(input);
        if (preview) { preview.style.display = 'none'; }
        const file = input.files[0];
        if (!file) { return; }
        const okTypes = ['image/jpeg', 'image/png'];
        if (okTypes.indexOf(file.type) === -1) {
            showFieldError(input, 'Only JPG, JPEG, and PNG photos are allowed.');
            input.value = '';
            return;
        }
        if (file.size > 2 * 1024 * 1024) {
            showFieldError(input, 'The photo must be 2MB or smaller.');
            input.value = '';
            return;
        }
        if (preview) {
            preview.src = URL.createObjectURL(file);
            preview.style.display = 'block';
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    // Forms marked with data-validate get client-side checks
    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!validateForm(form)) {
                event.preventDefault();
                const firstError = form.querySelector('.js-error');
                if (firstError) { firstError.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
            }
        });
    });

    // Photo preview
    document.querySelectorAll('input[type="file"][data-photo]').forEach(setupPhotoPreview);

    // Any form/button with data-confirm asks before submitting (delete buttons)
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
});
