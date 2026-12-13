/* 
    

     
  AI Contribution: approx 30%
 Individual Contribution: approx 70%
 
 Individual Contributions:
 SQL uery methods (getOrdersByUser, getItemsForOrder) in UserOrdersModel
 Order history and item breakdown PHP/HTML template formatting
 
 AI-Assisted Sections:
 Supporting view scaffoldin
 */



*/
<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';

require_login();

class UserOrdersModel extends Database
{
    private function getTableColumns($table)
    {
        $rows = $this->fetchAll("SHOW COLUMNS FROM `{$table}`");
        return array_map(fn($r) => $r['Field'], $rows);
    }

    public function getOrdersByUser($userId)
    {
        $orderCols = $this->getTableColumns('orders');
        $select = ['o.order_id'];

        foreach (['subscription_id', 'user_id', 'invoice_no', 'ship_month', 'order_status', 'total_amount', 'tracking_no', 'created_at', 'shipped_at'] as $col) {
            if (in_array($col, $orderCols, true)) {
                $select[] = "o.`{$col}`";
            }
        }

        $sql = "SELECT " . implode(', ', $select) . "
                FROM orders o
                WHERE o.user_id = ?
                ORDER BY o.order_id DESC";

        return $this->fetchAll($sql, [$userId]);
    }

    public function getItemsForOrder($orderId)
    {
        $tableCheck = $this->fetchAll("SHOW TABLES LIKE 'order_items'");
        if (empty($tableCheck)) {
            return [];
        }

        $cols = $this->getTableColumns('order_items');
        $select = [];
        foreach (['order_item_id', 'item_type', 'item_id', 'package_id', 'product_id', 'item_name', 'product_name', 'qty', 'quantity', 'unit_price', 'price', 'subtotal', 'total_price', 'line_total'] as $col) {
            if (in_array($col, $cols, true)) {
                $select[] = "`{$col}`";
            }
        }

        if (empty($select)) {
            return [];
        }

        $orderByCol = in_array('order_item_id', $cols, true) ? 'order_item_id ASC' : '1 ASC';
        return $this->fetchAll(
            "SELECT " . implode(', ', $select) . " FROM order_items WHERE order_id = ? ORDER BY {$orderByCol}",
            [$orderId]
        );
    }
}

$userId = (int)$_SESSION['user_id'];
$ordersModel = new UserOrdersModel();
$orders = $ordersModel->getOrdersByUser($userId);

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
                <h1 class="mb-1">My Orders</h1>
                <p class="muted-text mb-0">Track your GlowBox orders, payment references, and delivery status.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?php echo e(BASE_URL); ?>/index.php" class="btn-outline">Continue Shopping</a>
                <a href="<?php echo e(BASE_URL); ?>/views/cart.php" class="btn-outline">View Cart</a>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?php echo e($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" role="status">
                <?php echo e($success); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($orders)): ?>
            <section class="auth-card text-center" style="max-width: 600px; margin: 0 auto;">
                <h2>No Orders Yet</h2>
                <p class="auth-sub">Once you check out a GlowBox, your order history and tracking status will show up here.</p>
                <a href="<?php echo e(BASE_URL); ?>/index.php" class="hero-cta">Explore GlowBoxes</a>
            </section>
        <?php else: ?>
            <div class="d-flex flex-column gap-4">
                <?php foreach ($orders as $ord): ?>
                    <?php
                    $items = $ordersModel->getItemsForOrder((int)$ord['order_id']);
                    $statusLabel = strtoupper((string)($ord['order_status'] ?? 'pending'));
                    ?>
                    <article class="auth-card" style="max-width: 100%;">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 pb-3 mb-3 border-bottom">
                            <div>
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                    <h2 class="h5 mb-0">Order #<?php echo (int)$ord['order_id']; ?></h2>
                                    <span class="badge"><?php echo e($statusLabel); ?></span>
                                </div>
                                <div class="small text-muted">
                                    <?php if (!empty($ord['invoice_no'])): ?>
                                        Invoice: <strong><?php echo e((string)$ord['invoice_no']); ?></strong>
                                    <?php endif; ?>
                                    <?php if (!empty($ord['tracking_no'])): ?>
                                        &middot; Ref / Tracking: <strong><?php echo e((string)$ord['tracking_no']); ?></strong>
                                    <?php endif; ?>
                                    <?php if (!empty($ord['ship_month'])): ?>
                                        &middot; Ship Month: <strong><?php echo e((string)$ord['ship_month']); ?></strong>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($ord['created_at']) || !empty($ord['shipped_at'])): ?>
                                    <div class="small text-muted mt-1">
                                        <?php if (!empty($ord['created_at'])): ?>
                                            Placed: <?php echo e((string)$ord['created_at']); ?>
                                        <?php endif; ?>
                                        <?php if (!empty($ord['shipped_at'])): ?>
                                            &middot; Shipped: <?php echo e((string)$ord['shipped_at']); ?>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="text-md-end">
                                <div class="small text-muted">Order Total</div>
                                <div class="h5 mb-1">GHS <?php echo number_format((float)($ord['total_amount'] ?? 0), 2); ?></div>
                                <a href="<?php echo e(BASE_URL); ?>/views/order_success.php?order_id=<?php echo (int)$ord['order_id']; ?>" class="small text-decoration-underline">
                                    View Receipt
                                </a>
                            </div>
                        </div>

                        <?php if (!empty($items)): ?>
                            <div class="d-flex flex-column gap-2">
                                <?php foreach ($items as $it): ?>
                                    <?php
                                    $itemTitle = $it['item_name'] ?? ($it['product_name'] ?? 'GlowBox Item');
                                    $itemQty = (int)($it['qty'] ?? ($it['quantity'] ?? 1));
                                    $unitPrice = (float)($it['unit_price'] ?? ($it['price'] ?? 0));
                                    $lineAmount = isset($it['subtotal'])
                                        ? (float)$it['subtotal']
                                        : (isset($it['total_price'])
                                            ? (float)$it['total_price']
                                            : (isset($it['line_total']) ? (float)$it['line_total'] : ($unitPrice * $itemQty)));
                                    ?>
                                    <div class="d-flex justify-content-between align-items-center small py-1">
                                        <span>
                                            <?php echo e($itemTitle); ?>
                                            <span class="text-muted">(x<?php echo $itemQty; ?>)</span>
                                        </span>
                                        <?php if ($lineAmount > 0): ?>
                                            <strong>GHS <?php echo number_format($lineAmount, 2); ?></strong>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="small text-muted mb-0">Item breakdown unavailable for this order record.</p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>