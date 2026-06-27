<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية الخبير
if (!isLoggedIn() || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'expert') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];
$booking_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$booking_id) {
    $_SESSION['error_message'] = $lang === 'ar' ? 'الحجز غير موجود' : 'Booking not found';
    redirect(SITE_URL . '/expert/bookings.php');
}

// جلب تفاصيل الحجز
try {
    // أولاً: جلب بيانات الخبير
    $stmt = $pdo->prepare("SELECT expert_id FROM experts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expert_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$expert_data) {
        $_SESSION['error_message'] = $lang === 'ar' ? 'بيانات الخبير غير موجودة' : 'Expert data not found';
        redirect(SITE_URL . '/expert/dashboard.php');
    }
    
    $expert_id = $expert_data['expert_id'];
    
    // ثانياً: جلب تفاصيل الحجز
    $stmt = $pdo->prepare("
        SELECT 
            b.*,
            c.full_name as client_name,
            c.email as client_email,
            c.phone as client_phone,
            c.profile_image as client_image
        FROM bookings b
        INNER JOIN users c ON b.client_id = c.user_id
        WHERE b.booking_id = ? AND b.expert_id = ?
    ");
    $stmt->execute([$booking_id, $expert_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        $_SESSION['error_message'] = $lang === 'ar' ? 'الحجز غير موجود أو ليس لديك صلاحية' : 'Booking not found or access denied';
        redirect(SITE_URL . '/expert/bookings.php');
    }
    
    // إضافة expert_id للـ booking array
    $booking['expert_id'] = $expert_id;
    
    // جلب معلومات الخدمة إذا كانت موجودة
    if (!empty($booking['service_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
            $stmt->execute([$booking['service_id']]);
            $service = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($service) {
                // إضافة معلومات الخدمة للـ booking
                $booking['service_name_ar'] = $service['service_name_ar'] ?? $service['name'] ?? '';
                $booking['service_name_en'] = $service['service_name_en'] ?? $service['name'] ?? '';
                $booking['service_desc_ar'] = $service['description_ar'] ?? $service['description'] ?? '';
                $booking['service_desc_en'] = $service['description_en'] ?? $service['description'] ?? '';
            }
        } catch (PDOException $e) {
            // إذا فشل جلب الخدمة، نكمل بدونها
            error_log("Service fetch error: " . $e->getMessage());
        }
    }
    
} catch (PDOException $e) {
    error_log("Booking fetch error: " . $e->getMessage());
    $_SESSION['error_message'] = $lang === 'ar' ? 'حدث خطأ في جلب البيانات: ' . $e->getMessage() : 'Error fetching data: ' . $e->getMessage();
    redirect(SITE_URL . '/expert/bookings.php');
}

// جلب التقييم إذا كان موجود
$review = null;
try {
    $stmt = $pdo->prepare("
        SELECT * FROM reviews 
        WHERE booking_id = ?
    ");
    $stmt->execute([$booking_id]);
    $review = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Review fetch error: " . $e->getMessage());
}

// معالجة تأكيد الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    try {
        $stmt = $pdo->prepare("
            UPDATE bookings 
            SET status = 'confirmed', updated_at = NOW() 
            WHERE booking_id = ? AND expert_id = ?
        ");
        $stmt->execute([$booking_id, $booking['expert_id']]);
        
        $_SESSION['success_message'] = $lang === 'ar' ? 'تم تأكيد الحجز بنجاح' : 'Booking confirmed successfully';
        header("Location: " . SITE_URL . '/expert/booking-details.php?id=' . $booking_id);
        exit();
    } catch (PDOException $e) {
        error_log("Confirm booking error: " . $e->getMessage());
        $error = $lang === 'ar' ? 'حدث خطأ أثناء تأكيد الحجز' : 'Error confirming booking';
    }
}

// معالجة رفض الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reject_booking'])) {
    $rejection_reason = trim(filter_input(INPUT_POST, 'rejection_reason', FILTER_SANITIZE_STRING));
    
    if (empty($rejection_reason)) {
        $error = $lang === 'ar' ? 'يرجى إدخال سبب الرفض' : 'Please enter rejection reason';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE bookings 
                SET status = 'rejected', 
                    rejection_reason = ?,
                    updated_at = NOW() 
                WHERE booking_id = ? AND expert_id = ?
            ");
            $stmt->execute([$rejection_reason, $booking_id, $booking['expert_id']]);
            
            $_SESSION['success_message'] = $lang === 'ar' ? 'تم رفض الحجز' : 'Booking rejected';
            header("Location: " . SITE_URL . '/expert/booking-details.php?id=' . $booking_id);
            exit();
        } catch (PDOException $e) {
            error_log("Reject booking error: " . $e->getMessage());
            $error = $lang === 'ar' ? 'حدث خطأ أثناء رفض الحجز' : 'Error rejecting booking';
        }
    }
}

// معالجة إتمام الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_booking'])) {
    try {
        $stmt = $pdo->prepare("
            UPDATE bookings 
            SET status = 'completed', updated_at = NOW() 
            WHERE booking_id = ? AND expert_id = ?
        ");
        $stmt->execute([$booking_id, $booking['expert_id']]);
        
        $_SESSION['success_message'] = $lang === 'ar' ? 'تم إتمام الحجز بنجاح' : 'Booking completed successfully';
        header("Location: " . SITE_URL . '/expert/booking-details.php?id=' . $booking_id);
        exit();
    } catch (PDOException $e) {
        error_log("Complete booking error: " . $e->getMessage());
        $error = $lang === 'ar' ? 'حدث خطأ أثناء إتمام الحجز' : 'Error completing booking';
    }
}

// معالجة إلغاء الحجز
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking'])) {
    $cancellation_reason = trim(filter_input(INPUT_POST, 'cancellation_reason', FILTER_SANITIZE_STRING));
    
    if (empty($cancellation_reason)) {
        $error = $lang === 'ar' ? 'يرجى إدخال سبب الإلغاء' : 'Please enter cancellation reason';
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE bookings 
                SET status = 'cancelled', 
                    cancellation_reason = ?,
                    updated_at = NOW() 
                WHERE booking_id = ? AND expert_id = ?
            ");
            $stmt->execute([$cancellation_reason, $booking_id, $booking['expert_id']]);
            
            $_SESSION['success_message'] = $lang === 'ar' ? 'تم إلغاء الحجز' : 'Booking cancelled';
            header("Location: " . SITE_URL . '/expert/booking-details.php?id=' . $booking_id);
            exit();
        } catch (PDOException $e) {
            error_log("Cancel booking error: " . $e->getMessage());
            $error = $lang === 'ar' ? 'حدث خطأ أثناء إلغاء الحجز' : 'Error cancelling booking';
        }
    }
}

$pageTitle = $lang === 'ar' ? 'تفاصيل الحجز' : 'Booking Details';

// تحديد لون الحالة
$status_colors = [
    'pending' => 'warning',
    'confirmed' => 'info',
    'completed' => 'success',
    'cancelled' => 'danger',
    'rejected' => 'danger'
];

$status_labels = [
    'pending' => $lang === 'ar' ? 'قيد الانتظار' : 'Pending',
    'confirmed' => $lang === 'ar' ? 'مؤكد' : 'Confirmed',
    'completed' => $lang === 'ar' ? 'مكتمل' : 'Completed',
    'cancelled' => $lang === 'ar' ? 'ملغي' : 'Cancelled',
    'rejected' => $lang === 'ar' ? 'مرفوض' : 'Rejected'
];
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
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
    
    <style>
        .booking-info-card {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .info-row:last-child {
            border-bottom: none;
        }
        
        .info-label {
            color: #666;
            font-weight: 500;
        }
        
        .info-value {
            color: #333;
            font-weight: 600;
        }
        
        .client-card {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: #fff;
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            margin-bottom: 20px;
        }
        
        .client-image {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary);
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .review-display {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .stars-display {
            color: #FFD700;
            font-size: 1.5rem;
            margin: 10px 0;
        }
    </style>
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
                        <i class="fas fa-file-alt"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray">
                        <?php echo $lang === 'ar' ? 'الحجز رقم' : 'Booking'; ?> #<?php echo $booking['booking_id']; ?>
                    </p>
                </div>
                <div>
                    <a href="<?php echo SITE_URL; ?>/expert/bookings.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                        <?php echo $lang === 'ar' ? 'العودة' : 'Back'; ?>
                    </a>
                </div>
            </div>

            <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-12 col-lg-8">
                    <!-- معلومات العميل -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-user"></i>
                                <?php echo $lang === 'ar' ? 'معلومات العميل' : 'Client Information'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="client-card">
                                <img src="<?php 
                                    if (!empty($booking['client_image']) && $booking['client_image'] !== 'default-avatar.png') {
                                        echo SITE_URL . '/uploads/profiles/' . htmlspecialchars($booking['client_image']);
                                    } else {
                                        echo 'https://ui-avatars.com/api/?name=' . urlencode($booking['client_name']) . '&size=160&background=006C35&color=fff&bold=true';
                                    }
                                ?>" alt="<?php echo htmlspecialchars($booking['client_name']); ?>" class="client-image">
                                
                                <div style="flex: 1;">
                                    <h3 style="margin: 0 0 10px 0;"><?php echo htmlspecialchars($booking['client_name']); ?></h3>
                                    <p style="margin: 5px 0; color: #666;">
                                        <i class="fas fa-envelope"></i>
                                        <?php echo htmlspecialchars($booking['client_email']); ?>
                                    </p>
                                    <?php if (!empty($booking['client_phone'])): ?>
                                    <p style="margin: 5px 0; color: #666;">
                                        <i class="fas fa-phone"></i>
                                        <?php echo htmlspecialchars($booking['client_phone']); ?>
                                    </p>
                                    <?php endif; ?>
                                    <a href="<?php echo SITE_URL; ?>/expert/conversation.php?user_id=<?php echo $booking['client_id']; ?>" class="btn btn-outline btn-sm mt-2">
                                        <i class="fas fa-comment"></i>
                                        <?php echo $lang === 'ar' ? 'إرسال رسالة' : 'Send Message'; ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- تفاصيل الخدمة -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-briefcase"></i>
                                <?php echo $lang === 'ar' ? 'تفاصيل الخدمة' : 'Service Details'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php 
                            // عرض اسم الخدمة أو عنوان الحجز
                            $service_title = '';
                            if (!empty($booking['service_name_ar']) || !empty($booking['service_name_en'])) {
                                $service_title = $lang === 'ar' ? 
                                    ($booking['service_name_ar'] ?? $booking['service_name_en'] ?? '') : 
                                    ($booking['service_name_en'] ?? $booking['service_name_ar'] ?? '');
                            } elseif (!empty($booking['service_type'])) {
                                $service_title = htmlspecialchars($booking['service_type']);
                            } else {
                                $service_title = $lang === 'ar' ? 'استشارة' : 'Consultation';
                            }
                            ?>
                            <h4><?php echo $service_title; ?></h4>
                            
                            <?php 
                            // عرض وصف الخدمة أو ملاحظات الحجز
                            $service_desc = '';
                            if (!empty($booking['service_desc_ar']) || !empty($booking['service_desc_en'])) {
                                $service_desc = $lang === 'ar' ? 
                                    ($booking['service_desc_ar'] ?? '') : 
                                    ($booking['service_desc_en'] ?? '');
                            }
                            
                            if (!empty($service_desc)):
                            ?>
                            <p class="text-gray" style="margin-top: 10px;">
                                <?php echo nl2br(htmlspecialchars($service_desc)); ?>
                            </p>
                            <?php endif; ?>
                            
                            <?php if (!empty($booking['notes'])): ?>
                            <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                                <strong><i class="fas fa-sticky-note"></i> <?php echo $lang === 'ar' ? 'ملاحظات العميل:' : 'Client Notes:'; ?></strong>
                                <p style="margin: 10px 0 0 0;"><?php echo nl2br(htmlspecialchars($booking['notes'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- التقييم -->
                    <?php if ($review): ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-star"></i>
                                <?php echo $lang === 'ar' ? 'تقييم العميل' : 'Client Review'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="review-display">
                                <div class="stars-display">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $review['rating']): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <span style="color: #333; font-size: 1.2rem; margin-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>: 10px;">
                                        <?php echo $review['rating']; ?>/5
                                    </span>
                                </div>
                                
                                <?php if (!empty($review['comment'])): ?>
                                <p style="margin-top: 15px; color: #666; line-height: 1.6;">
                                    <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                </p>
                                <?php endif; ?>
                                
                                <p style="margin-top: 15px; color: #999; font-size: 0.9rem;">
                                    <i class="fas fa-clock"></i>
                                    <?php echo formatDate($review['created_at'], $lang); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-12 col-lg-4">
                    <!-- معلومات الحجز -->
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-info-circle"></i>
                                <?php echo $lang === 'ar' ? 'معلومات الحجز' : 'Booking Info'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="booking-info-card">
                                <div class="info-row">
                                    <span class="info-label">
                                        <i class="fas fa-hashtag"></i>
                                        <?php echo $lang === 'ar' ? 'رقم الحجز' : 'Booking ID'; ?>
                                    </span>
                                    <span class="info-value">#<?php echo $booking['booking_id']; ?></span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo $lang === 'ar' ? 'التاريخ' : 'Date'; ?>
                                    </span>
                                    <span class="info-value">
                                        <?php 
                                        if (!empty($booking['booking_date'])) {
                                            echo formatDate($booking['booking_date'], $lang);
                                        } elseif (!empty($booking['appointment_date'])) {
                                            echo formatDate($booking['appointment_date'], $lang);
                                        } else {
                                            echo $lang === 'ar' ? 'غير محدد' : 'Not specified';
                                        }
                                        ?>
                                    </span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">
                                        <i class="fas fa-clock"></i>
                                        <?php echo $lang === 'ar' ? 'الوقت' : 'Time'; ?>
                                    </span>
                                    <span class="info-value">
                                        <?php 
                                        if (!empty($booking['booking_time'])) {
                                            echo date('h:i A', strtotime($booking['booking_time']));
                                        } elseif (!empty($booking['appointment_time'])) {
                                            echo date('h:i A', strtotime($booking['appointment_time']));
                                        } else {
                                            echo $lang === 'ar' ? 'غير محدد' : 'Not specified';
                                        }
                                        ?>
                                    </span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">
                                        <i class="fas fa-hourglass-half"></i>
                                        <?php echo $lang === 'ar' ? 'المدة' : 'Duration'; ?>
                                    </span>
                                    <span class="info-value">
                                        <?php 
                                        if (!empty($booking['duration'])) {
                                            echo $booking['duration'] . ' ' . ($lang === 'ar' ? 'دقيقة' : 'min');
                                        } elseif (!empty($booking['session_duration'])) {
                                            echo $booking['session_duration'] . ' ' . ($lang === 'ar' ? 'دقيقة' : 'min');
                                        } else {
                                            echo $lang === 'ar' ? 'غير محدد' : 'Not specified';
                                        }
                                        ?>
                                    </span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">
                                        <i class="fas fa-dollar-sign"></i>
                                        <?php echo $lang === 'ar' ? 'السعر' : 'Price'; ?>
                                    </span>
                                    <span class="info-value">
                                        <?php 
                                        $price = 0;
                                        if (!empty($booking['total_price'])) {
                                            $price = $booking['total_price'];
                                        } elseif (!empty($booking['service_price'])) {
                                            $price = $booking['service_price'];
                                        } elseif (!empty($booking['price'])) {
                                            $price = $booking['price'];
                                        }
                                        echo number_format($price, 2);
                                        ?> <?php echo $lang === 'ar' ? 'ريال' : 'SAR'; ?>
                                    </span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">
                                        <i class="fas fa-flag"></i>
                                        <?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?>
                                    </span>
                                    <span class="badge badge-<?php echo $status_colors[$booking['status']]; ?>">
                                        <?php echo $status_labels[$booking['status']]; ?>
                                    </span>
                                </div>
                                
                                <div class="info-row">
                                    <span class="info-label">
                                        <i class="fas fa-calendar-plus"></i>
                                        <?php echo $lang === 'ar' ? 'تاريخ الإنشاء' : 'Created At'; ?>
                                    </span>
                                    <span class="info-value" style="font-size: 0.85rem;"><?php echo formatDate($booking['created_at'], $lang); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- الإجراءات -->
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-tasks"></i>
                                <?php echo $lang === 'ar' ? 'الإجراءات' : 'Actions'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="action-buttons">
                                <?php if ($booking['status'] === 'pending'): ?>
                                    <form method="POST" style="width: 100%;">
                                        <button type="submit" name="confirm_booking" class="btn btn-success" style="width: 100%; margin-bottom: 10px;">
                                            <i class="fas fa-check"></i>
                                            <?php echo $lang === 'ar' ? 'تأكيد الحجز' : 'Confirm Booking'; ?>
                                        </button>
                                    </form>
                                    
                                    <button type="button" class="btn btn-danger" style="width: 100%;" onclick="openRejectModal()">
                                        <i class="fas fa-times"></i>
                                        <?php echo $lang === 'ar' ? 'رفض الحجز' : 'Reject Booking'; ?>
                                    </button>
                                <?php endif; ?>
                                
                                <?php if ($booking['status'] === 'confirmed'): ?>
                                    <form method="POST" style="width: 100%;">
                                        <button type="submit" name="complete_booking" class="btn btn-success" style="width: 100%; margin-bottom: 10px;">
                                            <i class="fas fa-check-double"></i>
                                            <?php echo $lang === 'ar' ? 'إتمام الجلسة' : 'Complete Session'; ?>
                                        </button>
                                    </form>
                                    
                                    <button type="button" class="btn btn-warning" style="width: 100%;" onclick="openCancelModal()">
                                        <i class="fas fa-ban"></i>
                                        <?php echo $lang === 'ar' ? 'إلغاء الحجز' : 'Cancel Booking'; ?>
                                    </button>
                                <?php endif; ?>
                                
                                <?php if (in_array($booking['status'], ['completed', 'cancelled', 'rejected'])): ?>
                                    <div class="alert alert-info" style="width: 100%; margin: 0;">
                                        <i class="fas fa-info-circle"></i>
                                        <?php 
                                        if ($booking['status'] === 'completed') {
                                            echo $lang === 'ar' ? 'تم إتمام هذا الحجز' : 'This booking is completed';
                                        } elseif ($booking['status'] === 'cancelled') {
                                            echo $lang === 'ar' ? 'تم إلغاء هذا الحجز' : 'This booking is cancelled';
                                        } else {
                                            echo $lang === 'ar' ? 'تم رفض هذا الحجز' : 'This booking is rejected';
                                        }
                                        ?>
                                    </div>
                                    
                                    <?php if (!empty($booking['rejection_reason'])): ?>
                                    <div style="margin-top: 15px; padding: 15px; background: #fff3cd; border-radius: 8px; width: 100%;">
                                        <strong><?php echo $lang === 'ar' ? 'سبب الرفض:' : 'Rejection Reason:'; ?></strong>
                                        <p style="margin: 5px 0 0 0;"><?php echo htmlspecialchars($booking['rejection_reason']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($booking['cancellation_reason'])): ?>
                                    <div style="margin-top: 15px; padding: 15px; background: #fff3cd; border-radius: 8px; width: 100%;">
                                        <strong><?php echo $lang === 'ar' ? 'سبب الإلغاء:' : 'Cancellation Reason:'; ?></strong>
                                        <p style="margin: 5px 0 0 0;"><?php echo htmlspecialchars($booking['cancellation_reason']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal رفض الحجز -->
    <div id="rejectModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-times-circle"></i>
                <?php echo $lang === 'ar' ? 'رفض الحجز' : 'Reject Booking'; ?>
            </h3>
            
            <form method="POST">
                <div class="form-group">
                    <label><?php echo $lang === 'ar' ? 'سبب الرفض' : 'Rejection Reason'; ?> *</label>
                    <textarea name="rejection_reason" class="form-control" rows="4" required 
                              placeholder="<?php echo $lang === 'ar' ? 'يرجى توضيح سبب رفض الحجز...' : 'Please explain why you are rejecting this booking...'; ?>"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="reject_booking" class="btn btn-danger">
                        <i class="fas fa-times"></i>
                        <?php echo $lang === 'ar' ? 'تأكيد الرفض' : 'Confirm Rejection'; ?>
                    </button>
                    <button type="button" class="btn btn-outline" onclick="closeRejectModal()">
                        <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                        <?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal إلغاء الحجز -->
    <div id="cancelModal" class="modal">
        <div class="modal-content">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-ban"></i>
                <?php echo $lang === 'ar' ? 'إلغاء الحجز' : 'Cancel Booking'; ?>
            </h3>
            
            <form method="POST">
                <div class="form-group">
                    <label><?php echo $lang === 'ar' ? 'سبب الإلغاء' : 'Cancellation Reason'; ?> *</label>
                    <textarea name="cancellation_reason" class="form-control" rows="4" required 
                              placeholder="<?php echo $lang === 'ar' ? 'يرجى توضيح سبب إلغاء الحجز...' : 'Please explain why you are cancelling this booking...'; ?>"></textarea>
                </div>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" name="cancel_booking" class="btn btn-warning">
                        <i class="fas fa-ban"></i>
                        <?php echo $lang === 'ar' ? 'تأكيد الإلغاء' : 'Confirm Cancellation'; ?>
                    </button>
                    <button type="button" class="btn btn-outline" onclick="closeCancelModal()">
                        <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                        <?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        <?php if (isset($_SESSION['success_message'])): ?>
        toastr.success("<?php echo $_SESSION['success_message']; ?>");
        <?php unset($_SESSION['success_message']); endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        toastr.error("<?php echo $_SESSION['error_message']; ?>");
        <?php unset($_SESSION['error_message']); endif; ?>
        
        function openRejectModal() {
            document.getElementById('rejectModal').classList.add('active');
        }
        
        function closeRejectModal() {
            document.getElementById('rejectModal').classList.remove('active');
        }
        
        function openCancelModal() {
            document.getElementById('cancelModal').classList.add('active');
        }
        
        function closeCancelModal() {
            document.getElementById('cancelModal').classList.remove('active');
        }
        
        // إغلاق Modal عند الضغط خارجه
        document.getElementById('rejectModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeRejectModal();
            }
        });
        
        document.getElementById('cancelModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeCancelModal();
            }
        });
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>