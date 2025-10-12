// Main JavaScript file for Concert Tracker

// Auto-dismiss alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});

// Confirm delete actions
function confirmDelete(message) {
    return confirm(message || 'Are you sure you want to delete this item?');
}

// Show/hide organization field based on role selection
const roleSelect = document.getElementById('role');
const orgField = document.getElementById('organization-field');

if (roleSelect && orgField) {
    roleSelect.addEventListener('change', function() {
        if (this.value === 'organizer') {
            orgField.style.display = 'block';
            document.getElementById('organization_name').required = true;
        } else {
            orgField.style.display = 'none';
            document.getElementById('organization_name').required = false;
        }
    });

    // Trigger on page load
    roleSelect.dispatchEvent(new Event('change'));
}

// Form validation feedback
(function() {
    'use strict';
    const forms = document.querySelectorAll('.needs-validation');
    Array.from(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
})();
