<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];

// التحقق من معرف الحجز
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect(SITE_URL . '/client/bookings.php');
}

$booking_id = (int)$_GET['id'];

// جلب تفاصيل الحجز
try {
    $stmt = $pdo->prepare("
        SELECT 
            b.*,
            u_client.full_name as client_name,
            u_client.email as client_email,
            u_client.phone as client_phone,
            u_expert.full_name as expert_name,
            u_expert.profile_image as expert_image,
            u_expert.email as expert_email,
            u_expert.phone as expert_phone,
            u_expert.user_id as expert_user_id,
            s.name_ar as service_name_ar,
            s.name_en as service_name_en,
            s.icon as service_icon,
            ss.name_ar as sub_service_name_ar,
            ss.name_en as sub_service_name_en,
            es.price as service_price,
            es.duration_minutes,
            e.expert_id,
            e.specialization,
            e.average_rating,
            e.years_of_experience,
            e.verified
        FROM bookings b
        INNER JOIN users u_client ON b.client_id = u_client.user_id
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users u_expert ON e.user_id = u_expert.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        LEFT JOIN sub_services ss ON es.sub_service_id = ss.sub_service_id
        WHERE b.booking_id = ? AND b.client_id = ?
    ");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        $_SESSION['error_message'] = $lang === 'ar' ? 'الحجز غير موجود أو ليس لديك صلاحية الوصول' : 'Booking not found or you do not have access';
        redirect(SITE_URL . '/client/bookings.php');
    }
} catch (PDOException $e) {
    error_log("Booking details error: " . $e->getMessage());
    $_SESSION['error_message'] = $lang === 'ar' ? 'حدث خطأ في تحميل تفاصيل الحجز' : 'Error loading booking details';
    redirect(SITE_URL . '/client/bookings.php');
}

// معالجة إلغاء الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $cancellation_reason = trim(filter_input(INPUT_POST, 'cancellation_reason', FILTER_SANITIZE_STRING));
    
    if (empty($cancellation_reason)) {
        $error = $lang === 'ar' ? 'يرجى إدخال سبب الإلغاء' : 'Please enter cancellation reason';
    } elseif ($booking['status'] !== 'pending' && $booking['status'] !== 'confirmed') {
        $error = $lang === 'ar' ? 'لا يمكن إلغاء هذا الحجز' : 'Cannot cancel this booking';
    } else {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("
                UPDATE bookings 
                SET status = 'cancelled', 
                    cancellation_reason = ?,
                    updated_at = NOW()
                WHERE booking_id = ? AND client_id = ?
            ");
            $stmt->execute([$cancellation_reason, $booking_id, $user_id]);
            
            // إرسال إشعار للخبير
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link, created_at)
                VALUES (?, ?, ?, ?, ?, 'cancellation', ?, NOW())
            ");
            $stmt->execute([
                $booking['expert_user_id'],
                'إلغاء حجز',
                'Booking Cancelled',
                'تم إلغاء الحجز من قبل العميل',
                'Booking has been cancelled by the client',
                SITE_URL . '/expert/bookings.php?id=' . $booking_id
            ]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = $lang === 'ar' ? 'تم إلغاء الحجز بنجاح' : 'Booking cancelled successfully';
            header("Location: " . SITE_URL . '/client/booking-details.php?id=' . $booking_id);
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Cancel booking error: " . $e->getMessage());
            $error = $lang === 'ar' ? 'حدث خطأ أثناء إلغاء الحجز' : 'Error occurred while cancelling booking';
        }
    }
}

// معالجة إضافة تقييم - ✅ مع الإصلاحات
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_review'])) {
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $comment = trim(filter_input(INPUT_POST, 'comment', FILTER_SANITIZE_STRING));
    
    if (!$rating || $rating < 1 || $rating > 5) {
        $review_error = $lang === 'ar' ? 'التقييم يجب أن يكون بين 1 و 5' : 'Rating must be between 1 and 5';
    } elseif ($booking['status'] !== 'completed') {
        $review_error = $lang === 'ar' ? 'لا يمكن تقييم الحجز قبل إتمامه' : 'Cannot review booking before completion';
    } else {
        try {
            // التحقق من عدم وجود تقييم مسبق
            $stmt = $pdo->prepare("SELECT review_id FROM reviews WHERE booking_id = ? AND client_id = ?");
            $stmt->execute([$booking_id, $user_id]);
            
            if ($stmt->fetch()) {
                $review_error = $lang === 'ar' ? 'لقد قمت بتقييم هذا الحجز مسبقاً' : 'You have already reviewed this booking';
            } else {
                $pdo->beginTransaction();
                
                // إضافة التقييم - ✅ مع created_at
                $stmt = $pdo->prepare("
                    INSERT INTO reviews (booking_id, client_id, expert_id, rating, comment, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $result = $stmt->execute([$booking_id, $user_id, $booking['expert_id'], $rating, $comment]);
                
                if (!$result) {
                    throw new Exception("Failed to insert review: " . implode(", ", $stmt->errorInfo()));
                }
                
                // تحديث متوسط التقييم للخبير
                $stmt = $pdo->prepare("
                    UPDATE experts 
                    SET average_rating = (
                        SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE expert_id = ?
                    )
                    WHERE expert_id = ?
                ");
                $stmt->execute([$booking['expert_id'], $booking['expert_id']]);
                
                // إرسال إشعار للخبير
                $stmt = $pdo->prepare("
                    INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link, created_at)
                    VALUES (?, ?, ?, ?, ?, 'review', ?, NOW())
                ");
                $stmt->execute([
                    $booking['expert_user_id'],
                    'تقييم جديد',
                    'New Review',
                    'حصلت على تقييم جديد من عميل',
                    'You received a new review from a client',
                    SITE_URL . '/expert/reviews.php'
                ]);
                
                $pdo->commit();
                
                $_SESSION['success_message'] = $lang === 'ar' ? 'تم إضافة التقييم بنجاح ✅' : 'Review added successfully ✅';
                header("Location: " . SITE_URL . '/client/booking-details.php?id=' . $booking_id);
                exit();
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Add review error: " . $e->getMessage());
            $review_error = $lang === 'ar' ? 'حدث خطأ أثناء إضافة التقييم. يرجى المحاولة مرة أخرى.' : 'Error adding review. Please try again.';
        }
    }
}

// جلب التقييم إذا موجود
try {
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE booking_id = ? AND client_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $review = null;
}

$pageTitle = $lang === 'ar' ? 'تفاصيل الحجز' : 'Booking Details';

// تحديد نص الحالة
$statusText = [
    'pending' => $lang === 'ar' ? 'قيد الانتظار' : 'Pending',
    'confirmed' => $lang === 'ar' ? 'مؤكد' : 'Confirmed',
    'completed' => $lang === 'ar' ? 'مكتمل' : 'Completed',
    'cancelled' => $lang === 'ar' ? 'ملغى' : 'Cancelled',
    'refunded' => $lang === 'ar' ? 'تم الاسترجاع' : 'Refunded'
];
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
    
    <style>
        .dashboard {
            display: flex;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .sidebar {
            width: 280px;
            background: white;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .main-content {
            flex: 1;
            margin-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>: 280px;
            padding: 30px;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            text-align: center;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-menu li {
            border-bottom: 1px solid #f0f0f0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s;
            gap: 12px;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(0, 108, 53, 0.1);
            color: #006C35;
            border-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>: 4px solid #006C35;
        }
        
        .sidebar-menu i {
            width: 20px;
            text-align: center;
        }
        
        .booking-header {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .booking-status {
            display: inline-flex;
            align-items: center;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
        }
        
        .status-pending { background: #fff3cd; color: #856404; }
        .status-confirmed { background: #d1ecf1; color: #0c5460; }
        .status-completed { background: #d4edda; color: #155724; }
        .status-cancelled { background: #f8d7da; color: #721c24; }
        .status-refunded { background: #e2e3e5; color: #383d41; }
        
        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border: none;
        }
        
        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #e0e0e0;
            background: transparent;
        }
        
        .card-header h3 {
            margin: 0;
            color: #333;
            font-size: 1.3rem;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .expert-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .expert-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #006C35;
        }
        
        .expert-details h4 {
            margin: 0 0 5px 0;
            color: #333;
        }
        
        .expert-details p {
            margin: 0;
            color: #666;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .detail-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .detail-label {
            font-size: 0.875rem;
            color: #666;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-weight: 600;
            color: #333;
        }
        
        .price-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
        }
        
        .price-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .price-row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1rem;
            color: #006C35;
        }
        
        .stars {
            color: #FFD700;
        }
        
        .review-stars {
            display: flex;
            gap: 5px;
            margin-bottom: 15px;
            justify-content: center;
        }
        
        .review-star {
            font-size: 2rem;
            color: #ddd;
            cursor: pointer;
            transition: color 0.2s;
        }
        
        .review-star:hover,
        .review-star.active {
            color: #FFD700;
        }
        
        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: 'Cairo', sans-serif;
            justify-content: center;
        }
        
        .btn-primary {
            background: #006C35;
            color: white;
        }
        
        .btn-primary:hover {
            background: #005a2b;
        }
        
        .btn-danger {
            background: #dc3545;
            color: white;
        }
        
        .btn-danger:hover {
            background: #c82333;
        }
        
        .btn-outline {
            background: transparent;
            color: #006C35;
            border: 2px solid #006C35;
        }
        
        .btn-outline:hover {
            background: #006C35;
            color: white;
        }
        
        .btn-sm {
            padding: 8px 16px;
            font-size: 0.875rem;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s;
            box-sizing: border-box;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #006C35;
            box-shadow: 0 0 0 3px rgba(0, 108, 53, 0.1);
        }
        
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .d-flex {
            display: flex;
        }
        
        .justify-between {
            justify-content: space-between;
        }
        
        .align-center {
            align-items: center;
        }
        
        .text-center {
            text-align: center;
        }
        
        .text-gray {
            color: #666;
        }
        
        .mb-4 {
            margin-bottom: 1.5rem;
        }
        
        .mt-4 {
            margin-top: 1.5rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .main-content {
                margin-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>: 0;
                padding: 20px;
            }
            
            .detail-grid {
                grid-template-columns: 1fr;
            }
            
            .expert-info {
                flex-direction: column;
                text-align: center;
            }
            
            .row {
                grid-template-columns: 1fr !important;
            }
        }
        
        .row {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand" style="font-size: 1.5rem; text-decoration: none; color: #006C35;">
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="<?php echo SITE_URL; ?>/client/dashboard.php"><i class="fas fa-home"></i> <?php echo trans('dashboard'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/client/bookings.php" class="active"><i class="fas fa-calendar-alt"></i> <?php echo trans('my_bookings'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/client/favorites.php"><i class="fas fa-heart"></i> <?php echo trans('favorites'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/client/messages.php"><i class="fas fa-envelope"></i> <?php echo trans('messages'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/client/profile.php"><i class="fas fa-user"></i> <?php echo trans('profile'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1 style="margin: 0 0 8px 0; color: #333;">
                        <i class="fas fa-calendar-check"></i>
                        <?php echo $lang === 'ar' ? 'تفاصيل الحجز' : 'Booking Details'; ?>
                    </h1>
                    <p class="text-gray" style="margin: 0;">
                        <?php echo $lang === 'ar' ? 'عرض معلومات الحجز الكاملة' : 'View complete booking information'; ?>
                    </p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <div class="booking-header">
                <div class="d-flex justify-between align-center">
                    <div>
                        <h2 style="margin: 0 0 10px 0; color: #333;">
                            <?php echo $lang === 'ar' ? 'الحجز رقم' : 'Booking #'; ?><?php echo $booking_id; ?>
                        </h2>
                        <p class="text-gray" style="margin: 0;">
                            <?php echo $lang === 'ar' ? 'تم الإنشاء في' : 'Created on'; ?> 
                            <?php echo formatDate($booking['created_at'], $lang); ?>
                        </p>
                    </div>
                    <div>
                        <span class="booking-status status-<?php echo $booking['status']; ?>">
                            <i class="fas fa-circle" style="font-size: 0.5rem; margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 8px;"></i>
                            <?php echo $statusText[$booking['status']]; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="row">
                <div>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'معلومات الخبير' : 'Expert Information'; ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="expert-info">
                                <img src="<?php echo !empty($booking['expert_image']) ? 
                                    SITE_URL . '/uploads/profiles/' . htmlspecialchars($booking['expert_image']) . '?v=' . time() : 
                                    'https://ui-avatars.com/api/?name=' . urlencode($booking['expert_name']) . '&size=160&background=006C35&color=fff&bold=true'; ?>" 
                                     alt="<?php echo htmlspecialchars($booking['expert_name']); ?>" 
                                     class="expert-avatar">
                                <div class="expert-details">
                                    <h4><?php echo htmlspecialchars($booking['expert_name']); ?></h4>
                                    <p>
                                        <i class="fas fa-briefcase"></i>
                                        <?php echo htmlspecialchars($booking['specialization'] ?: ($lang === 'ar' ? 'خبير' : 'Expert')); ?>
                                        <?php if ($booking['years_of_experience'] > 0): ?>
                                            • <?php echo $booking['years_of_experience']; ?> <?php echo $lang === 'ar' ? 'سنوات خبرة' : 'years experience'; ?>
                                        <?php endif; ?>
                                    </p>
                                    <p>
                                        <span class="stars">
                                            <?php
                                            $rating = (float)$booking['average_rating'];
                                            for ($i = 1; $i <= 5; $i++) {
                                                if ($i <= $rating) {
                                                    echo '<i class="fas fa-star"></i>';
                                                } elseif ($i - 0.5 <= $rating) {
                                                    echo '<i class="fas fa-star-half-alt"></i>';
                                                } else {
                                                    echo '<i class="far fa-star"></i>';
                                                }
                                            }
                                            ?>
                                        </span>
                                        (<?php echo number_format($rating, 1); ?>)
                                    </p>
                                    <?php if ($booking['verified']): ?>
                                    <span style="color: #006C35; font-weight: 600;">
                                        <i class="fas fa-check-circle"></i>
                                        <?php echo trans('verified_expert'); ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <div class="d-flex" style="gap: 10px; margin-top: 20px;">
                                <a href="<?php echo SITE_URL; ?>/expert-profile.php?id=<?php echo $booking['expert_id']; ?>" 
                                   class="btn btn-outline btn-sm" style="flex: 1;">
                                    <i class="fas fa-eye"></i>
                                    <?php echo trans('view_profile'); ?>
                                </a>
                                <a href="<?php echo SITE_URL; ?>/client/conversation.php?user_id=<?php echo $booking['expert_user_id']; ?>" 
                                   class="btn btn-primary btn-sm" style="flex: 1;">
                                    <i class="fas fa-envelope"></i>
                                    <?php echo trans('send_message'); ?>
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'تفاصيل الحجز' : 'Booking Details'; ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="detail-grid">
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo $lang === 'ar' ? 'الخدمة' : 'Service'; ?></div>
                                    <div class="detail-value">
                                        <i class="<?php echo $booking['service_icon'] ?? 'fas fa-comments'; ?>"></i>
                                        <?php echo htmlspecialchars($lang === 'ar' ? 
                                            ($booking['service_name_ar'] ?? 'استشارة عامة') : 
                                            ($booking['service_name_en'] ?? 'General Consultation')); ?>
                                        <?php if ($booking['sub_service_name_ar'] || $booking['sub_service_name_en']): ?>
                                            - <?php echo htmlspecialchars($lang === 'ar' ? 
                                                $booking['sub_service_name_ar'] : 
                                                $booking['sub_service_name_en']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo $lang === 'ar' ? 'التاريخ' : 'Date'; ?></div>
                                    <div class="detail-value">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo formatDate($booking['booking_date'], $lang); ?>
                                    </div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo $lang === 'ar' ? 'الوقت' : 'Time'; ?></div>
                                    <div class="detail-value">
                                        <i class="fas fa-clock"></i>
                                        <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                    </div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo $lang === 'ar' ? 'المدة' : 'Duration'; ?></div>
                                    <div class="detail-value">
                                        <i class="fas fa-hourglass-half"></i>
                                        <?php echo $booking['duration_minutes']; ?> <?php echo $lang === 'ar' ? 'دقيقة' : 'minutes'; ?>
                                    </div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo $lang === 'ar' ? 'حالة الدفع' : 'Payment Status'; ?></div>
                                    <div class="detail-value">
                                        <?php 
                                        $paymentStatus = [
                                            'pending' => $lang === 'ar' ? 'قيد الانتظار' : 'Pending',
                                            'paid' => $lang === 'ar' ? 'مدفوع' : 'Paid',
                                            'refunded' => $lang === 'ar' ? 'تم الاسترجاع' : 'Refunded'
                                        ];
                                        echo $paymentStatus[$booking['payment_status']] ?? $booking['payment_status'];
                                        ?>
                                    </div>
                                </div>
                                
                                <div class="detail-item">
                                    <div class="detail-label"><?php echo $lang === 'ar' ? 'طريقة الدفع' : 'Payment Method'; ?></div>
                                    <div class="detail-value">
                                        <?php echo htmlspecialchars($booking['payment_method'] ?: ($lang === 'ar' ? 'غير محدد' : 'Not specified')); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <?php if ($booking['notes']): ?>
                            <div class="form-group">
                                <label><?php echo $lang === 'ar' ? 'ملاحظات إضافية' : 'Additional Notes'; ?></label>
                                <div style="padding: 15px; background: #f8f9fa; border-radius: 8px; border: 1px solid #e0e0e0;">
                                    <?php echo nl2br(htmlspecialchars($booking['notes'])); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($booking['cancellation_reason']): ?>
                            <div class="form-group">
                                <label style="color: #dc3545;"><?php echo $lang === 'ar' ? 'سبب الإلغاء' : 'Cancellation Reason'; ?></label>
                                <div style="padding: 15px; background: #f8d7da; border-radius: 8px; border: 1px solid #f5c6cb; color: #721c24;">
                                    <?php echo nl2br(htmlspecialchars($booking['cancellation_reason'])); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($booking['status'] === 'completed'): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'تقييم الخدمة' : 'Service Review'; ?></h3>
                        </div>
                        <div class="card-body">
                            <?php if ($review): ?>
                                <div style="text-align: center; padding: 20px;">
                                    <div class="stars" style="font-size: 1.5rem; margin-bottom: 10px;">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $review['rating']) {
                                                echo '<i class="fas fa-star"></i>';
                                            } else {
                                                echo '<i class="far fa-star"></i>';
                                            }
                                        }
                                        ?>
                                    </div>
                                    <p style="margin: 0; font-weight: 600;"><?php echo $review['rating']; ?>/5</p>
                                    <?php if ($review['comment']): ?>
                                    <div style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                        <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                    </div>
                                    <?php endif; ?>
                                    <p style="margin-top: 10px; color: #666; font-size: 0.875rem;">
                                        <?php echo $lang === 'ar' ? 'تم التقييم في' : 'Reviewed on'; ?> 
                                        <?php echo formatDate($review['created_at'], $lang); ?>
                                    </p>
                                </div>
                            <?php else: ?>
                                <?php if (isset($review_error)): ?>
                                <div class="alert alert-danger">
                                    <i class="fas fa-exclamation-circle"></i>
                                    <?php echo htmlspecialchars($review_error); ?>
                                </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="" id="reviewForm">
                                    <div class="form-group">
                                        <label><?php echo $lang === 'ar' ? 'تقييم الخدمة' : 'Service Rating'; ?> *</label>
                                        <div class="review-stars" id="reviewStars">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star review-star" data-rating="<?php echo $i; ?>"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <input type="hidden" name="rating" id="selectedRating" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label><?php echo $lang === 'ar' ? 'تعليقك (اختياري)' : 'Your Comment (Optional)'; ?></label>
                                        <textarea name="comment" class="form-control" rows="4" 
                                                  placeholder="<?php echo $lang === 'ar' ? 'شاركنا بتجربتك مع الخبير...' : 'Share your experience with the expert...'; ?>"></textarea>
                                    </div>
                                    
                                    <button type="submit" name="add_review" class="btn btn-primary">
                                        <i class="fas fa-star"></i>
                                        <?php echo $lang === 'ar' ? 'إضافة التقييم' : 'Add Review'; ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'ملخص السعر' : 'Price Summary'; ?></h3>
                        </div>
                        <div class="card-body">
                            <div class="price-summary">
                                <div class="price-row">
                                    <span><?php echo $lang === 'ar' ? 'سعر الخدمة' : 'Service Price'; ?></span>
                                    <span><?php echo formatPrice($booking['service_price'] ?? $booking['total_price'], $lang); ?></span>
                                </div>
                                <?php if (isset($booking['discount']) && $booking['discount'] > 0): ?>
                                <div class="price-row" style="color: #27ae60;">
                                    <span><?php echo $lang === 'ar' ? 'الخصم' : 'Discount'; ?></span>
                                    <span>- <?php echo formatPrice($booking['discount'], $lang); ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="price-row">
                                    <span><?php echo $lang === 'ar' ? 'المبلغ الإجمالي' : 'Total Amount'; ?></span>
                                    <span><?php echo formatPrice($booking['total_price'], $lang); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?></h3>
                        </div>
                        <div class="card-body">
                            <?php if ($booking['status'] === 'pending' || $booking['status'] === 'confirmed'): ?>
                                <button type="button" class="btn btn-danger btn-sm" style="width: 100%; margin-bottom: 10px;" 
                                        onclick="toggleCancelForm()">
                                    <i class="fas fa-times-circle"></i>
                                    <?php echo $lang === 'ar' ? 'إلغاء الحجز' : 'Cancel Booking'; ?>
                                </button>
                                
                                <div id="cancelForm" style="display: none; margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                    <form method="POST" action="">
                                        <div class="form-group">
                                            <label><?php echo $lang === 'ar' ? 'سبب الإلغاء' : 'Cancellation Reason'; ?> *</label>
                                            <textarea name="cancellation_reason" class="form-control" rows="3" 
                                                      placeholder="<?php echo $lang === 'ar' ? 'أدخل سبب الإلغاء...' : 'Enter cancellation reason...'; ?>" 
                                                      required></textarea>
                                        </div>
                                        <div class="d-flex" style="gap: 10px;">
                                            <button type="submit" name="cancel_booking" class="btn btn-danger btn-sm" style="flex: 1;">
                                                <?php echo $lang === 'ar' ? 'تأكيد الإلغاء' : 'Confirm Cancellation'; ?>
                                            </button>
                                            <button type="button" class="btn btn-outline btn-sm" style="flex: 1;" 
                                                    onclick="toggleCancelForm()">
                                                <?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($booking['status'] === 'completed' && !$review): ?>
                                <div class="alert alert-success" style="text-align: center; margin-bottom: 10px;">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo $lang === 'ar' ? 'يمكنك الآن تقييم الخدمة' : 'You can now review the service'; ?>
                                </div>
                            <?php endif; ?>
                            
                            <a href="<?php echo SITE_URL; ?>/expert-profile.php?id=<?php echo $booking['expert_id']; ?>" 
                               class="btn btn-outline btn-sm" style="width: 100%; margin-bottom: 10px;">
                                <i class="fas fa-user-tie"></i>
                                <?php echo $lang === 'ar' ? 'زيارة الملف الشخصي' : 'Visit Profile'; ?>
                            </a>

                            <a href="<?php echo SITE_URL; ?>/client/bookings.php" 
                               class="btn btn-outline btn-sm" style="width: 100%;">
                                <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                                <?php echo $lang === 'ar' ? 'العودة للحجوزات' : 'Back to Bookings'; ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const stars = document.querySelectorAll('.review-star');
            const ratingInput = document.getElementById('selectedRating');
            
            if (stars.length > 0 && ratingInput) {
                stars.forEach(star => {
                    star.addEventListener('click', function() {
                        const rating = this.getAttribute('data-rating');
                        ratingInput.value = rating;
                        
                        stars.forEach(s => {
                            const starRating = parseInt(s.getAttribute('data-rating'));
                            if (starRating <= parseInt(rating)) {
                                s.classList.add('active');
                                s.style.color = '#FFD700';
                            } else {
                                s.classList.remove('active');
                                s.style.color = '#ddd';
                            }
                        });
                    });
                    
                    star.addEventListener('mouseenter', function() {
                        const rating = this.getAttribute('data-rating');
                        stars.forEach(s => {
                            const starRating = parseInt(s.getAttribute('data-rating'));
                            if (starRating <= parseInt(rating)) {
                                s.style.color = '#FFD700';
                            } else {
                                s.style.color = '#ddd';
                            }
                        });
                    });
                });
                
                document.getElementById('reviewStars').addEventListener('mouseleave', function() {
                    const selectedRating = ratingInput.value;
                    stars.forEach(s => {
                        const starRating = parseInt(s.getAttribute('data-rating'));
                        if (selectedRating && starRating <= parseInt(selectedRating)) {
                            s.style.color = '#FFD700';
                        } else {
                            s.style.color = '#ddd';
                        }
                    });
                });
            }
            
            const reviewForm = document.getElementById('reviewForm');
            if (reviewForm) {
                reviewForm.addEventListener('submit', function(e) {
                    if (!ratingInput.value) {
                        e.preventDefault();
                        alert('<?php echo $lang === 'ar' ? 'يرجى اختيار تقييم' : 'Please select a rating'; ?>');
                    }
                });
            }
        });
        
        function toggleCancelForm() {
            const cancelForm = document.getElementById('cancelForm');
            if (cancelForm) {
                cancelForm.style.display = cancelForm.style.display === 'none' ? 'block' : 'none';
            }
        }
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>