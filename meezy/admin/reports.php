<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// Get date range filter
$date_range = $_GET['range'] ?? 'all';
$date_filter = '';
$params = [];

switch ($date_range) {
    case 'today':
        $date_filter = " AND DATE(created_at) = CURDATE()";
        break;
    case 'week':
        $date_filter = " AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        break;
    case 'month':
        $date_filter = " AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        break;
    case 'year':
        $date_filter = " AND YEAR(created_at) = YEAR(CURDATE())";
        break;
}

// Initialize all variables with default values
$total_users = 0;
$total_clients = 0;
$total_experts = 0;
$total_bookings = 0;
$paid_bookings = 0;
$total_revenue = 0;
$period_users = 0;
$period_bookings = 0;
$period_revenue = 0;
$booking_status = [];
$top_services = [];
$top_experts = [];
$recent_bookings = [];

try {
    // Overall Statistics
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type != 'admin'");
    $total_users = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'client'");
    $total_clients = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM experts");
    $total_experts = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
    $total_bookings = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings WHERE payment_status = 'paid'");
    $paid_bookings = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT SUM(total_price) FROM bookings WHERE payment_status = 'paid'");
    $total_revenue = $stmt->fetchColumn() ?: 0;
    
    // Period Statistics
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE user_type != 'admin'" . $date_filter);
    $stmt->execute($params);
    $period_users = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE 1=1" . str_replace('created_at', 'b.created_at', $date_filter));
    $stmt->execute($params);
    $period_bookings = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("SELECT SUM(total_price) FROM bookings WHERE payment_status = 'paid'" . str_replace('created_at', 'created_at', $date_filter));
    $stmt->execute($params);
    $period_revenue = $stmt->fetchColumn() ?: 0;
    
    // Booking Status Distribution
    $stmt = $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM bookings 
        GROUP BY status
    ");
    $booking_status = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    // Top Services
    $stmt = $pdo->query("
        SELECT s.name_ar, s.name_en, COUNT(b.booking_id) as bookings
        FROM services s
        LEFT JOIN expert_services es ON s.service_id = es.service_id
        LEFT JOIN bookings b ON es.expert_service_id = b.expert_service_id
        GROUP BY s.service_id
        ORDER BY bookings DESC
        LIMIT 5
    ");
    $top_services = $stmt->fetchAll();
    
    // Top Experts
    $stmt = $pdo->query("
        SELECT u.full_name, e.specialization, COUNT(b.booking_id) as bookings, 
               SUM(CASE WHEN b.payment_status = 'paid' THEN b.total_price ELSE 0 END) as revenue
        FROM experts e
        INNER JOIN users u ON e.user_id = u.user_id
        LEFT JOIN bookings b ON e.expert_id = b.expert_id
        GROUP BY e.expert_id
        ORDER BY bookings DESC
        LIMIT 5
    ");
    $top_experts = $stmt->fetchAll();
    
    // Recent Activity
    $stmt = $pdo->query("
        SELECT b.booking_id, b.created_at, b.status, b.total_price,
               uc.full_name as client_name,
               ue.full_name as expert_name
        FROM bookings b
        INNER JOIN users uc ON b.client_id = uc.user_id
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users ue ON e.user_id = ue.user_id
        ORDER BY b.created_at DESC
        LIMIT 10
    ");
    $recent_bookings = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Reports error: " . $e->getMessage());
    // Variables already initialized with default values above
}

$pageTitle = $lang === 'ar' ? 'التقارير والإحصائيات' : 'Reports & Statistics';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
    
    <style>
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
        
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            background: white;
            padding: 15px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            flex-wrap: wrap;
        }
        
        .filter-tab {
            padding: 10px 20px;
            border-radius: 8px;
            border: 2px solid var(--gray-light);
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: var(--dark-gray);
            font-weight: 600;
        }
        
        .filter-tab:hover {
            border-color: var(--primary);
            background: rgba(0, 166, 81, 0.05);
        }
        
        .filter-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .chart-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: var(--shadow);
            height: 100%;
        }
        
        .chart-header {
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--gray-light);
        }
        
        .chart-header h3 {
            margin: 0;
            color: var(--dark-gray);
        }
        
        .progress-bar-container {
            margin-bottom: 20px;
        }
        
        .progress-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        
        .progress-bar-bg {
            width: 100%;
            height: 12px;
            background: var(--gray-light);
            border-radius: 10px;
            overflow: hidden;
        }
        
        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 10px;
            transition: width 0.5s ease;
        }
        
        .activity-item {
            padding: 15px;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 3px;
        }
        
        .activity-meta {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .ranking-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 10px;
            background: var(--light-gray);
        }
        
        .ranking-position {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: var(--primary);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 15px;
        }
        
        .ranking-info {
            flex: 1;
        }
        
        .ranking-name {
            font-weight: 600;
            color: var(--dark-gray);
        }
        
        .ranking-value {
            font-size: 0.9rem;
            color: var(--gray);
        }
        
        .ranking-stat {
            font-weight: 700;
            color: var(--primary);
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <div class="admin-badge">
        <i class="fas fa-shield-alt"></i>
        <?php echo $lang === 'ar' ? 'مشرف' : 'Admin'; ?>
    </div>

    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="<?php echo SITE_URL; ?>/admin/dashboard.php"><i class="fas fa-home"></i> <?php echo trans('dashboard'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/users.php"><i class="fas fa-users"></i> <?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/experts.php"><i class="fas fa-user-tie"></i> <?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/reports.php" class="active"><i class="fas fa-chart-bar"></i> <?php echo $lang === 'ar' ? 'التقارير' : 'Reports'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/settings.php"><i class="fas fa-cog"></i> <?php echo $lang === 'ar' ? 'الإعدادات' : 'Settings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-chart-line"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'تحليل شامل لأداء المنصة' : 'Comprehensive platform performance analysis'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="?range=all" class="filter-tab <?php echo $date_range === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-infinity"></i>
                    <?php echo $lang === 'ar' ? 'الكل' : 'All Time'; ?>
                </a>
                <a href="?range=today" class="filter-tab <?php echo $date_range === 'today' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-day"></i>
                    <?php echo $lang === 'ar' ? 'اليوم' : 'Today'; ?>
                </a>
                <a href="?range=week" class="filter-tab <?php echo $date_range === 'week' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-week"></i>
                    <?php echo $lang === 'ar' ? 'هذا الأسبوع' : 'This Week'; ?>
                </a>
                <a href="?range=month" class="filter-tab <?php echo $date_range === 'month' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i>
                    <?php echo $lang === 'ar' ? 'هذا الشهر' : 'This Month'; ?>
                </a>
                <a href="?range=year" class="filter-tab <?php echo $date_range === 'year' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar"></i>
                    <?php echo $lang === 'ar' ? 'هذه السنة' : 'This Year'; ?>
                </a>
            </div>

            <!-- Overall Statistics -->
            <div class="stats-grid mb-4">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_users; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي المستخدمين' : 'Total Users'; ?></p>
                        <?php if ($date_range !== 'all'): ?>
                        <small style="color: var(--primary);">+<?php echo $period_users; ?> <?php echo $lang === 'ar' ? 'جديد' : 'new'; ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(23, 162, 184, 0.1); color: #17A2B8;">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_clients; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'العملاء' : 'Clients'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_experts; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الحجوزات' : 'Total Bookings'; ?></p>
                        <?php if ($date_range !== 'all'): ?>
                        <small style="color: var(--primary);">+<?php echo $period_bookings; ?> <?php echo $lang === 'ar' ? 'جديد' : 'new'; ?></small>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(220, 53, 69, 0.1); color: #DC3545;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $paid_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'حجوزات مدفوعة' : 'Paid Bookings'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(0, 108, 53, 0.1); color: #006C35;">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatPrice($total_revenue, $lang); ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الإيرادات' : 'Total Revenue'; ?></p>
                        <?php if ($date_range !== 'all'): ?>
                        <small style="color: var(--primary);">+<?php echo formatPrice($period_revenue, $lang); ?></small>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Booking Status -->
                <div class="col-12 col-lg-4 mb-4">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>
                                <i class="fas fa-chart-pie"></i>
                                <?php echo $lang === 'ar' ? 'حالة الحجوزات' : 'Booking Status'; ?>
                            </h3>
                        </div>
                        <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $status): ?>
                        <?php 
                        $count = $booking_status[$status] ?? 0;
                        $percentage = $total_bookings > 0 ? ($count / $total_bookings) * 100 : 0;
                        ?>
                        <div class="progress-bar-container">
                            <div class="progress-label">
                                <span><?php echo trans($status); ?></span>
                                <span><strong><?php echo $count; ?></strong> (<?php echo number_format($percentage, 1); ?>%)</span>
                            </div>
                            <div class="progress-bar-bg">
                                <div class="progress-bar-fill" style="width: <?php echo $percentage; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Top Services -->
                <div class="col-12 col-lg-4 mb-4">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>
                                <i class="fas fa-trophy"></i>
                                <?php echo $lang === 'ar' ? 'أكثر الخدمات طلباً' : 'Top Services'; ?>
                            </h3>
                        </div>
                        <?php foreach ($top_services as $index => $service): ?>
                        <div class="ranking-item">
                            <div class="ranking-position"><?php echo $index + 1; ?></div>
                            <div class="ranking-info">
                                <div class="ranking-name">
                                    <?php echo htmlspecialchars($lang === 'ar' ? $service['name_ar'] : $service['name_en']); ?>
                                </div>
                                <div class="ranking-value">
                                    <span class="ranking-stat"><?php echo $service['bookings']; ?></span>
                                    <?php echo $lang === 'ar' ? 'حجز' : 'bookings'; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Top Experts -->
                <div class="col-12 col-lg-4 mb-4">
                    <div class="chart-card">
                        <div class="chart-header">
                            <h3>
                                <i class="fas fa-star"></i>
                                <?php echo $lang === 'ar' ? 'أفضل الخبراء' : 'Top Experts'; ?>
                            </h3>
                        </div>
                        <?php foreach ($top_experts as $index => $expert): ?>
                        <div class="ranking-item">
                            <div class="ranking-position"><?php echo $index + 1; ?></div>
                            <div class="ranking-info">
                                <div class="ranking-name">
                                    <?php echo htmlspecialchars($expert['full_name']); ?>
                                </div>
                                <div class="ranking-value">
                                    <span class="ranking-stat"><?php echo $expert['bookings']; ?></span> <?php echo $lang === 'ar' ? 'حجز' : 'bookings'; ?> •
                                    <span class="ranking-stat"><?php echo formatPrice($expert['revenue'], $lang); ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-history"></i>
                        <?php echo $lang === 'ar' ? 'النشاط الأخير' : 'Recent Activity'; ?>
                    </h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <?php foreach ($recent_bookings as $booking): ?>
                    <div class="activity-item">
                        <div class="activity-icon" style="background: rgba(0, 166, 81, 0.1); color: var(--primary);">
                            <i class="fas fa-calendar-plus"></i>
                        </div>
                        <div class="activity-content">
                            <div class="activity-title">
                                <?php echo htmlspecialchars($booking['client_name']); ?>
                                →
                                <?php echo htmlspecialchars($booking['expert_name']); ?>
                            </div>
                            <div class="activity-meta">
                                #<?php echo str_pad($booking['booking_id'], 5, '0', STR_PAD_LEFT); ?> •
                                <?php echo formatPrice($booking['total_price'], $lang); ?> •
                                <?php echo trans($booking['status']); ?> •
                                <?php echo formatDate($booking['created_at'], $lang); ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>