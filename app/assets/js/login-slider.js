(() => {
    'use strict';

    const card = document.getElementById('authCard');
    if (!card) return;

    const loginPane = document.getElementById('loginPane');
    const registerPane = document.getElementById('registerPane');
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');

    // Mengatur perpindahan Login dan Register
    const setSlide = (mode, options = {}) => {
        const showRegister = mode === 'register';

        card.classList.toggle('is-register', showRegister);
        card.dataset.authView = showRegister ? 'register' : 'login';

        if (loginPane) {
            loginPane.setAttribute('aria-hidden', String(showRegister));
            loginPane.inert = showRegister;
        }

        if (registerPane) {
            registerPane.setAttribute('aria-hidden', String(!showRegister));
            registerPane.inert = !showRegister;
        }

        // Memindahkan fokus ke form yang sedang ditampilkan
        if (options.focus !== false) {
            window.setTimeout(() => {
                const target = document.getElementById(
                    showRegister ? 'registerName' : 'username'
                );

                if (target && !target.disabled) {
                    target.focus({ preventScroll: true });
                }
            }, 360);
        }
    };

    // Tombol Slide to Register dan Slide to Login
    card.querySelectorAll('[data-slide]').forEach((button) => {
        button.addEventListener('click', () => {
            setSlide(
                button.dataset.slide === 'register'
                    ? 'register'
                    : 'login'
            );
        });
    });

    // Mempertahankan panel yang diminta oleh PHP
    setSlide(
        card.classList.contains('is-register')
            ? 'register'
            : 'login',
        { focus: false }
    );

    // Fungsi tampil/sembunyikan password
    card.querySelectorAll('[data-password-target]').forEach((button) => {
        button.addEventListener('click', () => {
            const inputId = button.dataset.passwordTarget;
            const input = inputId
                ? document.getElementById(inputId)
                : null;

            if (!input) return;

            const reveal = input.type === 'password';

            input.type = reveal ? 'text' : 'password';

            button.classList.toggle('is-visible', reveal);

            button.setAttribute(
                'aria-pressed',
                String(reveal)
            );

            button.setAttribute(
                'aria-label',
                reveal
                    ? 'Sembunyikan password'
                    : 'Tampilkan password'
            );
        });
    });

    // Validasi password dan konfirmasi password
    const registerPassword = document.getElementById('registerPassword');
    const registerPasswordConfirm = document.getElementById(
        'registerPasswordConfirm'
    );

    const validatePasswordConfirmation = () => {
        if (!registerPassword || !registerPasswordConfirm) {
            return true;
        }

        const hasConfirmation =
            registerPasswordConfirm.value.length > 0;

        const matches =
            registerPassword.value === registerPasswordConfirm.value;

        registerPasswordConfirm.setCustomValidity(
            hasConfirmation && !matches
                ? 'Konfirmasi password tidak sama.'
                : ''
        );

        return !hasConfirmation || matches;
    };

    if (registerPassword && registerPasswordConfirm) {
        registerPassword.addEventListener(
            'input',
            validatePasswordConfirmation
        );

        registerPasswordConfirm.addEventListener(
            'input',
            validatePasswordConfirmation
        );
    }

    // Loading ketika Login atau Register dikirim
    const attachSubmitState = (
        form,
        submitButtonId,
        isRegister = false
    ) => {
        if (!form) return;

        form.addEventListener('submit', (event) => {

            // Periksa kesesuaian password saat mendaftar
            if (isRegister && !validatePasswordConfirmation()) {
                event.preventDefault();
                registerPasswordConfirm?.reportValidity();
                return;
            }

            // Validasi input HTML bawaan browser
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
                return;
            }

            const submitButton =
                document.getElementById(submitButtonId);

            if (!submitButton) return;

            submitButton.disabled = true;
            submitButton.classList.add('is-loading');

            const label = submitButton.querySelector(
                '.uw-submit-text'
            );

            if (label) {
                label.textContent = isRegister
                    ? 'CREATING ACCOUNT...'
                    : 'CHECKING...';
            }
        });
    };

    // Aktifkan loading untuk kedua form
    attachSubmitState(loginForm, 'loginSubmit');
    attachSubmitState(registerForm, 'registerSubmit', true);

    // Tombol Escape mengembalikan tampilan ke Login
    document.addEventListener('keydown', (event) => {
        if (
            event.key === 'Escape' &&
            card.classList.contains('is-register')
        ) {
            setSlide('login');
        }
    });

    // Reset loading jika halaman dibuka kembali dari browser cache
    window.addEventListener('pageshow', () => {
        [
            document.getElementById('loginSubmit'),
            document.getElementById('registerSubmit')
        ].forEach((button) => {
            if (!button) return;

            button.disabled = false;
            button.classList.remove('is-loading');
        });

        const loginLabel = document.querySelector(
            '#loginSubmit .uw-submit-text'
        );

        const registerLabel = document.querySelector(
            '#registerSubmit .uw-submit-text'
        );

        if (loginLabel) {
            loginLabel.textContent = 'SIGN IN';
        }

        if (registerLabel) {
            registerLabel.textContent = 'CREATE ACCOUNT';
        }
    });

})();