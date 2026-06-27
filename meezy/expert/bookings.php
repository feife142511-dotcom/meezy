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

// جلب معلومات الخبير
try {
    $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expert = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$expert) {
        $insert = $pdo->prepare("INSERT INTO experts (user_id, expert_level, created_at) VALUES (?, 'practitioner', NOW())");
        $insert->execute([$user_id]);
        
        $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $expert = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $expert_id = $expert['expert_id'];

} catch (PDOException $e) {
    error_log("Expert bookings error: " . $e->getMessage());
    redirect(SITE_URL . '/logout.php');
}

// الفلتر
$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : 'all';
$allowed_filters = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($filter, $allowed_filters)) {
    $filter = 'all';
}

// جلب الحجوزات
try {
    $query = "
        SELECT 
            b.*,
            u.full_name as client_name,
            u.profile_image as client_image,
            u.phone as client_phone,
            es.duration_minutes,
            es.price as service_price,
            s.icon,
            CASE 
                WHEN ss.name_ar IS NOT NULL THEN ss.name_ar
                ELSE s.name_ar
            END as name_ar,
            CASE 
                WHEN ss.name_en IS NOT NULL THEN ss.name_en
                ELSE s.name_en
            END as name_en
        FROM bookings b
        INNER JOIN users u ON b.client_id = u.user_id
        INNER JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        INNER JOIN services s ON es.service_id = s.service_id
        LEFT JOIN sub_services ss ON es.sub_service_id = ss.sub_service_id
        WHERE b.expert_id = ?
    ";
    
    if ($filter !== 'all') {
        $query .= " AND b.status = ?";
    }
    
    $query .= " ORDER BY b.booking_date DESC, b.booking_time DESC";
    
    $stmt = $pdo->prepare($query);
    
    if ($filter !== 'all') {
        $stmt->execute([$expert_id, $filter]);
    } else {
        $stmt->execute([$expert_id]);
    }
    
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // عدد الحجوزات حسب الحالة
    $stmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM bookings WHERE expert_id = ? GROUP BY status");
    $stmt->execute([$expert_id]);
    $status_counts = [];
    while ($row = $stmt->fetch()) {
        $status_counts[$row['status']] = $row['count'];
    }
    
} catch (PDOException $e) {
    error_log("Bookings fetch error: " . $e->getMessage());
    $bookings = [];
    $status_counts = [];
}

$pageTitle = trans('my_bookings');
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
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
                <li><a href="<?php echo SITE_URL; ?>/expert/bookings.php" class="active"><i class="fas fa-calendar-alt"></i> <?php echo trans('my_bookings'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/services.php"><i class="fas fa-briefcase"></i> <?php echo trans('my_services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/reviews.php"><i class="fas fa-star"></i> <?php echo trans('reviews'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/messages.php"><i class="fas fa-envelope"></i> <?php echo trans('messages'); ?></a></li>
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
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo trans('my_bookings'); ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة حجوزات العملاء' : 'Manage client bookings'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>&filter=<?php echo $filter; ?>" class="btn btn-outline btn-sm">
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
                            <span class="badge badge-secondary"><?php echo array_sum($status_counts); ?></span>
                        </a>
                        <a href="?filter=pending" class="filter-tab <?php echo $filter === 'pending' ? 'active' : ''; ?>">
                            <i class="fas fa-clock"></i> 
                            <?php echo trans('pending'); ?>
                            <?php if (isset($status_counts['pending']) && $status_counts['pending'] > 0): ?>
                            <span class="badge badge-warning"><?php echo $status_counts['pending']; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?filter=confirmed" class="filter-tab <?php echo $filter === 'confirmed' ? 'active' : ''; ?>">
                            <i class="fas fa-check"></i> 
                            <?php echo trans('confirmed'); ?>
                            <?php if (isset($status_counts['confirmed']) && $status_counts['confirmed'] > 0): ?>
                            <span class="badge badge-info"><?php echo $status_counts['confirmed']; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?filter=completed" class="filter-tab <?php echo $filter === 'completed' ? 'active' : ''; ?>">
                            <i class="fas fa-check-circle"></i> 
                            <?php echo trans('completed'); ?>
                            <?php if (isset($status_counts['completed']) && $status_counts['completed'] > 0): ?>
                            <span class="badge badge-success"><?php echo $status_counts['completed']; ?></span>
                            <?php endif; ?>
                        </a>
                        <a href="?filter=cancelled" class="filter-tab <?php echo $filter === 'cancelled' ? 'active' : ''; ?>">
                            <i class="fas fa-times-circle"></i> 
                            <?php echo trans('cancelled'); ?>
                            <?php if (isset($status_counts['cancelled']) && $status_counts['cancelled'] > 0): ?>
                            <span class="badge badge-danger"><?php echo $status_counts['cancelled']; ?></span>
                            <?php endif; ?>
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
                    <p class="text-gray">
                        <?php 
                        if ($filter === 'all') {
                            echo $lang === 'ar' ? 'لم تتلق أي حجوزات بعد' : 'You haven\'t received any bookings yet';
                        } else {
                            echo $lang === 'ar' ? 'لا توجد حجوزات بهذه الحالة' : 'No bookings with this status';
                        }
                        ?>
                    </p>
                    <a href="<?php echo SITE_URL; ?>/expert/services.php" class="btn btn-primary mt-3">
                        <i class="fas fa-plus"></i>
                        <?php echo $lang === 'ar' ? 'إضافة خدمة' : 'Add Service'; ?>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($bookings as $booking): ?>
                <div class="col-12 col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <!-- Client Info -->
                            <div class="d-flex align-center mb-3">
                                <img src="<?php echo !empty($booking['client_image']) ? SITE_URL . '/uploads/profiles/' . $booking['client_image'] : 'https://ui-avatars.com/api/?name=' . urlencode($booking['client_name']) . '&size=50&background=006C35&color=fff'; ?>" 
                                     alt="<?php echo htmlspecialchars($booking['client_name']); ?>"
                                     style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover; <?php echo $lang === 'ar' ? 'margin-left' : 'margin-right'; ?>: 15px;">
                                <div>
                                    <h4 style="margin: 0 0 5px 0;"><?php echo htmlspecialchars($booking['client_name']); ?></h4>
                                    <p class="text-gray" style="margin: 0; font-size: 0.875rem;">
                                        <i class="<?php echo $booking['icon']; ?>"></i>
                                        <?php echo htmlspecialchars($lang === 'ar' ? $booking['name_ar'] : $booking['name_en']); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <!-- Booking Details -->
                            <div class="mb-3">
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-calendar" style="width: 20px; color: var(--primary);"></i> 
                                    <strong><?php echo formatDate($booking['booking_date'], $lang); ?></strong>
                                </p>
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-clock" style="width: 20px; color: var(--primary);"></i> 
                                    <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                </p>
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-hourglass-half" style="width: 20px; color: var(--primary);"></i> 
                                    <?php echo $booking['duration_minutes']; ?> <?php echo $lang === 'ar' ? 'دقيقة' : 'minutes'; ?>
                                </p>
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-money-bill-wave" style="width: 20px; color: var(--primary);"></i> 
                                    <strong><?php echo formatPrice($booking['total_price'], $lang); ?></strong>
                                </p>
                                <?php if (!empty($booking['notes'])): ?>
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-sticky-note" style="width: 20px; color: var(--primary);"></i> 
                                    <small class="text-gray"><?php echo htmlspecialchars($booking['notes']); ?></small>
                                </p>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Status Badge -->
                            <div class="mb-3">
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
                                
                                <?php if ($booking['payment_status'] === 'paid'): ?>
                                <span class="badge badge-success">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo $lang === 'ar' ? 'مدفوع' : 'Paid'; ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="d-flex" style="gap: 10px;">
                                <?php if ($booking['status'] === 'pending'): ?>
                                <button class="btn btn-success btn-sm" onclick="confirmBooking(<?php echo $booking['booking_id']; ?>)" style="flex: 1;">
                                    <i class="fas fa-check"></i> 
                                    <?php echo $lang === 'ar' ? 'تأكيد' : 'Confirm'; ?>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="rejectBooking(<?php echo $booking['booking_id']; ?>)">
                                    <i class="fas fa-times"></i>
                                </button>
                                <?php elseif ($booking['status'] === 'confirmed'): ?>
                                <button class="btn btn-primary btn-sm" onclick="completeBooking(<?php echo $booking['booking_id']; ?>)" style="flex: 1;">
                                    <i class="fas fa-check-circle"></i> 
                                    <?php echo $lang === 'ar' ? 'إكمال' : 'Complete'; ?>
                                </button>
                                <a href="<?php echo SITE_URL; ?>/client/conversation.php?user_id=<?php echo $booking['client_id']; ?>" 
                                   class="btn btn-outline btn-sm">
                                    <i class="fas fa-comment"></i>
                                </a>
                                <?php else: ?>
                                <a href="<?php echo SITE_URL; ?>/expert/booking-details.php?id=<?php echo $booking['booking_id']; ?>" 
                                   class="btn btn-outline btn-sm" style="flex: 1;">
                                    <i class="fas fa-eye"></i>
                                    <?php echo $lang === 'ar' ? 'عرض التفاصيل' : 'View Details'; ?>
                                </a>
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
        
        // Display flash messages
        <?php if (isset($_SESSION['success_message'])): ?>
        toastr.success("<?php echo $_SESSION['success_message']; ?>");
        <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        toastr.error("<?php echo $_SESSION['error_message']; ?>");
        <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        function confirmBooking(id) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'تأكيد الحجز' : 'Confirm Booking'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تريد تأكيد هذا الحجز؟' : 'Do you want to confirm this booking?'; ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، تأكيد' : 'Yes, confirm'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?php echo SITE_URL; ?>/api/expert/confirm-booking.php',
                        method: 'POST',
                        data: { booking_id: id },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                toastr.success('<?php echo $lang === 'ar' ? 'تم تأكيد الحجز بنجاح' : 'Booking confirmed successfully'; ?>');
                                setTimeout(() => location.reload(), 1500);
                            } else {
                                toastr.error(response.message || '<?php echo $lang === 'ar' ? 'حدث خطأ' : 'An error occurred'; ?>');
                            }
                        },
                        error: function() {
                            toastr.error('<?php echo $lang === 'ar' ? 'خطأ في الاتصال' : 'Connection error'; ?>');
                        }
                    });
                }
            });
        }
        
        function rejectBooking(id) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'رفض الحجز' : 'Reject Booking'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تريد رفض هذا الحجز؟' : 'Do you want to reject this booking?'; ?>',
                input: 'textarea',
                inputPlaceholder: '<?php echo $lang === 'ar' ? 'سبب الرفض (اختياري)' : 'Reason for rejection (optional)'; ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، رفض' : 'Yes, reject'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?php echo SITE_URL; ?>/api/expert/reject-booking.php',
                        method: 'POST',
                        data: { 
                            booking_id: id,
                            reason: result.value || ''
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                toastr.success('<?php echo $lang === 'ar' ? 'تم رفض الحجز' : 'Booking rejected'; ?>');
                                setTimeout(() => location.reload(), 1500);
                            } else {
                                toastr.error(response.message || '<?php echo $lang === 'ar' ? 'حدث خطأ' : 'An error occurred'; ?>');
                            }
                        },
                        error: function() {
                            toastr.error('<?php echo $lang === 'ar' ? 'خطأ في الاتصال' : 'Connection error'; ?>');
                        }
                    });
                }
            });
        }
        
        function completeBooking(id) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'إكمال الحجز' : 'Complete Booking'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تم إكمال هذا الحجز؟' : 'Has this booking been completed?'; ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#007bff',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، مكتمل' : 'Yes, completed'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?php echo SITE_URL; ?>/api/expert/complete-booking.php',
                        method: 'POST',
                        data: { booking_id: id },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                toastr.success('<?php echo $lang === 'ar' ? 'تم إكمال الحجز بنجاح' : 'Booking completed successfully'; ?>');
                                setTimeout(() => location.reload(), 1500);
                            } else {
                                toastr.error(response.message || '<?php echo $lang === 'ar' ? 'حدث خطأ' : 'An error occurred'; ?>');
                            }
                        },
                        error: function() {
                            toastr.error('<?php echo $lang === 'ar' ? 'خطأ في الاتصال' : 'Connection error'; ?>');
                        }
                    });
                }
            });
        }
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>