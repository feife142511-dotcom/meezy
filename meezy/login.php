<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

// إذا كان المستخدم مسجل دخول بالفعل، إعادة توجيهه
if (isLoggedIn()) {
    $userType = $_SESSION['user_type'];
    redirect(SITE_URL . '/' . $userType . '/dashboard.php');
}

// معالجة تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    if (empty($email) || empty($password)) {
        setFlashMessage('error', trans('required_fields'));
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 'active'");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // تحديث آخر دخول
                $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                $updateStmt->execute([$user['user_id']]);
                
                // تسجيل الدخول ناجح
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['profile_image'] = $user['profile_image'];
                
                // Remember Me
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (86400 * 30), '/'); // 30 days
                    // يمكن حفظ التوكن في قاعدة البيانات
                }
                
                setFlashMessage('success', trans('login_success'));
                
                // إعادة التوجيه حسب نوع المستخدم
                redirect(SITE_URL . '/' . $user['user_type'] . '/dashboard.php');
            } else {
                setFlashMessage('error', trans('invalid_credentials'));
            }
        } catch (PDOException $e) {
            setFlashMessage('error', trans('login_failed'));
        }
    }
}

$lang = getCurrentLang();
$pageTitle = trans('login');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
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
    
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?> auth-page">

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
                    <li><a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-primary btn-sm"><?php echo trans('register'); ?></a></li>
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

    <!-- Login Section -->
    <section class="auth-section">
        <div class="container">
            <div class="row justify-center align-center">
                <!-- Login Form Column -->
                <div class="col-12 col-md-10 col-lg-5">
                    <div class="auth-card" data-aos="fade-up">
                        <div class="auth-card-header">
                            <div class="auth-icon">
                                <i class="fas fa-user-circle"></i>
                            </div>
                            <h2><?php echo trans('login'); ?></h2>
                            <p><?php echo $lang === 'ar' ? 'مرحباً بعودتك! سجل دخولك للمتابعة' : 'Welcome back! Login to continue'; ?></p>
                        </div>
                        
                        <div class="auth-card-body">
                            <form method="POST" action="" id="loginForm">
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-envelope"></i>
                                        <?php echo trans('email'); ?>
                                    </label>
                                    <input type="email" 
                                           name="email" 
                                           id="email"
                                           class="form-control" 
                                           placeholder="<?php echo $lang === 'ar' ? 'أدخل بريدك الإلكتروني' : 'Enter your email'; ?>" 
                                           required
                                           autocomplete="email">
                                    <small class="form-text-error" id="emailError"></small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-lock"></i>
                                        <?php echo trans('password'); ?>
                                    </label>
                                    <div class="password-input-wrapper">
                                        <input type="password" 
                                               name="password" 
                                               id="password"
                                               class="form-control" 
                                               placeholder="<?php echo $lang === 'ar' ? 'أدخل كلمة المرور' : 'Enter your password'; ?>" 
                                               required
                                               autocomplete="current-password">
                                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                            <i class="fas fa-eye" id="password-icon"></i>
                                        </button>
                                    </div>
                                    <small class="form-text-error" id="passwordError"></small>
                                </div>
                                
                                <div class="form-group-row">
                                    <div class="form-check">
                                        <input type="checkbox" name="remember" id="remember" class="form-check-input">
                                        <label for="remember" class="form-check-label">
                                            <?php echo $lang === 'ar' ? 'تذكرني' : 'Remember me'; ?>
                                        </label>
                                    </div>
                                    <a href="<?php echo SITE_URL; ?>/forgot-password.php" class="forgot-password-link">
                                        <?php echo $lang === 'ar' ? 'نسيت كلمة المرور؟' : 'Forgot password?'; ?>
                                    </a>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block btn-lg" id="loginBtn">
                                    <i class="fas fa-sign-in-alt"></i>
                                    <?php echo trans('login'); ?>
                                </button>
                            </form>
                            
                            <div class="auth-divider">
                                <span><?php echo $lang === 'ar' ? 'أو' : 'OR'; ?></span>
                            </div>
                            
                            <!-- Social Login Options (Optional) -->
                            <div class="social-login">
                                <button type="button" class="btn btn-social btn-google">
                                    <i class="fab fa-google"></i>
                                    <?php echo $lang === 'ar' ? 'تسجيل الدخول بجوجل' : 'Login with Google'; ?>
                                </button>
                            </div>
                            
                            <div class="auth-footer">
                                <p>
                                    <?php echo $lang === 'ar' ? 'ليس لديك حساب؟' : "Don't have an account?"; ?>
                                    <a href="<?php echo SITE_URL; ?>/register.php" class="auth-link">
                                        <?php echo trans('register'); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Info Column (Hidden on mobile) -->
                <!-- <div class="col-12 col-lg-6 auth-info-column">
                    <div class="auth-info" data-aos="fade-up" data-aos-delay="200">
                        <div class="auth-info-content">
                            <h2><?php echo $lang === 'ar' ? 'انضم إلى مجتمع الخبراء' : 'Join the Experts Community'; ?></h2>
                            <p><?php echo $lang === 'ar' ? 'تواصل مع أفضل الخبراء في المملكة واحصل على الاستشارات التي تحتاجها' : 'Connect with the best experts in the Kingdom and get the advice you need'; ?></p>
                            
                            <ul class="auth-features-list">
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span><?php echo $lang === 'ar' ? 'خبراء معتمدون وموثوقون' : 'Certified and trusted experts'; ?></span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span><?php echo $lang === 'ar' ? 'حجز فوري وآمن' : 'Instant and secure booking'; ?></span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span><?php echo $lang === 'ar' ? 'دفع إلكتروني محمي' : 'Protected electronic payment'; ?></span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle"></i>
                                    <span><?php echo $lang === 'ar' ? 'استشارات عبر الإنترنت' : 'Online consultations'; ?></span>
                                </li>
                            </ul>
                            
                            <div class="auth-stats">
                                <div class="auth-stat-item">
                                    <h3>500+</h3>
                                    <p><?php echo $lang === 'ar' ? 'خبير محترف' : 'Professional Expert'; ?></p>
                                </div>
                                <div class="auth-stat-item">
                                    <h3>10K+</h3>
                                    <p><?php echo $lang === 'ar' ? 'استشارة مكتملة' : 'Completed Consultation'; ?></p>
                                </div>
                                <div class="auth-stat-item">
                                    <h3>4.8/5</h3>
                                    <p><?php echo $lang === 'ar' ? 'تقييم العملاء' : 'Customer Rating'; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> -->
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

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- AOS Animation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });
        
        // Toastr Configuration
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000",
            "extendedTimeOut": "1000"
        };
        
        <?php
        $flashMessage = getFlashMessage();
        if ($flashMessage):
        ?>
        toastr.<?php echo $flashMessage['type'] === 'error' ? 'error' : 'success'; ?>(
            "<?php echo $flashMessage['message']; ?>"
        );
        <?php endif; ?>
        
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
        
        // Password Toggle
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(inputId + '-icon');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
        
        // Form Validation
        const loginForm = document.getElementById('loginForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const loginBtn = document.getElementById('loginBtn');
        
        loginForm.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Clear previous errors
            document.getElementById('emailError').textContent = '';
            document.getElementById('passwordError').textContent = '';
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(emailInput.value)) {
                document.getElementById('emailError').textContent = '<?php echo $lang === 'ar' ? 'البريد الإلكتروني غير صحيح' : 'Invalid email address'; ?>';
                isValid = false;
            }
            
            // Password validation
            if (passwordInput.value.length < 6) {
                document.getElementById('passwordError').textContent = '<?php echo $lang === 'ar' ? 'كلمة المرور يجب أن تكون 6 أحرف على الأقل' : 'Password must be at least 6 characters'; ?>';
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
            } else {
                // Show loading state
                loginBtn.disabled = true;
                loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo $lang === 'ar' ? 'جاري تسجيل الدخول...' : 'Logging in...'; ?>';
            }
        });
        
        // Social Login (Optional - للتطوير المستقبلي)
        document.querySelector('.btn-google')?.addEventListener('click', function() {
            toastr.info('<?php echo $lang === 'ar' ? 'قريباً: تسجيل الدخول بجوجل' : 'Coming soon: Google login'; ?>');
        });
        
        // Auto-fill detection
        emailInput.addEventListener('input', function() {
            if (this.value) {
                this.classList.add('has-value');
            } else {
                this.classList.remove('has-value');
            }
        });
        
        passwordInput.addEventListener('input', function() {
            if (this.value) {
                this.classList.add('has-value');
            } else {
                this.classList.remove('has-value');
            }
        });
    </script>
    
</body>
</html>