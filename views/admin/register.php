<?php
require_once __DIR__ . '/../../core/core.php';

if (is_logged_in() && is_admin()) {
    redirect(BASE_URL . '/views/admin/dashboard.php');
}

$old = $_SESSION['old_admin_register'] ?? [];
unset($_SESSION['old_admin_register']);

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

require_once __DIR__ . '/../layout/header.php';
?>

<main class="auth-page">
    <section class="auth-card">
        <span class="badge">Restricted Access</span>
        <h1>Create Admin Account</h1>
        <p class="auth-sub">Venus Skincare &middot; GlowBox Administrator Registration</p>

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

        <form action="<?php echo BASE_URL; ?>/actions/admin/admin_register_action.php" method="POST" novalidate>
            <div class="field">
                <label for="full_name">Full Name</label>
                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    value="<?php echo htmlspecialchars($old['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    autocomplete="name"
                >
            </div>

            <div class="field">
                <label for="email">Admin Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    autocomplete="email"
                >
            </div>

            <div class="field">
                <label for="phone">Phone Number <span class="text-muted fw-normal">(optional)</span></label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    value="<?php echo htmlspecialchars($old['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    autocomplete="tel"
                >
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="password">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >
                    <small class="hint">Minimum 8 characters.</small>
                </div>

                <div class="field">
                    <label for="confirm_password">Confirm Password</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        required
                        autocomplete="new-password"
                    >
                </div>
            </div>

            <button type="submit" class="btn-primary">Register Admin Account</button>
        </form>

        <p class="auth-switch">
            Already have an admin account? <a href="<?php echo BASE_URL; ?>/views/admin/login.php">Admin Sign In</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>