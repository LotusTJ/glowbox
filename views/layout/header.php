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
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/style.css?v=3">
</head>
<body>

<nav class="site-nav">
    <a class="nav-logo" href="<?php echo BASE_URL; ?>/index.php">GlowBox</a>
    <div class="nav-links">
        <?php if (is_logged_in()): ?>
            <span class="nav-user">Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></span>
            <a href="<?php echo BASE_URL; ?>/logout.php">Logout</a>
        <?php else: ?>
            <a href="<?php echo BASE_URL; ?>/views/login.php">Login</a>
            <a class="nav-cta" href="<?php echo BASE_URL; ?>/views/register.php">Sign up</a>
        <?php endif; ?>
    </div>
</nav>