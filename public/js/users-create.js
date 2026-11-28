(function () {
    'use strict';

    // Loaded by the user create/edit forms and by the account security page.
    // Every block below checks for its own hooks first, so a page only gets
    // the parts it has markup for.
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const input = document.getElementById(button.dataset.passwordToggle);

            if (!input) {
                return;
            }

            button.addEventListener('click', () => {
                const shouldShow = input.type === 'password';
                const icon = button.querySelector('i');
                const labelTarget = input.id === 'inputPasswordConfirm' ? 'password confirmation' : 'password';

                input.type = shouldShow ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(shouldShow));
                button.setAttribute('aria-label', `${shouldShow ? 'Hide' : 'Show'} ${labelTarget}`);

                icon?.classList.toggle('fa-eye', !shouldShow);
                icon?.classList.toggle('fa-eye-slash', shouldShow);
            });
        });

        // Role is a radio group of cards. Company name only applies to
        // employers, so it is hidden and unrequired for every other role; the
        // server still enforces required_if independently.
        const roleGroup = document.querySelector('[data-role-select]');
        const roleInputs = roleGroup ? roleGroup.querySelectorAll('input[name="role"]') : [];
        const employerOnly = document.querySelectorAll('[data-employer-only]');
        const checkedRole = () => roleGroup?.querySelector('input[name="role"]:checked');

        const syncEmployerFields = () => {
            const isEmployer = checkedRole()?.value === 'employer';

            employerOnly.forEach((field) => {
                field.hidden = !isEmployer;
                field.querySelectorAll('input, select, textarea').forEach((input) => {
                    input.required = isEmployer;
                });
            });
        };

        // Live preview card in the side panel.
        const preview = {
            avatar: document.querySelector('[data-preview-avatar]'),
            name: document.querySelector('[data-preview-name]'),
            email: document.querySelector('[data-preview-email]'),
            role: document.querySelector('[data-preview-role]'),
            status: document.querySelector('[data-preview-status]'),
        };
        const source = (key) => document.querySelector(`[data-preview-source="${key}"]`);
        const firstName = source('first');
        const lastName = source('last');
        const email = source('email');
        const status = source('status');

        const syncPreview = () => {
            if (preview.name && firstName && lastName) {
                const fullName = `${firstName.value.trim()} ${lastName.value.trim()}`.trim();
                preview.name.textContent = fullName || preview.name.dataset.fallback;

                // An uploaded photo (edit page) stays; otherwise show initials.
                if (preview.avatar && !preview.avatar.querySelector('img')) {
                    const initials = fullName.split(/\s+/).filter(Boolean).slice(0, 2)
                        .map((part) => part.charAt(0).toUpperCase()).join('');
                    preview.avatar.textContent = initials || preview.avatar.dataset.fallback;
                }
            }

            if (preview.email && email) {
                preview.email.textContent = email.value.trim() || preview.email.dataset.fallback;
            }

            if (preview.role) {
                const name = checkedRole()?.closest('label')?.querySelector('[data-role-name]');
                preview.role.textContent = name ? name.textContent.trim() : '—';
            }

            if (preview.status && status) {
                const option = status.options[status.selectedIndex];
                preview.status.textContent = option?.dataset.short || option?.textContent.trim() || '';
                preview.status.dataset.status = status.value;
            }
        };

        roleInputs.forEach((input) => input.addEventListener('change', () => {
            syncEmployerFields();
            syncPreview();
        }));
        [firstName, lastName, email].forEach((input) => input?.addEventListener('input', syncPreview));
        status?.addEventListener('change', syncPreview);

        if (roleGroup) {
            syncEmployerFields();
        }
        syncPreview();

        // Password checklist: mirrors RegisterController::passwordRules().
        const rules = document.querySelector('[data-pw-rules]');
        const password = document.getElementById('inputPassword');
        const confirmation = document.getElementById('inputPasswordConfirm');
        const match = document.querySelector('[data-pw-match]');

        if (rules && password) {
            const tests = {
                length: (value) => value.length >= 8,
                case: (value) => /[a-z]/.test(value) && /[A-Z]/.test(value),
                number: (value) => /\d/.test(value),
                symbol: (value) => /[^A-Za-z0-9\s]/.test(value),
            };

            const syncRules = () => {
                const value = password.value;

                rules.querySelectorAll('[data-rule]').forEach((item) => {
                    item.classList.toggle('is-met', Boolean(tests[item.dataset.rule]?.(value)));
                });

                if (match && confirmation) {
                    const show = confirmation.value.length > 0;
                    const ok = show && confirmation.value === value;

                    match.hidden = !show;
                    match.classList.toggle('is-ok', ok);
                    match.textContent = ok ? match.dataset.ok : match.dataset.bad;
                }
            };

            password.addEventListener('input', syncRules);
            confirmation?.addEventListener('input', syncRules);
            syncRules();
        }

        const errorSummary = document.querySelector('.kh-bo__errors');

        if (errorSummary) {
            errorSummary.focus();
        }
    });
})();
