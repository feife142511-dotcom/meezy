<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

$lang = getCurrentLang();
$pageTitle = trans('services');

// جلب جميع الخدمات مع التخصصات الفرعية
try {
    $stmt = $pdo->query("
        SELECT s.*, 
               (SELECT COUNT(*) FROM expert_services es WHERE es.service_id = s.service_id) as expert_count
        FROM services s 
        WHERE s.status = 'active' 
        ORDER BY s.service_id
    ");
    $services = $stmt->fetchAll();
    
    // جلب التخصصات الفرعية لكل خدمة
    foreach ($services as &$service) {
        $stmt = $pdo->prepare("SELECT * FROM sub_services WHERE service_id = ? ORDER BY sub_service_id");
        $stmt->execute([$service['service_id']]);
        $service['sub_services'] = $stmt->fetchAll();
    }
} catch (PDOException $e) {
    $services = [];
}
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    <meta name="description" content="<?php echo $lang === 'ar' ? 'استكشف خدماتنا الاحترافية في الاستشارات القانونية والإدارية والتسويق والتصميم والبرمجة' : 'Explore our professional services in legal, management consulting, marketing, design and development'; ?>">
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
                    <span><?php echo trans('site_name'); ?></span>
                </a>
                
                <ul class="navbar-menu" id="navbarMenu">
                    <li><a href="<?php echo SITE_URL; ?>/index.php"><?php echo trans('home'); ?></a></li>
                    <li><a href="<?php echo SITE_URL; ?>/services.php" class="active"><?php echo trans('services'); ?></a></li>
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

    <!-- Page Header -->
    <section class="page-header">
        <div class="container">
            <div class="page-header-content" data-aos="fade-up">
                <h1><?php echo trans('services'); ?></h1>
                <p><?php echo $lang === 'ar' ? 'استكشف مجموعة واسعة من الخدمات الاحترافية المقدمة من أفضل الخبراء' : 'Explore a wide range of professional services from the best experts'; ?></p>
                
                <!-- Breadcrumb -->
                <nav class="breadcrumb">
                    <a href="<?php echo SITE_URL; ?>/index.php">
                        <i class="fas fa-home"></i>
                        <?php echo trans('home'); ?>
                    </a>
                    <span class="breadcrumb-separator">/</span>
                    <span><?php echo trans('services'); ?></span>
                </nav>
            </div>
        </div>
    </section>

    <!-- Services Stats -->
    <section class="services-stats-section">
        <div class="container">
            <div class="row">
                <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-briefcase"></i>
                        </div>
                        <h3><?php echo count($services); ?></h3>
                        <p><?php echo $lang === 'ar' ? 'خدمة رئيسية' : 'Main Service'; ?></p>
                    </div>
                </div>
                <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h3>20+</h3>
                        <p><?php echo $lang === 'ar' ? 'تخصص فرعي' : 'Sub-specialty'; ?></p>
                    </div>
                </div>
                <div class="col-12 col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <h3>500+</h3>
                        <p><?php echo $lang === 'ar' ? 'خبير محترف' : 'Professional Expert'; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="section">
        <div class="container">
            <?php foreach ($services as $index => $service): ?>
            <div class="service-detail-card" data-aos="fade-up" data-aos-delay="<?php echo ($index % 3) * 100; ?>">
                <div class="service-detail-header">
                    <div class="service-detail-icon">
                        <i class="<?php echo $service['icon']; ?>"></i>
                    </div>
                    <div class="service-detail-title">
                        <h2><?php echo $lang === 'ar' ? $service['name_ar'] : $service['name_en']; ?></h2>
                        <p><?php echo $lang === 'ar' ? $service['description_ar'] : $service['description_en']; ?></p>
                        <div class="service-detail-meta">
                            <span class="badge badge-success">
                                <i class="fas fa-users"></i>
                                <?php echo $service['expert_count']; ?> <?php echo $lang === 'ar' ? 'خبير متاح' : 'Available Expert'; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($service['sub_services'])): ?>
                <div class="service-detail-body">
                    <h3 class="sub-services-title">
                        <i class="fas fa-list-ul"></i>
                        <?php echo $lang === 'ar' ? 'التخصصات الفرعية' : 'Sub-specialties'; ?>
                    </h3>
                    <div class="row">
                        <?php foreach ($service['sub_services'] as $sub): ?>
                        <div class="col-12 col-md-6 col-lg-6">
                            <div class="sub-service-item">
                                <div class="sub-service-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="sub-service-content">
                                    <h4><?php echo $lang === 'ar' ? $sub['name_ar'] : $sub['name_en']; ?></h4>
                                    <p><?php echo $lang === 'ar' ? $sub['description_ar'] : $sub['description_en']; ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="service-detail-footer">
                    <a href="<?php echo SITE_URL; ?>/experts.php?service=<?php echo $service['service_id']; ?>" class="btn btn-primary">
                        <i class="fas fa-search"></i>
                        <?php echo $lang === 'ar' ? 'ابحث عن خبير في هذا المجال' : 'Find an Expert in this Field'; ?>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Why Choose Our Services -->
    <section class="section bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo $lang === 'ar' ? 'لماذا تختار خدماتنا؟' : 'Why Choose Our Services?'; ?></h2>
                <p><?php echo $lang === 'ar' ? 'نقدم لك أفضل تجربة احترافية' : 'We provide you with the best professional experience'; ?></p>
            </div>
            
            <div class="row">
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-box">
                        <div class="feature-box-icon">
                            <i class="fas fa-certificate"></i>
                        </div>
                        <h3><?php echo $lang === 'ar' ? 'خبراء معتمدون' : 'Certified Experts'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'جميع الخبراء لديهم شهادات وخبرات موثقة' : 'All experts have verified certificates and experience'; ?></p>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-box">
                        <div class="feature-box-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <h3><?php echo $lang === 'ar' ? 'مرونة في المواعيد' : 'Flexible Timing'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'احجز في الوقت الذي يناسبك' : 'Book at a time that suits you'; ?></p>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="feature-box">
                        <div class="feature-box-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h3><?php echo $lang === 'ar' ? 'دفع آمن' : 'Secure Payment'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'نظام دفع محمي ومضمون 100%' : 'Protected payment system 100%'; ?></p>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-box">
                        <div class="feature-box-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <h3><?php echo $lang === 'ar' ? 'جودة عالية' : 'High Quality'; ?></h3>
                        <p><?php echo $lang === 'ar' ? 'خدمات احترافية بأعلى معايير الجودة' : 'Professional services with highest quality standards'; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container text-center" data-aos="fade-up">
            <h2><?php echo $lang === 'ar' ? 'جاهز للبدء؟' : 'Ready to Get Started?'; ?></h2>
            <p><?php echo $lang === 'ar' ? 'سجل الآن واحصل على أول استشارة مجانية' : 'Register now and get your first free consultation'; ?></p>
            <div class="cta-buttons">
                <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-user-plus"></i>
                    <?php echo trans('register'); ?>
                </a>
                <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-outline btn-lg">
                    <i class="fas fa-search"></i>
                    <?php echo $lang === 'ar' ? 'تصفح الخبراء' : 'Browse Experts'; ?>
                </a>
            </div>
        </div>
    </section>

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
        
        // Smooth scroll for anchor links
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
    </script>
</body>
</html>