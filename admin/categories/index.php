<?php
/**
 * NØVA Admin — Categories List
 * File: admin/categories/index.php
 */
session_start();
require_once '../../config/database.php';
require_once '../../config/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: ../../auth/login.php'); exit;
}

$db = Database::getInstance()->getConnection();

// Handle Delete
if (isset($_GET['delete'])) {
    $delId = (int)$_GET['delete'];
    try {
        $stmt = $db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $delId]);
        header('Location: index.php?msg=deleted'); exit;
    } catch (\Throwable $e) {
        $error = 'Cannot delete category that contains products.';
    }
}

$categories = $db->query("
    SELECT c.*, parent.name AS parent_name,
           (SELECT COUNT(*) FROM products WHERE category_id = c.id) AS product_count
      FROM categories c
 LEFT JOIN categories parent ON parent.id = c.parent_id
  ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Categories';
$breadcrumbs = [
    ['label' => 'Dashboard', 'url' => '../dashboard.php'],
    ['label' => 'Categories', 'url' => 'index.php']
];

include_once '../includes/admin_header.php';
?>

<div class="content-header">
    <div>
        <h1 class="page-title">Categories</h1>
        <p class="page-subtitle">Manage garment collections and category hierarchies.</p>
    </div>
    <a href="add.php" class="btn btn-primary" style="background-color: #D6A33C; border-color: #D6A33C; color: #080808; font-weight: 600;">
        <i class="fas fa-plus me-1"></i> Add Category
    </a>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        Category removed successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($error) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 60px;">ID</th>
                        <th>Name</th>
                        <th>Slug</th>
                        <th>Parent</th>
                        <th>Products</th>
                        <th>Status</th>
                        <th>Sort</th>
                        <th class="text-end" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">No categories created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td class="text-muted small"><?= $cat['id'] ?></td>
                                <td class="fw-semibold text-dark">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </td>
                                <td class="font-monospace small text-muted"><?= htmlspecialchars($cat['slug']) ?></td>
                                <td><?= htmlspecialchars($cat['parent_name'] ?? '— (Top Level)') ?></td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= (int)$cat['product_count'] ?> items
                                    </span>
                                </td>
                                <td>
                                    <?php if ($cat['is_active']): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Hidden</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted"><?= $cat['sort_order'] ?></td>
                                <td class="text-end">
                                    <a href="edit.php?id=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-secondary me-1" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="index.php?delete=<?= $cat['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete category?')" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include_once '../includes/admin_footer.php'; ?>
