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

if (!$expert_service_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid service ID']);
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
    
    // التحقق من وجود حجوزات مؤكدة أو قادمة
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count
        FROM bookings
        WHERE expert_service_id = ? 
        AND status IN ('pending', 'confirmed')
        AND booking_date >= CURDATE()
    ");
    $stmt->execute([$expert_service_id]);
    $activeBookings = $stmt->fetch()['count'];
    
    if ($activeBookings > 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Cannot delete service with active bookings'
        ]);
        exit;
    }
    
    // حذف الخدمة
    $stmt = $pdo->prepare("
        DELETE FROM expert_services 
        WHERE expert_service_id = ? AND expert_id = ?
    ");
    $stmt->execute([$expert_service_id, $expert['expert_id']]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Service deleted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Service not found']);
    }
    
} catch (PDOException $e) {
    error_log("Delete service error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}