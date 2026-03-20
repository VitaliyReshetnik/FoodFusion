<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';

// ===== Отримуємо категорії =====
$categories = $pdo->query("SELECT id, name, slug FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

// ===== AJAX запит (повертає тільки картки) =====
if (isset($_GET['ajax']) && $_GET['ajax'] === '1') {
    $search     = $_GET['q'] ?? '';
    $min_time   = $_GET['min_time'] ?? '';
    $max_time   = $_GET['max_time'] ?? '';
    $min_ing    = $_GET['min_ing'] ?? '';
    $max_ing    = $_GET['max_ing'] ?? '';
    $rating     = $_GET['rating'] ?? '';
    $is_vegan   = $_GET['is_vegan'] ?? '';

    $catFilter     = $_GET['category'] ?? [];
    $mealFilter    = $_GET['meal'] ?? [];
    $cuisineFilter = $_GET['cuisine'] ?? [];
    $diffFilter    = $_GET['difficulty'] ?? [];

    $sql = "SELECT DISTINCT 
                r.id, 
                r.title, 
                r.image, 
                r.cook_time, 
                r.difficulty, 
                r.is_vegan,
                r.description
            FROM recipes r
            LEFT JOIN recipe_categories rc ON r.id = rc.recipe_id
            LEFT JOIN categories c ON rc.category_id = c.id
            WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND r.title LIKE ?";
        $params[] = "%{$search}%";
    }

    if (!empty($catFilter)) {
        $sql .= " AND c.slug IN (" . str_repeat('?,', count($catFilter) - 1) . "?)";
        $params = array_merge($params, $catFilter);
    }

    if (!empty($mealFilter)) {
        $sql .= " AND r.meal_type IN (" . str_repeat('?,', count($mealFilter) - 1) . "?)";
        $params = array_merge($params, $mealFilter);
    }

    if (!empty($cuisineFilter)) {
        $sql .= " AND r.cuisine IN (" . str_repeat('?,', count($cuisineFilter) - 1) . "?)";
        $params = array_merge($params, $cuisineFilter);
    }

    if (!empty($diffFilter)) {
        $sql .= " AND r.difficulty IN (" . str_repeat('?,', count($diffFilter) - 1) . "?)";
        $params = array_merge($params, $diffFilter);
    }

    if ($min_time !== '' && $max_time !== '') {
        $sql .= " AND r.cook_time BETWEEN ? AND ?";
        $params[] = (int)$min_time;
        $params[] = (int)$max_time;
    }

    if ($min_ing !== '' && $max_ing !== '') {
        $sql .= " AND r.ingredients_count BETWEEN ? AND ?";
        $params[] = (int)$min_ing;
        $params[] = (int)$max_ing;
    }

    if ($is_vegan === 'yes') {
        $sql .= " AND r.is_vegan = 1";
    } elseif ($is_vegan === 'no') {
        $sql .= " AND r.is_vegan = 0";
    }

    $sql .= " ORDER BY r.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$recipes) {
        echo "
        <div class='search-empty-state'>
            <div class='search-empty-icon'>🔎</div>
            <h3>Нічого не знайдено</h3>
            <p>Спробуй змінити запит або послабити фільтри.</p>
        </div>";
        exit;
    }

    $ratingStmt = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE recipe_id = ?");
    $output = '';

    foreach ($recipes as $r) {
        $ratingStmt->execute([$r['id']]);
        $avg = $ratingStmt->fetchColumn();
        $avg = $avg ? (float)$avg : 0.0;
        $ratingVal = number_format($avg, 1);

        if ($rating !== '' && is_numeric($rating) && $avg < (float)$rating) {
            continue;
        }

        $img   = htmlspecialchars($r['image'] ?: '');
        $title = htmlspecialchars($r['title']);
        $time  = (int)$r['cook_time'];
        $diff  = ucfirst(htmlspecialchars($r['difficulty']));
        $id    = (int)$r['id'];

        $rawDesc = $r['description'] ?? '';
        $shortDesc = trim($rawDesc) !== ''
            ? htmlspecialchars(mb_strimwidth(strip_tags($rawDesc), 0, 70, "..."))
            : "Опис скоро з’явиться...";

        $output .= "
        <div class='recipe-card' onclick=\"location.href='recipe.php?id={$id}'\">
            <div class='image-wrapper'>
                " . (
                    $img
                        ? "<img src='assets/images/{$img}' alt='{$title}'>"
                        : "<div class='no-photo'>Фото<br>немає</div>"
                ) . "
            </div>
            <div class='info'>
                <h3>{$title}</h3>
                <p>⏱ {$time} хв • {$diff}</p>
                <p>⭐ {$ratingVal}</p>
                <p>{$shortDesc}</p>
            </div>
        </div>";
    }

    if ($output === '') {
        echo "
        <div class='search-empty-state'>
            <div class='search-empty-icon'>🧾</div>
            <h3>За цими фільтрами рецептів немає</h3>
            <p>Скинь частину фільтрів або зменш мінімальний рейтинг.</p>
        </div>";
        exit;
    }

    echo $output;
    exit;
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <title>Пошук рецептів | FoodFusion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <link rel="stylesheet" href="styles/nav.css">
  <link rel="stylesheet" href="styles/styles.css">
  <link rel="stylesheet" href="styles/footer.css">
  <link rel="stylesheet" href="styles/cards.css">

  <style>
    .image-wrapper {
      width: 100%;
      height: 200px;
      background: #f4f4f4;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }

    .image-wrapper img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    .no-photo {
      font-size: 16px;
      color: #888;
      text-align: center;
      line-height: 1.4;
    }

    .recipe-card {
      cursor: pointer;
    }

    body.popup-open {
      overflow: hidden;
    }
  </style>
</head>
<body>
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

<main>
  <section class="search-bar">
    <form id="searchForm">
      <input type="text" name="q" placeholder="Пошук рецептів...">
      <button type="button" id="filterBtn">⚙️ Фільтри</button>
      <button type="submit">🔍 Знайти</button>
    </form>
  </section>

  <div class="overlay"></div>

  <div class="filter-popup" id="filterPopup">
    <h2>Фільтри</h2>
    <div class="filter-columns">

      <div class="filter-col">
        <h3>Кухня</h3>
        <label><input form="searchForm" type="checkbox" name="cuisine[]" value="Українська"> Українська</label>
        <label><input form="searchForm" type="checkbox" name="cuisine[]" value="Італійська"> Італійська</label>
        <label><input form="searchForm" type="checkbox" name="cuisine[]" value="Азійська"> Азійська</label>
        <label><input form="searchForm" type="checkbox" name="cuisine[]" value="Американська"> Американська</label>
      </div>

      <div class="filter-col">
        <h3>Категорії</h3>
        <?php foreach ($categories as $cat): ?>
          <label>
            <input form="searchForm" type="checkbox" name="category[]" value="<?= htmlspecialchars($cat['slug']) ?>">
            <?= htmlspecialchars($cat['name']) ?>
          </label>
        <?php endforeach; ?>

        <h3>Прийом їжі</h3>
        <label><input form="searchForm" type="checkbox" name="meal[]" value="breakfast"> Сніданок</label>
        <label><input form="searchForm" type="checkbox" name="meal[]" value="lunch"> Обід</label>
        <label><input form="searchForm" type="checkbox" name="meal[]" value="dinner"> Вечеря</label>
        <label><input form="searchForm" type="checkbox" name="meal[]" value="snack"> Перекус</label>
      </div>

      <div class="filter-col">
        <h3>Тип страви</h3>
        <label><input form="searchForm" type="radio" name="is_vegan" value="yes"> Веганське 🌱</label>
        <label><input form="searchForm" type="radio" name="is_vegan" value="no"> Не веганське 🍖</label>
        <label><input form="searchForm" type="radio" name="is_vegan" value=""> Неважливо</label>

        <h3>Складність</h3>
        <label><input form="searchForm" type="checkbox" name="difficulty[]" value="easy"> Легко</label>
        <label><input form="searchForm" type="checkbox" name="difficulty[]" value="medium"> Середньо</label>
        <label><input form="searchForm" type="checkbox" name="difficulty[]" value="hard"> Важко</label>
      </div>

      <div class="filter-col">
        <h3>⏱️ Час приготування (хв)</h3>
        <div class="range-value"><span id="timeMinVal">0</span> – <span id="timeMaxVal">120</span></div>
        <div class="range-slider" id="timeRange">
          <div class="slider-track"></div>
          <div class="slider-range" id="timeTrack"></div>
          <input form="searchForm" type="range" id="timeMin" name="min_time" min="0" max="120" value="0" step="5">
          <input form="searchForm" type="range" id="timeMax" name="max_time" min="0" max="120" value="120" step="5">
        </div>

        <h3>🥣 Кількість інгредієнтів</h3>
        <div class="range-value"><span id="ingMinVal">1</span> – <span id="ingMaxVal">20</span></div>
        <div class="range-slider" id="ingRange">
          <div class="slider-track"></div>
          <div class="slider-range" id="ingTrack"></div>
          <input form="searchForm" type="range" id="ingMin" name="min_ing" min="1" max="20" value="1" step="1">
          <input form="searchForm" type="range" id="ingMax" name="max_ing" min="1" max="20" value="20" step="1">
        </div>

        <h3>⭐ Мінімальний рейтинг</h3>
        <div class="stars">
          <input form="searchForm" type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
          <input form="searchForm" type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
          <input form="searchForm" type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
          <input form="searchForm" type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
          <input form="searchForm" type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
        </div>
      </div>
    </div>

    <div class="filter-actions">
      <button type="submit" form="searchForm">Застосувати</button>
      <button type="reset" id="resetBtn">Скинути</button>
      <button type="button" id="closeFilters">Закрити</button>
    </div>
  </div>

  <section id="recipes" class="recipes-container"></section>
</main>

<footer>
  <div class="footer-container">
    <p>© 2025 FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<script src="scripts/profile-menu.js"></script>
<script src="scripts/search.js"></script>

</body>
</html>