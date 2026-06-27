<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// Get filter parameters
$filter_status = $_GET['status'] ?? 'all';
$filter_specialization = $_GET['specialization'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
try {
    $sql = "
        SELECT e.*, 
               u.full_name,
               u.email,
               u.phone,
               u.status as user_status,
               u.created_at,
               (SELECT COUNT(*) FROM bookings b WHERE b.expert_id = e.expert_id) as total_bookings,
               (SELECT COUNT(*) FROM reviews r WHERE r.expert_id = e.expert_id) as total_reviews,
               (SELECT AVG(rating) FROM reviews r WHERE r.expert_id = e.expert_id) as avg_rating,
               (SELECT SUM(total_price) FROM bookings b WHERE b.expert_id = e.expert_id AND b.payment_status = 'paid') as total_earnings
        FROM experts e
        INNER JOIN users u ON e.user_id = u.user_id
        WHERE 1=1
    ";
    
    $params = [];
    
    // Apply status filter
    if ($filter_status !== 'all') {
        $sql .= " AND u.status = ?";
        $params[] = $filter_status;
    }
    
    // Apply specialization filter
    if ($filter_specialization !== 'all') {
        $sql .= " AND e.specialization LIKE ?";
        $params[] = "%{$filter_specialization}%";
    }
    
    // Apply search
    if (!empty($search)) {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR e.specialization LIKE ?)";
        $searchTerm = "%{$search}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY e.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $experts = $stmt->fetchAll();
    
    // Count statistics
    $total_experts = count($experts);
    $active_experts = count(array_filter($experts, fn($e) => $e['user_status'] === 'active'));
    $inactive_experts = count(array_filter($experts, fn($e) => $e['user_status'] === 'inactive'));
    $suspended_experts = count(array_filter($experts, fn($e) => $e['user_status'] === 'suspended'));
    
    // Calculate totals
    $total_bookings = array_sum(array_column($experts, 'total_bookings'));
    $total_revenue = array_sum(array_filter(array_column($experts, 'total_earnings')));
    
    // Get all specializations for filter
    $stmt = $pdo->query("SELECT DISTINCT specialization FROM experts WHERE specialization IS NOT NULL AND specialization != '' ORDER BY specialization");
    $specializations = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    error_log("Admin Experts error: " . $e->getMessage());
    $experts = [];
    $total_experts = 0;
    $active_experts = 0;
    $inactive_experts = 0;
    $suspended_experts = 0;
    $total_bookings = 0;
    $total_revenue = 0;
    $specializations = [];
}

$pageTitle = $lang === 'ar' ? 'إدارة الخبراء' : 'Experts Management';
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    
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
        
        .filter-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }
        
        .filter-row {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 200px;
        }
        
        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-gray);
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 10px 15px;
            border: 1px solid var(--gray-light);
            border-radius: 8px;
            font-size: 0.95rem;
        }
        
        .filter-actions {
            display: flex;
            gap: 10px;
        }
        
        .table-wrapper {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: var(--shadow);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }
        
        .table thead {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }
        
        .table thead th {
            padding: 18px 15px;
            text-align: <?php echo $lang === 'ar' ? 'right' : 'left'; ?>;
            font-weight: 600;
            font-size: 0.95rem;
            white-space: nowrap;
        }
        
        .table tbody td {
            padding: 15px;
            text-align: <?php echo $lang === 'ar' ? 'right' : 'left'; ?>;
            border-bottom: 1px solid var(--gray-light);
            vertical-align: middle;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0, 108, 53, 0.03);
        }
        
        .expert-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 12px;
            font-size: 1.2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .expert-info {
            display: flex;
            align-items: center;
        }
        
        .expert-details {
            display: flex;
            flex-direction: column;
        }
        
        .expert-name {
            font-weight: 700;
            color: var(--dark-gray);
            margin-bottom: 3px;
            font-size: 1rem;
        }
        
        .expert-email {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .specialization-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            background: rgba(0, 166, 81, 0.1);
            color: var(--primary);
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-active {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }
        
        .status-inactive {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .status-suspended {
            background: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }
        
        .rating-display {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .rating-stars {
            color: #ffc107;
            font-size: 0.9rem;
        }
        
        .rating-value {
            font-weight: 600;
            color: var(--dark-gray);
        }
        
        .rating-count {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .stat-number {
            font-weight: 700;
            color: var(--dark-gray);
            font-size: 0.95rem;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .btn-action {
            padding: 8px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 0.875rem;
        }
        
        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .btn-view {
            background: #17a2b8;
            color: white;
        }
        
        .btn-edit {
            background: #ffc107;
            color: var(--dark-gray);
        }
        
        .btn-toggle {
            background: #28a745;
            color: white;
        }
        
        .btn-toggle.suspend {
            background: #dc3545;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: var(--gray);
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        @media (max-width: 767px) {
            .filter-row {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .filter-actions {
                width: 100%;
            }
            
            .filter-actions .btn {
                flex: 1;
            }
            
            .expert-avatar {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
            }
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
                <li><a href="<?php echo SITE_URL; ?>/admin/experts.php" class="active"><i class="fas fa-user-tie"></i> <?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/reports.php"><i class="fas fa-chart-bar"></i> <?php echo $lang === 'ar' ? 'التقارير' : 'Reports'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/settings.php"><i class="fas fa-cog"></i> <?php echo $lang === 'ar' ? 'الإعدادات' : 'Settings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-user-tie"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة جميع الخبراء في المنصة' : 'Manage all platform experts'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <!-- Statistics -->
            <div class="stats-grid mb-4">
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(0, 166, 81, 0.1); color: #00A651;">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_experts; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الخبراء' : 'Total Experts'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $active_experts; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'خبراء نشطين' : 'Active Experts'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                        <i class="fas fa-pause-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $inactive_experts; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'غير نشطين' : 'Inactive'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(220, 53, 69, 0.1); color: #DC3545;">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $suspended_experts; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'معلقين' : 'Suspended'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(23, 162, 184, 0.1); color: #17A2B8;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الحجوزات' : 'Total Bookings'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(0, 108, 53, 0.1); color: #006C35;">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo formatPrice($total_revenue, $lang); ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الإيرادات' : 'Total Revenue'; ?></p>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="filter-section">
                <form method="GET" action="">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label>
                                <i class="fas fa-search"></i>
                                <?php echo $lang === 'ar' ? 'بحث' : 'Search'; ?>
                            </label>
                            <input type="text" 
                                   name="search" 
                                   value="<?php echo htmlspecialchars($search); ?>" 
                                   placeholder="<?php echo $lang === 'ar' ? 'اسم، بريد، أو تخصص...' : 'Name, email, or specialization...'; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>
                                <i class="fas fa-briefcase"></i>
                                <?php echo $lang === 'ar' ? 'التخصص' : 'Specialization'; ?>
                            </label>
                            <select name="specialization">
                                <option value="all" <?php echo $filter_specialization === 'all' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'الكل' : 'All'; ?></option>
                                <?php foreach ($specializations as $spec): ?>
                                <option value="<?php echo htmlspecialchars($spec); ?>" <?php echo $filter_specialization === $spec ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($spec); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>
                                <i class="fas fa-toggle-on"></i>
                                <?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?>
                            </label>
                            <select name="status">
                                <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'الكل' : 'All'; ?></option>
                                <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'نشط' : 'Active'; ?></option>
                                <option value="inactive" <?php echo $filter_status === 'inactive' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'غير نشط' : 'Inactive'; ?></option>
                                <option value="suspended" <?php echo $filter_status === 'suspended' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'معلق' : 'Suspended'; ?></option>
                            </select>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i>
                                <?php echo $lang === 'ar' ? 'تطبيق' : 'Filter'; ?>
                            </button>
                            <a href="<?php echo SITE_URL; ?>/admin/experts.php" class="btn btn-outline">
                                <i class="fas fa-redo"></i>
                                <?php echo $lang === 'ar' ? 'إعادة' : 'Reset'; ?>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Experts Table -->
            <div class="table-wrapper">
                <?php if (empty($experts)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-tie"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا يوجد خبراء' : 'No Experts Found'; ?></h3>
                    <p><?php echo $lang === 'ar' ? 'لم يتم العثور على أي خبراء بالمعايير المحددة' : 'No experts found with the specified criteria'; ?></p>
                    <a href="<?php echo SITE_URL; ?>/admin/experts.php" class="btn btn-primary">
                        <i class="fas fa-redo"></i>
                        <?php echo $lang === 'ar' ? 'إعادة تعيين الفلاتر' : 'Reset Filters'; ?>
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><?php echo $lang === 'ar' ? 'الخبير' : 'Expert'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'التخصص' : 'Specialization'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'التقييم' : 'Rating'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الأرباح' : 'Earnings'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($experts as $expert): ?>
                            <tr>
                                <td>
                                    <div class="expert-info">
                                        <div class="expert-avatar">
                                            <?php echo strtoupper(substr($expert['full_name'], 0, 1)); ?>
                                        </div>
                                        <div class="expert-details">
                                            <div class="expert-name"><?php echo htmlspecialchars($expert['full_name']); ?></div>
                                            <div class="expert-email"><?php echo htmlspecialchars($expert['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($expert['specialization']): ?>
                                    <span class="specialization-badge">
                                        <i class="fas fa-briefcase"></i>
                                        <?php echo htmlspecialchars($expert['specialization']); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-gray">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($expert['total_reviews'] > 0): ?>
                                    <div class="rating-display">
                                        <span class="rating-stars">
                                            <?php 
                                            $rating = round($expert['avg_rating'], 1);
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo $i <= $rating ? '★' : '☆';
                                            }
                                            ?>
                                        </span>
                                        <span class="rating-value"><?php echo number_format($rating, 1); ?></span>
                                        <span class="rating-count">(<?php echo $expert['total_reviews']; ?>)</span>
                                    </div>
                                    <?php else: ?>
                                    <span class="text-gray"><?php echo $lang === 'ar' ? 'لا يوجد تقييمات' : 'No reviews'; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="stat-number"><?php echo $expert['total_bookings']; ?></span>
                                </td>
                                <td>
                                    <span class="stat-number" style="color: var(--primary);">
                                        <?php echo formatPrice($expert['total_earnings'] ?: 0, $lang); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    $status_classes = [
                                        'active' => 'status-active',
                                        'inactive' => 'status-inactive',
                                        'suspended' => 'status-suspended'
                                    ];
                                    $status_icons = [
                                        'active' => 'fa-check-circle',
                                        'inactive' => 'fa-pause-circle',
                                        'suspended' => 'fa-ban'
                                    ];
                                    ?>
                                    <span class="status-badge <?php echo $status_classes[$expert['user_status']] ?? 'status-inactive'; ?>">
                                        <i class="fas <?php echo $status_icons[$expert['user_status']] ?? 'fa-question-circle'; ?>"></i>
                                        <?php echo trans($expert['user_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-view" onclick="viewExpert(<?php echo $expert['expert_id']; ?>)" title="<?php echo $lang === 'ar' ? 'عرض' : 'View'; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn-action btn-edit" onclick="editExpert(<?php echo $expert['user_id']; ?>)" title="<?php echo $lang === 'ar' ? 'تعديل' : 'Edit'; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($expert['user_status'] === 'active'): ?>
                                        <button class="btn-action btn-toggle suspend" onclick="toggleStatus(<?php echo $expert['user_id']; ?>, 'suspended')" title="<?php echo $lang === 'ar' ? 'تعليق' : 'Suspend'; ?>">
                                            <i class="fas fa-ban"></i>
                                        </button>
                                        <?php else: ?>
                                        <button class="btn-action btn-toggle" onclick="toggleStatus(<?php echo $expert['user_id']; ?>, 'active')" title="<?php echo $lang === 'ar' ? 'تفعيل' : 'Activate'; ?>">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        function viewExpert(id) {
            window.location.href = '<?php echo SITE_URL; ?>/admin/expert-details.php?id=' + id;
        }
        
        function editExpert(userId) {
            window.location.href = '<?php echo SITE_URL; ?>/admin/edit-user.php?id=' + userId;
        }
        
        function toggleStatus(userId, newStatus) {
            const statusText = {
                'active': '<?php echo $lang === 'ar' ? 'تفعيل' : 'activate'; ?>',
                'suspended': '<?php echo $lang === 'ar' ? 'تعليق' : 'suspend'; ?>'
            };
            
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'تأكيد العملية' : 'Confirm Action'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تريد ' : 'Do you want to '; ?>' + statusText[newStatus] + ' <?php echo $lang === 'ar' ? 'هذا الخبير؟' : ' this expert?'; ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: newStatus === 'active' ? '#28a745' : '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم' : 'Yes'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '<?php echo SITE_URL; ?>/admin/toggle-user-status.php',
                        method: 'POST',
                        data: { user_id: userId, status: newStatus },
                        dataType: 'json'
                    }).then(response => {
                        if (!response.success) {
                            throw new Error(response.message);
                        }
                        return response;
                    }).catch(error => {
                        Swal.showValidationMessage(`<?php echo $lang === 'ar' ? 'خطأ:' : 'Error:'; ?> ${error.message || error}`);
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {
                    toastr.success(result.value.message);
                    setTimeout(() => location.reload(), 1500);
                }
            });
        }
    </script>

    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>