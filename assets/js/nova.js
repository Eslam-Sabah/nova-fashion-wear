/**
 * NØVA Fashion Wear — Main JavaScript
 * Brand: Black | Gold #D6A33C | Silver | Cream
 */

(function () {
  'use strict';

  /* ======================================================
     UTILITY HELPERS
     ====================================================== */

  function $(selector, ctx) {
    return (ctx || document).querySelector(selector);
  }

  function $$(selector, ctx) {
    return Array.from((ctx || document).querySelectorAll(selector));
  }

  function debounce(fn, ms) {
    let t;
    return function (...args) {
      clearTimeout(t);
      t = setTimeout(() => fn.apply(this, args), ms);
    };
  }

  /* ======================================================
     TOAST NOTIFICATIONS
     ====================================================== */

  function showToast(title, message, type) {
    type = type || 'success';
    var container = $('#toast-container-nova');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container-nova';
      container.className = 'toast-container-nova';
      document.body.appendChild(container);
    }

    var icons = {
      success: '✓',
      error: '✗',
      warning: '⚠',
      info: 'ℹ'
    };

    var colors = {
      success: '#4ade80',
      error: '#f87171',
      warning: '#fbbf24',
      info: '#60c8d8'
    };

    var id = 'toast-' + Date.now();
    var toastEl = document.createElement('div');
    toastEl.id = id;
    toastEl.className = 'toast toast-nova show';
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.innerHTML =
      '<div class="toast-header">' +
      '<span style="color:' + (colors[type] || colors.success) + ';margin-right:8px;font-size:1rem">' + (icons[type] || icons.success) + '</span>' +
      '<strong class="me-auto">' + (title || 'NØVA') + '</strong>' +
      '<button type="button" class="btn-close btn-close-white ms-2 mb-1" data-bs-dismiss="toast" aria-label="Close"></button>' +
      '</div>' +
      '<div class="toast-body" style="color:#C5C7CB;font-size:.875rem">' + message + '</div>';

    container.appendChild(toastEl);

    // Auto remove
    setTimeout(function () {
      toastEl.style.opacity = '0';
      toastEl.style.transform = 'translateX(100%)';
      toastEl.style.transition = 'all 0.4s ease';
      setTimeout(function () { toastEl.remove(); }, 400);
    }, 4000);

    // Close button
    var closeBtn = toastEl.querySelector('.btn-close');
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        toastEl.remove();
      });
    }
  }

  window.showToast = showToast;

  /* ======================================================
     PAGE LOADER
     ====================================================== */

  function initLoader() {
    var loader = $('#page-loader');
    if (!loader) return;
    window.addEventListener('load', function () {
      setTimeout(function () {
        loader.classList.add('hidden');
        setTimeout(function () { loader.style.display = 'none'; }, 500);
      }, 600);
    });
  }

  /* ======================================================
     NAVBAR — SCROLL SHADOW
     ====================================================== */

  function initNavbar() {
    var navbar = $('.navbar-nova');
    if (!navbar) return;

    function onScroll() {
      if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
      } else {
        navbar.classList.remove('scrolled');
      }
    }

    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }

  /* ======================================================
     BACK TO TOP
     ====================================================== */

  function initBackToTop() {
    var btn = $('#btnBackToTop') || $('#back-to-top');
    if (!btn) return;

    window.addEventListener('scroll', function () {
      if (window.scrollY > 300) {
        btn.classList.remove('d-none');
        btn.classList.add('d-flex');
        btn.style.opacity = '1';
        btn.style.transform = 'translateY(0)';
      } else {
        btn.style.opacity = '0';
        btn.style.transform = 'translateY(15px)';
        setTimeout(function() {
          if (window.scrollY <= 300) {
            btn.classList.remove('d-flex');
            btn.classList.add('d-none');
          }
        }, 250);
      }
    }, { passive: true });

    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  }

  /* ======================================================
     SMOOTH SCROLL
     ====================================================== */

  function initSmoothScroll() {
    $$('a[href^="#"]').forEach(function (link) {
      link.addEventListener('click', function (e) {
        var target = $(link.getAttribute('href'));
        if (target) {
          e.preventDefault();
          target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      });
    });
  }

  /* ======================================================
     REVEAL ON SCROLL (Intersection Observer)
     ====================================================== */

  function initRevealOnScroll() {
    var elements = $$('.reveal');
    if (!elements.length) return;

    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('visible');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1 });

    elements.forEach(function (el) { observer.observe(el); });
  }

  /* ======================================================
     PRODUCT IMAGE GALLERY
     ====================================================== */

  function initProductGallery() {
    var mainImage = $('#product-main-image');
    if (!mainImage) return;

    $$('.product-thumb').forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        var src = thumb.dataset.src;
        if (!src) return;

        // Animate main image switch
        mainImage.style.opacity = '0';
        mainImage.style.transform = 'scale(0.98)';
        setTimeout(function () {
          mainImage.src = src;
          mainImage.style.opacity = '1';
          mainImage.style.transform = 'scale(1)';
        }, 200);

        $$('.product-thumb').forEach(function (t) { t.classList.remove('active'); });
        thumb.classList.add('active');
      });
    });

    mainImage.style.transition = 'opacity 0.2s ease, transform 0.3s ease';
  }

  /* ======================================================
     SIZE SELECTOR TOGGLE
     ====================================================== */

  function initSizeSelector() {
    $$('.size-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var group = btn.closest('.size-filter-grid, .size-selector-group');
        if (group) {
          group.querySelectorAll('.size-btn').forEach(function (b) { b.classList.remove('active'); });
        }
        btn.classList.add('active');
      });
    });
  }

  /* ======================================================
     COLOR SWATCH SELECTOR
     ====================================================== */

  function initColorSelector() {
    $$('.product-color-swatch').forEach(function (swatch) {
      swatch.addEventListener('click', function () {
        var group = swatch.closest('.color-selector');
        if (group) {
          group.querySelectorAll('.product-color-swatch').forEach(function (s) {
            s.classList.remove('selected');
          });
        }
        swatch.classList.add('selected');
      });
    });
  }

  /* ======================================================
     QUANTITY SELECTOR (+/-)
     ====================================================== */

  function initQuantitySelectors() {
    document.addEventListener('click', function (e) {
      if (e.target.classList.contains('qty-btn') || e.target.closest('.qty-btn')) {
        var btn = e.target.classList.contains('qty-btn') ? e.target : e.target.closest('.qty-btn');
        var wrapper = btn.closest('.quantity-selector');
        if (!wrapper) return;

        var input = wrapper.querySelector('.qty-input');
        if (!input) return;

        var val = parseInt(input.value) || 1;
        var min = parseInt(input.min) || 1;
        var max = parseInt(input.max) || 999;

        if (btn.dataset.action === 'minus') {
          val = Math.max(min, val - 1);
        } else if (btn.dataset.action === 'plus') {
          val = Math.min(max, val + 1);
        }

        input.value = val;
        input.dispatchEvent(new Event('change'));
      }
    });
  }

  /* ======================================================
     UPDATE CART BADGE COUNT
     ====================================================== */

  function updateCartBadge(count) {
    $$('.cart-count-badge').forEach(function (badge) {
      badge.textContent = count;
      badge.style.display = count > 0 ? 'flex' : 'none';
    });
  }

  function fetchCartCount() {
    fetch('api/cart.php?action=count', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data.count !== undefined) {
          updateCartBadge(data.count);
        }
      })
      .catch(function () {});
  }

  /* ======================================================
     ADD TO CART — AJAX
     ====================================================== */

  function initAddToCart() {
    document.addEventListener('click', function (e) {
      var btn = e.target.classList.contains('btn-add-cart') ? e.target : e.target.closest('.btn-add-cart');
      if (!btn) return;

      e.preventDefault();
      var productId = btn.dataset.productId;
      var variantId = btn.dataset.variantId;
      var qty = 1;

      // Try to get quantity from nearby selector
      var qtyInput = document.querySelector('#product-quantity, .qty-input');
      if (qtyInput) qty = parseInt(qtyInput.value) || 1;

      // Get selected size
      var sizeBtn = document.querySelector('.size-btn.active, .btn-check:checked + .btn');
      var sizeId = sizeBtn ? sizeBtn.dataset.sizeId : null;

      // Get selected color
      var colorSwatch = document.querySelector('.product-color-swatch.selected');
      var colorId = colorSwatch ? colorSwatch.dataset.colorId : null;

      var payload = {
        action: 'add',
        product_id: productId,
        variant_id: variantId,
        quantity: qty,
        size_id: sizeId,
        color_id: colorId
      };

      var originalText = btn.innerHTML;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
      btn.disabled = true;

      fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload)
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          btn.innerHTML = originalText;
          btn.disabled = false;

          if (data.success) {
            showToast('Added to Cart', data.message || 'Item added to your cart.', 'success');
            if (data.cart_count !== undefined) updateCartBadge(data.cart_count);
          } else {
            showToast('Error', data.message || 'Could not add to cart.', 'error');
          }
        })
        .catch(function () {
          btn.innerHTML = originalText;
          btn.disabled = false;
          showToast('Error', 'Something went wrong. Please try again.', 'error');
        });
    });
  }

  /* ======================================================
     WISHLIST TOGGLE — AJAX
     ====================================================== */

  function initWishlistToggle() {
    document.addEventListener('click', function (e) {
      var btn = e.target.classList.contains('wishlist-btn') ? e.target : e.target.closest('.wishlist-btn');
      if (!btn) return;

      e.preventDefault();
      var productId = btn.dataset.productId;
      var action = btn.classList.contains('active') ? 'remove' : 'add';

      fetch('api/wishlist.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: action, product_id: productId })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.success) {
            if (action === 'add') {
              btn.classList.add('active');
              showToast('Wishlist', 'Item added to your wishlist.', 'success');
            } else {
              btn.classList.remove('active');
              showToast('Wishlist', 'Item removed from wishlist.', 'info');
              // If on wishlist page, remove the card
              var card = btn.closest('.product-card, .wishlist-item-card');
              if (card) {
                card.style.transition = 'opacity 0.3s ease';
                card.style.opacity = '0';
                setTimeout(function () { card.remove(); }, 300);
              }
            }
          } else {
            if (data.redirect) {
              window.location.href = data.redirect;
            } else {
              showToast('Error', data.message || 'Could not update wishlist.', 'error');
            }
          }
        })
        .catch(function () {
          showToast('Error', 'Something went wrong.', 'error');
        });
    });
  }

  /* ======================================================
     CART QUANTITY UPDATE — AJAX
     ====================================================== */

  function initCartQuantityUpdate() {
    var debounced = debounce(function (input) {
      var cartItemId = input.dataset.cartItemId;
      var qty = parseInt(input.value);
      if (!cartItemId || isNaN(qty) || qty < 1) return;

      fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'update', cart_item_id: cartItemId, quantity: qty })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.success) {
            updateCartTotals(data);
          } else {
            showToast('Error', data.message || 'Could not update quantity.', 'error');
          }
        })
        .catch(function () {});
    }, 600);

    document.addEventListener('change', function (e) {
      if (e.target.classList.contains('cart-qty-input')) {
        debounced(e.target);
      }
    });
  }

  /* ======================================================
     CART ITEM REMOVE
     ====================================================== */

  function initCartRemove() {
    document.addEventListener('click', function (e) {
      var btn = e.target.classList.contains('btn-remove-cart') ? e.target : e.target.closest('.btn-remove-cart');
      if (!btn) return;

      e.preventDefault();
      var cartItemId = btn.dataset.cartItemId;
      if (!cartItemId) return;

      var row = btn.closest('tr');

      fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'remove', cart_item_id: cartItemId })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.success) {
            if (row) {
              row.style.transition = 'opacity 0.3s ease';
              row.style.opacity = '0';
              setTimeout(function () { row.remove(); }, 300);
            }
            updateCartTotals(data);
            if (data.cart_count !== undefined) updateCartBadge(data.cart_count);
            showToast('Cart', 'Item removed from cart.', 'info');
          }
        })
        .catch(function () {});
    });
  }

  /* ======================================================
     CART TOTALS UPDATE (Real-time DOM)
     ====================================================== */

  function updateCartTotals(data) {
    var subtotalEl = $('#cart-subtotal');
    var discountEl = $('#cart-discount');
    var shippingEl = $('#cart-shipping');
    var totalEl = $('#cart-total');

    if (subtotalEl && data.subtotal !== undefined) subtotalEl.textContent = '$' + parseFloat(data.subtotal).toFixed(2);
    if (discountEl && data.discount !== undefined) discountEl.textContent = '-$' + parseFloat(data.discount).toFixed(2);
    if (shippingEl && data.shipping !== undefined) shippingEl.textContent = data.shipping == 0 ? 'Free' : '$' + parseFloat(data.shipping).toFixed(2);
    if (totalEl && data.total !== undefined) totalEl.textContent = '$' + parseFloat(data.total).toFixed(2);

    // Update individual row total
    if (data.item_total !== undefined && data.cart_item_id) {
      var rowTotal = $('[data-item-total="' + data.cart_item_id + '"]');
      if (rowTotal) rowTotal.textContent = '$' + parseFloat(data.item_total).toFixed(2);
    }
  }

  /* ======================================================
     COUPON CODE — AJAX
     ====================================================== */

  function initCouponApply() {
    var form = $('#coupon-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var input = $('#coupon-code-input');
      if (!input || !input.value.trim()) return;

      var btn = form.querySelector('.btn-apply-coupon');
      var originalText = btn ? btn.textContent : 'Apply';
      if (btn) btn.textContent = '...';

      fetch('api/cart.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'apply_coupon', code: input.value.trim() })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (btn) btn.textContent = originalText;
          if (data.success) {
            updateCartTotals(data);
            showToast('Coupon Applied', data.message || 'Discount applied!', 'success');
          } else {
            showToast('Invalid Coupon', data.message || 'Coupon code not valid.', 'error');
          }
        })
        .catch(function () {
          if (btn) btn.textContent = originalText;
          showToast('Error', 'Could not apply coupon.', 'error');
        });
    });
  }

  /* ======================================================
     PAYMENT METHOD CARD SELECTOR
     ====================================================== */

  function initPaymentSelector() {
    $$('.payment-card input[type="radio"]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        $$('.payment-card').forEach(function (card) { card.classList.remove('selected'); });
        var card = radio.closest('.payment-card');
        if (card) card.classList.add('selected');
      });
    });

    // Select first by default
    var first = $('.payment-card input[type="radio"]');
    if (first) {
      first.checked = true;
      first.dispatchEvent(new Event('change'));
    }
  }

  /* ======================================================
     QUICK VIEW MODAL
     ====================================================== */

  function initQuickView() {
    document.addEventListener('click', function (e) {
      var btn = e.target.classList.contains('product-quick-view') ? e.target : e.target.closest('.product-quick-view');
      if (!btn) return;

      e.preventDefault();
      var productId = btn.dataset.productId;
      if (!productId) return;

      var modalEl = $('#quickViewModal');
      if (!modalEl) return;

      var body = modalEl.querySelector('.modal-body');
      if (body) {
        body.innerHTML = '<div class="text-center py-5"><div class="spinner-border" style="color:var(--gold)"></div></div>';
      }

      var modal = new bootstrap.Modal(modalEl);
      modal.show();

      fetch('api/product.php?action=quick_view&id=' + productId, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.html && body) {
            body.innerHTML = data.html;
            initQuantitySelectors();
          }
        })
        .catch(function () {
          if (body) body.innerHTML = '<p class="text-center py-5" style="color:var(--text-muted)">Could not load product.</p>';
        });
    });
  }

  /* ======================================================
     CHECKOUT FORM VALIDATION
     ====================================================== */

  function initCheckoutValidation() {
    var form = $('#checkout-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      var valid = true;

      $$('[required]', form).forEach(function (field) {
        if (!field.value.trim()) {
          field.classList.add('is-invalid');
          valid = false;
        } else {
          field.classList.remove('is-invalid');
        }
      });

      var email = form.querySelector('[type="email"]');
      if (email && email.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
        email.classList.add('is-invalid');
        valid = false;
      }

      if (!valid) {
        e.preventDefault();
        showToast('Validation Error', 'Please fill in all required fields.', 'error');
        var firstInvalid = form.querySelector('.is-invalid');
        if (firstInvalid) firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });

    // Live validation
    $$('[required]', form).forEach(function (field) {
      field.addEventListener('blur', function () {
        if (!field.value.trim()) {
          field.classList.add('is-invalid');
        } else {
          field.classList.remove('is-invalid');
          field.classList.add('is-valid');
        }
      });
    });
  }

  /* ======================================================
     PROFILE — AVATAR UPLOAD PREVIEW
     ====================================================== */

  function initAvatarUpload() {
    var input = $('#avatar-file-input');
    var preview = $('#avatar-preview');
    if (!input || !preview) return;

    input.addEventListener('change', function () {
      var file = input.files[0];
      if (!file) return;

      if (!file.type.startsWith('image/')) {
        showToast('Error', 'Please select an image file.', 'error');
        return;
      }

      var reader = new FileReader();
      reader.onload = function (ev) {
        preview.src = ev.target.result;
      };
      reader.readAsDataURL(file);
    });
  }

  /* ======================================================
     NEWSLETTER FORM
     ====================================================== */

  function initNewsletter() {
    var form = $('.newsletter-form');
    if (!form) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var input = form.querySelector('.newsletter-input');
      if (!input || !input.value.trim()) return;

      var email = input.value.trim();
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showToast('Invalid Email', 'Please enter a valid email address.', 'error');
        return;
      }

      var btn = form.querySelector('.newsletter-btn');
      var originalText = btn ? btn.textContent : 'Subscribe';
      if (btn) btn.textContent = '...';

      fetch('api/newsletter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: email })
      })
        .then(function () {
          input.value = '';
          if (btn) btn.textContent = originalText;
          showToast('Subscribed!', 'Thank you for subscribing to NØVA updates.', 'success');
        })
        .catch(function () {
          if (btn) btn.textContent = originalText;
          showToast('Subscribed!', 'Thank you for subscribing to NØVA updates.', 'success');
        });
    });
  }

  /* ======================================================
     SHOP FILTER — PRICE RANGE DISPLAY
     ====================================================== */

  function initPriceRange() {
    var slider = $('#price-range-slider');
    var minInput = $('#price-min');
    var maxInput = $('#price-max');
    if (!slider) return;

    slider.addEventListener('input', function () {
      if (maxInput) maxInput.value = slider.value;
    });
  }

  /* ======================================================
     SHOP FILTERS — AUTO SUBMIT ON CHANGE
     ====================================================== */

  function initShopFilters() {
    var filterForm = $('#filter-form');
    if (!filterForm) return;

    // Size & color filter buttons
    $$('.size-btn', filterForm).forEach(function (btn) {
      btn.addEventListener('click', function () {
        var input = filterForm.querySelector('input[name="size[]"][value="' + btn.dataset.sizeId + '"]');
        if (input) {
          input.checked = !input.checked;
          btn.classList.toggle('active', input.checked);
        }
      });
    });

    $$('.color-swatch', filterForm).forEach(function (swatch) {
      swatch.addEventListener('click', function () {
        var input = filterForm.querySelector('input[name="color[]"][value="' + swatch.dataset.colorId + '"]');
        if (input) {
          input.checked = !input.checked;
          swatch.classList.toggle('active', input.checked);
        }
      });
    });
  }

  /* ======================================================
     ADDRESS MANAGEMENT (Profile Page)
     ====================================================== */

  function initAddressActions() {
    // Set default address
    document.addEventListener('click', function (e) {
      var btn = e.target.classList.contains('btn-set-default') ? e.target : e.target.closest('.btn-set-default');
      if (!btn) return;

      var addressId = btn.dataset.addressId;
      fetch('api/profile.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'set_default_address', address_id: addressId })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.success) {
            showToast('Address Updated', 'Default address set successfully.', 'success');
            setTimeout(function () { window.location.reload(); }, 1000);
          } else {
            showToast('Error', data.message || 'Could not update address.', 'error');
          }
        });
    });

    // Delete address
    document.addEventListener('click', function (e) {
      var btn = e.target.classList.contains('btn-delete-address') ? e.target : e.target.closest('.btn-delete-address');
      if (!btn) return;

      if (!confirm('Delete this address?')) return;
      var addressId = btn.dataset.addressId;

      fetch('api/profile.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'delete_address', address_id: addressId })
      })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.success) {
            var card = btn.closest('.address-card');
            if (card) card.remove();
            showToast('Address Removed', 'Address deleted successfully.', 'info');
          }
        });
    });
  }

  /* ======================================================
     ORDER DETAIL MODAL
     ====================================================== */

  function initOrderDetailModal() {
    document.addEventListener('click', function (e) {
      var btn = e.target.classList.contains('btn-view-order') ? e.target : e.target.closest('.btn-view-order');
      if (!btn) return;

      e.preventDefault();
      var orderId = btn.dataset.orderId;
      var modalEl = $('#orderDetailModal');
      if (!modalEl) return;

      var body = modalEl.querySelector('.modal-body');
      if (body) {
        body.innerHTML = '<div class="text-center py-5"><div class="spinner-border" style="color:var(--gold)"></div></div>';
      }

      new bootstrap.Modal(modalEl).show();

      fetch('api/orders.php?action=detail&id=' + orderId, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data.html && body) {
            body.innerHTML = data.html;
          }
        })
        .catch(function () {
          if (body) body.innerHTML = '<p class="text-center text-muted py-4">Could not load order details.</p>';
        });
    });
  }

  /* ======================================================
     THEME TOGGLE (DARK / LIGHT MODE)
     ====================================================== */

  function initThemeToggle() {
    const toggleBtns = document.querySelectorAll('.btn-theme-toggle');
    if (!toggleBtns.length) return;

    function applyTheme(theme) {
      document.documentElement.setAttribute('data-theme', theme);
      localStorage.setItem('nova_theme', theme);

      toggleBtns.forEach(btn => {
        const sun = btn.querySelector('.store-theme-sun');
        const moon = btn.querySelector('.store-theme-moon');
        const text = btn.querySelector('.store-theme-text');
        if (theme === 'light') {
          if (sun) sun.classList.add('d-none');
          if (moon) moon.classList.remove('d-none');
          if (text) text.textContent = 'الوضع الداكن';
          btn.setAttribute('title', 'تفعيل الوضع الداكن / Switch to Dark Mode');
        } else {
          if (sun) sun.classList.remove('d-none');
          if (moon) moon.classList.add('d-none');
          if (text) text.textContent = 'الوضع الفاتح';
          btn.setAttribute('title', 'تفعيل الوضع الفاتح / Switch to Light Mode');
        }
      });
    }

    const currentTheme = document.documentElement.getAttribute('data-theme') || 'dark';
    applyTheme(currentTheme);

    toggleBtns.forEach(btn => {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        const activeTheme = document.documentElement.getAttribute('data-theme') || 'dark';
        const nextTheme = activeTheme === 'dark' ? 'light' : 'dark';
        applyTheme(nextTheme);
      });
    });
  }

  /* ======================================================
     INIT ALL
     ====================================================== */

  document.addEventListener('DOMContentLoaded', function () {
    initThemeToggle();
    initLoader();
    initNavbar();
    initBackToTop();
    initSmoothScroll();
    initRevealOnScroll();
    initProductGallery();
    initSizeSelector();
    initColorSelector();
    initQuantitySelectors();
    initAddToCart();
    initWishlistToggle();
    initCartQuantityUpdate();
    initCartRemove();
    initCouponApply();
    initPaymentSelector();
    initQuickView();
    initCheckoutValidation();
    initAvatarUpload();
    initNewsletter();
    initPriceRange();
    initShopFilters();
    initAddressActions();
    initOrderDetailModal();
    fetchCartCount();
  });

})();
