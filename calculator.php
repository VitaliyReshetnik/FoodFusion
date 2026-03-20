<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

$favorites = [];
$isLoggedIn = isset($_SESSION['user_id']);
$navAvatar = !empty($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : 'assets/images/avatar.png';

if ($isLoggedIn) {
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
}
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

<main class="calculator-page">
  <section class="calculator-hero">
    <div class="calculator-hero__badge">FoodFusion</div>
    <h1 class="calculator-title">Калькулятор калорій</h1>
    <p class="calculator-subtitle">
      Додавай продукти, рахуй калорії та БЖВ, а також швидко переносити інгредієнти з улюблених рецептів
    </p>
  </section>

  <section class="calculator-shell">
    <div class="calculator-card">
      <div class="calculator-card__top">
        <div>
          <div class="calculator-eyebrow">Ручний розрахунок</div>
          <h2>Додати продукт</h2>
        </div>
        <div class="calculator-tip">Пошук працює по базі інгредієнтів</div>
      </div>

      <div class="calculator-form-grid">
        <div class="field-group field-group--wide search-block">
          <label for="searchInput">Пошук продукту</label>
          <input type="text" id="searchInput" placeholder="Наприклад: курка, рис, молоко...">
          <div id="searchResults"></div>
        </div>

        <div class="field-group">
          <label for="amountInput">Кількість</label>
          <div class="amount-wrapper">
            <input type="number" id="amountInput" placeholder="100" min="0.1" step="0.1">
            <span id="unitLabel">од.</span>
          </div>
        </div>

        <div class="field-group field-group--button">
          <label class="fake-label">Дія</label>
          <button id="addProductBtn" type="button">Додати</button>
        </div>
      </div>

      <div class="table-panel">
        <div class="table-panel__head">
          <h3>Список продуктів</h3>
          <span>Калорії рахуються автоматично</span>
        </div>

        <div class="table-wrap">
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
            <tbody id="productTable">
              <tr class="empty-row">
                <td colspan="7">
                  <div class="table-empty-state">
                    <div class="table-empty-state__icon">🍽️</div>
                    <div class="table-empty-state__title">Поки що нічого не додано</div>
                    <div class="table-empty-state__text">Вибери продукт у пошуку, введи кількість і натисни «Додати»</div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="total-box" id="totalsBox">
        Всього: 0.0 ккал • Б: 0.0 г • Ж: 0.0 г • В: 0.0 г
      </div>
    </div>

    <div class="favorites-card">
      <div class="favorites-card__head">
        <div>
          <div class="calculator-eyebrow">Швидке додавання</div>
          <h2>Рецепти з вподобаних</h2>
        </div>
      </div>

      <?php if (!$isLoggedIn): ?>
        <div class="favorites-empty">
          <div class="favorites-empty__icon">🔐</div>
          <div class="favorites-empty__title">Увійдіть, щоб бачити вподобані рецепти</div>
          <p>Після входу ти зможеш швидко додавати інгредієнти з улюблених рецептів прямо в калькулятор.</p>

          <div class="favorites-empty__actions">
            <a href="login.php" class="calc-action-btn primary">Увійти</a>
            <a href="register.php" class="calc-action-btn secondary">Реєстрація</a>
          </div>
        </div>
      <?php elseif (empty($favorites)): ?>
        <div class="favorites-empty">
          <div class="favorites-empty__icon">💛</div>
          <div class="favorites-empty__title">У тебе поки немає вподобаних рецептів</div>
          <p>Додай рецепти у вподобані, і вони з’являться тут для швидкого переносу в калькулятор.</p>
        </div>
      <?php else: ?>
        <div class="recipes-container">
          <?php foreach ($favorites as $r): ?>
            <?php
              $img = htmlspecialchars(!empty($r['image']) ? $r['image'] : 'placeholder.jpg');
              $title = htmlspecialchars($r['title']);
            ?>
            <div class="recipe-card shopping-card">
              <img src="assets/images/<?= $img ?>" alt="<?= $title ?>">

              <div class="info">
                <h3><?= $title ?></h3>
              </div>

              <div class="card-actions">
                <button class="details-btn recipe-add-btn" data-recipe-id="<?= (int)$r['id'] ?>" type="button">
                  Додати в калькулятор
                </button>
                <button class="details-btn recipe-remove-btn" data-recipe-id="<?= (int)$r['id'] ?>" type="button" style="display:none;">
                  Прибрати з калькулятора
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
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