<?php
/**
 * NØVA Admin — Add Category
 * File: admin/categories/add.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $slug        = trim($_POST['slug'] ?? '');
    $parentId    = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $sortOrder   = (int)($_POST['sort_order'] ?? 0);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    if (empty($slug) && !empty($name)) {
        $slug = generateSlug($name);
    }

    if (empty($name)) {
        $error = 'Category name is required.';
    } else {
        try {
            $stmt = $db->prepare('INSERT INTO categories (parent_id, name, slug, description, is_active, sort_order) VALUES (:pid, :name, :slug, :desc, :active, :sort)');
            $stmt->execute([
                ':pid'    => $parentId,
                ':name'   => $name,
                ':slug'   => $slug,
                ':desc'   => $description ?: null,
                ':active' => $isActive,
                ':sort'   => $sortOrder,
            ]);
            header('Location: index.php'); exit;
        } catch (\Throwable $e) {
            $error = 'Failed to create category: ' . $e->getMessage();
        }
    }
}

$parents = $db->query('SELECT id, name FROM categories WHERE parent_id IS NULL ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Add Category';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Categories', 'url' => 'index.php'],
    ['label' => 'Add', 'url' => 'add.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Add Category</h1>
        <p class="page-subtitle">Create a new garment category or subcategory.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Categories
    </a>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card border-0 shadow-sm" style="max-width: 750px;">
    <div class="card-body p-4">
        <form method="POST" action="add.php">
            <div class="mb-3">
                <label class="form-label fw-semibold">Category Name *</label>
                <input type="text" name="name" id="catName" class="form-control" required placeholder="e.g. Knitwear, Oversized Hoodies">
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Slug (URL friendly)</label>
                <input type="text" name="slug" id="catSlug" class="form-control font-monospace" placeholder="e.g. knitwear">
                <div class="form-text">Leave blank to auto-generate from name.</div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Parent Category</label>
                <select name="parent_id" class="form-select">
                    <option value="">— None (Top-level Category) —</option>
                    <?php foreach ($parents as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" rows="3" class="form-control" placeholder="Short description for SEO and banner headers"></textarea>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Display Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="0">
                </div>
                <div class="col-sm-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" checked>
                        <label class="form-check-label fw-semibold" for="isActive">Active & Visible in Shop</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary px-4 fw-semibold" style="background-color: #D6A33C; border-color: #D6A33C; color: #080808;">
                Save Category
            </button>
        </form>
    </div>
</div>

<script>
document.getElementById('catName')?.addEventListener('input', function() {
    const slugInput = document.getElementById('catSlug');
    if (slugInput && !slugInput.dataset.manual) {
        slugInput.value = this.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }
});
document.getElementById('catSlug')?.addEventListener('input', function() {
    this.dataset.manual = 'true';
});
</script>

<?php include_once '../includes/admin_footer.php'; ?>
