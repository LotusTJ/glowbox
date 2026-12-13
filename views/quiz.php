
/*
 * AI Contribution: approx 95%
 * Individual Contribution: approx 5%
 *
 * Individual Contributions:
 * - Initial concept and ideation for the GlowBox skin quiz and package recommendation flow
 *
 * AI-Assisted Sections:
 * - Full implementation of QuizRecommender, Likert scoring, dot-product ranking, and transactional attempt persistence
 * - Quiz form markup, results rendering, input validation, and output escaping
 */

<?php
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../core/db_class.php';

require_login();

class QuizRecommender extends Database
{
    public function getQuizWithOptions()
    {
        $rows = $this->fetchAll(
            "SELECT q.question_id, q.question_text, q.display_order,
                    o.option_id, o.option_text, o.display_order AS likert_value
             FROM quiz_questions q
             INNER JOIN quiz_options o ON o.question_id = q.question_id
             WHERE q.is_active = 1
             ORDER BY q.display_order ASC, o.display_order ASC"
        );

        $quiz = [];
        foreach ($rows as $row) {
            $qId = (int)$row['question_id'];
            if (!isset($quiz[$qId])) {
                $quiz[$qId] = [
                    'question_id'   => $qId,
                    'question_text' => $row['question_text'],
                    'options'       => [],
                ];
            }
            $quiz[$qId]['options'][] = [
                'option_id'    => (int)$row['option_id'],
                'option_text'  => $row['option_text'],
                'likert_value' => (int)$row['likert_value'],
            ];
        }

        return array_values($quiz);
    }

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

    public function saveAttempt($userId, $recommendedPackageId, array $userScores, array $selectedOptions)
    {
        $this->conn->beginTransaction();
        try {
            $this->execute(
                "INSERT INTO quiz_attempts (user_id, recommended_package_id) VALUES (?, ?)",
                [$userId, $recommendedPackageId]
            );
            $attemptId = (int)$this->conn->lastInsertId();

            foreach ($selectedOptions as $questionId => $optionId) {
                $this->execute(
                    "INSERT INTO quiz_answers (attempt_id, question_id, option_id) VALUES (?, ?, ?)",
                    [$attemptId, (int)$questionId, (int)$optionId]
                );
            }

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

// Category weights keyed by question_id -> [category_id => weight]
// skin_categories IDs:
// 1:Dry, 2:Oily, 3:Combination, 4:Normal, 5:Sensitive, 6:Acne & Breakouts,
// 7:Fine Lines & Ageing, 8:Dark Spots, 9:Dullness, 10:Redness,
// 11:Dehydration, 12:Fragrance-Free, 13:Vegan
$questionWeights = [
    1 => [1 => 2, 11 => 1],
    2 => [2 => 2, 3 => 1],
    3 => [6 => 2, 2 => 1],
    4 => [8 => 2, 9 => 1],
    5 => [9 => 2, 11 => 1],
    6 => [5 => 2, 10 => 1, 12 => 1],
    7 => [10 => 2, 5 => 1],
    8 => [7 => 2, 11 => 1],
    9 => [12 => 2, 13 => 2],
];

$recommender = new QuizRecommender();
$questions = $recommender->getQuizWithOptions();
$packages = $recommender->getActivePackages();
$packageMatrix = $recommender->getPackageCategoryMatrix();

$error = null;
$results = null;
$submittedOptions = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $allAnswered = !empty($questions);
    $userScores = [];
    $selectedOptions = [];

    foreach ($questions as $q) {
        $qId = (int)$q['question_id'];
        $rawOptionId = $_POST['answers'][$qId] ?? null;
        $optionId = filter_var($rawOptionId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($optionId === false) {
            $allAnswered = false;
            break;
        }

        $matchedLikert = null;
        foreach ($q['options'] as $opt) {
            if ((int)$opt['option_id'] === (int)$optionId) {
                $matchedLikert = (int)$opt['likert_value'];
                break;
            }
        }

        if ($matchedLikert === null || $matchedLikert < 1 || $matchedLikert > 5) {
            $allAnswered = false;
            break;
        }

        $selectedOptions[$qId] = (int)$optionId;
        $submittedOptions[$qId] = (int)$optionId;

        // Center Likert scale around 0 (-2 to +2)
        $centered = $matchedLikert - 3;
        $weights = $questionWeights[$qId] ?? [];

        foreach ($weights as $catId => $weight) {
            if (!isset($userScores[$catId])) {
                $userScores[$catId] = 0;
            }
            $userScores[$catId] += $centered * $weight;
        }
    }

    if (!$allAnswered) {
        $error = 'Please answer every question on the Likert scale before submitting.';
    } else {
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
        if ($topPick) {
            try {
                $recommender->saveAttempt(
                    (int)$_SESSION['user_id'],
                    (int)$topPick['package_id'],
                    $userScores,
                    $selectedOptions
                );
            } catch (Throwable $e) {
                $error = 'Recommendation calculated, though saving your quiz responses encountered an issue.';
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
        <p class="quiz-sub">Rate each statement on the Likert scale. We compute a dot-product score against your answers to recommend your best GlowBox and save your responses.</p>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert">
                <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($results !== null && !$error): ?>
            <div class="results-box">
                <h2>Your Recommended GlowBox</h2>
                <?php foreach ($results as $index => $item): ?>
                    <?php
                    $pkgId = (int)$item['package_id'];
                    $packageUrl = BASE_URL . '/views/glowbox.php?id=' . $pkgId;
                    ?>
                    <div class="result-card <?php echo $index === 0 ? 'result-top' : ''; ?>">
                        <div class="result-header">
                            <div>
                                <?php if ($index === 0): ?>
                                    <span class="badge">Best Match</span>
                                <?php endif; ?>
                                <h3>
                                    <a href="<?php echo htmlspecialchars($packageUrl, ENT_QUOTES, 'UTF-8'); ?>">
                                        <?php echo htmlspecialchars($item['package_name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </a>
                                </h3>
                            </div>
                            <div class="result-score">
                                Dot Score: <strong><?php echo number_format($item['dot_score'], 1); ?></strong>
                            </div>
                        </div>
                        <p><?php echo htmlspecialchars($item['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
                        <p class="result-price">GHS <?php echo number_format((float)$item['base_price'], 2); ?> / month</p>
                        <div class="result-actions">
                            <a href="<?php echo htmlspecialchars($packageUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn-primary">
                                <?php echo $index === 0 ? 'View & Buy Recommended GlowBox' : 'View GlowBox'; ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($questions)): ?>
            <div class="alert alert-error">
                No active quiz questions found in the database yet. Seed <code>quiz_questions</code> and <code>quiz_options</code> first.
            </div>
        <?php else: ?>
            <form method="POST" action="<?php echo BASE_URL; ?>/views/quiz.php" class="quiz-form">
                <?php foreach ($questions as $idx => $q): ?>
                    <?php
                    $qId = (int)$q['question_id'];
                    $selectedOptId = $submittedOptions[$qId] ?? null;
                    ?>
                    <fieldset class="quiz-question">
                        <legend><?php echo ($idx + 1) . '. ' . htmlspecialchars($q['question_text'], ENT_QUOTES, 'UTF-8'); ?></legend>
                        <div class="likert-scale">
                            <?php foreach ($q['options'] as $opt): ?>
                                <?php $optId = (int)$opt['option_id']; ?>
                                <label class="likert-option">
                                    <input
                                        type="radio"
                                        name="answers[<?php echo $qId; ?>]"
                                        value="<?php echo $optId; ?>"
                                        <?php echo ($selectedOptId === $optId) ? 'checked' : ''; ?>
                                        required
                                    >
                                    <span><?php echo htmlspecialchars($opt['option_text'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>

                <button type="submit" class="btn-primary">Get My GlowBox Recommendation</button>
            </form>
        <?php endif; ?>
    </section>

</main>

<?php require_once __DIR__ . '/layout/footer.php'; ?>