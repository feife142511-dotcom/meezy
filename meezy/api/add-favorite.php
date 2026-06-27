<?php
// تشغيل عرض الأخطاء للتشخيص (احذفها بعد الاختبار)
error_reporting(E_ALL);
ini_set('display_errors', 0); // لا تعرض الأخطاء في JSON
ini_set('log_errors', 1);

require_once '../includes/config.php';

header('Content-Type: application/json');

try {
    // التحقق من تسجيل الدخول
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not logged in', 'debug' => 'session_missing']);
        exit;
    }
    
    if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'client') {
        echo json_encode(['success' => false, 'message' => 'Not a client', 'debug' => 'not_client']);
        exit;
    }
    
    // التحقق من الطلب POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Invalid method', 'debug' => 'not_post']);
        exit;
    }
    
    $expert_id = filter_input(INPUT_POST, 'expert_id', FILTER_VALIDATE_INT);
    
    if (!$expert_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid expert ID', 'debug' => 'invalid_id', 'received' => $_POST]);
        exit;
    }
    
    $client_id = $_SESSION['user_id'];
    
    // التحقق من وجود الخبير
    $stmt = $pdo->prepare("
        SELECT e.expert_id 
        FROM experts e
        INNER JOIN users u ON e.user_id = u.user_id
        WHERE e.expert_id = ? AND u.status = 'active'
    ");
    $stmt->execute([$expert_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Expert not found', 'debug' => 'expert_not_found']);
        exit;
    }
    
    // التحقق من عدم وجود المفضلة مسبقاً
    $stmt = $pdo->prepare("
        SELECT favorite_id 
        FROM favorites 
        WHERE client_id = ? AND expert_id = ?
    ");
    $stmt->execute([$client_id, $expert_id]);
    
    if ($existing = $stmt->fetch()) {
        echo json_encode([
            'success' => true, 
            'message' => 'Already in favorites',
            'favorite_id' => $existing['favorite_id'],
            'already_exists' => true
        ]);
        exit;
    }
    
    // إضافة للمفضلة
    $stmt = $pdo->prepare("
        INSERT INTO favorites (client_id, expert_id, created_at) 
        VALUES (?, ?, NOW())
    ");
    $stmt->execute([$client_id, $expert_id]);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Added to favorites successfully',
        'favorite_id' => $pdo->lastInsertId()
    ]);
    
} catch (PDOException $e) {
    error_log("Add favorite PDO error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Database error: ' . $e->getMessage(),
        'debug' => 'pdo_exception'
    ]);
} catch (Exception $e) {
    error_log("Add favorite error: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage(),
        'debug' => 'general_exception'
    ]);
}