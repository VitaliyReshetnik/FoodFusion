<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: shopping_list.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$recipe_id = (int)($_POST['recipe_id'] ?? 0);

if ($recipe_id) {
    // Видаляємо всі інгредієнти цього рецепта зі списку користувача
    $stmt = $pdo->prepare("
        DELETE FROM shopping_list
        WHERE user_id = ? AND recipe_id = ?
    ");
    $stmt->execute([$user_id, $recipe_id]);
}

header("Location: shopping_list.php");
exit;
