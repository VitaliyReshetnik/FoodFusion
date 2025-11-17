<?php
require_once __DIR__ . "/config/db_connect.php";

$recipe_id = (int)$_GET['recipe_id'];

$stmt = $pdo->prepare("
    SELECT r.*, u.name AS username
    FROM reviews r
    JOIN users u ON u.id = r.user_id
    WHERE r.recipe_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$recipe_id]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($reviews as $r):
?>
<div class="review-item">
    <div class="review-header">
        <strong><?= htmlspecialchars($r['username']) ?></strong>
        <span class="review-rating">⭐ <?= $r['rating'] ?></span>
    </div>

    <?php if (!empty($r['comment'])): ?>
    <p class="review-text"><?= nl2br(htmlspecialchars($r['comment'])) ?></p>
    <?php endif; ?>

    <span class="review-date"><?= $r['created_at'] ?></span>
</div>
<?php endforeach; ?>
