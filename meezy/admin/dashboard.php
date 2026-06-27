<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية المشرف
if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// جلب إحصائيات عامة
try {
    // إجمالي المستخدمين
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
    $total_users = $stmt->fetch()['total'];
    
    // إجمالي الخبراء - مُصلح
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM experts");
    $total_experts = $stmt->fetch()['total'];
    
    // إجمالي العملاء
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE user_type = 'client' AND status = 'active'");
    $total_clients = $stmt->fetch()['total'];
    
    // إجمالي الحجوزات
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings");
    $total_bookings = $stmt->fetch()['total'];
    
    // إجمالي الأرباح
    $stmt = $pdo->query("SELECT SUM(total_price) as total FROM bookings WHERE payment_status = 'paid'");
    $total_revenue = $stmt->fetch()['total'] ?: 0;
    
    // الحجوزات القادمة
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM bookings WHERE status IN ('pending', 'confirmed') AND booking_date >= CURDATE()");
    $upcoming_bookings = $stmt->fetch()['total'];
    
    // أحدث المستخدمين
    $stmt = $pdo->query("SELECT * FROM users ORDER BY user_id DESC LIMIT 5");
    $recent_users = $stmt->fetchAll();
    
    // أحدث الحجوزات
    $stmt = $pdo->query("
        SELECT b.*, 
               uc.full_name as client_name, 
               ue.full_name as expert_name,
               COALESCE(s.name_ar, 'استشارة عامة') as name_ar, 
               COALESCE(s.name_en, 'General Consultation') as name_en
        FROM bookings b
        INNER JOIN users uc ON b.client_id = uc.user_id
        INNER JOIN experts ex ON b.expert_id = ex.expert_id
        INNER JOIN users ue ON ex.user_id = ue.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        ORDER BY b.booking_id DESC
        LIMIT 5
    ");
    $recent_bookings = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Admin Dashboard error: " . $e->getMessage());
    $total_users = 0;
    $total_experts = 0;
    $total_clients = 0;
    $total_bookings = 0;
    $total_revenue = 0;
    $upcoming_bookings = 0;
    $recent_users = [];
    $recent_bookings = [];
}

$pageTitle = trans('dashboard');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?> - <?php echo trans('admin'); ?></title>
    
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
        /* تحسينات خاصة بالـ Admin Dashboard */
        .admin-badge {
            position: fixed;
            top: 15px;
            left: 15px;
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
            z-index: 100;
        }
        
        body.ltr .admin-badge {
            left: auto;
            right: 15px;
        }
        
        /* تحسين Stats Cards */
        .stats-grid {
            animation: fadeInUp 0.5s ease;
        }
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .stat-card {
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }
        
        /* تحسين Revenue Cards */
        .revenue-card {
            position: relative;
            overflow: hidden;
        }
        
        .revenue-card::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, #28A745 0%, #20c997 100%);
        }
        
        /* Table Improvements */
        .table-responsive table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .table-responsive table tbody tr:hover {
            background-color: rgba(0,108,53,0.03);
        }
        
        /* Quick Action Buttons */
        @media (max-width: 767px) {
            .quick-action-btn {
                margin-bottom: 10px;
            }
        }
        
        /* Loading Animation */
        .stat-card .stat-info h3 {
            animation: countUp 1s ease;
        }
        
        @keyframes countUp {
            from {
                opacity: 0;
                transform: scale(0.5);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <!-- Admin Badge -->
    <div class="admin-badge">
        <i class="fas fa-shield-alt"></i>
        <?php echo $lang === 'ar' ? 'مشرف' : 'Admin'; ?>
    </div>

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
                    <a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="active">
                        <i class="fas fa-home"></i>
                        <?php echo trans('dashboard'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/users.php">
                        <i class="fas fa-users"></i>
                        <?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/experts.php">
                        <i class="fas fa-user-tie"></i>
                        <?php echo trans('experts'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/bookings.php">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/services.php">
                        <i class="fas fa-briefcase"></i>
                        <?php echo trans('services'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <?php echo $lang === 'ar' ? 'التقارير' : 'Reports'; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/settings.php">
                        <i class="fas fa-cog"></i>
                        <?php echo trans('settings'); ?>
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
                    <h1>
                        <i class="fas fa-shield-alt text-danger"></i>
                        <?php echo $lang === 'ar' ? 'لوحة تحكم المشرف' : 'Admin Dashboard'; ?>
                    </h1>
                    <p class="text-gray"><?php echo trans('welcome'); ?>, <?php echo htmlspecialchars($user['full_name']); ?>!</p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid mb-4">
                <a href="<?php echo SITE_URL; ?>/admin/users.php" style="text-decoration: none; color: inherit;">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_users; ?></h3>
                            <p><?php echo trans('active_users'); ?></p>
                        </div>
                    </div>
                </a>
                
                <a href="<?php echo SITE_URL; ?>/admin/experts.php" style="text-decoration: none; color: inherit;">
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(0, 166, 81, 0.1); color: #00A651;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_experts; ?></h3>
                            <p><?php echo trans('total_experts'); ?></p>
                        </div>
                    </div>
                </a>
                
                <a href="<?php echo SITE_URL; ?>/admin/users.php?type=client" style="text-decoration: none; color: inherit;">
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(23, 162, 184, 0.1); color: #17A2B8;">
                            <i class="fas fa-user-friends"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_clients; ?></h3>
                            <p><?php echo trans('total_clients'); ?></p>
                        </div>
                    </div>
                </a>
                
                <a href="<?php echo SITE_URL; ?>/admin/bookings.php" style="text-decoration: none; color: inherit;">
                    <div class="stat-card">
                        <div class="stat-icon" style="background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-info">
                            <h3><?php echo $total_bookings; ?></h3>
                            <p><?php echo trans('total_bookings'); ?></p>
                        </div>
                    </div>
                </a>
            </div>

            <!-- Revenue and Upcoming Bookings -->
            <div class="row mb-4">
                <div class="col-12 col-md-6 mb-4">
                    <div class="card revenue-card">
                        <div class="card-body text-center" style="padding: 40px;">
                            <div class="service-icon" style="margin: 0 auto 20px; background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <h2 class="text-success" style="font-size: 2.5rem; font-weight: 700;"><?php echo formatPrice($total_revenue, $lang); ?></h2>
                            <p class="text-gray" style="font-size: 1.1rem;"><?php echo $lang === 'ar' ? 'إجمالي الإيرادات' : 'Total Revenue'; ?></p>
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                <?php echo $lang === 'ar' ? 'من الحجوزات المدفوعة' : 'From paid bookings'; ?>
                            </small>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 mb-4">
                    <div class="card">
                        <div class="card-body text-center" style="padding: 40px;">
                            <div class="service-icon" style="margin: 0 auto 20px; background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h2 class="text-warning" style="font-size: 2.5rem; font-weight: 700;"><?php echo $upcoming_bookings; ?></h2>
                            <p class="text-gray" style="font-size: 1.1rem;"><?php echo $lang === 'ar' ? 'الحجوزات القادمة' : 'Upcoming Bookings'; ?></p>
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                <?php echo $lang === 'ar' ? 'حجوزات معلقة أو مؤكدة' : 'Pending or confirmed bookings'; ?>
                            </small>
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
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-primary btn-block quick-action-btn mb-2">
                                <i class="fas fa-users"></i>
                                <?php echo $lang === 'ar' ? 'إدارة المستخدمين' : 'Manage Users'; ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/admin/experts.php" class="btn btn-outline btn-block quick-action-btn mb-2">
                                <i class="fas fa-user-tie"></i>
                                <?php echo $lang === 'ar' ? 'إدارة الخبراء' : 'Manage Experts'; ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="btn btn-outline btn-block quick-action-btn mb-2">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo $lang === 'ar' ? 'إدارة الحجوزات' : 'Manage Bookings'; ?>
                            </a>
                        </div>
                        <div class="col-12 col-md-6 col-lg-3">
                            <a href="<?php echo SITE_URL; ?>/admin/services.php" class="btn btn-outline btn-block quick-action-btn mb-2">
                                <i class="fas fa-briefcase"></i>
                                <?php echo $lang === 'ar' ? 'إدارة الخدمات' : 'Manage Services'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Users -->
            <div class="card mb-4">
                <div class="card-header">
                    <div class="d-flex justify-between align-center">
                        <h3>
                            <i class="fas fa-user-plus"></i>
                            <?php echo $lang === 'ar' ? 'أحدث المستخدمين' : 'Recent Users'; ?>
                        </h3>
                        <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-sm btn-outline">
                            <?php echo trans('view_all'); ?>
                            <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_users)): ?>
                    <div class="text-center" style="padding: 40px 20px;">
                        <i class="fas fa-users" style="font-size: 3rem; color: var(--gray); margin-bottom: 15px;"></i>
                        <p class="text-gray"><?php echo $lang === 'ar' ? 'لا يوجد مستخدمين بعد' : 'No users yet'; ?></p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo $lang === 'ar' ? 'الاسم' : 'Name'; ?></th>
                                    <th><?php echo trans('email'); ?></th>
                                    <th><?php echo trans('user_type'); ?></th>
                                    <th><?php echo trans('status'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_users as $u): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                                    <td><span class="badge badge-info"><?php echo trans($u['user_type']); ?></span></td>
                                    <td>
                                        <?php
                                        $status_class = [
                                            'active' => 'success',
                                            'inactive' => 'warning',
                                            'suspended' => 'danger'
                                        ];
                                        ?>
                                        <span class="badge badge-<?php echo $status_class[$u['status']] ?? 'secondary'; ?>">
                                            <?php echo trans($u['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Bookings -->
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-between align-center">
                        <h3>
                            <i class="fas fa-calendar-check"></i>
                            <?php echo $lang === 'ar' ? 'أحدث الحجوزات' : 'Recent Bookings'; ?>
                        </h3>
                        <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="btn btn-sm btn-outline">
                            <?php echo trans('view_all'); ?>
                            <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($recent_bookings)): ?>
                    <div class="text-center" style="padding: 40px 20px;">
                        <i class="fas fa-calendar-times" style="font-size: 3rem; color: var(--gray); margin-bottom: 15px;"></i>
                        <p class="text-gray"><?php echo $lang === 'ar' ? 'لا توجد حجوزات بعد' : 'No bookings yet'; ?></p>
                    </div>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo $lang === 'ar' ? 'العميل' : 'Client'; ?></th>
                                    <th><?php echo $lang === 'ar' ? 'الخبير' : 'Expert'; ?></th>
                                    <th><?php echo trans('service_details'); ?></th>
                                    <th><?php echo trans('booking_date'); ?></th>
                                    <th><?php echo trans('total_price'); ?></th>
                                    <th><?php echo trans('booking_status'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_bookings as $booking): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($booking['client_name']); ?></strong></td>
                                    <td><strong><?php echo htmlspecialchars($booking['expert_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($lang === 'ar' ? $booking['name_ar'] : $booking['name_en']); ?></td>
                                    <td><?php echo formatDate($booking['booking_date'], $lang); ?></td>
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
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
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
        
        <?php
        $flashMessage = getFlashMessage();
        if ($flashMessage):
        ?>
        toastr.<?php echo $flashMessage['type'] === 'error' ? 'error' : 'success'; ?>(
            "<?php echo htmlspecialchars($flashMessage['message']); ?>"
        );
        <?php endif; ?>
    </script>

    <!-- Responsive JavaScript -->
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>