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
 * 2) Всі вподобані рецепти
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

$totalIngredients = count($ingredients);
$checkedIngredients = 0;
foreach ($ingredients as $ingredient) {
    if (!empty($ingredient['is_checked'])) {
        $checkedIngredients++;
    }
}
$remainingIngredients = max(0, $totalIngredients - $checkedIngredients);
$totalRecipes = count($recipes);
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

<main class="shopping-main">

  <section class="shopping-hero">
    <div class="shopping-hero-text">
      <span class="shopping-badge">Покупки без зайвого</span>
      <h1>Список покупок</h1>
      <p>Тут зібрані інгредієнти з усіх вподобаних рецептів, щоб було простіше купувати все за один раз.</p>
    </div>

    <div class="shopping-stats">
      <div class="shopping-stat-card">
        <span class="shopping-stat-label">Рецептів</span>
        <strong><?= $totalRecipes ?></strong>
      </div>
      <div class="shopping-stat-card">
        <span class="shopping-stat-label">Інгредієнтів</span>
        <strong><?= $totalIngredients ?></strong>
      </div>
      <div class="shopping-stat-card">
        <span class="shopping-stat-label">Залишилось</span>
        <strong><?= $remainingIngredients ?></strong>
      </div>
    </div>
  </section>

  <div class="shopping-layout">

    <section class="shopping-section shopping-ingredients-section">
      <div class="section-heading">
        <div>
          <h2>Інгредієнти</h2>
          <p>Відмічай те, що вже купив.</p>
        </div>
        <?php if (!empty($ingredients)): ?>
          <span class="section-counter"><?= $checkedIngredients ?> / <?= $totalIngredients ?> готово</span>
        <?php endif; ?>
      </div>

      <?php if (empty($ingredients)): ?>
        <div class="shopping-empty-state">
          <h3>Список поки порожній</h3>
          <p>Додай рецепти у вподобані, і тут автоматично з’являться інгредієнти.</p>
          <a href="search.php" class="shopping-link-btn">Перейти до пошуку</a>
        </div>
      <?php else: ?>
        <ul class="ingredients-list">
          <?php foreach ($ingredients as $ing): ?>
            <li class="ingredient-row <?= $ing['is_checked'] ? 'checked' : '' ?>">
              <form action="shopping_toggle_item.php" method="POST" class="ingredient-form">
                <input type="hidden" name="ingredient_id" value="<?= $ing['ingredient_id'] ?>">
                <input type="hidden" name="checked" value="<?= $ing['is_checked'] ? 1 : 0 ?>">

                <label class="ingredient-checkbox">
                  <input type="checkbox"
                         <?= $ing['is_checked'] ? 'checked' : '' ?>
                         onchange="
                           const hidden = this.parentElement.previousElementSibling;
                           hidden.value = this.checked ? 1 : 0;
                           this.form.submit();
                         ">
                  <span></span>
                </label>

                <div class="ingredient-content">
                  <span class="ingredient-name"><?= htmlspecialchars($ing['name']) ?></span>
                  <span class="ingredient-amount"><?= htmlspecialchars($ing['merged_amounts']) ?></span>
                </div>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <section class="shopping-section shopping-recipes-section">
      <div class="section-heading">
        <div>
          <h2>Обрані рецепти</h2>
        
        </div>
        <?php if (!empty($recipes)): ?>
          <span class="section-counter"><?= $totalRecipes ?> рецепт(ів)</span>
        <?php endif; ?>
      </div>

      <?php if (empty($recipes)): ?>
        <div class="shopping-empty-state compact-empty-state">
          <h3>Ще немає вподобаних рецептів</h3>
          <p>Збережи кілька рецептів, щоб одразу зібрати покупки.</p>
        </div>
      <?php else: ?>
        <div class="recipes-container shopping-recipes-grid">
          <?php foreach ($recipes as $r): ?>
            <?php
              $img = htmlspecialchars($r['image'] ?: 'placeholder.jpg');
              $title = htmlspecialchars($r['title']);
              $diff = trim((string)($r['difficulty'] ?? ''));
            ?>
            <div class="recipe-card shopping-card">
              <img src="assets/images/<?= $img ?>" alt="<?= $title ?>">

              <div class="info">
                <?php if ($diff !== ''): ?>
                  <span class="shopping-difficulty-badge"><?= htmlspecialchars(ucfirst($diff)) ?></span>
                <?php endif; ?>
                <h3><?= $title ?></h3>
              </div>

              <div class="card-actions">
                <button class="details-btn" onclick="location.href='recipe.php?id=<?= (int)$r['id'] ?>'">
                  Детальніше
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

  </div>

</main>

<footer>
  <div class="footer-container">
    <p>&copy; <?= date("Y") ?> FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<script src="scripts/profile-menu.js"></script>
</body>
</html>