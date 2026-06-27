<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية العميل
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php');
}

if ($_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/index.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();
$user_id = $user['user_id'];

// جلب جميع الحجوزات
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where_clause = "b.client_id = ?";
$params = [$user_id];

if ($filter === 'upcoming') {
    $where_clause .= " AND b.status IN ('pending', 'confirmed') AND b.booking_date >= CURDATE()";
} elseif ($filter === 'completed') {
    $where_clause .= " AND b.status = 'completed'";
} elseif ($filter === 'cancelled') {
    $where_clause .= " AND b.status = 'cancelled'";
}

try {
    // FIXED QUERY - إصلاح الاستعلام فقط
    $stmt = $pdo->prepare("
        SELECT b.*, 
               u.full_name as expert_name,
               u.profile_image,
               COALESCE(s.name_ar, 'استشارة عامة') as name_ar,
               COALESCE(s.name_en, 'General Consultation') as name_en,
               COALESCE(s.icon, 'fas fa-comments') as icon
        FROM bookings b
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users u ON e.user_id = u.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        WHERE $where_clause
        ORDER BY b.created_at DESC
    ");
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Bookings error: " . $e->getMessage());
    $bookings = [];
}

$pageTitle = trans('my_bookings');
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
                    <a href="<?php echo SITE_URL; ?>/client/bookings.php" class="active">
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
                    <h1><?php echo trans('my_bookings'); ?></h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة جميع حجوزاتك' : 'Manage all your bookings'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <!-- Filter Tabs -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="filter-tabs">
                        <a href="?filter=all" class="filter-tab <?php echo $filter === 'all' ? 'active' : ''; ?>">
                            <i class="fas fa-list"></i>
                            <?php echo $lang === 'ar' ? 'الكل' : 'All'; ?>
                        </a>
                        <a href="?filter=upcoming" class="filter-tab <?php echo $filter === 'upcoming' ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i>
                            <?php echo $lang === 'ar' ? 'القادمة' : 'Upcoming'; ?>
                        </a>
                        <a href="?filter=completed" class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">
                            <i class="fas fa-check-circle"></i>
                            <?php echo $lang === 'ar' ? 'المكتملة' : 'Completed'; ?>
                        </a>
                        <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">
                            <i class="fas fa-times-circle"></i>
                            <?php echo $lang === 'ar' ? 'الملغاة' : 'Cancelled'; ?>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Bookings List -->
            <?php if (empty($bookings)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <i class="fas fa-calendar-times" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد حجوزات' : 'No Bookings'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تقم بأي حجوزات بعد' : 'You haven\'t made any bookings yet'; ?></p>
                    <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-primary mt-3">
                        <i class="fas fa-search"></i>
                        <?php echo trans('browse_experts'); ?>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($bookings as $booking): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-center mb-3">
                                <img src="<?php echo SITE_URL . '/uploads/profiles/' . ($booking['profile_image'] ?: 'default-avatar.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($booking['expert_name']); ?>"
                                     style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; <?php echo $lang === 'ar' ? 'margin-left' : 'margin-right'; ?>: 15px;"
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($booking['expert_name']); ?>&size=100&background=006C35&color=fff'">
                                <div>
                                    <h4 style="margin: 0 0 5px 0;"><?php echo htmlspecialchars($booking['expert_name']); ?></h4>
                                    <p class="text-gray" style="margin: 0; font-size: 0.875rem;">
                                        <i class="<?php echo $booking['icon']; ?>"></i>
                                        <?php echo htmlspecialchars($lang === 'ar' ? $booking['name_ar'] : $booking['name_en']); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <p style="margin: 5px 0;">
                                    <i class="fas fa-calendar"></i>
                                    <strong><?php echo formatDate($booking['booking_date'], $lang); ?></strong>
                                </p>
                                <p style="margin: 5px 0;">
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                </p>
                                <p style="margin: 5px 0;">
                                    <i class="fas fa-hourglass-half"></i>
                                    <?php echo $booking['duration_minutes']; ?> <?php echo $lang === 'ar' ? 'دقيقة' : 'minutes'; ?>
                                </p>
                                <p style="margin: 5px 0;">
                                    <i class="fas fa-dollar-sign"></i>
                                    <strong><?php echo formatPrice($booking['total_price'], $lang); ?></strong>
                                </p>
                            </div>
                            
                            <div class="mb-3">
                                <?php
                                $status_class = [
                                    'pending' => 'warning',
                                    'confirmed' => 'info',
                                    'completed' => 'success',
                                    'cancelled' => 'danger'
                                ];
                                $payment_class = [
                                    'pending' => 'warning',
                                    'paid' => 'success',
                                    'refunded' => 'info'
                                ];
                                ?>
                                <span class="badge badge-<?php echo $status_class[$booking['status']] ?? 'secondary'; ?>">
                                    <?php echo trans($booking['status']); ?>
                                </span>
                                <span class="badge badge-<?php echo $payment_class[$booking['payment_status']] ?? 'secondary'; ?>">
                                    <?php echo trans($booking['payment_status']); ?>
                                </span>
                            </div>
                            
                            <div class="d-flex" style="gap: 10px;">
                                <a href="<?php echo SITE_URL; ?>/client/booking-details.php?id=<?php echo $booking['booking_id']; ?>" 
                                   class="btn btn-outline btn-sm" style="flex: 1;">
                                    <?php echo trans('view_details'); ?>
                                </a>
                                
                                <?php if ($booking['status'] === 'pending'): ?>
                                <button class="btn btn-danger btn-sm" onclick="cancelBooking(<?php echo $booking['booking_id']; ?>)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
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
        
        function cancelBooking(bookingId) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'هل أنت متأكد؟' : 'Are you sure?'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تريد إلغاء هذا الحجز؟' : 'Do you want to cancel this booking?'; ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، إلغاء' : 'Yes, cancel'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'لا' : 'No'; ?>'
            }).then((result) => {
                if (result.isConfirmed) {
                    // AJAX call to cancel booking
                    $.ajax({
                        url: '<?php echo SITE_URL; ?>/api/cancel-booking.php',
                        method: 'POST',
                        data: { booking_id: bookingId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                toastr.success('<?php echo $lang === 'ar' ? 'تم إلغاء الحجز بنجاح' : 'Booking cancelled successfully'; ?>');
                                setTimeout(() => location.reload(), 1500);
                            } else {
                                toastr.error(response.message || '<?php echo $lang === 'ar' ? 'حدث خطأ' : 'An error occurred'; ?>');
                            }
                        },
                        error: function() {
                            toastr.error('<?php echo $lang === 'ar' ? 'حدث خطأ. يرجى المحاولة مرة أخرى' : 'An error occurred. Please try again'; ?>');
                        }
                    });
                }
            });
        }
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>