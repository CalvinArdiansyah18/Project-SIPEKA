/**
 * Riwayat & Pelacakan Laporan
 * Halaman : content/mahasiswa/riwayat.php
 * Fungsi  : initRiwayatPage(), window.viewReportDetail()
 * Dipanggil dari main.js (router) sesuai URL halaman.
 */

// ==========================
// RIWAYAT & TRACKING PAGE
// ==========================
async function initRiwayatPage() {
    const params = new URLSearchParams(window.location.search);
    const targetTiket = params.get('tiket');

    const searchInput = document.getElementById('searchReport');
    const statusFilter = document.getElementById('statusFilter');
    const tbody = document.getElementById('riwayatTableBody');

    const PER_PAGE = 5;
    let halamanSekarang = 1;
    let totalHalaman = 1;
    const btnPrev = document.getElementById('riwayatPrevPage');
    const btnNext = document.getElementById('riwayatNextPage');
    const infoPaginasi = document.getElementById('riwayatPaginationInfo');

    function renderPaginasi(pagination) {
        totalHalaman = Math.max(1, Number(pagination && pagination.total_pages) || 1);
        halamanSekarang = Math.max(1, Math.min(totalHalaman, Number(pagination && pagination.page) || 1));
        const total = Number(pagination && pagination.total) || 0;

        if (infoPaginasi) {
            if (total === 0) {
                infoPaginasi.textContent = 'Tidak ada data';
            } else {
                const dari = (halamanSekarang - 1) * PER_PAGE + 1;
                const sampai = Math.min(total, halamanSekarang * PER_PAGE);
                infoPaginasi.textContent = `Menampilkan ${dari}–${sampai} dari ${total} laporan`;
            }
        }
        if (btnPrev) btnPrev.disabled = halamanSekarang <= 1;
        if (btnNext) btnNext.disabled = halamanSekarang >= totalHalaman;
    }

    if (params.get('success') === 'true') {
        showToast(
            'Laporan berhasil dikirim!',
            'success'
        );
    }

    let permintaanTerakhir = 0; // mencegah respons lama menimpa respons yang lebih baru

    async function loadAndRender(halamanBaru = null) {
        if (!tbody) return;

        const idPermintaan = ++permintaanTerakhir;
        if (halamanBaru !== null) halamanSekarang = Math.max(1, Number(halamanBaru) || 1);

        tbody.innerHTML = `
            <tr>
                <td colspan="7">Memuat data laporan...</td>
            </tr>
        `;

        try {
            const response =
                await window.sipekaAPI.getRiwayatLaporan({
                    q: searchInput?.value.trim() || '',
                    status: statusFilter?.value || 'all',
                    page: halamanSekarang,
                    per_page: PER_PAGE
                });

            if (idPermintaan !== permintaanTerakhir) return;

            // API mengembalikan { laporan: [...], pagination: {...} }
            const reports = response.laporan || [];

            renderPaginasi(response.pagination);

            if (reports.length === 0) {
                tbody.innerHTML = getEmptyStateHtml(
                    'Belum Ada Pengaduan',
                    'Tidak ada laporan yang sesuai.'
                );
                return;
            }

            tbody.innerHTML = reports.map(r => `
                <tr>
                    <td>
                        <strong>${escapeHtml(r.no_tiket || '-')}</strong>
                    </td>
                    <td>${escapeHtml(r.nama_kategori || '-')}</td>
                    <td>
                        <span style="font-size:0.8rem;font-weight:600">
                            ${escapeHtml(r.nama_unit || '-')}
                        </span>
                    </td>
                    <td>${escapeHtml(r.judul_laporan || '-')}</td>
                    <td>${formatDate(r.tanggal_kejadian)}</td>
                    <td>
                        ${getStatusBadge(r.status)}
                        ${getSlaBadge(r.sla_status, r.terlambat_jam)}
                    </td>
                    <td>
                        <div class="table-actions">
                            <button type="button" class="btn-detail btn-detail--track" data-tiket="${escapeHtml(r.no_tiket || '')}">Lacak Linimasa</button>
                            ${r.status === 'menunggu' ? `
                                <button type="button" class="btn-detail btn-detail--edit" data-edit-tiket="${escapeHtml(r.no_tiket || '')}">Edit</button>
                                <button type="button" class="btn-detail btn-detail--danger" data-hapus-tiket="${escapeHtml(r.no_tiket || '')}">Hapus</button>
                            ` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');

        } catch (err) {
            if (idPermintaan !== permintaanTerakhir) return;
            console.error(
                '[SIPEKA] Gagal memuat riwayat:',
                err
            );

            tbody.innerHTML = getEmptyStateHtml(
                'Gagal Memuat Riwayat',
                escapeHtml(err.message || 'Terjadi kesalahan server.')
            );
        }
    }

    // Tanggal hari ini untuk validasi tanggal kejadian pada form edit
    const hariIni = (() => {
        const d = new Date();
        return [
            d.getFullYear(),
            String(d.getMonth() + 1).padStart(2, '0'),
            String(d.getDate()).padStart(2, '0')
        ].join('-');
    })();

    // Buka modal edit laporan (hanya untuk laporan berstatus menunggu)
    async function bukaEditLaporan(noTiket) {
        try {
            const response = await window.sipekaAPI.getDetailLaporan(noTiket);
            const report = response.laporan;

            if (!report) throw new Error('Data laporan tidak ditemukan.');

            document.getElementById('editLaporanId').value = report.no_tiket || noTiket;
            document.getElementById('editLaporanTiket').textContent = `Tiket ${report.no_tiket || noTiket}`;
            document.getElementById('editJudul').value = report.judul_laporan || '';
            document.getElementById('editLokasi').value = report.lokasi || '';
            document.getElementById('editTanggal').value = (report.tanggal_kejadian || '').slice(0, 10);
            document.getElementById('editKronologi').value = report.kronologi || '';

            const tglInput = document.getElementById('editTanggal');
            if (tglInput) tglInput.max = hariIni;

            openModal('editLaporanModal');
        } catch (err) {
            showToast(err.message || 'Detail laporan tidak dapat dimuat.', 'error');
        }
    }

    // Hapus laporan dari dashboard (soft delete; data tetap tersimpan untuk audit)
    async function hapusLaporan(noTiket) {
        const yakin = window.confirm(
            `Hapus laporan ${noTiket} dari dashboard?\n\n` +
            'Data tidak dihapus permanen dan tetap tersimpan untuk keperluan audit.'
        );
        if (!yakin) return;

        try {
            const res = await window.sipekaAPI.deleteLaporan(noTiket);
            showToast(res.message || 'Laporan dihapus.', 'success');
            await loadAndRender(halamanSekarang);
        } catch (err) {
            showToast(err.message || 'Gagal menghapus laporan.', 'error');
        }
    }

    // Event delegation untuk tombol aksi pada tabel
    if (tbody) {
        tbody.addEventListener('click', event => {
            const detail = event.target.closest('[data-tiket]');
            if (detail) {
                viewReportDetail(detail.dataset.tiket);
                return;
            }

            const edit = event.target.closest('[data-edit-tiket]');
            if (edit) {
                bukaEditLaporan(edit.dataset.editTiket);
                return;
            }

            const hapus = event.target.closest('[data-hapus-tiket]');
            if (hapus) {
                hapusLaporan(hapus.dataset.hapusTiket);
            }
        });
    }

    // Submit form edit laporan
    const editForm = document.getElementById('editLaporanForm');
    if (editForm && editForm.dataset.initialized !== 'true') {
        editForm.dataset.initialized = 'true';

        editForm.addEventListener('submit', async (e) => {
            e.preventDefault();

            const tiket = document.getElementById('editLaporanId').value;
            const judul = document.getElementById('editJudul').value.trim();
            const lokasi = document.getElementById('editLokasi').value.trim();
            const tanggal = document.getElementById('editTanggal').value;
            const kronologi = document.getElementById('editKronologi').value.trim();

            if (judul.length < 10) {
                showToast('Judul minimal 10 karakter.', 'error');
                return;
            }
            if (!lokasi) {
                showToast('Lokasi kejadian wajib diisi.', 'error');
                return;
            }
            if (!tanggal) {
                showToast('Tanggal kejadian wajib diisi.', 'error');
                return;
            }
            if (tanggal > hariIni) {
                showToast('Tanggal kejadian tidak boleh lebih dari hari ini.', 'error');
                return;
            }
            if (kronologi.length < 10) {
                showToast('Kronologi minimal 10 karakter.', 'error');
                return;
            }

            const btn = document.getElementById('btnSimpanEdit');
            if (btn) btn.disabled = true;

            try {
                const res = await window.sipekaAPI.updateLaporan(tiket, {
                    judul_laporan: judul,
                    lokasi,
                    tanggal_kejadian: tanggal,
                    kronologi
                });
                showToast(res.message || 'Laporan diperbarui.', 'success');
                closeModal('editLaporanModal');
                await loadAndRender(halamanSekarang);
            } catch (err) {
                showToast(err.message || 'Gagal memperbarui laporan.', 'error');
            } finally {
                if (btn) btn.disabled = false;
            }
        });
    }

    let timerCari;
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(timerCari);
            timerCari = setTimeout(() => loadAndRender(1), 350); // pencarian baru -> halaman 1
        });
    }

    if (statusFilter) {
        statusFilter.addEventListener('change', () => loadAndRender(1)); // filter baru -> halaman 1
    }

    if (btnPrev) {
        btnPrev.addEventListener('click', () => {
            if (halamanSekarang > 1) loadAndRender(halamanSekarang - 1);
        });
    }
    if (btnNext) {
        btnNext.addEventListener('click', () => {
            if (halamanSekarang < totalHalaman) loadAndRender(halamanSekarang + 1);
        });
    }

    await loadAndRender();

    // Jika halaman dibuka dari tombol Detail dashboard
    if (targetTiket) {
        await viewReportDetail(targetTiket);
    }
}

// Ambil detail laporan langsung dari database
window.viewReportDetail = async function (noTiket) {
    try {
        const response =
            await window.sipekaAPI.getDetailLaporan(noTiket);

        // API detail mengembalikan objek dengan properti laporan
        const report = response.laporan;

        if (!report) {
            throw new Error('Data laporan tidak ditemukan.');
        }

        const modal = document.getElementById('trackingModal');
        if (!modal) {
            throw new Error('Elemen modal detail tidak ditemukan.');
        }

        document.getElementById('modalTiket').textContent =
            `Tiket ${report.no_tiket}`;

        document.getElementById('modalJudul').textContent =
            report.judul_laporan || '-';

        document.getElementById('modalKategori').textContent =
            report.nama_kategori || '-';

        document.getElementById('modalUnit').textContent =
            report.nama_unit || '-';

        document.getElementById('modalLokasi').textContent =
            report.lokasi || '-';

        document.getElementById('modalKronologi').textContent =
            report.kronologi || '-';

        document.getElementById('modalTanggal').textContent =
            report.tanggal_kejadian || '-';

        // Linimasa status dari tabel riwayat_status
        const timeline = document.getElementById('modalTimeline');
        const history = response.riwayat || [];

        if (timeline) {
            timeline.innerHTML = history.length
                ? history.map((item, index) => `
                    <div class="timeline-item">
                        <div class="timeline-dot ${index < history.length - 1 ? 'done' : ''
                    }"></div>
                        <div class="timeline-content">
                            <h5>${escapeHtml(getStatusLabel(item.status))}</h5>
                            <div class="time">
                                ${escapeHtml(formatDateTime(item.tanggal_perubahan))}
                            </div>
                        </div>
                    </div>
                `).join('')
                : '<p>Belum ada riwayat perubahan status.</p>';
        }

        // Hasil penanganan: status akhir, catatan + bukti penanganan, atau alasan penolakan
        renderHasilPenanganan(
            document.getElementById('modalHasil'),
            report,
            history,
            response.penanganan || []
        );

        // Tanggapan dari unit (penanganan sudah ditampilkan di blok "Hasil Penanganan")
        const notes = document.getElementById('modalCatatan');
        const tanggapan = (response.catatan_unit || []).filter(item => item.jenis === 'Tanggapan');

        if (notes) {
            notes.innerHTML = tanggapan.length
                ? tanggapan.map(item => `
                    <div class="tanggapan-item">
                        <p>${escapeHtml(item.isi || '-')}</p>
                        <small>
                            ${escapeHtml(item.petugas || '-')}
                            · ${escapeHtml(formatDateTime(item.waktu))}
                        </small>
                    </div>
                `).join('')
                : '<p class="bukti-kosong">Belum ada tanggapan dari unit.</p>';
        }

        openModal('trackingModal');

    } catch (err) {
        console.error(
            '[SIPEKA] Gagal memuat detail laporan:',
            err
        );

        showToast(
            err.message || 'Detail laporan tidak dapat dimuat.',
            'error'
        );
    }
};

// Mengisi blok "Hasil Penanganan" pada modal pelacakan.
//   wadah      : elemen #modalHasil
//   report     : data laporan (status terkini)
//   riwayat    : linimasa status dari riwayat_status
//   penanganan : catatan penanganan unit beserta bukti-nya
function renderHasilPenanganan(wadah, report, riwayat, penanganan) {
    if (!wadah) return;
    wadah.innerHTML = '';

    const status = report.status;
    const riwayatAkhir = [...riwayat].reverse().find(r => r.status === status) || null;

    // Ringkasan status
    const ringkasan = document.createElement('div');
    ringkasan.className = 'hasil-ringkasan';
    const pesan = {
        menunggu: 'Laporan Anda menunggu validasi dari unit penanggung jawab.',
        dalam_penanganan: 'Laporan sedang ditangani oleh unit penanggung jawab.',
        selesai: 'Penanganan laporan Anda telah selesai.',
        ditolak: 'Laporan Anda ditolak oleh unit penanggung jawab.'
    }[status] || '';
    ringkasan.innerHTML = `<span>${escapeHtml(pesan)}</span>`;
    wadah.appendChild(ringkasan);

    // Laporan ditolak: tampilkan alasan dari riwayat status
    if (status === 'ditolak') {
        const alasan = document.createElement('div');
        alasan.className = 'hasil-item';
        alasan.innerHTML = `
            <strong>Alasan Penolakan</strong>
            <p>${escapeHtml((riwayatAkhir && riwayatAkhir.keterangan) || '-')}</p>
            <small>${escapeHtml((riwayatAkhir && riwayatAkhir.diubah_oleh) || '-')}
                · ${escapeHtml(formatDateTime(riwayatAkhir && riwayatAkhir.tanggal_perubahan))}</small>
        `;
        wadah.appendChild(alasan);
        return;
    }

    if (penanganan.length === 0) {
        const kosong = document.createElement('p');
        kosong.className = 'bukti-kosong';
        kosong.textContent = status === 'selesai'
            ? 'Unit tidak mencatat rincian penanganan.'
            : 'Hasil penanganan akan tampil di sini setelah unit mencatatnya.';
        wadah.appendChild(kosong);
        return;
    }

    // Satu kartu per catatan penanganan: keterangan, petugas, waktu, dan bukti
    penanganan.forEach((p) => {
        const item = document.createElement('div');
        item.className = 'hasil-item';

        const judul = document.createElement('strong');
        judul.textContent = status === 'selesai' ? 'Tindakan Penanganan' : 'Catatan Penanganan';
        const isi = document.createElement('p');
        isi.textContent = p.keterangan || '-';
        const meta = document.createElement('small');
        meta.textContent = `${p.petugas || '-'} · ${formatDateTime(p.tanggal)}`;
        item.append(judul, isi, meta);

        const bukti = document.createElement('div');
        bukti.className = 'bukti-preview';
        const labelBukti = document.createElement('strong');
        labelBukti.textContent = 'Bukti Penanganan';
        const daftarBukti = document.createElement('div');
        bukti.append(labelBukti, daftarBukti);
        item.appendChild(bukti);
        renderDaftarBukti(daftarBukti, p.bukti, 'penanganan', 'Petugas tidak melampirkan bukti penanganan.');

        wadah.appendChild(item);
    });
}