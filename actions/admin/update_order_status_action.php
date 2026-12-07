<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/admin/dashboard.php');
}

class UpdateOrderStatusAction extends Database
{
    public function updateStatus($orderId, $status)
    {
        $this->execute(
            "UPDATE orders SET order_status = ? WHERE order_id = ?",
            [$status, $orderId]
        );
    }
}

$allowedStatuses = ['pending', 'packed', 'shipped', 'delivered', 'cancelled'];

try {
    $orderId = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = trim((string)($_POST['order_status'] ?? ''));

    if ($orderId === false || !in_array($status, $allowedStatuses, true)) {
        throw new RuntimeException('Invalid order ID or status selection.');
    }

    $action = new UpdateOrderStatusAction();
    $action->updateStatus((int)$orderId, $status);

    $_SESSION['success'] = 'Order #' . (int)$orderId . ' status updated to "' . $status . '".';
} catch (Throwable $e) {
    $_SESSION['error'] = $e->getMessage();
}

redirect(BASE_URL . '/views/admin/dashboard.php');