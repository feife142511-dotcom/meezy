<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

$lang = getCurrentLang();
$pageTitle = trans('home');

// جلب بعض الخبراء المميزين
try {
    $stmt = $pdo->query("
        SELECT u.*, e.* 
        FROM users u 
        INNER JOIN experts e ON u.user_id = e.user_id 
        WHERE u.status = 'active' AND e.verified = 1 
        ORDER BY e.average_rating DESC 
        LIMIT 6
    ");
    $featuredExperts = $stmt->fetchAll();
} catch (PDOException $e) {
    $featuredExperts = [];
}

// جلب الخدمات
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE status = 'active' ORDER BY service_id LIMIT 6");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    $services = [];
}

// إحصائيات المنصة
try {
    $statsStmt = $pdo->query("
        SELECT 
            (SELECT COUNT(*) FROM users WHERE user_type = 'expert' AND status = 'active') as total_experts,
            (SELECT COUNT(*) FROM bookings WHERE status = 'completed') as total_bookings,
            (SELECT COUNT(*) FROM users WHERE user_type = 'client' AND status = 'active') as total_clients,
            (SELECT COUNT(*) FROM services WHERE status = 'active') as total_services
    ");
    $stats = $statsStmt->fetch();
} catch (PDOException $e) {
    $stats = ['total_experts' => 0, 'total_bookings' => 0, 'total_clients' => 0, 'total_services' => 0];
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <!-- Responsive CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo trans('site_name'); ?> - <?php echo $lang === 'ar' ? 'منصتك الأولى للوصول إلى الخبراء المحترفين' : 'Your First Platform to Access Professional Experts'; ?></title>
    <meta name="description" content="<?php echo trans('hero_subtitle'); ?>">
    <meta name="theme-color" content="#006C35">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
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
                    <li><a href="<?php echo SITE_URL; ?>/index.php" class="active"><?php echo trans('home'); ?></a></li>
                    <li><a href="<?php echo SITE_URL; ?>/services.php"><?php echo trans('services'); ?></a></li>
                    <li><a href="<?php echo SITE_URL; ?>/experts.php"><?php echo trans('experts'); ?></a></li>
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
                        <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="lang-switcher">
                            <i class="fas fa-globe"></i>
                            <span><?php echo $lang === 'ar' ? 'English' : 'العربية'; ?></span>
                        </a>
                    </li>
                </ul>
                
                <button class="navbar-toggle" id="navbarToggle" aria-label="Toggle menu">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1 class="animate-fade-in-up"><?php echo trans('hero_title'); ?></h1>
                <p class="animate-fade-in-up"><?php echo trans('hero_subtitle'); ?></p>
                
                <!-- Search Box -->
                <div class="hero-search animate-fade-in-up">
                    <input type="text" 
                           placeholder="<?php echo $lang === 'ar' ? 'ابحث عن خبير أو خدمة...' : 'Search for expert or service...'; ?>" 
                           id="heroSearch">
                    <button type="button" onclick="performSearch()">
                        <i class="fas fa-search"></i>
                        <?php echo $lang === 'ar' ? 'بحث' : 'Search'; ?>
                    </button>
                </div>
                
                <div class="hero-buttons animate-fade-in-up">
                    <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-secondary btn-lg">
                        <i class="fas fa-rocket"></i>
                        <?php echo trans('get_started'); ?>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-outline btn-lg hero-btn-outline">
                        <i class="fas fa-users"></i>
                        <?php echo trans('browse_experts'); ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item" data-aos="fade-up" data-aos-delay="100">
                    <span class="stat-number" data-count="<?php echo $stats['total_experts']; ?>">0</span>
                    <span class="stat-label"><?php echo $lang === 'ar' ? 'خبير محترف' : 'Professional Expert'; ?></span>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-delay="200">
                    <span class="stat-number" data-count="<?php echo $stats['total_bookings']; ?>">0</span>
                    <span class="stat-label"><?php echo $lang === 'ar' ? 'استشارة مكتملة' : 'Completed Consultation'; ?></span>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-delay="300">
                    <span class="stat-number" data-count="<?php echo $stats['total_clients']; ?>">0</span>
                    <span class="stat-label"><?php echo $lang === 'ar' ? 'عميل راضٍ' : 'Happy Client'; ?></span>
                </div>
                <div class="stat-item" data-aos="fade-up" data-aos-delay="400">
                    <span class="stat-number" data-count="<?php echo $stats['total_services']; ?>">0</span>
                    <span class="stat-label"><?php echo $lang === 'ar' ? 'خدمة متاحة' : 'Available Service'; ?></span>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo trans('services'); ?></h2>
                <p><?php echo $lang === 'ar' ? 'نقدم مجموعة متنوعة من الخدمات الاحترافية' : 'We offer a variety of professional services'; ?></p>
            </div>
            
            <div class="row">
                <?php 
                $delay = 100;
                foreach ($services as $service): 
                ?>
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?php echo $delay; ?>">
                    <div class="card service-card">
                        <div class="card-body text-center">
                            <div class="service-icon">
                                <i class="<?php echo $service['icon']; ?>"></i>
                            </div>
                            <h3><?php echo $lang === 'ar' ? $service['name_ar'] : $service['name_en']; ?></h3>
                            <p><?php echo $lang === 'ar' ? $service['description_ar'] : $service['description_en']; ?></p>
                            <a href="<?php echo SITE_URL; ?>/services.php?id=<?php echo $service['service_id']; ?>" class="btn btn-outline btn-sm">
                                <?php echo trans('view_details'); ?>
                                <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php 
                $delay += 100;
                endforeach; 
                ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="<?php echo SITE_URL; ?>/services.php" class="btn btn-primary btn-lg">
                    <?php echo trans('view_all_services'); ?>
                    <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- Why Choose Us Section -->
    <section class="section bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo trans('why_choose_us'); ?></h2>
                <p><?php echo $lang === 'ar' ? 'نحن نقدم أفضل تجربة لربطك بالخبراء المحترفين' : 'We provide the best experience to connect you with professional experts'; ?></p>
            </div>
            
            <div class="row">
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="service-icon">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <h3><?php echo trans('trusted_experts'); ?></h3>
                            <p><?php echo $lang === 'ar' ? 'خبراء موثوقون ومعتمدون بخبرات متنوعة في جميع المجالات' : 'Trusted and certified experts with diverse experience in all fields'; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="service-icon">
                                <i class="fas fa-bolt"></i>
                            </div>
                            <h3><?php echo trans('instant_booking'); ?></h3>
                            <p><?php echo $lang === 'ar' ? 'احجز استشارتك بسهولة وسرعة في أي وقت ومن أي مكان' : 'Book your consultation easily and quickly anytime, anywhere'; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="service-icon">
                                <i class="fas fa-shield-alt"></i>
                            </div>
                            <h3><?php echo trans('secure_payment'); ?></h3>
                            <p><?php echo $lang === 'ar' ? 'دفع آمن ومضمون مع حماية كاملة لبياناتك المالية' : 'Safe and secure payment with full protection of your financial data'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Experts Section -->
    <?php if (!empty($featuredExperts)): ?>
    <section class="section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo $lang === 'ar' ? 'الخبراء المميزون' : 'Featured Experts'; ?></h2>
                <p><?php echo $lang === 'ar' ? 'تعرف على خبرائنا المميزين' : 'Meet our featured experts'; ?></p>
            </div>
            
            <div class="row">
                <?php 
                $delay = 100;
                foreach ($featuredExperts as $expert): 
                ?>
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="<?php echo $delay; ?>">
                    <div class="card expert-card">
                        <div class="expert-image-wrapper">
                            <img src="<?php echo SITE_URL . '/uploads/profiles/' . $expert['profile_image']; ?>" 
                                 alt="<?php echo htmlspecialchars($expert['full_name']); ?>" 
                                 class="expert-image"
                                 onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($expert['full_name']); ?>&size=400&background=006C35&color=fff&bold=true'">
                            
                            <?php if ($expert['verified']): ?>
                            <span class="expert-badge">
                                <i class="fas fa-check-circle"></i>
                                <?php echo trans('verified_expert'); ?>
                            </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="expert-info">
                            <h3 class="expert-name"><?php echo htmlspecialchars($expert['full_name']); ?></h3>
                            <p class="expert-specialty">
                                <i class="fas fa-briefcase"></i>
                                <?php echo htmlspecialchars($expert['specialization'] ?: trans('expert')); ?>
                            </p>
                            
                            <div class="expert-rating">
                                <span class="stars">
                                    <?php
                                    $rating = $expert['average_rating'];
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
                                <span>(<?php echo number_format($rating, 1); ?>)</span>
                            </div>
                            
                            <p class="expert-price">
                                <?php echo formatPrice($expert['hourly_rate'], $lang); ?> 
                                <small>/ <?php echo $lang === 'ar' ? 'ساعة' : 'hour'; ?></small>
                            </p>
                            
                            <a href="<?php echo SITE_URL; ?>/expert-profile.php?id=<?php echo $expert['expert_id']; ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-eye"></i>
                                <?php echo trans('view_profile'); ?>
                            </a>
                        </div>
                    </div>
                </div>
                <?php 
                $delay += 100;
                endforeach; 
                ?>
            </div>
            
            <div class="text-center mt-4" data-aos="fade-up">
                <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-users"></i>
                    <?php echo trans('view_all'); ?>
                    <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'left' : 'right'; ?>"></i>
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- How It Works Section -->
    <section class="section bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo $lang === 'ar' ? 'كيف تعمل المنصة؟' : 'How It Works?'; ?></h2>
                <p><?php echo $lang === 'ar' ? 'ثلاث خطوات بسيطة للحصول على الخدمة' : 'Three simple steps to get the service'; ?></p>
            </div>
            
            <div class="row">
                <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="how-it-works-item">
                        <div class="step-number">1</div>
                        <h3><?php echo $lang === 'ar' ? 'اختر الخدمة' : 'Choose Service'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'تصفح الخدمات المتاحة واختر المجال الذي تحتاجه' : 'Browse available services and choose the field you need'; ?></p>
                    </div>
                </div>
                
                <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="how-it-works-item">
                        <div class="step-number">2</div>
                        <h3><?php echo $lang === 'ar' ? 'احجز موعد' : 'Book Appointment'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'اختر الخبير المناسب واحجز الموعد الذي يناسبك' : 'Choose the right expert and book an appointment that suits you'; ?></p>
                    </div>
                </div>
                
                <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="how-it-works-item">
                        <div class="step-number">3</div>
                        <h3><?php echo $lang === 'ar' ? 'احصل على الاستشارة' : 'Get Consultation'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'تواصل مع الخبير واحصل على الاستشارة عبر الإنترنت' : 'Connect with the expert and get your consultation online'; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container text-center" data-aos="fade-up">
            <h2><?php echo $lang === 'ar' ? 'هل أنت خبير؟ انضم إلينا الآن!' : 'Are you an expert? Join us now!'; ?></h2>
            <p><?php echo $lang === 'ar' ? 'شارك خبرتك مع الآلاف من العملاء واحصل على دخل إضافي من منزلك' : 'Share your expertise with thousands of clients and earn extra income from home'; ?></p>
            <a href="<?php echo SITE_URL; ?>/register.php?type=expert" class="btn btn-secondary btn-lg">
                <i class="fas fa-user-plus"></i>
                <?php echo $lang === 'ar' ? 'سجل كخبير الآن' : 'Register as Expert Now'; ?>
            </a>
        </div>
    </section>

    <!-- Testimonials Section -->
    <!-- <section class="section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo $lang === 'ar' ? 'آراء عملائنا' : 'Client Testimonials'; ?></h2>
                <p><?php echo $lang === 'ar' ? 'ماذا يقول عملاؤنا عن تجربتهم' : 'What our clients say about their experience'; ?></p>
            </div>
            
            <div class="row">
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card testimonial-card">
                        <div class="card-body">
                            <div class="testimonial-stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="testimonial-text">
                                <?php echo $lang === 'ar' ? '"خدمة ممتازة وخبراء محترفون. حصلت على استشارة قانونية ساعدتني في حل مشكلتي بسرعة وكفاءة."' : '"Excellent service and professional experts. I got legal advice that helped me solve my problem quickly and efficiently."'; ?>
                            </p>
                            <div class="testimonial-author">
                                <img src="https://ui-avatars.com/api/?name=محمد+العتيبي&size=60&background=006C35&color=fff&bold=true" 
                                     alt="Client">
                                <div>
                                    <h4><?php echo $lang === 'ar' ? 'محمد العتيبي' : 'Mohammed Al-Otaibi'; ?></h4>
                                    <p><?php echo $lang === 'ar' ? 'رائد أعمال' : 'Entrepreneur'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card testimonial-card">
                        <div class="card-body">
                            <div class="testimonial-stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="testimonial-text">
                                <?php echo $lang === 'ar' ? '"منصة رائعة وسهلة الاستخدام. استفدت كثيراً من الاستشارات التسويقية التي حصلت عليها."' : '"Amazing platform and easy to use. I benefited greatly from the marketing consultations I received."'; ?>
                            </p>
                            <div class="testimonial-author">
                                <img src="https://ui-avatars.com/api/?name=سارة+أحمد&size=60&background=006C35&color=fff&bold=true" 
                                     alt="Client">
                                <div>
                                    <h4><?php echo $lang === 'ar' ? 'سارة أحمد' : 'Sarah Ahmed'; ?></h4>
                                    <p><?php echo $lang === 'ar' ? 'صاحبة متجر إلكتروني' : 'Online Store Owner'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card testimonial-card">
                        <div class="card-body">
                            <div class="testimonial-stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <p class="testimonial-text">
                                <?php echo $lang === 'ar' ? '"تجربة احترافية متكاملة. الخبراء على مستوى عالي من الكفاءة والاحترافية."' : '"A complete professional experience. Experts are highly competent and professional."'; ?>
                            </p>
                            <div class="testimonial-author">
                                <img src="https://ui-avatars.com/api/?name=خالد+السعيد&size=60&background=006C35&color=fff&bold=true" 
                                     alt="Client">
                                <div>
                                    <h4><?php echo $lang === 'ar' ? 'خالد السعيد' : 'Khaled Al-Saeed'; ?></h4>
                                    <p><?php echo $lang === 'ar' ? 'مدير شركة' : 'Company Manager'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section> -->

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

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- AOS Animation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100,
            easing: 'ease-out-cubic'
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
        
        // Smooth Scroll
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Counter Animation for Stats
        function animateCounter(element) {
            const target = parseInt(element.getAttribute('data-count'));
            const duration = 2000;
            const step = target / (duration / 16);
            let current = 0;
            
            const timer = setInterval(() => {
                current += step;
                if (current >= target) {
                    element.textContent = target.toLocaleString();
                    clearInterval(timer);
                } else {
                    element.textContent = Math.floor(current).toLocaleString();
                }
            }, 16);
        }
        
        // Trigger counter animation when stats section is visible
        const observerOptions = {
            threshold: 0.5,
            rootMargin: '0px'
        };
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const counters = entry.target.querySelectorAll('.stat-number');
                    counters.forEach(counter => {
                        animateCounter(counter);
                    });
                    observer.unobserve(entry.target);
                }
            });
        }, observerOptions);
        
        const statsSection = document.querySelector('.stats-section');
        if (statsSection) {
            observer.observe(statsSection);
        }
        
        // Hero Search Function
        function performSearch() {
            const searchValue = document.getElementById('heroSearch').value;
            if (searchValue.trim()) {
                window.location.href = '<?php echo SITE_URL; ?>/experts.php?search=' + encodeURIComponent(searchValue);
            }
        }
        
        // Enter key for search
        const heroSearchInput = document.getElementById('heroSearch');
        if (heroSearchInput) {
            heroSearchInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });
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
        
        // Navbar scroll effect
        let lastScroll = 0;
        const navbar = document.querySelector('.navbar');
        
        window.addEventListener('scroll', () => {
            const currentScroll = window.pageYOffset;
            
            if (currentScroll <= 0) {
                navbar.classList.remove('scroll-up');
                navbar.classList.remove('scrolled');
                return;
            }
            
            if (currentScroll > lastScroll && !navbar.classList.contains('scroll-down')) {
                navbar.classList.remove('scroll-up');
                navbar.classList.add('scroll-down');
            } else if (currentScroll < lastScroll && navbar.classList.contains('scroll-down')) {
                navbar.classList.remove('scroll-down');
                navbar.classList.add('scroll-up');
            }
            
            if (currentScroll > 100) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
            
            lastScroll = currentScroll;
        });
        
        // Lazy Loading for Images
        if ('IntersectionObserver' in window) {
            const imageObserver = new IntersectionObserver((entries, observer) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const img = entry.target;
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.removeAttribute('data-src');
                        }
                        imageObserver.unobserve(img);
                    }
                });
            });
            
            document.querySelectorAll('img[data-src]').forEach(img => {
                imageObserver.observe(img);
            });
        }
    </script>
    
</body>
</html>