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

// جلب بيانات المستخدم
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    redirect(SITE_URL . '/logout.php');
}

// جلب معلومات الخبير
try {
    $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expert = $stmt->fetch(PDO::FETCH_ASSOC);

    // إذا ما عنده سجل في جدول الخبراء، ننشئ له سجل افتراضي
    if (!$expert) {
        $insert = $pdo->prepare("INSERT INTO experts (user_id, expert_level, created_at) VALUES (?, 'practitioner', NOW())");
        $insert->execute([$user_id]);

        // نعيد جلب البيانات
        $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $expert = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $expert_id = $expert['expert_id'];

} catch (PDOException $e) {
    error_log("Expert dashboard error: " . $e->getMessage());
    redirect(SITE_URL . '/logout.php');
}

// جلب إحصائيات الخبير
try {
    // إجمالي الحجوزات
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE expert_id = ?");
    $stmt->execute([$expert_id]);
    $total_bookings = $stmt->fetch()['total'] ?? 0;
    
    // الحجوزات القادمة
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM bookings 
        WHERE expert_id = ? 
        AND status IN ('pending', 'confirmed') 
        AND booking_date >= CURDATE()
    ");
    $stmt->execute([$expert_id]);
    $upcoming_bookings = $stmt->fetch()['total'] ?? 0;
    
    // إجمالي الأرباح من جدول bookings
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_price), 0) as total 
        FROM bookings 
        WHERE expert_id = ? 
        AND payment_status = 'paid' 
        AND status = 'completed'
    ");
    $stmt->execute([$expert_id]);
    $calculated_earnings = $stmt->fetch()['total'] ?? 0;
    
    // عدد الخدمات
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM expert_services 
        WHERE expert_id = ? 
        AND status = 'active'
    ");
    $stmt->execute([$expert_id]);
    $total_services = $stmt->fetch()['total'] ?? 0;
    
    // عدد الرسائل غير المقروءة
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total 
        FROM messages 
        WHERE receiver_id = ? 
        AND is_read = 0
    ");
    $stmt->execute([$user_id]);
    $unread_messages = $stmt->fetch()['total'] ?? 0;
    
    // أحدث الحجوزات
    $stmt = $pdo->prepare("
        SELECT 
            b.*,
            u.full_name as client_name,
            u.profile_image as client_image,
            es.duration_minutes,
            CASE 
                WHEN ss.name_ar IS NOT NULL THEN ss.name_ar
                ELSE s.name_ar
            END as service_name_ar,
            CASE 
                WHEN ss.name_en IS NOT NULL THEN ss.name_en
                ELSE s.name_en
            END as service_name_en
        FROM bookings b
        INNER JOIN users u ON b.client_id = u.user_id
        INNER JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        INNER JOIN services s ON es.service_id = s.service_id
        LEFT JOIN sub_services ss ON es.sub_service_id = ss.sub_service_id
        WHERE b.expert_id = ?
        ORDER BY b.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$expert_id]);
    $recent_bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    error_log("Stats error: " . $e->getMessage());
    $total_bookings = 0;
    $upcoming_bookings = 0;
    $calculated_earnings = 0;
    $total_services = 0;
    $unread_messages = 0;
    $recent_bookings = [];
}

$pageTitle = trans('dashboard');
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
    
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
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
                    <a href="<?php echo SITE_URL; ?>/expert/dashboard.php" class="active">
                        <i class="fas fa-home"></i>
                        <?php echo trans('dashboard'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/expert/bookings.php">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo trans('my_bookings'); ?>
                        <?php if ($upcoming_bookings > 0): ?>
                        <span class="badge badge-warning"><?php echo $upcoming_bookings; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/expert/services.php">
                        <i class="fas fa-briefcase"></i>
                        <?php echo trans('my_services'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/expert/reviews.php">
                        <i class="fas fa-star"></i>
                        <?php echo trans('reviews'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/expert/messages.php">
                        <i class="fas fa-envelope"></i>
                        <?php echo trans('messages'); ?>
                        <?php if ($unread_messages > 0): ?>
                        <span class="badge badge-danger"><?php echo $unread_messages; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/expert/earnings.php">
                        <i class="fas fa-wallet"></i>
                        <?php echo $lang === 'ar' ? 'الأرباح' : 'Earnings'; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/expert/profile.php">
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
                    <h1><?php echo trans('welcome'); ?>, <?php echo htmlspecialchars($user['full_name']); ?>!</h1>
                    <p class="text-gray">
                        <?php echo $lang === 'ar' ? 'لوحة تحكم الخبير' : 'Expert Dashboard'; ?>
                        <?php if ($expert['verified']): ?>
                        <span class="badge badge-success">
                            <i class="fas fa-check-circle"></i>
                            <?php echo trans('verified_expert'); ?>
                        </span>
                        <?php endif; ?>
                    </p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $expert['total_sessions'] ?? 0; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'جلسة مكتملة' : 'Completed Sessions'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $upcoming_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'حجوزات قادمة' : 'Upcoming Bookings'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatPrice($expert['total_earnings'] ?? 0, $lang); ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الأرباح' : 'Total Earnings'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(255, 215, 0, 0.1); color: #FFD700;">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo number_format($expert['average_rating'] ?? 0, 1); ?></h3>
                        <p><?php echo trans('rating'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Profile Status -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-chart-line"></i>
                        <?php echo $lang === 'ar' ? 'حالة الملف الشخصي' : 'Profile Status'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-3 mb-3">
                            <div class="text-center">
                                <div class="service-icon" style="margin: 0 auto 15px;">
                                    <i class="fas fa-briefcase"></i>
                                </div>
                                <h4><?php echo $total_services; ?></h4>
                                <p class="text-gray"><?php echo $lang === 'ar' ? 'الخدمات النشطة' : 'Active Services'; ?></p>
                                <a href="<?php echo SITE_URL; ?>/expert/services.php" class="btn btn-outline btn-sm">
                                    <?php echo $lang === 'ar' ? 'إدارة الخدمات' : 'Manage Services'; ?>
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-3 mb-3">
                            <div class="text-center">
                                <div class="service-icon" style="margin: 0 auto 15px; background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                                <h4><?php echo trans($expert['expert_level']); ?></h4>
                                <p class="text-gray"><?php echo trans('expert_level'); ?></p>
                                <a href="<?php echo SITE_URL; ?>/expert/profile.php" class="btn btn-outline btn-sm">
                                    <?php echo trans('edit_profile'); ?>
                                </a>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-3 mb-3">
                            <div class="text-center">
                                <div class="service-icon" style="margin: 0 auto 15px; background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                                    <i class="fas fa-user-check"></i>
                                </div>
                                <h4><?php echo $expert['verified'] ? trans('verified_expert') : ($lang === 'ar' ? 'غير موثق' : 'Not Verified'); ?></h4>
                                <p class="text-gray"><?php echo $lang === 'ar' ? 'حالة التوثيق' : 'Verification Status'; ?></p>
                                <?php if (!$expert['verified']): ?>
                                <small class="text-gray"><?php echo $lang === 'ar' ? 'قيد المراجعة' : 'Under Review'; ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-3 mb-3">
                            <div class="text-center">
                                <div class="service-icon" style="margin: 0 auto 15px; background-color: <?php echo $expert['availability_status'] === 'available' ? 'rgba(40, 167, 69, 0.1)' : 'rgba(108, 117, 125, 0.1)'; ?>; color: <?php echo $expert['availability_status'] === 'available' ? '#28A745' : '#6c757d'; ?>;">
                                    <i class="fas fa-circle"></i>
                                </div>
                                <h4><?php echo trans($expert['availability_status']); ?></h4>
                                <p class="text-gray"><?php echo trans('availability'); ?></p>
                                <a href="<?php echo SITE_URL; ?>/expert/profile.php#availability" class="btn btn-outline btn-sm">
                                    <?php echo $lang === 'ar' ? 'تغيير الحالة' : 'Change Status'; ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-bolt"></i>
                        <?php echo $lang === 'ar' ? 'إجراءات سريعة' : 'Quick Actions'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-3 mb-2">
                            <a href="<?php echo SITE_URL; ?>/expert/services.php?action=add" class="btn btn-primary btn-block">
                                <i class="fas fa-plus"></i>
                                <?php echo $lang === 'ar' ? 'إضافة خدمة' : 'Add Service'; ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-3 mb-2">
                            <a href="<?php echo SITE_URL; ?>/expert/bookings.php" class="btn btn-outline btn-block">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo trans('my_bookings'); ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-3 mb-2">
                            <a href="<?php echo SITE_URL; ?>/expert/messages.php" class="btn btn-outline btn-block">
                                <i class="fas fa-envelope"></i>
                                <?php echo trans('messages'); ?>
                                <?php if ($unread_messages > 0): ?>
                                <span class="badge badge-danger"><?php echo $unread_messages; ?></span>
                                <?php endif; ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-3 mb-2">
                            <a href="<?php echo SITE_URL; ?>/expert/profile.php" class="btn btn-outline btn-block">
                                <i class="fas fa-user"></i>
                                <?php echo trans('edit_profile'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo $lang === 'ar' ? 'أحدث الحجوزات' : 'Recent Bookings'; ?>
                    </h3>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_bookings)): ?>
                    <div class="text-center" style="padding: 60px 20px;">
                        <i class="fas fa-calendar-times" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                        <h3><?php echo $lang === 'ar' ? 'لا توجد حجوزات بعد' : 'No bookings yet'; ?></h3>
                        <p class="text-gray"><?php echo $lang === 'ar' ? 'أضف خدماتك لتبدأ في استقبال الحجوزات' : 'Add your services to start receiving bookings'; ?></p>
                        <a href="<?php echo SITE_URL; ?>/expert/services.php?action=add" class="btn btn-primary mt-3">
                            <i class="fas fa-plus"></i>
                            <?php echo $lang === 'ar' ? 'إضافة خدمة' : 'Add Service'; ?>
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo $lang === 'ar' ? 'العميل' : 'Client'; ?></th>
                                    <th><?php echo $lang === 'ar' ? 'الخدمة' : 'Service'; ?></th>
                                    <th><?php echo trans('booking_date'); ?></th>
                                    <th><?php echo $lang === 'ar' ? 'السعر' : 'Price'; ?></th>
                                    <th><?php echo trans('booking_status'); ?></th>
                                    <th><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <img src="<?php echo !empty($booking['client_image']) ? SITE_URL . '/uploads/profiles/' . $booking['client_image'] : 'https://ui-avatars.com/api/?name=' . urlencode($booking['client_name']) . '&size=40&background=006C35&color=fff'; ?>" 
                                                 alt="<?php echo htmlspecialchars($booking['client_name']); ?>"
                                                 style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                            <strong><?php echo htmlspecialchars($booking['client_name']); ?></strong>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($lang === 'ar' ? $booking['service_name_ar'] : $booking['service_name_en']); ?></td>
                                    <td>
                                        <?php echo formatDate($booking['booking_date'], $lang); ?><br>
                                        <small class="text-gray">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                        </small>
                                    </td>
                                    <td><strong><?php echo formatPrice($booking['total_price'], $lang); ?></strong></td>
                                    <td>
                                        <?php
                                        $status_class = [
                                            'pending' => 'warning',
                                            'confirmed' => 'info',
                                            'completed' => 'success',
                                            'cancelled' => 'danger'
                                        ];
                                        ?>
                                        <span class="badge badge-<?php echo $status_class[$booking['status']] ?? 'secondary'; ?>">
                                            <?php echo trans($booking['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?php echo SITE_URL; ?>/expert/booking-details.php?id=<?php echo $booking['booking_id']; ?>" 
                                           class="btn btn-sm btn-outline">
                                            <i class="fas fa-eye"></i>
                                            <?php echo $lang === 'ar' ? 'عرض' : 'View'; ?>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-4">
                        <a href="<?php echo SITE_URL; ?>/expert/bookings.php" class="btn btn-outline">
                            <?php echo trans('view_all'); ?>
                            <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>"></i>
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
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
        
        // Display flash messages
        <?php if (isset($_SESSION['success_message'])): ?>
        toastr.success("<?php echo $_SESSION['success_message']; ?>");
        <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        toastr.error("<?php echo $_SESSION['error_message']; ?>");
        <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>