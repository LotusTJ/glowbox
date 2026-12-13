
/*

    AI Contribution : 10%
    Indivual Contribution : 90%

    AI-Assisted Sections:
    - Session management error fixes

    Individual Contribution:
    - Login form HTML structure, error/success message handling, and form submission routing.
    -Session management and redirection logic for logged-in users.






*/


<?php
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$oldEmail = $_SESSION['old_login']['email'] ?? '';
unset($_SESSION['old_login']);

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

require_once __DIR__ . '/layout/header.php';
?>

<main class="auth-page">
    <section class="auth-card">
        <h1>Sign In</h1>
        <p class="auth-sub">Welcome back to GlowBox by Venus Skincare.</p>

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

        <form id="loginForm" action="<?php echo BASE_URL; ?>/actions/login_action.php" method="POST" novalidate>
            <div class="field">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo htmlspecialchars($oldEmail, ENT_QUOTES, 'UTF-8'); ?>"
                    required
                    autocomplete="email"
                >
                <small class="error-msg" id="email-error"></small>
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
                <small class="error-msg" id="password-error"></small>
            </div>

            <button type="submit" id="loginBtn" class="btn-primary">Log In</button>
        </form>

        <p class="auth-switch">
            Don't have an account? <a href="<?php echo BASE_URL; ?>/views/register.php">Sign up</a>
        </p>
    </section>
</main>

<script src="<?php echo BASE_URL; ?>/js/validate.js"></script>
<?php require_once __DIR__ . '/layout/footer.php'; ?>