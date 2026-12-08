<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();
$productId = (int)($_GET['id'] ?? 0);

if (!$productId) { header('Location: index.php'); exit; }

$product = $db->prepare("SELECT * FROM products WHERE id = :id");
$product->execute([':id' => $productId]);
$product = $product->fetch(PDO::FETCH_ASSOC);
if (!$product) { header('Location: index.php'); exit; }

$categories = $db->query("SELECT id, name FROM categories WHERE is_active=1 ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
$sizes      = $db->query("SELECT id, name FROM sizes ORDER BY sort_order")->fetchAll(PDO::FETCH_ASSOC);
$colors     = $db->query("SELECT id, name, hex_code FROM colors ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

$existingVariants = $db->prepare("
    SELECT pv.*, s.name AS size_name, c.name AS color_name
    FROM product_variants pv
    JOIN sizes s ON s.id = pv.size_id
    JOIN colors c ON c.id = pv.color_id
    WHERE pv.product_id = :pid ORDER BY pv.id
");
$existingVariants->execute([':pid' => $productId]);
$existingVariants = $existingVariants->fetchAll(PDO::FETCH_ASSOC);

$existingImages = $db->prepare("SELECT * FROM product_images WHERE product_id = :pid ORDER BY sort_order");
$existingImages->execute([':pid' => $productId]);
$existingImages = $existingImages->fetchAll(PDO::FETCH_ASSOC);

$error = $success = '';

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

            $db->prepare("UPDATE products SET category_id=:cat, name=:name, slug=:slug, description=:desc, short_description=:sdesc,
                           base_price=:bp, sale_price=:sp, is_featured=:feat, is_active=:active, updated_at=NOW()
                           WHERE id=:id")
               ->execute([
                    ':cat'=>$category_id,':name'=>$name,':slug'=>$slug,':desc'=>$description,
                    ':sdesc'=>$short_desc,':bp'=>$base_price,':sp'=>$sale_price,
                    ':feat'=>$is_featured,':active'=>$is_active,':id'=>$productId
               ]);

            // New images
            if (!empty($_FILES['images']['name'][0])) {
                $uploadDir = '../../uploads/products/';
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
                $hasPrimary = !empty($existingImages);
                foreach ($_FILES['images']['tmp_name'] as $i => $tmp) {
                    if (!$tmp) continue;
                    $ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg','jpeg','png','webp'])) continue;
                    $filename = 'product_' . $productId . '_' . time() . '_' . $i . '.' . $ext;
                    if (move_uploaded_file($tmp, $uploadDir . $filename)) {
                        $db->prepare("INSERT INTO product_images (product_id, image_path, is_primary, sort_order, created_at) VALUES (:pid,:path,:primary,:sort,NOW())")
                           ->execute([':pid'=>$productId,':path'=>'uploads/products/'.$filename,':primary'=>$hasPrimary?0:1,':sort'=>count($existingImages)+$i]);
                        $hasPrimary = true;
                    }
                }
            }

            // Delete removed images
            $deletedImages = array_filter(explode(',', $_POST['delete_images'] ?? ''));
            foreach ($deletedImages as $imgId) {
                $img = $db->prepare("SELECT image_path FROM product_images WHERE id=:id AND product_id=:pid");
                $img->execute([':id'=>(int)$imgId, ':pid'=>$productId]);
                $img = $img->fetch();
                if ($img) {
                    @unlink('../../' . $img['image_path']);
                    $db->prepare("DELETE FROM product_images WHERE id=:id")->execute([':id'=>(int)$imgId]);
                }
            }

            // Replace variants: delete old, insert new
            $db->prepare("DELETE FROM product_variants WHERE product_id=:pid")->execute([':pid'=>$productId]);
            $varIns = $db->prepare("INSERT INTO product_variants (product_id,size_id,color_id,sku,stock_quantity,additional_price,is_active,created_at)
                                     VALUES (:pid,:sid,:cid,:sku,:stock,:price,1,NOW())");
            foreach ($variants as $v) {
                if (empty($v['size_id']) || empty($v['color_id']) || empty($v['sku'])) continue;
                $varIns->execute([':pid'=>$productId,':sid'=>(int)$v['size_id'],':cid'=>(int)$v['color_id'],
                                  ':sku'=>trim($v['sku']),':stock'=>(int)($v['stock_quantity']??0),':price'=>(float)($v['additional_price']??0)]);
            }

            $db->commit();
            $success = "Product updated successfully.";
            // Refresh data
            $product = $db->prepare("SELECT * FROM products WHERE id=:id");
            $product->execute([':id'=>$productId]);
            $product = $product->fetch(PDO::FETCH_ASSOC);
            $existingVariants = $db->prepare("SELECT pv.*,s.name AS size_name,c.name AS color_name FROM product_variants pv JOIN sizes s ON s.id=pv.size_id JOIN colors c ON c.id=pv.color_id WHERE pv.product_id=:pid ORDER BY pv.id");
            $existingVariants->execute([':pid'=>$productId]);
            $existingVariants = $existingVariants->fetchAll(PDO::FETCH_ASSOC);
            $existingImages = $db->prepare("SELECT * FROM product_images WHERE product_id=:pid ORDER BY sort_order");
            $existingImages->execute([':pid'=>$productId]);
            $existingImages = $existingImages->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $db->rollBack();
            $error = 'Error updating product: ' . $e->getMessage();
        }
    }
}

$pageTitle   = 'Edit Product';
$breadcrumbs = [['label'=>'Products','url'=>'index.php'],['label'=>'Edit: '.htmlspecialchars($product['name']),'url'=>'edit.php?id='.$productId]];
include '../includes/admin_header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Product</h1>
        <p class="page-subtitle"><?= htmlspecialchars($product['name']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php" class="btn-outline-gold"><i class="fas fa-arrow-left"></i> Back</a>
        <a href="/shop/product/<?= htmlspecialchars($product['slug']) ?>" target="_blank" class="btn-outline-gold">
            <i class="fas fa-external-link-alt"></i> View Live
        </a>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert-admin alert-success" data-auto-dismiss="4000"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
    <div class="alert-admin alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="delete_images" id="deleteImagesInput" value="">

<div class="row g-4">
<div class="col-xl-8">

    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-info-circle"></i> Basic Information</div>
        <div class="form-section-body">
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label">Product Name *</label>
                    <input type="text" id="productName" name="name" class="form-control" required value="<?= htmlspecialchars($product['name']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Category *</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $product['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">URL Slug *</label>
                    <input type="text" id="productSlug" name="slug" class="form-control" required value="<?= htmlspecialchars($product['slug']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label">Short Description</label>
                    <textarea name="short_description" class="form-control" rows="2"><?= htmlspecialchars($product['short_description'] ?? '') ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Full Description</label>
                    <textarea name="description" class="form-control" rows="6"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-tag"></i> Pricing</div>
        <div class="form-section-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Base Price ($) *</label>
                    <input type="number" name="base_price" class="form-control" required step="0.01" min="0" value="<?= $product['base_price'] ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Sale Price ($)</label>
                    <input type="number" name="sale_price" class="form-control" step="0.01" min="0" value="<?= $product['sale_price'] ?? '' ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Existing Images -->
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-images"></i> Product Images</div>
        <div class="form-section-body">
            <?php if ($existingImages): ?>
            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php foreach ($existingImages as $img): ?>
                <div class="image-preview-item" style="position:relative;">
                    <img src="/<?= htmlspecialchars($img['image_path']) ?>" alt="">
                    <?php if ($img['is_primary']): ?>
                        <span style="position:absolute;bottom:2px;left:2px;background:var(--gold);color:#0d0d0d;font-size:9px;font-weight:700;padding:1px 5px;border-radius:4px;">PRIMARY</span>
                    <?php endif; ?>
                    <button type="button" class="remove-preview"
                            onclick="removeExistingImage(this, <?= $img['id'] ?>)">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="image-upload-area" id="uploadArea">
                <i class="fas fa-cloud-upload-alt"></i>
                <div style="font-weight:600;margin-bottom:4px;">Add more images</div>
                <div style="font-size:12px;color:var(--text-muted);">JPG, PNG, WebP</div>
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
                        <tr><th>Size</th><th>Color</th><th>SKU</th><th>Stock</th><th>Extra Price ($)</th><th></th></tr>
                    </thead>
                    <tbody id="variantsTbody">
                        <?php foreach ($existingVariants as $vi => $v): ?>
                        <tr>
                            <td>
                                <select name="variants[<?= $vi ?>][size_id]" class="form-select" required>
                                    <option value="">Size</option>
                                    <?php foreach ($sizes as $s): ?>
                                        <option value="<?= $s['id'] ?>" <?= $v['size_id'] == $s['id'] ? 'selected' : '' ?>><?= htmlspecialchars($s['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td>
                                <select name="variants[<?= $vi ?>][color_id]" class="form-select" required>
                                    <option value="">Color</option>
                                    <?php foreach ($colors as $c): ?>
                                        <option value="<?= $c['id'] ?>" <?= $v['color_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="text" name="variants[<?= $vi ?>][sku]" class="form-control" value="<?= htmlspecialchars($v['sku']) ?>" required></td>
                            <td><input type="number" name="variants[<?= $vi ?>][stock_quantity]" class="form-control" value="<?= $v['stock_quantity'] ?>" min="0" required></td>
                            <td><input type="number" name="variants[<?= $vi ?>][additional_price]" class="form-control" value="<?= $v['additional_price'] ?>" min="0" step="0.01"></td>
                            <td><button type="button" class="btn-remove-variant"><i class="fas fa-times"></i></button></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($existingVariants)): ?>
                        <tr>
                            <td><select name="variants[0][size_id]" class="form-select" required><option value="">Size</option><?php foreach($sizes as $s): ?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['name'])?></option><?php endforeach; ?></select></td>
                            <td><select name="variants[0][color_id]" class="form-select" required><option value="">Color</option><?php foreach($colors as $c): ?><option value="<?=$c['id']?>"><?=htmlspecialchars($c['name'])?></option><?php endforeach; ?></select></td>
                            <td><input type="text" name="variants[0][sku]" class="form-control" placeholder="SKU-001" required></td>
                            <td><input type="number" name="variants[0][stock_quantity]" class="form-control" value="0" min="0" required></td>
                            <td><input type="number" name="variants[0][additional_price]" class="form-control" value="0.00" min="0" step="0.01"></td>
                            <td><button type="button" class="btn-remove-variant"><i class="fas fa-times"></i></button></td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
<div class="col-xl-4">
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-toggle-on"></i> Status</div>
        <div class="form-section-body d-flex flex-column gap-3">
            <label class="form-switch-gold">
                <input type="checkbox" name="is_active" <?= $product['is_active'] ? 'checked' : '' ?>>
                <span>Active</span>
            </label>
            <label class="form-switch-gold">
                <input type="checkbox" name="is_featured" <?= $product['is_featured'] ? 'checked' : '' ?>>
                <span>Featured</span>
            </label>
        </div>
    </div>
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-info"></i> Product Info</div>
        <div class="form-section-body">
            <div style="font-size:12px;color:var(--text-muted);">
                <div class="mb-1"><strong>ID:</strong> #<?= $product['id'] ?></div>
                <div class="mb-1"><strong>Created:</strong> <?= date('M d, Y', strtotime($product['created_at'])) ?></div>
                <div><strong>Updated:</strong> <?= date('M d, Y', strtotime($product['updated_at'])) ?></div>
            </div>
        </div>
    </div>
    <div class="form-section">
        <div class="form-section-header"><i class="fas fa-save"></i> Actions</div>
        <div class="form-section-body">
            <button type="submit" class="btn-gold w-100 justify-content-center" style="padding:14px;">
                <i class="fas fa-save"></i> Update Product
            </button>
            <a href="index.php" class="btn-outline-gold w-100 justify-content-center mt-2" style="padding:12px;">Cancel</a>
            <hr>
            <a href="delete.php?id=<?= $productId ?>" class="btn-sm-action btn-sm-delete w-100 justify-content-center"
               style="padding:10px;"
               data-confirm="Permanently delete this product? This cannot be undone.">
                <i class="fas fa-trash"></i> Delete Product
            </a>
        </div>
    </div>
</div>
</div>
</form>

<script>
window.NOVA_SIZES  = <?= json_encode($sizes) ?>;
window.NOVA_COLORS = <?= json_encode($colors) ?>;

function removeExistingImage(btn, imageId) {
    if (!confirm('Remove this image?')) return;
    const input = document.getElementById('deleteImagesInput');
    const current = input.value ? input.value.split(',') : [];
    current.push(imageId);
    input.value = current.join(',');
    btn.closest('.image-preview-item').remove();
}
</script>

<?php include '../includes/admin_footer.php'; ?>
