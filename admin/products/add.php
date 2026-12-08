<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

$categories = $db->query("SELECT id, name FROM categories WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sizes      = $db->query("SELECT id, name FROM sizes ORDER BY sort_order")->fetchAll(PDO::FETCH_ASSOC);
$colors     = $db->query("SELECT id, name, hex_code FROM colors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $slug        = trim($_POST['slug'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $short_desc  = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $base_price  = (float)($_POST['base_price'] ?? 0);
    $sale_price  = $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
    $is_featured = isset($_POST['is_featured']) ? 1 : 0;
    $is_active   = isset($_POST['is_active']) ? 1 : 0;
    $variants    = $_POST['variants'] ?? [];

    if (!$name || !$slug || !$category_id || $base_price <= 0) {
        $error = 'Please fill all required fields.';
    } else {
        try {
            $db->beginTransaction();

            $ins = $db->prepare("INSERT INTO products (category_id, name, slug, description, short_description, base_price, sale_price, is_featured, is_active, created_at, updated_at)
                                  VALUES (:cat, :name, :slug, :desc, :sdesc, :bp, :sp, :feat, :active, NOW(), NOW())");
            $ins->execute([
                ':cat'    => $category_id,
                ':name'   => $name,
                ':slug'   => $slug,
                ':desc'   => $description,
                ':sdesc'  => $short_desc,
                ':bp'     => $base_price,
                ':sp'     => $sale_price,
                ':feat'   => $is_featured,
                ':active' => $is_active
            ]);
            $productId = $db->lastInsertId();

            // Images
            if (!empty($_FILES['images']['name'][0])) {
                $uploadDir = '../../uploads/products/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
                $isPrimary = 1;
                foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
                    if (!$tmp) continue;
                    $ext  = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                    $allowed = ['jpg','jpeg','png','webp'];
                    if (!in_array($ext, $allowed)) continue;
                    $filename = 'product_' . $productId . '_' . time() . '_' . $i . '.' . $ext;
                    if (move_uploaded_file($tmp, $uploadDir . $filename)) {
                        $db->prepare("INSERT INTO product_images (product_id, image_path, is_primary, sort_order, created_at)
                                       VALUES (:pid, :path, :primary, :sort, NOW())")
                           ->execute([':pid' => $productId, ':path' => 'uploads/products/' . $filename, ':primary' => $isPrimary, ':sort' => $i]);
                        $isPrimary = 0;
                    }
                }
            }

            // Variants
            $varIns = $db->prepare("INSERT INTO product_variants (product_id, size_id, color_id, sku, stock_quantity, additional_price, is_active, created_at)
                                     VALUES (:pid, :sid, :cid, :sku, :stock, :price, 1, NOW())");
            foreach ($variants as $v) {
                if (empty($v['size_id']) || empty($v['color_id']) || empty($v['sku'])) continue;
                $varIns->execute([
                    ':pid'   => $productId,
                    ':sid'   => (int)$v['size_id'],
                    ':cid'   => (int)$v['color_id'],
                    ':sku'   => trim($v['sku']),
                    ':stock' => (int)($v['stock_quantity'] ?? 0),
                    ':price' => (float)($v['additional_price'] ?? 0)
                ]);
            }

            $db->commit();
            $_SESSION['flash_success'] = "Product '{$name}' added successfully.";
            header('Location: index.php'); exit;
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Error saving product: ' . $e->getMessage();
        }
    }
}

$pageTitle   = 'Add Product';
$breadcrumbs = [['label' => 'Products', 'url' => 'index.php'], ['label' => 'Add Product', 'url' => 'add.php']];
include '../includes/admin_header.php';
?>

<!-- Page Header -->
<div class="page-header">
    <div>
        <h1 class="page-title">Add New Product</h1>
        <p class="page-subtitle">Fill in the details below to list a new product.</p>
    </div>
    <a href="index.php" class="btn-outline-gold"><i class="fas fa-arrow-left"></i> Back to Products</a>
</div>

<?php if ($error): ?>
    <div class="alert-admin alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

<div class="row g-4">
<div class="col-xl-8">

    <!-- Basic Info -->
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-info-circle"></i> Basic Information</div>
        <div class="form-section-body">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Product Name <span style="color:red">*</span></label>
                    <input type="text" id="productName" name="name" class="form-control" required placeholder="e.g. Classic Oxford Shirt" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Category <span style="color:red">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select category</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">URL Slug <span style="color:red">*</span></label>
                    <input type="text" id="productSlug" name="slug" class="form-control" required placeholder="classic-oxford-shirt" value="<?= htmlspecialchars($_POST['slug'] ?? '') ?>">
                    <small style="color:var(--text-muted);">Auto-generated from name. Must be unique.</small>
                </div>
                <div class="col-12">
                    <label class="form-label">Short Description</label>
                    <textarea name="short_description" class="form-control" rows="2" placeholder="Brief product summary (shown in listing cards)"><?= htmlspecialchars($_POST['short_description'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Full Description</label>
                    <textarea name="description" class="form-control" rows="6" placeholder="Detailed product description, care instructions, materials…"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <!-- Pricing -->
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-tag"></i> Pricing</div>
        <div class="form-section-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Base Price ($) <span style="color:red">*</span></label>
                    <input type="number" name="base_price" class="form-control" required step="0.01" min="0" placeholder="0.00" value="<?= htmlspecialchars($_POST['base_price'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Sale Price ($) <small style="color:var(--text-muted)">(optional)</small></label>
                    <input type="number" name="sale_price" class="form-control" step="0.01" min="0" placeholder="0.00" value="<?= htmlspecialchars($_POST['sale_price'] ?? '') ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Images -->
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-images"></i> Product Images</div>
        <div class="form-section-body">
            <div class="image-upload-area" id="uploadArea">
                <i class="fas fa-cloud-upload-alt"></i>
                <div style="font-weight:600;margin-bottom:4px;">Click or drag images here</div>
                <div style="font-size:12px;color:var(--text-muted);">JPG, PNG, WebP — first image becomes the primary</div>
                <input type="file" id="productImages" name="images[]" multiple accept="image/*" style="display:none;">
            </div>
            <div class="image-previews" id="imagePreviews"></div>
        </div>
    </div>

    <!-- Variants -->
    <div class="form-section">
        <div class="form-section-header">
            <span><i class="fas fa-layer-group"></i> Product Variants</span>
            <button type="button" id="addVariantRow" class="btn-gold" style="padding:7px 14px;font-size:12px;">
                <i class="fas fa-plus"></i> Add Variant
            </button>
        </div>
        <div class="form-section-body p-0">
            <div class="variants-table-wrapper">
                <table class="variants-table">
                    <thead>
                        <tr>
                            <th>Size</th>
                            <th>Color</th>
                            <th>SKU</th>
                            <th>Stock</th>
                            <th>Extra Price ($)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="variantsTbody">
                        <tr>
                            <td>
                                <select name="variants[0][size_id]" class="form-select" required>
                                    <option value="">Size</option>
                                    <?php foreach ($sizes as $s): ?>
                                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="variants[0][color_id]" class="form-select" required>
                                    <option value="">Color</option>
                                    <?php foreach ($colors as $c): ?>
                                        <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" name="variants[0][sku]" class="form-control" placeholder="SKU-001" required></td>
                            <td><input type="number" name="variants[0][stock_quantity]" class="form-control" value="0" min="0" required></td>
                            <td><input type="number" name="variants[0][additional_price]" class="form-control" value="0.00" min="0" step="0.01"></td>
                            <td><button type="button" class="btn-remove-variant" title="Remove"><i class="fas fa-times"></i></button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div><!-- /col-xl-8 -->

<div class="col-xl-4">

    <!-- Status -->
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-toggle-on"></i> Product Status</div>
        <div class="form-section-body d-flex flex-column gap-3">
            <label class="form-switch-gold">
                <input type="checkbox" name="is_active" <?= !isset($_POST['name']) || isset($_POST['is_active']) ? 'checked' : '' ?>>
                <span>Active (visible in store)</span>
            </label>
            <label class="form-switch-gold">
                <input type="checkbox" name="is_featured" <?= isset($_POST['is_featured']) ? 'checked' : '' ?>>
                <span>Featured Product</span>
            </label>
        </div>
    </div>

    <!-- Summary -->
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-save"></i> Save Product</div>
        <div class="form-section-body">
            <button type="submit" class="btn-gold w-100 justify-content-center" style="padding:14px;">
                <i class="fas fa-check"></i> Save Product
            </button>
            <a href="index.php" class="btn-outline-gold w-100 justify-content-center mt-2" style="padding:12px;">
                Cancel
            </a>
        </div>
    </div>

</div>
</div><!-- /row -->
</form>

<script>
window.NOVA_SIZES  = <?= json_encode($sizes)  ?>;
window.NOVA_COLORS = <?= json_encode($colors) ?>;
</script>

<?php include '../includes/admin_footer.php'; ?>
