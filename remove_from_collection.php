<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';

header('Content-Type: application/json');

// Перевірка авторизації
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

if (!isset($_GET['recipe_id']) || !isset($_GET['collection_id'])) {
    echo json_encode(["success" => false, "message" => "Missing parameters"]);
    exit;
}

$recipe_id = (int)$_GET['recipe_id'];
$collection_id = (int)$_GET['collection_id'];
$user_id = $_SESSION['user_id'];

// Перевіряємо, що колекція належить юзеру
$check = $pdo->prepare("SELECT id FROM collections WHERE id = ? AND user_id = ?");
$check->execute([$collection_id, $user_id]);

if (!$check->fetch()) {
    echo json_encode(["success" => false, "message" => "Access denied"]);
    exit;
}

// Видаляємо запис
$delete = $pdo->prepare("DELETE FROM collection_items WHERE collection_id = ? AND recipe_id = ?");
$delete->execute([$collection_id, $recipe_id]);

echo json_encode(["success" => true]);
