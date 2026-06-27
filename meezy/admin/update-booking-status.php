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
$booking_id = $_POST['booking_id'] ?? 0;
$new_status = $_POST['status'] ?? '';

// التحقق من البيانات
if (empty($booking_id) || !is_numeric($booking_id)) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $lang === 'ar' ? 'معرف الحجز غير صحيح' : 'Invalid booking ID'
    ]);
    exit;
}

if (!in_array($new_status, ['pending', 'confirmed', 'completed', 'cancelled'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false, 
        'message' => $lang === 'ar' ? 'الحالة غير صحيحة' : 'Invalid status'
    ]);
    exit;
}

try {
    // التحقق من وجود الحجز
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE booking_id = ?");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        throw new Exception($lang === 'ar' ? 'الحجز غير موجود' : 'Booking not found');
    }
    
    // التحقق من إمكانية التحديث
    if ($booking['status'] === 'completed' && $new_status !== 'completed') {
        throw new Exception($lang === 'ar' ? 'لا يمكن تعديل حجز مكتمل' : 'Cannot modify completed booking');
    }
    
    // تحديث الحالة
    $stmt = $pdo->prepare("
        UPDATE bookings 
        SET status = ?, updated_at = NOW() 
        WHERE booking_id = ?
    ");
    $stmt->execute([$new_status, $booking_id]);
    
    // تحديث حالة الدفع إذا كان الحجز مكتملاً
    if ($new_status === 'completed' && $booking['payment_status'] !== 'paid') {
        $stmt = $pdo->prepare("
            UPDATE bookings 
            SET payment_status = 'paid' 
            WHERE booking_id = ?
        ");
        $stmt->execute([$booking_id]);
    }
    
    // رسائل النجاح
    $messages = [
        'confirmed' => $lang === 'ar' ? 'تم تأكيد الحجز بنجاح' : 'Booking confirmed successfully',
        'cancelled' => $lang === 'ar' ? 'تم إلغاء الحجز بنجاح' : 'Booking cancelled successfully',
        'completed' => $lang === 'ar' ? 'تم إكمال الحجز بنجاح' : 'Booking completed successfully',
        'pending' => $lang === 'ar' ? 'تم تحديث حالة الحجز' : 'Booking status updated'
    ];
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $messages[$new_status]
    ]);
    
} catch (Exception $e) {
    error_log("Update booking status error: " . $e->getMessage());
    
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>