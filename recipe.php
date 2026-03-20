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

        /* --- КАТЕГОРІЇ --- */
        $catStmt = $pdo->prepare("
            SELECT c.name
            FROM recipe_categories rc
            JOIN categories c ON rc.category_id = c.id
            WHERE rc.recipe_id = ?
        ");
        $catStmt->execute([$id]);
        $recipe['categories'] = $catStmt->fetchAll(PDO::FETCH_COLUMN);

        /* --- ІНГРЕДІЄНТИ --- */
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
   2. Перевірка “вподобано”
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

<style>
/* ===== ВСПЛИВАЙКА КОЛЕКЦІЙ - НОВИЙ СТИЛЬ ===== */

.collection-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.45);
  backdrop-filter: blur(3px);
  opacity: 0;
  pointer-events: none;
  transition: opacity .25s ease;
  z-index: 998;
}
.collection-overlay.active {
  opacity: 1;
  pointer-events: all;
}

.collection-popup {
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -45%) scale(0.95);
  width: 360px;
  max-width: 92%;
  background: #fff;
  padding: 22px;
  border-radius: 18px;
  box-shadow: 0 12px 30px rgba(0,0,0,0.15);
  opacity: 0;
  pointer-events: none;
  transition: all .25s ease;
  z-index: 999;
}
.collection-popup.active {
  transform: translate(-50%, -50%) scale(1);
  opacity: 1;
  pointer-events: all;
}

.collection-popup h2 {
  margin: 0 0 12px 0;
  font-size: 1.25rem;
  font-weight: 700;
  color: #2F3E46;
}

#collectionList {
  max-height: 260px;
  overflow-y: auto;
  margin-bottom: 12px;
  padding-right: 4px;
}
#collectionList::-webkit-scrollbar {
  width: 6px;
}
#collectionList::-webkit-scrollbar-thumb {
  background: #ddd;
  border-radius: 6px;
}

.collection-item {
  padding: 10px 12px;
  border-radius: 10px;
  background: #fafafa;
  margin-bottom: 6px;
  cursor: pointer;
  font-weight: 500;
  transition: background .2s;
}
.collection-item:hover {
  background: #f1f1f1;
}

.add-collection-form {
  display: flex;
  gap: 8px;
  margin-top: 12px;
}

.add-collection-form input {
  flex: 1;
  padding: 8px 10px;
  border: 1px solid #ddd;
  border-radius: 10px;
  font-size: 0.95rem;
}
.add-collection-form button {
  padding: 8px 12px;
  border: none;
  border-radius: 10px;
  background: #ff7f50;
  color: white;
  cursor: pointer;
  font-weight: 600;
  transition: .2s;
}
.add-collection-form button:hover {
  background: #e2683d;
}

.close-collection {
  width: 100%;
  margin-top: 14px;
  padding: 10px;
  border-radius: 10px;
  border: none;
  background: #ddd;
  font-weight: 600;
  cursor: pointer;
  transition: .2s;
}
.close-collection:hover {
  background: #ccc;
}

/* Кнопка */
.collection-btn {
  background: #f5f5f5;
  border: none;
  padding: 9px 14px;
  border-radius: 10px;
  cursor: pointer;
  font-size: 0.95rem;
  transition: background 0.2s ease, transform 0.1s ease;
}
.collection-btn:hover {
  background: #e6e6e6;
  transform: translateY(-1px);
}
</style>

</head>
<body>

<!-- ВСПЛИВАЙКА -->
<div class="collection-overlay"></div>
<div class="collection-popup" id="collectionPopup">
  <h2>Додати до колекції</h2>

  <div id="collectionList">Завантаження...</div>

  <div class="add-collection-form">
    <input type="text" id="newCollectionName" placeholder="Нова колекція">
    <button type="button" onclick="createCollection()">Створити</button>
  </div>

  <button type="button" class="close-collection" onclick="closeCollectionPopup()">Закрити</button>
</div>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$navAvatar = !empty($_SESSION['user_avatar'])
    ? $_SESSION['user_avatar']
    : 'assets/images/avatar.png';
?>
<header>
  <div class="nav-container">
    <div class="logo">
      <a href="index.php">
        <img src="assets/images/FoodFusion.png" alt="FoodFusion Logo">
      </a>
    </div>

    <nav>
      <ul>
        <li><a href="search.php">Пошук рецептів</a></li>
        <li><a class="active" href="calculator.php">Калькулятор калорій</a></li>
        <li><a href="shopping_list.php">Список покупок</a></li>

        <?php if ($isLoggedIn): ?>
          <li class="profile-menu">
            <button type="button" class="profile-btn">
              <img src="<?= htmlspecialchars($navAvatar) ?>" alt="Profile">
              <span><?= htmlspecialchars($_SESSION['user_name'] ?? 'Профіль') ?></span>
            </button>

            <ul class="dropdown">
              <li><a href="profile.php">Мій профіль</a></li>
              <li><a href="favorites.php">Вподобані</a></li>
              <li><a href="collections.php">Колекції рецептів</a></li>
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
      </div>

      <!-- КНОПКИ -->
      <div class="recipe-actions">

        <!-- Вподобані -->
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="favorite_toggle.php?recipe_id=<?= $recipe['id'] ?>" class="favorite-btn">
              <?= $is_favorite ? "❤️ У вподобаних" : "🤍 Додати у вподобані" ?>
            </a>
        <?php else: ?>
            <a href="login.php" class="favorite-btn">🤍 Додати у вподобані</a>
        <?php endif; ?>

        <!-- Колекції -->
        <button type="button" class="collection-btn" onclick="openCollectionPopup(<?= $recipe['id'] ?>)">
          ➕ У колекцію
        </button>

      </div>

      <p class="description"><?= nl2br(htmlspecialchars($recipe['description'])) ?></p>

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
// ====== POPUP КОЛЕКЦІЙ ======
let selectedRecipeId = null;

function openCollectionPopup(recipeId) {
  selectedRecipeId = recipeId;

  document.querySelector('.collection-overlay').classList.add('active');
  document.getElementById('collectionPopup').classList.add('active');

  fetch('get_collections.php')
    .then(res => res.text())
    .then(html => {
      document.getElementById('collectionList').innerHTML = html;
    });
}

function closeCollectionPopup() {
  document.querySelector('.collection-overlay').classList.remove('active');
  document.getElementById('collectionPopup').classList.remove('active');
}

function chooseCollection(collectionId) {
  if (!selectedRecipeId) return;

  fetch(`add_to_collection.php?collection_id=${collectionId}&recipe_id=${selectedRecipeId}`)
    .then(res => res.json())
    .then(data => {
      alert(data.message || "Додано!");
      closeCollectionPopup();
    });
}

function createCollection() {
  const name = document.getElementById('newCollectionName').value.trim();
  if (!name) return alert("Введіть назву!");

  fetch("create_collection.php", {
    method: "POST",
    headers: {"Content-Type": "application/x-www-form-urlencoded"},
    body: "title=" + encodeURIComponent(name)
  })
    .then(res => res.json())
    .then(data => {
      if (data.success) {
        openCollectionPopup(selectedRecipeId);
      } else {
        alert(data.message);
      }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    loadReviews(<?= $recipe['id'] ?>);
});
</script>

</body>
</html>
