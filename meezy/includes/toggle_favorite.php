<?php
require_once __DIR__ . '/../includes/config.php';

header('Content-Type: application/json');

// التحقق من تسجيل الدخول ونوع المستخدم
if (!isLoggedIn() || !isClient()) {
    echo json_encode([
        'success' => false, 
        'message' => getCurrentLang() === 'ar' ? 'غير مصرح' : 'Unauthorized'
    ]);
    exit;
}

// التحقق من الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['expert_id'])) {
    echo json_encode([
        'success' => false, 
        'message' => getCurrentLang() === 'ar' ? 'طلب غير صحيح' : 'Invalid request'
    ]);
    exit;
}

$client_id = $_SESSION['user_id'];
$expert_id = (int)$_POST['expert_id'];

// التحقق من وجود الخبير
try {
    $check_stmt = $pdo->prepare("SELECT expert_id FROM experts WHERE expert_id = ?");
    $check_stmt->execute([$expert_id]);
    
    if (!$check_stmt->fetch()) {
        echo json_encode([
            'success' => false, 
            'message' => getCurrentLang() === 'ar' ? 'الخبير غير موجود' : 'Expert not found'
        ]);
        exit;
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

try {
    // التحقق من المفضلة الحالية
    $stmt = $pdo->prepare("SELECT favorite_id FROM favorites WHERE client_id = ? AND expert_id = ?");
    $stmt->execute([$client_id, $expert_id]);
    $exists = $stmt->fetch();
    
    if ($exists) {
        // إزالة من المفضلة
        $stmt = $pdo->prepare("DELETE FROM favorites WHERE client_id = ? AND expert_id = ?");
        $stmt->execute([$client_id, $expert_id]);
        
        $message = getCurrentLang() === 'ar' ? 'تمت الإزالة من المفضلة' : 'Removed from favorites';
        $is_favorite = false;
    } else {
        // إضافة للمفضلة
        $stmt = $pdo->prepare("INSERT INTO favorites (client_id, expert_id) VALUES (?, ?)");
        $stmt->execute([$client_id, $expert_id]);
        
        $message = getCurrentLang() === 'ar' ? 'تمت الإضافة للمفضلة' : 'Added to favorites';
        $is_favorite = true;
    }
    
    echo json_encode([
        'success' => true, 
        'message' => $message, 
        'is_favorite' => $is_favorite
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => getCurrentLang() === 'ar' ? 'حدث خطأ' : 'An error occurred'
    ]);
    error_log("Favorite toggle error: " . $e->getMessage());
}
?>