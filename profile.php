<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function verifyCsrfToken(): void
{
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
        http_response_code(403);
        exit('Помилка безпеки. Оновіть сторінку та спробуйте ще раз.');
    }
}

function userColumnExists(PDO $pdo, string $column): bool
{
    static $columns = null;

    if ($columns === null) {
        $columns = [];
        try {
            $stmt = $pdo->query('SHOW COLUMNS FROM users');
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if (!empty($row['Field'])) {
                    $columns[$row['Field']] = true;
                }
            }
        } catch (Throwable $e) {
            return false;
        }
    }

    return isset($columns[$column]);
}

function ensureAvatarColumn(PDO $pdo): bool
{
    if (userColumnExists($pdo, 'avatar')) {
        return true;
    }

    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN avatar VARCHAR(255) NULL AFTER password");
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function fetchUser(PDO $pdo, int $userId): ?array
{
    $select = 'SELECT id, name, email, password';
    if (userColumnExists($pdo, 'avatar')) {
        $select .= ', avatar';
    }
    $select .= ' FROM users WHERE id = ? LIMIT 1';

    $stmt = $pdo->prepare($select);
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    return $user ?: null;
}

function getSafeCount(PDO $pdo, string $table, string $column = 'user_id', ?int $userId = null): int
{
    try {
        if ($userId === null) {
            return (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE {$column} = ?");
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

function isStrongPassword(string $password): bool
{
    if (strlen($password) < 8) {
        return false;
    }

    $hasLetter = preg_match('/[A-Za-zА-Яа-яІіЇїЄє]/u', $password);
    $hasDigit = preg_match('/\d/', $password);

    return $hasLetter && $hasDigit;
}

function ensureAvatarDirectory(string $dir): bool
{
    if (is_dir($dir)) {
        return true;
    }

    return mkdir($dir, 0777, true);
}

function createAvatarProtectionFiles(string $uploadDir): void
{
    $htaccessPath = $uploadDir . '/.htaccess';
    if (!file_exists($htaccessPath)) {
        @file_put_contents($htaccessPath, "php_flag engine off\nOptions -Indexes\n<FilesMatch \"\\.(php|php5|phtml|phar)$\">\nDeny from all\n</FilesMatch>");
    }

    $indexPath = $uploadDir . '/index.html';
    if (!file_exists($indexPath)) {
        @file_put_contents($indexPath, '');
    }
}

$userId = (int) $_SESSION['user_id'];
$avatarColumnAvailable = ensureAvatarColumn($pdo);
$user = fetchUser($pdo, $userId);

if (!$user) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$successMessages = [];
$errorMessages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrfToken();

    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name = trim($_POST['name'] ?? '');

        if ($name === '') {
            $errorMessages[] = 'Ім’я не може бути порожнім.';
        } elseif (mb_strlen($name) > 100) {
            $errorMessages[] = 'Ім’я занадто довге.';
        } else {
            $stmt = $pdo->prepare('UPDATE users SET name = ? WHERE id = ?');
            $stmt->execute([$name, $userId]);
            $successMessages[] = 'Ім’я успішно оновлено.';
        }
    }

    if ($action === 'update_email') {
        $email = trim($_POST['email'] ?? '');
        $passwordConfirm = $_POST['email_password'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessages[] = 'Введіть коректний email.';
        } elseif ($passwordConfirm === '') {
            $errorMessages[] = 'Для зміни email введіть поточний пароль.';
        } elseif (!password_verify($passwordConfirm, $user['password'])) {
            $errorMessages[] = 'Невірний поточний пароль.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
            $stmt->execute([$email, $userId]);

            if ($stmt->fetch()) {
                $errorMessages[] = 'Цей email уже використовується іншим акаунтом.';
            } else {
                $stmt = $pdo->prepare('UPDATE users SET email = ? WHERE id = ?');
                $stmt->execute([$email, $userId]);
                $successMessages[] = 'Email успішно оновлено.';
                session_regenerate_id(true);
            }
        }
    }

    if ($action === 'update_password') {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            $errorMessages[] = 'Для зміни пароля заповніть усі поля.';
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $errorMessages[] = 'Старий пароль вказано невірно.';
        } elseif (!isStrongPassword($newPassword)) {
            $errorMessages[] = 'Новий пароль має містити мінімум 8 символів, літери та цифри.';
        } elseif ($newPassword !== $confirmPassword) {
            $errorMessages[] = 'Нові паролі не співпадають.';
        } elseif (password_verify($newPassword, $user['password'])) {
            $errorMessages[] = 'Новий пароль має відрізнятися від старого.';
        } else {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $stmt->execute([$hash, $userId]);
            $successMessages[] = 'Пароль успішно змінено.';
            session_regenerate_id(true);
        }
    }

    if ($action === 'update_avatar') {
        if (!$avatarColumnAvailable) {
            $errorMessages[] = 'Не вдалося підготувати поле для аватара в базі даних.';
        } elseif (!isset($_FILES['avatar']) || ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errorMessages[] = 'Оберіть зображення для завантаження.';
        } else {
            $file = $_FILES['avatar'];
            $maxSize = 3 * 1024 * 1024;

            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                $errorMessages[] = 'Помилка під час завантаження файлу.';
            } elseif (($file['size'] ?? 0) > $maxSize) {
                $errorMessages[] = 'Файл занадто великий. Максимум 3 МБ.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $errorMessages[] = 'Некоректне завантаження файлу.';
            } else {
                $imageInfo = @getimagesize($file['tmp_name']);
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                    'image/gif'  => 'gif',
                ];

                if ($imageInfo === false) {
                    $errorMessages[] = 'Файл не є коректним зображенням.';
                } elseif (!isset($allowedTypes[$mime])) {
                    $errorMessages[] = 'Дозволені лише JPG, PNG, WEBP або GIF.';
                } else {
                    $uploadDir = __DIR__ . '/uploads/avatars';

                    if (!ensureAvatarDirectory($uploadDir)) {
                        $errorMessages[] = 'Не вдалося створити папку для аватарів.';
                    } else {
                        createAvatarProtectionFiles($uploadDir);

                        $fileName = 'avatar_' . $userId . '_' . bin2hex(random_bytes(8)) . '.' . $allowedTypes[$mime];
                        $absolutePath = $uploadDir . '/' . $fileName;
                        $relativePath = 'uploads/avatars/' . $fileName;

                        if (!move_uploaded_file($file['tmp_name'], $absolutePath)) {
                            $errorMessages[] = 'Не вдалося зберегти зображення.';
                        } else {
                            @chmod($absolutePath, 0644);

                            if (!empty($user['avatar'])) {
                                $oldAvatarPath = __DIR__ . '/' . ltrim($user['avatar'], '/');
                                if (
                                    str_starts_with($user['avatar'], 'uploads/avatars/') &&
                                    is_file($oldAvatarPath)
                                ) {
                                    @unlink($oldAvatarPath);
                                }
                            }

                            $stmt = $pdo->prepare('UPDATE users SET avatar = ? WHERE id = ?');
                            $stmt->execute([$relativePath, $userId]);
                            $successMessages[] = 'Аватар успішно оновлено.';
                            session_regenerate_id(true);
                        }
                    }
                }
            }
        }
    }

    if ($action === 'remove_avatar') {
        if (!$avatarColumnAvailable) {
            $errorMessages[] = 'Поле аватара недоступне в базі даних.';
        } else {
            if (!empty($user['avatar'])) {
                $oldAvatarPath = __DIR__ . '/' . ltrim($user['avatar'], '/');
                if (
                    str_starts_with($user['avatar'], 'uploads/avatars/') &&
                    is_file($oldAvatarPath)
                ) {
                    @unlink($oldAvatarPath);
                }
            }

            $stmt = $pdo->prepare('UPDATE users SET avatar = NULL WHERE id = ?');
            $stmt->execute([$userId]);
            $successMessages[] = 'Аватар видалено.';
            session_regenerate_id(true);
        }
    }

    $user = fetchUser($pdo, $userId);
}

$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_avatar'] = !empty($user['avatar']) ? $user['avatar'] : 'assets/images/avatar.png';

$avatarPath = !empty($user['avatar']) ? $user['avatar'] : 'assets/images/avatar.png';

$stats = [
    'favorites'   => getSafeCount($pdo, 'favorites', 'user_id', $userId),
    'collections' => getSafeCount($pdo, 'collections', 'user_id', $userId),
    'history'     => getSafeCount($pdo, 'history', 'user_id', $userId),
    'reviews'     => getSafeCount($pdo, 'reviews', 'user_id', $userId),
];
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мій профіль — FoodFusion</title>
    <link rel="stylesheet" href="styles/nav.css">
    <link rel="stylesheet" href="styles/footer.css">
    <link rel="stylesheet" href="styles/styles.css">
    <link rel="stylesheet" href="styles/profile.css">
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
                <li><a href="calculator.php">Калькулятор калорій</a></li>
                <li><a href="shopping_list.php">Список покупок</a></li>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="profile-menu">
                        <button type="button" class="profile-btn">
                            <img src="<?= h($avatarPath) ?>" alt="Profile">
                            <span><?= h($user['name'] ?: 'Профіль') ?></span>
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

<main class="profile-page">
    <section class="profile-shell">
        <div class="profile-hero card">
            <div class="profile-hero__left">
                <div class="profile-avatar-wrap">
                    <img class="profile-avatar-img" src="<?= h($avatarPath) ?>" alt="Аватар користувача">
                </div>

                <div class="profile-hero__text">
                    <span class="profile-badge">FoodFusion account</span>
                    <h1>Привіт, <?= h($user['name']) ?> 👋</h1>
                    <p><?= h($user['email']) ?></p>
                    <div class="profile-meta">
                        <span>Керуйте даними акаунта</span>
                        <span>Оновлюйте пароль безпечно</span>
                        <span>Завантажуйте власний аватар</span>
                    </div>
                </div>
            </div>

            <div class="profile-stats-grid">
                <div class="profile-stat-card">
                    <strong><?= (int) $stats['favorites'] ?></strong>
                    <span>Вподобані</span>
                </div>
                <div class="profile-stat-card">
                    <strong><?= (int) $stats['collections'] ?></strong>
                    <span>Колекції</span>
                </div>
                <div class="profile-stat-card">
                    <strong><?= (int) $stats['history'] ?></strong>
                    <span>Історія</span>
                </div>
                <div class="profile-stat-card">
                    <strong><?= (int) $stats['reviews'] ?></strong>
                    <span>Відгуки</span>
                </div>
            </div>
        </div>

        <?php if (!empty($successMessages)): ?>
            <div class="alert-stack">
                <?php foreach ($successMessages as $message): ?>
                    <div class="alert alert-success"><?= h($message) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($errorMessages)): ?>
            <div class="alert-stack">
                <?php foreach ($errorMessages as $message): ?>
                    <div class="alert alert-error"><?= h($message) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="profile-grid">
            <section class="card profile-card">
                <div class="profile-card__head">
                    <div>
                        <h2>Основна інформація</h2>
                        <p>Ці дані відображаються у вашому профілі.</p>
                    </div>
                </div>

                <form method="post" class="profile-form-grid">
                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <label class="field-block">
                        <span>Ім’я користувача</span>
                        <input type="text" name="name" maxlength="100" value="<?= h($user['name']) ?>" required>
                    </label>

                    <div class="profile-actions-row">
                        <button type="submit" class="profile-primary-btn">Зберегти ім’я</button>
                    </div>
                </form>
            </section>

            <section class="card profile-card">
                <div class="profile-card__head">
                    <div>
                        <h2>Email</h2>
                        <p>Email береться з бази даних, а не лише із сесії.</p>
                    </div>
                </div>

                <form method="post" class="profile-form-grid">
                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="update_email">

                    <label class="field-block">
                        <span>Поточний email</span>
                        <input type="email" value="<?= h($user['email']) ?>" disabled>
                    </label>

                    <label class="field-block">
                        <span>Новий email</span>
                        <input type="email" name="email" value="<?= h($user['email']) ?>" required>
                    </label>

                    <label class="field-block">
                        <span>Поточний пароль</span>
                        <input type="password" name="email_password" required>
                    </label>

                    <div class="profile-actions-row">
                        <button type="submit" class="profile-primary-btn">Оновити email</button>
                    </div>
                </form>
            </section>

            <section class="card profile-card">
                <div class="profile-card__head">
                    <div>
                        <h2>Аватар</h2>
                        <p>Підтримуються JPG, PNG, WEBP або GIF до 3 МБ.</p>
                    </div>
                </div>

                <div class="avatar-settings">
                    <div class="avatar-preview-box">
                        <img src="<?= h($avatarPath) ?>" alt="Поточний аватар">
                    </div>

                    <div class="avatar-settings__forms">
                        <form method="post" enctype="multipart/form-data" class="profile-form-grid compact-form">
                            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="update_avatar">

                            <label class="field-block">
                                <span>Завантажити нове фото</span>
                                <input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp,.gif,image/jpeg,image/png,image/webp,image/gif" required>
                            </label>

                            <div class="profile-actions-row">
                                <button type="submit" class="profile-primary-btn">Завантажити фото</button>
                            </div>
                        </form>

                        <?php if (!empty($user['avatar'])): ?>
                            <form method="post" class="inline-remove-form">
                                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="remove_avatar">
                                <button type="submit" class="profile-secondary-btn">Видалити аватар</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="card profile-card">
                <div class="profile-card__head">
                    <div>
                        <h2>Безпека</h2>
                        <p>Для зміни пароля спочатку потрібно підтвердити старий.</p>
                    </div>
                </div>

                <form method="post" class="profile-form-grid">
                    <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="update_password">

                    <label class="field-block">
                        <span>Старий пароль</span>
                        <input type="password" name="current_password" required>
                    </label>

                    <label class="field-block">
                        <span>Новий пароль</span>
                        <input type="password" name="new_password" minlength="8" required>
                    </label>

                    <label class="field-block">
                        <span>Підтвердження нового пароля</span>
                        <input type="password" name="confirm_password" minlength="8" required>
                    </label>

                    <div class="profile-actions-row">
                        <button type="submit" class="profile-primary-btn">Змінити пароль</button>
                    </div>
                </form>
            </section>
        </div>
    </section>
</main>

<footer>
    <p>© 2025 FoodFusion. All rights reserved.</p>
</footer>

<script src="scripts/profile-menu.js"></script>
</body>
</html>