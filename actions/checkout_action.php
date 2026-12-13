<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/../core/paystack_config.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/checkout.php');
}

class CheckoutInitializeAction extends Database
{
    public function getCartItems($userId)
    {
        $pkgRows = $this->fetchAll(
            "SELECT ci.cart_item_id, ci.item_type, ci.item_id, ci.qty,
                    p.package_name AS item_name, p.base_price AS unit_price
             FROM cart_items ci
             INNER JOIN packages p ON p.package_id = ci.item_id
             WHERE ci.user_id = ? AND ci.item_type = 'package' AND p.is_active = 1",
            [$userId]
        );

        $prodRows = $this->fetchAll(
            "SELECT ci.cart_item_id, ci.item_type, ci.item_id, ci.qty,
                    pr.product_name AS item_name, pr.price AS unit_price
             FROM cart_items ci
             INNER JOIN products pr ON pr.product_id = ci.item_id
             WHERE ci.user_id = ? AND ci.item_type = 'product' AND pr.is_active = 1",
            [$userId]
        );

        return array_merge($pkgRows, $prodRows);
    }

    public function ensureMultipleOrdersAllowed()
    {
        try {
            $uqRows = $this->fetchAll("SHOW INDEX FROM orders WHERE Key_name = 'uq_sub_month'");
            if (empty($uqRows)) {
                return;
            }

            // Ensure regular indexes exist first so InnoDB foreign keys don't block dropping uq_sub_month
            $idxSub = $this->fetchAll("SHOW INDEX FROM orders WHERE Key_name = 'idx_orders_subscription_id'");
            if (empty($idxSub)) {
                try {
                    $this->execute("ALTER TABLE orders ADD INDEX idx_orders_subscription_id (subscription_id)", []);
                } catch (Throwable $e) {
                }
            }

            $idxUser = $this->fetchAll("SHOW INDEX FROM orders WHERE Key_name = 'idx_orders_user_id'");
            if (empty($idxUser)) {
                try {
                    $this->execute("ALTER TABLE orders ADD INDEX idx_orders_user_id (user_id)", []);
                } catch (Throwable $e) {
                }
            }

            $this->execute("ALTER TABLE orders DROP INDEX uq_sub_month", []);
        } catch (Throwable $e) {
            // Fallback date selection in createPendingOrder handles this if ALTER TABLE is restricted
        }
    }

    private function resolvePlanId($packageId, $price)
    {
        $plansTable = $this->fetchAll("SHOW TABLES LIKE 'subscription_plans'");
        if (empty($plansTable)) {
            return 1;
        }

        $planColsRows = $this->fetchAll("SHOW COLUMNS FROM subscription_plans");
        $planCols = array_map(fn($c) => $c['Field'], $planColsRows);

        if (in_array('package_id', $planCols, true)) {
            $byPkg = $this->fetchOne(
                "SELECT plan_id FROM subscription_plans WHERE package_id = ? ORDER BY plan_id ASC LIMIT 1",
                [$packageId]
            );
            if (!empty($byPkg['plan_id'])) {
                return (int)$byPkg['plan_id'];
            }
        }

        $anyPlan = $this->fetchOne("SELECT plan_id FROM subscription_plans ORDER BY plan_id ASC LIMIT 1");
        if (!empty($anyPlan['plan_id'])) {
            return (int)$anyPlan['plan_id'];
        }

        $insertCols = [];
        $insertVals = [];
        $placeholders = [];

        $candidates = [
            'package_id' => $packageId,
            'plan_name' => 'Monthly GlowBox Plan',
            'name' => 'Monthly GlowBox Plan',
            'billing_interval' => 'monthly',
            'interval_unit' => 'month',
            'duration_months' => 1,
            'price' => $price > 0 ? $price : 195.00,
            'amount' => $price > 0 ? $price : 195.00,
            'is_active' => 1,
            'status' => 'active',
        ];

        foreach ($candidates as $col => $val) {
            if (in_array($col, $planCols, true)) {
                $insertCols[] = $col;
                $insertVals[] = $val;
                $placeholders[] = '?';
            }
        }

        if (!empty($insertCols)) {
            $sql = "INSERT INTO subscription_plans (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $this->execute($sql, $insertVals);
            $newId = (int)$this->conn->lastInsertId();
            if ($newId > 0) {
                return $newId;
            }
        }

        throw new RuntimeException('No subscription plan found in subscription_plans.');
    }

    public function resolveSubscriptionId($userId, array $items, $totalAmount)
    {
        $existing = $this->fetchOne(
            "SELECT subscription_id FROM subscriptions WHERE user_id = ? ORDER BY subscription_id DESC LIMIT 1",
            [$userId]
        );
        if (!empty($existing['subscription_id'])) {
            return (int)$existing['subscription_id'];
        }

        $firstPkgId = null;
        $firstPkgPrice = (float)$totalAmount;
        foreach ($items as $it) {
            if ($it['item_type'] === 'package') {
                $firstPkgId = (int)$it['item_id'];
                $firstPkgPrice = (float)$it['unit_price'];
                break;
            }
        }
        if ($firstPkgId === null) {
            $anyPkg = $this->fetchOne("SELECT package_id, base_price FROM packages ORDER BY package_id ASC LIMIT 1");
            $firstPkgId = !empty($anyPkg['package_id']) ? (int)$anyPkg['package_id'] : 1;
            if (!empty($anyPkg['base_price'])) {
                $firstPkgPrice = (float)$anyPkg['base_price'];
            }
        }

        $planId = $this->resolvePlanId($firstPkgId, $firstPkgPrice);

        $colsRow = $this->fetchAll("SHOW COLUMNS FROM subscriptions");
        $colNames = array_map(fn($c) => $c['Field'], $colsRow);

        $insertCols = [];
        $insertVals = [];
        $placeholders = [];

        $candidates = [
            'user_id' => $userId,
            'plan_id' => $planId,
            'package_id' => $firstPkgId,
            'status' => 'active',
            'subscription_status' => 'active',
            'billing_cycle' => 'monthly',
            'next_billing_date' => date('Y-m-d', strtotime('+1 month')),
            'start_date' => date('Y-m-d'),
        ];

        foreach ($candidates as $col => $val) {
            if (in_array($col, $colNames, true)) {
                $insertCols[] = $col;
                $insertVals[] = $val;
                $placeholders[] = '?';
            }
        }

        if (!empty($insertCols)) {
            $sql = "INSERT INTO subscriptions (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $this->execute($sql, $insertVals);
            return (int)$this->conn->lastInsertId();
        }

        return 1;
    }

    public function generateUniqueInvoiceNo()
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = random_int(10000000, 999999999);
            $exists = $this->fetchOne("SELECT order_id FROM orders WHERE invoice_no = ? LIMIT 1", [$candidate]);
            if (empty($exists)) {
                return $candidate;
            }
        }
        return (int)(time() . random_int(10, 99));
    }

    private function resolveFallbackProductId($packageId)
    {
        $fromBox = $this->fetchOne(
            "SELECT pp.product_id
             FROM package_products pp
             INNER JOIN products p ON p.product_id = pp.product_id
             WHERE pp.package_id = ?
             ORDER BY pp.product_id ASC
             LIMIT 1",
            [$packageId]
        );
        if (!empty($fromBox['product_id'])) {
            return (int)$fromBox['product_id'];
        }

        $anyProd = $this->fetchOne("SELECT product_id FROM products ORDER BY product_id ASC LIMIT 1");
        if (!empty($anyProd['product_id'])) {
            return (int)$anyProd['product_id'];
        }

        throw new RuntimeException('Add at least one product in the admin panel before checking out a GlowBox.');
    }

    private function insertOrderItems($orderId, array $items)
    {
        $tableCheck = $this->fetchAll("SHOW TABLES LIKE 'order_items'");
        if (empty($tableCheck)) {
            return;
        }

        $this->execute("DELETE FROM order_items WHERE order_id = ?", [$orderId]);

        $colsRows = $this->fetchAll("SHOW COLUMNS FROM order_items");
        $colNames = array_map(fn($c) => $c['Field'], $colsRows);

        foreach ($items as $item) {
            $isPkg = ($item['item_type'] === 'package');
            $qty = (int)$item['qty'];
            $unitPrice = (float)$item['unit_price'];
            $lineTotal = $unitPrice * $qty;

            $productId = $isPkg
                ? $this->resolveFallbackProductId((int)$item['item_id'])
                : (int)$item['item_id'];

            $candidates = [
                'order_id' => $orderId,
                'item_type' => $item['item_type'],
                'item_id' => (int)$item['item_id'],
                'package_id' => $isPkg ? (int)$item['item_id'] : null,
                'product_id' => $productId,
                'item_name' => $item['item_name'],
                'product_name' => $item['item_name'],
                'qty' => $qty,
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'price' => $unitPrice,
                'subtotal' => $lineTotal,
                'total_price' => $lineTotal,
                'line_total' => $lineTotal,
            ];

            $insertCols = [];
            $insertVals = [];
            $placeholders = [];

            foreach ($candidates as $col => $val) {
                if (in_array($col, $colNames, true) && $val !== null) {
                    $insertCols[] = $col;
                    $insertVals[] = $val;
                    $placeholders[] = '?';
                }
            }

            if (!empty($insertCols)) {
                $sql = "INSERT INTO order_items (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
                $this->execute($sql, $insertVals);
            }
        }
    }

    public function createPendingOrder($userId, $subscriptionId, $invoiceNo, $paystackRef, array $items, $totalAmount)
    {
        // Run outside transaction because ALTER TABLE triggers an implicit commit in MySQL
        $this->ensureMultipleOrdersAllowed();

        $shipMonth = date('Y-m-01');
        $stillHasUnique = !empty($this->fetchAll("SHOW INDEX FROM orders WHERE Key_name = 'uq_sub_month'"));

        if ($stillHasUnique) {
            $candidateDate = new DateTime($shipMonth);
            for ($i = 0; $i < 365; $i++) {
                $checkDate = $candidateDate->format('Y-m-d');
                $conflict = $this->fetchOne(
                    "SELECT order_id FROM orders WHERE (subscription_id = ? OR user_id = ?) AND ship_month = ? LIMIT 1",
                    [$subscriptionId, $userId, $checkDate]
                );
                if (empty($conflict)) {
                    $shipMonth = $checkDate;
                    break;
                }
                $candidateDate->modify('+1 day');
            }
        }

        $this->conn->beginTransaction();
        try {
            $this->execute(
                "INSERT INTO orders (
                    subscription_id, user_id, invoice_no, ship_month, order_status, total_amount, tracking_no
                 ) VALUES (?, ?, ?, ?, 'pending', ?, ?)",
                [
                    $subscriptionId,
                    $userId,
                    $invoiceNo,
                    $shipMonth,
                    $totalAmount,
                    $paystackRef,
                ]
            );

            $orderId = (int)$this->conn->lastInsertId();
            $this->insertOrderItems($orderId, $items);

            $this->conn->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}

$fullName = clean_input($_POST['full_name'] ?? '');
$email = clean_input($_POST['email'] ?? '');
$phone = clean_input($_POST['phone'] ?? '');
$deliveryAddress = clean_input($_POST['delivery_address'] ?? '');
$city = clean_input($_POST['city'] ?? '');

$_SESSION['old_checkout'] = [
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $phone,
    'delivery_address' => $deliveryAddress,
    'city' => $city,
];

try {
    if (mb_strlen($fullName) < 2) {
        throw new RuntimeException('Please enter your full name (at least 2 non-space characters).');
    }
    if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
        throw new RuntimeException('Please enter a valid phone number (7-20 digits).');
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Please enter a valid email address.');
    }
    if (mb_strlen($city) < 2) {
        throw new RuntimeException('Please enter your city or region.');
    }
    if (mb_strlen($deliveryAddress) < 5) {
        throw new RuntimeException('Please enter a complete delivery address (at least 5 characters).');
    }

    $userId = (int)$_SESSION['user_id'];
    $model = new CheckoutInitializeAction();
    $cartItems = $model->getCartItems($userId);

    if (empty($cartItems)) {
        throw new RuntimeException('Your cart is empty.');
    }

    $total = 0.0;
    foreach ($cartItems as $row) {
        $total += (float)$row['unit_price'] * (int)$row['qty'];
    }

    $amountInSubunit = (int)round($total * 100);
    if ($amountInSubunit <= 0) {
        throw new RuntimeException('Order total must be greater than GHS 0.00.');
    }

    $subscriptionId = $model->resolveSubscriptionId($userId, $cartItems, $total);
    $invoiceNo = $model->generateUniqueInvoiceNo();
    $reference = 'GBX_TEST_' . strtoupper(bin2hex(random_bytes(6)));

    $orderId = $model->createPendingOrder($userId, $subscriptionId, $invoiceNo, $reference, $cartItems, $total);

    $_SESSION['pending_checkout_meta'] = [
        'order_id' => $orderId,
        'reference' => $reference,
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'delivery_address' => $deliveryAddress,
        'city' => $city,
    ];

    $paystackResponse = paystack_request('POST', '/transaction/initialize', [
        'email' => $email,
        'amount' => $amountInSubunit,
        'currency' => PAYSTACK_CURRENCY,
        'reference' => $reference,
        'callback_url' => PAYSTACK_CALLBACK_URL,
        'metadata' => [
            'order_id' => $orderId,
            'invoice_no' => $invoiceNo,
            'user_id' => $userId,
            'full_name' => $fullName,
            'phone' => $phone,
            'city' => $city,
            'custom_fields' => [
                [
                    'display_name' => 'Delivery Address',
                    'variable_name' => 'delivery_address',
                    'value' => $deliveryAddress,
                ],
            ],
        ],
    ]);

    $authUrl = $paystackResponse['data']['authorization_url'] ?? '';
    if ($authUrl === '') {
        throw new RuntimeException('Paystack did not return a checkout URL.');
    }

    unset($_SESSION['old_checkout']);
    redirect($authUrl);
} catch (Throwable $e) {
    $_SESSION['error'] = $e->getMessage();
    redirect(BASE_URL . '/views/checkout.php');
}