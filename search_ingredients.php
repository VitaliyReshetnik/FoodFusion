<?php
require_once __DIR__ . "/config/db_connect.php";

$q = isset($_GET['q']) ? trim($_GET['q']) : '';

if ($q === '') {
    $stmt = $pdo->query("
        SELECT id, name, calories, protein, fat, carbs, unit_type, unit_weight
        FROM ingredients
        ORDER BY name ASC
        LIMIT 50
    ");
} else {
    $stmt = $pdo->prepare("
        SELECT id, name, calories, protein, fat, carbs, unit_type, unit_weight
        FROM ingredients
        WHERE name LIKE ?
        ORDER BY name ASC
        LIMIT 50
    ");
    $stmt->execute(['%' . $q . '%']);
}

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
