<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
header('Content-Type: application/json');
$term = '%' . ($_GET['term'] ?? '') . '%';
$stmt = $pdo->prepare('SELECT id, name, gst_number, phone FROM customers WHERE name LIKE ? OR gst_number LIKE ? ORDER BY name LIMIT 10');
$stmt->execute([$term, $term]);
echo json_encode($stmt->fetchAll());
