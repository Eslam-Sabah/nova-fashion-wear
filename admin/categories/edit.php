<?php
/**
 * NØVA Admin — Edit Category
 * File: admin/categories/edit.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();
$id = (int)($_GET['id'] ?? 0);

$category = $db->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
$category->execute([':id' => $id]);
$cat = $category->fetch(PDO::FETCH_ASSOC);

if (!$cat) {
    header('Location: index.php'); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($_POST['name'] ?? '');
    $slug        = trim($_POST['slug'] ?? '');
    $parentId    = !empty($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
    $description = trim($_POST['description'] ?? '');
    $sortOrder   = (int)($_POST['sort_order'] ?? 0);
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    if (empty($name)) {
        $error = 'Category name is required.';
    } else {
        try {
            $stmt = $db->prepare('UPDATE categories SET parent_id = :pid, name = :name, slug = :slug, description = :desc, is_active = :active, sort_order = :sort WHERE id = :id');
            $stmt->execute([
                ':pid'    => $parentId,
                ':name'   => $name,
                ':slug'   => $slug,
                ':desc'   => $description ?: null,
                ':active' => $isActive,
                ':sort'   => $sortOrder,
                ':id'     => $id
            ]);
            header('Location: index.php'); exit;
        } catch (\Throwable $e) {
            $error = 'Failed to update category: ' . $e->getMessage();
        }
    }
}

$parents = $db->prepare('SELECT id, name FROM categories WHERE parent_id IS NULL AND id != :id ORDER BY name ASC');
$parents->execute([':id' => $id]);
$parentsList = $parents->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Edit Category: ' . $cat['name'];
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Categories', 'url' => 'index.php'],
    ['label' => 'Edit', 'url' => 'edit.php?id=' . $id]
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Edit Category</h1>
        <p class="page-subtitle">Update settings for <?= htmlspecialchars($cat['name']) ?>.</p>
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
        <form method="POST" action="edit.php?id=<?= $id ?>">
            <div class="mb-3">
                <label class="form-label fw-semibold">Category Name *</label>
                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($cat['name']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Slug (URL friendly)</label>
                <input type="text" name="slug" class="form-control font-monospace" value="<?= htmlspecialchars($cat['slug']) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Parent Category</label>
                <select name="parent_id" class="form-select">
                    <option value="">— None (Top-level Category) —</option>
                    <?php foreach ($parentsList as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= $cat['parent_id'] == $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" rows="3" class="form-control"><?= htmlspecialchars($cat['description'] ?? '') ?></textarea>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Display Sort Order</label>
                    <input type="number" name="sort_order" class="form-control" value="<?= (int)$cat['sort_order'] ?>">
                </div>
                <div class="col-sm-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="isActive" <?= $cat['is_active'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="isActive">Active & Visible in Shop</label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary px-4 fw-semibold" style="background-color: #D6A33C; border-color: #D6A33C; color: #080808;">
                Update Category
            </button>
        </form>
    </div>
</div>

<?php include_once '../includes/admin_footer.php'; ?>
