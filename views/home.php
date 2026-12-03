<?php require_once __DIR__ . '/layout/header.php'; ?>

<?php if (isset($_SESSION['success'])): ?>
    <p class="alert alert-success" style="max-width:600px;margin:20px auto;">
        <?php echo htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
    </p>
<?php endif; ?>

<main class="hero">
    <h1 class="brand-title">GlowBox</h1>
    <p class="brand-subtitle">for Venus Skincare</p>
    <a href="<?php echo BASE_URL; ?>/views/quiz.php" class="hero-cta">Recommend A GlowBox</a>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>