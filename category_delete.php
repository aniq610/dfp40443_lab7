<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('categories.php');
}

$id = (int) filter_input(INPUT_POST, 'id');
try {
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    redirectTo('categories.php?status=deleted');
} catch (PDOException $e) {
    error_log($e->getMessage());
    redirectTo('categories.php?status=in_use');
}