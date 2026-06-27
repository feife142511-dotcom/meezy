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

// الحصول على البيانات
$user_id = $_POST['user_id'] ?? 0;
$new_status = $_POST['status'] ?? '';

// التحقق من البيانات
if (empty($user_id) || !is_numeric($user_id)) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $lang === 'ar' ? 'معرف المستخدم غير صحيح' : 'Invalid user ID'
    ]);
    exit;
}

if (!in_array($new_status, ['active', 'inactive', 'suspended'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $lang === 'ar' ? 'الحالة غير صحيحة' : 'Invalid status'
    ]);
    exit;
}

try {
    // التحقق من وجود المستخدم
    $stmt = $pdo->prepare("SELECT user_type FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        throw new Exception($lang === 'ar' ? 'المستخدم غير موجود' : 'User not found');
    }
    
    // منع تعديل حساب المشرف
    if ($user['user_type'] === 'admin') {
        throw new Exception($lang === 'ar' ? 'لا يمكن تعديل حالة المشرف' : 'Cannot modify admin status');
    }
    
    // تحديث الحالة
    $stmt = $pdo->prepare("
        UPDATE users 
        SET status = ?, updated_at = NOW() 
        WHERE user_id = ?
    ");
    $stmt->execute([$new_status, $user_id]);
    
    // رسائل النجاح
    $messages = [
        'active' => $lang === 'ar' ? 'تم تفعيل المستخدم بنجاح' : 'User activated successfully',
        'inactive' => $lang === 'ar' ? 'تم تعطيل المستخدم بنجاح' : 'User deactivated successfully',
        'suspended' => $lang === 'ar' ? 'تم تعليق المستخدم بنجاح' : 'User suspended successfully'
    ];
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $messages[$new_status]
    ]);
    
} catch (Exception $e) {
    error_log("Toggle user status error: " . $e->getMessage());
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>