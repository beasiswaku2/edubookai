/**
 * Edubook AI - Authentication JavaScript
 * Handles login and register form submissions
 */

document.addEventListener('DOMContentLoaded', function () {
    // Login form
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLogin);
    }

    // Register form
    const registerForm = document.getElementById('registerForm');
    if (registerForm) {
        registerForm.addEventListener('submit', handleRegister);
    }

    // Password toggles
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', function () {
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        });
    });
});

/**
 * Handle login form submission
 */
async function handleLogin(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('.btn-auth');
    const errorEl = form.querySelector('.error-message');

    const email = form.querySelector('[name="email"]').value.trim();
    const password = form.querySelector('[name="password"]').value;

    if (!email || !password) {
        showError(errorEl, 'Email dan password harus diisi');
        return;
    }

    setLoading(btn, true);
    hideError(errorEl);

    try {
        const formData = new FormData();
        formData.append('action', 'login');
        formData.append('email', email);
        formData.append('password', password);

        const response = await fetch('api/auth.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: data.message,
                timer: 1500,
                showConfirmButton: false
            }).then(() => {
                window.location.href = data.redirect;
            });
        } else {
            showError(errorEl, data.message);
        }
    } catch (error) {
        showError(errorEl, 'Terjadi kesalahan. Silakan coba lagi.');
    } finally {
        setLoading(btn, false);
    }
}

/**
 * Handle register form submission
 */
async function handleRegister(e) {
    e.preventDefault();
    const form = e.target;
    const btn = form.querySelector('.btn-auth');
    const errorEl = form.querySelector('.error-message');

    const nama = form.querySelector('[name="nama"]').value.trim();
    const email = form.querySelector('[name="email"]').value.trim();
    const no_wa = form.querySelector('[name="no_wa"]').value.trim();
    const password = form.querySelector('[name="password"]').value;
    const confirm_password = form.querySelector('[name="confirm_password"]').value;
    const kelas = form.querySelector('[name="kelas"]').value;
    const referral_code = form.querySelector('[name="referral_code"]').value.trim();

    // Validation
    if (!nama || !email || !password || !kelas) {
        showError(errorEl, 'Nama, email, password, dan kelas harus diisi');
        return;
    }

    if (password.length < 6) {
        showError(errorEl, 'Password minimal 6 karakter');
        return;
    }

    if (password !== confirm_password) {
        showError(errorEl, 'Konfirmasi password tidak sama');
        return;
    }

    setLoading(btn, true);
    hideError(errorEl);

    try {
        const formData = new FormData();
        formData.append('action', 'register');
        formData.append('nama', nama);
        formData.append('email', email);
        formData.append('no_wa', no_wa);
        formData.append('password', password);
        formData.append('confirm_password', confirm_password);
        formData.append('kelas', kelas);
        formData.append('referral_code', referral_code);

        const response = await fetch('api/auth.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Registrasi Berhasil!',
                text: data.message,
                timer: 2000,
                showConfirmButton: false
            }).then(() => {
                window.location.href = data.redirect;
            });
        } else {
            showError(errorEl, data.message);
        }
    } catch (error) {
        showError(errorEl, 'Terjadi kesalahan. Silakan coba lagi.');
    } finally {
        setLoading(btn, false);
    }
}

/**
 * Show error message
 */
function showError(el, msg) {
    if (el) {
        el.textContent = msg;
        el.classList.add('show');
    }
}

/**
 * Hide error message
 */
function hideError(el) {
    if (el) {
        el.classList.remove('show');
    }
}

/**
 * Set loading state on button
 */
function setLoading(btn, loading) {
    if (btn) {
        btn.disabled = loading;
        if (loading) {
            btn.classList.add('loading');
        } else {
            btn.classList.remove('loading');
        }
    }
}
