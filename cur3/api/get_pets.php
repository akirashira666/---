<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isset($_GET['user_id'])) {
    echo json_encode([]);
    exit;
}

$user_id = (int)$_GET['user_id'];

try {
    $stmt = $pdo->prepare("SELECT id, name, type, breed FROM pets WHERE user_id = ? ORDER BY name");
    $stmt->execute([$user_id]);
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($pets);
} catch(PDOException $e) {
    echo json_encode([]);
}