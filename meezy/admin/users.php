<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// Get filter parameters
$filter_role = $_GET['role'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
try {
    $sql = "
        SELECT u.*, 
               CASE 
                   WHEN u.user_type = 'client' THEN (
                       SELECT COUNT(*) 
                       FROM bookings b 
                       WHERE b.client_id = u.user_id
                   )
                   WHEN u.user_type = 'expert' THEN (
                       SELECT COUNT(*) 
                       FROM bookings b 
                       INNER JOIN experts e ON b.expert_id = e.expert_id 
                       WHERE e.user_id = u.user_id
                   )
                   ELSE 0
               END as total_bookings
        FROM users u
        WHERE u.user_type != 'admin'
    ";
    
    $params = [];
    
    // Apply filters
    if ($filter_role !== 'all') {
        $sql .= " AND u.user_type = ?";
        $params[] = $filter_role;
    }
    
    if ($filter_status !== 'all') {
        $sql .= " AND u.status = ?";
        $params[] = $filter_status;
    }
    
    if (!empty($search)) {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
        $searchTerm = "%{$search}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY u.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
    
    // Count statistics
    $total_users = count($users);
    $total_clients = count(array_filter($users, fn($u) => $u['user_type'] === 'client'));
    $total_experts = count(array_filter($users, fn($u) => $u['user_type'] === 'expert'));
    $active_users = count(array_filter($users, fn($u) => $u['status'] === 'active'));
    
} catch (PDOException $e) {
    error_log("Admin Users error: " . $e->getMessage());
    $users = [];
    $total_users = 0;
    $total_clients = 0;
    $total_experts = 0;
    $active_users = 0;
}

$pageTitle = $lang === 'ar' ? 'إدارة المستخدمين' : 'Users Management';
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
    
    <style>
        /* Filter Section */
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
        
        /* Table Enhancements */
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
        
        .table tbody tr {
            transition: all 0.2s ease;
        }
        
        .table tbody tr:hover {
            background-color: rgba(0, 108, 53, 0.03);
            transform: scale(1.01);
        }
        
        /* User Avatar */
        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 10px;
            font-size: 1rem;
        }
        
        .user-info {
            display: flex;
            align-items: center;
        }
        
        .user-details {
            display: flex;
            flex-direction: column;
        }
        
        .user-name {
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 3px;
        }
        
        .user-email {
            font-size: 0.85rem;
            color: var(--gray);
        }
        
        /* Action Buttons */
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
        
        .btn-delete {
            background: #dc3545;
            color: white;
        }
        
        /* Status Badge */
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .status-badge i {
            font-size: 0.7rem;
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
        
        /* Role Badge */
        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .role-client {
            background: rgba(23, 162, 184, 0.15);
            color: #17a2b8;
        }
        
        .role-expert {
            background: rgba(0, 166, 81, 0.15);
            color: #00a651;
        }
        
        /* Empty State */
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
        
        .empty-state h3 {
            color: var(--dark-gray);
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: var(--gray);
            margin-bottom: 20px;
        }
        
        /* Responsive */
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
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .user-avatar {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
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
                <li><a href="<?php echo SITE_URL; ?>/admin/dashboard.php"><i class="fas fa-home"></i> <?php echo trans('dashboard'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/users.php" class="active"><i class="fas fa-users"></i> <?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/experts.php"><i class="fas fa-user-tie"></i> <?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/reports.php"><i class="fas fa-chart-bar"></i> <?php echo $lang === 'ar' ? 'التقارير' : 'Reports'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/settings.php"><i class="fas fa-cog"></i> <?php echo $lang === 'ar' ? 'الإعدادات' : 'Settings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-users"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة جميع المستخدمين في المنصة' : 'Manage all platform users'; ?></p>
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
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_users; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي المستخدمين' : 'Total Users'; ?></p>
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
                    <div class="stat-icon" style="background-color: rgba(0, 166, 81, 0.1); color: #00A651;">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_experts; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $active_users; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'مستخدمين نشطين' : 'Active Users'; ?></p>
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
                                   placeholder="<?php echo $lang === 'ar' ? 'اسم، بريد، أو رقم...' : 'Name, email, or phone...'; ?>">
                        </div>
                        
                        <div class="filter-group">
                            <label>
                                <i class="fas fa-user-tag"></i>
                                <?php echo $lang === 'ar' ? 'النوع' : 'Role'; ?>
                            </label>
                            <select name="role">
                                <option value="all" <?php echo $filter_role === 'all' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'الكل' : 'All'; ?></option>
                                <option value="client" <?php echo $filter_role === 'client' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'عميل' : 'Client'; ?></option>
                                <option value="expert" <?php echo $filter_role === 'expert' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'خبير' : 'Expert'; ?></option>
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
                            <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-outline">
                                <i class="fas fa-redo"></i>
                                <?php echo $lang === 'ar' ? 'إعادة' : 'Reset'; ?>
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="table-wrapper">
                <?php if (empty($users)): ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا يوجد مستخدمين' : 'No Users Found'; ?></h3>
                    <p><?php echo $lang === 'ar' ? 'لم يتم العثور على أي مستخدمين بالمعايير المحددة' : 'No users found with the specified criteria'; ?></p>
                    <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-primary">
                        <i class="fas fa-redo"></i>
                        <?php echo $lang === 'ar' ? 'إعادة تعيين الفلاتر' : 'Reset Filters'; ?>
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th><?php echo $lang === 'ar' ? 'المستخدم' : 'User'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الهاتف' : 'Phone'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'النوع' : 'Role'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'التسجيل' : 'Joined'; ?></th>
                                <th><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                        </div>
                                        <div class="user-details">
                                            <div class="user-name"><?php echo htmlspecialchars($u['full_name']); ?></div>
                                            <div class="user-email"><?php echo htmlspecialchars($u['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($u['phone'] ?: '-'); ?></td>
                                <td>
                                    <?php if ($u['user_type'] === 'client'): ?>
                                    <span class="role-badge role-client">
                                        <i class="fas fa-user"></i>
                                        <?php echo $lang === 'ar' ? 'عميل' : 'Client'; ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="role-badge role-expert">
                                        <i class="fas fa-user-tie"></i>
                                        <?php echo $lang === 'ar' ? 'خبير' : 'Expert'; ?>
                                    </span>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo $u['total_bookings']; ?></strong></td>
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
                                    <span class="status-badge <?php echo $status_classes[$u['status']] ?? 'status-inactive'; ?>">
                                        <i class="fas <?php echo $status_icons[$u['status']] ?? 'fa-question-circle'; ?>"></i>
                                        <?php echo trans($u['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo formatDate($u['created_at'], $lang); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action btn-view" onclick="viewUser(<?php echo $u['user_id']; ?>)" title="<?php echo $lang === 'ar' ? 'عرض' : 'View'; ?>">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn-action btn-edit" onclick="editUser(<?php echo $u['user_id']; ?>)" title="<?php echo $lang === 'ar' ? 'تعديل' : 'Edit'; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn-action btn-delete" onclick="deleteUser(<?php echo $u['user_id']; ?>)" title="<?php echo $lang === 'ar' ? 'حذف' : 'Delete'; ?>">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Toastr Configuration
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        function viewUser(id) {
            // يمكن تطويرها لاحقاً لعرض تفاصيل كاملة
            window.location.href = '<?php echo SITE_URL; ?>/admin/edit-user.php?id=' + id;
        }
        
        function editUser(id) {
            window.location.href = '<?php echo SITE_URL; ?>/admin/edit-user.php?id=' + id;
        }
        
        function deleteUser(id) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'هل أنت متأكد؟' : 'Are you sure?'; ?>',
                html: '<?php echo $lang === 'ar' ? 'سيتم حذف المستخدم وجميع بياناته نهائياً!<br><strong>لن تتمكن من التراجع عن هذا الإجراء!</strong>' : 'This will permanently delete the user and all their data!<br><strong>You won\'t be able to revert this!</strong>'; ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، احذف نهائياً' : 'Yes, delete permanently'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '<?php echo SITE_URL; ?>/admin/delete-user.php',
                        method: 'POST',
                        data: { user_id: id },
                        dataType: 'json'
                    }).then(response => {
                        if (!response.success) {
                            throw new Error(response.message);
                        }
                        return response;
                    }).catch(error => {
                        Swal.showValidationMessage(
                            `<?php echo $lang === 'ar' ? 'خطأ:' : 'Error:'; ?> ${error.message || error}`
                        );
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

    <!-- Responsive JavaScript -->
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>