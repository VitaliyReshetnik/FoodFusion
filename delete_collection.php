<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';

header('Content-Type: application/json');

// Перевірка авторизації
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(["success" => false, "message" => "Missing ID"]);
    exit;
}

$collection_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

// Перевіряємо, чи ця колекція належить юзеру
$chk = $pdo->prepare("SELECT id FROM collections WHERE id = ? AND user_id = ?");
$chk->execute([$collection_id, $user_id]);

if (!$chk->fetch()) {
    echo json_encode(["success" => false, "message" => "Access denied"]);
    exit;
}

// Видаляємо всі рецепти з цієї колекції
$pdo->prepare("DELETE FROM collection_items WHERE collection_id = ?")
    ->execute([$collection_id]);

// Видаляємо саму колекцію
$pdo->prepare("DELETE FROM collections WHERE id = ?")
    ->execute([$collection_id]);

echo json_encode(["success" => true]);
