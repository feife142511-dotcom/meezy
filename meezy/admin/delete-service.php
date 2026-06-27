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

// الحصول على معرف الخدمة
$service_id = $_POST['service_id'] ?? 0;

if (empty($service_id) || !is_numeric($service_id)) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $lang === 'ar' ? 'معرف الخدمة غير صحيح' : 'Invalid service ID'
    ]);
    exit;
}

try {
    // التحقق من وجود الخدمة
    $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    
    if (!$service) {
        throw new Exception($lang === 'ar' ? 'الخدمة غير موجودة' : 'Service not found');
    }
    
    // التحقق من وجود خبراء مرتبطين بالخدمة
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM expert_services WHERE service_id = ?");
    $stmt->execute([$service_id]);
    $expert_count = $stmt->fetch()['count'];
    
    if ($expert_count > 0) {
        throw new Exception($lang === 'ar' ? 'لا يمكن حذف الخدمة لأنها مرتبطة بـ ' . $expert_count . ' خبير' : 'Cannot delete service. It has ' . $expert_count . ' associated experts');
    }
    
    // بدء المعاملة
    $pdo->beginTransaction();
    
    // حذف الخدمة
    $stmt = $pdo->prepare("DELETE FROM services WHERE service_id = ?");
    $stmt->execute([$service_id]);
    
    // تأكيد المعاملة
    $pdo->commit();
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $lang === 'ar' ? 'تم حذف الخدمة بنجاح' : 'Service deleted successfully'
    ]);
    
} catch (Exception $e) {
    // التراجع عن المعاملة في حالة الخطأ
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    
    error_log("Delete service error: " . $e->getMessage());
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>