-- ============================================================
--  NØVA Fashion Wear — Full Database Schema & Seed Data
--  Database: nova_fashion | Engine: InnoDB | Charset: utf8mb4
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Drop & recreate database
DROP DATABASE IF EXISTS nova_fashion;
CREATE DATABASE nova_fashion
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE nova_fashion;

-- ============================================================
-- TABLE: roles
-- ============================================================
CREATE TABLE roles (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(50)  NOT NULL UNIQUE,
    description VARCHAR(255) NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE users (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id        INT UNSIGNED NOT NULL,
    first_name     VARCHAR(100) NOT NULL,
    last_name      VARCHAR(100) NOT NULL,
    email          VARCHAR(191) NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,
    phone          VARCHAR(30)  NULL,
    avatar         VARCHAR(255) NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    email_verified TINYINT(1)   NOT NULL DEFAULT 0,
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: addresses
-- ============================================================
CREATE TABLE addresses (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    label         VARCHAR(50)  NOT NULL DEFAULT 'Home',
    full_name     VARCHAR(200) NOT NULL,
    phone         VARCHAR(30)  NOT NULL,
    address_line1 VARCHAR(255) NOT NULL,
    address_line2 VARCHAR(255) NULL,
    city          VARCHAR(100) NOT NULL,
    state         VARCHAR(100) NOT NULL,
    country       VARCHAR(100) NOT NULL DEFAULT 'United States',
    postal_code   VARCHAR(20)  NOT NULL,
    is_default    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_addresses_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: categories
-- ============================================================
CREATE TABLE categories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parent_id   INT UNSIGNED NULL,
    name        VARCHAR(150) NOT NULL,
    slug        VARCHAR(191) NOT NULL UNIQUE,
    description TEXT         NULL,
    image       VARCHAR(255) NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    sort_order  INT          NOT NULL DEFAULT 0,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: products
-- ============================================================
CREATE TABLE products (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id       INT UNSIGNED   NOT NULL,
    name              VARCHAR(255)   NOT NULL,
    slug              VARCHAR(191)   NOT NULL UNIQUE,
    description       TEXT           NULL,
    short_description VARCHAR(500)   NULL,
    base_price        DECIMAL(10,2)  NOT NULL,
    sale_price        DECIMAL(10,2)  NULL,
    is_featured       TINYINT(1)     NOT NULL DEFAULT 0,
    is_active         TINYINT(1)     NOT NULL DEFAULT 1,
    created_at        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: product_images
-- ============================================================
CREATE TABLE product_images (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED  NOT NULL,
    image_path VARCHAR(255)  NOT NULL,
    alt_text   VARCHAR(255)  NULL,
    is_primary TINYINT(1)    NOT NULL DEFAULT 0,
    sort_order INT           NOT NULL DEFAULT 0,
    created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: sizes
-- ============================================================
CREATE TABLE sizes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(20)  NOT NULL UNIQUE,
    sort_order INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: colors
-- ============================================================
CREATE TABLE colors (
    id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name     VARCHAR(50) NOT NULL UNIQUE,
    hex_code VARCHAR(7)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: product_variants
-- ============================================================
CREATE TABLE product_variants (
    id               INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    product_id       INT UNSIGNED  NOT NULL,
    size_id          INT UNSIGNED  NOT NULL,
    color_id         INT UNSIGNED  NOT NULL,
    sku              VARCHAR(100)  NOT NULL UNIQUE,
    stock_quantity   INT           NOT NULL DEFAULT 0,
    additional_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_variants_product FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_variants_size    FOREIGN KEY (size_id)    REFERENCES sizes   (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_variants_color   FOREIGN KEY (color_id)   REFERENCES colors  (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: carts
-- ============================================================
CREATE TABLE carts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED  NULL UNIQUE,
    session_id VARCHAR(255)  NULL,
    created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: cart_items
-- ============================================================
CREATE TABLE cart_items (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cart_id            INT UNSIGNED NOT NULL,
    product_variant_id INT UNSIGNED NOT NULL,
    quantity           INT          NOT NULL DEFAULT 1,
    created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_variant (cart_id, product_variant_id),
    CONSTRAINT fk_cart_items_cart    FOREIGN KEY (cart_id)            REFERENCES carts            (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_cart_items_variant FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: wishlists
-- ============================================================
CREATE TABLE wishlists (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL UNIQUE,
    created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_wishlists_user FOREIGN KEY (user_id) REFERENCES users (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: wishlist_items
-- ============================================================
CREATE TABLE wishlist_items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    wishlist_id INT UNSIGNED NOT NULL,
    product_id  INT UNSIGNED NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist_product (wishlist_id, product_id),
    CONSTRAINT fk_wishlist_items_wishlist FOREIGN KEY (wishlist_id) REFERENCES wishlists (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_wishlist_items_product  FOREIGN KEY (product_id)  REFERENCES products  (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: coupons
-- ============================================================
CREATE TABLE coupons (
    id               INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    code             VARCHAR(50)   NOT NULL UNIQUE,
    type             ENUM('percentage','fixed') NOT NULL,
    value            DECIMAL(10,2) NOT NULL,
    min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    max_uses         INT           NULL,
    uses_count       INT           NOT NULL DEFAULT 0,
    is_active        TINYINT(1)    NOT NULL DEFAULT 1,
    expires_at       DATETIME      NULL,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: orders
-- ============================================================
CREATE TABLE orders (
    id               INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED  NOT NULL,
    order_number     VARCHAR(50)   NOT NULL UNIQUE,
    status           ENUM('pending','confirmed','processing','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
    subtotal         DECIMAL(10,2) NOT NULL,
    discount_amount  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_amount  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_amount     DECIMAL(10,2) NOT NULL,
    coupon_id        INT UNSIGNED  NULL,
    shipping_address JSON          NOT NULL,
    payment_method   ENUM('cod','card','wallet') NOT NULL,
    payment_status   ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
    notes            TEXT          NULL,
    created_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user   FOREIGN KEY (user_id)   REFERENCES users    (id) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id) REFERENCES coupons  (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: order_items
-- ============================================================
CREATE TABLE order_items (
    id                 INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    order_id           INT UNSIGNED  NOT NULL,
    product_variant_id INT UNSIGNED  NULL,
    product_name       VARCHAR(255)  NOT NULL,
    size_name          VARCHAR(50)   NOT NULL,
    color_name         VARCHAR(50)   NOT NULL,
    quantity           INT           NOT NULL,
    unit_price         DECIMAL(10,2) NOT NULL,
    total_price        DECIMAL(10,2) NOT NULL,
    created_at         TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_items_order   FOREIGN KEY (order_id)           REFERENCES orders           (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_variant FOREIGN KEY (product_variant_id) REFERENCES product_variants (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: payments
-- ============================================================
CREATE TABLE payments (
    id             INT UNSIGNED  AUTO_INCREMENT PRIMARY KEY,
    order_id       INT UNSIGNED  NOT NULL,
    transaction_id VARCHAR(255)  NULL,
    method         ENUM('cod','card','wallet') NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    status         ENUM('pending','completed','failed','refunded') NOT NULL DEFAULT 'pending',
    payment_date   DATETIME      NULL,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: reviews
-- ============================================================
CREATE TABLE reviews (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id  INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    rating      TINYINT      NOT NULL,
    title       VARCHAR(255) NULL,
    body        TEXT         NULL,
    is_approved TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_product_user (product_id, user_id),
    CONSTRAINT chk_rating CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_reviews_user    FOREIGN KEY (user_id)    REFERENCES users    (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: coupon_usage
-- ============================================================
CREATE TABLE coupon_usage (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT UNSIGNED NOT NULL,
    user_id   INT UNSIGNED NOT NULL,
    order_id  INT UNSIGNED NOT NULL,
    used_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupon_user (coupon_id, user_id),
    CONSTRAINT fk_coupon_usage_coupon FOREIGN KEY (coupon_id) REFERENCES coupons (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_coupon_usage_user   FOREIGN KEY (user_id)   REFERENCES users   (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_coupon_usage_order  FOREIGN KEY (order_id)  REFERENCES orders  (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Roles
INSERT INTO roles (name, description) VALUES
('admin',    'Full administrative access to manage the platform'),
('customer', 'Registered customer with shopping privileges');

-- Users  (passwords: admin → 'admin123', customer → 'customer123')
-- Hashes generated with PHP password_hash($pass, PASSWORD_BCRYPT, ['cost'=>10])
INSERT INTO users (role_id, first_name, last_name, email, password, phone, is_active, email_verified) VALUES
(1, 'Nova',  'Admin',    'admin@nova.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '+1-800-668-2742', 1, 1),
(2, 'Sarah', 'Thompson', 'customer@nova.com', '$2y$10$TKh8H1.PfudpR64b8gV5IuOc8cU.oRPGH/3JFKJgcT7HZvP3L.hxS', '+1-555-234-5678', 1, 1);

-- Categories (top-level)
INSERT INTO categories (parent_id, name, slug, description, is_active, sort_order) VALUES
(NULL, 'Men''s Tops',    'mens-tops',    'Premium shirts, t-shirts, and polos for men',           1, 1),
(NULL, 'Men''s Bottoms', 'mens-bottoms', 'Tailored trousers, jeans, and shorts for men',           1, 2),
(NULL, 'Women''s Tops',  'womens-tops',  'Elegant blouses, tops, and shirts for women',            1, 3),
(NULL, 'Women''s Bottoms','womens-bottoms','Sophisticated skirts, trousers, and jeans for women',  1, 4),
(NULL, 'Outerwear',      'outerwear',    'Luxury jackets, coats, and blazers for every season',    1, 5),
(NULL, 'Accessories',    'accessories',  'Curated belts, scarves, hats, and more',                 1, 6);

-- Products (8 products, realistic fashion descriptions)
INSERT INTO products (category_id, name, slug, description, short_description, base_price, sale_price, is_featured, is_active) VALUES
(1, 'Obsidian Slim-Fit Oxford Shirt',
    'obsidian-slim-fit-oxford-shirt',
    'Crafted from 100% Egyptian cotton with a fine Oxford weave, this shirt delivers a refined silhouette that moves with you. The slim fit cuts close to the body without restriction, while mother-of-pearl buttons and a contrast-stitched placket add understated luxury details. Machine washable. Perfect for the office or an evening out.',
    'Premium Egyptian cotton Oxford shirt in a modern slim fit. Effortlessly sharp.',
    89.99, 69.99, 1, 1),

(1, 'Classic Piqué Polo Shirt',
    'classic-pique-polo-shirt',
    'Our signature piqué polo is built from a premium cotton-polyester blend engineered for breathability and shape retention. The ribbed collar and cuffs keep their crispness wash after wash, while the subtle embroidered NØVA logo on the chest adds a mark of quiet distinction. Available in multiple colourways.',
    'Breathable piqué polo with embroidered NØVA logo. A wardrobe essential.',
    59.99, NULL, 0, 1),

(2, 'Noir Tapered Chino Trousers',
    'noir-tapered-chino-trousers',
    'These tapered chinos are cut from a mid-weight cotton-stretch twill that drapes beautifully and allows full freedom of movement. A flat-front silhouette, hidden stretch waistband, and clean-finished pockets make them equally suited for business casual or weekend dressing. Pairs effortlessly with the Obsidian Oxford Shirt.',
    'Stretch cotton chinos with a modern taper. Versatile, polished, and comfortable.',
    79.99, NULL, 0, 1),

(3, 'Ethereal Silk-Touch Blouse',
    'ethereal-silk-touch-blouse',
    'Cut from a lustrous viscose-satin weave that mimics the drape and sheen of pure silk, this blouse features a relaxed V-neckline, billowing sleeves, and an elegant self-tie at the waist. The fluid fabric catches light beautifully, making it an instant statement piece for any occasion.',
    'Fluid satin blouse with a relaxed silhouette. Understated luxury for every occasion.',
    94.99, 74.99, 1, 1),

(4, 'Velvet Wide-Leg Trousers',
    'velvet-wide-leg-trousers',
    'Sumptuous stretch velvet is cut into a wide-leg silhouette that nods to 1970s glamour while remaining thoroughly modern. A high-rise waist elongates the figure, and the fabric\'s subtle sheen elevates the look for evenings out or curated editorial styling. Side pockets, back zip.',
    'High-waist wide-leg trousers in luxurious stretch velvet. Bold, beautiful, effortless.',
    109.99, NULL, 1, 1),

(5, 'Structured Wool Blazer',
    'structured-wool-blazer',
    'Tailored in Italy from a premium wool-cashmere blend, this single-breasted blazer features a notch lapel, three interior pockets, and a half-canvas construction that gives it shape without stiffness. The understated herringbone pattern adds visual depth. Gender-inclusive cut available in extended sizes.',
    'Italian wool-cashmere blazer with half-canvas construction. The ultimate investment layer.',
    249.99, 199.99, 1, 1),

(5, 'Oversized Sherpa Jacket',
    'oversized-sherpa-jacket',
    'An off-duty essential, this oversized jacket pairs a smooth outer shell with a plush sherpa fleece lining for maximum warmth and texture contrast. Dropped shoulders, a boxy silhouette, chunky press-stud closures, and two roomy pockets define the relaxed aesthetic. Spot-clean recommended.',
    'Plush sherpa-lined jacket with an oversized boxy fit. Warm, tactile, and street-ready.',
    129.99, NULL, 0, 1),

(6, 'Woven Leather Belt',
    'woven-leather-belt',
    'Hand-woven from full-grain calfskin leather at our partner atelier in Florence, this belt features an antique brass buckle and edges finished with a burnished coating for durability. The interlaced pattern provides natural elasticity and a distinctive textural look that complements both casual and formal attire.',
    'Full-grain calfskin leather belt, hand-woven in Florence. The finishing touch.',
    64.99, NULL, 0, 1);

-- Product images (placeholder paths)
INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES
(1, 'uploads/products/obsidian-oxford-1.jpg',   'Obsidian Slim-Fit Oxford Shirt — Front view',      1, 1),
(1, 'uploads/products/obsidian-oxford-2.jpg',   'Obsidian Slim-Fit Oxford Shirt — Back view',       0, 2),
(2, 'uploads/products/pique-polo-1.jpg',         'Classic Piqué Polo Shirt — Front view',           1, 1),
(2, 'uploads/products/pique-polo-2.jpg',         'Classic Piqué Polo Shirt — Detail view',          0, 2),
(3, 'uploads/products/noir-chino-1.jpg',         'Noir Tapered Chino Trousers — Front view',        1, 1),
(3, 'uploads/products/noir-chino-2.jpg',         'Noir Tapered Chino Trousers — Side view',         0, 2),
(4, 'uploads/products/ethereal-blouse-1.jpg',    'Ethereal Silk-Touch Blouse — Front view',         1, 1),
(4, 'uploads/products/ethereal-blouse-2.jpg',    'Ethereal Silk-Touch Blouse — Back view',          0, 2),
(5, 'uploads/products/velvet-trousers-1.jpg',    'Velvet Wide-Leg Trousers — Front view',           1, 1),
(5, 'uploads/products/velvet-trousers-2.jpg',    'Velvet Wide-Leg Trousers — Side view',            0, 2),
(6, 'uploads/products/wool-blazer-1.jpg',        'Structured Wool Blazer — Front view',             1, 1),
(6, 'uploads/products/wool-blazer-2.jpg',        'Structured Wool Blazer — Detail view',            0, 2),
(7, 'uploads/products/sherpa-jacket-1.jpg',      'Oversized Sherpa Jacket — Front view',            1, 1),
(7, 'uploads/products/sherpa-jacket-2.jpg',      'Oversized Sherpa Jacket — Back view',             0, 2),
(8, 'uploads/products/woven-belt-1.jpg',         'Woven Leather Belt — Detail view',                1, 1);

-- Sizes
INSERT INTO sizes (name, sort_order) VALUES
('XS',  1),
('S',   2),
('M',   3),
('L',   4),
('XL',  5),
('XXL', 6);

-- Colors
INSERT INTO colors (name, hex_code) VALUES
('Black', '#080808'),
('White', '#FFFFFF'),
('Navy',  '#001F5B'),
('Beige', '#F5F1E9'),
('Red',   '#CC0000'),
('Grey',  '#808080');

-- Product Variants (SKU format: P{product_id}-{SIZE_ABBR}-{COLOR_ABBR})
-- Product 1: Oxford Shirt — Black + White + Navy in S/M/L
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(1, 2, 1, 'P1-S-BLK',  20, 0.00),
(1, 3, 1, 'P1-M-BLK',  25, 0.00),
(1, 4, 1, 'P1-L-BLK',  18, 0.00),
(1, 2, 2, 'P1-S-WHT',  15, 0.00),
(1, 3, 2, 'P1-M-WHT',  22, 0.00),
(1, 4, 2, 'P1-L-WHT',  12, 0.00),
(1, 2, 3, 'P1-S-NVY',  10, 0.00),
(1, 3, 3, 'P1-M-NVY',  18, 0.00),
(1, 4, 3, 'P1-L-NVY',  14, 0.00);

-- Product 2: Polo Shirt — Black + White + Grey in S/M/L/XL
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(2, 2, 1, 'P2-S-BLK',  30, 0.00),
(2, 3, 1, 'P2-M-BLK',  35, 0.00),
(2, 4, 1, 'P2-L-BLK',  28, 0.00),
(2, 5, 1, 'P2-XL-BLK', 20, 0.00),
(2, 2, 2, 'P2-S-WHT',  25, 0.00),
(2, 3, 2, 'P2-M-WHT',  30, 0.00),
(2, 4, 2, 'P2-L-WHT',  22, 0.00),
(2, 2, 6, 'P2-S-GRY',  18, 0.00),
(2, 3, 6, 'P2-M-GRY',  20, 0.00),
(2, 4, 6, 'P2-L-GRY',  15, 0.00);

-- Product 3: Chino Trousers — Black + Navy + Beige in S/M/L/XL
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(3, 2, 1, 'P3-S-BLK',  20, 0.00),
(3, 3, 1, 'P3-M-BLK',  22, 0.00),
(3, 4, 1, 'P3-L-BLK',  18, 0.00),
(3, 5, 1, 'P3-XL-BLK', 12, 0.00),
(3, 2, 3, 'P3-S-NVY',  15, 0.00),
(3, 3, 3, 'P3-M-NVY',  18, 0.00),
(3, 4, 3, 'P3-L-NVY',  14, 0.00),
(3, 2, 4, 'P3-S-BGE',  10, 0.00),
(3, 3, 4, 'P3-M-BGE',  12, 0.00),
(3, 4, 4, 'P3-L-BGE',   8, 0.00);

-- Product 4: Silk Blouse — Black + White + Beige in XS/S/M/L
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(4, 1, 1, 'P4-XS-BLK', 10, 0.00),
(4, 2, 1, 'P4-S-BLK',  15, 0.00),
(4, 3, 1, 'P4-M-BLK',  18, 0.00),
(4, 4, 1, 'P4-L-BLK',  12, 0.00),
(4, 1, 2, 'P4-XS-WHT',  8, 0.00),
(4, 2, 2, 'P4-S-WHT',  14, 0.00),
(4, 3, 2, 'P4-M-WHT',  16, 0.00),
(4, 1, 4, 'P4-XS-BGE',  6, 0.00),
(4, 2, 4, 'P4-S-BGE',  10, 0.00),
(4, 3, 4, 'P4-M-BGE',  12, 0.00);

-- Product 5: Velvet Trousers — Black + Navy + Red in XS/S/M/L
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(5, 1, 1, 'P5-XS-BLK', 10, 0.00),
(5, 2, 1, 'P5-S-BLK',  12, 0.00),
(5, 3, 1, 'P5-M-BLK',  14, 0.00),
(5, 4, 1, 'P5-L-BLK',   8, 0.00),
(5, 1, 3, 'P5-XS-NVY',  6, 0.00),
(5, 2, 3, 'P5-S-NVY',   8, 0.00),
(5, 3, 3, 'P5-M-NVY',  10, 0.00),
(5, 1, 5, 'P5-XS-RED',  5, 0.00),
(5, 2, 5, 'P5-S-RED',   7, 0.00),
(5, 3, 5, 'P5-M-RED',   6, 0.00);

-- Product 6: Wool Blazer — Black + Navy + Grey in XS/S/M/L/XL — premium upcharge
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(6, 1, 1, 'P6-XS-BLK',  8, 0.00),
(6, 2, 1, 'P6-S-BLK',  12, 0.00),
(6, 3, 1, 'P6-M-BLK',  15, 0.00),
(6, 4, 1, 'P6-L-BLK',  10, 0.00),
(6, 5, 1, 'P6-XL-BLK',  6, 10.00),
(6, 2, 3, 'P6-S-NVY',   8, 0.00),
(6, 3, 3, 'P6-M-NVY',  10, 0.00),
(6, 4, 3, 'P6-L-NVY',   7, 0.00),
(6, 2, 6, 'P6-S-GRY',   6, 0.00),
(6, 3, 6, 'P6-M-GRY',   8, 0.00),
(6, 4, 6, 'P6-L-GRY',   5, 0.00);

-- Product 7: Sherpa Jacket — Black + Grey + Beige in S/M/L/XL/XXL
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(7, 2, 1, 'P7-S-BLK',  20, 0.00),
(7, 3, 1, 'P7-M-BLK',  22, 0.00),
(7, 4, 1, 'P7-L-BLK',  18, 0.00),
(7, 5, 1, 'P7-XL-BLK', 14, 0.00),
(7, 6, 1, 'P7-XXL-BLK', 8, 10.00),
(7, 2, 6, 'P7-S-GRY',  15, 0.00),
(7, 3, 6, 'P7-M-GRY',  18, 0.00),
(7, 4, 6, 'P7-L-GRY',  12, 0.00),
(7, 2, 4, 'P7-S-BGE',  10, 0.00),
(7, 3, 4, 'P7-M-BGE',  12, 0.00);

-- Product 8: Woven Belt — Black + Brown/Beige in one-size (using M as universal)
INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price) VALUES
(8, 3, 1, 'P8-UNI-BLK', 50, 0.00),
(8, 3, 4, 'P8-UNI-BGE', 40, 0.00);

-- Coupons
INSERT INTO coupons (code, type, value, min_order_amount, max_uses, is_active, expires_at) VALUES
('NOVA10',  'percentage', 10.00,  50.00, 500,  1, DATE_ADD(NOW(), INTERVAL 6 MONTH)),
('SAVE20',  'fixed',      20.00, 100.00, 200,  1, DATE_ADD(NOW(), INTERVAL 3 MONTH));

-- ============================================================
-- EOF
-- ============================================================
