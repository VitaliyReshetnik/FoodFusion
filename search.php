<?php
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

    // ⚠️ Прибираємо r.rating — беремо тільки базові поля
    $sql = "SELECT DISTINCT r.id, r.title, r.image, r.cook_time, r.difficulty, r.is_vegan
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
        echo "<p style='grid-column:1/-1;text-align:center;'>Нічого не знайдено 🥺</p>";
        exit;
    }

    // 🔥 Готуємо один statement для рейтингу, щоб не створювати в кожній ітерації
    $ratingStmt = $pdo->prepare("SELECT AVG(rating) FROM reviews WHERE recipe_id = ?");

    foreach ($recipes as $r) {
        // 👉 Дістаємо середній рейтинг з reviews
        $ratingStmt->execute([$r['id']]);
        $avg = $ratingStmt->fetchColumn();
        $avg = $avg ? (float)$avg : 0.0;
        $ratingVal = number_format($avg, 1);

        // 👉 Фільтр по мінімальному рейтингу (якщо вибрано у фільтрах)
        if ($rating !== '' && is_numeric($rating) && $avg < (float)$rating) {
            continue;
        }

        $img = htmlspecialchars($r['image'] ?: 'placeholder.jpg');
        $title = htmlspecialchars($r['title']);
        $time = (int)$r['cook_time'];
        $diff = ucfirst($r['difficulty']);
        $badge = $r['is_vegan']
            ? "<span style='color:#27ae60;'>🌱 Веганське</span>"
            : "<span style='color:#e67e22;'>🍖 Не веганське</span>";

        $id = (int)$r['id'];

        echo "<div class='recipe-card'>
                <img src='assets/images/{$img}' alt='{$title}'>
                <div class='info'>
                  <h3>{$title}</h3>
                  <p>⏱ {$time} хв | {$diff}</p>
                  <p>⭐ {$ratingVal} / 5</p>
                  <p>{$badge}</p>
                </div>
                <div class='card-actions'>
                  <button class='details-btn' onclick=\"location.href='recipe.php?id={$id}'\">Детальніше</button>
                  <button type='button' class='collection-btn' onclick='openCollectionPopup({$id})'>➕ У колекцію</button>
                </div>
              </div>";
    }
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
    /* Мінімальні стилі для popup колекцій, окремо від існуючих */
    .collection-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.5);
      display: none;
      z-index: 900;
    }
    .collection-overlay.active {
      display: block;
    }
    .collection-popup {
      position: fixed;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      width: 320px;
      max-width: 90%;
      background: #fff;
      padding: 20px;
      border-radius: 15px;
      box-shadow: 0 8px 25px rgba(0,0,0,0.2);
      display: none;
      z-index: 901;
    }
    .collection-popup.active {
      display: block;
    }
    .collection-btn {
      margin-left: 8px;
      background: #f5f5f5;
      border: none;
      padding: 8px 12px;
      border-radius: 8px;
      cursor: pointer;
      font-size: 0.9rem;
      transition: background 0.2s ease, transform 0.1s ease;
    }
    .collection-btn:hover {
      background: #e6e6e6;
      transform: translateY(-1px);
    }
    .card-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 8px;
      margin-top: 10px;
    }
    #collectionList div.collection-item {
      padding: 8px;
      border-radius: 6px;
      cursor: pointer;
      margin-bottom: 4px;
      border: 1px solid #eee;
    }
    #collectionList div.collection-item:hover {
      background: #fafafa;
    }
    .add-collection-form {
      margin-top: 10px;
      display: flex;
      gap: 6px;
    }
    .add-collection-form input {
      flex: 1;
      padding: 6px 8px;
      border-radius: 6px;
      border: 1px solid #ddd;
    }
    .add-collection-form button {
      padding: 6px 10px;
      border-radius: 6px;
      border: none;
      background: #ff7f50;
      color: #fff;
      cursor: pointer;
    }
  </style>
</head>
<body>

<!-- ===== Навігація ===== -->
<header>
  <div class="nav-container">
    <!-- Лого -->
    <div class="logo">
      <a href="index.php">
        <img src="assets/images/FoodFusion.png" alt="FoodFusion Logo">
      </a>
    </div>

    <!-- Меню -->
    <nav>
      <ul>
        <li><a href="search.php">Пошук рецептів</a></li>
        <li><a href="calculator.php">Калькулятор калорій</a></li>
        <li><a href="shopping_list.php">Список покупок</a></li>

        <?php if (isset($_SESSION['user_id'])): ?>
          <!-- Профіль -->
          <li class="profile-menu">
            <button type="button" class="profile-btn">
              <img src="assets/images/avatar.png" alt="Profile" />
              <span><?= htmlspecialchars($_SESSION['user_name']) ?: 'Профіль' ?></span>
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
          <!-- Якщо користувач не увійшов -->
          <li><a href="login.php" class="login-btn">Увійти</a></li>
          <li><a href="register.php" class="register-btn">Реєстрація</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </div>
</header>

<!-- ===== Popup для колекцій (окремо від фільтрів) ===== -->
<div class="collection-overlay"></div>

<div class="collection-popup" id="collectionPopup">
  <h2>Додати до колекції</h2>

  <div id="collectionList">
    <!-- Сюди прилетить список колекцій з get_collections.php -->
    Завантаження...
  </div>

  <div class="add-collection-form">
    <input type="text" id="newCollectionName" placeholder="Нова колекція">
    <button type="button" onclick="createCollection()">Створити</button>
  </div>

  <button type="button" class="close-collection" onclick="closeCollectionPopup()" style="margin-top:10px;">
    Закрити
  </button>
</div>

<!-- ===== Основний контент ===== -->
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

<!-- ===== Футер ===== -->
<footer>
  <div class="footer-container">
    <p>© 2025 FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<!-- ===== JS ===== -->
<script src="scripts/profile-menu.js"></script>
<script src="scripts/search.js"></script>

<script>
let selectedRecipeId = null;

function openCollectionPopup(recipeId) {
  selectedRecipeId = recipeId;

  const overlay = document.querySelector('.collection-overlay');
  const popup = document.getElementById('collectionPopup');
  if (!overlay || !popup) return;

  overlay.classList.add('active');
  popup.classList.add('active');

  // завантажуємо список колекцій
  fetch('get_collections.php')
    .then(res => res.text())
    .then(html => {
      const list = document.getElementById('collectionList');
      if (list) list.innerHTML = html;
    })
    .catch(err => console.error(err));
}

function closeCollectionPopup() {
  const overlay = document.querySelector('.collection-overlay');
  const popup = document.getElementById('collectionPopup');
  if (overlay) overlay.classList.remove('active');
  if (popup) popup.classList.remove('active');
}

// цю функцію будемо викликати з get_collections.php на onclick
function chooseCollection(collectionId) {
  if (!selectedRecipeId) return;

  fetch(`add_to_collection.php?collection_id=${collectionId}&recipe_id=${selectedRecipeId}`)
    .then(res => res.json().catch(() => ({})))
    .then(data => {
      // можна зробити нормальне повідомлення пізніше
      alert(data?.message || 'Додано до колекції');
      closeCollectionPopup();
    })
    .catch(err => console.error(err));
}

function createCollection() {
  const input = document.getElementById('newCollectionName');
  if (!input) return;
  const title = input.value.trim();
  if (!title) {
    alert('Введіть назву колекції');
    return;
  }

  fetch('create_collection.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
    body: 'title=' + encodeURIComponent(title)
  })
    .then(res => res.json().catch(() => ({})))
    .then(data => {
      if (data?.success) {
        input.value = '';
        // перевідкриваємо popup щоб оновити список
        openCollectionPopup(selectedRecipeId);
      } else {
        alert(data?.message || 'Помилка створення колекції');
      }
    })
    .catch(err => console.error(err));
}
</script>

</body>
</html>
