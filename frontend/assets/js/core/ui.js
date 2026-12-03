/**
 * SIPEKA UI Utilities & Component Helpers
 * Menyediakan sistem Toast notification, Modal controller, dan render generator.
 */

// Toast Notifications
function showToast(message, type = 'success') {
  let toastContainer = document.getElementById('toast-container');
  if (!toastContainer) {
    toastContainer = document.createElement('div');
    toastContainer.id = 'toast-container';
    toastContainer.className = 'toast-container';
    document.body.appendChild(toastContainer);
  }

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;

  const icon = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';

  const iconEl = document.createElement('span');
  iconEl.className = 'toast-icon';
  iconEl.textContent = icon;

  const messageEl = document.createElement('span');
  messageEl.className = 'toast-message';
  messageEl.textContent = message ?? '';

  toast.append(iconEl, messageEl);
  toastContainer.appendChild(toast);

  // Trigger animation
  setTimeout(() => toast.classList.add('show'), 10);

  // Remove toast after 3.5 seconds
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
}

// Modal Controllers
function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove('active');
    document.body.style.overflow = '';
  }
}

// In-page text prompt (pengganti window.prompt bawaan browser).
// Mengembalikan Promise<string|null>: teks yang diisi, atau null bila dibatalkan.
function sipekaPrompt(options = {}) {
  const {
    title = 'Masukkan Keterangan',
    message = '',
    placeholder = '',
    confirmText = 'Simpan',
    cancelText = 'Batal',
    danger = false,
    required = true,
    maxLength = 500,
  } = options;

  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));

  return new Promise((resolve) => {
    const modalId = 'sipekaPromptModal';
    const lama = document.getElementById(modalId);
    if (lama) lama.remove();

    const modal = document.createElement('div');
    modal.className = 'modal';
    modal.id = modalId;
    modal.innerHTML = `
      <div class="modal-backdrop" data-prompt-cancel></div>
      <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="sipekaPromptTitle" style="max-width: 480px;">
        <div class="modal-header">
          <div>
            <h3 id="sipekaPromptTitle">${esc(title)}</h3>
          </div>
          <button type="button" class="modal-close-btn" data-prompt-cancel aria-label="Tutup">✕</button>
        </div>
        <div class="form-group" style="margin-bottom: 1rem;">
          <textarea class="form-input" data-prompt-input rows="4" maxlength="${Number(maxLength) || 500}"
            placeholder="${esc(placeholder)}" style="min-height: 110px;"></textarea>
          <div class="prompt-error" data-prompt-error></div>
        </div>
        <div class="prompt-actions">
          <button type="button" class="btn-primary" data-prompt-confirm
            style="width: auto; margin-top: 0; background-color: ${danger ? '#ef4444' : 'var(--accent-blue)'};">${esc(confirmText)}</button>
        </div>
      </div>
    `;
    document.body.appendChild(modal);

    const input = modal.querySelector('[data-prompt-input]');
    const errorEl = modal.querySelector('[data-prompt-error]');
    const btnConfirm = modal.querySelector('[data-prompt-confirm]');

    let selesai = false;
    const onKey = (e) => {
      if (e.key === 'Escape') {
        e.preventDefault();
        bersihkan(null);
      }
    };
    const bersihkan = (hasil) => {
      if (selesai) return;
      selesai = true;
      document.removeEventListener('keydown', onKey);
      closeModal(modalId);
      modal.remove();
      resolve(hasil);
    };

    modal.querySelectorAll('[data-prompt-cancel]').forEach((el) => {
      el.addEventListener('click', (e) => {
        // Jangan biarkan listener global ikut menutup modal lain di belakangnya.
        e.stopPropagation();
        bersihkan(null);
      });
    });

    btnConfirm.addEventListener('click', () => {
      const nilai = input.value.trim();
      if (required && nilai === '') {
        errorEl.textContent = 'Kolom ini wajib diisi.';
        errorEl.style.display = 'block';
        input.focus();
        return;
      }
      bersihkan(nilai);
    });

    input.addEventListener('input', () => {
      errorEl.style.display = 'none';
    });
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) btnConfirm.click();
    });

    document.addEventListener('keydown', onKey);
    openModal(modalId);
    setTimeout(() => input.focus(), 50);
  });
}

// Status Badge Generator
function getStatusBadge(status) {
  switch (status) {
    case 'Menunggu Validasi':
      return `<span class="badge badge-warning">Menunggu Validasi</span>`;
    case 'Dalam Penanganan':
      return `<span class="badge badge-info">Dalam Penanganan</span>`;
    case 'Selesai':
      return `<span class="badge badge-success">Selesai</span>`;
    case 'Tidak Valid':
      return `<span class="badge badge-danger">Tidak Valid</span>`;
    // Kode status dari database (enum status_laporan)
    case 'menunggu':
      return `<span class="badge badge-warning">Menunggu Validasi</span>`;
    case 'dalam_penanganan':
      return `<span class="badge badge-info">Dalam Penanganan</span>`;
    case 'selesai':
      return `<span class="badge badge-success">Selesai</span>`;
    case 'ditolak':
      return `<span class="badge badge-danger">Ditolak</span>`;
    default:
      return `<span class="badge">${status}</span>`;
  }
}

// Format Date
function formatDate(dateStr) {
  if (!dateStr) return '-';
  try {
    const d = new Date(dateStr);
    if (isNaN(d.getTime())) return dateStr;
    return d.toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric'
    });
  } catch (e) {
    return dateStr;
  }
}

// Setup Global Click Listener for Modal Closers & Mobile Drawer
document.addEventListener('DOMContentLoaded', () => {
  // Mobile Drawer Toggle
  const hamburgerBtn = document.querySelector('.hamburger-btn');
  const sidebar = document.querySelector('.app-sidebar');
  const backdrop = document.querySelector('.sidebar-backdrop');

  if (hamburgerBtn && sidebar) {
    hamburgerBtn.addEventListener('click', () => {
      sidebar.classList.toggle('active');
      if (backdrop) backdrop.classList.toggle('active');
    });
  }

  if (backdrop && sidebar) {
    backdrop.addEventListener('click', () => {
      sidebar.classList.remove('active');
      backdrop.classList.remove('active');
    });
  }
});

document.addEventListener('click', (e) => {
  if (e.target.classList.contains('modal-backdrop') || e.target.classList.contains('modal-close-btn')) {
    const activeModal = document.querySelector('.modal.active');
    if (activeModal) closeModal(activeModal.id);
  }
});