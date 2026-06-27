<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

$lang = getCurrentLang();
$pageTitle = $lang === 'ar' ? 'ملف الخبير' : 'Expert Profile';

// التحقق من وجود رقم الخبير
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    redirect(SITE_URL . '/experts.php');
}
$expert_id = (int)$_GET['id'];

// جلب بيانات الخبير
try {
    $stmt = $pdo->prepare("
        SELECT u.*, e.* 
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

// جلب الخدمات المقدمة من الخبير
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

// جلب التقييمات
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name, u.profile_image, b.booking_date
        FROM reviews r
        INNER JOIN users u ON r.client_id = u.user_id
        INNER JOIN bookings b ON r.booking_id = b.booking_id
        WHERE r.expert_id = ?
        ORDER BY r.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$expert_id]);
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $reviews = [];
}

// حساب إحصائيات التقييمات
$rating_stats = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $review) {
    $rating_stats[$review['rating']]++;
}
$total_reviews = count($reviews);
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($expert['full_name']) . ' - ' . trans('site_name'); ?></title>
    <meta name="description" content="<?php echo htmlspecialchars($lang === 'ar' ? $expert['bio_ar'] : $expert['bio_en']); ?>">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <!-- Responsive CSS -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

<!-- Navigation -->
<nav class="navbar">
    <div class="container">
        <div class="navbar-container">
            <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                <i class="fas fa-handshake"></i>
                <?php echo trans('site_name'); ?>
            </a>
            
            <ul class="navbar-menu" id="navbarMenu">
                <li><a href="<?php echo SITE_URL; ?>/index.php"><?php echo trans('home'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/services.php"><?php echo trans('services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/experts.php" class="active"><?php echo trans('experts'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/about.php"><?php echo trans('about'); ?></a></li>
                
                <?php if (isLoggedIn()): ?>
                    <li><a href="<?php echo SITE_URL . '/' . $_SESSION['user_type']; ?>/dashboard.php">
                        <i class="fas fa-th-large"></i>
                        <?php echo trans('dashboard'); ?>
                    </a></li>
                    <li><a href="<?php echo SITE_URL; ?>/logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <?php echo trans('logout'); ?>
                    </a></li>
                <?php else: ?>
                    <li><a href="<?php echo SITE_URL; ?>/login.php"><?php echo trans('login'); ?></a></li>
                    <li><a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-primary btn-sm"><?php echo trans('register'); ?></a></li>
                <?php endif; ?>
                
                <li>
                    <a href="?id=<?php echo $expert_id; ?>&lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </li>
            </ul>
            
            <button class="navbar-toggle" id="navbarToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</nav>

<!-- Expert Header -->
<section class="hero" style="background: linear-gradient(135deg, #006C35 0%, #008C45 100%); padding: 40px 0 30px;">
    <div class="container">
        <!-- الصف الأول: المعلومات الأساسية فقط -->
        <div class="row align-items-center mb-3">
            <div class="col-12">
                <div class="row align-items-center">
                    <div class="col-12 col-lg-8">
                        <h1 style="color: white; margin-bottom: 5px; font-size: 1.8rem;">
                            <?php echo htmlspecialchars($expert['full_name']); ?>
                        </h1>
                        <p style="color: white; font-size: 1rem; margin-bottom: 12px; opacity: 0.95;">
                            <i class="fas fa-briefcase" style="margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 5px;"></i>
                            <?php echo htmlspecialchars($expert['specialization'] ?: ($lang === 'ar' ? 'خبير' : 'Expert')); ?>
                        </p>
                        
                        <!-- Badges -->
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <?php if ($expert['verified']): ?>
                                <span style="background: rgba(255,255,255,0.95); color: #006C35; padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo $lang === 'ar' ? 'موثق' : 'Verified'; ?>
                                </span>
                            <?php endif; ?>
                            
                            <span style="background: rgba(255,255,255,0.2); color: white; padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="fas fa-award"></i>
                                <?php echo trans($expert['expert_level']); ?>
                            </span>
                            
                            <?php if ($expert['availability_status'] === 'available'): ?>
                                <span style="background: rgba(40,167,69,0.9); color: white; padding: 4px 10px; border-radius: 12px; font-size: 0.8rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                                    <i class="fas fa-circle" style="font-size: 0.5rem;"></i>
                                    <?php echo $lang === 'ar' ? 'متاح الآن' : 'Available Now'; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="col-12 col-lg-4 text-<?php echo $lang === 'ar' ? 'right' : 'left'; ?> mt-3 mt-lg-0">
                        <!-- Action Button -->
                        <?php if (isLoggedIn() && $_SESSION['user_type'] === 'client'): ?>
                            <a href="<?php echo SITE_URL; ?>/booking.php?expert_id=<?php echo $expert_id; ?>" 
                               style="background: #FFD700; color: #006C35; padding: 10px 25px; border-radius: 20px; font-weight: 700; font-size: 1rem; box-shadow: 0 3px 10px rgba(0,0,0,0.2); text-decoration: none; display: inline-block; transition: all 0.3s ease; cursor: pointer; border: none;"
                               onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.3)';" 
                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 3px 10px rgba(0,0,0,0.2)';">
                                <i class="fas fa-calendar-check" style="margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 5px;"></i>
                                <?php echo $lang === 'ar' ? 'احجز استشارة' : 'Book Consultation'; ?>
                            </a>
                        <?php else: ?>
                            <a href="<?php echo SITE_URL; ?>/login.php" 
                               style="background: #FFD700; color: #006C35; padding: 10px 25px; border-radius: 20px; font-weight: 700; font-size: 1rem; box-shadow: 0 3px 10px rgba(0,0,0,0.2); text-decoration: none; display: inline-block; transition: all 0.3s ease; cursor: pointer; border: none;"
                               onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 5px 15px rgba(0,0,0,0.3)';" 
                               onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 3px 10px rgba(0,0,0,0.2)';">
                                <i class="fas fa-sign-in-alt" style="margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 5px;"></i>
                                <?php echo $lang === 'ar' ? 'سجل دخول للحجز' : 'Login to Book'; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- الصف الثاني: الإحصائيات -->
        <div class="row" style="margin-top: 20px;">
            <div class="col-6 col-md-3 mb-2">
                <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 12px; text-align: center; backdrop-filter: blur(10px);">
                    <div style="color: white; font-size: 1.5rem; font-weight: 700; margin-bottom: 3px;">
                        <i class="fas fa-star" style="color: #FFD700; margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 3px;"></i>
                        <?php echo number_format($expert['average_rating'], 1); ?>
                    </div>
                    <div style="color: rgba(255,255,255,0.9); font-size: 0.85rem;"><?php echo $lang === 'ar' ? 'التقييم' : 'Rating'; ?></div>
                </div>
            </div>
            
            <div class="col-6 col-md-3 mb-2">
                <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 12px; text-align: center; backdrop-filter: blur(10px);">
                    <div style="color: white; font-size: 1.5rem; font-weight: 700; margin-bottom: 3px;"><?php echo $expert['total_sessions']; ?></div>
                    <div style="color: rgba(255,255,255,0.9); font-size: 0.85rem;"><?php echo $lang === 'ar' ? 'جلسة' : 'Sessions'; ?></div>
                </div>
            </div>
            
            <div class="col-6 col-md-3 mb-2">
                <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 12px; text-align: center; backdrop-filter: blur(10px);">
                    <div style="color: white; font-size: 1.5rem; font-weight: 700; margin-bottom: 3px;"><?php echo $expert['years_of_experience']; ?></div>
                    <div style="color: rgba(255,255,255,0.9); font-size: 0.85rem;"><?php echo $lang === 'ar' ? 'سنة خبرة' : 'Years Exp.'; ?></div>
                </div>
            </div>
            
            <div class="col-6 col-md-3 mb-2">
                <div style="background: rgba(255,255,255,0.15); padding: 15px; border-radius: 12px; text-align: center; backdrop-filter: blur(10px);">
                    <div style="color: white; font-size: 1.3rem; font-weight: 700; margin-bottom: 3px;"><?php echo formatPrice($expert['hourly_rate'], $lang); ?></div>
                    <div style="color: rgba(255,255,255,0.9); font-size: 0.85rem;"><?php echo $lang === 'ar' ? '/ ساعة' : '/ Hour'; ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tabs Section -->
<section class="section">
    <div class="container">
        <!-- Tab Navigation -->
        <div style="display: flex; gap: 10px; border-bottom: 2px solid #e5e5e5; margin-bottom: 30px; overflow-x: auto;">
            <button class="tab-btn active" onclick="switchTab('about')" style="padding: 15px 25px; background: none; border: none; color: #006C35; font-size: 1rem; font-weight: 600; cursor: pointer; position: relative; white-space: nowrap; border-bottom: 3px solid #006C35;">
                <i class="fas fa-user"></i>
                <?php echo $lang === 'ar' ? 'نبذة عني' : 'About'; ?>
            </button>
            <button class="tab-btn" onclick="switchTab('services')" style="padding: 15px 25px; background: none; border: none; color: #666; font-size: 1rem; font-weight: 600; cursor: pointer; position: relative; white-space: nowrap; border-bottom: 3px solid transparent;">
                <i class="fas fa-briefcase"></i>
                <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?>
                <span class="badge badge-primary" style="padding: 2px 8px; border-radius: 10px; margin: 0 5px;"><?php echo count($services); ?></span>
            </button>
            <button class="tab-btn" onclick="switchTab('reviews')" style="padding: 15px 25px; background: none; border: none; color: #666; font-size: 1rem; font-weight: 600; cursor: pointer; position: relative; white-space: nowrap; border-bottom: 3px solid transparent;">
                <i class="fas fa-star"></i>
                <?php echo $lang === 'ar' ? 'التقييمات' : 'Reviews'; ?>
                <span class="badge badge-primary" style="padding: 2px 8px; border-radius: 10px; margin: 0 5px;"><?php echo $total_reviews; ?></span>
            </button>
        </div>
        
        <!-- About Tab -->
        <div id="about-tab" class="tab-content active">
            <div class="card">
                <div class="card-body" style="padding: 40px;">
                    <h2 class="mb-4">
                        <i class="fas fa-info-circle text-primary"></i>
                        <?php echo $lang === 'ar' ? 'نبذة عن الخبير' : 'About the Expert'; ?>
                    </h2>
                    
                    <?php 
                    $bio = $lang === 'ar' ? $expert['bio_ar'] : $expert['bio_en'];
                    if (!empty($bio)): 
                    ?>
                        <p style="line-height: 1.8; color: #666; font-size: 1.05rem;">
                            <?php echo nl2br(htmlspecialchars($bio)); ?>
                        </p>
                    <?php else: ?>
                        <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تتم إضافة نبذة بعد.' : 'No bio added yet.'; ?></p>
                    <?php endif; ?>
                    
                    <!-- Info Grid -->
                    <div class="row mt-5">
                        <div class="col-12 col-md-6 mb-3">
                            <div class="card" style="background: #f8f9fa; border: none;">
                                <div class="card-body" style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 50px; height: 50px; background: #006C35; color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                                        <i class="fas fa-briefcase"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0 0 5px 0; font-size: 0.9rem; color: #666;"><?php echo $lang === 'ar' ? 'التخصص' : 'Specialization'; ?></h4>
                                        <p style="margin: 0; font-weight: 600; font-size: 1rem;"><?php echo htmlspecialchars($expert['specialization'] ?: '-'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-6 mb-3">
                            <div class="card" style="background: #f8f9fa; border: none;">
                                <div class="card-body" style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 50px; height: 50px; background: #006C35; color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0 0 5px 0; font-size: 0.9rem; color: #666;"><?php echo $lang === 'ar' ? 'سنوات الخبرة' : 'Experience'; ?></h4>
                                        <p style="margin: 0; font-weight: 600; font-size: 1rem;"><?php echo $expert['years_of_experience']; ?> <?php echo $lang === 'ar' ? 'سنوات' : 'years'; ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-6 mb-3">
                            <div class="card" style="background: #f8f9fa; border: none;">
                                <div class="card-body" style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 50px; height: 50px; background: #006C35; color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                                        <i class="fas fa-money-bill-wave"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0 0 5px 0; font-size: 0.9rem; color: #666;"><?php echo $lang === 'ar' ? 'السعر بالساعة' : 'Hourly Rate'; ?></h4>
                                        <p style="margin: 0; font-weight: 600; font-size: 1rem; color: #006C35;"><?php echo formatPrice($expert['hourly_rate'], $lang); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-6 mb-3">
                            <div class="card" style="background: #f8f9fa; border: none;">
                                <div class="card-body" style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 50px; height: 50px; background: <?php echo $expert['availability_status'] === 'available' ? '#28a745' : '#6c757d'; ?>; color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                                        <i class="fas fa-circle"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0 0 5px 0; font-size: 0.9rem; color: #666;"><?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?></h4>
                                        <p style="margin: 0; font-weight: 600; font-size: 1rem;"><?php echo trans($expert['availability_status']); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if (!empty($expert['linkedin_url'])): ?>
                        <div class="col-12 col-md-6 mb-3">
                            <div class="card" style="background: #f8f9fa; border: none;">
                                <div class="card-body" style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 50px; height: 50px; background: #0077B5; color: white; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                                        <i class="fab fa-linkedin-in"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0 0 5px 0; font-size: 0.9rem; color: #666;">LinkedIn</h4>
                                        <p style="margin: 0;"><a href="<?php echo htmlspecialchars($expert['linkedin_url']); ?>" target="_blank" class="text-primary" style="font-weight: 600;"><?php echo $lang === 'ar' ? 'عرض الملف' : 'View Profile'; ?></a></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <?php if (!empty($expert['portfolio_url'])): ?>
                        <div class="col-12 col-md-6 mb-3">
                            <div class="card" style="background: #f8f9fa; border: none;">
                                <div class="card-body" style="display: flex; align-items: center; gap: 15px;">
                                    <div style="width: 50px; height: 50px; background: #FFD700; color: #006C35; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.3rem;">
                                        <i class="fas fa-globe"></i>
                                    </div>
                                    <div>
                                        <h4 style="margin: 0 0 5px 0; font-size: 0.9rem; color: #666;"><?php echo $lang === 'ar' ? 'الموقع الشخصي' : 'Portfolio'; ?></h4>
                                        <p style="margin: 0;"><a href="<?php echo htmlspecialchars($expert['portfolio_url']); ?>" target="_blank" class="text-primary" style="font-weight: 600;"><?php echo $lang === 'ar' ? 'زيارة الموقع' : 'Visit Website'; ?></a></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Services Tab -->
        <div id="services-tab" class="tab-content" style="display: none;">
            <h2 class="mb-4">
                <i class="fas fa-briefcase text-primary"></i>
                <?php echo $lang === 'ar' ? 'الخدمات المتاحة' : 'Available Services'; ?>
            </h2>
            
            <?php if (empty($services)): ?>
                <div class="card text-center" style="padding: 60px 20px;">
                    <i class="fas fa-inbox" style="font-size: 4rem; color: #ccc; margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد خدمات' : 'No Services'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لا توجد خدمات متاحة حالياً' : 'No services available at the moment'; ?></p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($services as $service): ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card">
                                <div class="card-body">
                                    <div style="font-size: 2.5rem; color: #006C35; margin-bottom: 20px;">
                                        <i class="<?php echo $service['icon']; ?>"></i>
                                    </div>
                                    <h3><?php echo $lang === 'ar' ? $service['name_ar'] : $service['name_en']; ?></h3>
                                    
                                    <?php if ($service['sub_name_ar']): ?>
                                        <p class="text-gray" style="font-size: 0.9rem; margin-bottom: 10px;">
                                            <?php echo $lang === 'ar' ? $service['sub_name_ar'] : $service['sub_name_en']; ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $desc = $lang === 'ar' ? $service['description_ar'] : $service['description_en'];
                                    if ($desc): 
                                    ?>
                                        <p class="text-gray" style="line-height: 1.6; margin-bottom: 20px;">
                                            <?php echo htmlspecialchars($desc); ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 15px; border-top: 1px solid #e5e5e5; margin-top: 20px;">
                                        <span class="text-gray">
                                            <i class="fas fa-clock"></i>
                                            <?php echo $service['duration_minutes']; ?> <?php echo $lang === 'ar' ? 'دقيقة' : 'min'; ?>
                                        </span>
                                        <span style="font-size: 1.5rem; font-weight: 700; color: #006C35;">
                                            <?php echo formatPrice($service['price'], $lang); ?>
                                        </span>
                                    </div>
                                    
                                    <?php if (isLoggedIn() && $_SESSION['user_type'] === 'client'): ?>
                                        <a href="<?php echo SITE_URL; ?>/booking.php?expert_id=<?php echo $expert_id; ?>&service_id=<?php echo $service['expert_service_id']; ?>" 
                                           class="btn btn-primary btn-block mt-3">
                                            <i class="fas fa-calendar-check"></i>
                                            <?php echo $lang === 'ar' ? 'احجز الآن' : 'Book Now'; ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Reviews Tab -->
        <div id="reviews-tab" class="tab-content" style="display: none;">
            <h2 class="mb-4">
                <i class="fas fa-star text-primary"></i>
                <?php echo $lang === 'ar' ? 'التقييمات والمراجعات' : 'Reviews & Ratings'; ?>
            </h2>
            
            <?php if ($total_reviews > 0): ?>
                <!-- Rating Summary -->
                <div class="card mb-4">
                    <div class="card-body" style="padding: 30px;">
                        <div class="row align-center">
                            <div class="col-12 col-md-4 text-center mb-4">
                                <div style="font-size: 4rem; font-weight: 700; color: #006C35; line-height: 1;">
                                    <?php echo number_format($expert['average_rating'], 1); ?>
                                </div>
                                <div style="font-size: 1.5rem; color: #FFD700; margin: 10px 0;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star<?php echo $i <= round($expert['average_rating']) ? '' : ' text-gray'; ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <div class="text-gray"><?php echo $total_reviews; ?> <?php echo $lang === 'ar' ? 'تقييم' : 'reviews'; ?></div>
                            </div>
                            
                            <div class="col-12 col-md-8">
                                <?php for ($i = 5; $i >= 1; $i--): ?>
                                    <?php 
                                    $count = $rating_stats[$i];
                                    $percentage = $total_reviews > 0 ? ($count / $total_reviews) * 100 : 0;
                                    ?>
                                    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                                        <span style="min-width: 60px; color: #666;">
                                            <?php echo $i; ?> <i class="fas fa-star" style="color: #FFD700; font-size: 0.8rem;"></i>
                                        </span>
                                        <div style="flex: 1; height: 8px; background: #e5e5e5; border-radius: 10px; overflow: hidden;">
                                            <div style="height: 100%; background: #FFD700; width: <?php echo $percentage; ?>%; transition: width 0.5s;"></div>
                                        </div>
                                        <span style="min-width: 40px; text-align: right; color: #666; font-size: 0.9rem;"><?php echo $count; ?></span>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Reviews List -->
                <?php foreach ($reviews as $review): ?>
                    <div class="card mb-3">
                        <div class="card-body" style="padding: 25px;">
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                                <img src="<?php echo SITE_URL . '/uploads/profiles/' . ($review['profile_image'] ?: 'default-avatar.png'); ?>" 
                                     alt="<?php echo htmlspecialchars($review['full_name']); ?>" 
                                     style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;"
                                     onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($review['full_name']); ?>&size=100&background=006C35&color=fff'">
                                <div style="flex: 1;">
                                    <h4 style="margin: 0 0 5px 0;"><?php echo htmlspecialchars($review['full_name']); ?></h4>
                                    <span class="text-gray" style="font-size: 0.85rem;">
                                        <i class="fas fa-calendar"></i>
                                        <?php echo date('d M Y', strtotime($review['created_at'])); ?>
                                    </span>
                                </div>
                                <div style="display: flex; gap: 3px;">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i class="fas fa-star" style="color: <?php echo $i <= $review['rating'] ? '#FFD700' : '#e5e5e5'; ?>;"></i>
                                    <?php endfor; ?>
                                </div>
                            </div>
                            
                            <?php if ($review['comment']): ?>
                                <p class="text-gray" style="line-height: 1.8; margin-bottom: 15px;">
                                    <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                </p>
                            <?php endif; ?>
                            
                            <?php if ($review['response']): ?>
                                <div style="background: #f8f9fa; padding: 15px; border-radius: 10px; <?php echo $lang === 'ar' ? 'border-right' : 'border-left'; ?>: 3px solid #006C35; margin-top: 15px;">
                                    <div style="font-weight: 600; color: #006C35; margin-bottom: 8px;">
                                        <i class="fas fa-reply"></i>
                                        <?php echo $lang === 'ar' ? 'رد الخبير:' : 'Expert Response:'; ?>
                                    </div>
                                    <p style="margin: 0; color: #666; line-height: 1.6;">
                                        <?php echo nl2br(htmlspecialchars($review['response'])); ?>
                                    </p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card text-center" style="padding: 60px 20px;">
                    <i class="fas fa-star" style="font-size: 4rem; color: #ccc; margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد تقييمات بعد' : 'No Reviews Yet'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'كن أول من يقيم هذا الخبير' : 'Be the first to review this expert'; ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<?php if (!isLoggedIn()): ?>
<section class="cta-section" style="background: linear-gradient(135deg, #006C35 0%, #008C45 100%); padding: 60px 0; margin-top: 50px;">
    <div class="container text-center">
        <h2 style="color: white; font-size: 2rem; margin-bottom: 15px;"><?php echo $lang === 'ar' ? 'جاهز للبدء؟' : 'Ready to Get Started?'; ?></h2>
        <p style="color: white; opacity: 0.95; font-size: 1.1rem; margin-bottom: 25px;"><?php echo $lang === 'ar' ? 'سجل الآن واحجز استشارتك مع هذا الخبير' : 'Register now and book your consultation with this expert'; ?></p>
        <a href="<?php echo SITE_URL; ?>/register.php" 
           style="background: #FFD700; color: #006C35; padding: 12px 35px; border-radius: 25px; font-weight: 700; font-size: 1.1rem; box-shadow: 0 4px 15px rgba(0,0,0,0.2); text-decoration: none; display: inline-block; transition: all 0.3s ease; cursor: pointer; border: none; position: relative; z-index: 10;">
            <i class="fas fa-user-plus" style="margin-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 8px;"></i>
            <?php echo trans('register'); ?>
        </a>
    </div>
</section>
<?php endif; ?>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section">
                <h3>
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </h3>
                <p><?php echo trans('footer_about'); ?></p>
                <div class="social-links">
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook"></i></a>
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin"></i></a>
                    <a href="#" aria-label="Snapchat"><i class="fab fa-snapchat"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3><?php echo trans('quick_links'); ?></h3>
                <ul class="footer-links">
                    <li><a href="<?php echo SITE_URL; ?>/index.php">
                        <i class="fas fa-home"></i>
                        <?php echo trans('home'); ?>
                    </a></li>
                    <li><a href="<?php echo SITE_URL; ?>/services.php">
                        <i class="fas fa-briefcase"></i>
                        <?php echo trans('services'); ?>
                    </a></li>
                    <li><a href="<?php echo SITE_URL; ?>/experts.php">
                        <i class="fas fa-users"></i>
                        <?php echo trans('experts'); ?>
                    </a></li>
                    <li><a href="<?php echo SITE_URL; ?>/about.php">
                        <i class="fas fa-info-circle"></i>
                        <?php echo trans('about'); ?>
                    </a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3><?php echo trans('services'); ?></h3>
                <ul class="footer-links">
                    <li><a href="#">
                        <i class="fas fa-gavel"></i>
                        <?php echo trans('legal_consulting'); ?>
                    </a></li>
                    <li><a href="#">
                        <i class="fas fa-chart-line"></i>
                        <?php echo trans('management_consulting'); ?>
                    </a></li>
                    <li><a href="#">
                        <i class="fas fa-bullhorn"></i>
                        <?php echo trans('marketing'); ?>
                    </a></li>
                    <li><a href="#">
                        <i class="fas fa-palette"></i>
                        <?php echo trans('ui_ux_design'); ?>
                    </a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3><?php echo trans('contact_us'); ?></h3>
                <ul class="footer-links">
                    <li>
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:info@meezy.sa">info@meezy.sa</a>
                    </li>
                    <li>
                        <i class="fas fa-phone"></i>
                        <a href="tel:+966500000000">+966 50 000 0000</a>
                    </li>
                    <li>
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo $lang === 'ar' ? 'الرياض، المملكة العربية السعودية' : 'Riyadh, Saudi Arabia'; ?></span>
                    </li>
                </ul>
                <div class="footer-legal-links">
                    <a href="<?php echo SITE_URL; ?>/privacy.php">
                        <?php echo $lang === 'ar' ? 'سياسة الخصوصية' : 'Privacy Policy'; ?>
                    </a>
                    <span>|</span>
                    <a href="<?php echo SITE_URL; ?>/terms.php">
                        <?php echo $lang === 'ar' ? 'الشروط والأحكام' : 'Terms & Conditions'; ?>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2025 <?php echo trans('site_name'); ?>. <?php echo trans('all_rights_reserved'); ?></p>
            <p class="footer-made-in">
                <?php echo $lang === 'ar' ? 'صنع بـ ❤️ في المملكة العربية السعودية' : 'Made with ❤️ in Saudi Arabia'; ?>
            </p>
        </div>
    </div>
</footer>

<!-- Scroll to Top Button -->
<button id="scrollTopBtn" class="scroll-top-btn" aria-label="Scroll to top">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>

<style>
/* Force circular images */
.hero img[alt] {
    border-radius: 50% !important;
    -webkit-border-radius: 50% !important;
    -moz-border-radius: 50% !important;
}

/* Fix button clickability */
.hero a, .cta-section a {
    position: relative;
    z-index: 10;
    pointer-events: auto !important;
}

/* Button hover effects */
.hero a:hover, .cta-section a:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.3) !important;
}

.hero a:active, .cta-section a:active {
    transform: translateY(0);
}
</style>

<script>
// Initialize AOS
AOS.init({
    duration: 800,
    once: true
});

// Mobile Menu Toggle
const navbarToggle = document.getElementById('navbarToggle');
const navbarMenu = document.getElementById('navbarMenu');

navbarToggle.addEventListener('click', function() {
    navbarMenu.classList.toggle('active');
    this.classList.toggle('active');
});

// Close menu when clicking outside
document.addEventListener('click', function(event) {
    if (!event.target.closest('.navbar-container')) {
        navbarMenu.classList.remove('active');
        navbarToggle.classList.remove('active');
    }
});

// Tab Switching
function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.style.display = 'none';
        tab.classList.remove('active');
    });
    
    // Remove active class from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.style.color = '#666';
        btn.style.borderBottom = '3px solid transparent';
        btn.classList.remove('active');
    });
    
    // Show selected tab
    const selectedTab = document.getElementById(tabName + '-tab');
    selectedTab.style.display = 'block';
    selectedTab.classList.add('active');
    
    // Add active class to clicked button
    event.target.closest('.tab-btn').style.color = '#006C35';
    event.target.closest('.tab-btn').style.borderBottom = '3px solid #006C35';
    event.target.closest('.tab-btn').classList.add('active');
    
    // Re-trigger AOS
    AOS.refresh();
}

// Scroll to Top Button
const scrollTopBtn = document.getElementById('scrollTopBtn');

window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
        scrollTopBtn.classList.add('visible');
    } else {
        scrollTopBtn.classList.remove('visible');
    }
});

scrollTopBtn.addEventListener('click', () => {
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
});
</script>

</body>
</html>