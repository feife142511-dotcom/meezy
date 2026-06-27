<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من صلاحية المشرف
if (!isLoggedIn() || !isAdmin()) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$lang = getCurrentLang();

// التحقق من الطلب
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// الحصول على معرف المستخدم
$user_id = $_POST['user_id'] ?? 0;

if (empty($user_id) || !is_numeric($user_id)) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $lang === 'ar' ? 'معرف المستخدم غير صحيح' : 'Invalid user ID'
    ]);
    exit;
}

try {
    // التحقق من أن المستخدم ليس مشرفاً
    $stmt = $pdo->prepare("SELECT user_type FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception($lang === 'ar' ? 'المستخدم غير موجود' : 'User not found');
    }
    
    if ($user['user_type'] === 'admin') {
        throw new Exception($lang === 'ar' ? 'لا يمكن حذف حساب المشرف' : 'Cannot delete admin account');
    }
    
    // بدء المعاملة
    $pdo->beginTransaction();
    
    // حذف بيانات الخبير إذا كان خبيراً
    if ($user['user_type'] === 'expert') {
        // حذف خدمات الخبير
        $stmt = $pdo->prepare("DELETE FROM expert_services WHERE expert_id IN (SELECT expert_id FROM experts WHERE user_id = ?)");
        $stmt->execute([$user_id]);
        
        // حذف تقييمات الخبير
        $stmt = $pdo->prepare("DELETE FROM reviews WHERE expert_id IN (SELECT expert_id FROM experts WHERE user_id = ?)");
        $stmt->execute([$user_id]);
        
        // حذف سجل الخبير
        $stmt = $pdo->prepare("DELETE FROM experts WHERE user_id = ?");
        $stmt->execute([$user_id]);
    }
    
    // حذف الحجوزات المرتبطة
    if ($user['user_type'] === 'client') {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE client_id = ?");
        $stmt->execute([$user_id]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE expert_id IN (SELECT expert_id FROM experts WHERE user_id = ?)");
        $stmt->execute([$user_id]);
    }
    
    // حذف الرسائل
    $stmt = $pdo->prepare("DELETE FROM messages WHERE sender_id = ? OR receiver_id = ?");
    $stmt->execute([$user_id, $user_id]);
    
    // حذف المفضلة
    $stmt = $pdo->prepare("DELETE FROM favorites WHERE client_id = ?");
    $stmt->execute([$user_id]);
    
    // حذف المستخدم
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    
    // تأكيد المعاملة
    $pdo->commit();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $lang === 'ar' ? 'تم حذف المستخدم بنجاح' : 'User deleted successfully'
    ]);
    
} catch (Exception $e) {
    // التراجع عن المعاملة في حالة الخطأ
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Delete user error: " . $e->getMessage());
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>