<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../core/db_class.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/views/admin/admin_glowbox.php');
}

class SaveProductMatrixAction extends Database
{
    public function getCategoryIds()
    {
        $rows = $this->fetchAll("SELECT category_id FROM skin_categories ORDER BY category_id ASC");
        return array_map(fn($r) => (int)$r['category_id'], $rows);
    }

    public function upsertProductScores($productId, array $categoryScores)
    {
        $this->conn->beginTransaction();
        try {
            foreach ($categoryScores as $categoryId => $score) {
                $catId = (int)$categoryId;
                $val = (int)$score;

                if ($val <= 0) {
                    $this->execute(
                        "DELETE FROM product_category_scores
                         WHERE product_id = ? AND category_id = ?",
                        [$productId, $catId]
                    );
                } else {
                    $this->execute(
                        "INSERT INTO product_category_scores (product_id, category_id, score)
                         VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE score = VALUES(score)",
                        [$productId, $catId, $val]
                    );
                }
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}

try {
    $productId = filter_var($_POST['matrix_product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($productId === false) {
        throw new RuntimeException('Choose a valid product to score.');
    }

    $actionModel = new SaveProductMatrixAction();
    $categoryIds = $actionModel->getCategoryIds();
    $rawCatScores = $_POST['cat_scores'] ?? [];
    $cleanScores = [];

    foreach ($categoryIds as $cid) {
        $rawVal = $rawCatScores[$cid] ?? 0;
        $sc = filter_var($rawVal, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 10]]);
        if ($sc === false) {
            throw new RuntimeException('Matrix scores must be integers from 0 to 10.');
        }
        $cleanScores[$cid] = (int)$sc;
    }

    $actionModel->upsertProductScores((int)$productId, $cleanScores);
    $_SESSION['success'] = 'Saved category matrix scores for product #' . (int)$productId . '.';
} catch (Throwable $e) {
    $_SESSION['error'] = $e->getMessage();
}

redirect(BASE_URL . '/views/admin/admin_glowbox.php');