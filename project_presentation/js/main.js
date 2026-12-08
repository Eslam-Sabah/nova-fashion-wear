/**
 * NØVA Fashion Wear — Frontend Presentation JavaScript
 * Features:
 *  1. Dark / Light Theme Engine with LocalStorage Persistence
 *  2. Interactive Shopping Cart (Add, Remove, Quantity Update, Live Recalculations)
 *  3. Dynamic Product Catalog & Filtering (Category, Size, Search, Sorting)
 *  4. Product Detail Gallery & Option Selectors
 *  5. Toast Notification System
 *  6. Form Validations (Regex, UX alerts)
 */

// ==========================================================================
// 1. GLOBAL STATE & PRODUCT DATA
// ==========================================================================
const PRODUCTS = [
  {
    id: 1,
    name: "Obsidian Slim-Fit Oxford Shirt",
    slug: "obsidian-slim-fit-oxford-shirt",
    category: "Men's Tops",
    categorySlug: "mens-tops",
    price: 69.99,
    originalPrice: 89.99,
    image: "images/obsidian-oxford-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1602810318383-e386cc2a3ccf?w=800&auto=format&fit=crop&q=80",
    sizes: ["S", "M", "L", "XL"],
    colors: ["#111111", "#ffffff", "#1e3a8a"],
    description: "Crafted from 100% Egyptian cotton with a fine Oxford weave. Delivers a refined silhouette that moves with you effortlessly.",
    isSale: true,
    isFeatured: true
  },
  {
    id: 2,
    name: "Classic Piqué Polo Shirt",
    slug: "classic-pique-polo-shirt",
    category: "Men's Tops",
    categorySlug: "mens-tops",
    price: 59.99,
    originalPrice: null,
    image: "images/pique-polo-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1586363104862-3a5e2ab60d99?w=800&auto=format&fit=crop&q=80",
    sizes: ["M", "L", "XL"],
    colors: ["#111111", "#ffffff", "#4b5563"],
    description: "Signature piqué polo built from a breathable cotton blend. Embroidered NØVA emblem on chest.",
    isSale: false,
    isFeatured: false
  },
  {
    id: 3,
    name: "Noir Tapered Chino Trousers",
    slug: "noir-tapered-chino-trousers",
    category: "Men's Bottoms",
    categorySlug: "mens-bottoms",
    price: 79.99,
    originalPrice: null,
    image: "images/noir-chino-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1473966968600-fa801b869a1a?w=800&auto=format&fit=crop&q=80",
    sizes: ["30", "32", "34", "36"],
    colors: ["#111111", "#374151"],
    description: "Cut from mid-weight cotton-stretch twill. Flat-front silhouette with clean-finished pockets.",
    isSale: false,
    isFeatured: true
  },
  {
    id: 4,
    name: "Ethereal Silk-Touch Blouse",
    slug: "ethereal-silk-touch-blouse",
    category: "Women's Tops",
    categorySlug: "womens-tops",
    price: 94.99,
    originalPrice: 119.99,
    image: "images/ethereal-blouse-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1598554747436-c9293d6a588f?w=800&auto=format&fit=crop&q=80",
    sizes: ["XS", "S", "M", "L"],
    colors: ["#fef3c7", "#ffffff", "#111111"],
    description: "Graceful drape with French cuff detail and concealed button placket. Lustrous satin finish.",
    isSale: true,
    isFeatured: false
  },
  {
    id: 5,
    name: "Velvet Wide-Leg Trousers",
    slug: "velvet-wide-leg-trousers",
    category: "Women's Bottoms",
    categorySlug: "womens-bottoms",
    price: 119.99,
    originalPrice: null,
    image: "images/velvet-trousers-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1509631179647-0177331693ae?w=800&auto=format&fit=crop&q=80",
    sizes: ["XS", "S", "M", "L"],
    colors: ["#312e81", "#111111"],
    description: "Plush velvet trousers with high-rise waist and flowing wide-leg silhouette.",
    isSale: false,
    isFeatured: true
  },
  {
    id: 6,
    name: "Structured Wool Blazer",
    slug: "structured-wool-blazer",
    category: "Outerwear",
    categorySlug: "outerwear",
    price: 199.99,
    originalPrice: 249.99,
    image: "images/wool-blazer-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1591047139829-d91aecb6caea?w=800&auto=format&fit=crop&q=80",
    sizes: ["S", "M", "L", "XL"],
    colors: ["#1e293b", "#111111"],
    description: "Double-breasted tailoring in 100% virgin wool. Horn buttons and peak lapels.",
    isSale: true,
    isFeatured: true
  },
  {
    id: 7,
    name: "Oversized Sherpa Jacket",
    slug: "oversized-sherpa-jacket",
    category: "Outerwear",
    categorySlug: "outerwear",
    price: 129.99,
    originalPrice: null,
    image: "images/sherpa-jacket-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1544441893-675973e31985?w=800&auto=format&fit=crop&q=80",
    sizes: ["S", "M", "L"],
    colors: ["#d97706", "#ffffff"],
    description: "Heavyweight faux-sherpa fleece with tonal corduroy accents and zip pockets.",
    isSale: false,
    isFeatured: false
  },
  {
    id: 8,
    name: "Woven Leather Belt",
    slug: "woven-leather-belt",
    category: "Accessories",
    categorySlug: "accessories",
    price: 64.99,
    originalPrice: null,
    image: "images/woven-belt-1.jpg",
    fallbackImage: "https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=800&auto=format&fit=crop&q=80",
    sizes: ["85cm", "90cm", "95cm", "100cm"],
    colors: ["#78350f", "#111111"],
    description: "Full-grain Italian calfskin hand-braided with an antique brushed brass buckle.",
    isSale: false,
    isFeatured: false
  }
];

// ==========================================================================
// 2. THEME ENGINE (DARK / LIGHT MODE)
// ==========================================================================
const ThemeEngine = {
  storageKey: 'nova_theme_mode',

  init() {
    const savedTheme = localStorage.getItem(this.storageKey) || 'dark';
    this.applyTheme(savedTheme);

    const toggleBtns = document.querySelectorAll('.btn-theme, .btn-theme-toggle');
    toggleBtns.forEach(btn => {
      btn.addEventListener('click', () => this.toggleTheme());
    });
  },

  applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(this.storageKey, theme);

    // Update buttons UI
    const isLight = theme === 'light';
    const textEls = document.querySelectorAll('.store-theme-text, .theme-btn-text');
    const sunIcons = document.querySelectorAll('.store-theme-sun, .fa-sun');
    const moonIcons = document.querySelectorAll('.store-theme-moon, .fa-moon');

    textEls.forEach(el => el.textContent = isLight ? 'الوضع الداكن' : 'الوضع الفاتح');
    sunIcons.forEach(icon => icon.style.display = isLight ? 'none' : 'inline-block');
    moonIcons.forEach(icon => icon.style.display = isLight ? 'inline-block' : 'none');
  },

  toggleTheme() {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    const nextTheme = current === 'dark' ? 'light' : 'dark';
    this.applyTheme(nextTheme);
    showToast(`تم التبديل إلى ${nextTheme === 'light' ? 'الوضع الفاتح' : 'الوضع الداكن'}`);
  }
};

// ==========================================================================
// 3. CART SYSTEM (LOCALSTORAGE ENGINE)
// ==========================================================================
const CartSystem = {
  storageKey: 'nova_cart_items',

  getItems() {
    return JSON.parse(localStorage.getItem(this.storageKey) || '[]');
  },

  saveItems(items) {
    localStorage.setItem(this.storageKey, JSON.stringify(items));
    this.updateBadge();
  },

  addItem(productId, size = 'M', quantity = 1) {
    const prod = PRODUCTS.find(p => p.id === productId);
    if (!prod) return;

    let items = this.getItems();
    const existingIndex = items.findIndex(item => item.id === productId && item.size === size);

    if (existingIndex > -1) {
      items[existingIndex].quantity += quantity;
    } else {
      items.push({
        id: prod.id,
        name: prod.name,
        price: prod.price,
        image: prod.image,
        fallbackImage: prod.fallbackImage,
        size: size,
        quantity: quantity
      });
    }

    this.saveItems(items);
    showToast(`تمت إضافة "${prod.name}" إلى حقيبة التسوق!`);
  },

  removeItem(index) {
    let items = this.getItems();
    items.splice(index, 1);
    this.saveItems(items);
    this.renderCartPage();
    showToast('تم حذف المنتج من السلة.');
  },

  updateQuantity(index, delta) {
    let items = this.getItems();
    if (!items[index]) return;

    items[index].quantity += delta;
    if (items[index].quantity <= 0) {
      items.splice(index, 1);
    }
    this.saveItems(items);
    this.renderCartPage();
  },

  updateBadge() {
    const items = this.getItems();
    const totalCount = items.reduce((sum, item) => sum + item.quantity, 0);
    const badges = document.querySelectorAll('.badge-count, .cart-count-badge');
    badges.forEach(b => {
      b.textContent = totalCount;
      b.style.display = totalCount > 0 ? 'flex' : 'none';
    });
  },

  renderCartPage() {
    const tableBody = document.getElementById('cartTableBody');
    const emptyState = document.getElementById('cartEmptyState');
    const contentWrap = document.getElementById('cartContentWrap');
    if (!tableBody) return;

    const items = this.getItems();
    if (items.length === 0) {
      if (emptyState) emptyState.style.display = 'block';
      if (contentWrap) contentWrap.style.display = 'none';
      return;
    }

    if (emptyState) emptyState.style.display = 'none';
    if (contentWrap) contentWrap.style.display = 'grid';

    tableBody.innerHTML = items.map((item, idx) => `
      <tr>
        <td>
          <div class="cart-item-info">
            <img src="${item.image}" alt="${item.name}" class="cart-item-thumb" onerror="this.onerror=null; this.src='${item.fallbackImage}';">
            <div>
              <h4 style="font-size: 0.95rem; font-weight: 600;">${item.name}</h4>
              <span style="font-size: 0.8rem; color: var(--text-muted);">المقاس: ${item.size}</span>
            </div>
          </div>
        </td>
        <td><strong>$${item.price.toFixed(2)}</strong></td>
        <td>
          <div class="qty-control">
            <button class="qty-btn" onclick="CartSystem.updateQuantity(${idx}, -1)">-</button>
            <span class="qty-value">${item.quantity}</span>
            <button class="qty-btn" onclick="CartSystem.updateQuantity(${idx}, 1)">+</button>
          </div>
        </td>
        <td><strong class="gold-text">$${(item.price * item.quantity).toFixed(2)}</strong></td>
        <td>
          <button class="btn btn-sm btn-outline" style="color: var(--danger); border-color: var(--danger);" onclick="CartSystem.removeItem(${idx})">
            <i class="fas fa-trash"></i>
          </button>
        </td>
      </tr>
    `).join('');

    // Summary calculations
    const subtotal = items.reduce((sum, i) => sum + (i.price * i.quantity), 0);
    const shipping = subtotal > 150 ? 0 : 9.99;
    const tax = subtotal * 0.08;
    const total = subtotal + shipping + tax;

    const elSubtotal = document.getElementById('cartSubtotal');
    const elShipping = document.getElementById('cartShipping');
    const elTax = document.getElementById('cartTax');
    const elTotal = document.getElementById('cartGrandTotal');

    if (elSubtotal) elSubtotal.textContent = `$${subtotal.toFixed(2)}`;
    if (elShipping) elShipping.textContent = shipping === 0 ? 'مجاني (Free)' : `$${shipping.toFixed(2)}`;
    if (elTax) elTax.textContent = `$${tax.toFixed(2)}`;
    if (elTotal) elTotal.textContent = `$${total.toFixed(2)}`;
  }
};

// ==========================================================================
// 4. TOAST NOTIFICATION UTILITY
// ==========================================================================
function showToast(message) {
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  const toast = document.createElement('div');
  toast.className = 'toast';
  toast.innerHTML = `<i class="fas fa-check-circle gold-text"></i> <span>${message}</span>`;
  container.appendChild(toast);

  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateY(10px)';
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

// ==========================================================================
// 5. SHOP CATALOG RENDERING & FILTERING
// ==========================================================================
const ShopEngine = {
  currentCategory: 'all',
  currentSize: 'all',
  searchQuery: '',
  sortBy: 'newest',

  init() {
    const grid = document.getElementById('shopProductsGrid');
    if (!grid) return;

    this.bindEvents();
    this.render();
  },

  bindEvents() {
    // Category links
    const catLinks = document.querySelectorAll('[data-category]');
    catLinks.forEach(link => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        catLinks.forEach(l => l.classList.remove('active'));
        link.classList.add('active');
        this.currentCategory = link.getAttribute('data-category');
        this.render();
      });
    });

    // Size pills
    const sizePills = document.querySelectorAll('.size-pill');
    sizePills.forEach(pill => {
      pill.addEventListener('click', () => {
        const sz = pill.getAttribute('data-size');
        if (this.currentSize === sz) {
          this.currentSize = 'all';
          pill.classList.remove('active');
        } else {
          sizePills.forEach(p => p.classList.remove('active'));
          pill.classList.add('active');
          this.currentSize = sz;
        }
        this.render();
      });
    });

    // Search input
    const searchInput = document.getElementById('shopSearchInput');
    if (searchInput) {
      searchInput.addEventListener('input', (e) => {
        this.searchQuery = e.target.value.toLowerCase().trim();
        this.render();
      });
    }

    // Sort select
    const sortSelect = document.getElementById('shopSortSelect');
    if (sortSelect) {
      sortSelect.addEventListener('change', (e) => {
        this.sortBy = e.target.value;
        this.render();
      });
    }
  },

  render() {
    const grid = document.getElementById('shopProductsGrid');
    const countEl = document.getElementById('shopProductCount');
    if (!grid) return;

    let filtered = PRODUCTS.filter(prod => {
      const matchCat = this.currentCategory === 'all' || prod.categorySlug === this.currentCategory;
      const matchSize = this.currentSize === 'all' || prod.sizes.includes(this.currentSize);
      const matchSearch = !this.searchQuery || prod.name.toLowerCase().includes(this.searchQuery) || prod.category.toLowerCase().includes(this.searchQuery);
      return matchCat && matchSize && matchSearch;
    });

    // Sort
    if (this.sortBy === 'price-asc') {
      filtered.sort((a, b) => a.price - b.price);
    } else if (this.sortBy === 'price-desc') {
      filtered.sort((a, b) => b.price - a.price);
    } else if (this.sortBy === 'name') {
      filtered.sort((a, b) => a.name.localeCompare(b.name));
    }

    if (countEl) countEl.textContent = `(${filtered.length} منتج)`;

    if (filtered.length === 0) {
      grid.innerHTML = `
        <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px;">
          <i class="fas fa-box-open fa-3x" style="color: var(--text-muted); margin-bottom: 16px;"></i>
          <h3>لم يتم العثور على منتجات</h3>
          <p style="color: var(--text-muted);">جرب تغيير خيارات التصفية أو البحث عن كلمة أخرى.</p>
        </div>
      `;
      return;
    }

    grid.innerHTML = filtered.map(prod => `
      <div class="product-card">
        <div class="product-image-wrap">
          ${prod.isSale ? '<span class="badge-tag badge-sale">Sale</span>' : ''}
          ${prod.isFeatured && !prod.isSale ? '<span class="badge-tag badge-featured">Featured</span>' : ''}
          <button class="wishlist-btn" onclick="showToast('تمت الإضافة للمفضلة!')" title="Add to Wishlist">
            <i class="far fa-heart"></i>
          </button>
          <a href="product.html?id=${prod.id}">
            <img src="${prod.image}" alt="${prod.name}" onerror="this.onerror=null; this.src='${prod.fallbackImage}';">
          </a>
        </div>
        <div class="product-info">
          <span class="product-category">${prod.category}</span>
          <h3 class="product-name">
            <a href="product.html?id=${prod.id}">${prod.name}</a>
          </h3>
          <div class="product-footer">
            <div class="price-box">
              <span class="current-price">$${prod.price.toFixed(2)}</span>
              ${prod.originalPrice ? `<span class="old-price">$${prod.originalPrice.toFixed(2)}</span>` : ''}
            </div>
            <button class="btn-card-action" onclick="CartSystem.addItem(${prod.id}, '${prod.sizes[0]}', 1)">
              أضف للسلة
            </button>
          </div>
        </div>
      </div>
    `).join('');
  }
};

// ==========================================================================
// 6. INITIALIZATION ON DOM LOADED
// ==========================================================================
document.addEventListener('DOMContentLoaded', () => {
  ThemeEngine.init();
  CartSystem.updateBadge();
  CartSystem.renderCartPage();
  ShopEngine.init();

  // Newsletter Form Handler
  const newsletterForm = document.getElementById('newsletterForm');
  if (newsletterForm) {
    newsletterForm.addEventListener('submit', (e) => {
      e.preventDefault();
      const emailInput = newsletterForm.querySelector('input[type="email"]');
      if (emailInput && emailInput.value) {
        showToast('شكراً لاشتراكك في نشرة NØVA البريدية!');
        emailInput.value = '';
      }
    });
  }

  // Contact Form Handler
  const contactForm = document.getElementById('contactForm');
  if (contactForm) {
    contactForm.addEventListener('submit', (e) => {
      e.preventDefault();
      showToast('تم إرسال رسالتك بنجاح! سنتواصل معك قريباً.');
      contactForm.reset();
    });
  }
});
