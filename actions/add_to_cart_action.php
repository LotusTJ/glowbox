<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/index.php');
}

class AddToCartAction extends Database
{
    public function itemExists($itemType, $itemId)
    {
        if ($itemType === 'package') {
            $row = $this->fetchOne(
                "SELECT package_id FROM packages WHERE package_id = ? AND is_active = 1 LIMIT 1",
                [$itemId]
            );
            return !empty($row);
        }

        if ($itemType === 'product') {
            $row = $this->fetchOne(
                "SELECT product_id FROM products WHERE product_id = ? AND is_active = 1 LIMIT 1",
                [$itemId]
            );
            return !empty($row);
        }

        return false;
    }

    public function addItem($userId, $itemType, $itemId, $qty)
    {
        $this->execute(
            "INSERT INTO cart_items (user_id, item_type, item_id, qty)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE qty = LEAST(qty + VALUES(qty), 99)",
            [$userId, $itemType, $itemId, $qty]
        );
    }
}

$returnUrl = $_POST['return_url'] ?? (BASE_URL . '/views/cart.php');
if (!is_string($returnUrl) || strpos($returnUrl, BASE_URL) !== 0) {
    $returnUrl = BASE_URL . '/views/cart.php';
}

try {
    $itemType = $_POST['item_type'] ?? '';
    $itemId = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $qty = filter_var($_POST['qty'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);

    if (!in_array($itemType, ['package', 'product'], true) || $itemId === false || $qty === false) {
        throw new RuntimeException('Invalid item selected for cart.');
    }

    $model = new AddToCartAction();
    if (!$model->itemExists($itemType, (int)$itemId)) {
        throw new RuntimeException('That item is no longer available.');
    }

    $model->addItem((int)$_SESSION['user_id'], $itemType, (int)$itemId, (int)$qty);
    $_SESSION['success'] = ($itemType === 'package' ? 'GlowBox' : 'Product') . ' added to your cart.';
    redirect(BASE_URL . '/views/cart.php');
} catch (Throwable $e) {
    $_SESSION['error'] = $e->getMessage();
    redirect($returnUrl);
}