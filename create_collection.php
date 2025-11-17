<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["success" => false, "message" => "Not logged in"]);
    exit;
}

if (!isset($_POST['title']) || trim($_POST['title']) === '') {
    echo json_encode(["success" => false, "message" => "Назва порожня"]);
    exit;
}

$title = trim($_POST['title']);
$user_id = $_SESSION['user_id'];

// Перевірка на дубль
$check = $pdo->prepare("SELECT id FROM collections WHERE user_id = ? AND title = ?");
$check->execute([$user_id, $title]);

if ($check->fetch()) {
    echo json_encode(["success" => false, "message" => "Така колекція вже існує"]);
    exit;
}

// Створюємо
$stmt = $pdo->prepare("INSERT INTO collections (user_id, title, created_at) VALUES (?, ?, NOW())");
$stmt->execute([$user_id, $title]);

echo json_encode(["success" => true, "message" => "Створено"]);
