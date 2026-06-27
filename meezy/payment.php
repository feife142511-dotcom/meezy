<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn() || $_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// التحقق من معرف الحجز
if (!isset($_GET['booking_id']) || !is_numeric($_GET['booking_id'])) {
    redirect(SITE_URL . '/client/bookings.php');
}

$booking_id = (int)$_GET['booking_id'];

// جلب تفاصيل الحجز
try {
    $stmt = $pdo->prepare("
        SELECT b.*, 
               u.full_name as expert_name,
               u.profile_image,
               COALESCE(s.name_ar, 'استشارة عامة') as service_name_ar,
               COALESCE(s.name_en, 'General Consultation') as service_name_en
        FROM bookings b
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users u ON e.user_id = u.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        WHERE b.booking_id = ? AND b.client_id = ?
    ");
    $stmt->execute([$booking_id, $user['user_id']]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        redirect(SITE_URL . '/client/bookings.php');
    }
} catch (PDOException $e) {
    redirect(SITE_URL . '/client/bookings.php');
}

// معالجة الدفع (محاكاة بسيطة)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING);
    
    if ($payment_method) {
        try {
            // تحديث حالة الدفع
            $stmt = $pdo->prepare("
                UPDATE bookings 
                SET payment_status = 'paid', 
                    payment_method = ?,
                    status = 'confirmed'
                WHERE booking_id = ?
            ");
            $stmt->execute([$payment_method, $booking_id]);
            
            // إنشاء إشعار للعميل
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link)
                VALUES (?, ?, ?, ?, ?, 'payment', ?)
            ");
            $stmt->execute([
                $user['user_id'],
                'تم تأكيد الحجز',
                'Booking Confirmed',
                'تم تأكيد حجزك وسيتم التواصل معك قريباً',
                'Your booking has been confirmed and you will be contacted soon',
                SITE_URL . '/client/bookings.php'
            ]);
            
            $_SESSION['success_message'] = $lang === 'ar' ? 'تم تأكيد الحجز والدفع بنجاح!' : 'Booking and payment confirmed successfully!';
            redirect(SITE_URL . '/client/bookings.php');
        } catch (PDOException $e) {
            $error = $lang === 'ar' ? 'حدث خطأ أثناء الدفع' : 'An error occurred during payment';
        }
    }
}

$pageTitle = $lang === 'ar' ? 'الدفع' : 'Payment';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <!-- Responsive CSS -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
    
    <style>
        .payment-container {
            max-width: 700px;
            margin: 50px auto;
            padding: 0 15px;
        }
        
        .payment-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .success-icon {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .success-icon i {
            font-size: 5rem;
            color: #28a745;
        }
        
        .booking-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .detail-row:last-child {
            border-bottom: none;
        }
        
        .payment-methods {
            display: grid;
            gap: 15px;
            margin-bottom: 25px;
        }
        
        .payment-option {
            padding: 20px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .payment-option:hover {
            border-color: #006C35;
            background: #f8f9fa;
        }
        
        .payment-option input[type="radio"] {
            width: 20px;
            height: 20px;
            accent-color: #006C35;
        }
        
        .payment-option.selected {
            border-color: #006C35;
            background: rgba(0, 108, 53, 0.05);
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

<nav class="navbar">
    <div class="container">
        <div class="navbar-container">
            <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                <i class="fas fa-handshake"></i>
                <?php echo trans('site_name'); ?>
            </a>
        </div>
    </div>
</nav>

<div class="payment-container">
    <div class="payment-card">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        
        <h2 style="text-align: center; color: #006C35; margin-bottom: 10px;">
            <?php echo $lang === 'ar' ? 'تم إنشاء الحجز بنجاح!' : 'Booking Created Successfully!'; ?>
        </h2>
        <p style="text-align: center; color: #666; margin-bottom: 30px;">
            <?php echo $lang === 'ar' ? 'يرجى إكمال عملية الدفع لتأكيد حجزك' : 'Please complete the payment to confirm your booking'; ?>
        </p>
        
        <div class="booking-details">
            <h3 style="margin-bottom: 15px; color: #333;">
                <i class="fas fa-file-invoice"></i>
                <?php echo $lang === 'ar' ? 'تفاصيل الحجز' : 'Booking Details'; ?>
            </h3>
            
            <div class="detail-row">
                <span><?php echo $lang === 'ar' ? 'الخبير:' : 'Expert:'; ?></span>
                <strong><?php echo htmlspecialchars($booking['expert_name']); ?></strong>
            </div>
            
            <div class="detail-row">
                <span><?php echo $lang === 'ar' ? 'الخدمة:' : 'Service:'; ?></span>
                <strong><?php echo htmlspecialchars($lang === 'ar' ? $booking['service_name_ar'] : $booking['service_name_en']); ?></strong>
            </div>
            
            <div class="detail-row">
                <span><?php echo $lang === 'ar' ? 'التاريخ:' : 'Date:'; ?></span>
                <strong><?php echo formatDate($booking['booking_date'], $lang); ?></strong>
            </div>
            
            <div class="detail-row">
                <span><?php echo $lang === 'ar' ? 'الوقت:' : 'Time:'; ?></span>
                <strong><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></strong>
            </div>
            
            <div class="detail-row">
                <span><?php echo $lang === 'ar' ? 'المدة:' : 'Duration:'; ?></span>
                <strong><?php echo $booking['duration_minutes']; ?> <?php echo $lang === 'ar' ? 'دقيقة' : 'minutes'; ?></strong>
            </div>
            
            <!-- ✅ الكود المصحح - السطر 230 -->
            <?php if (isset($booking['discount']) && $booking['discount'] > 0): ?>
            <div class="detail-row" style="color: #27ae60;">
                <span><?php echo $lang === 'ar' ? 'الخصم:' : 'Discount:'; ?></span>
                <strong>- <?php echo formatPrice($booking['discount'], $lang); ?></strong>
            </div>
            <?php endif; ?>
            
            <div class="detail-row">
                <span style="font-size: 1.2rem; font-weight: 600;"><?php echo $lang === 'ar' ? 'المبلغ الإجمالي:' : 'Total Amount:'; ?></span>
                <strong style="font-size: 1.4rem; color: #006C35;"><?php echo formatPrice($booking['total_price'], $lang); ?></strong>
            </div>
        </div>
        
        <?php if (isset($error)): ?>
        <div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
            <?php echo $error; ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-credit-card"></i>
                <?php echo $lang === 'ar' ? 'اختر طريقة الدفع' : 'Select Payment Method'; ?>
            </h3>
            
            <div class="payment-methods">
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="credit_card" required>
                    <i class="fas fa-credit-card" style="font-size: 1.5rem; color: #006C35;"></i>
                    <div>
                        <strong><?php echo $lang === 'ar' ? 'بطاقة ائتمانية' : 'Credit Card'; ?></strong>
                        <p style="margin: 5px 0 0 0; font-size: 0.875rem; color: #666;">
                            <?php echo $lang === 'ar' ? 'Visa, Mastercard, Mada' : 'Visa, Mastercard, Mada'; ?>
                        </p>
                    </div>
                </label>
                
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="apple_pay">
                    <i class="fab fa-apple-pay" style="font-size: 1.5rem; color: #006C35;"></i>
                    <div>
                        <strong><?php echo $lang === 'ar' ? 'Apple Pay' : 'Apple Pay'; ?></strong>
                        <p style="margin: 5px 0 0 0; font-size: 0.875rem; color: #666;">
                            <?php echo $lang === 'ar' ? 'دفع سريع وآمن' : 'Fast and secure payment'; ?>
                        </p>
                    </div>
                </label>
                
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="stc_pay">
                    <i class="fas fa-mobile-alt" style="font-size: 1.5rem; color: #006C35;"></i>
                    <div>
                        <strong><?php echo $lang === 'ar' ? 'STC Pay' : 'STC Pay'; ?></strong>
                        <p style="margin: 5px 0 0 0; font-size: 0.875rem; color: #666;">
                            <?php echo $lang === 'ar' ? 'الدفع عبر STC Pay' : 'Payment via STC Pay'; ?>
                        </p>
                    </div>
                </label>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 1.1rem; font-weight: 600;">
                <i class="fas fa-lock"></i>
                <?php echo $lang === 'ar' ? 'إتمام الدفع' : 'Complete Payment'; ?>
            </button>
            
            <p style="text-align: center; color: #666; margin-top: 15px; font-size: 0.875rem;">
                <i class="fas fa-shield-alt"></i>
                <?php echo $lang === 'ar' ? 'الدفع آمن ومشفر بالكامل' : 'Payment is secure and fully encrypted'; ?>
            </p>
        </form>
        
        <div style="text-align: center; margin-top: 20px;">
            <a href="<?php echo SITE_URL; ?>/client/bookings.php" style="color: #666; text-decoration: none;">
                <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                <?php echo $lang === 'ar' ? 'العودة للحجوزات' : 'Back to Bookings'; ?>
            </a>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.payment-option').forEach(option => {
    option.addEventListener('click', function() {
        document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('selected'));
        this.classList.add('selected');
        this.querySelector('input[type="radio"]').checked = true;
    });
});
</script>

</body>
</html>