<?php
$token = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Atur Ulang Password - SIPEKA Polinema</title>
  <?php include __DIR__ . '/../../includes/styles.php'; ?>
</head>

<body>

  <div class="auth-wrapper">
    <!-- Left Hero Side -->
    <aside class="auth-hero">
      <div class="auth-hero-header">
        <div class="logo-group">
          <div class="logo-badge-1"><img src="../../assets/images/logo/JTI.webp" class="auth-logo-img"></div>
          <div class="logo-text">
            <h1>SIPEKA</h1>
            <p>Sistem Pengaduan Kampus</p>
          </div>
        </div>
      </div>

      <div class="auth-hero-body">
        <h2>Buat Kata Sandi Baru</h2>
        <p>Gunakan kata sandi yang kuat dan mudah Anda ingat. Minimal 8 karakter dan sebaiknya berbeda dari kata sandi sebelumnya.</p>
      </div>

      <div class="auth-hero-footer">
        <div class="logo-badge-2"><img src="../../assets/images/logo/polinema.png" class="auth-logo-img"></div>
        <div class="campus-info">
          <h3>Jurusan Teknologi Informasi</h3>
          <p>Politeknik Negeri Malang</p>
        </div>
      </div>
    </aside>

    <!-- Right Form Side -->
    <main class="auth-form-side">
      <div class="auth-card">
        <header class="auth-card-header">
          <h2>Atur Ulang Password</h2>
          <p>Masukkan kata sandi baru untuk akun mahasiswa Anda.</p>
        </header>

        <div id="resetInvalid" class="auth-notice auth-notice-error" hidden>
          Tautan atur ulang tidak valid atau sudah kedaluwarsa.
          <a href="lupa-password.php">Minta tautan baru</a>.
        </div>

        <form id="resetPasswordForm" <?= $token === '' ? 'hidden' : '' ?>>
          <input type="hidden" id="resetToken" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

          <div class="form-group">
            <label for="resetPassword">Password Baru</label>
            <div class="input-password">
              <input
                type="password"
                id="resetPassword"
                name="password"
                class="form-input"
                placeholder="Minimal 8 karakter"
                autocomplete="new-password"
                required
              >
            </div>
          </div>

          <div class="form-group">
            <label for="resetConfirm">Ulangi Password Baru</label>
            <div class="input-password">
              <input
                type="password"
                id="resetConfirm"
                name="konfirmasi"
                class="form-input"
                placeholder="Ketik ulang kata sandi baru"
                autocomplete="new-password"
                required
              >
            </div>
          </div>

          <button type="submit" class="btn-primary">SIMPAN PASSWORD BARU</button>
        </form>

        <p class="auth-footer-text">
          Sudah punya password baru? <a href="login.php">Masuk ke SIPEKA</a>
        </p>
      </div>
    </main>
  </div>

  <?php include __DIR__ . '/../../includes/scripts.php'; ?>

</body>
</html>
