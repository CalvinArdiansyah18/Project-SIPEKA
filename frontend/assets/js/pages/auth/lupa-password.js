/**
 * Halaman Lupa Password
 * Halaman : content/auth/lupa-password.php
 * Fungsi  : initLupaPasswordPage()
 */
function initLupaPasswordPage() {
    const form = document.getElementById('lupaPasswordForm');
    if (!form) return;

    const notice = document.getElementById('lupaNotice');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = document.getElementById('lupaEmail').value.trim();
        const submitBtn = form.querySelector('button[type="submit"]');

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'MENGIRIM...';
        }

        const res = await window.sipekaAPI.lupaPassword(email);

        if (notice) {
            notice.hidden = false;
            notice.textContent = res.message;
            notice.classList.toggle('auth-notice-error', !res.success);
            notice.classList.toggle('auth-notice-success', res.success);
        }
        showToast(res.message, res.success ? 'success' : 'error');

        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'KIRIM TAUTAN RESET';
        }
    });
}
