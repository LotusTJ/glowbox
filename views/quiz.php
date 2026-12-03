<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';

require_login();

class QuizRecommender extends Database
{
    public function getActivePackages()
    {
        return $this->fetchAll(
            "SELECT package_id, package_name, description, base_price
             FROM packages
             WHERE is_active = 1
             ORDER BY package_id ASC"
        );
    }

    public function getPackageCategoryMatrix()
    {
        // Pulls from product_category_scores * package_products.qty if present
        $rows = $this->fetchAll(
            "SELECT pp.package_id, pcs.category_id, SUM(pp.qty * pcs.score) AS total_score
             FROM package_products pp
             INNER JOIN product_category_scores pcs ON pcs.product_id = pp.product_id
             GROUP BY pp.package_id, pcs.category_id"
        );

        $matrix = [];
        foreach ($rows as $row) {
            $pkgId = (int)$row['package_id'];
            $catId = (int)$row['category_id'];
            $matrix[$pkgId][$catId] = (float)$row['total_score'];
        }

        // Fallback profile matrix if product_category_scores hasn't been seeded yet
        // Keys: package_id => [category_id => weight]
        $fallback = [
            1 => [4 => 4, 11 => 3, 12 => 3, 13 => 2],                 // Starter Glow
            2 => [8 => 5, 9 => 5, 2 => 3, 3 => 3, 7 => 2],              // Radiance Ritual
            3 => [5 => 5, 10 => 4, 6 => 4, 2 => 3, 12 => 3, 13 => 2],  // Calm & Clear
        ];

        foreach ($fallback as $pkgId => $cats) {
            if (!isset($matrix[$pkgId])) {
                $matrix[$pkgId] = $cats;
            }
        }

        return $matrix;
    }

    public function saveAttempt($userId, $recommendedPackageId, array $userScores)
    {
        $this->conn->beginTransaction();
        try {
            $this->execute(
                "INSERT INTO quiz_attempts (user_id, recommended_package_id) VALUES (?, ?)",
                [$userId, $recommendedPackageId]
            );
            $attemptId = (int)$this->conn->lastInsertId();

            foreach ($userScores as $categoryId => $score) {
                $this->execute(
                    "INSERT INTO user_skin_scores (attempt_id, category_id, score) VALUES (?, ?, ?)",
                    [$attemptId, (int)$categoryId, (int)round($score)]
                );
            }

            $this->conn->commit();
            return $attemptId;
        } catch (Throwable $e) {
            $this->conn->rollBack();
            throw $e;
        }
    }
}

// Likert questions mapped to skin_categories IDs:
// 1:Dry, 2:Oily, 3:Combination, 4:Normal, 5:Sensitive, 6:Acne & Breakouts,
// 7:Fine Lines & Ageing, 8:Dark Spots, 9:Dullness, 10:Redness,
// 11:Dehydration, 12:Fragrance-Free, 13:Vegan
$questions = [
    ['id' => 'q1', 'text' => 'My skin often feels tight, flaky, or dry.', 'weights' => [1 => 2, 11 => 1]],
    ['id' => 'q2', 'text' => 'My skin gets shiny or oily (especially in the T-zone) during the day.', 'weights' => [2 => 2, 3 => 1]],
    ['id' => 'q3', 'text' => 'I experience frequent breakouts, pimples, or clogged pores.', 'weights' => [6 => 2, 2 => 1]],
    ['id' => 'q4', 'text' => 'I have visible dark spots or uneven skin tone I want to fade.', 'weights' => [8 => 2, 9 => 1]],
    ['id' => 'q5', 'text' => 'My skin frequently looks tired or lacks a healthy glow.', 'weights' => [9 => 2, 11 => 1]],
    ['id' => 'q6', 'text' => 'My skin easily gets irritated, itchy, or reacts to new products.', 'weights' => [5 => 2, 10 => 1, 12 => 1]],
    ['id' => 'q7', 'text' => 'I notice redness or flushing on my cheeks or face.', 'weights' => [10 => 2, 5 => 1]],
    ['id' => 'q8', 'text' => 'I want to target early fine lines or keep my skin firm and smooth.', 'weights' => [7 => 2, 11 => 1]],
    ['id' => 'q9', 'text' => 'I strongly prefer fragrance-free and vegan skincare formulas.', 'weights' => [12 => 2, 13 => 2]],
];

$likertLabels = [
    1 => 'Strongly Disagree',
    2 => 'Disagree',
    3 => 'Neutral',
    4 => 'Agree',
    5 => 'Strongly Agree',
];

$recommender = new QuizRecommender();
$packages = $recommender->getActivePackages();
$packageMatrix = $recommender->getPackageCategoryMatrix();

$error = null;
$results = null;
$submittedAnswers = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allAnswered = true;
    $userScores = [];

    foreach ($questions as $q) {
        $rawVal = $_POST['answers'][$q['id']] ?? null;
        $val = filter_var($rawVal, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($val === false) {
            $allAnswered = false;
            break;
        }
        $submittedAnswers[$q['id']] = $val;

        // Center Likert scale around 0 (-2 to +2) so "Disagree" pushes down and "Agree" pushes up
        $centered = $val - 3;

        foreach ($q['weights'] as $catId => $weight) {
            if (!isset($userScores[$catId])) {
                $userScores[$catId] = 0;
            }
            $userScores[$catId] += $centered * $weight;
        }
    }

    if (!$allAnswered) {
        $error = 'Please answer every question on the 1 to 5 scale before submitting.';
    } else {
        // Compute Dot Product: score_i = sum_j (b_{i,j} * u_j)
        $ranked = [];
        foreach ($packages as $pkg) {
            $pkgId = (int)$pkg['package_id'];
            $pkgVec = $packageMatrix[$pkgId] ?? [];
            $dotProduct = 0.0;

            foreach ($pkgVec as $catId => $bVal) {
                $uVal = $userScores[$catId] ?? 0.0;
                $dotProduct += $bVal * $uVal;
            }

            $ranked[] = [
                'package_id'   => $pkgId,
                'package_name' => $pkg['package_name'],
                'description'  => $pkg['description'],
                'base_price'   => $pkg['base_price'],
                'dot_score'    => $dotProduct,
            ];
        }

        usort($ranked, function ($a, $b) {
            return $b['dot_score'] <=> $a['dot_score'];
        });

        $topPick = $ranked[0] ?? null;
        if ($topPick && !empty($userScores)) {
            try {
                $recommender->saveAttempt((int)$_SESSION['user_id'], (int)$topPick['package_id'], $userScores);
            } catch (Throwable $e) {
                $error = 'Recommendation calculated, though saving your quiz history encountered an issue.';
            }
        }

        $results = $ranked;
    }
}

require_once __DIR__ . '/layout/header.php';
?>

<main class="quiz-page">
    <section class="quiz-container">
        <h1>GlowBox Skin Quiz</h1>
        <p class="quiz-sub">Rate each statement from 1 (Strongly Disagree) to 5 (Strongly Agree). We use a dot-product match against your responses to recommend your best GlowBox.</p>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($results !== null && !$error): ?>
            <div class="results-box">
                <h2>Your Recommended GlowBox</h2>
                <?php foreach ($results as $index => $item): ?>
                    <div class="result-card <?php echo $index === 0 ? 'result-top' : ''; ?>">
                        <div class="result-header">
                            <div>
                                <?php if ($index === 0): ?>
                                    <span class="badge">Best Match</span>
                                <?php endif; ?>
                                <h3><?php echo htmlspecialchars($item['package_name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            </div>
                            <div class="result-score">
                                Dot Score: <strong><?php echo number_format($item['dot_score'], 1); ?></strong>
                            </div>
                        </div>
                        <p><?php echo htmlspecialchars($item['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="result-price">GHS <?php echo number_format((float)$item['base_price'], 2); ?> / month</p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo BASE_URL; ?>/views/quiz.php" class="quiz-form">
            <?php foreach ($questions as $idx => $q): ?>
                <?php $selected = $submittedAnswers[$q['id']] ?? null; ?>
                <fieldset class="quiz-question">
                    <legend><?php echo ($idx + 1) . '. ' . htmlspecialchars($q['text'], ENT_QUOTES, 'UTF-8'); ?></legend>
                    <div class="likert-scale">
                        <?php foreach ($likertLabels as $val => $label): ?>
                            <label class="likert-option">
                                <input
                                    type="radio"
                                    name="answers[<?php echo $q['id']; ?>]"
                                    value="<?php echo $val; ?>"
                                    <?php echo ((int)$selected === $val) ? 'checked' : ''; ?>
                                    required
                                >
                                <span><strong><?php echo $val; ?></strong> — <?php echo htmlspecialchars($label, ENT_QUOTES, 'UTF-8'); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>

            <button type="submit" class="btn-primary">Get My GlowBox Recommendation</button>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>