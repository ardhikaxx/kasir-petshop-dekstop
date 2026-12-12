/**
 * Pet Shop Offline Desktop POS - Core Local JavaScript Helpers
 * 100% Offline - Zero CDN, Zero Remote Calls
 */

window.PetShop = (function() {
  'use strict';

  // 1. Toast Notification System
  function ensureToastContainer() {
    let container = document.getElementById('toast-container');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  function toast(message, type = 'info', duration = 3500) {
    const container = ensureToastContainer();
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    
    // Choose icon
    let iconSvg = '';
    if (type === 'success') {
      iconSvg = '<svg width="18" height="18" fill="none" stroke="#16a34a" stroke-width="2" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>';
    } else if (type === 'error') {
      iconSvg = '<svg width="18" height="18" fill="none" stroke="#dc2626" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6M9 9l6 6"/></svg>';
    } else if (type === 'warning') {
      iconSvg = '<svg width="18" height="18" fill="none" stroke="#d97706" stroke-width="2" viewBox="0 0 24 24"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>';
    } else {
      iconSvg = '<svg width="18" height="18" fill="none" stroke="#0284c7" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/></svg>';
    }

    el.innerHTML = `
      <div style="display:flex;align-items:center;gap:0.5rem;">
        ${iconSvg}
        <span>${message}</span>
      </div>
      <button style="background:none;border:none;cursor:pointer;color:#94a3b8;font-size:16px;line-height:1;" onclick="this.parentElement.remove()">✕</button>
    `;

    container.appendChild(el);

    setTimeout(() => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(8px)';
      setTimeout(() => el.remove(), 250);
    }, duration);
  }

  // 2. Modal Controller
  function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.add('show');
      document.body.style.overflow = 'hidden';
      // Auto-focus first input if any
      const input = modal.querySelector('input:not([type=hidden]), select, textarea, button.btn-primary');
      if (input) setTimeout(() => input.focus(), 50);
    }
  }

  function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
      modal.classList.remove('show');
      if (!document.querySelector('.modal-backdrop.show')) {
        document.body.style.overflow = '';
      }
    }
  }

  // 3. Currency / Number Formatter (Indonesian Rupiah)
  function formatRupiah(amount) {
    const num = Math.round(Number(amount) || 0);
    return 'Rp ' + num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  }

  function parseRupiah(str) {
    if (typeof str === 'number') return str;
    const clean = String(str).replace(/[^0-9]/g, '');
    return parseInt(clean, 10) || 0;
  }

  // 4. Copy to Clipboard
  async function copyToClipboard(text) {
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(text);
      } else {
        // Fallback for non-https local desktop
        const textArea = document.createElement('textarea');
        textArea.value = text;
        textArea.style.position = 'fixed';
        textArea.style.left = '-9999px';
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
      }
      toast('Teks struk berhasil disalin ke clipboard!', 'success');
      return true;
    } catch (err) {
      toast('Gagal menyalin teks: ' + err.message, 'error');
      return false;
    }
  }

  // 5. Print Receipt Trigger (ESC/POS Thermal or Clean 1-Page Browser Print Fallback)
  function printReceipt() {
    const source = document.querySelector('.modal-backdrop.show .printable-area')
      || document.querySelector('.printable-area');

    if (!source) {
      window.print();
      return;
    }

    const existingRoot = document.getElementById('print-only-root');
    if (existingRoot) {
      existingRoot.remove();
    }

    const printRoot = document.createElement('div');
    printRoot.id = 'print-only-root';

    const clone = source.cloneNode(true);
    clone.removeAttribute('id');
    printRoot.appendChild(clone);
    document.body.appendChild(printRoot);
    document.body.classList.add('printing-receipt');

    let cleaned = false;
    const printMediaQuery = window.matchMedia ? window.matchMedia('print') : null;
    const onMediaChange = (mql) => {
      if (!mql.matches) {
        cleanup();
      }
    };

    const cleanup = () => {
      if (cleaned) return;
      cleaned = true;
      if (printMediaQuery && printMediaQuery.removeEventListener) {
        printMediaQuery.removeEventListener('change', onMediaChange);
      }
      document.body.classList.remove('printing-receipt');
      if (printRoot.parentNode) {
        printRoot.parentNode.removeChild(printRoot);
      }
    };

    if (printMediaQuery && printMediaQuery.addEventListener) {
      printMediaQuery.addEventListener('change', onMediaChange);
    }

    window.addEventListener('afterprint', cleanup, { once: true });
    window.print();
  }

  async function printThermalReceipt(printUrl) {
    if (!printUrl) {
      printReceipt();
      return;
    }

    try {
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      const response = await fetch(printUrl, {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken || ''
        }
      });

      const data = await response.json();
      if (!response.ok || !data.success) {
        toast(data.message || 'Gagal mencetak ke printer thermal.', 'error');
        return;
      }

      if (data.printed) {
        toast(data.message || 'Struk berhasil dicetak ke printer thermal.', 'success');
      } else if (data.fallback === 'browser') {
        printReceipt();
      }
    } catch (err) {
      toast('Gagal menghubungi layanan cetak thermal: ' + err.message, 'error');
    }
  }

  // 6. Download Thermal Receipt as High-DPI PNG Image
  function downloadReceiptImage(receiptText, transactionNumber, paperSize = '58mm') {
    if (!receiptText) {
      toast('Data teks struk belum tersedia untuk diunduh.', 'warning');
      return;
    }

    const lines = String(receiptText).replace(/\r\n/g, '\n').split('\n');
    const is80mm = paperSize === '80mm';
    const fontSize = is80mm ? 14 : 15;
    const lineHeight = is80mm ? 21 : 22;
    const paddingX = 22;
    const paddingY = 24;
    const scale = 2;

    const measureCanvas = document.createElement('canvas');
    const measureCtx = measureCanvas.getContext('2d');
    measureCtx.font = `${fontSize}px Consolas, "Courier New", monospace`;

    let maxLineWidth = is80mm ? 380 : 280;
    lines.forEach(line => {
      const w = measureCtx.measureText(line).width;
      if (w > maxLineWidth) {
        maxLineWidth = w;
      }
    });

    const width = Math.ceil(maxLineWidth + paddingX * 2);
    const height = Math.ceil(paddingY * 2 + lines.length * lineHeight);

    const canvas = document.createElement('canvas');
    canvas.width = width * scale;
    canvas.height = height * scale;

    const ctx = canvas.getContext('2d');
    ctx.scale(scale, scale);

    // Paper background
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, width, height);

    // Subtle receipt border
    ctx.strokeStyle = '#cbd5e1';
    ctx.lineWidth = 1;
    ctx.strokeRect(6, 6, width - 12, height - 12);

    ctx.fillStyle = '#0f172a';
    ctx.textBaseline = 'top';

    lines.forEach((line, idx) => {
      const trimmed = line.trim();
      const isBold = idx === 0 || trimmed.startsWith('TOTAL ') || trimmed === '*** LUNAS ***';
      ctx.font = `${isBold ? 'bold ' : ''}${fontSize}px Consolas, "Courier New", monospace`;
      ctx.fillText(line, paddingX, paddingY + idx * lineHeight);
    });

    const link = document.createElement('a');
    link.download = `struk-${transactionNumber || 'transaksi'}.png`;
    link.href = canvas.toDataURL('image/png');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    toast('Gambar struk PNG berhasil diunduh.', 'success');
  }

  // Global listeners for modals and shortcuts
  document.addEventListener('DOMContentLoaded', () => {
    // Backdrop click closes modal
    document.querySelectorAll('.modal-backdrop').forEach(modal => {
      modal.addEventListener('click', (e) => {
        if (e.target === modal) {
          modal.classList.remove('show');
          document.body.style.overflow = '';
        }
      });
    });

    // Close buttons inside modals
    document.querySelectorAll('[data-dismiss="modal"]').forEach(btn => {
      btn.addEventListener('click', () => {
        const modal = btn.closest('.modal-backdrop');
        if (modal) {
          modal.classList.remove('show');
          document.body.style.overflow = '';
        }
      });
    });

    // Escape key closes modal
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        const openModals = document.querySelectorAll('.modal-backdrop.show');
        openModals.forEach(m => m.classList.remove('show'));
        document.body.style.overflow = '';
      }
    });
  });

  return {
    toast,
    openModal,
    closeModal,
    formatRupiah,
    parseRupiah,
    copyToClipboard,
    printReceipt,
    printThermalReceipt,
    downloadReceiptImage
  };
})();
