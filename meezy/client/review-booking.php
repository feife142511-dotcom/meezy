<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية العميل
if (!isLoggedIn() || $_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];

// التحقق من معرف الحجز
if (!isset($_GET['booking_id']) || !is_numeric($_GET['booking_id'])) {
    $_SESSION['error_message'] = $lang === 'ar' ? 'معرف الحجز غير صحيح' : 'Invalid booking ID';
    redirect(SITE_URL . '/client/bookings.php');
}

$booking_id = (int)$_GET['booking_id'];

// جلب معلومات الحجز
try {
    $stmt = $pdo->prepare("
        SELECT b.*, 
               e.expert_id,
               u.full_name as expert_name,
               u.profile_image as expert_image,
               s.name_ar as service_name_ar,
               s.name_en as service_name_en,
               r.review_id,
               r.rating as existing_rating,
               r.comment as existing_comment
        FROM bookings b
        INNER JOIN experts e ON b.expert_id = e.expert_id
        INNER JOIN users u ON e.user_id = u.user_id
        LEFT JOIN services s ON b.service_id = s.service_id
        LEFT JOIN reviews r ON b.booking_id = r.booking_id AND r.client_id = ?
        WHERE b.booking_id = ? AND b.client_id = ?
    ");
    $stmt->execute([$user_id, $booking_id, $user_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$booking) {
        $_SESSION['error_message'] = $lang === 'ar' ? 'الحجز غير موجود' : 'Booking not found';
        redirect(SITE_URL . '/client/bookings.php');
    }
    
    // التحقق من أن الحجز مكتمل
    if ($booking['status'] !== 'completed') {
        $_SESSION['error_message'] = $lang === 'ar' ? 'لا يمكن تقييم حجز غير مكتمل' : 'Cannot review incomplete booking';
        redirect(SITE_URL . '/client/bookings.php');
    }
    
} catch (PDOException $e) {
    error_log("Booking fetch error: " . $e->getMessage());
    $_SESSION['error_message'] = $lang === 'ar' ? 'حدث خطأ' : 'An error occurred';
    redirect(SITE_URL . '/client/bookings.php');
}

// معالجة إرسال التقييم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    $comment = trim(filter_input(INPUT_POST, 'comment', FILTER_SANITIZE_STRING));
    
    // التحقق من البيانات
    if (empty($rating) || $rating < 1 || $rating > 5) {
        $error = $lang === 'ar' ? 'يرجى اختيار التقييم (1-5 نجوم)' : 'Please select rating (1-5 stars)';
    } elseif (empty($comment)) {
        $error = $lang === 'ar' ? 'يرجى كتابة تعليق' : 'Please write a comment';
    } else {
        try {
            $pdo->beginTransaction();
            
            // التحقق من وجود تقييم سابق
            if (!empty($booking['review_id'])) {
                // تحديث التقييم الموجود
                $stmt = $pdo->prepare("
                    UPDATE reviews 
                    SET rating = ?, comment = ?, updated_at = NOW()
                    WHERE review_id = ?
                ");
                $stmt->execute([$rating, $comment, $booking['review_id']]);
                
                $success_msg = $lang === 'ar' ? 'تم تحديث التقييم بنجاح' : 'Review updated successfully';
            } else {
                // إضافة تقييم جديد
                $stmt = $pdo->prepare("
                    INSERT INTO reviews (expert_id, client_id, booking_id, rating, comment, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $stmt->execute([
                    $booking['expert_id'],
                    $user_id,
                    $booking_id,
                    $rating,
                    $comment
                ]);
                
                $success_msg = $lang === 'ar' ? 'تم إضافة التقييم بنجاح' : 'Review added successfully';
            }
            
            // تحديث متوسط التقييم للخبير
            $stmt = $pdo->prepare("
                UPDATE experts 
                SET average_rating = (
                    SELECT COALESCE(AVG(rating), 0) 
                    FROM reviews 
                    WHERE expert_id = ?
                )
                WHERE expert_id = ?
            ");
            $stmt->execute([$booking['expert_id'], $booking['expert_id']]);
            
            // إرسال إشعار للخبير
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title_ar, title_en, message_ar, message_en, type, link, created_at)
                VALUES (?, ?, ?, ?, ?, 'review', ?, NOW())
            ");
            $expert_user_id = $pdo->query("SELECT user_id FROM experts WHERE expert_id = " . $booking['expert_id'])->fetchColumn();
            $stmt->execute([
                $expert_user_id,
                'تقييم جديد',
                'New Review',
                'تلقيت تقييم جديد من عميل',
                'You received a new review from a client',
                SITE_URL . '/expert/reviews.php'
            ]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = $success_msg;
            redirect(SITE_URL . '/client/bookings.php');
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Review submission error: " . $e->getMessage());
            error_log("SQL Error: " . print_r($stmt->errorInfo(), true));
            $error = $lang === 'ar' ? 'حدث خطأ أثناء إضافة التقييم: ' . $e->getMessage() : 'Error adding review: ' . $e->getMessage();
        }
    }
}

$pageTitle = $lang === 'ar' ? 'تقييم الخدمة' : 'Rate Service';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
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
        .rating-container {
            text-align: center;
            padding: 30px 0;
        }
        
        .star-rating {
            font-size: 3rem;
            color: #ddd;
            cursor: pointer;
            user-select: none;
        }
        
        .star-rating i {
            transition: all 0.2s;
            margin: 0 5px;
        }
        
        .star-rating i:hover,
        .star-rating i.active {
            color: #FFD700;
            transform: scale(1.2);
        }
        
        .expert-card {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 30px;
            text-align: center;
        }
        
        .expert-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            margin: 0 auto 15px;
            border: 4px solid #006C35;
        }
        
        .rating-label {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-top: 15px;
        }
        
        .existing-review-badge {
            background: #ffc107;
            color: #000;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.875rem;
            display: inline-block;
            margin-bottom: 15px;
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
                    <h1>
                        <i class="fas fa-star"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'شارك تجربتك مع الخبير' : 'Share your experience with the expert'; ?></p>
                </div>
                <div>
                    <a href="<?php echo SITE_URL; ?>/client/bookings.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                        <?php echo $lang === 'ar' ? 'رجوع' : 'Back'; ?>
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-lg-8 mx-auto">
                    <div class="card">
                        <div class="card-body">
                            <?php if (!empty($booking['review_id'])): ?>
                            <div class="text-center">
                                <span class="existing-review-badge">
                                    <i class="fas fa-edit"></i>
                                    <?php echo $lang === 'ar' ? 'تعديل التقييم' : 'Edit Review'; ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            
                            <div class="expert-card">
                                <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($booking['expert_name']); ?>&size=200&background=006C35&color=fff&bold=true" 
                                     alt="<?php echo htmlspecialchars($booking['expert_name']); ?>" 
                                     class="expert-avatar">
                                <h3><?php echo htmlspecialchars($booking['expert_name']); ?></h3>
                                <p class="text-gray">
                                    <?php echo $lang === 'ar' ? htmlspecialchars($booking['service_name_ar']) : htmlspecialchars($booking['service_name_en']); ?>
                                </p>
                                <p class="text-gray">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo formatDate($booking['booking_date'], $lang); ?>
                                </p>
                            </div>
                            
                            <?php if (isset($error)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-circle"></i>
                                <?php echo htmlspecialchars($error); ?>
                            </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="" id="reviewForm">
                                <div class="rating-container">
                                    <label class="rating-label">
                                        <?php echo $lang === 'ar' ? 'كيف كانت تجربتك؟' : 'How was your experience?'; ?>
                                    </label>
                                    <div class="star-rating" id="starRating">
                                        <i class="far fa-star" data-rating="1"></i>
                                        <i class="far fa-star" data-rating="2"></i>
                                        <i class="far fa-star" data-rating="3"></i>
                                        <i class="far fa-star" data-rating="4"></i>
                                        <i class="far fa-star" data-rating="5"></i>
                                    </div>
                                    <input type="hidden" name="rating" id="ratingInput" value="<?php echo $booking['existing_rating'] ?? ''; ?>" required>
                                    <p class="text-gray mt-3" id="ratingText">
                                        <?php echo $lang === 'ar' ? 'اختر التقييم' : 'Select rating'; ?>
                                    </p>
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <?php echo $lang === 'ar' ? 'تعليقك' : 'Your Comment'; ?> *
                                    </label>
                                    <textarea name="comment" 
                                              class="form-control" 
                                              rows="5" 
                                              placeholder="<?php echo $lang === 'ar' ? 'اكتب تعليقك هنا...' : 'Write your comment here...'; ?>"
                                              required><?php echo htmlspecialchars($booking['existing_comment'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="text-center">
                                    <button type="submit" name="submit_review" class="btn btn-primary btn-lg">
                                        <i class="fas fa-paper-plane"></i>
                                        <?php echo !empty($booking['review_id']) ? ($lang === 'ar' ? 'تحديث التقييم' : 'Update Review') : ($lang === 'ar' ? 'إرسال التقييم' : 'Submit Review'); ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        const stars = document.querySelectorAll('.star-rating i');
        const ratingInput = document.getElementById('ratingInput');
        const ratingText = document.getElementById('ratingText');
        
        const ratingLabels = {
            ar: ['سيء جداً', 'سيء', 'مقبول', 'جيد', 'ممتاز'],
            en: ['Very Poor', 'Poor', 'Average', 'Good', 'Excellent']
        };
        
        const lang = '<?php echo $lang; ?>';
        
        // تعيين التقييم الموجود
        const existingRating = parseInt('<?php echo $booking['existing_rating'] ?? 0; ?>');
        if (existingRating > 0) {
            updateStars(existingRating);
        }
        
        stars.forEach(star => {
            star.addEventListener('click', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                ratingInput.value = rating;
                updateStars(rating);
            });
            
            star.addEventListener('mouseenter', function() {
                const rating = parseInt(this.getAttribute('data-rating'));
                highlightStars(rating);
            });
        });
        
        document.getElementById('starRating').addEventListener('mouseleave', function() {
            const currentRating = parseInt(ratingInput.value) || 0;
            updateStars(currentRating);
        });
        
        function updateStars(rating) {
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.remove('far');
                    star.classList.add('fas', 'active');
                } else {
                    star.classList.remove('fas', 'active');
                    star.classList.add('far');
                }
            });
            
            if (rating > 0) {
                ratingText.textContent = ratingLabels[lang][rating - 1];
            }
        }
        
        function highlightStars(rating) {
            stars.forEach((star, index) => {
                if (index < rating) {
                    star.classList.add('active');
                } else {
                    star.classList.remove('active');
                }
            });
            
            if (rating > 0) {
                ratingText.textContent = ratingLabels[lang][rating - 1];
            }
        }
        
        document.getElementById('reviewForm').addEventListener('submit', function(e) {
            if (!ratingInput.value || ratingInput.value < 1) {
                e.preventDefault();
                alert('<?php echo $lang === 'ar' ? 'يرجى اختيار التقييم' : 'Please select a rating'; ?>');
                return false;
            }
        });
        
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>