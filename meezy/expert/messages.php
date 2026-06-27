<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php');
}

// التحقق من صلاحية الخبير
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'expert') {
    redirect(SITE_URL . '/index.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];

// جلب قائمة المحادثات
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
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // جلب آخر رسالة لكل محادثة
    foreach ($conversations as &$conv) {
        $stmt = $pdo->prepare("
            SELECT message_text, sender_id
            FROM messages 
            WHERE message_id = ?
        ");
        $stmt->execute([$conv['last_message_id']]);
        $last_msg = $stmt->fetch();
        $conv['last_message'] = $last_msg ? $last_msg['message_text'] : '';
        $conv['is_mine'] = $last_msg && $last_msg['sender_id'] == $user_id;
    }
    
} catch (PDOException $e) {
    error_log("Messages fetch error: " . $e->getMessage());
    $conversations = [];
}

$pageTitle = trans('messages');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <!-- Responsive CSS -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
    
    <style>
        .conversation-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e5e5e5;
            cursor: pointer;
            transition: background-color 0.2s;
            text-decoration: none;
            color: inherit;
        }
        
        .conversation-item:hover {
            background-color: #f8f9fa;
        }
        
        .conversation-item.unread {
            background-color: #f0f8ff;
        }
        
        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 15px;
        }
        
        .conversation-info {
            flex: 1;
            min-width: 0;
        }
        
        .conversation-name {
            font-weight: 600;
            margin-bottom: 5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .conversation-message {
            color: #666;
            font-size: 0.9rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .conversation-message.mine {
            color: #999;
        }
        
        .conversation-time {
            font-size: 0.85rem;
            color: #999;
            white-space: nowrap;
        }
        
        .unread-badge {
            background: var(--primary);
            color: white;
            border-radius: 10px;
            padding: 2px 8px;
            font-size: 0.75rem;
            font-weight: 600;
            margin-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>: 10px;
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="<?php echo SITE_URL; ?>/expert/dashboard.php"><i class="fas fa-home"></i> <?php echo trans('dashboard'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo trans('my_bookings'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/services.php"><i class="fas fa-briefcase"></i> <?php echo trans('my_services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/reviews.php"><i class="fas fa-star"></i> <?php echo trans('reviews'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/messages.php" class="active"><i class="fas fa-envelope"></i> <?php echo trans('messages'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/earnings.php"><i class="fas fa-wallet"></i> <?php echo $lang === 'ar' ? 'الأرباح' : 'Earnings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/profile.php"><i class="fas fa-user"></i> <?php echo trans('profile'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-envelope"></i>
                        <?php echo trans('messages'); ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'تواصل مع العملاء' : 'Communicate with clients'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <div class="card">
                <?php if (empty($conversations)): ?>
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <i class="fas fa-comments" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد رسائل' : 'No Messages'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تتلق أي رسائل بعد. بمجرد أن يتواصل معك العملاء، ستظهر المحادثات هنا' : 'You haven\'t received any messages yet. Once clients contact you, conversations will appear here'; ?></p>
                </div>
                <?php else: ?>
                <div class="card-header">
                    <h3>
                        <i class="fas fa-inbox"></i>
                        <?php echo $lang === 'ar' ? 'المحادثات' : 'Conversations'; ?>
                        <span class="badge badge-primary"><?php echo count($conversations); ?></span>
                    </h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php foreach ($conversations as $conv): ?>
                    <a href="<?php echo SITE_URL; ?>/expert/conversation.php?user_id=<?php echo $conv['other_user_id']; ?>" 
                       class="conversation-item <?php echo $conv['unread_count'] > 0 ? 'unread' : ''; ?>">
                        <img src="<?php echo !empty($conv['profile_image']) ? SITE_URL . '/uploads/profiles/' . $conv['profile_image'] : 'https://ui-avatars.com/api/?name=' . urlencode($conv['other_user_name']) . '&size=50&background=006C35&color=fff'; ?>" 
                             alt="<?php echo htmlspecialchars($conv['other_user_name']); ?>"
                             class="conversation-avatar">
                        
                        <div class="conversation-info">
                            <div class="conversation-name">
                                <span><?php echo htmlspecialchars($conv['other_user_name']); ?></span>
                                <span class="conversation-time">
                                    <?php 
                                    $time = strtotime($conv['last_message_time']);
                                    $now = time();
                                    $diff = $now - $time;
                                    
                                    if ($diff < 60) {
                                        echo $lang === 'ar' ? 'الآن' : 'Now';
                                    } elseif ($diff < 3600) {
                                        $mins = floor($diff / 60);
                                        echo $mins . ($lang === 'ar' ? ' د' : ' min');
                                    } elseif ($diff < 86400) {
                                        $hours = floor($diff / 3600);
                                        echo $hours . ($lang === 'ar' ? ' س' : ' h');
                                    } elseif ($diff < 604800) {
                                        $days = floor($diff / 86400);
                                        echo $days . ($lang === 'ar' ? ' ي' : ' d');
                                    } else {
                                        echo date('d/m/Y', $time);
                                    }
                                    ?>
                                </span>
                            </div>
                            <div class="conversation-message <?php echo $conv['is_mine'] ? 'mine' : ''; ?>">
                                <?php if ($conv['is_mine']): ?>
                                <i class="fas fa-check" style="color: var(--primary); margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 5px;"></i>
                                <?php endif; ?>
                                <?php echo htmlspecialchars(mb_substr($conv['last_message'], 0, 50) . (mb_strlen($conv['last_message']) > 50 ? '...' : '')); ?>
                            </div>
                        </div>
                        
                        <?php if ($conv['unread_count'] > 0): ?>
                        <span class="unread-badge"><?php echo $conv['unread_count']; ?></span>
                        <?php endif; ?>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
    
    <script>
        // تحديث تلقائي كل 30 ثانية
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>