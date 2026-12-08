# NØVA FASHION WEAR — Full-Stack E-Commerce Platform

> **"Be Different"**  
> Luxury streetwear and bespoke contemporary tailoring for men and women.

---

## 📌 Project Overview

**NØVA Fashion Wear** is an end-to-end, full-stack e-commerce solution engineered with a high-end black, gold, and silver aesthetic. It delivers a modern, intuitive shopping journey for clients alongside an administrative dashboard for boutique store operators.

- **Business Category:** Fashion & Clothing Store
- **Target Audience:** Men & Women
- **Slogan:** Be Different
- **Database Engine:** MySQL 8+ (InnoDB, UTF8mb4)
- **Database Name:** `nova_fashion`
- **Backend:** PHP 8+ (PDO Architecture, MVC Separation, Clean Object-Oriented Database Layer)
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla ES6+), Bootstrap 5.3, Font Awesome 6, Google Fonts (Cinzel + Inter)

---

## 🏛️ System Architecture

```text
NOVA-FASHION/
│
├── admin/                         # Store Operations Dashboard
│   ├── assets/                    # Admin styles and interactive JS
│   │   ├── css/admin.css
│   │   └── js/admin.js
│   ├── includes/                  # Admin header, sidebar navigation, footer
│   │   ├── admin_header.php
│   │   ├── admin_sidebar.php
│   │   └── admin_footer.php
│   ├── categories/                # Category CRUD & hierarchies
│   │   ├── index.php
│   │   ├── add.php
│   │   └── edit.php
│   ├── products/                  # Garment Catalog & Variant Management
│   │   ├── index.php
│   │   ├── add.php
│   │   └── edit.php
│   ├── orders/                    # Order Fulfillment & Invoicing
│   │   ├── index.php
│   │   └── view.php
│   ├── customers/                 # Customer directory & access controls
│   │   ├── index.php
│   │   └── view.php
│   ├── inventory/                 # Stock monitoring & SKU reorder warnings
│   │   └── index.php
│   ├── coupons/                   # Promotional vouchers management
│   │   ├── index.php
│   │   └── add.php
│   ├── reports/                   # Financial analytics & best sellers
│   │   └── index.php
│   ├── dashboard.php              # Analytics KPIs, metrics, and live charts
│   └── index.php                  # Admin gatekeeper
│
├── api/                           # RESTful JSON Micro-APIs
│   ├── cart.php                   # Add, update quantity, remove, get cart
│   ├── products.php               # Live search, catalog filtering, sort
│   ├── orders.php                 # Live order status tracking & cancellation
│   ├── wishlist.php               # Toggle saved products
│   ├── coupon.php                 # Promo voucher validation
│   └── newsletter.php             # Email list acquisition
│
├── assets/                        # Public storefront assets
│   ├── css/                       # Brand stylesheets (Black #080808, Gold #D6A33C)
│   │   ├── style.css
│   │   └── nova.css
│   ├── js/                        # Asynchronous shopping cart & UX handlers
│   │   ├── main.js
│   │   └── nova.js
│   └── images/
│
├── auth/                          # Customer & Admin Authentication
│   ├── login.php                  # Multi-role authentication & brute-force protection
│   ├── register.php               # Client onboarding with validation
│   └── logout.php                 # Session destruction
│
├── config/                        # Global Environment & Connectivity
│   ├── config.php                 # Dynamic BASE_URL detection, session lifetime, rates
│   ├── database.php               # Singleton PDO MySQL connector
│   └── helpers.php                # Consolidated helper alias
│
├── database/                      # Relational Schema & Seed Data
│   └── nova_fashion.sql           # 19 InnoDB tables, constraints, seed data
│
├── includes/                      # Storefront Partials & Core Libraries
│   ├── auth.php                   # Authentication routines & password hashing
│   ├── functions.php              # Sanitization, CSRF, formatters, pagination
│   ├── header.php                 # HTML <head> with responsive meta tags & CDNs
│   ├── navbar.php                 # Brand header with dynamic categories & cart count
│   └── footer.php                 # Links, newsletter, payment gateway indicators
│
├── pages/                         # Core Customer Pages
│   ├── home.php                   # Hero slider, featured collections, editorial story
│   ├── shop.php                   # Filterable catalog (price, size, color, sort)
│   ├── product.php                # Single product, gallery, variants, stock, reviews
│   ├── category.php               # Targeted category landing pages
│   ├── cart.php                   # Shopping bag with live calculation & coupon code
│   ├── checkout.php               # Multi-step checkout (COD, Card, Wallet)
│   ├── wishlist.php               # Saved item collection
│   ├── orders.php                 # Public order tracker & past orders
│   └── profile.php                # Profile data, address book, security
│
├── uploads/                       # User & Admin Uploads
│   ├── products/
│   ├── categories/
│   └── avatars/
│
├── index.php                      # Root entry point
└── README.md                      # Comprehensive project documentation
```

---

## 🔑 Default Credentials & Demo Data

The database comes pre-seeded with sample users, garments, variants, sizes, colors, and coupons.

### 1. Administrative Account
- **URL:** `http://localhost/NOVA-Fashion-Wear/admin/` or `auth/login.php`
- **Email:** `admin@nova.com`
- **Password:** `admin123`
- **Role:** `admin` (Full dashboard access)

### 2. Customer Account
- **URL:** `http://localhost/NOVA-Fashion-Wear/auth/login.php`
- **Email:** `customer@nova.com`
- **Password:** `customer123`
- **Role:** `customer`

### 3. Promotional Coupons
- `NOVA10` — 10% off entire order (Min. order: $50)
- `SAVE20` — $20 flat discount (Min. order: $100)

---

## ⚙️ Installation & Setup Guide

### Option A: Using XAMPP (Recommended)

1. **Move Project Folder:**
   Copy the `NØVA Fashion Wear` directory to your XAMPP web root:
   ```text
   C:\xampp\htdocs\nova_fashion
   ```
   *(or keep the existing folder name; the system auto-detects its URL).*

2. **Start Services:**
   Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

3. **Create Database:**
   - Open your browser and navigate to `http://localhost/phpmyadmin/`.
   - Click on the **Databases** tab and create a new database named `nova_fashion` with collation `utf8mb4_unicode_ci`.
   - Click the **Import** tab.
   - Choose the file:
     ```text
     database/nova_fashion.sql
     ```
   - Click **Import** at the bottom.

4. **Verify Database Configuration:**
   Inspect `config/database.php` (defaults to host: `localhost`, db: `nova_fashion`, user: `root`, password: ``).

5. **Launch Storefront:**
   Open your browser and visit:
   ```text
   http://localhost/nova_fashion/
   ```

---

### Option B: Using PHP Built-In Server

If you have PHP 8+ and MySQL installed natively:

1. Import `database/nova_fashion.sql` into your MySQL server.
2. In your terminal, navigate to the project directory:
   ```bash
   cd "c:\Users\elmostawred AR\Desktop\NØVA Fashion Wear"
   php -S localhost:8000
   ```
3. Open `http://localhost:8000` in your web browser.

---

## 🛍️ Customer Features

- **Brand Hero & Runway Visuals:** Immersive editorial section with high-contrast luxury styling.
- **Dynamic Category Navigation:** Real-time extraction of top-level categories from the database.
- **Multifaceted Shop Filter:**
  - Search by title, keyword, or product description.
  - Filter by category slug.
  - Filter by available garment sizes (`XS`, `S`, `M`, `L`, `XL`, `XXL`).
  - Filter by color swatch (visual color dots).
  - Price slider / range filtering.
  - Sort by Newest, Popularity, Price Ascending, Price Descending.
- **Garment Variant Selector:**
  - Individual SKUs per size/color combination.
  - Real-time stock status indicator (In Stock, Low Stock Warning, Out of Stock).
  - Size Guide modal with imperial measurement charts.
- **Shopping Cart & Checkout:**
  - Client-side quantity counter with instant line item recalculation.
  - Interactive coupon validation API (`NOVA10`, `SAVE20`).
  - Three distinct payment methods: Cash on Delivery (COD), Credit/Debit Card, Digital Wallet.
- **Live Order Tracking:**
  - Step-by-step visual fulfillment stepper (`Pending` → `Confirmed` → `Processing` → `Shipped` → `Delivered`).
  - Searchable by unique order code (`ORD-YYYYMMDD-XXXXX`).
- **Client Portal:**
  - Multiple delivery address book entries.
  - Profile information modification.
  - Password updates with BCrypt encryption.

---

## 🛠️ Admin Dashboard Capabilities

- **KPI Analytics:** Real-time Gross Sales, Order Volume, Active Customer metrics, and Average Order Value.
- **Product Management:**
  - Add, modify, or retire garments.
  - Dynamic multi-row variant table: configure unique SKUs, sizes, colors, and stock levels.
  - Multi-image support with primary thumbnail assignment.
- **Category Management:**
  - Create parent collections or nested subcategories.
  - Slug generator and display ordering control.
- **Order Processing:**
  - Filter orders by status tabs (`Pending`, `Processing`, `Shipped`, `Delivered`, `Cancelled`).
  - Quick status dropdown for seamless fulfillment workflow.
  - Print-ready invoices.
- **Customer Oversight:**
  - View individual spend, order histories, and saved delivery coordinates.
  - One-click account activation / suspension.
- **Inventory Control:**
  - SKU level monitoring with automated color-coded warnings (`<10` Low, `0` Out of Stock).
  - Quick inline stock level update.
- **Coupons Engine:**
  - Configurable percentage or fixed vouchers with usage caps, expiration dates, and minimum thresholds.
- **Financial Reports:**
  - Top-grossing garments table.
  - Category revenue distribution.
  - Daily sales performance logs.

---

## 🔒 Security Measures

1. **SQL Injection Defense:** 100% prepared statements via PHP Data Objects (PDO).
2. **Password Cryptography:** BCrypt (`PASSWORD_BCRYPT` with cost factor 12).
3. **Cross-Site Scripting (XSS):** Context-aware output encoding with `htmlspecialchars(..., ENT_QUOTES | ENT_HTML5, 'UTF-8')`.
4. **Cross-Site Request Forgery (CSRF):** Cryptographic session tokens validated on mutating requests.
5. **Session Hardening:** `HttpOnly`, `SameSite=Lax`, automatic session regeneration upon privilege escalation.
6. **Role-Based Access Control (RBAC):** Server-side verification strictly gates all `/admin/` routes.

---

**NØVA Fashion Wear — Be Different.**
