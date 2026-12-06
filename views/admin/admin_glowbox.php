<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';
require_once __DIR__ . '/../../core/image_upload.php';

require_admin();

class AdminGlowBoxViewModel extends Database
{
    public function getSkinCategories()
    {
        return $this->fetchAll(
            "SELECT category_id, category_name, category_type
             FROM skin_categories
             ORDER BY category_id ASC"
        );
    }

    public function getProductTypes()
    {
        return $this->fetchAll(
            "SELECT type_id, type_name
             FROM product_types
             ORDER BY type_id ASC"
        );
    }

    public function getActiveProducts()
    {
        return $this->fetchAll(
            "SELECT p.product_id, p.product_name, p.price, p.size_label, p.stock_qty, p.image, pt.type_name
             FROM products p
             LEFT JOIN product_types pt ON pt.type_id = p.type_id
             WHERE p.is_active = 1
             ORDER BY p.product_id ASC"
        );
    }

    public function getAllProductCategoryScores()
    {
        $rows = $this->fetchAll(
            "SELECT product_id, category_id, score
             FROM product_category_scores"
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['product_id']][(int)$row['category_id']] = (int)$row['score'];
        }
        return $map;
    }

    public function getPackagesWithItems()
    {
        $packages = $this->fetchAll(
            "SELECT package_id, package_name, description, base_price, image, is_active, created_at
             FROM packages
             ORDER BY package_id DESC"
        );

        $items = $this->fetchAll(
            "SELECT pp.package_id, pp.qty, p.product_id, p.product_name, p.price
             FROM package_products pp
             INNER JOIN products p ON p.product_id = pp.product_id
             ORDER BY p.product_id ASC"
        );

        $groupedItems = [];
        foreach ($items as $item) {
            $groupedItems[(int)$item['package_id']][] = $item;
        }

        foreach ($packages as &$pkg) {
            $pkg['items'] = $groupedItems[(int)$pkg['package_id']] ?? [];
        }
        unset($pkg);

        return $packages;
    }
}

$viewModel = new AdminGlowBoxViewModel();
$categories = $viewModel->getSkinCategories();
$productTypes = $viewModel->getProductTypes();
$products = $viewModel->getActiveProducts();
$scoreMatrix = $viewModel->getAllProductCategoryScores();
$packages = $viewModel->getPackagesWithItems();

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

require_once __DIR__ . '/../layout/header.php';
?>

<main class="shop-page">
    <div class="shop-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="mb-1">Admin: GlowBox Builder &amp; Matrix</h1>
                <p class="muted-text mb-0">Create GlowBoxes, upload product &amp; box images, and set numerical category scores (0–10).</p>
            </div>
            <a href="<?php echo BASE_URL; ?>/index.php" class="btn-outline">View Storefront</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" role="status">
                <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <!-- 1. Create a New GlowBox + Select Products + Inline Matrix Scores -->
        <section class="auth-card mb-5" style="max-width: 100%;">
            <h2>1. Create a New GlowBox</h2>
            <p class="auth-sub">Set box details, upload a GlowBox image, check which products go inside, and assign category matrix weights (0–10).</p>

            <form method="POST" action="<?php echo BASE_URL; ?>/actions/admin/create_glowbox_action.php" enctype="multipart/form-data">
                <div class="field-row mb-3">
                    <div class="field">
                        <label for="package_name">GlowBox Name</label>
                        <input type="text" id="package_name" name="package_name" placeholder="e.g., Dewy Barrier Box" required>
                    </div>
                    <div class="field">
                        <label for="base_price">Monthly Price (GHS)</label>
                        <input type="number" step="0.01" min="0" id="base_price" name="base_price" placeholder="195.00" required>
                    </div>
                </div>

                <div class="field-row mb-3">
                    <div class="field">
                        <label for="package_description">Description</label>
                        <input type="text" id="package_description" name="package_description" placeholder="Short summary of who this box is for and what it targets.">
                    </div>
                    <div class="field">
                        <label for="glowbox_image">GlowBox Image <span class="text-muted fw-normal">(JPG, PNG, WEBP)</span></label>
                        <input type="file" id="glowbox_image" name="glowbox_image" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <h3 class="h5 mb-3">Select Products Inside This GlowBox</h3>
                <?php if (empty($products)): ?>
                    <p class="muted-text mb-3">No active products yet. Add a product in Section 3 below first.</p>
                <?php else: ?>
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered align-middle bg-white">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 70px;">Include</th>
                                    <th>Product</th>
                                    <th style="width: 110px;">Qty</th>
                                    <th>Numerical Category Scores (0–10)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($products as $prod): ?>
                                    <?php $pid = (int)$prod['product_id']; ?>
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" name="include_product[]" value="<?php echo $pid; ?>">
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($prod['type_name'] ?? 'Item', ENT_QUOTES, 'UTF-8'); ?> &middot;
                                                GHS <?php echo number_format((float)$prod['price'], 2); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <input
                                                type="number"
                                                min="1"
                                                max="99"
                                                name="product_qty[<?php echo $pid; ?>]"
                                                value="1"
                                                class="form-control form-control-sm"
                                            >
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-2">
                                                <?php foreach ($categories as $cat): ?>
                                                    <?php
                                                    $cid = (int)$cat['category_id'];
                                                    $curVal = $scoreMatrix[$pid][$cid] ?? 0;
                                                    ?>
                                                    <label class="small d-inline-flex align-items-center gap-1 border rounded px-2 py-1 bg-light">
                                                        <span><?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                        <input
                                                            type="number"
                                                            min="0"
                                                            max="10"
                                                            name="box_product_scores[<?php echo $pid; ?>][<?php echo $cid; ?>]"
                                                            value="<?php echo $curVal; ?>"
                                                            style="width: 54px;"
                                                            class="form-control form-control-sm p-1 text-center"
                                                        >
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <button type="submit" class="btn-primary">Create GlowBox</button>
            </form>
        </section>

        <!-- 2. Dedicated Product-Category Matrix Editor -->
        <section class="auth-card mb-5" style="max-width: 100%;">
            <h2>2. Product Category Matrix Editor</h2>
            <p class="auth-sub">Tune how strongly a single product maps to each skin category (0 = none, 5 = strong, 10 = max).</p>

            <?php if (!empty($products)): ?>
                <form method="POST" action="<?php echo BASE_URL; ?>/actions/admin/save_product_matrix_action.php">
                    <div class="field mb-3" style="max-width: 420px;">
                        <label for="matrix_product_id">Choose Product</label>
                        <select id="matrix_product_id" name="matrix_product_id" class="form-select" required>
                            <?php foreach ($products as $prod): ?>
                                <option value="<?php echo (int)$prod['product_id']; ?>">
                                    #<?php echo (int)$prod['product_id']; ?> — <?php echo htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-4">
                        <?php foreach ($categories as $cat): ?>
                            <?php $cid = (int)$cat['category_id']; ?>
                            <div class="col-6 col-md-4 col-lg-3">
                                <label class="form-label small fw-semibold mb-1" for="cat_score_<?php echo $cid; ?>">
                                    <?php echo htmlspecialchars($cat['category_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    <span class="text-muted">(<?php echo htmlspecialchars($cat['category_type'], ENT_QUOTES, 'UTF-8'); ?>)</span>
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    max="10"
                                    id="cat_score_<?php echo $cid; ?>"
                                    name="cat_scores[<?php echo $cid; ?>]"
                                    value="0"
                                    class="form-control form-control-sm"
                                >
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="submit" class="btn-primary">Save Product Matrix Scores</button>
                </form>
            <?php else: ?>
                <p class="muted-text">Add products below to edit their category scores.</p>
            <?php endif; ?>
        </section>

        <!-- 3. Quick Add Skincare Product -->
        <section class="auth-card mb-5" style="max-width: 100%;">
            <h2>3. Add a Skincare Product</h2>
            <p class="auth-sub">Create new products with an image so they can be placed inside GlowBoxes.</p>

            <form method="POST" action="<?php echo BASE_URL; ?>/actions/admin/create_product_action.php" enctype="multipart/form-data">
                <div class="field-row mb-3">
                    <div class="field">
                        <label for="product_name">Product Name</label>
                        <input type="text" id="product_name" name="product_name" placeholder="e.g., Venus Niacinamide Drops" required>
                    </div>
                    <div class="field">
                        <label for="type_id">Product Type</label>
                        <select id="type_id" name="type_id" class="form-select" required>
                            <?php foreach ($productTypes as $pt): ?>
                                <option value="<?php echo (int)$pt['type_id']; ?>">
                                    <?php echo htmlspecialchars($pt['type_name'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="field-row mb-3">
                    <div class="field">
                        <label for="product_price">Price (GHS)</label>
                        <input type="number" step="0.01" min="0" id="product_price" name="product_price" placeholder="75.00" required>
                    </div>
                    <div class="field">
                        <label for="size_label">Size Label</label>
                        <input type="text" id="size_label" name="size_label" placeholder="30ml">
                    </div>
                    <div class="field">
                        <label for="stock_qty">Stock Qty</label>
                        <input type="number" min="0" id="stock_qty" name="stock_qty" value="50" required>
                    </div>
                </div>

                <div class="field-row mb-3">
                    <div class="field">
                        <label for="product_description">Description</label>
                        <input type="text" id="product_description" name="product_description" placeholder="Brief product description...">
                    </div>
                    <div class="field">
                        <label for="product_image">Product Image <span class="text-muted fw-normal">(JPG, PNG, WEBP)</span></label>
                        <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <button type="submit" class="btn-primary">Add Product</button>
            </form>
        </section>

        <!-- 4. Existing GlowBoxes Overview -->
        <section class="catalog-section">
            <div class="section-heading">
                <h2>Existing GlowBoxes</h2>
                <p>All packages currently in the database and the products inside each.</p>
            </div>

            <div class="grid-3">
                <?php foreach ($packages as $pkg): ?>
                    <?php $pkgImgUrl = image_url($pkg['image'] ?? null); ?>
                    <article class="catalog-card">
                        <div class="thumb-box">
                            <?php if ($pkgImgUrl): ?>
                                <img src="<?php echo htmlspecialchars($pkgImgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($pkg['package_name'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars($pkg['package_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="price-text">GHS <?php echo number_format((float)$pkg['base_price'], 2); ?> / month</p>
                        <p class="desc-text"><?php echo htmlspecialchars($pkg['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="mb-3 small">
                            <strong>Contents:</strong>
                            <?php if (empty($pkg['items'])): ?>
                                <span class="text-muted">None</span>
                            <?php else: ?>
                                <ul class="mb-0 ps-3 mt-1">
                                    <?php foreach ($pkg['items'] as $it): ?>
                                        <li>
                                            <?php echo htmlspecialchars($it['product_name'], ENT_QUOTES, 'UTF-8'); ?>
                                            (x<?php echo (int)$it['qty']; ?>)
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo BASE_URL; ?>/views/glowbox.php?id=<?php echo (int)$pkg['package_id']; ?>" class="btn-outline">View Box Page</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const matrixSelect = document.getElementById('matrix_product_id');
    if (!matrixSelect) return;

    const existingScores = <?php echo json_encode($scoreMatrix, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const categoryIds = <?php echo json_encode(array_map(fn($c) => (int)$c['category_id'], $categories)); ?>;

    function loadScoresForProduct() {
        const pid = parseInt(matrixSelect.value, 10);
        const prodMap = existingScores[pid] || {};
        categoryIds.forEach(function (cid) {
            const input = document.getElementById('cat_score_' + cid);
            if (input) {
                input.value = prodMap[cid] ?? 0;
            }
        });
    }

    matrixSelect.addEventListener('change', loadScoresForProduct);
    loadScoresForProduct();
});
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>