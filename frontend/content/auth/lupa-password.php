<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Lupa Password - SIPEKA Polinema</title>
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
        <h2>Pulihkan Akses Akun Mahasiswa Anda</h2>
        <p>Masukkan email yang terdaftar. Kami akan mengirimkan tautan aman untuk membuat kata sandi baru di lingkungan Jurusan Teknologi Informasi Politeknik Negeri Malang.</p>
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
          <h2>Lupa Password</h2>
          <p>Masukkan email akun mahasiswa Anda. Tautan atur ulang akan dikirim ke email tersebut.</p>
        </header>

        <form id="lupaPasswordForm">
          <div class="form-group">
            <label for="lupaEmail">Email</label>
            <input
              type="email"
              id="lupaEmail"
              name="email"
              class="form-input"
              placeholder="Masukkan email akun anda"
              autocomplete="email"
              required
            >
          </div>

          <button type="submit" class="btn-primary">KIRIM TAUTAN RESET</button>
        </form>

        <div id="lupaNotice" class="auth-notice" hidden></div>

        <p class="auth-footer-text">
          Ingat password Anda? <a href="login.php">Kembali ke Login</a>
        </p>
      </div>
    </main>
  </div>

  <?php include __DIR__ . '/../../includes/scripts.php'; ?>

</body>
</html>
