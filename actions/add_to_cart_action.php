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

    public function addOrIncrement($userId, $itemType, $itemId, $qty)
    {
        $existing = $this->fetchOne(
            "SELECT cart_item_id, qty
             FROM cart_items
             WHERE user_id = ? AND item_type = ? AND item_id = ?
             LIMIT 1",
            [$userId, $itemType, $itemId]
        );

        if ($existing) {
            $newQty = min(99, (int)$existing['qty'] + $qty);
            $this->execute(
                "UPDATE cart_items SET qty = ? WHERE cart_item_id = ? AND user_id = ?",
                [$newQty, (int)$existing['cart_item_id'], $userId]
            );
        } else {
            $this->execute(
                "INSERT INTO cart_items (user_id, item_type, item_id, qty) VALUES (?, ?, ?, ?)",
                [$userId, $itemType, $itemId, $qty]
            );
        }
    }
}

$itemType = clean_input($_POST['item_type'] ?? '');
$itemId = filter_var($_POST['item_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$qty = filter_var($_POST['qty'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
$rawReturn = trim((string)($_POST['return_url'] ?? ''));

$allowedReturnPaths = [
    parse_url(BASE_URL . '/index.php', PHP_URL_PATH) ?: '/index.php',
    parse_url(BASE_URL . '/views/glowbox.php', PHP_URL_PATH) ?: '/views/glowbox.php',
    parse_url(BASE_URL . '/views/cart.php', PHP_URL_PATH) ?: '/views/cart.php',
];

$redirectTo = BASE_URL . '/index.php';
if ($rawReturn !== '') {
    $parsedPath = parse_url($rawReturn, PHP_URL_PATH) ?: '';
    $parsedQuery = parse_url($rawReturn, PHP_URL_QUERY);
    if (in_array($parsedPath, $allowedReturnPaths, true)) {
        $redirectTo = $parsedPath . ($parsedQuery ? '?' . $parsedQuery : '');
    }
}

try {
    if (!in_array($itemType, ['package', 'product'], true)) {
        throw new RuntimeException('Invalid item type.');
    }
    if ($itemId === false || $itemId === null) {
        throw new RuntimeException('Invalid item selection.');
    }
    if ($qty === false || $qty === null) {
        throw new RuntimeException('Quantity must be between 1 and 99.');
    }

    $userId = (int)$_SESSION['user_id'];
    $action = new AddToCartAction();

    if (!$action->itemExists($itemType, (int)$itemId)) {
        throw new RuntimeException('Selected item is unavailable.');
    }

    $action->addOrIncrement($userId, $itemType, (int)$itemId, (int)$qty);
    $_SESSION['success'] = 'Added to your GlowBox cart.';
} catch (Throwable $e) {
    $_SESSION['error'] = $e->getMessage();
}

redirect($redirectTo);