<?php
require_once __DIR__ . '/../../core/core.php';

if (is_logged_in() && is_admin()) {
    redirect(BASE_URL . '/views/admin/dashboard.php');
}

$oldEmail = $_SESSION['old_admin_login']['email'] ?? '';
unset($_SESSION['old_admin_login']);

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

require_once __DIR__ . '/../layout/header.php';
?>

<main class="auth-page">
    <section class="auth-card">
        <span class="badge">Restricted Access</span>
        <h1>Admin Sign In</h1>
        <p class="auth-sub">Venus Skincare &middot; GlowBox Management Portal</p>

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

        <form action="<?php echo BASE_URL; ?>/actions/admin/admin_login_action.php" method="POST" novalidate>
            <div class="field">
                <label for="email">Admin Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    autocomplete="email"
                >
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" class="btn-primary">Enter Admin Dashboard</button>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>