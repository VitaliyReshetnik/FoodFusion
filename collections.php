<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT c.id, c.title, c.created_at, COUNT(ci.recipe_id) AS recipes_count
    FROM collections c
    LEFT JOIN collection_items ci ON ci.collection_id = c.id
    WHERE c.user_id = ?
    GROUP BY c.id, c.title, c.created_at
    ORDER BY c.created_at DESC
");
$stmt->execute([$user_id]);
$collections = $stmt->fetchAll(PDO::FETCH_ASSOC);

$collectionsCount = count($collections);
$totalRecipesInCollections = 0;
foreach ($collections as $item) {
    $totalRecipesInCollections += (int)$item['recipes_count'];
}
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
      <h1 class="saved-hero__title">Колекції рецептів</h1>
      <p class="saved-hero__text">
        Зручно групуйте рецепти по темах і відкривайте потрібне швидше.
      </p>
    </div>

    <div class="saved-hero__aside saved-hero__aside--double">
      <div class="saved-stat-card">
        <span class="saved-stat-card__label">Колекцій</span>
        <strong class="saved-stat-card__value"><?= $collectionsCount ?></strong>
        <span class="saved-stat-card__hint">створено</span>
      </div>

      <div class="saved-stat-card">
        <span class="saved-stat-card__label">Рецептів усередині</span>
        <strong class="saved-stat-card__value"><?= $totalRecipesInCollections ?></strong>
        <span class="saved-stat-card__hint">усього</span>
      </div>
    </div>
  </section>

  <section class="saved-toolbar saved-toolbar--between">
    <?php if (!empty($collections)): ?>
      <div class="saved-search-wrap">
        <input type="text" id="collectionSearch" class="saved-search-input" placeholder="Пошук по колекціях...">
      </div>
    <?php else: ?>
      <div></div>
    <?php endif; ?>

    <button class="saved-primary-btn" type="button" onclick="openCreatePopup()">
      Створити колекцію
    </button>
  </section>

  <?php if (empty($collections)): ?>
    <section class="saved-empty-state">
      <div class="saved-empty-state__icon">📁</div>
      <h2>Колекцій ще немає</h2>
      <p>Створіть першу колекцію, щоб групувати рецепти так, як вам зручно.</p>
      <button class="saved-primary-btn" type="button" onclick="openCreatePopup()">Створити колекцію</button>
    </section>
  <?php else: ?>
    <section class="collections-grid" id="collectionsGrid">
      <?php foreach ($collections as $c): ?>
        <?php
          $title = htmlspecialchars($c['title']);
          $titleLower = htmlspecialchars(mb_strtolower($c['title'], 'UTF-8'));
          $recipesCount = (int)$c['recipes_count'];
          $createdAt = !empty($c['created_at']) ? date('d.m.Y', strtotime($c['created_at'])) : '—';
        ?>
        <article class="collection-card" data-title="<?= $titleLower ?>" onclick="location.href='collection_view.php?id=<?= (int)$c['id'] ?>'">
          <button class="collection-delete-btn"
                  type="button"
                  aria-label="Видалити колекцію"
                  onclick="deleteCollection(event, <?= (int)$c['id'] ?>)">×</button>

          <div class="collection-card__icon">📁</div>
          <h3 class="collection-card__title"><?= $title ?></h3>

          <div class="collection-card__meta">
            <span class="saved-chip"><?= $recipesCount ?> рецепт<?= ($recipesCount === 1) ? '' : (($recipesCount >= 2 && $recipesCount <= 4) ? 'и' : 'ів') ?></span>
            <span class="saved-chip">створено <?= htmlspecialchars($createdAt) ?></span>
          </div>

          <div class="collection-card__footer">
            <span>Відкрити колекцію</span>
            <span>→</span>
          </div>
        </article>
      <?php endforeach; ?>
    </section>

    <p class="saved-no-results" id="collectionsNoResults" hidden>Нічого не знайдено.</p>
  <?php endif; ?>
</main>

<div class="collection-overlay" id="collectionOverlay" onclick="closeCreatePopup()"></div>

<div class="collection-popup" id="createPopup" role="dialog" aria-modal="true" aria-labelledby="createCollectionTitle">
  <button class="collection-popup__close" type="button" aria-label="Закрити" onclick="closeCreatePopup()">×</button>
  <h2 id="createCollectionTitle">Нова колекція</h2>
  <p>Введіть коротку назву для нової колекції.</p>

  <input type="text" id="newCollectionName" placeholder="Наприклад: Швидкі вечері" maxlength="100">

  <div class="collection-popup__actions">
    <button class="saved-primary-btn" type="button" onclick="createCollection()">Створити</button>
    <button class="saved-secondary-btn" type="button" onclick="closeCreatePopup()">Скасувати</button>
  </div>
</div>

<footer>
  <div class="footer-container">
    <p>&copy; <?= date("Y") ?> FoodFusion. Усі права захищено.</p>
  </div>
</footer>

<script>
function openCreatePopup() {
    document.getElementById('collectionOverlay').classList.add('active');
    document.getElementById('createPopup').classList.add('active');
    const input = document.getElementById('newCollectionName');
    setTimeout(() => input.focus(), 60);
}

function closeCreatePopup() {
    document.getElementById('collectionOverlay').classList.remove('active');
    document.getElementById('createPopup').classList.remove('active');
}

function createCollection() {
    const input = document.getElementById('newCollectionName');
    const name = input.value.trim();

    if (!name) {
        alert('Введіть назву колекції.');
        input.focus();
        return;
    }

    fetch('create_collection.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'title=' + encodeURIComponent(name)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Не вдалося створити колекцію.');
        }
    })
    .catch(() => alert('Не вдалося створити колекцію.'));
}

function deleteCollection(e, id) {
    e.stopPropagation();

    if (!confirm('Видалити колекцію?')) return;

    fetch('delete_collection.php?id=' + id)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Не вдалося видалити колекцію.');
            }
        })
        .catch(() => alert('Не вдалося видалити колекцію.'));
}

const collectionSearch = document.getElementById('collectionSearch');
const collectionCards = document.querySelectorAll('.collection-card');
const noResults = document.getElementById('collectionsNoResults');

if (collectionSearch) {
    collectionSearch.addEventListener('input', function () {
        const value = this.value.trim().toLowerCase();
        let visibleCount = 0;

        collectionCards.forEach(card => {
            const title = card.dataset.title || '';
            const visible = title.includes(value);
            card.style.display = visible ? '' : 'none';
            if (visible) visibleCount++;
        });

        if (noResults) {
            noResults.hidden = visibleCount !== 0;
        }
    });
}

document.getElementById('newCollectionName')?.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') createCollection();
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeCreatePopup();
});
</script>
<script src="scripts/profile-menu.js"></script>
</body>
</html>