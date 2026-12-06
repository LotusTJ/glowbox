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

    public function createPendingOrder($userId, array $customer, array $items, $totalAmount, $reference)
    {
        $this->conn->beginTransaction();
        try {
            $this->execute(
                "INSERT INTO orders (
                    user_id, full_name, email, phone, delivery_address, city,
                    payment_method, payment_reference, total_amount, status
                 ) VALUES (?, ?, ?, ?, ?, ?, 'Paystack (Test)', ?, ?, 'PENDING')",
                [
                    $userId,
                    $customer['full_name'],
                    $customer['email'],
                    $customer['phone'],
                    $customer['delivery_address'],
                    $customer['city'],
                    $reference,
                    $totalAmount,
                ]
            );

            $orderId = (int)$this->conn->lastInsertId();

            foreach ($items as $item) {
                $this->execute(
                    "INSERT INTO order_items (order_id, item_type, item_id, item_name, unit_price, qty)
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [
                        $orderId,
                        $item['item_type'],
                        (int)$item['item_id'],
                        $item['item_name'],
                        (float)$item['unit_price'],
                        (int)$item['qty'],
                    ]
                );
            }

            $this->conn->commit();
            return $orderId;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}

$fullName = trim(strip_tags($_POST['full_name'] ?? ''));
$email = trim(strip_tags($_POST['email'] ?? ''));
$phone = trim(strip_tags($_POST['phone'] ?? ''));
$deliveryAddress = trim(strip_tags($_POST['delivery_address'] ?? ''));
$city = trim(strip_tags($_POST['city'] ?? ''));

$_SESSION['old_checkout'] = [
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $phone,
    'delivery_address' => $deliveryAddress,
    'city' => $city,
];

try {
    if ($fullName === '' || $email === '' || $phone === '' || $deliveryAddress === '' || $city === '') {
        throw new RuntimeException('Please complete all contact and delivery fields.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Enter a valid email address.');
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

    $reference = 'GBX_TEST_' . strtoupper(bin2hex(random_bytes(6)));

    $model->createPendingOrder($userId, [
        'full_name' => $fullName,
        'email' => $email,
        'phone' => $phone,
        'delivery_address' => $deliveryAddress,
        'city' => $city,
    ], $cartItems, $total, $reference);

    $paystackResponse = paystack_request('POST', '/transaction/initialize', [
        'email' => $email,
        'amount' => $amountInSubunit,
        'currency' => PAYSTACK_CURRENCY,
        'reference' => $reference,
        'callback_url' => PAYSTACK_CALLBACK_URL,
        'metadata' => [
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