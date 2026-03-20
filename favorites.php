<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT r.*
    FROM favorites f
    JOIN recipes r ON r.id = f.recipe_id
    WHERE f.user_id = ?
    ORDER BY f.created_at DESC
");
$stmt->execute([$user_id]);
$favorites = $stmt->fetchAll(PDO::FETCH_ASSOC);
$favoritesCount = count($favorites);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Вподобані рецепти | FoodFusion</title>

  <link rel="stylesheet" href="styles/nav.css">
  <link rel="stylesheet" href="styles/footer.css">
  <link rel="stylesheet" href="styles/styles.css">
  <link rel="stylesheet" href="styles/cards.css">
  <link rel="stylesheet" href="styles/favorites.css">
</head>

<body>
<?php
$isLoggedIn = isset($_SESSION['user_id']);
$navAvatar = !empty($_SESSION['user_avatar']) ? $_SESSION['user_avatar'] : 'assets/images/avatar.png';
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
        <li><a href="calculator.php">Калькулятор калорій</a></li>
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

<main class="saved-page">
  <section class="saved-hero">
    <div class="saved-hero__content">
      <span class="saved-hero__eyebrow">FoodFusion</span>
      <h1 class="saved-hero__title">Вподобані рецепти</h1>
      <p class="saved-hero__text">
        Тут зібрані рецепти, які ви зберегли для швидкого повернення.
      </p>
    </div>

    <div class="saved-hero__aside">
      <div class="saved-stat-card">
        <span class="saved-stat-card__label">Усього збережено</span>
        <strong class="saved-stat-card__value"><?= $favoritesCount ?></strong>
        <span class="saved-stat-card__hint">рецептів</span>
      </div>

      <a class="saved-primary-btn" href="search.php">Перейти до пошуку</a>
    </div>
  </section>

  <?php if (empty($favorites)): ?>
    <section class="saved-empty-state">
      <div class="saved-empty-state__icon">♡</div>
      <h2>Поки що тут порожньо</h2>
      <p>Додавайте рецепти у вподобані, і вони з’являться тут.</p>
      <a class="saved-primary-btn" href="search.php">Знайти рецепти</a>
    </section>
  <?php else: ?>
    <section class="recipes-container saved-recipes-container">
      <?php foreach ($favorites as $r): ?>
        <?php
          $id = (int)$r['id'];
          $title = htmlspecialchars($r['title']);
          $img = !empty($r['image']) ? htmlspecialchars($r['image']) : '';
          $time = (int)($r['cook_time'] ?? 0);
          $diff = trim((string)($r['difficulty'] ?? ''));
          $diffText = $diff !== '' ? htmlspecialchars(ucfirst($diff)) : 'Без рівня';
          $shortDesc = !empty($r['description'])
              ? htmlspecialchars(mb_strimwidth(strip_tags($r['description']), 0, 90, '...'))
              : 'Збережений рецепт для швидкого доступу.';
        ?>
        <div class="recipe-card saved-page-card" onclick="location.href='recipe.php?id=<?= $id ?>'">
          <div class="image-wrapper">
            <?php if ($img): ?>
              <img src="assets/images/<?= $img ?>" alt="<?= $title ?>">
            <?php else: ?>
              <div class="no-photo">Фото<br>немає</div>
            <?php endif; ?>
          </div>

          <div class="info">
            <h3><?= $title ?></h3>
            <p>⏱ <?= $time ?> хв • <?= $diffText ?></p>
            <p><?= $shortDesc ?></p>
          </div>

          <button class="details-btn" onclick="event.stopPropagation(); location.href='recipe.php?id=<?= $id ?>'">
            Детальніше
          </button>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>

<footer>
  <div class="footer-container">
    <p>&copy; <?= date("Y") ?> FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<script src="scripts/profile-menu.js"></script>
</body>
</html>