<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// التحقق من الطلب POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$receiver_id = filter_input(INPUT_POST, 'receiver_id', FILTER_VALIDATE_INT);
$message_text = trim(filter_input(INPUT_POST, 'message_text', FILTER_SANITIZE_STRING));

if (!$receiver_id || empty($message_text)) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

$sender_id = $_SESSION['user_id'];

try {
    // التحقق من أن المستقبل موجود
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND status = 'active'");
    $stmt->execute([$receiver_id]);
    
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Receiver not found']);
        exit;
    }
    
    // إرسال الرسالة
    $stmt = $pdo->prepare("
        INSERT INTO messages (sender_id, receiver_id, message, booking_id, is_read)
        VALUES (?, ?, ?, NULL, 0)
    ");
    $stmt->execute([$sender_id, $receiver_id, $message_text]);
    
    $message_id = $pdo->lastInsertId();
    
    // إرسال إشعار
    $lang = getCurrentLang();
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link)
        VALUES (?, ?, ?, ?, ?, 'message', ?)
    ");
    $stmt->execute([
        $receiver_id,
        'رسالة جديدة',
        'New Message',
        'لديك رسالة جديدة',
        'You have a new message',
        SITE_URL . '/client/conversation.php?user_id=' . $sender_id
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Message sent successfully',
        'message_id' => $message_id,
        'created_at' => date('Y-m-d H:i:s')
    ]);
    
} catch (PDOException $e) {
    error_log("Send message API error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error']);
}