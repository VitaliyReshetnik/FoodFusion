<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    echo "not_logged";
    exit;
}

$user_id   = $_SESSION['user_id'];
$recipe_id = (int)$_POST['recipe_id'];
$comment   = trim($_POST['comment'] ?? "");

// Спершу перевіряємо — чи є рейтинг
$stmt = $pdo->prepare("
    SELECT rating FROM reviews 
    WHERE user_id = ? AND recipe_id = ?
");
$stmt->execute([$user_id, $recipe_id]);
$rev = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$rev) {
    echo "no_rating";
    exit;
}

$stmt = $pdo->prepare("
    UPDATE reviews 
    SET comment = ?, updated_at = NOW() 
    WHERE user_id = ? AND recipe_id = ?
");
$stmt->execute([$comment, $user_id, $recipe_id]);

echo "ok";
