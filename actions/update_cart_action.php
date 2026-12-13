<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/cart.php');
}

class UpdateCartAction extends Database
{
    public function updateQty($userId, $cartItemId, $qty)
    {
        if ($qty <= 0) {
            $this->execute(
                "DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?",
                [$cartItemId, $userId]
            );
            return;
        }

        $this->execute(
            "UPDATE cart_items SET qty = ? WHERE cart_item_id = ? AND user_id = ?",
            [min($qty, 99), $cartItemId, $userId]
        );
    }

    public function removeItem($userId, $cartItemId)
    {
        $this->execute(
            "DELETE FROM cart_items WHERE cart_item_id = ? AND user_id = ?",
            [$cartItemId, $userId]
        );
    }

    public function clearCart($userId)
    {
        $this->execute(
            "DELETE FROM cart_items WHERE user_id = ?",
            [$userId]
        );
    }
}

try {
    $userId = (int)$_SESSION['user_id'];
    $op = $_POST['cart_op'] ?? 'update';
    $model = new UpdateCartAction();

    if ($op === 'clear') {
        $model->clearCart($userId);
        $_SESSION['success'] = 'Your cart has been cleared.';
        redirect(BASE_URL . '/views/cart.php');
    }

    $cartItemId = filter_var($_POST['cart_item_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($cartItemId === false) {
        throw new RuntimeException('Invalid cart item.');
    }

    if ($op === 'remove') {
        $model->removeItem($userId, (int)$cartItemId);
        $_SESSION['success'] = 'Removed item from cart.';
    } else {
        $qty = filter_var($_POST['qty'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 99]]);
        if ($qty === false) {
            throw new RuntimeException('Enter a valid quantity.');
        }
        $model->updateQty($userId, (int)$cartItemId, (int)$qty);
        $_SESSION['success'] = 'Cart updated.';
    }
} catch (Throwable $e) {
    $_SESSION['error'] = $e->getMessage();
}

redirect(BASE_URL . '/views/cart.php');