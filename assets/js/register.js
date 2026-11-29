/**
 * BigBang Register Form - Real-time validation
 * Uses $ framework (ES Module)
 */

const DEBOUNCE_MS = 400;
const API_USERNAME = '/api/check-username';
const API_EMAIL = '/api/check-email';

let usernameTimeout = null;
let emailTimeout = null;

let $ = null;
let helperLoaded = false;

async function init() {
    const { $: $Module } = await import('/assets/js/dev.bundle.js');
    $ = $Module;

    if (!helperLoaded) {
        await import('/assets/js/plugins/helper.js');
        helperLoaded = true;
    }

    const $form = $('#register-form');
    if ($form.length === 0) return;

    const $username = $('#username');
    const $email = $('#email');
    const $password = $('#password');
    const $passwordConfirm = $('#password_confirm');

    setupPasswordToggle($password);
    setupPasswordToggle($passwordConfirm);

    if ($username.length > 0) {
        $username.input(function() {
            clearTimeout(usernameTimeout);
            const value = this.value.trim();
            const $feedback = getFeedback($(this));

            if (value.length === 0) {
                resetField($(this), $feedback);
                return;
            }

            if (value.length < 6) {
                $.helper('error', {
                    input: $(this),
                    feedback: $feedback,
                    message: 'Mínimo 6 caracteres'
                });
                return;
            }

            if (!/^[a-zA-Z0-9_]+$/.test(value)) {
                $.helper('error', {
                    input: $(this),
                    feedback: $feedback,
                    message: 'Solo letras, números y guiones bajos'
                });
                return;
            }

            $.helper('loading', {
                feedback: $feedback,
                message: 'Comprobando disponibilidad...'
            });

            usernameTimeout = setTimeout(() => checkedInput('username', value, $feedback, $username), DEBOUNCE_MS);
        });
    }

    if ($email.length > 0) {
        $email.input(function() {
            clearTimeout(emailTimeout);
            const value = this.value.trim();
            const $feedback = getFeedback($(this));

            if (value.length === 0) {
                resetField($(this), $feedback);
                return;
            }

            if (!isValidEmail(value)) {
                $.helper('error', {
                    input: $(this),
                    feedback: $feedback,
                    message: 'Email no válido'
                });
                return;
            }

            $.helper('loading', {
                feedback: $feedback,
                message: 'Comprobando disponibilidad...'
            });

            emailTimeout = setTimeout(() => checkedInput('email', value, $feedback, $email), DEBOUNCE_MS);
        });
    }

    if ($password.length > 0) {
        $password.input(function() {
            const value = this.value;
            const $strengthBar = $('#password-strength');
            const $feedback = getFeedback($(this));

            if (value.length === 0) {
                resetField($(this), $feedback);
                if ($strengthBar.length > 0) $strengthBar.className('password-strength');
                return;
            }

            const strength = evaluatePassword(value);
            updateStrengthMeter($strengthBar, strength);
            let score = strength.score < 3;
            $.helper((score ? 'error' : 'success'), {
                input: $(this),
                feedback: $feedback,
                message: score ? strength.message : 'Contraseña segura'
            });

            if ($passwordConfirm.length > 0 && $passwordConfirm.val().length > 0) {
                checkPasswordsMatch($password, $passwordConfirm);
            }
        });
    }

    if ($passwordConfirm.length > 0) {
        $passwordConfirm.input(function() {
            if ($password.length > 0) {
                checkPasswordsMatch($password, $passwordConfirm);
            }
        });
    }
}

function setupPasswordToggle($input) {
    if ($input.length === 0) return;

    const $wrapper = $('<div>', { addClass: 'password-wrapper' });
    $input.parent().before($wrapper);
    $wrapper.append($input);

    const svgIcon = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';

    const $toggleBtn = $('<button>', {
        type: 'button',
        addClass: 'password-toggle',
        attr: { ariaLabel: 'Mostrar contraseña' },
        html: svgIcon
    });

    $wrapper.append($toggleBtn);

    $toggleBtn.click(function() {
        const isPassword = $input.nodes[0].type === 'password';
        $input.nodes[0].type = isPassword ? 'text' : 'password';
        $toggleBtn.attr('aria-label', isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
        $toggleBtn.toggleClass('active');
    });
}

function checkedInput(type = 'username', username, $feedback, $input) {
    let endpoint = (type === 'username') ? API_USERNAME : API_EMAIL;
    let sendData = (type === 'username') ? { username: username } : { email: email };
    $.post(endpoint, sendData, ({ valid, message }) => {
        $.helper((valid ? 'success' : 'error'), {
            input: $input,
            feedback: $feedback,
            message: message
        });
    }).fail(() => resetField($input, $feedback));
}

function checkPasswordsMatch($password, $confirm) {
    const $feedback = getFeedback($confirm);
    const pass = $password.val();
    const confirmVal = $confirm.val();

    if (confirmVal.length === 0) {
        resetField($confirm, $feedback);
        return;
    }

    $.helper((pass === confirmVal ? 'success' : 'error'), {
        input: $confirm,
        feedback: $feedback,
        message: (pass === confirmVal ? 'Las contraseñas coinciden' : 'Las contraseñas no coinciden')
    });
}

function evaluatePassword(password) {
    let score = 0;
    const messages = [];

    if (password.length >= 8) score++; else messages.push('mínimo 8 caracteres');
    if (password.length >= 12) score++;
    if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++; else messages.push('mayúsculas y minúsculas');
    if (/\d/.test(password)) score++; else messages.push('un número');
    if (/[^a-zA-Z0-9]/.test(password)) score++; else messages.push('un carácter especial');

    const levels = [
        { score: 0, cls: 'strength-weak', message: 'Muy débil' },
        { score: 1, cls: 'strength-weak', message: 'Débil' },
        { score: 2, cls: 'strength-fair', message: 'Aceptable' },
        { score: 3, cls: 'strength-good', message: 'Buena' },
        { score: 4, cls: 'strength-strong', message: 'Fuerte' },
        { score: 5, cls: 'strength-strong', message: 'Muy fuerte' }
    ];

    const level = levels[Math.min(score, 5)];
    if (messages.length > 0 && score < 4) {
        level.message = 'Falta: ' + messages.join(', ');
    }

    return level;
}

function updateStrengthMeter($strengthBar, strength) {
    if ($strengthBar.length === 0) return;
    $strengthBar.className('password-strength ' + strength.cls);
    $strengthBar.attr('data-label', strength.message);
}

function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

function getFeedback($input) {
    return $input.closest('.form-group').find('.field-feedback');
}

function resetField($input, $feedback) {
    $input.removeClass('field-error field-success');
    $feedback.removeClass('feedback-success feedback-error feedback-loading');
    $feedback.text('');
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
} else {
    init();
}
