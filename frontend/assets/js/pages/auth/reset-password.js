/**
 * Halaman Atur Ulang Password
 * Halaman : content/auth/reset-password.php
 * Fungsi  : initResetPasswordPage()
 */
function initResetPasswordPage() {
    const form = document.getElementById('resetPasswordForm');
    const tokenInput = document.getElementById('resetToken');
    const invalidBox = document.getElementById('resetInvalid');
    if (!form || !tokenInput) return;

    const token = tokenInput.value.trim();

    function tampilkanTidakValid() {
        form.hidden = true;
        if (invalidBox) invalidBox.hidden = false;
    }

    // Cek token sekali saat halaman dibuka.
    (async () => {
        if (!token) {
            tampilkanTidakValid();
            return;
        }
        try {
            const valid = await window.sipekaAPI.validasiReset(token);
            if (!valid) tampilkanTidakValid();
        } catch (err) {
            // Biarkan form tampil; server tetap memvalidasi saat submit.
        }
    })();

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const password = document.getElementById('resetPassword').value;
        const konfirmasi = document.getElementById('resetConfirm').value;

        if (password.length < 8) {
            showToast('Kata sandi baru minimal 8 karakter.', 'error');
            return;
        }
        if (password !== konfirmasi) {
            showToast('Konfirmasi kata sandi tidak cocok.', 'error');
            return;
        }

        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'MENYIMPAN...';
        }

        const res = await window.sipekaAPI.resetPassword(token, password, konfirmasi);

        if (res.success) {
            showToast(res.message, 'success');
            setTimeout(() => {
                window.location.href = 'login.php';
            }, 1200);
            return;
        }

        showToast(res.message, 'error');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'SIMPAN PASSWORD BARU';
        }
    });
}
