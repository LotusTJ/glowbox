<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';

require_admin();

class AdminDashboardModel extends Database
{
    private function getTableColumns($table)
    {
        $rows = $this->fetchAll("SHOW COLUMNS FROM `{$table}`");
        return array_map(fn($r) => $r['Field'], $rows);
    }

    private function getUserDisplayExpr($userCols)
    {
        $parts = [];
        foreach (['full_name', 'name', 'username', 'first_name', 'email'] as $col) {
            if (in_array($col, $userCols, true)) {
                $parts[] = "u.`{$col}`";
            }
        }
        return !empty($parts) ? 'COALESCE(' . implode(', ', $parts) . ')' : "'Customer'";
    }

    public function getSummaryCounts()
    {
        $ordersCount = (int)($this->fetchOne("SELECT COUNT(*) AS cnt FROM orders")['cnt'] ?? 0);
        $paidOrdersCount = (int)($this->fetchOne("SELECT COUNT(*) AS cnt FROM orders WHERE order_status <> 'cancelled'")['cnt'] ?? 0);
        $revenue = (float)($this->fetchOne("SELECT COALESCE(SUM(total_amount), 0) AS total FROM orders WHERE order_status <> 'cancelled'")['total'] ?? 0);
        $subsCount = (int)($this->fetchOne("SELECT COUNT(*) AS cnt FROM subscriptions")['cnt'] ?? 0);

        return [
            'orders_count' => $ordersCount,
            'active_orders_count' => $paidOrdersCount,
            'total_revenue' => $revenue,
            'subscriptions_count' => $subsCount,
        ];
    }

    public function getOrders()
    {
        $orderCols = $this->getTableColumns('orders');
        $userCols = $this->getTableColumns('users');
        $userLabel = $this->getUserDisplayExpr($userCols);
        $hasEmail = in_array('email', $userCols, true);

        $select = [
            'o.order_id',
            $userLabel . ' AS customer_name',
        ];
        $select[] = $hasEmail ? 'u.email AS customer_email' : "'' AS customer_email";

        foreach (['subscription_id', 'user_id', 'invoice_no', 'ship_month', 'order_status', 'total_amount', 'tracking_no', 'created_at', 'shipped_at'] as $col) {
            if (in_array($col, $orderCols, true)) {
                $select[] = "o.`{$col}`";
            }
        }

        $sql = "SELECT " . implode(', ', $select) . "
                FROM orders o
                LEFT JOIN users u ON u.user_id = o.user_id
                ORDER BY o.order_id DESC";

        return $this->fetchAll($sql);
    }

    public function getSubscriptions()
    {
        $subCols = $this->getTableColumns('subscriptions');
        $userCols = $this->getTableColumns('users');
        $userLabel = $this->getUserDisplayExpr($userCols);
        $hasEmail = in_array('email', $userCols, true);

        $select = [
            's.subscription_id',
            $userLabel . ' AS subscriber_name',
        ];
        $select[] = $hasEmail ? 'u.email AS subscriber_email' : "'' AS subscriber_email";

        $joins = ["LEFT JOIN users u ON u.user_id = s.user_id"];

        $hasPlanId = in_array('plan_id', $subCols, true);
        $planTables = $this->fetchAll("SHOW TABLES LIKE 'subscription_plans'");
        if ($hasPlanId && !empty($planTables)) {
            $planCols = $this->getTableColumns('subscription_plans');
            $planNameCol = null;
            foreach (['plan_name', 'name', 'title'] as $c) {
                if (in_array($c, $planCols, true)) {
                    $planNameCol = $c;
                    break;
                }
            }
            $joins[] = "LEFT JOIN subscription_plans sp ON sp.plan_id = s.plan_id";
            $select[] = $planNameCol ? "sp.`{$planNameCol}` AS plan_name" : 's.plan_id AS plan_name';
        }

        $hasPkgId = in_array('package_id', $subCols, true);
        if ($hasPkgId) {
            $joins[] = "LEFT JOIN packages pkg ON pkg.package_id = s.package_id";
            $select[] = 'pkg.package_name';
        }

        foreach ($subCols as $col) {
            if (!in_array($col, ['subscription_id', 'user_id', 'plan_id', 'package_id'], true)) {
                $select[] = "s.`{$col}`";
            }
        }

        $sql = "SELECT " . implode(', ', $select) . "
                FROM subscriptions s
                " . implode("\n                ", $joins) . "
                ORDER BY s.subscription_id DESC";

        return $this->fetchAll($sql);
    }
}

$dashModel = new AdminDashboardModel();
$counts = $dashModel->getSummaryCounts();
$orders = $dashModel->getOrders();
$subscriptions = $dashModel->getSubscriptions();

$error = $_SESSION['error'] ?? null;
unset($_SESSION['error']);

$success = $_SESSION['success'] ?? null;
unset($_SESSION['success']);

$statuses = ['pending', 'packed', 'shipped', 'delivered', 'cancelled'];

require_once __DIR__ . '/../layout/header.php';
?>

<main class="shop-page">
    <div class="shop-container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h1 class="mb-1">Admin Dashboard</h1>
                <p class="muted-text mb-0">Monitor customer orders, active subscriptions, and GlowBox fulfillment.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?php echo BASE_URL; ?>/views/admin/admin_glowbox.php" class="btn-outline">GlowBox Builder</a>
                <a href="<?php echo BASE_URL; ?>/index.php" class="btn-outline">View Storefront</a>
            </div>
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

        <!-- Summary Cards -->
        <section class="grid-3 mb-5">
            <article class="catalog-card">
                <span class="type-tag">Orders</span>
                <h3><?php echo (int)$counts['orders_count']; ?> Total Orders</h3>
                <p class="desc-text mb-0"><?php echo (int)$counts['active_orders_count']; ?> non-cancelled orders in queue.</p>
            </article>

            <article class="catalog-card">
                <span class="type-tag">Subscriptions</span>
                <h3><?php echo (int)$counts['subscriptions_count']; ?> Subscriptions</h3>
                <p class="desc-text mb-0">Customer recurring GlowBox records.</p>
            </article>

            <article class="catalog-card">
                <span class="type-tag">Volume</span>
                <h3>GHS <?php echo number_format((float)$counts['total_revenue'], 2); ?></h3>
                <p class="desc-text mb-0">Cumulative order value (excl. cancelled).</p>
            </article>
        </section>

        <!-- Orders Table -->
        <section class="auth-card mb-5" style="max-width: 100%;">
            <h2>Orders</h2>
            <p class="auth-sub">All orders placed through checkout and Paystack verification.</p>

            <?php if (empty($orders)): ?>
                <p class="muted-text mb-0">No orders placed yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle bg-white mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Invoice / Ref</th>
                                <th>Ship Month</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Update Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $ord): ?>
                                <?php $curStatus = (string)($ord['order_status'] ?? 'pending'); ?>
                                <tr>
                                    <td><strong>#<?php echo (int)$ord['order_id']; ?></strong></td>
                                    <td>
                                        <div><?php echo htmlspecialchars((string)($ord['customer_name'] ?? 'Customer'), ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if (!empty($ord['customer_email'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars((string)$ord['customer_email'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div>Inv: <strong><?php echo htmlspecialchars((string)($ord['invoice_no'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                        <?php if (!empty($ord['tracking_no'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars((string)$ord['tracking_no'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars((string)($ord['ship_month'] ?? '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><strong>GHS <?php echo number_format((float)($ord['total_amount'] ?? 0), 2); ?></strong></td>
                                    <td>
                                        <span class="badge"><?php echo htmlspecialchars(strtoupper($curStatus), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td>
                                        <form method="POST" action="<?php echo BASE_URL; ?>/actions/admin/update_order_status_action.php" class="d-flex align-items-center gap-2">
                                            <input type="hidden" name="order_id" value="<?php echo (int)$ord['order_id']; ?>">
                                            <select name="order_status" class="form-select form-select-sm" style="width: 130px;">
                                                <?php foreach ($statuses as $st): ?>
                                                    <option value="<?php echo $st; ?>" <?php echo ($curStatus === $st) ? 'selected' : ''; ?>>
                                                        <?php echo ucfirst($st); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn-outline py-1 px-3">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Subscriptions Table -->
        <section class="auth-card" style="max-width: 100%;">
            <h2>Subscriptions</h2>
            <p class="auth-sub">Subscriber accounts linked to GlowBox plans and packages.</p>

            <?php if (empty($subscriptions)): ?>
                <p class="muted-text mb-0">No subscriptions found yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle bg-white mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sub ID</th>
                                <th>Subscriber</th>
                                <th>Plan / GlowBox</th>
                                <th>Status</th>
                                <th>Billing / Dates</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subscriptions as $sub): ?>
                                <?php
                                $boxOrPlan = $sub['plan_name'] ?? ($sub['package_name'] ?? 'GlowBox');
                                $subStatus = $sub['status'] ?? ($sub['subscription_status'] ?? 'active');
                                $dateInfo = $sub['next_billing_date'] ?? ($sub['start_date'] ?? ($sub['created_at'] ?? '-'));
                                ?>
                                <tr>
                                    <td><strong>#<?php echo (int)$sub['subscription_id']; ?></strong></td>
                                    <td>
                                        <div><?php echo htmlspecialchars((string)($sub['subscriber_name'] ?? 'Subscriber'), ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if (!empty($sub['subscriber_email'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars((string)$sub['subscriber_email'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div><?php echo htmlspecialchars((string)$boxOrPlan, ENT_QUOTES, 'UTF-8'); ?></div>
                                        <?php if (!empty($sub['package_name']) && !empty($sub['plan_name'])): ?>
                                            <small class="text-muted"><?php echo htmlspecialchars((string)$sub['package_name'], ENT_QUOTES, 'UTF-8'); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge"><?php echo htmlspecialchars(strtoupper((string)$subStatus), ENT_QUOTES, 'UTF-8'); ?></span>
                                    </td>
                                    <td><?php echo htmlspecialchars((string)$dateInfo, ENT_QUOTES, 'UTF-8'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>