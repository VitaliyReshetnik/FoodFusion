<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

$id = $_GET['id'] ?? null;
$recipe = null;
$ingredients = [];

/* ===============================
   1. Завантаження рецепта
   =============================== */
if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM recipes WHERE id = ?");
    $stmt->execute([$id]);
    $recipe = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($recipe) {

        /* --- ІСТОРІЯ ПРОГЛЯДІВ --- */
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            $histStmt = $pdo->prepare("
                INSERT INTO history (user_id, recipe_id)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE viewed_at = CURRENT_TIMESTAMP
            ");
            $histStmt->execute([$user_id, $id]);
        }

        /* --- КАТЕГОРІЇ РЕЦЕПТА --- */
        $catStmt = $pdo->prepare("
            SELECT c.name
            FROM recipe_categories rc
            JOIN categories c ON rc.category_id = c.id
            WHERE rc.recipe_id = ?
        ");
        $catStmt->execute([$id]);
        $recipe['categories'] = $catStmt->fetchAll(PDO::FETCH_COLUMN);

        /* --- ІНГРЕДІЄНТИ РЕЦЕПТА --- */
        $ingStmt = $pdo->prepare("
            SELECT 
                i.name, 
                ri.value, 
                ri.unit_type, 
                ri.unit_weight
            FROM recipe_ingredients ri
            JOIN ingredients i ON ri.ingredient_id = i.id
            WHERE ri.recipe_id = ?
            ORDER BY ri.sort_order ASC
        ");
        $ingStmt->execute([$id]);
        $ingredients = $ingStmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

/* ===============================
   2. Чи у фаворитах
   =============================== */
$is_favorite = false;
if (isset($_SESSION['user_id']) && $recipe) {
    $checkFav = $pdo->prepare("SELECT id FROM favorites WHERE user_id = ? AND recipe_id = ?");
    $checkFav->execute([$_SESSION['user_id'], $recipe['id']]);
    $is_favorite = $checkFav->rowCount() > 0;
}

/* ===============================
   3. Середній рейтинг
   =============================== */
$ratingStmt = $pdo->prepare("
    SELECT AVG(rating) AS avg_rating, COUNT(*) AS total
    FROM reviews
    WHERE recipe_id = ?
");
$ratingStmt->execute([$id]);
$ratingInfo = $ratingStmt->fetch(PDO::FETCH_ASSOC);

/* ===============================
   4. Поточний коментар юзера
   =============================== */
$userReview = null;

if (isset($_SESSION['user_id']) && $recipe) {
    $stmt = $pdo->prepare("
        SELECT * FROM reviews
        WHERE user_id = ? AND recipe_id = ?
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id'], $recipe['id']]);
    $userReview = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $recipe ? htmlspecialchars($recipe['title']) : "Рецепт не знайдено" ?> | FoodFusion</title>

<link rel="stylesheet" href="styles/nav.css">
<link rel="stylesheet" href="styles/footer.css">
<link rel="stylesheet" href="styles/recipe.css">
<link rel="stylesheet" href="styles/styles.css">
<link rel="stylesheet" href="styles/reviews.css">

</head>
<body>

<!-- Навігація -->
<header>
  <div class="nav-container">
    <div class="logo">
      <a href="index.php"><img src="assets/images/FoodFusion.png" alt="FoodFusion Logo"></a>
    </div>

    <nav>
      <ul>
        <li><a href="search.php">Пошук рецептів</a></li>
        <li><a href="calculator.php">Калькулятор калорій</a></li>
        <li><a href="shopping_list.php">Список покупок</a></li>

        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="profile-menu">
            <button type="button" class="profile-btn">
              <img src="assets/images/avatar.png" alt="Profile" />
              <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            </button>

            <ul class="dropdown">
              <li><a href="profile.php">Мій профіль</a></li>
              <li><a href="favorites.php">Вподобані</a></li>
              <li><a href="collections.php">Колекції</a></li>
              <li><a href="history.php">Історія</a></li>
              <li><a href="logout.php">Вийти</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li><a href="login.php" class="login-btn">Увійти</a></li>
          <li><a href="register.php" class="register-btn">Реєстрація</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>

<!-- Контент -->
<main class="recipe-container">

<?php if ($recipe): ?>
<article class="recipe-card">

  <!-- Верх -->
  <div class="recipe-top">
    <div class="recipe-image">
      <img src="assets/images/<?= htmlspecialchars($recipe['image']) ?>" alt="">
    </div>

    <div class="recipe-info">
      <h1 class="recipe-title"><?= htmlspecialchars($recipe['title']) ?></h1>

      <div class="recipe-meta">
        <?php if (!empty($recipe['categories'])): ?>
        <div class="categories">
          <?php foreach ($recipe['categories'] as $cat): ?>
            <span class="category-tag">#<?= htmlspecialchars($cat) ?></span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <p class="time">⏱ <?= htmlspecialchars($recipe['cook_time']) ?> хв</p>

        <?php if (!empty($recipe['calories'])): ?>
          <p class="calories">🔥 <?= htmlspecialchars($recipe['calories']) ?> ккал</p>
        <?php endif; ?>
      </div>

      <p class="description"><?= nl2br(htmlspecialchars($recipe['description'])) ?></p>

      <div class="recipe-actions">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="favorite_toggle.php?recipe_id=<?= $recipe['id'] ?>" class="favorite-btn">
              <?= $is_favorite ? "❤️ У вподобаних" : "🤍 Додати у вподобані" ?>
            </a>
        <?php else: ?>
            <a href="login.php" class="favorite-btn">🤍 Додати у вподобані</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Інгредієнти -->
  <section class="ingredients-block">
    <h2>🧂 Інгредієнти</h2>
    <ul class="ingredient-list">
      <?php foreach ($ingredients as $ing): ?>
        <li>
            <span><?= htmlspecialchars($ing['name']) ?></span> — 
            <?= htmlspecialchars($ing['value']) ?> <?= htmlspecialchars($ing['unit_type']) ?>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <!-- Приготування -->
  <div class="recipe-body">
    <h2>🍳 Приготування</h2>
    <p><?= nl2br(htmlspecialchars($recipe['instructions'])) ?></p>
  </div>

<!-- Відгуки -->
<section class="reviews-section">
    <h2>💬 Відгуки та оцінки</h2>

    <div class="avg-rating">
        ⭐ <?= number_format($ratingInfo['avg_rating'] ?? 0, 1) ?>  
        <span>(<?= $ratingInfo['total'] ?> відгуків)</span>
    </div>

<?php if (isset($_SESSION['user_id'])): ?>
    <div id="your-review">
        <h3>Ваш відгук</h3>

        <div class="star-rating" data-recipe="<?= $recipe['id'] ?>">
            <?php
            $current = $userReview['rating'] ?? 0;
            for ($i=1; $i<=5; $i++):
            ?>
                <i class="star <?= $i <= $current ? 'active' : '' ?>" data-value="<?= $i ?>">★</i>
            <?php endfor; ?>
        </div>

        <textarea id="review-text" placeholder="Ваш коментар..."><?= htmlspecialchars($userReview['comment'] ?? '') ?></textarea>

        <button id="save-review" data-recipe="<?= $recipe['id'] ?>">Зберегти</button>
    </div>
<?php else: ?>
    <p class="login-hint">Щоб залишити відгук — <a href="login.php">увійдіть</a></p>
<?php endif; ?>

    <div id="reviews-list"></div>
</section>

</article>

<?php else: ?>
<div class="not-found">
  <h2>Рецепт не знайдено 😕</h2>
  <a href="index.php" class="back-link">Повернутись на головну</a>
</div>
<?php endif; ?>
</main>

<footer>
  <div class="footer-container">
    <p>&copy; <?= date("Y") ?> FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<script src="scripts/profile-menu.js"></script>
<script src="scripts/review.js"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    loadReviews(<?= $recipe['id'] ?>);
});
</script>

</body>
</html>
