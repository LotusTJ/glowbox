
**
 * AI Contribution : 0%
    Individual Contribution : 100%

    AI-Assisted Sections: None, taken from previous lab. 
    Individual Contribution:
    - Database connection and query execution methods.

    
     
 */

<?php
require_once __DIR__ . '/../../core/core.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GlowBox | Venus Skincare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo e(BASE_URL); ?>/css/style.css?v=5">
</head>
<body>

<nav class="site-nav">
    <a class="nav-logo" href="<?php echo e(BASE_URL); ?>/index.php">GlowBox</a>
    <div class="nav-links">
        <a href="<?php echo e(BASE_URL); ?>/views/cart.php" class="nav-cart-link" aria-label="Cart">
            <img src="<?php echo e(BASE_URL); ?>/assets/icons/cart.svg" alt="" class="cart-icon">
            <span>Cart</span>
        </a>
        <?php if (is_logged_in()): ?>
            <a href="<?php echo e(BASE_URL); ?>/views/orders.php">My Orders</a>
            <span class="nav-user">Hi, <?php echo e($_SESSION['user_name'] ?? ''); ?></span>
            <?php if (is_admin()): ?>
                <a href="<?php echo e(BASE_URL); ?>/views/admin/dashboard.php">Admin Dashboard</a>
                <a href="<?php echo e(BASE_URL); ?>/views/admin/admin_glowbox.php">Admin Box Builder</a>
            <?php endif; ?>
            <a href="<?php echo e(BASE_URL); ?>/actions/logout_action.php">Logout</a>
        <?php else: ?>
            <a href="<?php echo e(BASE_URL); ?>/views/login.php">Login</a>
            <a class="nav-cta" href="<?php echo e(BASE_URL); ?>/views/register.php">Sign up</a>
        <?php endif; ?>
    </div>
</nav>