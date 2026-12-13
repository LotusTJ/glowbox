

/**
 * AI Contribution: approx 90%
 * Individual Contribution: approx 10%
 *
 * AI-Assisted Sections:
 * - Cart data retrieval logic (CheckoutViewModel class and SQL joins for packages/products)
 * - Checkout HTML form layout, responsive grid structure, and order summary rendering
 * - XSS output escaping (htmlspecialchars) and session flash error/old-input handling
 *
 * Individual Contributions:
 * - Integration with Paystack checkout.
 * - Routing endpoints and layout structure alignment
 */


<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';

require_login();

class CheckoutViewModel extends Database
{
    public function getCart($userId)
    {
        $pkgs = $this->fetchAll(
            "SELECT ci.item_type, ci.item_id, ci.qty,
                    p.package_name AS title, p.base_price AS unit_price
             FROM cart_items ci
             INNER JOIN packages p ON p.package_id = ci.item_id
             WHERE ci.user_id = ? AND ci.item_type = 'package' AND p.is_active = 1",
            [$userId]
        );

        $prods = $this->fetchAll(
            "SELECT ci.item_type, ci.item_id, ci.qty,
                    pr.product_name AS title, pr.price AS unit_price
             FROM cart_items ci
             INNER JOIN products pr ON pr.product_id = ci.item_id
             WHERE ci.user_id = ? AND ci.item_type = 'product' AND pr.is_active = 1",
            [$userId]
        );

        return array_merge($pkgs, $prods);
    }
}

$checkoutModel = new CheckoutViewModel();
$items = $checkoutModel->getCart((int)$_SESSION['user_id']);

if (empty($items)) {
    $_SESSION['error'] = 'Add items to your cart before proceeding to payment.';
    redirect(BASE_URL . '/views/cart.php');
}

$total = 0.0;
foreach ($items as $it) {
    $total += (float)$it['unit_price'] * (int)$it['qty'];
}

$old = $_SESSION['old_checkout'] ?? [];
unset($_SESSION['old_checkout']);

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$defaultName = $old['full_name'] ?? ($_SESSION['user_name'] ?? '');
$defaultEmail = $old['email'] ?? ($_SESSION['user_email'] ?? '');
$defaultPhone = $old['phone'] ?? '';
$defaultAddress = $old['delivery_address'] ?? '';
$defaultCity = $old['city'] ?? '';

require_once __DIR__ . '/layout/header.php';
?>

<main class="shop-page">
    <div class="shop-container">
        <div class="mb-3">
            <a href="<?php echo BASE_URL; ?>/views/cart.php" class="back-link">&larr; Back to Cart</a>
        </div>

        <h1 class="mb-1">Checkout with Paystack</h1>
        <p class="muted-text mb-4">Enter your delivery details and continue to Paystack's test checkout.</p>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <section class="auth-card" style="max-width: 100%;">
                    <h2>Delivery Details</h2>
                    <p class="auth-sub">You will complete payment securely on Paystack.</p>

                    <form method="POST" action="<?php echo BASE_URL; ?>/actions/checkout_action.php">
                        <div class="field-row">
                            <div class="field">
                                <label for="full_name">Full Name</label>
                                <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($defaultName, ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>
                            <div class="field">
                                <label for="phone">Phone Number</label>
                                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($defaultPhone, ENT_QUOTES, 'UTF-8'); ?>" placeholder="024 000 0000" required>
                            </div>
                        </div>

                        <div class="field">
                            <label for="email">Email Address (for Paystack receipt)</label>
                            <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($defaultEmail, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>

                        <div class="field-row">
                            <div class="field">
                                <label for="city">City / Region</label>
                                <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($defaultCity, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Accra / Berekuso / Lagos" required>
                            </div>
                            <div class="field">
                                <label for="delivery_address">Street / Delivery Address</label>
                                <input type="text" id="delivery_address" name="delivery_address" value="<?php echo htmlspecialchars($defaultAddress, ENT_QUOTES, 'UTF-8'); ?>" placeholder="House / landmark / campus" required>
                            </div>
                        </div>

                        <button type="submit" class="btn-primary mt-2">
                            Continue to Paystack &middot; GHS <?php echo number_format($total, 2); ?>
                        </button>
                    </form>
                </section>
            </div>




            <div class="col-lg-5">
                <aside class="auth-card" style="max-width: 100%;">
                    <h2>Order Summary</h2>
                    <p class="auth-sub"><?php echo count($items); ?> item(s) &middot; Test Mode</p>

                    <div class="mb-3">
                        <?php foreach ($items as $it): ?>
                            <?php $line = (float)$it['unit_price'] * (int)$it['qty']; ?>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <div>
                                    <strong><?php echo htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                    <div class="small text-muted">Qty: <?php echo (int)$it['qty']; ?></div>
                                </div>
                                <strong>GHS <?php echo number_format($line, 2); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2">
                        <strong class="h5 mb-0">Total Due</strong>
                        <strong class="h5 mb-0">GHS <?php echo number_format($total, 2); ?></strong>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>