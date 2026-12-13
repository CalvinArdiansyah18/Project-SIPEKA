// Alamat API diisi otomatis oleh includes/scripts.php (window.SIPEKA_CONFIG.apiBase)
const API_BASE_PATH =
  (window.SIPEKA_CONFIG && window.SIPEKA_CONFIG.apiBase) || "/backend/api/auth";
// Akar API (satu tingkat di atas /auth): dipakai endpoint /mahasiswa/... dan /unit/...
const API_ROOT_PATH = API_BASE_PATH.replace(/\/auth\/?$/, "");

// Membaca respons server: harus JSON; jika status bukan 2xx, lempar Error berisi pesan dari server.
async function bacaRespons(res) {
  const text = await res.text();
  let data;
  try {
    data = JSON.parse(text);
  } catch (e) {
    throw new Error("Server tidak mengirim JSON:\n" + text.slice(0, 300));
  }
  if (!res.ok) {
    const err = new Error(data.message || "Terjadi kesalahan pada server.");
    err.status = res.status;
    throw err;
  }
  return data;
}

// GET ke endpoint backend. Parameter kosong dan 'all' tidak dikirim.
async function apiGet(path, params = {}) {
  const qs = new URLSearchParams();
  Object.entries(params).forEach(([k, v]) => {
    if (v !== undefined && v !== null && v !== "" && v !== "all")
      qs.append(k, v);
  });
  const url = `${API_ROOT_PATH}/${path}` + (qs.toString() ? `?${qs}` : "");
  const res = await fetch(url, { method: "GET", credentials: "include" });
  return bacaRespons(res);
}

// POST formulir (multipart/form-data, mendukung upload berkas).
// Jangan mengisi header Content-Type: browser mengaturnya sendiri beserta boundary-nya.
async function apiPostForm(path, formData) {
  const res = await fetch(`${API_ROOT_PATH}/${path}`, {
    method: "POST",
    credentials: "include",
    body: formData,
  });
  return bacaRespons(res);
}

// POST body JSON (dipakai untuk aksi seperti validasi laporan).
async function apiPostJson(path, payload = {}) {
  const res = await fetch(`${API_ROOT_PATH}/${path}`, {
    method: "POST",
    credentials: "include",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(payload),
  });
  return bacaRespons(res);
}

// Label status di UI -> parameter filter status di backend.
function statusKeParam(status) {
  const peta = {
    "Menunggu Validasi": "menunggu",
    "Dalam Penanganan": "dalam_penanganan",
    Selesai: "selesai",
    "Tidak Valid": "ditolak",
    Ditolak: "ditolak",
  };
  return peta[status] || status || "all";
}

window.sipekaAPI = {
  login: async function (usernameOrEmail, password, role) {
    try {
      const response = await fetch(`${API_BASE_PATH}/login.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include", // Wajib agar session PHP cookies tersimpan
        body: JSON.stringify({
          email: usernameOrEmail,
          password: password,
        }),
      });

      const data = await response.json();

      if (response.ok) {
        // Simpan data user ke store/local storage
        if (window.sipekaStore) {
          window.sipekaStore.setUser(data);
        }
        return {
          success: true,
          user: data,
          // Sesuaikan arah redirect berdasarkan role dari database
          redirect:
            data.role === "unit"
              ? getUnitDashboardPath(data.nama_unit, "..")
              : "../mahasiswa/dashboard.php",
        };
      } else {
        return {
          success: false,
          message:
            data.message ||
            "Login gagal. Periksa kembali email/NIM dan password.",
        };
      }
    } catch (err) {
      return {
        success: false,
        message: "Terjadi kesalahan jaringan ke server.",
      };
    }
  },

  // 2. REGISTER
  register: async function (payload) {
    try {
      const response = await fetch(`${API_BASE_PATH}/registrasi.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          nama: payload.nama,
          email: payload.email,
          password: payload.password,
          nim: payload.nim,
          program_studi: payload.program_studi,
          nomor_telepon: payload.nomor_telepon,
        }),
      });

      const data = await response.json();

      if (response.ok) {
        return {
          success: true,
          message: data.message || "Registrasi berhasil!",
          redirect: "../auth/login.php",
        };
      } else {
        return {
          success: false,
          message: data.message || "Registrasi gagal.",
        };
      }
    } catch (err) {
      return {
        success: false,
        message: "Terjadi kesalahan jaringan atau server.",
      };
    }
  },

  // 2b. LUPA PASSWORD (kirim tautan reset ke email)
  lupaPassword: async function (email) {
    try {
      const response = await fetch(`${API_BASE_PATH}/lupa-password.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({ email: email }),
      });
      const data = await response.json();
      if (response.ok) {
        return { success: true, message: data.message };
      }
      return {
        success: false,
        message: data.message || "Gagal memproses permintaan.",
      };
    } catch (err) {
      return {
        success: false,
        message: "Terjadi kesalahan jaringan ke server.",
      };
    }
  },

  // 2c. CEK VALIDITAS TOKEN RESET
  validasiReset: async function (token) {
    const response = await fetch(
      `${API_BASE_PATH}/validasi-reset.php?token=${encodeURIComponent(token)}`,
      { method: "GET", credentials: "include" },
    );
    const data = await bacaRespons(response);
    return !!data.valid;
  },

  // 2d. ATUR ULANG PASSWORD DENGAN TOKEN
  resetPassword: async function (token, password, konfirmasi) {
    try {
      const response = await fetch(`${API_BASE_PATH}/reset-password.php`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        credentials: "include",
        body: JSON.stringify({
          token: token,
          password: password,
          konfirmasi: konfirmasi,
        }),
      });
      const data = await response.json();
      if (response.ok) {
        return { success: true, message: data.message };
      }
      return {
        success: false,
        message: data.message || "Gagal mengatur ulang kata sandi.",
      };
    } catch (err) {
      return {
        success: false,
        message: "Terjadi kesalahan jaringan ke server.",
      };
    }
  },

  // 3. GET SESSION / CEK LOGIN (Menuju validasi.php)
  getSession: async function () {
    try {
      const response = await fetch(`${API_BASE_PATH}/validasi.php`, {
        method: "GET",
        credentials: "include",
      });

      if (response.ok) {
        const user = await response.json();
        if (window.sipekaStore) {
          window.sipekaStore.setUser(user);
        }
        return user;
      }
      return null;
    } catch (err) {
      return null;
    }
  },

  // 4. LOGOUT (Menuju logout.php)
  logout: async function () {
    try {
      const response = await fetch(`${API_BASE_PATH}/logout.php`, {
        method: "POST",
        credentials: "include",
      });
      const data = await response.json();
      if (window.sipekaStore) {
        window.sipekaStore.logout();
      }
      return data;
    } catch (err) {
      return { message: "Gagal melakukan logout." };
    }
  },

  // 5. DASHBOARD (data asli dari database)
  getDashboardMahasiswa: async function (limit = 5) {
    return apiGet("mahasiswa/dashboard.php", { limit });
  },

  // filter: { status: 'all|menunggu|proses|selesai|ditolak', q: 'kata kunci', page: 1, per_page: 5 }
  getDashboardUnit: async function (filter = {}) {
    return apiGet("unit/dashboard.php", {
      status: filter.status,
      q: filter.q,
      perhatian: filter.perhatian,
      page: filter.page,
      per_page: filter.per_page,
    });
  },

  // Alamat unduhan CSV rekap laporan unit 30 hari terakhir.
  // Dibuka lewat window.location agar browser mengunduh berkas.
  getRekapUnitCsvUrl: function () {
    return `${API_ROOT_PATH}/unit/rekap.php?format=csv`;
  },

  // 6. LAPORAN (data asli dari database)
  getKategoriLaporan: async function () {
    return apiGet("laporan/kategori.php");
  },

  // formData: id_kategori, judul_laporan, lokasi, tanggal_kejadian, kronologi, bukti (berkas, opsional)
  createLaporan: async function (formData) {
    return apiPostForm("laporan/create.php", formData);
  },

  // filter: { status: 'all|menunggu|proses|selesai|ditolak', q: 'kata kunci' }
  getRiwayatLaporan: async function (filter = {}) {
    return apiGet("laporan/list.php", {
      status: filter.status,
      q: filter.q,
      page: filter.page,
      per_page: filter.per_page,
    });
  },

  getDetailLaporan: async function (noTiket) {
    return apiGet("laporan/detail.php", { tiket: noTiket });
  },

  // Ubah laporan milik sendiri (hanya saat status 'menunggu').
  // data: { judul_laporan, lokasi, tanggal_kejadian, kronologi }
  updateLaporan: async function (noTiket, data) {
    return apiPostJson("laporan/update.php", { tiket: noTiket, ...data });
  },

  // Hapus laporan dari dashboard (soft delete; data tetap tersimpan untuk audit).
  deleteLaporan: async function (noTiket) {
    return apiPostJson("laporan/delete.php", { tiket: noTiket });
  },

  // Alamat berkas bukti (dilindungi: hanya pemilik laporan / unit penanggung jawab yang bisa membuka)
  // sumber: 'laporan' (bukti dari pelapor, default) atau 'penanganan' (bukti dari petugas unit)
  getBuktiUrl: function (idBukti, sumber = "laporan") {
    const extra = sumber === "penanganan" ? "&sumber=penanganan" : "";
    return `${API_ROOT_PATH}/laporan/bukti.php?id=${encodeURIComponent(idBukti)}${extra}`;
  },

  // --- STUB / LOCAL STORAGE HELPER UNTUK FITUR DASHBOARD & LAPORAN ---
  // (Bagian ini menggunakan store.js lokal agar halaman mahasiswa & unit tetap berjalan mulus)
  // Profil akun yang sedang login, langsung dari database (nama, email, telepon, ringkasan laporan).
  getProfile: async function () {
    const data = await apiGet("auth/profil.php");
    if (window.sipekaStore) {
      const lama = window.sipekaStore.getUser() || {};
      window.sipekaStore.setUser({ ...lama, ...data });
    }
    return data;
  },

  // data: { nama, nomor_telepon }. Melempar Error (pesan dari server) jika gagal.
  updateProfile: async function (data) {
    const res = await apiPostJson("auth/profil.php", data);
    if (window.sipekaStore && res.profil) {
      const lama = window.sipekaStore.getUser() || {};
      window.sipekaStore.setUser({ ...lama, ...res.profil });
    }
    return { success: true, message: res.message, profil: res.profil };
  },

  // Petugas unit menulis tanggapan untuk pelapor. Mengembalikan { message, tanggapan }.
  sendTanggapan: async function (noTiket, isi) {
    return apiPostJson("unit/tanggapan.php", { tiket: noTiket, isi: isi });
  },

  getStats: async function (unitId) {
    return window.sipekaStore
      ? window.sipekaStore.getStats(unitId)
      : { total: 0, menunggu: 0, proses: 0, selesai: 0, ditolak: 0 };
  },

  getReports: async function (filter = {}) {
    // Di area unit, daftar laporan harus datang dari backend (bukan localStorage).
    if (filter.unit && filter.unit !== "all") {
      const data = await apiGet("unit/dashboard.php", {
        status: statusKeParam(filter.status),
        q: filter.q,
      });
      return data.laporan || [];
    }
    if (!window.sipekaStore) return [];
    let reports = window.sipekaStore.getAllReports();
    if (filter.status && filter.status !== "all") {
      reports = reports.filter((r) => r.status === filter.status);
    }
    if (filter.q) {
      const q = filter.q.toLowerCase();
      reports = reports.filter(
        (r) =>
          r.no_tiket.toLowerCase().includes(q) ||
          r.judul_laporan.toLowerCase().includes(q),
      );
    }
    return reports;
  },

  getReportDetail: async function (noTiket) {
    const diAreaUnit = window.location.pathname.includes("/unit/");

    if (diAreaUnit) {
      const data = await apiGet("unit/detail.php", { tiket: noTiket });

      const laporan = data.laporan || null;

      if (laporan) {
        laporan.bukti = data.bukti || [];
        laporan.riwayat = data.riwayat || [];
        laporan.penanganan = data.penanganan || [];
        laporan.catatan_unit = data.catatan_unit || [];
      }

      return laporan;
    }

    const data = await apiGet("laporan/detail.php", { tiket: noTiket });
    return data.laporan || null;
  },

  createReport: async function (payload) {
    if (window.sipekaStore) {
      const newReport = window.sipekaStore.createReport(payload);
      return { success: true, data: newReport };
    }
    return { success: false, message: "Gagal membuat laporan" };
  },

  validateReport: async function (noTiket, action, ket) {
    return apiPostJson("unit/validasi.php", {
      tiket: noTiket,
      action: action,
      keterangan: ket,
    });
  },

  // Menyelesaikan laporan: simpan penanganan + bukti (opsional) dan ubah status jadi 'selesai' di database.
  // Melempar Error (berisi pesan dari server) jika gagal.
  resolveReport: async function (noTiket, tindakan, berkas = null) {
    const fd = new FormData();
    fd.append("tiket", noTiket);
    fd.append("keterangan", tindakan);
    if (berkas) fd.append("bukti", berkas);
    return apiPostForm("unit/selesai.php", fd);
  },
};