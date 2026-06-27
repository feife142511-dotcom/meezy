<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];

// التحقق من معرف المستخدم الآخر
if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    redirect(SITE_URL . '/client/messages.php');
}

$other_user_id = (int)$_GET['user_id'];

// التحقق من أن المستخدم الآخر ليس هو نفسه
if ($other_user_id === $user_id) {
    redirect(SITE_URL . '/client/messages.php');
}

// جلب معلومات المستخدم الآخر
try {
    $stmt = $pdo->prepare("
        SELECT u.*, e.expert_id, e.specialization, e.average_rating, e.verified
        FROM users u
        LEFT JOIN experts e ON u.user_id = e.user_id
        WHERE u.user_id = ? AND u.status = 'active'
    ");
    $stmt->execute([$other_user_id]);
    $other_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$other_user) {
        $_SESSION['error_message'] = $lang === 'ar' ? 'المستخدم غير موجود' : 'User not found';
        redirect(SITE_URL . '/client/messages.php');
    }
} catch (PDOException $e) {
    error_log("User fetch error: " . $e->getMessage());
    redirect(SITE_URL . '/client/messages.php');
}

// معالجة إرسال رسالة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $message_text = trim(filter_input(INPUT_POST, 'message_text', FILTER_SANITIZE_STRING));
    
    if (empty($message_text)) {
        $error = $lang === 'ar' ? 'يرجى إدخال نص الرسالة' : 'Please enter message text';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, message_text, is_read)
                VALUES (?, ?, ?, 0)
            ");
            $stmt->execute([$user_id, $other_user_id, $message_text]);
            
            // إرسال إشعار للمستخدم الآخر
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link)
                VALUES (?, ?, ?, ?, ?, 'message', ?)
            ");
            $stmt->execute([
                $other_user_id,
                'رسالة جديدة',
                'New Message',
                'لديك رسالة جديدة',
                'You have a new message',
                SITE_URL . '/client/conversation.php?user_id=' . $user_id
            ]);
            
            // إعادة التوجيه لتحديث الصفحة
            redirect(SITE_URL . '/client/conversation.php?user_id=' . $other_user_id);
            
        } catch (PDOException $e) {
            error_log("Send message error: " . $e->getMessage());
            $error = $lang === 'ar' ? 'حدث خطأ أثناء إرسال الرسالة' : 'Error occurred while sending message';
        }
    }
}

// جلب الرسائل
try {
    $stmt = $pdo->prepare("
        SELECT m.*, 
               u_sender.full_name as sender_name,
               u_sender.profile_image as sender_image
        FROM messages m
        INNER JOIN users u_sender ON m.sender_id = u_sender.user_id
        WHERE (m.sender_id = ? AND m.receiver_id = ?) 
           OR (m.sender_id = ? AND m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // تحديث الرسائل كمقروءة
    $stmt = $pdo->prepare("
        UPDATE messages 
        SET is_read = 1 
        WHERE receiver_id = ? AND sender_id = ? AND is_read = 0
    ");
    $stmt->execute([$user_id, $other_user_id]);
    
} catch (PDOException $e) {
    error_log("Messages fetch error: " . $e->getMessage());
    $messages = [];
}

$pageTitle = $lang === 'ar' ? 'المحادثة' : 'Conversation';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <!-- Responsive CSS -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">

    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Cairo', sans-serif;
            background: #f8f9fa;
        }
        
        .chat-container {
            display: flex;
            height: 100vh;
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        /* Sidebar */
        .chat-sidebar {
            width: 80px;
            background: #006C35;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 0;
        }
        
        .chat-sidebar-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin-bottom: 20px;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
        }
        
        .chat-sidebar-icon:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .chat-sidebar-icon.active {
            background: white;
            color: #006C35;
        }
        
        /* Chat Header */
        .chat-header {
            padding: 20px 30px;
            background: white;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .chat-user-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .chat-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #006C35;
        }
        
        .chat-user-details h3 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 1.1rem;
        }
        
        .chat-user-details p {
            margin: 0;
            color: #666;
            font-size: 0.875rem;
        }
        
        .chat-actions {
            display: flex;
            gap: 10px;
        }
        
        /* Chat Messages */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #f8f9fa;
        }
        
        .chat-messages {
            flex: 1;
            padding: 30px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 15px;
        }
        
        .message {
            display: flex;
            gap: 10px;
            max-width: 70%;
            animation: fadeIn 0.3s;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .message.sent {
            margin-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>: auto;
            flex-direction: <?php echo $lang === 'ar' ? 'row' : 'row-reverse'; ?>;
        }
        
        .message.received {
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: auto;
        }
        
        .message-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            flex-shrink: 0;
        }
        
        .message-content {
            background: white;
            padding: 12px 16px;
            border-radius: 15px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .message.sent .message-content {
            background: #006C35;
            color: white;
            border-bottom-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>-radius: 4px;
        }
        
        .message.received .message-content {
            border-bottom-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>-radius: 4px;
        }
        
        .message-text {
            margin: 0;
            word-wrap: break-word;
            line-height: 1.5;
        }
        
        .message-time {
            font-size: 0.75rem;
            color: rgba(0,0,0,0.5);
            margin-top: 5px;
            text-align: <?php echo $lang === 'ar' ? 'left' : 'right'; ?>;
        }
        
        .message.sent .message-time {
            color: rgba(255,255,255,0.7);
        }
        
        .message-date-separator {
            text-align: center;
            color: #666;
            font-size: 0.875rem;
            margin: 20px 0;
            position: relative;
        }
        
        .message-date-separator::before,
        .message-date-separator::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: #ddd;
        }
        
        .message-date-separator::before {
            left: 0;
        }
        
        .message-date-separator::after {
            right: 0;
        }
        
        /* Chat Input */
        .chat-input-container {
            padding: 20px 30px;
            background: white;
            border-top: 1px solid #e0e0e0;
        }
        
        .chat-input-form {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .chat-input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 1rem;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s;
        }
        
        .chat-input:focus {
            outline: none;
            border-color: #006C35;
        }
        
        .chat-send-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #006C35;
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            transition: all 0.3s;
        }
        
        .chat-send-btn:hover {
            background: #005a2b;
            transform: scale(1.05);
        }
        
        .chat-send-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: scale(1);
        }
        
        .btn {
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: none;
        }
        
        .btn-primary {
            background: #006C35;
            color: white;
        }
        
        .btn-primary:hover {
            background: #005a2b;
        }
        
        .btn-outline {
            background: transparent;
            color: #006C35;
            border: 2px solid #006C35;
        }
        
        .btn-outline:hover {
            background: #006C35;
            color: white;
        }
        
        .empty-state {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #666;
            text-align: center;
            padding: 40px;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #ddd;
            margin-bottom: 20px;
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .stars {
            color: #FFD700;
        }
        
        @media (max-width: 768px) {
            .chat-sidebar {
                width: 60px;
                padding: 15px 0;
            }
            
            .chat-sidebar-icon {
                width: 40px;
                height: 40px;
                font-size: 1.2rem;
            }
            
            .chat-header {
                padding: 15px 20px;
            }
            
            .chat-avatar {
                width: 40px;
                height: 40px;
            }
            
            .chat-messages {
                padding: 20px 15px;
            }
            
            .message {
                max-width: 85%;
            }
            
            .chat-input-container {
                padding: 15px 20px;
            }
        }
    </style>
</head>
<body>

<div class="chat-container">
    <!-- Sidebar -->
    <div class="chat-sidebar">
        <a href="<?php echo SITE_URL; ?>/client/dashboard.php" class="chat-sidebar-icon" title="<?php echo trans('dashboard'); ?>">
            <i class="fas fa-home"></i>
        </a>
        <a href="<?php echo SITE_URL; ?>/client/messages.php" class="chat-sidebar-icon active" title="<?php echo trans('messages'); ?>">
            <i class="fas fa-envelope"></i>
        </a>
        <a href="<?php echo SITE_URL; ?>/client/bookings.php" class="chat-sidebar-icon" title="<?php echo trans('my_bookings'); ?>">
            <i class="fas fa-calendar-alt"></i>
        </a>
        <a href="<?php echo SITE_URL; ?>/client/favorites.php" class="chat-sidebar-icon" title="<?php echo trans('favorites'); ?>">
            <i class="fas fa-heart"></i>
        </a>
        <a href="<?php echo SITE_URL; ?>/client/profile.php" class="chat-sidebar-icon" title="<?php echo trans('profile'); ?>">
            <i class="fas fa-user"></i>
        </a>
    </div>
    
    <!-- Chat Main -->
    <div class="chat-main">
        <!-- Chat Header -->
        <div class="chat-header">
            <div class="chat-user-info">
                <img src="<?php echo !empty($other_user['profile_image']) ? 
                    SITE_URL . '/uploads/profiles/' . htmlspecialchars($other_user['profile_image']) : 
                    'https://ui-avatars.com/api/?name=' . urlencode($other_user['full_name']) . '&size=100&background=006C35&color=fff'; ?>" 
                     alt="<?php echo htmlspecialchars($other_user['full_name']); ?>" 
                     class="chat-avatar">
                <div class="chat-user-details">
                    <h3><?php echo htmlspecialchars($other_user['full_name']); ?></h3>
                    <p>
                        <?php if (!empty($other_user['expert_id'])): ?>
                            <i class="fas fa-briefcase"></i>
                            <?php echo htmlspecialchars($other_user['specialization'] ?: ($lang === 'ar' ? 'خبير' : 'Expert')); ?>
                            <?php if ($other_user['verified']): ?>
                                • <i class="fas fa-check-circle" style="color: #006C35;"></i>
                                <?php echo $lang === 'ar' ? 'موثّق' : 'Verified'; ?>
                            <?php endif; ?>
                        <?php else: ?>
                            <i class="fas fa-user"></i>
                            <?php echo $lang === 'ar' ? 'مستخدم' : 'User'; ?>
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            <div class="chat-actions">
                <?php if (!empty($other_user['expert_id'])): ?>
                <a href="<?php echo SITE_URL; ?>/expert-profile.php?id=<?php echo $other_user['expert_id']; ?>" 
                   class="btn btn-outline">
                    <i class="fas fa-user"></i>
                    <?php echo $lang === 'ar' ? 'الملف الشخصي' : 'Profile'; ?>
                </a>
                <a href="<?php echo SITE_URL; ?>/booking.php?expert_id=<?php echo $other_user['expert_id']; ?>" 
                   class="btn btn-primary">
                    <i class="fas fa-calendar-check"></i>
                    <?php echo $lang === 'ar' ? 'احجز الآن' : 'Book Now'; ?>
                </a>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Chat Messages -->
        <div class="chat-messages" id="chatMessages">
            <?php if (empty($messages)): ?>
                <div class="empty-state">
                    <i class="fas fa-comments"></i>
                    <h3><?php echo $lang === 'ar' ? 'ابدأ المحادثة' : 'Start the conversation'; ?></h3>
                    <p><?php echo $lang === 'ar' ? 'اكتب رسالتك الأولى أدناه' : 'Type your first message below'; ?></p>
                </div>
            <?php else: ?>
                <?php
                $last_date = '';
                foreach ($messages as $message):
                    $message_date = date('Y-m-d', strtotime($message['created_at']));
                    
                    // عرض فاصل التاريخ
                    if ($message_date !== $last_date):
                        $last_date = $message_date;
                        $today = date('Y-m-d');
                        $yesterday = date('Y-m-d', strtotime('-1 day'));
                        
                        if ($message_date === $today) {
                            $date_label = $lang === 'ar' ? 'اليوم' : 'Today';
                        } elseif ($message_date === $yesterday) {
                            $date_label = $lang === 'ar' ? 'أمس' : 'Yesterday';
                        } else {
                            $date_label = formatDate($message_date, $lang);
                        }
                ?>
                    <div class="message-date-separator">
                        <?php echo $date_label; ?>
                    </div>
                <?php endif; ?>
                
                <div class="message <?php echo $message['sender_id'] === $user_id ? 'sent' : 'received'; ?>">
                    <img src="<?php 
                        if (!empty($message['sender_image'])) {
                            echo SITE_URL . '/uploads/profiles/' . htmlspecialchars($message['sender_image']);
                        } else {
                            echo 'https://ui-avatars.com/api/?name=' . urlencode($message['sender_name']) . '&size=80&background=006C35&color=fff';
                        }
                    ?>" 
                         alt="<?php echo htmlspecialchars($message['sender_name']); ?>" 
                         class="message-avatar">
                    <div class="message-content">
                        <p class="message-text"><?php echo nl2br(htmlspecialchars($message['message_text'])); ?></p>
                        <div class="message-time">
                            <?php echo date('h:i A', strtotime($message['created_at'])); ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <!-- Chat Input -->
        <div class="chat-input-container">
            <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" action="" class="chat-input-form" id="chatForm">
                <input type="text" 
                       name="message_text" 
                       id="messageInput"
                       class="chat-input" 
                       placeholder="<?php echo $lang === 'ar' ? 'اكتب رسالتك هنا...' : 'Type your message here...'; ?>"
                       autocomplete="off"
                       required>
                <button type="submit" name="send_message" class="chat-send-btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
    // Auto-scroll to bottom
    function scrollToBottom() {
        const chatMessages = document.getElementById('chatMessages');
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    // Scroll on page load
    window.addEventListener('load', scrollToBottom);
    
    // Focus on input
    document.getElementById('messageInput').focus();
    
    // Disable send button when input is empty
    const messageInput = document.getElementById('messageInput');
    const sendBtn = document.getElementById('sendBtn');
    
    messageInput.addEventListener('input', function() {
        sendBtn.disabled = this.value.trim() === '';
    });
    
    // Handle form submission
    document.getElementById('chatForm').addEventListener('submit', function(e) {
        const input = messageInput.value.trim();
        if (!input) {
            e.preventDefault();
            return false;
        }
    });
    
    // Auto-refresh messages every 5 seconds
    setInterval(function() {
        // Check if page is visible
        if (!document.hidden) {
            fetch(window.location.href)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newMessages = doc.getElementById('chatMessages');
                    const currentMessages = document.getElementById('chatMessages');
                    
                    // Only update if content changed
                    if (newMessages && newMessages.innerHTML !== currentMessages.innerHTML) {
                        const wasAtBottom = currentMessages.scrollHeight - currentMessages.scrollTop <= currentMessages.clientHeight + 100;
                        currentMessages.innerHTML = newMessages.innerHTML;
                        if (wasAtBottom) {
                            scrollToBottom();
                        }
                    }
                })
                .catch(error => console.log('Refresh error:', error));
        }
    }, 5000);
    
    // Enter to send (Shift+Enter for new line)
    messageInput.addEventListener('keydown', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            if (this.value.trim()) {
                document.getElementById('chatForm').submit();
            }
        }
    });
    
</script>
<script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>