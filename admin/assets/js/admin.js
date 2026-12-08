/**
 * NØVA Fashion Wear — Admin Panel JavaScript
 */

'use strict';

/* ============================================================
   SIDEBAR TOGGLE
   ============================================================ */
(function () {
  const sidebar   = document.getElementById('adminSidebar');
  const mainArea  = document.getElementById('adminMain');
  const toggleBtn = document.getElementById('sidebarToggle');
  const overlay   = document.getElementById('sidebarOverlay');

  if (!sidebar) return;

  const isMobile = () => window.innerWidth <= 992;

  function openSidebar() {
    sidebar.classList.add('mobile-open');
    if (overlay) overlay.classList.add('active');
  }

  function closeSidebar() {
    sidebar.classList.remove('mobile-open');
    if (overlay) overlay.classList.remove('active');
  }

  function toggleDesktop() {
    sidebar.classList.toggle('collapsed');
    if (mainArea) mainArea.classList.toggle('expanded');
    localStorage.setItem('nova_sidebar_collapsed', sidebar.classList.contains('collapsed'));
  }

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      if (isMobile()) {
        sidebar.classList.contains('mobile-open') ? closeSidebar() : openSidebar();
      } else {
        toggleDesktop();
      }
    });
  }

  if (overlay) {
    overlay.addEventListener('click', closeSidebar);
  }

  // Restore state
  const wasCollapsed = localStorage.getItem('nova_sidebar_collapsed') === 'true';
  if (wasCollapsed && !isMobile()) {
    sidebar.classList.add('collapsed');
    if (mainArea) mainArea.classList.add('expanded');
  }

  window.addEventListener('resize', () => {
    if (!isMobile()) closeSidebar();
  });
})();

/* ============================================================
   CONFIRM DELETE
   ============================================================ */
document.addEventListener('click', function (e) {
  const btn = e.target.closest('[data-confirm]');
  if (!btn) return;
  const msg = btn.getAttribute('data-confirm') || 'Are you sure you want to delete this item?';
  if (!confirm(msg)) e.preventDefault();
});

/* ============================================================
   AUTO-DISMISS ALERTS
   ============================================================ */
document.querySelectorAll('.alert-admin[data-auto-dismiss]').forEach(function (el) {
  const ms = parseInt(el.getAttribute('data-auto-dismiss')) || 4000;
  setTimeout(() => {
    el.style.opacity = '0';
    el.style.transition = 'opacity 0.5s';
    setTimeout(() => el.remove(), 500);
  }, ms);
});

/* ============================================================
   SLUG AUTO-GENERATION
   ============================================================ */
(function () {
  const nameInput = document.getElementById('productName') || document.getElementById('categoryName');
  const slugInput = document.getElementById('productSlug') || document.getElementById('categorySlug');
  if (!nameInput || !slugInput) return;

  let userEditedSlug = false;

  slugInput.addEventListener('input', () => { userEditedSlug = true; });

  nameInput.addEventListener('input', function () {
    if (userEditedSlug) return;
    slugInput.value = this.value
      .toLowerCase()
      .replace(/[^\w\s-]/g, '')
      .replace(/[\s_]+/g, '-')
      .replace(/^-+|-+$/g, '');
  });
})();

/* ============================================================
   PRODUCT VARIANT ROWS
   ============================================================ */
(function () {
  const tbody  = document.getElementById('variantsTbody');
  const addBtn = document.getElementById('addVariantRow');
  if (!tbody || !addBtn) return;

  let rowIndex = tbody.querySelectorAll('tr').length;

  addBtn.addEventListener('click', function () {
    const tr = document.createElement('tr');
    tr.innerHTML = buildVariantRow(rowIndex);
    tbody.appendChild(tr);
    rowIndex++;
    attachRemoveListener(tr.querySelector('.btn-remove-variant'));
  });

  tbody.querySelectorAll('.btn-remove-variant').forEach(attachRemoveListener);

  function attachRemoveListener(btn) {
    if (!btn) return;
    btn.addEventListener('click', function () {
      const rows = tbody.querySelectorAll('tr');
      if (rows.length <= 1) { alert('At least one variant is required.'); return; }
      this.closest('tr').remove();
    });
  }

  function buildVariantRow(idx) {
    const sizes  = window.NOVA_SIZES  || [];
    const colors = window.NOVA_COLORS || [];

    const sizeOptions  = sizes.map(s  => `<option value="${s.id}">${s.name}</option>`).join('');
    const colorOptions = colors.map(c => `<option value="${c.id}">${c.name}</option>`).join('');

    return `
      <td>
        <select name="variants[${idx}][size_id]" class="form-select" required>
          <option value="">Select Size</option>
          ${sizeOptions}
        </select>
      </td>
      <td>
        <select name="variants[${idx}][color_id]" class="form-select" required>
          <option value="">Select Color</option>
          ${colorOptions}
        </select>
      </td>
      <td><input type="text" name="variants[${idx}][sku]" class="form-control" placeholder="SKU-001" required></td>
      <td><input type="number" name="variants[${idx}][stock_quantity]" class="form-control" value="0" min="0" required></td>
      <td><input type="number" name="variants[${idx}][additional_price]" class="form-control" value="0.00" min="0" step="0.01"></td>
      <td><button type="button" class="btn-remove-variant" title="Remove"><i class="fas fa-times"></i></button></td>
    `;
  }
})();

/* ============================================================
   IMAGE UPLOAD PREVIEW
   ============================================================ */
(function () {
  const fileInput  = document.getElementById('productImages');
  const previewBox = document.getElementById('imagePreviews');
  const uploadArea = document.getElementById('uploadArea');
  if (!fileInput || !previewBox) return;

  fileInput.addEventListener('change', handleFiles);

  if (uploadArea) {
    uploadArea.addEventListener('click', () => fileInput.click());
    uploadArea.addEventListener('dragover', e => { e.preventDefault(); uploadArea.classList.add('drag-over'); });
    uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('drag-over'));
    uploadArea.addEventListener('drop', e => {
      e.preventDefault();
      uploadArea.classList.remove('drag-over');
      fileInput.files = e.dataTransfer.files;
      handleFiles();
    });
  }

  function handleFiles() {
    previewBox.innerHTML = '';
    Array.from(fileInput.files).forEach(file => {
      if (!file.type.startsWith('image/')) return;
      const reader = new FileReader();
      reader.onload = function (e) {
        const div = document.createElement('div');
        div.className = 'image-preview-item';
        div.innerHTML = `
          <img src="${e.target.result}" alt="preview">
          <button type="button" class="remove-preview" title="Remove"><i class="fas fa-times"></i></button>
        `;
        div.querySelector('.remove-preview').addEventListener('click', () => div.remove());
        previewBox.appendChild(div);
      };
      reader.readAsDataURL(file);
    });
  }
})();

/* ============================================================
   INLINE ORDER STATUS UPDATE (AJAX)
   ============================================================ */
document.querySelectorAll('.order-status-select').forEach(function (sel) {
  sel.addEventListener('change', function () {
    const orderId = this.getAttribute('data-order-id');
    const newStatus = this.value;
    const original  = this.getAttribute('data-original');

    fetch('../ajax/update_order_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ order_id: orderId, status: newStatus })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        this.setAttribute('data-original', newStatus);
        showToast('Order status updated successfully', 'success');
      } else {
        this.value = original;
        showToast(data.message || 'Failed to update status', 'error');
      }
    })
    .catch(() => {
      this.value = original;
      showToast('Network error. Please try again.', 'error');
    });
  });
});

/* ============================================================
   INLINE CUSTOMER TOGGLE (AJAX)
   ============================================================ */
document.querySelectorAll('.customer-toggle-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const userId  = this.getAttribute('data-user-id');
    const current = this.getAttribute('data-status');
    const newStatus = current === '1' ? '0' : '1';

    fetch('../ajax/toggle_customer_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ user_id: userId, is_active: newStatus })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        this.setAttribute('data-status', newStatus);
        const badge = this.closest('tr')?.querySelector('.customer-status-badge');
        if (badge) {
          badge.className = 'badge-status ' + (newStatus === '1' ? 'badge-active' : 'badge-blocked');
          badge.textContent = newStatus === '1' ? 'Active' : 'Blocked';
        }
        this.textContent = newStatus === '1' ? 'Block' : 'Unblock';
        showToast('Customer status updated', 'success');
      } else {
        showToast(data.message || 'Update failed', 'error');
      }
    })
    .catch(() => showToast('Network error', 'error'));
  });
});

/* ============================================================
   INLINE STOCK UPDATE (AJAX)
   ============================================================ */
document.querySelectorAll('.stock-save-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const variantId = this.getAttribute('data-variant-id');
    const input     = document.querySelector(`.inline-stock-input[data-variant-id="${variantId}"]`);
    if (!input) return;
    const qty = parseInt(input.value);
    if (isNaN(qty) || qty < 0) { showToast('Invalid stock quantity', 'error'); return; }

    fetch('../ajax/update_stock.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ variant_id: variantId, stock_quantity: qty })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast('Stock updated', 'success');
        const cell = input.closest('td');
        updateStockClass(input, qty);
      } else {
        showToast(data.message || 'Update failed', 'error');
      }
    })
    .catch(() => showToast('Network error', 'error'));
  });
});

function updateStockClass(el, qty) {
  el.classList.remove('stock-critical', 'stock-low', 'stock-ok');
  if (qty < 5) el.classList.add('stock-critical');
  else if (qty < 10) el.classList.add('stock-low');
  else el.classList.add('stock-ok');
}

/* ============================================================
   TOAST NOTIFICATIONS
   ============================================================ */
function showToast(message, type = 'success') {
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(container);
  }

  const colors = {
    success: '#28a745',
    error:   '#dc3545',
    warning: '#ffc107',
    info:    '#17a2b8'
  };

  const icons = {
    success: 'fa-check-circle',
    error:   'fa-exclamation-circle',
    warning: 'fa-exclamation-triangle',
    info:    'fa-info-circle'
  };

  const toast = document.createElement('div');
  toast.style.cssText = `
    background:#fff; border-left:4px solid ${colors[type] || colors.info};
    padding:12px 18px; border-radius:8px;
    box-shadow:0 4px 20px rgba(0,0,0,0.12);
    display:flex; align-items:center; gap:10px;
    font-size:13px; font-weight:600; color:#1a1a2e;
    max-width:320px; animation:slideIn 0.3s ease;
  `;
  toast.innerHTML = `<i class="fas ${icons[type] || 'fa-info-circle'}" style="color:${colors[type]}"></i>${message}`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transition = 'opacity 0.3s';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

/* ============================================================
   CHART.JS INITIALIZATION
   ============================================================ */
function initSalesChart(canvasId, labels, data) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || typeof Chart === 'undefined') return;
  new Chart(canvas, {
    type: 'bar',
    data: {
      labels: labels,
      datasets: [{
        label: 'Revenue ($)',
        data: data,
        backgroundColor: 'rgba(214,163,60,0.5)',
        borderColor: '#D6A33C',
        borderWidth: 2,
        borderRadius: 6,
        borderSkipped: false,
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => `$${ctx.parsed.y.toLocaleString()}` } }
      },
      scales: {
        y: {
          beginAtZero: true,
          ticks: { callback: v => '$' + v.toLocaleString() },
          grid: { color: 'rgba(0,0,0,0.05)' }
        },
        x: { grid: { display: false } }
      }
    }
  });
}

function initOrdersPieChart(canvasId, labels, data, colors) {
  const canvas = document.getElementById(canvasId);
  if (!canvas || typeof Chart === 'undefined') return;
  new Chart(canvas, {
    type: 'doughnut',
    data: {
      labels: labels,
      datasets: [{
        data: data,
        backgroundColor: colors || ['#ffc107','#17a2b8','#007bff','#6f42c1','#28a745','#dc3545'],
        borderWidth: 0,
        hoverOffset: 8
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'bottom', labels: { font: { size: 12 }, padding: 16 } }
      },
      cutout: '65%'
    }
  });
}

/* ============================================================
   DATE RANGE FILTER
   ============================================================ */
(function () {
  const form = document.getElementById('dateRangeForm');
  if (!form) return;
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    const from = form.querySelector('[name="from"]')?.value;
    const to   = form.querySelector('[name="to"]')?.value;
    if (!from || !to) { showToast('Please select both dates', 'warning'); return; }
    if (from > to) { showToast('Start date cannot be after end date', 'error'); return; }
    form.submit();
  });
})();

/* ============================================================
   STATUS PRODUCT TOGGLE (AJAX)
   ============================================================ */
document.querySelectorAll('.product-status-toggle').forEach(function (toggle) {
  toggle.addEventListener('change', function () {
    const productId = this.getAttribute('data-product-id');
    const isActive  = this.checked ? 1 : 0;

    fetch('../ajax/toggle_product_status.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ product_id: productId, is_active: isActive })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        showToast('Product status updated', 'success');
      } else {
        this.checked = !this.checked;
        showToast(data.message || 'Update failed', 'error');
      }
    })
    .catch(() => {
      this.checked = !this.checked;
      showToast('Network error', 'error');
    });
  });
});

/* ============================================================
   TOAST ANIMATION CSS
   ============================================================ */
(function () {
  if (document.getElementById('toastAnimStyle')) return;
  const style = document.createElement('style');
  style.id = 'toastAnimStyle';
  style.textContent = `
    @keyframes slideIn {
      from { transform: translateX(100%); opacity: 0; }
      to   { transform: translateX(0);   opacity: 1; }
    }
  `;
  document.head.appendChild(style);
})();

/* ============================================================
   PRINT BUTTON
   ============================================================ */
document.querySelectorAll('.btn-print').forEach(btn => {
  btn.addEventListener('click', () => window.print());
});

/* ============================================================
   COUPON CODE GENERATOR
   ============================================================ */
(function () {
  const genBtn = document.getElementById('generateCouponCode');
  const codeInput = document.getElementById('couponCode');
  if (!genBtn || !codeInput) return;
  genBtn.addEventListener('click', function () {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let code = 'NOVA';
    for (let i = 0; i < 6; i++) code += chars.charAt(Math.floor(Math.random() * chars.length));
    codeInput.value = code;
  });
})();

/* ============================================================
   ADMIN THEME TOGGLE (DARK / LIGHT)
   ============================================================ */
(function () {
  const themeBtn = document.getElementById('adminThemeToggle');
  if (!themeBtn) return;

  const moonIcon = themeBtn.querySelector('.theme-moon-icon');
  const sunIcon = themeBtn.querySelector('.theme-sun-icon');

  function updateIcons(theme) {
    if (theme === 'dark') {
      if (moonIcon) moonIcon.classList.add('d-none');
      if (sunIcon) sunIcon.classList.remove('d-none');
    } else {
      if (moonIcon) moonIcon.classList.remove('d-none');
      if (sunIcon) sunIcon.classList.add('d-none');
    }
  }

  const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
  updateIcons(currentTheme);

  themeBtn.addEventListener('click', function () {
    const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
    const newTheme = isDark ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', newTheme);
    localStorage.setItem('nova_admin_theme', newTheme);
    updateIcons(newTheme);
  });
})();
