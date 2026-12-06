<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';
require_once __DIR__ . '/../../core/image_upload.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/admin/admin_glowbox.php');
}

class CreateGlowBoxAction extends Database
{
    public function getCategoryIds()
    {
        $rows = $this->fetchAll("SELECT category_id FROM skin_categories");
        return array_map(fn($r) => (int)$r['category_id'], $rows);
    }

    public function createGlowBox($name, $description, $basePrice, $imagePath, array $selectedProducts, array $productCategoryUpdates = [])
    {
        $this->conn->beginTransaction();
        try {
            $this->execute(
                "INSERT INTO packages (package_name, description, base_price, image, is_active)
                 VALUES (?, ?, ?, ?, 1)",
                [$name, $description !== '' ? $description : null, $basePrice, $imagePath]
            );
            $packageId = (int)$this->conn->lastInsertId();

            foreach ($selectedProducts as $productId => $qty) {
                $this->execute(
                    "INSERT INTO package_products (package_id, product_id, qty)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE qty = VALUES(qty)",
                    [$packageId, (int)$productId, (int)$qty]
                );
            }

            foreach ($productCategoryUpdates as $productId => $catMap) {
                $prodId = (int)$productId;
                foreach ($catMap as $categoryId => $score) {
                    $catId = (int)$categoryId;
                    $val = (int)$score;
                    if ($val <= 0) {
                        $this->execute(
                            "DELETE FROM product_category_scores
                             WHERE product_id = ? AND category_id = ?",
                            [$prodId, $catId]
                        );
                    } else {
                        $this->execute(
                            "INSERT INTO product_category_scores (product_id, category_id, score)
                             VALUES (?, ?, ?)
                             ON DUPLICATE KEY UPDATE score = VALUES(score)",
                            [$prodId, $catId, $val]
                        );
                    }
                }
            }

            $this->conn->commit();
            return $packageId;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}

$uploadedImagePath = null;

try {
    $pkgName = trim(strip_tags($_POST['package_name'] ?? ''));
    $pkgDesc = trim(strip_tags($_POST['package_description'] ?? ''));
    $basePrice = filter_var($_POST['base_price'] ?? '', FILTER_VALIDATE_FLOAT);

    if ($pkgName === '' || $basePrice === false || $basePrice < 0) {
        throw new RuntimeException('Enter a valid GlowBox name and monthly price.');
    }

    $checkedIds = $_POST['include_product'] ?? [];
    $qtys = $_POST['product_qty'] ?? [];
    $selectedProducts = [];

    foreach ($checkedIds as $rawId) {
        $pid = filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($pid !== false) {
            $q = filter_var($qtys[$pid] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
            $selectedProducts[(int)$pid] = ($q !== false) ? (int)$q : 1;
        }
    }

    if (empty($selectedProducts)) {
        throw new RuntimeException('Select at least one product to include inside the GlowBox.');
    }

    $actionModel = new CreateGlowBoxAction();
    $validCatIds = array_flip($actionModel->getCategoryIds());
    $postedScores = $_POST['box_product_scores'] ?? [];
    $productCategoryUpdates = [];

    foreach ($selectedProducts as $pid => $_q) {
        if (isset($postedScores[$pid]) && is_array($postedScores[$pid])) {
            foreach ($postedScores[$pid] as $catId => $rawScore) {
                $cid = filter_var($catId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($cid !== false && isset($validCatIds[(int)$cid]) && $rawScore !== '' && $rawScore !== null) {
                    $sc = filter_var($rawScore, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10]]);
                    if ($sc === false) {
                        throw new RuntimeException('Category matrix scores must be whole numbers between 0 and 10.');
                    }
                    $productCategoryUpdates[(int)$pid][(int)$cid] = (int)$sc;
                }
            }
        }
    }

    $uploadedImagePath = handle_image_upload('glowbox_image', 'glowboxes');

    $newId = $actionModel->createGlowBox(
        $pkgName,
        $pkgDesc,
        $basePrice,
        $uploadedImagePath,
        $selectedProducts,
        $productCategoryUpdates
    );

    $_SESSION['success'] = 'Created GlowBox "' . $pkgName . '" (ID #' . $newId . ') and updated its product matrix.';
} catch (Throwable $e) {
    delete_uploaded_image($uploadedImagePath);
    $_SESSION['error'] = $e->getMessage();
}

redirect(BASE_URL . '/views/admin/admin_glowbox.php');