/* ======================================================================
   script.js - basic JavaScript for HAMS
   - Mobile sidebar toggle
   - Password visibility toggle
   - Confirm dialogs (delete/cancel/restore)
   - Client-side form validation
   - Auto-disable past dates on appointment booking
   ====================================================================== */

(function () {
    'use strict';

    /* ---------- Mobile sidebar ---------- */
    function initSidebar() {
        var toggle = document.getElementById('menuToggle');
        var sidebar = document.getElementById('sidebar');
        if (!toggle || !sidebar) return;

        // Build a backdrop element dynamically
        var backdrop = document.createElement('div');
        backdrop.className = 'sidebar-backdrop';
        document.body.appendChild(backdrop);

        function open() {
            sidebar.classList.add('is-open');
            backdrop.classList.add('is-open');
        }
        function close() {
            sidebar.classList.remove('is-open');
            backdrop.classList.remove('is-open');
        }

        toggle.addEventListener('click', open);
        backdrop.addEventListener('click', close);
    }

    /* ---------- Password visibility toggle ---------- */
    function initPasswordToggles() {
        document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var targetId = btn.getAttribute('data-pw-toggle');
                var input = document.getElementById(targetId);
                if (!input) return;
                if (input.type === 'password') {
                    input.type = 'text';
                    btn.textContent = 'Hide';
                } else {
                    input.type = 'password';
                    btn.textContent = 'Show';
                }
            });
        });
    }

    /* ---------- Confirmation handlers ---------- */
    function initConfirmHandlers() {
        // Use event delegation: any element with data-confirm shows a JS confirm
        document.addEventListener('click', function (e) {
            var el = e.target.closest('[data-confirm]');
            if (!el) return;

            var msg = el.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(msg)) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });
    }

    /* ---------- Appointment date: prevent past dates ---------- */
    function initDateRestriction() {
        var dateInputs = document.querySelectorAll('input[data-future-only]');
        var today = new Date().toISOString().split('T')[0];
        dateInputs.forEach(function (input) {
            input.setAttribute('min', today);
        });
    }

    /* ---------- Form validation ---------- */
    function initFormValidation() {
        var forms = document.querySelectorAll('form[data-validate]');
        forms.forEach(function (form) {
            form.addEventListener('submit', function (e) {
                // Required fields
                var ok = true;
                form.querySelectorAll('[required]').forEach(function (field) {
                    if (!field.value.trim()) {
                        ok = false;
                        markError(field, 'This field is required.');
                    } else {
                        clearError(field);
                    }
                });

                // Email fields
                form.querySelectorAll('input[type="email"][data-email]').forEach(function (field) {
                    if (field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
                        ok = false;
                        markError(field, 'Please enter a valid email address.');
                    }
                });

                // Phone fields (10-15 digits, optional +)
                form.querySelectorAll('input[data-phone]').forEach(function (field) {
                    if (field.value && !/^\+?[0-9]{10,15}$/.test(field.value)) {
                        ok = false;
                        markError(field, 'Phone must be 10-15 digits.');
                    }
                });

                // Password match fields
                var pw = form.querySelector('[data-pw-match-source]');
                if (pw) {
                    var confirm = form.querySelector('[data-pw-match-target]');
                    if (pw && confirm && pw.value !== confirm.value) {
                        ok = false;
                        markError(confirm, 'Passwords do not match.');
                    }
                }

                // Password strength (basic): at least 8 chars
                form.querySelectorAll('input[data-pw-strength]').forEach(function (field) {
                    if (field.value && field.value.length < 8) {
                        ok = false;
                        markError(field, 'Password must be at least 8 characters.');
                    }
                });

                if (!ok) {
                    e.preventDefault();
                }
            });
        });
    }

    function markError(field, msg) {
        clearError(field);
        var err = document.createElement('div');
        err.className = 'error';
        err.textContent = msg;
        field.parentNode.appendChild(err);
        field.style.borderColor = '#dc2626';
    }

    function clearError(field) {
        var sib = field.parentNode.querySelector('.error');
        if (sib) sib.parentNode.removeChild(sib);
        field.style.borderColor = '';
    }

    /* ---------- Boot ---------- */
    document.addEventListener('DOMContentLoaded', function () {
        initSidebar();
        initPasswordToggles();
        initConfirmHandlers();
        initDateRestriction();
        initFormValidation();
    });

    /* ---------- Auto-dismiss alerts after 5s (optional UX nicety) ---------- */
    document.addEventListener('DOMContentLoaded', function () {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function (a) {
            setTimeout(function () {
                a.style.transition = 'opacity 0.5s';
                a.style.opacity = '0';
                setTimeout(function () { if (a.parentNode) a.parentNode.removeChild(a); }, 500);
            }, 5000);
        });
    });

})();
