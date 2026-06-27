<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// الحصول على معرف الحجز
$booking_id = $_GET['id'] ?? 0;

if (empty($booking_id) || !is_numeric($booking_id)) {
    setFlashMessage('error', $lang === 'ar' ? 'معرف الحجز غير صحيح' : 'Invalid booking ID');
    redirect(SITE_URL . '/admin/bookings.php');
}

// جلب بيانات الحجز
try {
    $stmt = $pdo->prepare("
        SELECT b.*, 
               uc.full_name as client_name,
               uc.email as client_email,
               uc.phone as client_phone,
               ue.full_name as expert_name,
               ue.email as expert_email,
               ue.phone as expert_phone,
               e.specialization,
               e.hourly_rate,
               COALESCE(s.name_ar, 'استشارة عامة') as service_name_ar,
               COALESCE(s.name_en, 'General Consultation') as service_name_en,
               COALESCE(s.description_ar, '') as service_desc_ar,
               COALESCE(s.description_en, '') as service_desc_en
        FROM bookings b
        INNER JOIN users uc ON b.client_id = uc.user_id
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users ue ON e.user_id = ue.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        WHERE b.booking_id = ?
    ");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        setFlashMessage('error', $lang === 'ar' ? 'الحجز غير موجود' : 'Booking not found');
        redirect(SITE_URL . '/admin/bookings.php');
    }
    
} catch (PDOException $e) {
    error_log("Fetch booking error: " . $e->getMessage());
    setFlashMessage('error', $lang === 'ar' ? 'حدث خطأ' : 'An error occurred');
    redirect(SITE_URL . '/admin/bookings.php');
}

$pageTitle = $lang === 'ar' ? 'تفاصيل الحجز' : 'Booking Details';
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
        
        .booking-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .booking-id-large {
            font-size: 2.5rem;
            font-weight: 700;
            font-family: monospace;
        }
        
        .info-row {
            display: flex;
            padding: 15px 0;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            flex: 0 0 180px;
            font-weight: 600;
            color: var(--gray);
        }
        
        .info-value {
            flex: 1;
            color: var(--dark-gray);
            font-weight: 500;
        }
        
        .status-timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline-item {
            position: relative;
            padding-left: 40px;
            padding-bottom: 30px;
        }
        
        body.ltr .timeline-item {
            padding-left: 0;
            padding-right: 40px;
        }
        
        .timeline-item:last-child {
            padding-bottom: 0;
        }
        
        .timeline-dot {
            position: absolute;
            left: 0;
            top: 0;
            width: 20px;
            height: 20px;
            background: var(--gray-light);
            border-radius: 50%;
            border: 3px solid white;
            box-shadow: 0 0 0 2px var(--gray-light);
        }
        
        body.ltr .timeline-dot {
            left: auto;
            right: 0;
        }
        
        .timeline-dot.active {
            background: var(--primary);
            box-shadow: 0 0 0 2px var(--primary);
        }
        
        .timeline-line {
            position: absolute;
            left: 9px;
            top: 20px;
            bottom: 0;
            width: 2px;
            background: var(--gray-light);
        }
        
        body.ltr .timeline-line {
            left: auto;
            right: 9px;
        }
        
        .timeline-item:last-child .timeline-line {
            display: none;
        }
        
        .person-card {
            background: var(--light-gray);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        
        .person-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 15px;
        }
        
        .person-info {
            display: inline-block;
            vertical-align: middle;
        }
        
        .person-name {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--dark-gray);
            margin-bottom: 5px;
        }
        
        .person-detail {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 3px;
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
                        <i class="fas fa-file-invoice"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'عرض كامل تفاصيل الحجز' : 'View complete booking details'; ?></p>
                </div>
                <div>
                    <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                        <?php echo $lang === 'ar' ? 'رجوع' : 'Back'; ?>
                    </a>
                </div>
            </div>

            <!-- Booking Header -->
            <div class="booking-header">
                <div class="row align-center">
                    <div class="col-12 col-md-6">
                        <div class="booking-id-large">#<?php echo str_pad($booking['booking_id'], 5, '0', STR_PAD_LEFT); ?></div>
                        <p style="margin-top: 10px; opacity: 0.9;">
                            <i class="fas fa-calendar"></i>
                            <?php echo $lang === 'ar' ? 'تاريخ الإنشاء:' : 'Created:'; ?>
                            <?php echo formatDate($booking['created_at'], $lang); ?>
                        </p>
                    </div>
                    <div class="col-12 col-md-6 text-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>">
                        <?php
                        $status_classes = [
                            'pending' => 'warning',
                            'confirmed' => 'info',
                            'completed' => 'success',
                            'cancelled' => 'danger'
                        ];
                        $status_icons = [
                            'pending' => 'fa-clock',
                            'confirmed' => 'fa-check-circle',
                            'completed' => 'fa-calendar-check',
                            'cancelled' => 'fa-times-circle'
                        ];
                        ?>
                        <span class="badge badge-<?php echo $status_classes[$booking['status']]; ?>" style="font-size: 1.2rem; padding: 10px 20px;">
                            <i class="fas <?php echo $status_icons[$booking['status']]; ?>"></i>
                            <?php echo trans($booking['status']); ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Left Column -->
                <div class="col-12 col-lg-8">
                    <!-- Client & Expert Info -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-users"></i>
                                <?php echo $lang === 'ar' ? 'المشاركون' : 'Participants'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <!-- Client -->
                            <h4 style="margin-bottom: 15px; color: var(--primary);">
                                <i class="fas fa-user"></i>
                                <?php echo $lang === 'ar' ? 'العميل' : 'Client'; ?>
                            </h4>
                            <div class="person-card">
                                <div class="person-avatar">
                                    <?php echo strtoupper(substr($booking['client_name'], 0, 1)); ?>
                                </div>
                                <div class="person-info">
                                    <div class="person-name"><?php echo htmlspecialchars($booking['client_name']); ?></div>
                                    <div class="person-detail">
                                        <i class="fas fa-envelope"></i>
                                        <?php echo htmlspecialchars($booking['client_email']); ?>
                                    </div>
                                    <div class="person-detail">
                                        <i class="fas fa-phone"></i>
                                        <?php echo htmlspecialchars($booking['client_phone'] ?: '-'); ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Expert -->
                            <h4 style="margin: 25px 0 15px; color: var(--primary);">
                                <i class="fas fa-user-tie"></i>
                                <?php echo $lang === 'ar' ? 'الخبير' : 'Expert'; ?>
                            </h4>
                            <div class="person-card">
                                <div class="person-avatar" style="background: linear-gradient(135deg, #17a2b8 0%, #138496 100%);">
                                    <?php echo strtoupper(substr($booking['expert_name'], 0, 1)); ?>
                                </div>
                                <div class="person-info">
                                    <div class="person-name"><?php echo htmlspecialchars($booking['expert_name']); ?></div>
                                    <div class="person-detail">
                                        <i class="fas fa-briefcase"></i>
                                        <?php echo htmlspecialchars($booking['specialization'] ?: '-'); ?>
                                    </div>
                                    <div class="person-detail">
                                        <i class="fas fa-envelope"></i>
                                        <?php echo htmlspecialchars($booking['expert_email']); ?>
                                    </div>
                                    <div class="person-detail">
                                        <i class="fas fa-phone"></i>
                                        <?php echo htmlspecialchars($booking['expert_phone'] ?: '-'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Booking Details -->
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-info-circle"></i>
                                <?php echo $lang === 'ar' ? 'تفاصيل الحجز' : 'Booking Details'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-briefcase"></i>
                                    <?php echo $lang === 'ar' ? 'الخدمة:' : 'Service:'; ?>
                                </div>
                                <div class="info-value">
                                    <?php echo htmlspecialchars($lang === 'ar' ? $booking['service_name_ar'] : $booking['service_name_en']); ?>
                                </div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-calendar-day"></i>
                                    <?php echo $lang === 'ar' ? 'تاريخ الحجز:' : 'Booking Date:'; ?>
                                </div>
                                <div class="info-value">
                                    <strong><?php echo formatDate($booking['booking_date'], $lang); ?></strong>
                                </div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $lang === 'ar' ? 'الوقت:' : 'Time:'; ?>
                                </div>
                                <div class="info-value">
                                    <strong><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></strong>
                                </div>
                            </div>

                            <?php if (!empty($booking['duration'])): ?>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-hourglass-half"></i>
                                    <?php echo $lang === 'ar' ? 'المدة:' : 'Duration:'; ?>
                                </div>
                                <div class="info-value">
                                    <?php echo $booking['duration']; ?> <?php echo $lang === 'ar' ? 'ساعة' : 'hour(s)'; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-dollar-sign"></i>
                                    <?php echo $lang === 'ar' ? 'إجمالي المبلغ:' : 'Total Amount:'; ?>
                                </div>
                                <div class="info-value">
                                    <strong style="font-size: 1.3rem; color: var(--primary);">
                                        <?php echo formatPrice($booking['total_price'], $lang); ?>
                                    </strong>
                                </div>
                            </div>

                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-credit-card"></i>
                                    <?php echo $lang === 'ar' ? 'حالة الدفع:' : 'Payment Status:'; ?>
                                </div>
                                <div class="info-value">
                                    <?php if ($booking['payment_status'] === 'paid'): ?>
                                    <span class="badge badge-success">
                                        <i class="fas fa-check-circle"></i>
                                        <?php echo $lang === 'ar' ? 'مدفوع' : 'Paid'; ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="badge badge-warning">
                                        <i class="fas fa-clock"></i>
                                        <?php echo $lang === 'ar' ? 'معلق' : 'Pending'; ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($booking['notes'])): ?>
                            <div class="info-row">
                                <div class="info-label">
                                    <i class="fas fa-sticky-note"></i>
                                    <?php echo $lang === 'ar' ? 'ملاحظات:' : 'Notes:'; ?>
                                </div>
                                <div class="info-value">
                                    <?php echo nl2br(htmlspecialchars($booking['notes'])); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column -->
                <div class="col-12 col-lg-4">
                    <!-- Timeline -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-history"></i>
                                <?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="status-timeline">
                                <div class="timeline-item">
                                    <div class="timeline-dot <?php echo in_array($booking['status'], ['pending', 'confirmed', 'completed']) ? 'active' : ''; ?>"></div>
                                    <div class="timeline-line"></div>
                                    <strong><?php echo $lang === 'ar' ? 'معلق' : 'Pending'; ?></strong>
                                    <div class="text-gray" style="font-size: 0.85rem; margin-top: 5px;">
                                        <?php echo $lang === 'ar' ? 'في انتظار التأكيد' : 'Awaiting confirmation'; ?>
                                    </div>
                                </div>

                                <div class="timeline-item">
                                    <div class="timeline-dot <?php echo in_array($booking['status'], ['confirmed', 'completed']) ? 'active' : ''; ?>"></div>
                                    <div class="timeline-line"></div>
                                    <strong><?php echo $lang === 'ar' ? 'مؤكد' : 'Confirmed'; ?></strong>
                                    <div class="text-gray" style="font-size: 0.85rem; margin-top: 5px;">
                                        <?php echo $lang === 'ar' ? 'تم تأكيد الحجز' : 'Booking confirmed'; ?>
                                    </div>
                                </div>

                                <div class="timeline-item">
                                    <div class="timeline-dot <?php echo $booking['status'] === 'completed' ? 'active' : ''; ?>"></div>
                                    <strong><?php echo $lang === 'ar' ? 'مكتمل' : 'Completed'; ?></strong>
                                    <div class="text-gray" style="font-size: 0.85rem; margin-top: 5px;">
                                        <?php echo $lang === 'ar' ? 'تم إكمال الحجز' : 'Booking completed'; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-cogs"></i>
                                <?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if ($booking['status'] === 'pending'): ?>
                            <button class="btn btn-success btn-block mb-2" onclick="confirmBooking(<?php echo $booking['booking_id']; ?>)">
                                <i class="fas fa-check"></i>
                                <?php echo $lang === 'ar' ? 'تأكيد الحجز' : 'Confirm Booking'; ?>
                            </button>
                            <?php endif; ?>

                            <?php if (in_array($booking['status'], ['pending', 'confirmed'])): ?>
                            <button class="btn btn-danger btn-block mb-2" onclick="cancelBooking(<?php echo $booking['booking_id']; ?>)">
                                <i class="fas fa-times"></i>
                                <?php echo $lang === 'ar' ? 'إلغاء الحجز' : 'Cancel Booking'; ?>
                            </button>
                            <?php endif; ?>

                            <?php if ($booking['status'] === 'confirmed'): ?>
                            <button class="btn btn-primary btn-block mb-2" onclick="completeBooking(<?php echo $booking['booking_id']; ?>)">
                                <i class="fas fa-calendar-check"></i>
                                <?php echo $lang === 'ar' ? 'إكمال الحجز' : 'Complete Booking'; ?>
                            </button>
                            <?php endif; ?>

                            <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="btn btn-outline btn-block">
                                <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                                <?php echo $lang === 'ar' ? 'العودة للقائمة' : 'Back to List'; ?>
                            </a>
                        </div>
                    </div>
                </div>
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
        
        function confirmBooking(id) {
            updateBookingStatus(id, 'confirmed', '<?php echo $lang === 'ar' ? 'تأكيد الحجز' : 'Confirm Booking'; ?>');
        }
        
        function cancelBooking(id) {
            updateBookingStatus(id, 'cancelled', '<?php echo $lang === 'ar' ? 'إلغاء الحجز' : 'Cancel Booking'; ?>');
        }
        
        function completeBooking(id) {
            updateBookingStatus(id, 'completed', '<?php echo $lang === 'ar' ? 'إكمال الحجز' : 'Complete Booking'; ?>');
        }
        
        function updateBookingStatus(id, status, title) {
            Swal.fire({
                title: title,
                text: '<?php echo $lang === 'ar' ? 'هل أنت متأكد من هذا الإجراء؟' : 'Are you sure about this action?'; ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: status === 'cancelled' ? '#dc3545' : '#28a745',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم' : 'Yes'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>',
                showLoaderOnConfirm: true,
                preConfirm: () => {
                    return $.ajax({
                        url: '<?php echo SITE_URL; ?>/admin/update-booking-status.php',
                        method: 'POST',
                        data: { booking_id: id, status: status },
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