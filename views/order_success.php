<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';

require_login();

class OrderReceiptModel extends Database
{
    public function getOrder($orderId, $userId)
    {
        return $this->fetchOne(
            "SELECT * FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1",
            [$orderId, $userId]
        );
    }

    public function getOrderItems($orderId)
    {
        $tableCheck = $this->fetchAll("SHOW TABLES LIKE 'order_items'");
        if (empty($tableCheck)) {
            return [];
        }
        return $this->fetchAll(
            "SELECT * FROM order_items WHERE order_id = ? ORDER BY order_item_id ASC",
            [$orderId]
        );
    }
}

$orderId = filter_var($_GET['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$receiptModel = new OrderReceiptModel();
$order = $orderId ? $receiptModel->getOrder((int)$orderId, (int)$_SESSION['user_id']) : null;
$orderItems = $order ? $receiptModel->getOrderItems((int)$order['order_id']) : [];

$meta = $_SESSION['pending_checkout_meta'] ?? [];
$displayName = $meta['full_name'] ?? ($_SESSION['user_name'] ?? 'Customer');
$displayAddress = !empty($meta['delivery_address'])
    ? ($meta['delivery_address'] . (!empty($meta['city']) ? ', ' . $meta['city'] : ''))
    : null;

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

require_once __DIR__ . '/layout/header.php';
?>

<main class="shop-page">
    <div class="shop-container">
        <?php if (!$order): ?>
            <div class="alert alert-error">Order receipt not found.</div>
            <a href="<?php echo BASE_URL; ?>/index.php" class="btn-outline">Back to GlowBox Shop</a>
        <?php else: ?>
            <?php if ($success): ?>
                <div class="alert alert-success" role="status">
                    <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <section class="auth-card" style="max-width: 720px; margin: 0 auto;">
                <span class="badge">Order Confirmed</span>
                <h1>Thank You, <?php echo htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8'); ?>!</h1>
                <p class="auth-sub">
                    Invoice #: <strong><?php echo htmlspecialchars((string)($order['invoice_no'] ?? $order['order_id']), ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
                    Reference: <strong><?php echo htmlspecialchars((string)($order['tracking_no'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong> &middot;
                    Status: <strong><?php echo htmlspecialchars(strtoupper((string)($order['order_status'] ?? 'paid')), ENT_QUOTES, 'UTF-8'); ?></strong>
                </p>

                <?php if ($displayAddress): ?>
                    <p class="desc-text">
                        Delivering to: <strong><?php echo htmlspecialchars($displayAddress, ENT_QUOTES, 'UTF-8'); ?></strong>
                    </p>
                <?php endif; ?>

                <?php if (!empty($orderItems)): ?>
                    <div class="mb-3">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="d-flex justify-content-between py-2 border-bottom">
                                <span>
                                    <?php echo htmlspecialchars($item['item_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    (x<?php echo (int)$item['qty']; ?>)
                                </span>
                                <strong>GHS <?php echo number_format((float)$item['unit_price'] * (int)$item['qty'], 2); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <strong class="h5 mb-0">Total Paid</strong>
                    <strong class="h5 mb-0">GHS <?php echo number_format((float)$order['total_amount'], 2); ?></strong>
                </div>

                <a href="<?php echo BASE_URL; ?>/index.php" class="btn-primary d-block text-center text-decoration-none">
                    Back to GlowBox Storefront
                </a>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>