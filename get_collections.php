<?php
session_start();
require_once __DIR__ . '/config/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo "<p>Спочатку увійдіть</p>";
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT id, title FROM collections WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$collections = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$collections) {
    echo "<p>Немає колекцій</p>";
    exit;
}

foreach ($collections as $c) {
    $id = (int)$c['id'];
    $title = htmlspecialchars($c['title']);

    echo "<div class='collection-item' onclick='chooseCollection({$id})'>{$title}</div>";
}
