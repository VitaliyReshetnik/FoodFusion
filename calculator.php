<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

// Вподобані рецепти
$sqlFav = "
    SELECT r.*
    FROM favorites f
    JOIN recipes r ON r.id = f.recipe_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
";
$stmt = $pdo->prepare($sqlFav);
$stmt->execute([$_SESSION['user_id']]);
$favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Калькулятор калорій | FoodFusion</title>

  <link rel="stylesheet" href="styles/nav.css">
  <link rel="stylesheet" href="styles/footer.css">
  <link rel="stylesheet" href="styles/styles.css">
  <link rel="stylesheet" href="styles/cards.css">
  <link rel="stylesheet" href="styles/calculator.css">
</head>

<body>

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

<main class="calculator-main">

  <section class="page-header">
    <h1>🧮 Калькулятор калорій</h1>
    <p>Обирай продукти, вводь кількість — дивись калорії та БЖВ</p>
  </section>

  <!-- КАЛЬКУЛЯТОР -->
  <section class="calculator-box">

    <div class="search-block">
      <input type="text" id="searchInput" placeholder="Введіть продукт...">
      <div id="searchResults"></div>
    </div>

    <div class="calc-row">
      <div class="amount-wrapper">
        <input type="number" id="amountInput" placeholder="Кількість" min="0.1" step="0.1">
        <span id="unitLabel">од.</span>
      </div>
      <button id="addProductBtn">Додати</button>
    </div>

    <table class="calc-table">
      <thead>
        <tr>
          <th>Продукт</th>
          <th>Кількість</th>
          <th>Ккал</th>
          <th>Б, г</th>
          <th>Ж, г</th>
          <th>В, г</th>
          <th></th>
        </tr>
      </thead>
      <tbody id="productTable"></tbody>
    </table>

    <div class="total-box" id="totalsBox">
      Всього: 0 ккал • Б: 0 г • Ж: 0 г • В: 0 г
    </div>

  </section>

  <!-- РЕЦЕПТИ З ВПОДОБАНИХ -->
  <section class="recipes-section">
    <h2>Рецепти з вподобаних</h2>

    <?php if (empty($favorites)): ?>
      <p class="no-favorites">У тебе немає вподобаних рецептів.</p>
    <?php else: ?>
      <div class="recipes-container">
        <?php foreach ($favorites as $r): ?>
          <?php
            $img = htmlspecialchars($r['image'] ?: 'placeholder.jpg');
            $title = htmlspecialchars($r['title']);
          ?>
          <div class="recipe-card shopping-card">
            <img src="assets/images/<?= $img ?>" alt="<?= $title ?>">

            <div class="info">
              <h3><?= $title ?></h3>
            </div>

            <div class="card-actions">
              
              <button class="details-btn recipe-add-btn"
                data-recipe-id="<?= $r['id'] ?>">
                Додати в калькулятор
              </button>
              <button class="details-btn recipe-remove-btn"
                data-recipe-id="<?= $r['id'] ?>"
                style="display:none;">
                Прибрати з калькулятора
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

<script src="scripts/calculator.js"></script>
</body>
</html>
