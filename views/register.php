/**
 * AI Contribution : 0%
    Individual Contribution : 100%
 
    AI-Assisted Sections: None, taken from previous lab, just modified a bit. 
    Individual Contribution: Register page HTML form, session handling, and error display logic.

     
 */


<?php
require_once __DIR__ . '/../core/core.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

require_once __DIR__ . '/layout/header.php';
?>

<main class="auth-page">
    <div class="auth-card">
        <h1>Create your account</h1>
        <p class="auth-sub">Join GlowBox and get skincare picked for you.</p>

        <?php if (isset($_SESSION['error'])): ?>
            <p class="alert alert-error"><?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?></p>
        <?php endif; ?>

        <form id="registerForm" action="<?php echo BASE_URL; ?>/actions/register_action.php" method="POST" novalidate>
            <div class="field">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" maxlength="100"
                       value="<?php echo htmlspecialchars($old['full_name'] ?? ''); ?>">
                <span class="error-msg" id="full_name-error"></span>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" maxlength="100"
                       value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>">
                <span class="error-msg" id="email-error"></span>
            </div>

            <div class="field">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" maxlength="20"
                       value="<?php echo htmlspecialchars($old['phone'] ?? ''); ?>">
                <span class="error-msg" id="phone-error"></span>
            </div>

                        <div class="field">
                <label for="address_line">Delivery address</label>
                <input type="text" id="address_line" name="address_line" maxlength="150"
                       value="<?php echo htmlspecialchars($old['address_line'] ?? ''); ?>">
                <span class="error-msg" id="address_line-error"></span>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password">
                <span class="hint">8+ characters with upper and lower case, a number and a symbol.</span>
                <span class="error-msg" id="password-error"></span>
            </div>

            <div class="field">
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password">
                <span class="error-msg" id="confirm_password-error"></span>
            </div>

            <button type="submit" class="btn-primary" id="registerBtn">Create account</button>
        </form>

        <p class="auth-switch">Already have an account? <a href="<?php echo BASE_URL; ?>/views/login.php">Log in</a></p>
    </div>
</main>

<script src="<?php echo BASE_URL; ?>/js/validate.js"></script>
<?php require_once __DIR__ . '/layout/footer.php'; ?>