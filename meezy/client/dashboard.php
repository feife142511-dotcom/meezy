<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية العميل
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php');
}

// التحقق من نوع المستخدم
if ($_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/index.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();
$client_id = $user['user_id'];

// جلب إحصائيات العميل
try {
    // إجمالي الحجوزات
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE client_id = ?");
    $stmt->execute([$client_id]);
    $total_bookings = $stmt->fetch()['total'];
    
    // الحجوزات القادمة
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE client_id = ? AND status IN ('pending', 'confirmed') AND booking_date >= CURDATE()");
    $stmt->execute([$client_id]);
    $upcoming_bookings = $stmt->fetch()['total'];
    
    // الحجوزات المكتملة
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM bookings WHERE client_id = ? AND status = 'completed'");
    $stmt->execute([$client_id]);
    $completed_bookings = $stmt->fetch()['total'];
    
    // إجمالي المدفوعات
    $stmt = $pdo->prepare("SELECT SUM(total_price) as total FROM bookings WHERE client_id = ? AND payment_status = 'paid'");
    $stmt->execute([$client_id]);
    $total_spent = $stmt->fetch()['total'] ?: 0;
    
    // أحدث الحجوزات - FIXED QUERY
    $stmt = $pdo->prepare("
        SELECT b.*, 
               u.full_name as expert_name, 
               e.specialization, 
               COALESCE(s.name_ar, 'استشارة عامة') as name_ar, 
               COALESCE(s.name_en, 'General Consultation') as name_en
        FROM bookings b
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users u ON e.user_id = u.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        WHERE b.client_id = ?
        ORDER BY b.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$client_id]);
    $recent_bookings = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Dashboard error: " . $e->getMessage());
    $total_bookings = 0;
    $upcoming_bookings = 0;
    $completed_bookings = 0;
    $total_spent = 0;
    $recent_bookings = [];
}

$pageTitle = trans('dashboard');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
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
                    <a href="<?php echo SITE_URL; ?>/client/dashboard.php" class="active">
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
                    <a href="<?php echo SITE_URL; ?>/client/messages.php">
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
                    <a href="<?php echo SITE_URL; ?>/experts.php">
                        <i class="fas fa-search"></i>
                        <?php echo trans('find_expert'); ?>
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
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'نظرة عامة على حسابك' : 'Overview of your account'; ?></p>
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
                        <h3><?php echo $total_bookings; ?></h3>
                        <p><?php echo trans('total_bookings'); ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $upcoming_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'الحجوزات القادمة' : 'Upcoming Bookings'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $completed_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'الحجوزات المكتملة' : 'Completed Bookings'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(23, 162, 184, 0.1); color: #17A2B8;">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatPrice($total_spent, $lang); ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي المدفوعات' : 'Total Spent'; ?></p>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card mb-4">
                <div class="card-header">
                    <h3><?php echo $lang === 'ar' ? 'إجراءات سريعة' : 'Quick Actions'; ?></h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-primary btn-block mb-2">
                                <i class="fas fa-search"></i>
                                <?php echo trans('find_expert'); ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/client/bookings.php" class="btn btn-outline btn-block mb-2">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo trans('my_bookings'); ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/client/favorites.php" class="btn btn-outline btn-block mb-2">
                                <i class="fas fa-heart"></i>
                                <?php echo trans('favorites'); ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/client/messages.php" class="btn btn-outline btn-block mb-2">
                                <i class="fas fa-envelope"></i>
                                <?php echo trans('messages'); ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="card">
                <div class="card-header">
                    <h3><?php echo $lang === 'ar' ? 'أحدث الحجوزات' : 'Recent Bookings'; ?></h3>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_bookings)): ?>
                    <div class="text-center" style="padding: 40px 20px;">
                        <i class="fas fa-calendar-times" style="font-size: 3rem; color: var(--gray); margin-bottom: 15px;"></i>
                        <p class="text-gray"><?php echo $lang === 'ar' ? 'لا توجد حجوزات بعد' : 'No bookings yet'; ?></p>
                        <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-primary mt-3">
                            <?php echo trans('find_expert'); ?>
                        </a>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo $lang === 'ar' ? 'الخبير' : 'Expert'; ?></th>
                                    <th><?php echo trans('service_details'); ?></th>
                                    <th><?php echo trans('booking_date'); ?></th>
                                    <th><?php echo trans('total_price'); ?></th>
                                    <th><?php echo trans('booking_status'); ?></th>
                                    <th><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($booking['expert_name']); ?></strong><br>
                                        <small class="text-gray"><?php echo htmlspecialchars($booking['specialization'] ?: ($lang === 'ar' ? 'خبير' : 'Expert')); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($lang === 'ar' ? $booking['name_ar'] : $booking['name_en']); ?></td>
                                    <td>
                                        <?php echo formatDate($booking['booking_date'], $lang); ?><br>
                                        <small class="text-gray"><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></small>
                                    </td>
                                    <td><?php echo formatPrice($booking['total_price'], $lang); ?></td>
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
                                        <a href="<?php echo SITE_URL; ?>/client/booking-details.php?id=<?php echo $booking['booking_id']; ?>" 
                                           class="btn btn-sm btn-outline">
                                            <?php echo trans('view_details'); ?>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="text-center mt-3">
                        <a href="<?php echo SITE_URL; ?>/client/bookings.php" class="btn btn-outline">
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
        
        <?php if (isset($_SESSION['flash_message'])): ?>
        toastr.<?php echo $_SESSION['flash_message']['type'] === 'error' ? 'error' : 'success'; ?>(
            "<?php echo $_SESSION['flash_message']['message']; ?>"
        );
        <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>
    </script>

    <!-- Responsive JavaScript -->
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>