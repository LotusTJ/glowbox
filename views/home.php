

/*
    * AI Contribution : 0%
        Individual Contribution : 100%
    
        AI-Assisted Sections: None, taken from previous lab.
        Individual Contribution: All SQL variables and queries, as well as the HTML output for the storefront page. 
     
 */


<?php
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/../core/image_upload.php';

class StorefrontModel extends Database
{
    public function getPackages()
    {
        return $this->fetchAll(
            "SELECT package_id, package_name, description, base_price, image
             FROM packages
             WHERE is_active = 1
             ORDER BY package_id ASC"
        );
    }

    public function getProducts()
    {
        return $this->fetchAll(
            "SELECT p.product_id, p.product_name, p.description, p.size_label, p.price, p.image,
                    pt.type_name
             FROM products p
             LEFT JOIN product_types pt ON pt.type_id = p.type_id
             WHERE p.is_active = 1
             ORDER BY p.product_id ASC"
        );
    }
}

$store = new StorefrontModel();
$packages = $store->getPackages();
$products = $store->getProducts();

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);
?>

<?php if ($error): ?>
    <p class="alert alert-error" style="max-width:600px;margin:20px auto;">
        <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
    </p>
<?php endif; ?>

<?php if ($success): ?>
    <p class="alert alert-success" style="max-width:600px;margin:20px auto;">
        <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
    </p>
<?php endif; ?>

<main class="shop-page">
    <section class="hero hero-compact">
        <h1 class="brand-title">GlowBox</h1>
        <p class="brand-subtitle">for Venus Skincare</p>
        <a href="<?php echo BASE_URL; ?>/views/quiz.php" class="hero-cta">Recommend A GlowBox</a>
    </section>

    <div class="shop-container">
        <section class="catalog-section">
            <div class="section-heading">
                <h2>Curated GlowBoxes</h2>
                <p>Click Details on any box to see every skincare product included inside.</p>
            </div>

            <?php if (empty($packages)): ?>
                <p class="muted-text">No GlowBoxes available yet.</p>
            <?php else: ?>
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
                            <p class="desc-text"><?php echo htmlspecialchars($pkg['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                            <p class="price-text">GHS <?php echo number_format((float)$pkg['base_price'], 2); ?> / month</p>
                            <div class="card-actions d-flex flex-wrap gap-2">
                                <a href="<?php echo BASE_URL; ?>/views/glowbox.php?id=<?php echo (int)$pkg['package_id']; ?>" class="btn-outline">Details</a>
                                <form method="POST" action="<?php echo BASE_URL; ?>/actions/add_to_cart_action.php" class="d-inline">
                                    <input type="hidden" name="item_type" value="package">
                                    <input type="hidden" name="item_id" value="<?php echo (int)$pkg['package_id']; ?>">
                                    <input type="hidden" name="qty" value="1">
                                    <input type="hidden" name="return_url" value="<?php echo BASE_URL; ?>/index.php">
                                    <button type="submit" class="btn-outline">Add to Cart</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="catalog-section">
            <div class="section-heading">
                <h2>All Skincare Products</h2>
                <p>Explore the products featured across Venus Skincare boxes.</p>
            </div>

            <?php if (empty($products)): ?>
                <p class="muted-text">No products available yet.</p>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($products as $prod): ?>
                        <?php $prodImgUrl = image_url($prod['image'] ?? null); ?>
                        <article class="catalog-card">
                            <div class="thumb-box">
                                <?php if ($prodImgUrl): ?>
                                    <img src="<?php echo htmlspecialchars($prodImgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($prod['product_name'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($prod['type_name'])): ?>
                                <span class="type-tag"><?php echo htmlspecialchars($prod['type_name'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <?php endif; ?>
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
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>

