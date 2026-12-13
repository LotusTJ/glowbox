<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';
require_once __DIR__ . '/../core/paystack_config.php';

require_login();

class PaystackVerifyAction extends Database
{
    public function getOrderByRef($reference, $userId)
    {
        return $this->fetchOne(
            "SELECT * FROM orders WHERE tracking_no = ? AND user_id = ? LIMIT 1",
            [$reference, $userId]
        );
    }

    public function markOrderPaid($orderId, $userId)
    {
        $this->conn->beginTransaction();
        try {
            $this->execute(
                "UPDATE orders SET order_status = 'packed' WHERE order_id = ? AND user_id = ?",
                [$orderId, $userId]
            );
            $this->execute(
                "DELETE FROM cart_items WHERE user_id = ?",
                [$userId]
            );
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}

$baseUrl = rtrim((string)BASE_URL, '/');
$reference = trim($_GET['reference'] ?? ($_GET['trxref'] ?? ''));

if ($reference === '') {
    $_SESSION['error'] = 'Missing Paystack payment reference.';
    redirect($baseUrl . '/views/checkout.php');
}

try {
    $userId = (int)$_SESSION['user_id'];
    $model = new PaystackVerifyAction();
    $order = $model->getOrderByRef($reference, $userId);

    if (!$order) {
        throw new RuntimeException('Order not found for reference ' . $reference . '.');
    }

    $verify = paystack_request('GET', '/transaction/verify/' . rawurlencode($reference));
    $txData = $verify['data'] ?? [];
    $status = $txData['status'] ?? '';
    $paidAmount = (int)($txData['amount'] ?? 0);
    $expectedAmount = (int)round((float)$order['total_amount'] * 100);

    if ($status !== 'success') {
        throw new RuntimeException('Payment was not completed (status: ' . ($status !== '' ? $status : 'failed') . ').');
    }

    if ($paidAmount < $expectedAmount) {
        throw new RuntimeException('Paid amount does not match order total.');
    }

    $model->markOrderPaid((int)$order['order_id'], $userId);
    $_SESSION['success'] = 'Paystack payment verified (' . $reference . '). Order #' . (int)$order['order_id'] . ' is now being processed.';
    redirect($baseUrl . '/views/orders.php');
} catch (Throwable $e) {
    $_SESSION['error'] = $e->getMessage();
    redirect($baseUrl . '/views/checkout.php');
}