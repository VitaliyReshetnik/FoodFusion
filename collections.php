<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Отримуємо всі колекції
$stmt = $pdo->prepare("
    SELECT id, title
    FROM collections
    WHERE user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$user_id]);
$collections = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Колекції рецептів | FoodFusion</title>

  <link rel="stylesheet" href="styles/nav.css">
  <link rel="stylesheet" href="styles/footer.css">
  <link rel="stylesheet" href="styles/styles.css">
  <link rel="stylesheet" href="styles/cards.css">
  <link rel="stylesheet" href="styles/favorites.css"> <!-- легкі загальні стилі -->
  
  <style>
    .collections-header {
        text-align: center;
        margin-top: 40px;
    }
    .collections-title {
        font-size: 32px;
        margin-bottom: 10px;
    }
    .create-btn {
        margin-top: 10px;
        background: #ff7f50;
        color: white;
        border: none;
        padding: 10px 14px;
        border-radius: 10px;
        cursor: pointer;
    }
    .collections-grid {
        margin: 30px auto;
        max-width: 1100px;
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
        gap: 20px;
        padding: 0 20px;
    }
    .collection-card {
        background: white;
        padding: 20px;
        border-radius: 15px;
        box-shadow: 0 6px 20px rgba(0,0,0,0.07);
        cursor: pointer;
        position: relative;
        transition: 0.2s ease;
    }
    .collection-card:hover {
        transform: translateY(-3px);
    }
    .delete-btn {
        position: absolute;
        top: 8px;
        right: 8px;
        background: #ff4d4d;
        border: none;
        border-radius: 50%;
        width: 26px;
        height: 26px;
        color: white;
        cursor: pointer;
        font-size: 14px;
        line-height: 26px;
        text-align: center;
    }
  </style>

</head>

<body>

<!-- ===== Навігація (копія з favorites.php) ===== -->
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

    <!-- Заголовок -->
    <section class="collections-header">
        <h1 class="collections-title">📁 Мої колекції</h1>
        <button class="create-btn" onclick="openCreatePopup()">➕ Створити колекцію</button>

        <?php if (empty($collections)): ?>
            <p class="no-favorites">У вас ще немає колекцій 😊</p>
        <?php endif; ?>
    </section>

    <!-- Сітка колекцій -->
    <section class="collections-grid">

        <?php foreach ($collections as $c): ?>
            <div class="collection-card"
                 onclick="location.href='collection_view.php?id=<?= $c['id'] ?>'">

                <button class="delete-btn"
                        onclick="deleteCollection(event, <?= $c['id'] ?>)">✖</button>

                <h3><?= htmlspecialchars($c['title']) ?></h3>
                <p>Переглянути →</p>
            </div>
        <?php endforeach; ?>

    </section>

</main>

<!-- Popup створення -->
<div class="collection-overlay"></div>
<div class="collection-popup" id="createPopup">
    <h2>Нова колекція</h2>
    <input type="text" id="newCollectionName" placeholder="Назва колекції">
    <button class="create-btn" onclick="createCollection()" style="margin-top:10px;">Створити</button>
    <button onclick="closeCreatePopup()" style="margin-top:10px;">Закрити</button>
</div>

<!-- ===== Футер ===== -->
<footer>
  <div class="footer-container">
    <p>&copy; <?= date("Y") ?> FoodFusion. Усі права захищено.</p>
  </div>
</footer>


<script>
// ===== POPUP =====
function openCreatePopup() {
    document.querySelector('.collection-overlay').classList.add('active');
    document.getElementById('createPopup').classList.add('active');
}

function closeCreatePopup() {
    document.querySelector('.collection-overlay').classList.remove('active');
    document.getElementById('createPopup').classList.remove('active');
}

// ===== Створення =====
function createCollection() {
    const name = document.getElementById('newCollectionName').value.trim();
    if (!name) return alert("Введіть назву!");

    fetch("create_collection.php", {
        method: "POST",
        headers: {"Content-Type": "application/x-www-form-urlencoded"},
        body: "title=" + encodeURIComponent(name)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) location.reload();
        else alert(data.message);
    });
}

// ===== Видалення =====
function deleteCollection(e, id) {
    e.stopPropagation(); // щоб не відкривало колекцію

    if (!confirm("Видалити колекцію?")) return;

    fetch("delete_collection.php?id=" + id)
        .then(r => r.json())
        .then(data => {
            if (data.success) location.reload();
            else alert(data.message);
        });
}
</script>


<style>
.collection-overlay {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,0.5);
    display:none;
    z-index: 900;
}
.collection-overlay.active { display:block; }

.collection-popup {
    position: fixed;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    background:white;
    padding:20px;
    border-radius:15px;
    display:none;
    z-index:901;
    width:300px;
}
.collection-popup.active { display:block; }
</style>

</body>
</html>
