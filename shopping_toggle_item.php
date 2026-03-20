<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) exit;

$user_id      = $_SESSION['user_id'];
$ingredient_id = $_POST['ingredient_id'] ?? null;
$is_checked    = ($_POST['checked'] == 1) ? 1 : 0;

if (!$ingredient_id) exit;

$stmt = $pdo->prepare("
    INSERT INTO shopping_state (user_id, ingredient_id, is_checked)
    VALUES (?, ?, ?)
    ON DUPLICATE KEY UPDATE is_checked = VALUES(is_checked)
");
$stmt->execute([$user_id, $ingredient_id, $is_checked]);

header("Location: shopping_list.php");
exit;
