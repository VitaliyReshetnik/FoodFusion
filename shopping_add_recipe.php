<?php
session_start();
require_once __DIR__ . "/config/db_connect.php";

if (!isset($_SESSION['user_id'])) {
    echo "not_logged";
    exit;
}

$user_id   = $_SESSION['user_id'];
$recipe_id = (int)($_POST['recipe_id'] ?? 0);

if (!$recipe_id) {
    exit;
}

/*
  Приклад для структури:
  recipes (id)
  recipe_ingredients (recipe_id, ingredient_id, amount)
  ingredients (id, name)
*/

$sql = "
    INSERT INTO shopping_list (user_id, recipe_id, ingredient, amount)
    SELECT :user_id, ri.recipe_id, i.name, ri.amount
    FROM recipe_ingredients ri
    JOIN ingredients i ON i.id = ri.ingredient_id
    WHERE ri.recipe_id = :recipe_id
";
$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':user_id' => $user_id,
    ':recipe_id' => $recipe_id
]);

echo "ok";
