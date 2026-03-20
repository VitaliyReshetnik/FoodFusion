<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$pdo->prepare("DELETE FROM history WHERE user_id = ? AND viewed_at < NOW() - INTERVAL 30 DAY")
    ->execute([$user_id]);

$stmt = $pdo->prepare("
    SELECT r.*, h.viewed_at
    FROM history h
    JOIN recipes r ON r.id = h.recipe_id
    WHERE h.user_id = ?
    ORDER BY h.viewed_at DESC
");
$stmt->execute([$user_id]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

$historyCount = count($history);
$latestViewed = !empty($history) ? date("d.m.Y H:i", strtotime($history[0]['viewed_at'])) : '—';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Історія переглядів | FoodFusion</title>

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
      <h1 class="saved-hero__title">Історія переглядів</h1>
      <p class="saved-hero__text">
        Тут зберігаються рецепти, які ви відкривали останнім часом.
      </p>
    </div>

    <div class="saved-hero__aside saved-hero__aside--double">
      <div class="saved-stat-card">
        <span class="saved-stat-card__label">Записів</span>
        <strong class="saved-stat-card__value"><?= $historyCount ?></strong>
        <span class="saved-stat-card__hint">за останні 30 днів</span>
      </div>

      <div class="saved-stat-card">
        <span class="saved-stat-card__label">Останній перегляд</span>
        <strong class="saved-stat-card__value saved-stat-card__value--small"><?= htmlspecialchars($latestViewed) ?></strong>
        <span class="saved-stat-card__hint">оновлюється автоматично</span>
      </div>
    </div>
  </section>

  <?php if (empty($history)): ?>
    <section class="saved-empty-state">
      <div class="saved-empty-state__icon">🕘</div>
      <h2>Історія ще порожня</h2>
      <p>Після відкриття рецептів вони автоматично з’являться тут.</p>
      <a class="saved-primary-btn" href="search.php">Перейти до рецептів</a>
    </section>
  <?php else: ?>
    <section class="saved-toolbar saved-toolbar--right">
      <a href="history_clear.php" class="saved-danger-btn" onclick="return confirm('Очистити всю історію переглядів?');">
        Очистити історію
      </a>
    </section>

    <section class="recipes-container saved-recipes-container">
      <?php foreach ($history as $r): ?>
        <?php
          $id = (int)$r['id'];
          $title = htmlspecialchars($r['title']);
          $img = !empty($r['image']) ? htmlspecialchars($r['image']) : '';
          $time = (int)($r['cook_time'] ?? 0);
          $diff = trim((string)($r['difficulty'] ?? ''));
          $diffText = $diff !== '' ? htmlspecialchars(ucfirst($diff)) : 'Без рівня';
          $viewedAt = date("d.m.Y H:i", strtotime($r['viewed_at']));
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
            <div class="saved-card-subline">Переглянуто: <?= htmlspecialchars($viewedAt) ?></div>
            <h3><?= $title ?></h3>
            <p>⏱ <?= $time ?> хв • <?= $diffText ?></p>
          </div>

          <div class="saved-inline-actions">
            <button class="details-btn saved-inline-btn"
                    onclick="event.stopPropagation(); location.href='recipe.php?id=<?= $id ?>'">
              Детальніше
            </button>

            <a class="saved-remove-link"
               href="history_remove.php?id=<?= $id ?>"
               onclick="event.stopPropagation(); return confirm('Видалити цей запис з історії?');">
              Видалити
            </a>
          </div>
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