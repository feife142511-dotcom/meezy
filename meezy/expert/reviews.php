<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// ✅ التحقق من تسجيل الدخول وصلاحية الخبير
if (!isLoggedIn() || !isExpert()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();
$user_id = $user['user_id'];

// ✅ جلب بيانات الخبير بشكل آمن
try {
    $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expert = $stmt->fetch(PDO::FETCH_ASSOC);

    // إذا ما عنده سجل في جدول الخبراء → ننشئ له سجل افتراضي
    if (!$expert) {
        $insert = $pdo->prepare("INSERT INTO experts (user_id, expert_level) VALUES (?, 'practitioner')");
        $insert->execute([$user_id]);
        $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $expert = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $expert_id = $expert['expert_id'] ?? 0;
    $expert_level = $expert['expert_level'] ?? 'practitioner';
    $average_rating = $expert['average_rating'] ?? 0.0;
    $total_reviews = 0;

    // ✅ حساب عدد التقييمات ومتوسطها من قاعدة البيانات
    $stmt = $pdo->prepare("
        SELECT COUNT(*) AS total_reviews, ROUND(AVG(rating), 1) AS avg_rating
        FROM reviews 
        WHERE expert_id = ?
    ");
    $stmt->execute([$expert_id]);
    $rating_stats = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($rating_stats) {
        $total_reviews = $rating_stats['total_reviews'] ?? 0;
        $average_rating = $rating_stats['avg_rating'] ?? 0.0;
    }

    // ✅ جلب التقييمات
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name AS client_name, b.booking_date
        FROM reviews r
        INNER JOIN bookings b ON r.booking_id = b.booking_id
        INNER JOIN users cu ON b.client_id = cu.user_id
        INNER JOIN users u ON cu.user_id = u.user_id
        WHERE b.expert_id = ?
        ORDER BY r.created_at DESC
    ");
    $stmt->execute([$expert_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $reviews = [];
    $total_reviews = 0;
    $average_rating = 0.0;
}

$pageTitle = trans('reviews');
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
                <li><a href="<?php echo SITE_URL; ?>/expert/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo trans('my_bookings'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/services.php"><i class="fas fa-briefcase"></i> <?php echo trans('my_services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/reviews.php" class="active"><i class="fas fa-star"></i> <?php echo trans('reviews'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/messages.php"><i class="fas fa-envelope"></i> <?php echo trans('messages'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/earnings.php"><i class="fas fa-dollar-sign"></i> <?php echo trans('earnings'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/profile.php"><i class="fas fa-user"></i> <?php echo trans('profile'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1><?php echo trans('reviews'); ?></h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'تقييمات العملاء' : 'Client reviews'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-12 col-md-4">
                    <div class="card text-center">
                        <div class="card-body">
                            <h2 style="color: var(--primary); margin-bottom: 10px;"><?php echo number_format($average_rating, 1); ?></h2>
                            <div class="stars" style="font-size: 1.5rem; color: #FFD700; margin-bottom: 10px;">
                                <?php
                                for ($i = 1; $i <= 5; $i++) {
                                    if ($i <= $average_rating) {
                                        echo '<i class="fas fa-star"></i>';
                                    } elseif ($i - 0.5 <= $average_rating) {
                                        echo '<i class="fas fa-star-half-alt"></i>';
                                    } else {
                                        echo '<i class="far fa-star"></i>';
                                    }
                                }
                                ?>
                            </div>
                            <p class="text-gray"><?php echo $total_reviews; ?> <?php echo $lang === 'ar' ? 'تقييم' : 'reviews'; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($reviews)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <i class="fas fa-star" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد تقييمات' : 'No Reviews'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تتلق أي تقييمات بعد' : 'You haven\'t received any reviews yet'; ?></p>
                </div>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($reviews as $review): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-between align-center mb-3">
                                <div class="d-flex align-center">
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); display: flex; align-items: center; justify-content: center; <?php echo $lang === 'ar' ? 'margin-left' : 'margin-right'; ?>: 10px;">
                                        <i class="fas fa-user" style="color: white;"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0; font-size: 1rem;"><?php echo $review['client_name']; ?></h4>
                                        <p class="text-gray" style="margin: 0; font-size: 0.75rem;"><?php echo formatDate($review['created_at'], $lang); ?></p>
                                    </div>
                                </div>
                                <div class="stars" style="color: #FFD700;">
                                    <?php
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $review['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    }
                                    ?>
                                </div>
                            </div>
                            
                            <p style="margin: 0; color: var(--text); line-height: 1.6;">
                                <?php echo htmlspecialchars($review['comment']); ?>
                            </p>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>
