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
$filter_date = $_GET['date'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
try {
    $sql = "
        SELECT b.*, 
               uc.full_name as client_name,
               uc.email as client_email,
               uc.phone as client_phone,
               ue.full_name as expert_name,
               e.specialization,
               COALESCE(s.name_ar, 'استشارة عامة') as service_name_ar,
               COALESCE(s.name_en, 'General Consultation') as service_name_en
        FROM bookings b
        INNER JOIN users uc ON b.client_id = uc.user_id
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users ue ON e.user_id = ue.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        WHERE 1=1
    ";
    
    $params = [];
    
    // Apply status filter
    if ($filter_status !== 'all') {
        $sql .= " AND b.status = ?";
        $params[] = $filter_status;
    }
    
    // Apply date filter
    if ($filter_date === 'today') {
        $sql .= " AND DATE(b.booking_date) = CURDATE()";
    } elseif ($filter_date === 'week') {
        $sql .= " AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    } elseif ($filter_date === 'month') {
        $sql .= " AND b.booking_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    }
    
    // Apply search
    if (!empty($search)) {
        $sql .= " AND (uc.full_name LIKE ? OR ue.full_name LIKE ? OR b.booking_id LIKE ?)";
        $searchTerm = "%{$search}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY b.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
    
    // Count statistics
    $total_bookings = count($bookings);
    $pending_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'pending'));
    $confirmed_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'confirmed'));
    $completed_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'completed'));
    $cancelled_bookings = count(array_filter($bookings, fn($b) => $b['status'] === 'cancelled'));
    
    // Calculate total revenue
    $total_revenue = array_sum(array_column(
        array_filter($bookings, fn($b) => $b['payment_status'] === 'paid'),
        'total_price'
    ));
    
} catch (PDOException $e) {
    error_log("Admin Bookings error: " . $e->getMessage());
    $bookings = [];
    $total_bookings = 0;
    $pending_bookings = 0;
    $confirmed_bookings = 0;
    $completed_bookings = 0;
    $cancelled_bookings = 0;
    $total_revenue = 0;
}

$pageTitle = $lang === 'ar' ? 'إدارة الحجوزات' : 'Bookings Management';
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
        
        .booking-id {
            font-family: monospace;
            font-weight: 700;
            color: var(--primary);
            font-size: 0.9rem;
        }
        
        .client-expert-info {
            display: flex;
            flex-direction: column;
            gap: 3px;
        }
        
        .person-name {
            font-weight: 600;
            color: var(--dark-gray);
        }
        
        .person-detail {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }
        
        .status-pending {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
        }
        
        .status-confirmed {
            background: rgba(23, 162, 184, 0.15);
            color: #17a2b8;
        }
        
        .status-completed {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }
        
        .status-cancelled {
            background: rgba(220, 53, 69, 0.15);
            color: #dc3545;
        }
        
        .payment-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .payment-paid {
            background: rgba(40, 167, 69, 0.15);
            color: #28a745;
        }
        
        .payment-pending {
            background: rgba(255, 193, 7, 0.15);
            color: #ffc107;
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
            white-space: nowrap;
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
        
        .btn-cancel {
            background: #dc3545;
            color: white;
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
        
        .price-highlight {
            font-weight: 700;
            color: var(--primary);
            font-size: 1rem;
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
                <li><a href="<?php echo SITE_URL; ?>/admin/experts.php"><i class="fas fa-user-tie"></i> <?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="active"><i class="fas fa-calendar-alt"></i> <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></a></li>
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
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة جميع الحجوزات في المنصة' : 'Manage all platform bookings'; ?></p>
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
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الحجوزات' : 'Total Bookings'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $pending_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'معلقة' : 'Pending'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(23, 162, 184, 0.1); color: #17A2B8;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $confirmed_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'مؤكدة' : 'Confirmed'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $completed_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'مكتملة' : 'Completed'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(220, 53, 69, 0.1); color: #DC3545;">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $cancelled_bookings; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'ملغية' : 'Cancelled'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(0, 166, 81, 0.1); color: #00A651;">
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
                                   placeholder="<?php echo $lang === 'ar' ? 'رقم الحجز، اسم العميل أو الخبير...' : 'Booking ID, client or expert name...'; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>
                                <i class="fas fa-flag"></i>
                                <?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?>
                            </label>
                            <select name="status">
                                <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'الكل' : 'All'; ?></option>
                                <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'معلقة' : 'Pending'; ?></option>
                                <option value="confirmed" <?php echo $filter_status === 'confirmed' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'مؤكدة' : 'Confirmed'; ?></option>
                                <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'مكتملة' : 'Completed'; ?></option>
                                <option value="cancelled" <?php echo $filter_status === 'cancelled' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'ملغية' : 'Cancelled'; ?></option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label>
                                <i class="fas fa-calendar"></i>
                                <?php echo $lang === 'ar' ? 'التاريخ' : 'Date'; ?>
                            </label>
                            <select name="date">
                                <option value="all" <?php echo $filter_date === 'all' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'الكل' : 'All'; ?></option>
                                <option value="today" <?php echo $filter_date === 'today' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'اليوم' : 'Today'; ?></option>
                                <option value="week" <?php echo $filter_date === 'week' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'هذا الأسبوع' : 'This Week'; ?></option>
                                <option value="month" <?php echo $filter_date === 'month' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'هذا الشهر' : 'This Month'; ?></option>
                            </select>
                        </div>
                        
                        <div class="filter-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i>
                                <?php echo $lang === 'ar' ? 'تطبيق' : 'Filter'; ?>
                            </button>
                            <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="btn btn-outline">
                                <i class="fas fa-redo"></i>
                                <?php echo $lang === 'ar' ? 'إعادة' : 'Reset'; ?>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Bookings Table -->
            <div class="table-wrapper">
                <?php if (empty($bookings)): ?>
                <div class="empty-state">
                    <i class="fas fa-calendar-times"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد حجوزات' : 'No Bookings Found'; ?></h3>
                    <p><?php echo $lang === 'ar' ? 'لم يتم العثور على أي حجوزات بالمعايير المحددة' : 'No bookings found with the specified criteria'; ?></p>
                    <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="btn btn-primary">
                        <i class="fas fa-redo"></i>
                        <?php echo $lang === 'ar' ? 'إعادة تعيين الفلاتر' : 'Reset Filters'; ?>
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><?php echo $lang === 'ar' ? 'رقم الحجز' : 'Booking ID'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'العميل' : 'Client'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الخبير' : 'Expert'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الخدمة' : 'Service'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'التاريخ' : 'Date'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'المبلغ' : 'Amount'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>
                                    <span class="booking-id">#<?php echo str_pad($booking['booking_id'], 5, '0', STR_PAD_LEFT); ?></span>
                                </td>
                                <td>
                                    <div class="client-expert-info">
                                        <span class="person-name"><?php echo htmlspecialchars($booking['client_name']); ?></span>
                                        <span class="person-detail"><?php echo htmlspecialchars($booking['client_email']); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="client-expert-info">
                                        <span class="person-name"><?php echo htmlspecialchars($booking['expert_name']); ?></span>
                                        <span class="person-detail"><?php echo htmlspecialchars($booking['specialization'] ?: '-'); ?></span>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($lang === 'ar' ? $booking['service_name_ar'] : $booking['service_name_en']); ?></td>
                                <td>
                                    <div class="client-expert-info">
                                        <span class="person-name"><?php echo formatDate($booking['booking_date'], $lang); ?></span>
                                        <span class="person-detail"><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <div class="client-expert-info">
                                        <span class="price-highlight"><?php echo formatPrice($booking['total_price'], $lang); ?></span>
                                        <span class="payment-badge payment-<?php echo $booking['payment_status']; ?>">
                                            <?php echo $booking['payment_status'] === 'paid' ? ($lang === 'ar' ? 'مدفوع' : 'Paid') : ($lang === 'ar' ? 'معلق' : 'Pending'); ?>
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                    $status_classes = [
                                        'pending' => 'status-pending',
                                        'confirmed' => 'status-confirmed',
                                        'completed' => 'status-completed',
                                        'cancelled' => 'status-cancelled'
                                    ];
                                    $status_icons = [
                                        'pending' => 'fa-clock',
                                        'confirmed' => 'fa-check-circle',
                                        'completed' => 'fa-calendar-check',
                                        'cancelled' => 'fa-times-circle'
                                    ];
                                    ?>
                                    <span class="status-badge <?php echo $status_classes[$booking['status']] ?? 'status-pending'; ?>">
                                        <i class="fas <?php echo $status_icons[$booking['status']] ?? 'fa-question-circle'; ?>"></i>
                                        <?php echo trans($booking['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-view" onclick="viewBooking(<?php echo $booking['booking_id']; ?>)" title="<?php echo $lang === 'ar' ? 'عرض' : 'View'; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($booking['status'] === 'pending'): ?>
                                        <button class="btn-action btn-edit" onclick="confirmBooking(<?php echo $booking['booking_id']; ?>)" title="<?php echo $lang === 'ar' ? 'تأكيد' : 'Confirm'; ?>">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <?php endif; ?>
                                        <?php if (in_array($booking['status'], ['pending', 'confirmed'])): ?>
                                        <button class="btn-action btn-cancel" onclick="cancelBooking(<?php echo $booking['booking_id']; ?>)" title="<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>">
                                            <i class="fas fa-times"></i>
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
        
        function viewBooking(id) {
            window.location.href = '<?php echo SITE_URL; ?>/admin/booking-details.php?id=' + id;
        }
        
        function confirmBooking(id) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'تأكيد الحجز' : 'Confirm Booking'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تريد تأكيد هذا الحجز؟' : 'Do you want to confirm this booking?'; ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، أكد' : 'Yes, confirm'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '<?php echo SITE_URL; ?>/admin/update-booking-status.php',
                        method: 'POST',
                        data: { booking_id: id, status: 'confirmed' },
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
        
        function cancelBooking(id) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'إلغاء الحجز' : 'Cancel Booking'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تريد إلغاء هذا الحجز؟' : 'Do you want to cancel this booking?'; ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، ألغِ' : 'Yes, cancel'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'رجوع' : 'Back'; ?>',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '<?php echo SITE_URL; ?>/admin/update-booking-status.php',
                        method: 'POST',
                        data: { booking_id: id, status: 'cancelled' },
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