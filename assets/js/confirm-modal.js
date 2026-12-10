/**
 * SIAP QR — Custom Modal Konfirmasi & Notifikasi
 * Menggantikan popup bawaan browser (confirm / alert) agar selaras dengan desain SIAP QR.
 */
(function () {
  if (window.SIAPModal) return;

  const STYLE_ID = 'siap-modal-styles';
  const ROOT_ID  = 'siap-modal-overlay';

  function injectStyles() {
    if (document.getElementById(STYLE_ID)) return;
    const style = document.createElement('style');
    style.id = STYLE_ID;
    style.textContent = `
      .siap-modal-overlay {
        position: fixed;
        inset: 0;
        z-index: 9999;
        background: rgba(15, 18, 34, 0.52);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.2s ease, visibility 0.2s ease;
      }
      .siap-modal-overlay.show {
        opacity: 1;
        visibility: visible;
      }
      .siap-modal-card {
        width: 100%;
        max-width: 410px;
        background: #FFFFFF;
        border: 1px solid #E4E7F0;
        border-radius: 16px;
        box-shadow: 0 24px 48px -12px rgba(27, 33, 64, 0.24);
        padding: 26px 24px 22px;
        text-align: center;
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        color: #1B2140;
        transform: scale(0.93) translateY(10px);
        transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1);
      }
      .siap-modal-overlay.show .siap-modal-card {
        transform: scale(1) translateY(0);
      }
      .siap-modal-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        margin: 0 auto 16px;
        display: flex;
        align-items: center;
        justify-content: center;
      }
      .siap-modal-icon.primary { background: #EEF0FF; color: #4F46E5; }
      .siap-modal-icon.danger  { background: #FEE2E2; color: #DC2626; }
      .siap-modal-icon.warning { background: #FEF3C7; color: #D97706; }
      .siap-modal-icon.success { background: #DCFCE7; color: #16A34A; }
      .siap-modal-title {
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 17.5px;
        font-weight: 800;
        color: #1B2140;
        margin: 0 0 8px;
        line-height: 1.3;
      }
      .siap-modal-msg {
        font-size: 13.5px;
        color: #6B7280;
        line-height: 1.6;
        margin: 0 0 22px;
        word-break: break-word;
        white-space: pre-line;
      }
      .siap-modal-actions {
        display: flex;
        gap: 10px;
        justify-content: center;
      }
      .siap-modal-btn {
        flex: 1;
        padding: 11px 16px;
        border-radius: 10px;
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        font-size: 13.5px;
        font-weight: 700;
        cursor: pointer;
        border: 1.5px solid transparent;
        transition: background 0.15s ease, border-color 0.15s ease, transform 0.1s ease, box-shadow 0.15s ease;
      }
      .siap-modal-btn:active {
        transform: scale(0.98);
      }
      .siap-modal-btn.cancel {
        background: #F1F3F9;
        color: #4B5563;
        border-color: #E4E7F0;
      }
      .siap-modal-btn.cancel:hover {
        background: #E5E7EB;
        color: #1B2140;
      }
      .siap-modal-btn.primary {
        background: #4F46E5;
        color: #FFFFFF;
        box-shadow: 0 4px 14px rgba(79, 70, 229, 0.28);
      }
      .siap-modal-btn.primary:hover {
        background: #4338CA;
      }
      .siap-modal-btn.danger {
        background: #DC2626;
        color: #FFFFFF;
        box-shadow: 0 4px 14px rgba(220, 38, 38, 0.28);
      }
      .siap-modal-btn.danger:hover {
        background: #B91C1C;
      }
      .siap-modal-btn.warning {
        background: #D97706;
        color: #FFFFFF;
        box-shadow: 0 4px 14px rgba(217, 119, 6, 0.28);
      }
      .siap-modal-btn.warning:hover {
        background: #B45309;
      }
      .siap-modal-btn.success {
        background: #16A34A;
        color: #FFFFFF;
        box-shadow: 0 4px 14px rgba(22, 163, 74, 0.28);
      }
      .siap-modal-btn.success:hover {
        background: #15803D;
      }
    `;
    document.head.appendChild(style);
  }

  const ICONS = {
    danger: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>',
    warning: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>',
    success: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
    logout: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>',
    bell: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
    primary: '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>'
  };

  function getOrCreateOverlay() {
    injectStyles();
    let overlay = document.getElementById(ROOT_ID);
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = ROOT_ID;
      overlay.className = 'siap-modal-overlay';
      overlay.setAttribute('role', 'dialog');
      overlay.setAttribute('aria-modal', 'true');
      overlay.innerHTML = `
        <div class="siap-modal-card">
          <div class="siap-modal-icon primary" id="siapModalIcon"></div>
          <h3 class="siap-modal-title" id="siapModalTitle"></h3>
          <p class="siap-modal-msg" id="siapModalMsg"></p>
          <div class="siap-modal-actions" id="siapModalActions"></div>
        </div>
      `;
      document.body.appendChild(overlay);
    }
    return overlay;
  }

  function showModal(opts) {
    return new Promise((resolve) => {
      const overlay   = getOrCreateOverlay();
      const iconEl    = overlay.querySelector('#siapModalIcon');
      const titleEl   = overlay.querySelector('#siapModalTitle');
      const msgEl     = overlay.querySelector('#siapModalMsg');
      const actionsEl = overlay.querySelector('#siapModalActions');

      const type = opts.type || 'primary';
      const iconKey = opts.icon || type;

      iconEl.className = 'siap-modal-icon ' + type;
      iconEl.innerHTML = ICONS[iconKey] || ICONS.primary;
      titleEl.textContent = opts.title || 'Konfirmasi';
      msgEl.textContent   = opts.message || '';

      actionsEl.innerHTML = '';

      let closed = false;
      function close(result) {
        if (closed) return;
        closed = true;
        overlay.classList.remove('show');
        document.removeEventListener('keydown', onKeyDown);
        overlay.removeEventListener('click', onBackdropClick);
        setTimeout(() => resolve(result), 180);
      }

      function onKeyDown(e) {
        if (e.key === 'Escape') {
          close(opts.isAlert ? undefined : false);
        }
      }

      function onBackdropClick(e) {
        if (e.target === overlay) {
          close(opts.isAlert ? undefined : false);
        }
      }

      if (!opts.isAlert) {
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'siap-modal-btn cancel';
        cancelBtn.textContent = opts.cancelText || 'Batal';
        cancelBtn.addEventListener('click', () => close(false));
        actionsEl.appendChild(cancelBtn);
      }

      const confirmBtn = document.createElement('button');
      confirmBtn.type = 'button';
      confirmBtn.className = 'siap-modal-btn ' + type;
      confirmBtn.textContent = opts.confirmText || (opts.isAlert ? 'Mengerti' : 'Ya, Lanjutkan');
      confirmBtn.addEventListener('click', () => {
        // Jalankan callback sinkron di dalam user gesture (penting untuk Notification.requestPermission di HP)
        if (typeof opts.onConfirm === 'function') {
          try { opts.onConfirm(); } catch (e) {}
        }
        close(opts.isAlert ? undefined : true);
      });
      actionsEl.appendChild(confirmBtn);

      document.addEventListener('keydown', onKeyDown);
      overlay.addEventListener('click', onBackdropClick);

      requestAnimationFrame(() => {
        overlay.classList.add('show');
        confirmBtn.focus();
      });
    });
  }

  window.SIAPModal = {
    confirm(options) {
      const opts = typeof options === 'string' ? { message: options } : (options || {});
      return showModal({
        isAlert: false,
        title: opts.title || 'Konfirmasi',
        message: opts.message || 'Apakah Anda yakin ingin melanjutkan?',
        confirmText: opts.confirmText || 'Ya, Lanjutkan',
        cancelText: opts.cancelText || 'Batal',
        type: opts.type || 'primary',
        icon: opts.icon || opts.type || 'primary',
        onConfirm: opts.onConfirm
      });
    },

    alert(options) {
      const opts = typeof options === 'string' ? { message: options } : (options || {});
      return showModal({
        isAlert: true,
        title: opts.title || 'Informasi',
        message: opts.message || '',
        confirmText: opts.buttonText || 'Mengerti',
        type: opts.type || 'primary',
        icon: opts.icon || opts.type || 'primary',
        onConfirm: opts.onConfirm
      });
    },

    confirmLink(event, url, options) {
      if (event) event.preventDefault();
      this.confirm(options).then((ok) => {
        if (ok) window.location.href = url;
      });
      return false;
    },

    confirmLogout(url) {
      this.confirm({
        title: 'Keluar dari Akun?',
        message: 'Anda perlu masuk kembali untuk mengakses dashboard SIAP QR.',
        confirmText: 'Ya, Keluar',
        cancelText: 'Batal',
        type: 'danger',
        icon: 'logout'
      }).then((ok) => {
        if (ok) window.location.href = url || '../../actions/logout.php';
      });
    }
  };
})();
