<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';
require_once __DIR__ . '/../../core/image_upload.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/admin/admin_glowbox.php');
}

class CreateProductAction extends Database
{
    public function createProduct($typeId, $name, $description, $sizeLabel, $price, $stockQty, $imagePath)
    {
        $this->execute(
            "INSERT INTO products (type_id, product_name, description, size_label, price, stock_qty, image, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)",
            [
                $typeId,
                $name,
                $description !== '' ? $description : null,
                $sizeLabel !== '' ? $sizeLabel : null,
                $price,
                $stockQty,
                $imagePath,
            ]
        );
        return (int)$this->conn->lastInsertId();
    }
}

$uploadedImagePath = null;

try {
    $typeId = filter_var($_POST['type_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $prodName = trim(strip_tags($_POST['product_name'] ?? ''));
    $prodDesc = trim(strip_tags($_POST['product_description'] ?? ''));
    $sizeLabel = trim(strip_tags($_POST['size_label'] ?? ''));
    $price = filter_var($_POST['product_price'] ?? '', FILTER_VALIDATE_FLOAT);
    $stockQty = filter_var($_POST['stock_qty'] ?? '50', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    if ($typeId === false || $prodName === '' || $price === false || $price < 0 || $stockQty === false) {
        throw new RuntimeException('Fill out product type, name, valid price, and stock quantity.');
    }

    $uploadedImagePath = handle_image_upload('product_image', 'products');

    $actionModel = new CreateProductAction();
    $prodId = $actionModel->createProduct(
        (int)$typeId,
        $prodName,
        $prodDesc,
        $sizeLabel,
        $price,
        (int)$stockQty,
        $uploadedImagePath
    );

    $_SESSION['success'] = 'Added product "' . $prodName . '" (ID #' . $prodId . ') to the catalogue.';
} catch (Throwable $e) {
    delete_uploaded_image($uploadedImagePath);
    $_SESSION['error'] = $e->getMessage();
}

redirect(BASE_URL . '/views/admin/admin_glowbox.php');