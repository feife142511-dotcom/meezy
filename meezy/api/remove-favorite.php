<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

// التحقق من تسجيل الدخول
if (!isLoggedIn() || $_SESSION['user_type'] !== 'client') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// التحقق من الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$favorite_id = filter_input(INPUT_POST, 'favorite_id', FILTER_VALIDATE_INT);

if (!$favorite_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid favorite ID']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // التحقق من أن المفضلة تخص المستخدم الحالي
    $stmt = $pdo->prepare("SELECT favorite_id FROM favorites WHERE favorite_id = ? AND client_id = ?");
    $stmt->execute([$favorite_id, $user_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Favorite not found']);
        exit;
    }
    
    // حذف المفضلة
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE favorite_id = ? AND client_id = ?");
    $stmt->execute([$favorite_id, $user_id]);
    
    echo json_encode(['success' => true, 'message' => 'Favorite removed successfully']);
    
} catch (PDOException $e) {
    error_log("Remove favorite error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}