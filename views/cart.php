
**
 * AI Contribution : approx 80
    Individual Contribution : approx 20%

    AI-Assisted Sections: 
    Cart view model, cart item retrieval, subtotal calculation, and cart display logic.

    Individual Contribution:
    SQL queries for fetching cart items. 
         
 */



<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/../core/image_upload.php';

require_login();

class CartViewModel extends Database
{
    public function getCart($userId)
    {
        $pkgs = $this->fetchAll(
            "SELECT ci.cart_item_id, ci.item_type, ci.item_id, ci.qty,
                    p.package_name AS title, p.description, p.base_price AS unit_price, p.image
             FROM cart_items ci
             INNER JOIN packages p ON p.package_id = ci.item_id
             WHERE ci.user_id = ? AND ci.item_type = 'package' AND p.is_active = 1
             ORDER BY ci.cart_item_id DESC",
            [$userId]
        );

        $prods = $this->fetchAll(
            "SELECT ci.cart_item_id, ci.item_type, ci.item_id, ci.qty,
                    pr.product_name AS title, pr.description, pr.price AS unit_price, pr.image
             FROM cart_items ci
             INNER JOIN products pr ON pr.product_id = ci.item_id
             WHERE ci.user_id = ? AND ci.item_type = 'product' AND pr.is_active = 1
             ORDER BY ci.cart_item_id DESC",
            [$userId]
        );

        return array_merge($pkgs, $prods);
    }
}

$cartModel = new CartViewModel();
$items = $cartModel->getCart((int)$_SESSION['user_id']);

$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float)$it['unit_price'] * (int)$it['qty'];
}

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

require_once __DIR__ . '/layout/header.php';
?>

<main class="shop-page">
    <div class="shop-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="mb-1">Your GlowBox Cart</h1>
                <p class="muted-text mb-0">Review your selected GlowBoxes and skincare items before payment.</p>
            </div>
            <a href="<?php echo BASE_URL; ?>/index.php" class="btn-outline">&larr; Continue Shopping</a>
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

        <?php if (empty($items)): ?>
            <div class="auth-card" style="max-width: 100%;">
                <h2>Your cart is empty</h2>
                <p class="auth-sub">Browse GlowBoxes on the storefront or take the skin quiz to find your match.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?php echo BASE_URL; ?>/index.php" class="hero-cta mt-0">Explore GlowBoxes</a>
                    <a href="<?php echo BASE_URL; ?>/views/quiz.php" class="btn-outline align-self-center">Take Skin Quiz</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <div class="col-lg-8">
                    <?php foreach ($items as $it): ?>
                        <?php
                        $lineTotal = (float)$it['unit_price'] * (int)$it['qty'];
                        $imgUrl = image_url($it['image'] ?? null);
                        ?>
                        <article class="catalog-card mb-3">
                            <div class="d-flex flex-column flex-sm-row gap-3 align-items-sm-center">
                                <div class="thumb-box mb-0" style="width: 120px; flex-shrink: 0;">
                                    <?php if ($imgUrl): ?>
                                        <img src="<?php echo htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1">
                                    <span class="type-tag"><?php echo $it['item_type'] === 'package' ? 'GlowBox' : 'Product'; ?></span>
                                    <h3 class="mb-1"><?php echo htmlspecialchars($it['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <p class="desc-text mb-2"><?php echo htmlspecialchars($it['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <span class="price-text mb-0">GHS <?php echo number_format($lineTotal, 2); ?></span>
                                        <div class="d-flex align-items-center gap-2">
                                            <form method="POST" action="<?php echo BASE_URL; ?>/actions/update_cart_action.php" class="d-inline-flex align-items-center gap-1">
                                                <input type="hidden" name="cart_op" value="update">
                                                <input type="hidden" name="cart_item_id" value="<?php echo (int)$it['cart_item_id']; ?>">
                                                <input
                                                    type="number"
                                                    name="qty"
                                                    min="0"
                                                    max="99"
                                                    value="<?php echo (int)$it['qty']; ?>"
                                                    style="width: 68px;"
                                                    class="form-control form-control-sm"
                                                >
                                                <button type="submit" class="btn-outline py-1 px-3">Update</button>
                                            </form>
                                            <form method="POST" action="<?php echo BASE_URL; ?>/actions/update_cart_action.php" class="d-inline">
                                                <input type="hidden" name="cart_op" value="remove">
                                                <input type="hidden" name="cart_item_id" value="<?php echo (int)$it['cart_item_id']; ?>">
                                                <button type="submit" class="btn-outline py-1 px-3">Remove</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="col-lg-4">
                    <aside class="auth-card" style="max-width: 100%;">
                        <h2>Order Summary</h2>
                        <p class="auth-sub">Prices in Ghana Cedis (GHS)</p>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <strong>GHS <?php echo number_format($subtotal, 2); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Delivery</span>
                            <span>Calculated at checkout</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <strong>Total</strong>
                            <strong class="h5 mb-0">GHS <?php echo number_format($subtotal, 2); ?></strong>
                        </div>
                        <a href="<?php echo BASE_URL; ?>/views/checkout.php" class="btn-primary d-block text-center text-decoration-none">
                            Proceed to Payment
                        </a>
                        <form method="POST" action="<?php echo BASE_URL; ?>/actions/update_cart_action.php" class="mt-2">
                            <input type="hidden" name="cart_op" value="clear">
                            <button type="submit" class="btn-outline w-100 text-center">Clear Cart</button>
                        </form>
                    </aside>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>