<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

$recipe_id = isset($_GET['recipe_id']) ? (int)$_GET['recipe_id'] : 0;
if (!$recipe_id) {
    echo json_encode([]);
    exit;
}

$sql = "
    SELECT 
        ri.ingredient_id,
        ri.amount,
        i.name,
        i.calories,
        i.protein,
        i.fat,
        i.carbs,
        i.unit_type,
        i.unit_weight
    FROM recipe_ingredients ri
    JOIN ingredients i ON i.id = ri.ingredient_id
    WHERE ri.recipe_id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$recipe_id]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$result = [];

foreach ($rows as $row) {
    $rawAmount = trim($row['amount'] ?? '');
    $value = null;

    // Витягуємо перше число з рядка (200 г, 2 шт, 1.5 ст.л.)
    if (preg_match('/([\d.,]+)/', $rawAmount, $m)) {
        $value = (float)str_replace(',', '.', $m[1]);
    }

    // Якщо не знайшли — ставимо дефолт
    if (!$value || $value <= 0) {
        if ($row['unit_type'] === 'piece') {
            $value = 1;
        } else {
            $value = 100;
        }
    }

    $row['value'] = $value;
    $result[] = $row;
}

echo json_encode($result);
