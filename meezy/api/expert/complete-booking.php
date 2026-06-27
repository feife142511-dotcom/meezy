<?php
require_once '../../includes/config.php';

header('Content-Type: application/json');

// التحقق من تسجيل الدخول وصلاحية الخبير
if (!isLoggedIn() || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'expert') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// التحقق من الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);

if (!$booking_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    // جلب معلومات الخبير
    $stmt = $pdo->prepare("SELECT expert_id, total_sessions, total_earnings FROM experts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expert = $stmt->fetch();
    
    if (!$expert) {
        echo json_encode(['success' => false, 'message' => 'Expert not found']);
        exit;
    }
    
    $expert_id = $expert['expert_id'];
    
    // التحقق من ملكية الحجز
    $stmt = $pdo->prepare("
        SELECT b.*, u.user_id as client_user_id
        FROM bookings b
        INNER JOIN users u ON b.client_id = u.user_id
        WHERE b.booking_id = ? AND b.expert_id = ?
    ");
    $stmt->execute([$booking_id, $expert_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit;
    }
    
    // التحقق من الحالة
    if ($booking['status'] !== 'confirmed') {
        echo json_encode(['success' => false, 'message' => 'Booking is not confirmed']);
        exit;
    }
    
    // بدء Transaction
    $pdo->beginTransaction();
    
    // تحديث حالة الحجز
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE booking_id = ?");
    $stmt->execute([$booking_id]);
    
    // تحديث إحصائيات الخبير
    $new_total_sessions = $expert['total_sessions'] + 1;
    $new_total_earnings = $expert['total_earnings'] + $booking['total_price'];
    
    $stmt = $pdo->prepare("
        UPDATE experts 
        SET total_sessions = ?, total_earnings = ?
        WHERE expert_id = ?
    ");
    $stmt->execute([$new_total_sessions, $new_total_earnings, $expert_id]);
    
    // إرسال إشعار للعميل
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link, created_at)
        VALUES (?, ?, ?, ?, ?, 'booking', ?, NOW())
    ");
    $stmt->execute([
        $booking['client_user_id'],
        'تم إكمال حجزك',
        'Booking Completed',
        'تم إكمال حجزك بنجاح. يمكنك الآن تقييم الخبير',
        'Your booking has been completed successfully. You can now rate the expert',
        '/client/booking-details.php?id=' . $booking_id
    ]);
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Booking completed successfully'
    ]);
    
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Complete booking error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}