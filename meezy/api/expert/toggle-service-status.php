<?php
require_once '../../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'expert') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$expert_service_id = filter_input(INPUT_POST, 'expert_service_id', FILTER_VALIDATE_INT);
$status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);

if (!$expert_service_id || !in_array($status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // جلب expert_id
    $stmt = $pdo->prepare("SELECT expert_id FROM experts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expert = $stmt->fetch();
    
    if (!$expert) {
        echo json_encode(['success' => false, 'message' => 'Expert not found']);
        exit;
    }
    
    // تحديث حالة الخدمة
    $stmt = $pdo->prepare("
        UPDATE expert_services 
        SET status = ?
        WHERE expert_service_id = ? AND expert_id = ?
    ");
    $stmt->execute([$status, $expert_service_id, $expert['expert_id']]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Service not found']);
    }
    
} catch (PDOException $e) {
    error_log("Toggle service status error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}