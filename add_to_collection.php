<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

if (!isset($_GET['recipe_id']) || !isset($_GET['collection_id'])) {
    echo json_encode(["success" => false, "message" => "Invalid params"]);
    exit;
}

$recipe_id = (int)$_GET['recipe_id'];
$collection_id = (int)$_GET['collection_id'];
$user_id = $_SESSION['user_id'];

// Перевіряємо, чи колекція належить юзеру
$stmt = $pdo->prepare("SELECT id FROM collections WHERE id = ? AND user_id = ?");
$stmt->execute([$collection_id, $user_id]);

if (!$stmt->fetch()) {
    echo json_encode(["success" => false, "message" => "No access"]);
    exit;
}

// Перевіряємо, чи вже додано
$check = $pdo->prepare("SELECT id FROM collection_items WHERE collection_id = ? AND recipe_id = ?");
$check->execute([$collection_id, $recipe_id]);

if ($check->fetch()) {
    echo json_encode(["success" => false, "message" => "Вже у колекції"]);
    exit;
}

// Додаємо
$stmt = $pdo->prepare("INSERT INTO collection_items (collection_id, recipe_id, added_at) VALUES (?, ?, NOW())");
$stmt->execute([$collection_id, $recipe_id]);

echo json_encode(["success" => true, "message" => "Додано"]);
