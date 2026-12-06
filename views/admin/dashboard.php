<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';

require_admin();

class AdminDashboardModel extends Database
{
    public function getStats()
    {
        $boxes = $this->fetchOne("SELECT COUNT(*) AS total FROM packages");
        $products = $this->fetchOne("SELECT COUNT(*) AS total FROM products WHERE is_active = 1");
        $attempts = $this->fetchOne("SELECT COUNT(*) AS total FROM quiz_attempts");
        $users = $this->fetchOne("SELECT COUNT(*) AS total FROM users");

        return [
            'boxes'    => (int)($boxes['total'] ?? 0),
            'products' => (int)($products['total'] ?? 0),
            'attempts' => (int)($attempts['total'] ?? 0),
            'users'    => (int)($users['total'] ?? 0),
        ];
    }

    public function getRecentPackages()
    {
        return $this->fetchAll(
            "SELECT package_id, package_name, description, base_price, is_active, created_at
             FROM packages
             ORDER BY package_id DESC
             LIMIT 6"
        );
    }
}

$dashModel = new AdminDashboardModel();
$stats = $dashModel->getStats();
$recentPackages = $dashModel->getRecentPackages();

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

require_once __DIR__ . '/../layout/header.php';
?>

<main class="shop-page">
    <div class="shop-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <span class="badge">Admin Dashboard</span>
                <h1 class="mb-1">GlowBox Control Center</h1>
                <p class="muted-text mb-0">
                    Signed in as <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?>.
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?php echo BASE_URL; ?>/views/admin/admin_glowbox.php" class="hero-cta mt-0">
                    + Make a GlowBox &amp; Matrix
                </a>
                <a href="<?php echo BASE_URL; ?>/index.php" class="btn-outline align-self-center">
                    View Storefront
                </a>
            </div>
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

        <section class="grid-3 mb-5" style="grid-template-columns: repeat(4, minmax(0, 1fr));">
            <div class="catalog-card">
                <span class="type-tag">GlowBoxes</span>
                <h3><?php echo $stats['boxes']; ?></h3>
                <p class="desc-text mb-0">Total curated packages</p>
            </div>
            <div class="catalog-card">
                <span class="type-tag">Products</span>
                <h3><?php echo $stats['products']; ?></h3>
                <p class="desc-text mb-0">Active skincare items</p>
            </div>
            <div class="catalog-card">
                <span class="type-tag">Quiz Runs</span>
                <h3><?php echo $stats['attempts']; ?></h3>
                <p class="desc-text mb-0">Submitted skin quizzes</p>
            </div>
            <div class="catalog-card">
                <span class="type-tag">Customers</span>
                <h3><?php echo $stats['users']; ?></h3>
                <p class="desc-text mb-0">Registered accounts</p>
            </div>
        </section>

        <section class="catalog-section">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="mb-0">Recent GlowBoxes</h2>
                    
                <a href="<?php echo BASE_URL; ?>/views/admin/admin_glowbox.php" class="btn-outline">
                    Open GlowBox Builder
                </a>
            </div>

            <?php if (empty($recentPackages)): ?>
                <div class="catalog-card">
                    <p class="desc-text mb-3">No GlowBoxes created yet.</p>
                    <div class="card-actions">
                        <a href="<?php echo BASE_URL; ?>/views/admin/admin_glowbox.php" class="btn-outline">Create Your First GlowBox</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="grid-3">
                    <?php foreach ($recentPackages as $pkg): ?>
                        <article class="catalog-card">
                            <h3><?php echo htmlspecialchars($pkg['package_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <p class="price-text">GHS <?php echo number_format((float)$pkg['base_price'], 2); ?> / month</p>
                            <p class="desc-text"><?php echo htmlspecialchars($pkg['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                            <div class="card-actions d-flex gap-2">
                                <a href="<?php echo BASE_URL; ?>/views/glowbox.php?id=<?php echo (int)$pkg['package_id']; ?>" class="btn-outline">View Box</a>
                                <a href="<?php echo BASE_URL; ?>/views/admin/admin_glowbox.php" class="btn-outline">Manage in Builder</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>