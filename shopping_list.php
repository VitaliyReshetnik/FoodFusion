<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/*
 * 1) Агрегуємо інгредієнти з усіх вподобаних рецептів.
 *    amount — це рядок, сумувати не можна.
 */
$sqlIngredients = "
    SELECT 
        agg.ingredient_id,
        agg.name,
        GROUP_CONCAT(agg.amount SEPARATOR ' + ') AS merged_amounts,
        COALESCE(ss.is_checked, 0) AS is_checked
    FROM (
        SELECT 
            i.id AS ingredient_id,
            i.name AS name,
            ri.amount AS amount
        FROM favorites f
        JOIN recipe_ingredients ri ON ri.recipe_id = f.recipe_id
        JOIN ingredients i ON i.id = ri.ingredient_id
        WHERE f.user_id = :uid
    ) AS agg
    LEFT JOIN shopping_state ss
        ON ss.user_id = :uid2 AND ss.ingredient_id = agg.ingredient_id
    GROUP BY agg.ingredient_id, agg.name
    ORDER BY agg.name ASC
";

$stmt = $pdo->prepare($sqlIngredients);
$stmt->execute([
    ':uid'  => $user_id,
    ':uid2' => $user_id
]);
$ingredients = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
 * 2) Витягуємо всі рецепти з вподобаних
 */
$sqlRecipes = "
    SELECT r.*
    FROM favorites f
    JOIN recipes r ON r.id = f.recipe_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
";
$stmt2 = $pdo->prepare($sqlRecipes);
$stmt2->execute([$user_id]);
$recipes = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Список покупок | FoodFusion</title>

  <link rel="stylesheet" href="styles/nav.css">
  <link rel="stylesheet" href="styles/footer.css">
  <link rel="stylesheet" href="styles/styles.css">
  <link rel="stylesheet" href="styles/cards.css">
  <link rel="stylesheet" href="styles/shopping.css">
</head>

<body class="shopping-page">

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
        <li><a href="calculator.php">Калькулятор калорій</a></li>
        <li><a class="active" href="shopping_list.php">Список покупок</a></li>

        <?php if (isset($_SESSION['user_id'])): ?>
          <li class="profile-menu">
            <button type="button" class="profile-btn">
              <img src="assets/images/avatar.png" alt="Profile" />
              <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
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

<main class="shopping-main">

  <!-- Заголовок -->
  <section class="shopping-header">
    <h1>🛒 Список покупок</h1>
  </section>

  <!-- ІНГРЕДІЄНТИ -->
  <section class="shopping-ingredients">
    <h2>Інгредієнти з вподобаних рецептів</h2>

    <?php if (empty($ingredients)): ?>
      <p class="no-items">У тебе ще немає вподобаних рецептів. Додай рецепти — і тут з’явиться список інгредієнтів 😊</p>
    <?php else: ?>
      <ul class="ingredients-list">
        <?php foreach ($ingredients as $ing): ?>
          <li class="ingredient-row <?= $ing['is_checked'] ? 'checked' : '' ?>">

            <form action="shopping_toggle_item.php" method="POST" class="ingredient-form">

              <input type="hidden" name="ingredient_id" value="<?= $ing['ingredient_id'] ?>">

              <!-- ФІКС: тепер ВСЕГДА відправляється checked=0 -->
              <input type="hidden" name="checked" value="0">

              <!-- ЧЕКБОКС з value=1 -->
              <input type="checkbox"
                     name="checked"
                     value="1"
                     onchange="this.form.submit()"
                     <?= $ing['is_checked'] ? 'checked' : '' ?>>

              <span class="ingredient-name"><?= htmlspecialchars($ing['name']) ?></span>

              <span class="ingredient-amount">
                — <?= htmlspecialchars($ing['merged_amounts']) ?>
              </span>
            </form>

          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- РЕЦЕПТИ -->
  <section class="shopping-recipes">
    <h2>Обрані рецепти (вподобані)</h2>

    <?php if (empty($recipes)): ?>
      <p class="no-recipes">Поки немає вподобаних рецептів.</p>
    <?php else: ?>
      <div class="recipes-container">
        <?php foreach ($recipes as $r): ?>
          <?php
            $img   = htmlspecialchars($r['image'] ?: 'placeholder.jpg');
            $title = htmlspecialchars($r['title']);
            $time  = (int)$r['cook_time'];
            $ratingVal = number_format((float)($r['rating'] ?? 0), 1);
            $diff  = ucfirst($r['difficulty'] ?? '');
          ?>
          <div class="recipe-card shopping-card">
            <img src="assets/images/<?= $img ?>" alt="<?= $title ?>">

            <div class="info">
              <h3><?= $title ?></h3>
              <p>⏱ <?= $time ?> хв | <?= $diff ?></p>
              <p>⭐ <?= $ratingVal ?> / 5</p>
            </div>

            <div class="card-actions">
              <button class="details-btn"
                onclick="location.href='recipe.php?id=<?= $r['id'] ?>'">
                Детальніше
              </button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

</main>

<footer>
  <div class="footer-container">
    <p>&copy; <?= date("Y") ?> FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<script src="scripts/profile-menu.js"></script>
</body>
</html>
