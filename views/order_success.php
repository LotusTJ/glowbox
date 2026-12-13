/**
 * AI Contribution: 100%
 * Individual Contribution: 0%
 *
 * AI-Assisted Sections:
 * - Full file generation, including OrderReceiptModel queries and dynamic schema inspection for order_items
 * - Session metadata handling, CSS styling, and receipt summary layout
 * - Line-item fallback resolution, currency formatting, and output escaping via e()
 */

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

        $colsRows = $this->fetchAll("SHOW COLUMNS FROM order_items");
        $cols = array_map(fn($c) => $c['Field'], $colsRows);
        $orderBy = in_array('order_item_id', $cols, true) ? 'order_item_id ASC' : '1 ASC';

        return $this->fetchAll(
            "SELECT * FROM order_items WHERE order_id = ? ORDER BY {$orderBy}",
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

<style>
@media print {
    .site-nav,
    .alert,
    .no-print,
    script {
        display: none !important;
    }

    body,
    .shop-page,
    .shop-container {
        background: #ffffff !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    .receipt-card {
        box-shadow: none !important;
        border: 1px solid #d0d0d0 !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 24px !important;
    }
}
</style>

<main class="shop-page">
    <div class="shop-container">
        <?php if (!$order): ?>
            <div class="alert alert-error">Order receipt not found.</div>
            <a href="<?php echo e(BASE_URL); ?>/index.php" class="btn-outline">Back to GlowBox Shop</a>
        <?php else: ?>
            <?php if ($success): ?>
                <div class="alert alert-success" role="status">
                    <?php echo e($success); ?>
                </div>
            <?php endif; ?>

            <section class="auth-card receipt-card" style="max-width: 720px; margin: 0 auto;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span class="badge bg-dark text-white">Order Summary</span>
                    <button type="button" onclick="window.print()" class="btn-outline py-1 px-3 no-print">
                        Print Receipt
                    </button>
                </div>

                <h1>Thank You, <?php echo e($displayName); ?>!</h1>
                <p class="auth-sub">
                    Invoice #: <strong><?php echo e((string)($order['invoice_no'] ?? $order['order_id'])); ?></strong> &middot;
                    Reference: <strong><?php echo e((string)($order['tracking_no'] ?? '')); ?></strong> &middot;
                    Status: <strong><?php echo e(strtoupper((string)($order['order_status'] ?? 'pending'))); ?></strong>
                </p>

                <?php if ($displayAddress): ?>
                    <p class="desc-text">
                        Delivering to: <strong><?php echo e($displayAddress); ?></strong>
                    </p>
                <?php endif; ?>

                <?php if (!empty($orderItems)): ?>
                    <div class="mb-3">
                        <?php foreach ($orderItems as $item): ?>
                            <?php
                            $label = $item['item_name']
                                ?? ($item['product_name']
                                ?? ($item['package_name']
                                ?? ($meta['item_name'] ?? 'GlowBox Order Item')));
                            $qty = (int)($item['qty'] ?? ($item['quantity'] ?? 1));
                            $unitPrice = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
                            $lineTotal = isset($item['subtotal'])
                                ? (float)$item['subtotal']
                                : (isset($item['total_price'])
                                    ? (float)$item['total_price']
                                    : (isset($item['line_total'])
                                        ? (float)$item['line_total']
                                        : ($unitPrice > 0 ? $unitPrice * $qty : (float)($order['total_amount'] ?? 0))));
                            ?>
                            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                <span>
                                    <?php echo e($label); ?>
                                    <span class="text-muted">(x<?php echo $qty; ?>)</span>
                                </span>
                                <strong>GHS <?php echo number_format($lineTotal, 2); ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <strong class="h5 mb-0">Total Paid</strong>
                    <strong class="h5 mb-0">GHS <?php echo number_format((float)($order['total_amount'] ?? 0), 2); ?></strong>
                </div>

                <a href="<?php echo e(BASE_URL); ?>/index.php" class="btn-primary d-block text-center text-decoration-none no-print">
                    Back to GlowBox Storefront
                </a>
            </section>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>