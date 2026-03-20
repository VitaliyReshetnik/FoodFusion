<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Колекцію не знайдено");
}

$collection_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user_id'];

$stmt = $pdo->prepare("
    SELECT id, title, created_at
    FROM collections
    WHERE id = ? AND user_id = ?
    LIMIT 1
");
$stmt->execute([$collection_id, $user_id]);
$collection = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$collection) {
    die("Колекції не існує або вона не ваша");
}

$stmt = $pdo->prepare("
    SELECT 
        r.id,
        r.title,
        r.image,
        r.cook_time,
        r.difficulty,
        r.description,
        r.is_vegan,
        ci.added_at
    FROM collection_items ci
    JOIN recipes r ON r.id = ci.recipe_id
    WHERE ci.collection_id = ?
    ORDER BY ci.added_at DESC
");
$stmt->execute([$collection_id]);
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$recipesCount = count($recipes);
$createdAt = !empty($collection['created_at']) ? date('d.m.Y', strtotime($collection['created_at'])) : '—';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($collection['title']) ?> | FoodFusion</title>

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
            <span class="saved-hero__eyebrow">Колекція</span>
            <h1 class="saved-hero__title"><?= htmlspecialchars($collection['title']) ?></h1>
            <p class="saved-hero__text">
                Усі рецепти цієї колекції зібрані в одному місці для швидкого доступу.
            </p>
        </div>

        <div class="saved-hero__aside saved-hero__aside--double">
            <div class="saved-stat-card">
                <span class="saved-stat-card__label">Рецептів у колекції</span>
                <strong class="saved-stat-card__value"><?= $recipesCount ?></strong>
                <span class="saved-stat-card__hint">доступно зараз</span>
            </div>

            <div class="saved-stat-card">
                <span class="saved-stat-card__label">Створено</span>
                <strong class="saved-stat-card__value saved-stat-card__value--small"><?= htmlspecialchars($createdAt) ?></strong>
                <span class="saved-stat-card__hint">дата колекції</span>
            </div>
        </div>
    </section>

    <section class="saved-toolbar saved-toolbar--between">
        <a class="saved-secondary-btn" href="collections.php">← Назад до колекцій</a>
        <button class="saved-primary-btn" type="button" onclick="goToAdd()">Додати рецепт</button>
    </section>

    <?php if (empty($recipes)): ?>
        <section class="saved-empty-state">
            <div class="saved-empty-state__icon">📂</div>
            <h2>У цій колекції ще немає рецептів</h2>
            <p>Додайте сюди перший рецепт, щоб колекція стала корисною.</p>
            <button class="saved-primary-btn" type="button" onclick="goToAdd()">Додати рецепт</button>
        </section>
    <?php else: ?>
        <section class="recipes-container saved-recipes-container">
            <?php foreach ($recipes as $r): ?>
                <?php
                    $id = (int)$r['id'];
                    $title = htmlspecialchars($r['title']);
                    $img = !empty($r['image']) ? htmlspecialchars($r['image']) : '';
                    $time = (int)($r['cook_time'] ?? 0);
                    $diff = trim((string)($r['difficulty'] ?? ''));
                    $diffText = $diff !== '' ? htmlspecialchars(ucfirst($diff)) : 'Без рівня';
                    $shortDesc = !empty($r['description'])
                        ? htmlspecialchars(mb_strimwidth(strip_tags($r['description']), 0, 90, '...'))
                        : 'Рецепт із цієї колекції.';
                    $typeText = !empty($r['is_vegan']) ? 'Веганське' : 'Не веганське';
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
                        <p>⏱ <?= $time ?> хв • <?= $diffText ?> • <?= $typeText ?></p>
                        <p><?= $shortDesc ?></p>
                    </div>

                    <div class="saved-inline-actions">
                        <button
                            class="details-btn saved-inline-btn"
                            onclick="event.stopPropagation(); location.href='recipe.php?id=<?= $id ?>'">
                            Відкрити
                        </button>

                        <button
                            class="saved-remove-link saved-remove-link--button"
                            type="button"
                            onclick="event.stopPropagation(); removeRecipe(<?= $id ?>)">
                            Видалити
                        </button>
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

<script>
function goToAdd() {
    location.href = "search.php?add_to_collection=<?= $collection_id ?>";
}

function removeRecipe(recipeId) {
    if (!confirm("Видалити рецепт з колекції?")) return;

    fetch("remove_from_collection.php?collection_id=<?= $collection_id ?>&recipe_id=" + recipeId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || "Не вдалося видалити рецепт.");
            }
        })
        .catch(() => {
            alert("Не вдалося видалити рецепт.");
        });
}
</script>
<script src="scripts/profile-menu.js"></script>
</body>
</html>