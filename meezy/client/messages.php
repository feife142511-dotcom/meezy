<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية العميل
if (!isLoggedIn() || $_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();
$user_id = $user['user_id'];

// جلب المحادثات - FIXED QUERY
try {
    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id 
                ELSE m.sender_id 
            END as other_user_id,
            u.full_name as other_user_name,
            u.profile_image,
            MAX(m.message_id) as last_message_id,
            MAX(m.created_at) as last_message_time,
            COUNT(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 END) as unread_count
        FROM messages m
        INNER JOIN users u ON (
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id = u.user_id
                ELSE m.sender_id = u.user_id
            END
        )
        WHERE m.sender_id = ? OR m.receiver_id = ?
        GROUP BY other_user_id, u.full_name, u.profile_image
        ORDER BY last_message_time DESC
    ");
    $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id]);
    $conversations = $stmt->fetchAll();
    
    // جلب آخر رسالة لكل محادثة
    foreach ($conversations as &$conv) {
        $stmt = $pdo->prepare("
            SELECT message_text 
            FROM messages 
            WHERE message_id = ?
        ");
        $stmt->execute([$conv['last_message_id']]);
        $last_msg = $stmt->fetch();
        $conv['last_message'] = $last_msg ? $last_msg['message_text'] : '';
    }
    
} catch (PDOException $e) {
    error_log("Messages fetch error: " . $e->getMessage());
    $conversations = [];
}

$pageTitle = trans('messages');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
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
    
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    
    <style>
        .messages-list {
            display: flex;
            flex-direction: column;
        }
        
        .message-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid var(--light);
            text-decoration: none;
            color: inherit;
            transition: background-color 0.3s ease;
            position: relative;
        }
        
        .message-item:hover {
            background-color: var(--light);
        }
        
        .message-item.unread {
            background-color: rgba(0, 108, 53, 0.05);
        }
        
        .message-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            <?php echo $lang === 'ar' ? 'margin-left' : 'margin-right'; ?>: 15px;
        }
        
        .message-content {
            flex: 1;
        }
        
        .message-content h4 {
            margin: 0 0 5px 0;
            font-size: 1rem;
            font-weight: 600;
        }
        
        .message-preview {
            margin: 0;
            color: var(--gray);
            font-size: 0.875rem;
        }
        
        .message-time {
            font-size: 0.75rem;
            color: var(--gray);
        }
        
        .message-badge {
            background-color: var(--primary);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 600;
            <?php echo $lang === 'ar' ? 'margin-right' : 'margin-left'; ?>: 15px;
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/dashboard.php">
                        <i class="fas fa-home"></i>
                        <?php echo trans('dashboard'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/bookings.php">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo trans('my_bookings'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/favorites.php">
                        <i class="fas fa-heart"></i>
                        <?php echo trans('favorites'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/messages.php" class="active">
                        <i class="fas fa-envelope"></i>
                        <?php echo trans('messages'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/profile.php">
                        <i class="fas fa-user"></i>
                        <?php echo trans('profile'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/index.php">
                        <i class="fas fa-globe"></i>
                        <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <?php echo trans('logout'); ?>
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1><?php echo trans('messages'); ?></h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'تواصل مع الخبراء' : 'Communicate with experts'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <!-- Messages List -->
            <?php if (empty($conversations)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <i class="fas fa-comments" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد رسائل' : 'No Messages'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تبدأ أي محادثات بعد' : 'You haven\'t started any conversations yet'; ?></p>
                    <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-primary mt-3">
                        <i class="fas fa-search"></i>
                        <?php echo trans('browse_experts'); ?>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-body" style="padding: 0;">
                    <div class="messages-list">
                        <?php foreach ($conversations as $conv): ?>
                        <a href="<?php echo SITE_URL; ?>/client/conversation.php?user_id=<?php echo $conv['other_user_id']; ?>" 
                           class="message-item <?php echo $conv['unread_count'] > 0 ? 'unread' : ''; ?>">
                            <img src="<?php echo !empty($conv['profile_image']) ? SITE_URL . '/uploads/profiles/' . htmlspecialchars($conv['profile_image']) : 'https://ui-avatars.com/api/?name=' . urlencode($conv['other_user_name']) . '&size=100&background=006C35&color=fff'; ?>" 
                                 alt="<?php echo htmlspecialchars($conv['other_user_name']); ?>"
                                 class="message-avatar">
                            
                            <div class="message-content">
                                <div class="d-flex justify-between align-center">
                                    <h4><?php echo htmlspecialchars($conv['other_user_name']); ?></h4>
                                    <span class="message-time">
                                        <?php 
                                        $time_diff = time() - strtotime($conv['last_message_time']);
                                        if ($time_diff < 3600) {
                                            echo floor($time_diff / 60) . ($lang === 'ar' ? ' د' : ' min');
                                        } elseif ($time_diff < 86400) {
                                            echo floor($time_diff / 3600) . ($lang === 'ar' ? ' س' : ' h');
                                        } else {
                                            echo formatDate($conv['last_message_time'], $lang);
                                        }
                                        ?>
                                    </span>
                                </div>
                                <p class="message-preview">
                                    <?php echo htmlspecialchars(mb_substr($conv['last_message'], 0, 50) . (mb_strlen($conv['last_message']) > 50 ? '...' : '')); ?>
                                </p>
                            </div>
                            
                            <?php if ($conv['unread_count'] > 0): ?>
                            <span class="message-badge"><?php echo $conv['unread_count']; ?></span>
                            <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        // Toastr Configuration
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        // Auto-refresh messages every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
        
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>