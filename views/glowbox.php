/**
 * AI Contribution : 70%
 * Individual Contribution : 30%

 
 AI-Assisted Sections:
 Model class for GlowBox details, including package product retrieval and package listing.

 
 
 
 *
 Individual Contributions:
 HTML structure for GlowBox detail page, including product display.
 
 */



<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/../core/image_upload.php';

class GlowBoxDetailModel extends Database
{
    public function getPackageById($packageId)
    {
        return $this->fetchOne(
            "SELECT package_id, package_name, description, base_price, image
             FROM packages
             WHERE package_id = ? AND is_active = 1
             LIMIT 1",
            [$packageId]
        );
    }

    public function getPackageProducts($packageId)
    {
        return $this->fetchAll(
            "SELECT p.product_id, p.product_name, p.description, p.size_label, p.image,
                    pt.type_name, pp.qty
             FROM package_products pp
             INNER JOIN products p ON p.product_id = pp.product_id
             LEFT JOIN product_types pt ON pt.type_id = p.type_id
             WHERE pp.package_id = ? AND p.is_active = 1
             ORDER BY p.product_id ASC",
            [$packageId]
        );
    }

    public function getAllPackages()
    {
        return $this->fetchAll(
            "SELECT package_id, package_name, base_price, image
             FROM packages
             WHERE is_active = 1
             ORDER BY package_id ASC"
        );
    }
}

$model = new GlowBoxDetailModel();
$packageId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$package = $packageId ? $model->getPackageById((int)$packageId) : null;
$items = $package ? $model->getPackageProducts((int)$package['package_id']) : [];
$allPackages = $model->getAllPackages();

require_once __DIR__ . '/layout/header.php';
?>

<main class="shop-page">
    <div class="shop-container">
        <?php if (!$package): ?>
            <div class="alert alert-error" role="alert">
                GlowBox not found. Select a GlowBox below to view what is inside.
            </div>
            <div class="grid-3">
                <?php foreach ($allPackages as $pkg): ?>
                    <?php $pkgImgUrl = image_url($pkg['image'] ?? null); ?>
                    <div class="catalog-card">
                        <div class="thumb-box">
                            <?php if ($pkgImgUrl): ?>
                                <img src="<?php echo htmlspecialchars($pkgImgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($pkg['package_name'], ENT_QUOTES, 'UTF-8'); ?>">
                            <?php endif; ?>
                        </div>
                        <h3><?php echo htmlspecialchars($pkg['package_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        <p class="price-text">GHS <?php echo number_format((float)$pkg['base_price'], 2); ?> / month</p>
                        <div class="card-actions d-flex flex-wrap gap-2">
                            <a href="<?php echo BASE_URL; ?>/views/glowbox.php?id=<?php echo (int)$pkg['package_id']; ?>" class="btn-outline">Details</a>
                            <form method="POST" action="<?php echo BASE_URL; ?>/actions/add_to_cart_action.php" class="d-inline">
                                <input type="hidden" name="item_type" value="package">
                                <input type="hidden" name="item_id" value="<?php echo (int)$pkg['package_id']; ?>">
                                <input type="hidden" name="qty" value="1">
                                <input type="hidden" name="return_url" value="<?php echo BASE_URL; ?>/views/glowbox.php">
                                <button type="submit" class="btn-outline">Add to Cart</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <?php $detailImgUrl = image_url($package['image'] ?? null); ?>
            <div class="mb-3">
                <a href="<?php echo BASE_URL; ?>/index.php" class="back-link">&larr; Back to GlowBox Shop</a>
            </div>

            <section class="box-detail-hero">
                <div class="box-detail-thumb">
                    <?php if ($detailImgUrl): ?>
                        <img src="<?php echo htmlspecialchars($detailImgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($package['package_name'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php endif; ?>
                </div>
                <div class="box-detail-info">
                    <span class="badge">Monthly Curated Box</span>
                    <h1><?php echo htmlspecialchars($package['package_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="box-detail-price">GHS <?php echo number_format((float)$package['base_price'], 2); ?> / month</p>
                    <p class="box-detail-desc"><?php echo htmlspecialchars($package['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>

                    <form method="POST" action="<?php echo BASE_URL; ?>/actions/add_to_cart_action.php" class="d-flex flex-wrap align-items-center gap-2 mb-4">
                        <input type="hidden" name="item_type" value="package">
                        <input type="hidden" name="item_id" value="<?php echo (int)$package['package_id']; ?>">
                        <input type="hidden" name="return_url" value="<?php echo BASE_URL; ?>/views/glowbox.php?id=<?php echo (int)$package['package_id']; ?>">
                        <label for="box_qty" class="small fw-semibold mb-0">Qty:</label>
                        <input type="number" id="box_qty" name="qty" min="1" max="99" value="1" style="width: 72px;" class="form-control form-control-sm">
                        <button type="submit" class="hero-cta mt-0 py-2 px-4">Add GlowBox to Cart</button>
                    </form>

                    <div class="box-switcher">
                        <?php foreach ($allPackages as $otherPkg): ?>
                            <a
                                href="<?php echo BASE_URL; ?>/views/glowbox.php?id=<?php echo (int)$otherPkg['package_id']; ?>"
                                class="pill-link <?php echo ((int)$otherPkg['package_id'] === (int)$package['package_id']) ? 'active' : ''; ?>"
                            >
                                <?php echo htmlspecialchars($otherPkg['package_name'], ENT_QUOTES, 'UTF-8'); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </section>

            <section class="box-contents-section">
                <h2>What's Inside This GlowBox</h2>
                <?php if (empty($items)): ?>
                    <p class="muted-text">No products are assigned to this GlowBox yet.</p>
                <?php else: ?>
                    <div class="grid-3">
                        <?php foreach ($items as $prod): ?>
                            <?php $prodImgUrl = image_url($prod['image'] ?? null); ?>
                            <article class="catalog-card">
                                <div class="thumb-box">
                                    <?php if ($prodImgUrl): ?>
                                        <img src="<?php echo htmlspecialchars($prodImgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="card-meta">
                                    <?php if (!empty($prod['type_name'])): ?>
                                        <span><?php echo htmlspecialchars($prod['type_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php endif; ?>
                                    <span>Qty: <?php echo (int)$prod['qty']; ?></span>
                                </div>
                                <h3><?php echo htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                <?php if (!empty($prod['size_label'])): ?>
                                    <p class="size-text"><?php echo htmlspecialchars($prod['size_label'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <?php endif; ?>
                                <p class="desc-text mb-0"><?php echo htmlspecialchars($prod['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>