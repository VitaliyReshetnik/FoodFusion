<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    echo "not_logged";
    exit;
}

$user_id   = $_SESSION['user_id'];
$recipe_id = (int)$_POST['recipe_id'];
$rating    = (int)$_POST['rating'];

if ($rating < 1 || $rating > 5) exit;

$stmt = $pdo->prepare("
    INSERT INTO reviews (user_id, recipe_id, rating)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE rating = VALUES(rating)
");
$stmt->execute([$user_id, $recipe_id, $rating]);

echo "ok";
