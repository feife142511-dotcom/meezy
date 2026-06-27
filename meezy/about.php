<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

$lang = getCurrentLang();
$pageTitle = trans('about');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    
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
            
            <!-- الشعار -->
            <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                <i class="fas fa-handshake"></i>
                <?php echo trans('site_name'); ?>
            </a>
            
            <!-- قائمة الروابط -->
            <ul class="navbar-menu" id="navbarMenu">
                <li><a href="<?php echo SITE_URL; ?>/index.php"><?php echo trans('home'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/services.php"><?php echo trans('services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/experts.php"><?php echo trans('experts'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/about.php" class="active"><?php echo trans('about'); ?></a></li>
                
                <?php if (isLoggedIn()): ?>
                    <li><a href="<?php echo SITE_URL . '/' . $_SESSION['user_type']; ?>/dashboard.php"><?php echo trans('dashboard'); ?></a></li>
                    <li><a href="<?php echo SITE_URL; ?>/logout.php"><?php echo trans('logout'); ?></a></li>
                <?php else: ?>
                    <li><a href="<?php echo SITE_URL; ?>/login.php"><?php echo trans('login'); ?></a></li>
                    <li><a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-primary btn-sm"><?php echo trans('register'); ?></a></li>
                <?php endif; ?>
                
                <li>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </li>
            </ul>

            <!-- زر القائمة للهاتف -->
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
            <h1 data-aos="fade-down"><?php echo trans('about'); ?></h1>
            <p data-aos="fade-up" data-aos-delay="100">
                <?php echo $lang === 'ar' ? 'تعرف على منصة ميزي ورؤيتنا ورسالتنا' : 'Learn about Meezy platform, our vision and mission'; ?>
            </p>
        </div>
    </section>

    <!-- About Content -->
    <section class="section">
        <div class="container">
            <div class="row align-center">
                <div class="col-12 col-md-6" data-aos="fade-right">
                    <div style="background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); padding: 60px; border-radius: 15px; text-align: center;">
                        <i class="fas fa-handshake" style="font-size: 6rem; color: white; margin-bottom: 20px;"></i>
                        <h2 style="color: white; margin: 0;"><?php echo trans('site_name'); ?></h2>
                    </div>
                </div>
                
                <div class="col-12 col-md-6" data-aos="fade-left">
                    <h2><?php echo $lang === 'ar' ? 'من نحن؟' : 'Who We Are?'; ?></h2>
                    <p style="font-size: 1.125rem; line-height: 1.8;">
                        <?php if ($lang === 'ar'): ?>
                            <strong>ميزي</strong> هي أول منصة سعودية رقمية متخصصة في ربط العملاء بالخبراء المحترفين في مختلف المجالات. نهدف إلى تسهيل الوصول إلى الخدمات الاستشارية المتخصصة وتوفير بيئة آمنة وموثوقة للتواصل بين العملاء والخبراء.
                        <?php else: ?>
                            <strong>Meezy</strong> is the first Saudi digital platform specialized in connecting clients with professional experts in various fields. We aim to facilitate access to specialized consulting services and provide a safe and reliable environment for communication between clients and experts.
                        <?php endif; ?>
                    </p>
                    <p style="font-size: 1.125rem; line-height: 1.8;">
                        <?php if ($lang === 'ar'): ?>
                            تأسست المنصة لتلبية الحاجة المتزايدة للخدمات الاستشارية المتخصصة في السوق السعودي، حيث نوفر خبراء معتمدين في مجالات القانون، الإدارة، التسويق، التصميم، والتطوير البرمجي.
                        <?php else: ?>
                            The platform was established to meet the growing need for specialized consulting services in the Saudi market, where we provide certified experts in law, management, marketing, design, and software development.
                        <?php endif; ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Vision & Mission - 3 Cards -->
    <section class="section bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo $lang === 'ar' ? 'رؤيتنا ورسالتنا' : 'Our Vision & Mission'; ?></h2>
            </div>
            
            <div class="row">
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card" style="height: 100%;">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <div class="service-icon" style="margin: 0 auto 20px; background-color: rgba(0, 108, 53, 0.1);">
                                <i class="fas fa-eye"></i>
                            </div>
                            <h3><?php echo $lang === 'ar' ? 'رؤيتنا' : 'Our Vision'; ?></h3>
                            <p style="font-size: 1rem; line-height: 1.8;">
                                <?php if ($lang === 'ar'): ?>
                                    أن نكون المنصة الرائدة في المملكة العربية السعودية لربط العملاء بالخبراء المحترفين، ونساهم في تطوير اقتصاد المعرفة ودعم رؤية المملكة 2030.
                                <?php else: ?>
                                    To be the leading platform in Saudi Arabia for connecting clients with professional experts, and contribute to developing the knowledge economy and supporting Saudi Vision 2030.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card" style="height: 100%;">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <div class="service-icon" style="margin: 0 auto 20px; background-color: rgba(255, 215, 0, 0.1); color: var(--secondary);">
                                <i class="fas fa-bullseye"></i>
                            </div>
                            <h3><?php echo $lang === 'ar' ? 'رسالتنا' : 'Our Mission'; ?></h3>
                            <p style="font-size: 1rem; line-height: 1.8;">
                                <?php if ($lang === 'ar'): ?>
                                    توفير منصة رقمية موثوقة وآمنة تسهل الوصول إلى الخدمات الاستشارية المتخصصة، وتمكين الخبراء من مشاركة معرفتهم وخبراتهم مع العملاء بكل سهولة واحترافية.
                                <?php else: ?>
                                    Provide a reliable and secure digital platform that facilitates access to specialized consulting services, and enables experts to share their knowledge and experience with clients easily and professionally.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card" style="height: 100%;">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <div class="service-icon" style="margin: 0 auto 20px; background-color: rgba(23, 162, 184, 0.1); color: #17A2B8;">
                                <i class="fas fa-gem"></i>
                            </div>
                            <h3><?php echo $lang === 'ar' ? 'قيمنا' : 'Our Values'; ?></h3>
                            <p style="font-size: 1rem; line-height: 1.8;">
                                <?php if ($lang === 'ar'): ?>
                                    الثقة، الاحترافية، الجودة، الشفافية، والابتكار. نلتزم بتقديم أفضل تجربة للعملاء والخبراء على حد سواء، مع الحفاظ على أعلى معايير الأمان والخصوصية.
                                <?php else: ?>
                                    Trust, professionalism, quality, transparency, and innovation. We are committed to providing the best experience for both clients and experts, while maintaining the highest standards of security and privacy.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo $lang === 'ar' ? 'إنجازاتنا' : 'Our Achievements'; ?></h2>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-info">
                        <h3>500+</h3>
                        <p><?php echo $lang === 'ar' ? 'مستخدم نشط' : 'Active Users'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-icon" style="background-color: rgba(0, 166, 81, 0.1); color: #00A651;">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <div class="stat-info">
                        <h3>100+</h3>
                        <p><?php echo $lang === 'ar' ? 'خبير معتمد' : 'Certified Expert'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-icon" style="background-color: rgba(255, 193, 7, 0.1); color: #FFC107;">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3>1000+</h3>
                        <p><?php echo $lang === 'ar' ? 'استشارة مكتملة' : 'Completed Consultation'; ?></p>
                    </div>
                </div>
                
                <div class="stat-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="stat-icon" style="background-color: rgba(40, 167, 69, 0.1); color: #28A745;">
                        <i class="fas fa-star"></i>
                    </div>
                    <div class="stat-info">
                        <h3>4.8/5</h3>
                        <p><?php echo $lang === 'ar' ? 'متوسط التقييم' : 'Average Rating'; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section - 3 Cards -->
    <section class="section bg-light">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2><?php echo $lang === 'ar' ? 'ما يميزنا' : 'What Makes Us Different'; ?></h2>
            </div>
            
            <div class="row">
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="card" style="height: 100%;">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <div class="service-icon" style="margin: 0 auto 20px;">
                                <i class="fas fa-certificate"></i>
                            </div>
                            <h3><?php echo $lang === 'ar' ? 'خبراء معتمدون' : 'Certified Experts'; ?></h3>
                            <p><?php echo $lang === 'ar' ? 'جميع خبرائنا معتمدون ومؤهلون بخبرات عملية مثبتة' : 'All our experts are certified and qualified with proven practical experience'; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="card" style="height: 100%;">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <div class="service-icon" style="margin: 0 auto 20px;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h3><?php echo $lang === 'ar' ? 'متاح 24/7' : 'Available 24/7'; ?></h3>
                            <p><?php echo $lang === 'ar' ? 'المنصة متاحة على مدار الساعة لحجز الاستشارات' : 'Platform is available 24/7 for booking consultations'; ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="card" style="height: 100%;">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <div class="service-icon" style="margin: 0 auto 20px;">
                                <i class="fas fa-headset"></i>
                            </div>
                            <h3><?php echo $lang === 'ar' ? 'دعم فني متميز' : 'Excellent Support'; ?></h3>
                            <p><?php echo $lang === 'ar' ? 'فريق دعم فني متخصص لمساعدتك في أي وقت' : 'Specialized technical support team to help you anytime'; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="section bg-primary text-white">
        <div class="container text-center" data-aos="fade-up">
            <h2 style="color: white;"><?php echo $lang === 'ar' ? 'ابدأ رحلتك معنا اليوم!' : 'Start Your Journey With Us Today!'; ?></h2>
            <p style="font-size: 1.125rem; opacity: 0.95;">
                <?php echo $lang === 'ar' ? 'انضم إلى آلاف المستخدمين الذين يثقون بمنصة ميزي' : 'Join thousands of users who trust Meezy platform'; ?>
            </p>
            <div class="hero-buttons mt-4">
                <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-secondary btn-lg">
                    <i class="fas fa-user-plus"></i>
                    <?php echo trans('register'); ?>
                </a>
                <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-outline btn-lg" style="color: white; border-color: white;">
                    <i class="fas fa-search"></i>
                    <?php echo trans('browse_experts'); ?>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><?php echo trans('site_name'); ?></h3>
                    <p><?php echo trans('footer_about'); ?></p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h3><?php echo trans('quick_links'); ?></h3>
                    <ul class="footer-links">
                        <li><a href="<?php echo SITE_URL; ?>/index.php"><?php echo trans('home'); ?></a></li>
                        <li><a href="<?php echo SITE_URL; ?>/services.php"><?php echo trans('services'); ?></a></li>
                        <li><a href="<?php echo SITE_URL; ?>/experts.php"><?php echo trans('experts'); ?></a></li>
                        <li><a href="<?php echo SITE_URL; ?>/about.php"><?php echo trans('about'); ?></a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3><?php echo trans('services'); ?></h3>
                    <ul class="footer-links">
                        <li><a href="#"><?php echo trans('legal_consulting'); ?></a></li>
                        <li><a href="#"><?php echo trans('management_consulting'); ?></a></li>
                        <li><a href="#"><?php echo trans('marketing'); ?></a></li>
                        <li><a href="#"><?php echo trans('ui_ux_design'); ?></a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h3><?php echo trans('contact_us'); ?></h3>
                    <p><i class="fas fa-envelope"></i> info@meezy.sa</p>
                    <p><i class="fas fa-phone"></i> +966 50 000 0000</p>
                    <p><i class="fas fa-map-marker-alt"></i> <?php echo $lang === 'ar' ? 'الرياض، المملكة العربية السعودية' : 'Riyadh, Saudi Arabia'; ?></p>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2025 <?php echo trans('site_name'); ?>. <?php echo trans('all_rights_reserved'); ?></p>
            </div>
        </div>
    </footer>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- AOS Animation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });
        
        // Mobile Menu Toggle
        document.getElementById('navbarToggle').addEventListener('click', function() {
            document.getElementById('navbarMenu').classList.toggle('active');
        });
    </script>
</body>
</html>
