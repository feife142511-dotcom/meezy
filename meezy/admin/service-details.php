<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// Get filter parameters
$search = $_GET['search'] ?? '';

// Build query
try {
    $sql = "
        SELECT s.*, 
               (SELECT COUNT(*) FROM expert_services es WHERE es.service_id = s.service_id) as total_experts,
               (SELECT COUNT(*) FROM bookings b 
                INNER JOIN expert_services es ON b.expert_service_id = es.expert_service_id 
                WHERE es.service_id = s.service_id) as total_bookings
        FROM services s
        WHERE 1=1
    ";
    
    $params = [];
    
    // Apply search
    if (!empty($search)) {
        $sql .= " AND (s.name_ar LIKE ? OR s.name_en LIKE ? OR s.description_ar LIKE ? OR s.description_en LIKE ?)";
        $searchTerm = "%{$search}%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY s.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $services = $stmt->fetchAll();
    
    // Count statistics
    $total_services = count($services);
    $total_experts_all = array_sum(array_column($services, 'total_experts'));
    $total_bookings_all = array_sum(array_column($services, 'total_bookings'));
    
} catch (PDOException $e) {
    error_log("Admin Services error: " . $e->getMessage());
    $services = [];
    $total_services = 0;
    $total_experts_all = 0;
    $total_bookings_all = 0;
}

$pageTitle = $lang === 'ar' ? 'إدارة الخدمات' : 'Services Management';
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
        
        .search-add-section {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .search-box {
            flex: 1;
            min-width: 300px;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 45px 12px 20px;
            border: 2px solid var(--gray-light);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .search-box input:focus {
            border-color: var(--primary);
            outline: none;
            box-shadow: 0 0 0 3px rgba(0, 108, 53, 0.1);
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box i {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
        }
        
        body.ltr .search-box i {
            right: auto;
            left: 15px;
        }
        
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .service-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            position: relative;
        }
        
        .service-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .service-icon-wrapper {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 40px 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .service-icon-wrapper::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        }
        
        .service-icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            position: relative;
            z-index: 1;
        }
        
        .service-icon i {
            font-size: 2.5rem;
            color: white;
        }
        
        .service-content {
            padding: 25px;
        }
        
        .service-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark-gray);
            margin-bottom: 10px;
            min-height: 60px;
            display: flex;
            align-items: center;
        }
        
        .service-description {
            color: var(--gray);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 20px;
            min-height: 75px;
        }
        
        .service-stats {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--light-gray);
            border-radius: 10px;
        }
        
        .service-stat {
            flex: 1;
            text-align: center;
        }
        
        .service-stat-value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            display: block;
        }
        
        .service-stat-label {
            font-size: 0.85rem;
            color: var(--gray);
            display: block;
            margin-top: 5px;
        }
        
        .service-actions {
            display: flex;
            gap: 10px;
        }
        
        .service-actions .btn {
            flex: 1;
        }
        
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
        }
        
        .empty-state i {
            font-size: 5rem;
            color: var(--gray);
            margin-bottom: 25px;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            font-size: 1.5rem;
            color: var(--dark-gray);
            margin-bottom: 15px;
        }
        
        .empty-state p {
            color: var(--gray);
            margin-bottom: 25px;
        }
        
        @media (max-width: 767px) {
            .search-add-section {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
                min-width: 100%;
            }
            
            .services-grid {
                grid-template-columns: 1fr;
            }
            
            .service-stats {
                flex-direction: column;
                gap: 10px;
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
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php" class="active"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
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
                        <i class="fas fa-briefcase"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة جميع الخدمات في المنصة' : 'Manage all platform services'; ?></p>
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
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_services; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الخدمات' : 'Total Services'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(23, 162, 184, 0.1); color: #17A2B8;">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_experts_all; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'خبراء يقدمون الخدمات' : 'Experts Offering'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $total_bookings_all; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'إجمالي الحجوزات' : 'Total Bookings'; ?></p>
                    </div>
                </div>
            </div>

            <!-- Search & Add Section -->
            <div class="search-add-section">
                <div class="search-box">
                    <form method="GET" action="">
                        <input type="text" 
                               name="search" 
                               value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="<?php echo $lang === 'ar' ? 'ابحث عن خدمة...' : 'Search for a service...'; ?>">
                        <i class="fas fa-search"></i>
                    </form>
                </div>
                <button class="btn btn-primary" onclick="addService()" style="white-space: nowrap;">
                    <i class="fas fa-plus"></i>
                    <?php echo $lang === 'ar' ? 'إضافة خدمة جديدة' : 'Add New Service'; ?>
                </button>
            </div>

            <!-- Services Grid -->
            <?php if (empty($services)): ?>
            <div class="empty-state">
                <i class="fas fa-briefcase"></i>
                <h3><?php echo $lang === 'ar' ? 'لا توجد خدمات' : 'No Services Found'; ?></h3>
                <p><?php echo $lang === 'ar' ? 'لم يتم العثور على أي خدمات. ابدأ بإضافة خدمة جديدة!' : 'No services found. Start by adding a new service!'; ?></p>
                <button class="btn btn-primary btn-lg" onclick="addService()">
                    <i class="fas fa-plus"></i>
                    <?php echo $lang === 'ar' ? 'إضافة أول خدمة' : 'Add First Service'; ?>
                </button>
            </div>
            <?php else: ?>
            <div class="services-grid">
                <?php foreach ($services as $service): ?>
                <div class="service-card">
                    <div class="service-icon-wrapper">
                        <div class="service-icon">
                            <i class="fas fa-<?php echo $service['icon'] ?: 'briefcase'; ?>"></i>
                        </div>
                    </div>
                    
                    <div class="service-content">
                        <h3 class="service-title">
                            <?php echo htmlspecialchars($lang === 'ar' ? $service['name_ar'] : $service['name_en']); ?>
                        </h3>
                        
                        <p class="service-description">
                            <?php 
                            $desc = $lang === 'ar' ? $service['description_ar'] : $service['description_en'];
                            echo htmlspecialchars(mb_substr($desc, 0, 100)) . (mb_strlen($desc) > 100 ? '...' : ''); 
                            ?>
                        </p>
                        
                        <div class="service-stats">
                            <div class="service-stat">
                                <span class="service-stat-value"><?php echo $service['total_experts']; ?></span>
                                <span class="service-stat-label">
                                    <i class="fas fa-user-tie"></i>
                                    <?php echo $lang === 'ar' ? 'خبير' : 'Expert'; ?>
                                </span>
                            </div>
                            <div class="service-stat">
                                <span class="service-stat-value"><?php echo $service['total_bookings']; ?></span>
                                <span class="service-stat-label">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo $lang === 'ar' ? 'حجز' : 'Booking'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="service-actions">
                            <button class="btn btn-outline btn-sm" onclick="viewService(<?php echo $service['service_id']; ?>)">
                                <i class="fas fa-eye"></i>
                                <?php echo $lang === 'ar' ? 'عرض' : 'View'; ?>
                            </button>
                            <button class="btn btn-primary btn-sm" onclick="editService(<?php echo $service['service_id']; ?>)">
                                <i class="fas fa-edit"></i>
                                <?php echo $lang === 'ar' ? 'تعديل' : 'Edit'; ?>
                            </button>
                            <button class="btn btn-danger btn-sm" onclick="deleteService(<?php echo $service['service_id']; ?>)">
                                <i class="fas fa-trash"></i>
                                <?php echo $lang === 'ar' ? 'حذف' : 'Delete'; ?>
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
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
        
        function addService() {
            window.location.href = '<?php echo SITE_URL; ?>/admin/add-service.php';
        }
        
        function viewService(id) {
            window.location.href = '<?php echo SITE_URL; ?>/admin/service-details.php?id=' + id;
        }
        
        function editService(id) {
            window.location.href = '<?php echo SITE_URL; ?>/admin/edit-service.php?id=' + id;
        }
        
        function deleteService(id) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'هل أنت متأكد؟' : 'Are you sure?'; ?>',
                html: '<?php echo $lang === 'ar' ? 'سيتم حذف الخدمة نهائياً!<br><strong>هل تريد المتابعة؟</strong>' : 'This will permanently delete the service!<br><strong>Continue?</strong>'; ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، احذف' : 'Yes, delete'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '<?php echo SITE_URL; ?>/admin/delete-service.php',
                        method: 'POST',
                        data: { service_id: id },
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