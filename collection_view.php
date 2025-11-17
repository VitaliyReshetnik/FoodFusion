<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Колекцію не знайдено");
}

$collection_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Перевірка доступу
$stmt = $pdo->prepare("SELECT title FROM collections WHERE id = ? AND user_id = ?");
$stmt->execute([$collection_id, $user_id]);
$collection = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$collection) {
    die("Колекції не існує або він не ваш");
}

// Отримуємо рецепти з колекції
$sql = "
    SELECT r.id, r.title, r.image, r.cook_time, r.difficulty, r.is_vegan
    FROM collection_items ci
    JOIN recipes r ON r.id = ci.recipe_id
    WHERE ci.collection_id = ?
    ORDER BY ci.added_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$collection_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($collection['title']) ?> | Колекція</title>

  <link rel="stylesheet" href="styles/nav.css">
  <link rel="stylesheet" href="styles/footer.css">
  <link rel="stylesheet" href="styles/styles.css">
  <link rel="stylesheet" href="styles/cards.css">
  <link rel="stylesheet" href="styles/favorites.css">

  <style>
    .collection-header {
      margin-top: 40px;
      text-align: center;
    }
    .collection-header h1 {
      font-size: 32px;
    }
    .add-btn {
        background: #ff7f50;
        color: white;
        border: none;
        padding: 10px 14px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 15px;
        margin-top: 10px;
    }
    .remove-btn {
        background: #ff4d4d;
        border: none;
        padding: 6px 10px;
        border-radius: 8px;
        color: white;
        cursor: pointer;
        font-size: 13px;
        margin-top: 10px;
    }
  </style>
</head>

<body>

<!-- ===== Навігація ===== -->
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

<main>

  <section class="collection-header">
    <h1>📁 <?= htmlspecialchars($collection['title']) ?></h1>
    <button class="add-btn" onclick="goToAdd()">➕ Додати рецепт</button>
  </section>

  <section class="recipes-container">

    <?php if (!$recipes): ?>
        <p class="no-favorites">У колекції поки немає рецептів 😔</p>
    <?php endif; ?>

    <?php foreach ($recipes as $r): ?>
        <?php
            $img = htmlspecialchars($r['image'] ?: 'placeholder.jpg');
            $title = htmlspecialchars($r['title']);
            $time = (int)$r['cook_time'];
            $diff = ucfirst($r['difficulty']);
            $badge = $r['is_vegan']
                ? "<span style='color:#27ae60;'>🌱 Веганське</span>"
                : "<span style='color:#e67e22;'>🍖 Не веганське</span>";
        ?>

        <div class="recipe-card">
            <img src="assets/images/<?= $img ?>" alt="<?= $title ?>">

            <div class="info">
              <h3><?= $title ?></h3>
              <p>⏱ <?= $time ?> хв | <?= $diff ?></p>
              <p><?= $badge ?></p>
            </div>

            <button class="details-btn"
                onclick="location.href='recipe.php?id=<?= $r['id'] ?>'">
                Детальніше
            </button>

            <button class="remove-btn"
                onclick="removeRecipe(<?= $r['id'] ?>)">
                Видалити
            </button>
        </div>

    <?php endforeach; ?>

  </section>

</main>

<!-- ===== Футер ===== -->
<footer>
  <div class="footer-container">
    <p>&copy; <?= date("Y") ?> FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<script>
// ===== Перехід на search з параметром =====
function goToAdd() {
    location.href = "search.php?add_to_collection=<?= $collection_id ?>";
}

// ===== Видалення рецепта =====
function removeRecipe(recipeId) {
    if (!confirm("Видалити рецепт з колекції?")) return;

    fetch("remove_from_collection.php?collection_id=<?= $collection_id ?>&recipe_id=" + recipeId)
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else alert(data.message);
        });
}
</script>

</body>
</html>
