<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

// التحقق من تسجيل الدخول كعميل
if (!isLoggedIn() || $_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$pageTitle = $lang === 'ar' ? 'حجز استشارة' : 'Book Consultation';

// التحقق من وجود معرف الخبير
if (!isset($_GET['expert_id']) || !is_numeric($_GET['expert_id'])) {
    redirect(SITE_URL . '/experts.php');
}

$expert_id = (int)$_GET['expert_id'];
$service_id = isset($_GET['service_id']) ? (int)$_GET['service_id'] : null;

// جلب بيانات الخبير
try {
    $stmt = $pdo->prepare("
        SELECT u.full_name, u.profile_image, e.* 
        FROM experts e
        INNER JOIN users u ON e.user_id = u.user_id
        WHERE e.expert_id = ? AND u.status = 'active'
    ");
    $stmt->execute([$expert_id]);
    $expert = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$expert) {
        redirect(SITE_URL . '/experts.php');
    }
} catch (PDOException $e) {
    redirect(SITE_URL . '/experts.php');
}

// جلب خدمات الخبير
try {
    $stmt = $pdo->prepare("
        SELECT es.*, s.name_ar, s.name_en, s.icon, ss.name_ar as sub_name_ar, ss.name_en as sub_name_en
        FROM expert_services es
        INNER JOIN services s ON es.service_id = s.service_id
        LEFT JOIN sub_services ss ON es.sub_service_id = ss.sub_service_id
        WHERE es.expert_id = ? AND es.status = 'active'
    ");
    $stmt->execute([$expert_id]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $services = [];
}

// إذا لم توجد خدمات، إضافة خدمة افتراضية
if (empty($services)) {
    $services[] = [
        'expert_service_id' => 0,
        'name_ar' => 'استشارة عامة',
        'name_en' => 'General Consultation',
        'icon' => 'fas fa-comments',
        'sub_name_ar' => null,
        'sub_name_en' => null,
        'duration_minutes' => 60,
        'price' => $expert['hourly_rate'] ?: 200.00
    ];
}

// معالجة نموذج الحجز
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expert_service_id = filter_input(INPUT_POST, 'expert_service_id', FILTER_VALIDATE_INT);
    $booking_date = filter_input(INPUT_POST, 'booking_date', FILTER_SANITIZE_STRING);
    $booking_time = filter_input(INPUT_POST, 'booking_time', FILTER_SANITIZE_STRING);
    $notes = filter_input(INPUT_POST, 'notes', FILTER_SANITIZE_STRING);
    
    // التحقق من البيانات
    if (!$expert_service_id && $expert_service_id !== 0) {
        $errors[] = $lang === 'ar' ? 'يرجى اختيار الخدمة' : 'Please select a service';
    }
    
    if (!$booking_date) {
        $errors[] = $lang === 'ar' ? 'يرجى اختيار التاريخ' : 'Please select a date';
    } else {
        // تحسين التحقق من التاريخ
        $selected_date = DateTime::createFromFormat('Y-m-d', $booking_date);
        $today = new DateTime();
        $today->setTime(0, 0, 0);
        
        if (!$selected_date) {
            $errors[] = $lang === 'ar' ? 'التاريخ غير صحيح' : 'Invalid date format';
        } elseif ($selected_date < $today) {
            $errors[] = $lang === 'ar' ? 'لا يمكن الحجز في تاريخ سابق' : 'Cannot book in past date';
        }
    }
    
    if (!$booking_time) {
        $errors[] = $lang === 'ar' ? 'يرجى اختيار الوقت' : 'Please select a time';
    }
    
    if (empty($errors)) {
        try {
            // جلب تفاصيل الخدمة
            if ($expert_service_id > 0) {
                $stmt = $pdo->prepare("SELECT * FROM expert_services WHERE expert_service_id = ? AND expert_id = ?");
                $stmt->execute([$expert_service_id, $expert_id]);
                $selected_service = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                // خدمة افتراضية
                $selected_service = [
                    'expert_service_id' => null,
                    'duration_minutes' => 60,
                    'price' => $expert['hourly_rate'] ?: 200.00
                ];
            }
            
            if ($selected_service) {
                $client_id = $_SESSION['user_id'];
                $duration = $selected_service['duration_minutes'];
                $total_price = $selected_service['price'];
                
                // التحقق من تعارض الأوقات
                $end_time = date('H:i:s', strtotime($booking_time) + ($duration * 60));
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) FROM bookings 
                    WHERE expert_id = ? 
                    AND booking_date = ? 
                    AND status NOT IN ('cancelled', 'refunded')
                    AND (
                        (booking_time <= ? AND ADDTIME(booking_time, SEC_TO_TIME(duration_minutes * 60)) > ?)
                        OR (booking_time < ? AND ADDTIME(booking_time, SEC_TO_TIME(duration_minutes * 60)) >= ?)
                    )
                ");
                $stmt->execute([$expert_id, $booking_date, $booking_time, $booking_time, $end_time, $end_time]);
                $conflict = $stmt->fetchColumn();
                
                if ($conflict > 0) {
                    $errors[] = $lang === 'ar' ? 'هذا الوقت محجوز بالفعل. يرجى اختيار وقت آخر' : 'This time slot is already booked. Please choose another time';
                } else {
                    // إنشاء الحجز - الكود المصحح
                    $stmt = $pdo->prepare("
                        INSERT INTO bookings (client_id, expert_id, expert_service_id, booking_date, booking_time, 
                                            duration_minutes, total_price, notes, 
                                            status, payment_status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')
                    ");
                    
                    $stmt->execute([
                        $client_id,
                        $expert_id,
                        $expert_service_id > 0 ? $expert_service_id : null,
                        $booking_date,
                        $booking_time,
                        $duration,
                        $total_price,
                        $notes
                    ]);
                    
                    $booking_id = $pdo->lastInsertId();
                    
                    // إنشاء إشعار للخبير
                    try {
                        $stmt = $pdo->prepare("
                            INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link)
                            VALUES (?, ?, ?, ?, ?, 'booking', ?)
                        ");
                        
                        $stmt->execute([
                            $expert['user_id'],
                            'حجز جديد',
                            'New Booking',
                            'لديك حجز جديد من عميل',
                            'You have a new booking from a client',
                            SITE_URL . '/expert/bookings.php?id=' . $booking_id
                        ]);
                    } catch (PDOException $e) {
                        // إذا فشل إنشاء الإشعار، نكمل العملية
                        error_log("Notification error: " . $e->getMessage());
                    }
                    
                    // الانتقال لصفحة الدفع
                    $_SESSION['pending_booking_id'] = $booking_id;
                    redirect(SITE_URL . '/payment.php?booking_id=' . $booking_id);
                }
            } else {
                $errors[] = $lang === 'ar' ? 'الخدمة المحددة غير متاحة' : 'Selected service is not available';
            }
        } catch (PDOException $e) {
            error_log("Booking error: " . $e->getMessage());
            $errors[] = $lang === 'ar' ? 'حدث خطأ أثناء الحجز. يرجى المحاولة مرة أخرى' : 'An error occurred while booking. Please try again';
            
            // إضافة تفاصيل الخطأ للت debugging
            if (DEBUG_MODE) {
                $errors[] = "Debug: " . $e->getMessage();
            }
        }
    }
}

// تحويل بيانات الخدمات لـ JSON للاستخدام في JavaScript
$services_json = json_encode($services);
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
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
    
    <style>
        .booking-container {
            max-width: 900px;
            margin: 50px auto;
            padding: 0 15px;
        }
        
        .expert-info-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .expert-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #006C35;
        }
        
        .expert-details h2 {
            margin: 0 0 10px 0;
            color: #006C35;
        }
        
        .expert-details p {
            margin: 5px 0;
            color: #666;
        }
        
        .booking-form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }
        
        .form-group label .required {
            color: #e74c3c;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            font-family: 'Cairo', sans-serif;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #006C35;
            box-shadow: 0 0 0 3px rgba(0, 108, 53, 0.1);
        }
        
        .service-option {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 15px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .service-option:hover {
            border-color: #006C35;
            background: #f8f9fa;
        }
        
        .service-option.selected {
            border-color: #006C35;
            background: rgba(0, 108, 53, 0.05);
        }
        
        .service-option input[type="radio"] {
            display: none;
        }
        
        .service-info {
            flex: 1;
        }
        
        .service-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .service-duration {
            color: #666;
            font-size: 0.9rem;
        }
        
        .service-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: #006C35;
        }
        
        .booking-summary {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .summary-row:last-child {
            border-bottom: none;
            padding-top: 15px;
            margin-top: 10px;
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .btn-submit {
            width: 100%;
            padding: 15px;
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            .expert-info-card {
                flex-direction: column;
                text-align: center;
            }
            
            .booking-form-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

<!-- Navigation -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-container">
            <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                <i class="fas fa-handshake"></i>
                <span><?php echo trans('site_name'); ?></span>
            </a>
            
            <ul class="navbar-menu" id="navbarMenu">
                <li><a href="<?php echo SITE_URL; ?>/index.php"><?php echo trans('home'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/services.php"><?php echo trans('services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/experts.php"><?php echo trans('experts'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/about.php"><?php echo trans('about'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/client/dashboard.php">
                    <i class="fas fa-th-large"></i>
                    <?php echo trans('dashboard'); ?>
                </a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <?php echo trans('logout'); ?>
                </a></li>
            </ul>
            
            <button class="navbar-toggle" id="navbarToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</nav>

<div class="booking-container">
    <!-- معلومات الخبير -->
    <div class="expert-info-card">
        <img src="<?php echo !empty($expert['profile_image']) ? SITE_URL . '/uploads/profiles/' . $expert['profile_image'] : 'https://ui-avatars.com/api/?name=' . urlencode($expert['full_name']) . '&size=160&background=006C35&color=fff&bold=true'; ?>" 
             alt="<?php echo htmlspecialchars($expert['full_name']); ?>" 
             class="expert-avatar">
        <div class="expert-details">
            <h2><?php echo htmlspecialchars($expert['full_name']); ?></h2>
            <p>
                <i class="fas fa-briefcase"></i>
                <?php echo htmlspecialchars($expert['specialization'] ?: ($lang === 'ar' ? 'خبير' : 'Expert')); ?>
            </p>
            <p>
                <i class="fas fa-star" style="color: #FFD700;"></i>
                <?php echo number_format($expert['average_rating'], 1); ?>
                (<?php echo $expert['total_sessions']; ?> <?php echo $lang === 'ar' ? 'جلسة' : 'sessions'; ?>)
            </p>
        </div>
    </div>
    
    <!-- نموذج الحجز -->
    <div class="booking-form-card">
        <h2 style="margin-bottom: 25px;">
            <i class="fas fa-calendar-check"></i>
            <?php echo $lang === 'ar' ? 'احجز استشارتك' : 'Book Your Consultation'; ?>
        </h2>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>: 20px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="bookingForm">
            <!-- اختيار الخدمة -->
            <div class="form-group">
                <label>
                    <?php echo $lang === 'ar' ? 'اختر الخدمة' : 'Select Service'; ?>
                    <span class="required">*</span>
                </label>
                
                <?php foreach ($services as $service): ?>
                    <label class="service-option" data-service-id="<?php echo $service['expert_service_id']; ?>">
                        <input type="radio" 
                               name="expert_service_id" 
                               value="<?php echo $service['expert_service_id']; ?>"
                               data-price="<?php echo $service['price']; ?>"
                               data-duration="<?php echo $service['duration_minutes']; ?>"
                               data-name="<?php echo htmlspecialchars($lang === 'ar' ? $service['name_ar'] : $service['name_en']); ?><?php echo $service['sub_name_ar'] ? ' - ' . htmlspecialchars($lang === 'ar' ? $service['sub_name_ar'] : $service['sub_name_en']) : ''; ?>"
                               <?php echo ($service_id && $service['expert_service_id'] == $service_id) || (count($services) === 1) ? 'checked' : ''; ?>
                               required>
                        <div style="display: flex; justify-content: space-between; width: 100%; align-items: center;">
                            <div class="service-info">
                                <div class="service-name">
                                    <i class="<?php echo $service['icon']; ?>" style="color: #006C35;"></i>
                                    <?php echo htmlspecialchars($lang === 'ar' ? $service['name_ar'] : $service['name_en']); ?>
                                    <?php if ($service['sub_name_ar']): ?>
                                        - <?php echo htmlspecialchars($lang === 'ar' ? $service['sub_name_ar'] : $service['sub_name_en']); ?>
                                    <?php endif; ?>
                                </div>
                                <div class="service-duration">
                                    <i class="fas fa-clock"></i>
                                    <?php echo $service['duration_minutes']; ?> <?php echo $lang === 'ar' ? 'دقيقة' : 'minutes'; ?>
                                </div>
                            </div>
                            <div class="service-price">
                                <?php echo formatPrice($service['price'], $lang); ?>
                            </div>
                        </div>
                    </label>
                <?php endforeach; ?>
            </div>
            
            <!-- التاريخ -->
            <div class="form-group">
                <label for="booking_date">
                    <?php echo $lang === 'ar' ? 'تاريخ الاستشارة' : 'Consultation Date'; ?>
                    <span class="required">*</span>
                </label>
                <input type="date" 
                       id="booking_date" 
                       name="booking_date" 
                       class="form-control"
                       min="<?php echo date('Y-m-d'); ?>"
                       value="<?php echo isset($_POST['booking_date']) ? htmlspecialchars($_POST['booking_date']) : ''; ?>"
                       required>
                <small style="color: #666; margin-top: 5px; display: block;">
                    <?php echo $lang === 'ar' ? 'يمكنك الحجز من اليوم فصاعداً' : 'You can book from today onwards'; ?>
                </small>
            </div>
            
            <!-- الوقت -->
            <div class="form-group">
                <label for="booking_time">
                    <?php echo $lang === 'ar' ? 'وقت الاستشارة' : 'Consultation Time'; ?>
                    <span class="required">*</span>
                </label>
                <input type="time" 
                       id="booking_time" 
                       name="booking_time" 
                       class="form-control"
                       min="09:00"
                       max="22:00"
                       step="900"
                       value="<?php echo isset($_POST['booking_time']) ? htmlspecialchars($_POST['booking_time']) : ''; ?>"
                       required>
                <small style="color: #666; margin-top: 5px; display: block;">
                    <?php echo $lang === 'ar' ? 'أوقات العمل: 9:00 صباحاً - 10:00 مساءً' : 'Working hours: 9:00 AM - 10:00 PM'; ?>
                </small>
            </div>
            
            <!-- ملاحظات -->
            <div class="form-group">
                <label for="notes">
                    <?php echo $lang === 'ar' ? 'ملاحظات إضافية (اختياري)' : 'Additional Notes (Optional)'; ?>
                </label>
                <textarea id="notes" 
                          name="notes" 
                          class="form-control" 
                          rows="4"
                          placeholder="<?php echo $lang === 'ar' ? 'أضف أي تفاصيل أو متطلبات خاصة...' : 'Add any details or special requirements...'; ?>"><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
            </div>
            
            <!-- ملخص الحجز -->
            <div class="booking-summary" id="bookingSummary" style="display: none;">
                <h3 style="margin-bottom: 15px; color: #006C35;">
                    <i class="fas fa-file-invoice"></i>
                    <?php echo $lang === 'ar' ? 'ملخص الحجز' : 'Booking Summary'; ?>
                </h3>
                
                <div class="summary-row">
                    <span><?php echo $lang === 'ar' ? 'الخدمة:' : 'Service:'; ?></span>
                    <strong id="summaryService">-</strong>
                </div>
                
                <div class="summary-row">
                    <span><?php echo $lang === 'ar' ? 'التاريخ:' : 'Date:'; ?></span>
                    <strong id="summaryDate">-</strong>
                </div>
                
                <div class="summary-row">
                    <span><?php echo $lang === 'ar' ? 'الوقت:' : 'Time:'; ?></span>
                    <strong id="summaryTime">-</strong>
                </div>
                
                <div class="summary-row">
                    <span><?php echo $lang === 'ar' ? 'المدة:' : 'Duration:'; ?></span>
                    <strong id="summaryDuration">-</strong>
                </div>
                
                <div class="summary-row">
                    <span style="font-size: 1.2rem; font-weight: 600;"><?php echo $lang === 'ar' ? 'الإجمالي:' : 'Total:'; ?></span>
                    <strong id="summaryPrice" style="font-size: 1.4rem; color: #006C35;">-</strong>
                </div>
            </div>
            
            <!-- زر الإرسال -->
            <button type="submit" class="btn btn-primary btn-submit">
                <i class="fas fa-check-circle"></i>
                <?php echo $lang === 'ar' ? 'تأكيد الحجز والانتقال للدفع' : 'Confirm Booking & Proceed to Payment'; ?>
            </button>
        </form>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-bottom">
            <p>&copy; 2025 <?php echo trans('site_name'); ?>. <?php echo trans('all_rights_reserved'); ?></p>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
const lang = '<?php echo $lang; ?>';

// Mobile menu toggle
document.getElementById('navbarToggle')?.addEventListener('click', function() {
    document.getElementById('navbarMenu').classList.toggle('active');
});

// Service selection
let selectedService = null;

document.querySelectorAll('.service-option input[type="radio"]').forEach(radio => {
    radio.addEventListener('change', function() {
        document.querySelectorAll('.service-option').forEach(opt => opt.classList.remove('selected'));
        if (this.checked) {
            this.closest('.service-option').classList.add('selected');
            selectedService = {
                price: parseFloat(this.dataset.price),
                duration: parseInt(this.dataset.duration),
                name: this.dataset.name
            };
            updateSummary();
        }
    });
});

// Trigger change for pre-selected service
document.querySelector('.service-option input[type="radio"]:checked')?.dispatchEvent(new Event('change'));

// Update summary
function updateSummary() {
    const date = document.getElementById('booking_date').value;
    const time = document.getElementById('booking_time').value;
    
    if (selectedService && date && time) {
        document.getElementById('bookingSummary').style.display = 'block';
        document.getElementById('summaryService').textContent = selectedService.name;
        document.getElementById('summaryDate').textContent = date;
        document.getElementById('summaryTime').textContent = time;
        document.getElementById('summaryDuration').textContent = selectedService.duration + (lang === 'ar' ? ' دقيقة' : ' minutes');
        document.getElementById('summaryPrice').textContent = formatPrice(selectedService.price);
    }
}

function formatPrice(price) {
    return lang === 'ar' ? price.toFixed(2) + ' ريال' : 'SAR ' + price.toFixed(2);
}

document.getElementById('booking_date')?.addEventListener('change', updateSummary);
document.getElementById('booking_time')?.addEventListener('change', updateSummary);

// Form validation
document.getElementById('bookingForm')?.addEventListener('submit', function(e) {
    const date = document.getElementById('booking_date').value;
    const time = document.getElementById('booking_time').value;
    
    if (!date || !time || !selectedService) {
        e.preventDefault();
        alert(lang === 'ar' ? 'يرجى إكمال جميع الحقول المطلوبة' : 'Please complete all required fields');
    }
});
</script>

</body>
</html>