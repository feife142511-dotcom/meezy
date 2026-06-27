<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

// إذا كان المستخدم مسجل دخول بالفعل، إعادة توجيهه
if (isLoggedIn()) {
    $userType = $_SESSION['user_type'];
    redirect(SITE_URL . '/' . $userType . '/dashboard.php');
}

$lang = getCurrentLang();

// معالجة التسجيل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $user_type = sanitize($_POST['user_type']);
    $terms_accepted = isset($_POST['terms_accepted']) ? true : false;
    
    // التحقق من البيانات الأساسية
    if (empty($full_name) || empty($email) || empty($password) || empty($user_type)) {
        setFlashMessage('error', trans('required_fields'));
    } elseif (!$terms_accepted) {
        setFlashMessage('error', $lang === 'ar' ? 'يجب الموافقة على الشروط والأحكام' : 'You must accept terms and conditions');
    } elseif ($password !== $confirm_password) {
        setFlashMessage('error', trans('password_mismatch'));
    } elseif (strlen($password) < 8) {
        setFlashMessage('error', $lang === 'ar' ? 'كلمة المرور يجب أن تكون 8 أحرف على الأقل' : 'Password must be at least 8 characters');
    } elseif (!in_array($user_type, ['client', 'expert'])) {
        setFlashMessage('error', trans('error'));
    } else {
        // التحقق من حقول الخبير الإجبارية
        if ($user_type === 'expert') {
            $specialization = sanitize($_POST['specialization'] ?? '');
            $bio = sanitize($_POST['bio'] ?? '');
            $experience_years = intval($_POST['experience_years'] ?? 0);
            
            if (empty($specialization)) {
                setFlashMessage('error', $lang === 'ar' ? 'التخصص مطلوب' : 'Specialization is required');
                goto skip_registration;
            }
            if (empty($bio)) {
                setFlashMessage('error', $lang === 'ar' ? 'النبذة التعريفية مطلوبة' : 'Bio is required');
                goto skip_registration;
            }
            if ($experience_years < 1) {
                setFlashMessage('error', $lang === 'ar' ? 'سنوات الخبرة مطلوبة' : 'Years of experience is required');
                goto skip_registration;
            }
        }
        
        try {
            // التحقق من وجود البريد الإلكتروني
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                setFlashMessage('error', trans('email_exists'));
            } else {
                // تشفير كلمة المرور
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // إدراج المستخدم الجديد
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password, user_type) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$full_name, $email, $phone, $hashed_password, $user_type]);
                
                $user_id = $pdo->lastInsertId();
                
                // إدراج سجل الخبير بالتفاصيل
                if ($user_type === 'expert') {
                    $stmt = $pdo->prepare("
                        INSERT INTO experts (user_id, specialization, years_of_experience, bio_ar, bio_en, expert_level)
                        VALUES (?, ?, ?, ?, ?, 'practitioner')
                    ");
                    $stmt->execute([$user_id, $specialization, $experience_years, $bio, $bio]);
                }
                
                // إنشاء محفظة للمستخدم
                $stmt = $pdo->prepare("INSERT INTO wallets (user_id) VALUES (?)");
                $stmt->execute([$user_id]);
                
                setFlashMessage('success', trans('register_success'));
                redirect(SITE_URL . '/login.php');
            }
        } catch (PDOException $e) {
            error_log("Registration error: " . $e->getMessage());
            setFlashMessage('error', trans('register_failed'));
        }
    }
    
    skip_registration:
}

$pageTitle = trans('register');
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
                    <li><a href="<?php echo SITE_URL; ?>/login.php" class="btn btn-primary btn-sm"><?php echo trans('login'); ?></a></li>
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

    <!-- Register Section -->
    <section class="auth-section">
        <div class="container">
            <div class="row justify-center align-center">
                <!-- Register Form Column -->
                <div class="col-12 col-md-10 col-lg-6">
                    <div class="auth-card" data-aos="fade-up">
                        <div class="auth-card-header">
                            <div class="auth-icon">
                                <i class="fas fa-user-plus"></i>
                            </div>
                            <h2><?php echo trans('register'); ?></h2>
                            <p><?php echo $lang === 'ar' ? 'أنشئ حسابك وابدأ رحلتك معنا' : 'Create your account and start your journey'; ?></p>
                        </div>
                        
                        <div class="auth-card-body">
                            <form method="POST" action="" id="registerForm" enctype="multipart/form-data">
                                <!-- اختيار نوع الحساب -->
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-user-tag"></i>
                                        <?php echo $lang === 'ar' ? 'نوع الحساب' : 'Account Type'; ?>
                                    </label>
                                    <div class="user-type-selection">
                                        <label class="user-type-card">
                                            <input type="radio" name="user_type" value="client" required>
                                            <div class="user-type-content">
                                                <i class="fas fa-user"></i>
                                                <h4><?php echo trans('client'); ?></h4>
                                                <p><?php echo $lang === 'ar' ? 'أبحث عن خبراء' : 'Looking for experts'; ?></p>
                                            </div>
                                        </label>
                                        
                                        <label class="user-type-card">
                                            <input type="radio" name="user_type" value="expert" required>
                                            <div class="user-type-content">
                                                <i class="fas fa-user-tie"></i>
                                                <h4><?php echo trans('expert'); ?></h4>
                                                <p><?php echo $lang === 'ar' ? 'أقدم خدمات احترافية' : 'Provide services'; ?></p>
                                            </div>
                                        </label>
                                    </div>
                                    <small class="form-text-error" id="userTypeError"></small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-user"></i>
                                        <?php echo trans('full_name'); ?>
                                    </label>
                                    <input type="text" 
                                           name="full_name" 
                                           id="full_name"
                                           class="form-control" 
                                           placeholder="<?php echo $lang === 'ar' ? 'أدخل اسمك الكامل' : 'Enter your full name'; ?>" 
                                           required
                                           minlength="3">
                                    <small class="form-text-error" id="nameError"></small>
                                </div>
                                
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
                                        <i class="fas fa-phone"></i>
                                        <?php echo trans('phone'); ?>
                                        <span class="optional-label"><?php echo $lang === 'ar' ? '(اختياري)' : '(Optional)'; ?></span>
                                    </label>
                                    <input type="tel" 
                                           name="phone" 
                                           id="phone"
                                           class="form-control" 
                                           placeholder="<?php echo $lang === 'ar' ? '05xxxxxxxx' : '05xxxxxxxx'; ?>" 
                                           pattern="^(05|5)(5|0|3|6|4|9|1|8|7)([0-9]{7})$">
                                    <small class="form-text-hint"><?php echo $lang === 'ar' ? 'مثال: 0501234567' : 'Example: 0501234567'; ?></small>
                                    <small class="form-text-error" id="phoneError"></small>
                                </div>
                                
                                <!-- حقول إضافية تظهر فقط عند اختيار "خبير" - كلها إجبارية -->
                                <div id="expertFields" style="display:none; margin-top: 1rem;">
                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-briefcase"></i>
                                            <?php echo $lang === 'ar' ? 'التخصص' : 'Specialization'; ?>
                                            <span style="color: red;">*</span>
                                        </label>
                                        <select name="specialization" id="specialization" class="form-control">
                                            <option value=""><?php echo $lang === 'ar' ? 'اختر التخصص' : 'Select specialization'; ?></option>
                                            <option value="software"><?php echo $lang === 'ar' ? 'تطوير البرمجيات' : 'Software Development'; ?></option>
                                            <option value="marketing"><?php echo $lang === 'ar' ? 'التسويق الرقمي' : 'Digital Marketing'; ?></option>
                                            <option value="design"><?php echo $lang === 'ar' ? 'تصميم UI/UX' : 'UI/UX Design'; ?></option>
                                            <option value="consulting"><?php echo $lang === 'ar' ? 'الاستشارات الإدارية' : 'Business Consulting'; ?></option>
                                            <option value="legal"><?php echo $lang === 'ar' ? 'الاستشارات القانونية' : 'Legal Consulting'; ?></option>
                                            <option value="financial"><?php echo $lang === 'ar' ? 'الاستشارات المالية' : 'Financial Consulting'; ?></option>
                                        </select>
                                        <small class="form-text-error" id="specializationError"></small>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-align-left"></i>
                                            <?php echo $lang === 'ar' ? 'نبذة تعريفية' : 'Short Bio'; ?>
                                            <span style="color: red;">*</span>
                                        </label>
                                        <textarea name="bio" 
                                                  id="bio" 
                                                  class="form-control" 
                                                  rows="3" 
                                                  placeholder="<?php echo $lang === 'ar' ? 'اكتب نبذة قصيرة عن خبراتك' : 'Write a short description about your expertise'; ?>"></textarea>
                                        <small class="form-text-error" id="bioError"></small>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-calendar-alt"></i>
                                            <?php echo $lang === 'ar' ? 'سنوات الخبرة' : 'Years of Experience'; ?>
                                            <span style="color: red;">*</span>
                                        </label>
                                        <input type="number" 
                                               name="experience_years" 
                                               id="experience_years" 
                                               class="form-control" 
                                               min="1" 
                                               max="50" 
                                               placeholder="<?php echo $lang === 'ar' ? 'أدخل عدد سنوات الخبرة' : 'Enter years of experience'; ?>">
                                        <small class="form-text-error" id="experienceError"></small>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label">
                                            <i class="fas fa-file-alt"></i>
                                            <?php echo $lang === 'ar' ? 'السيرة الذاتية' : 'CV / Resume'; ?>
                                            <span style="color: red;">*</span>
                                        </label>
                                        <input type="file" 
                                               name="verification_doc" 
                                               id="verification_doc" 
                                               class="form-control" 
                                               accept=".pdf,.doc,.docx">
                                        <small class="form-text-hint"><?php echo $lang === 'ar' ? 'يرجى رفع السيرة الذاتية بصيغة PDF أو Word' : 'Please upload CV in PDF or Word format'; ?></small>
                                        <small class="form-text-error" id="cvError"></small>
                                    </div>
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
                                               placeholder="<?php echo $lang === 'ar' ? 'أدخل كلمة المرور' : 'Enter password'; ?>" 
                                               required
                                               minlength="8"
                                               autocomplete="new-password">
                                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                                            <i class="fas fa-eye" id="password-icon"></i>
                                        </button>
                                    </div>
                                    <!-- Password Strength Indicator -->
                                    <div class="password-strength" id="passwordStrength">
                                        <div class="password-strength-bar">
                                            <div class="password-strength-progress" id="passwordStrengthProgress"></div>
                                        </div>
                                        <small class="password-strength-text" id="passwordStrengthText"></small>
                                    </div>
                                    <small class="form-text-hint">
                                        <?php echo $lang === 'ar' ? 'كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل' : 'Password must be at least 8 characters'; ?>
                                    </small>
                                    <small class="form-text-error" id="passwordError"></small>
                                </div>
                                
                                <div class="form-group">
                                    <label class="form-label">
                                        <i class="fas fa-lock"></i>
                                        <?php echo trans('confirm_password'); ?>
                                    </label>
                                    <div class="password-input-wrapper">
                                        <input type="password" 
                                               name="confirm_password" 
                                               id="confirm_password"
                                               class="form-control" 
                                               placeholder="<?php echo $lang === 'ar' ? 'أعد إدخال كلمة المرور' : 'Re-enter password'; ?>" 
                                               required
                                               minlength="8"
                                               autocomplete="new-password">
                                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                                            <i class="fas fa-eye" id="confirm_password-icon"></i>
                                        </button>
                                    </div>
                                    <small class="form-text-error" id="confirmPasswordError"></small>
                                </div>
                                
                                <div class="form-group">
                                    <div class="form-check">
                                        <input type="checkbox" name="terms_accepted" id="terms_accepted" class="form-check-input" required>
                                        <label for="terms_accepted" class="form-check-label">
                                            <?php echo $lang === 'ar' ? 'أوافق على' : 'I agree to'; ?>
                                            <a href="<?php echo SITE_URL; ?>/terms.php" target="_blank">
                                                <?php echo $lang === 'ar' ? 'الشروط والأحكام' : 'Terms & Conditions'; ?>
                                            </a>
                                            <?php echo $lang === 'ar' ? 'و' : 'and'; ?>
                                            <a href="<?php echo SITE_URL; ?>/privacy.php" target="_blank">
                                                <?php echo $lang === 'ar' ? 'سياسة الخصوصية' : 'Privacy Policy'; ?>
                                            </a>
                                        </label>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-primary btn-block btn-lg" id="registerBtn">
                                    <i class="fas fa-user-plus"></i>
                                    <?php echo trans('register'); ?>
                                </button>
                            </form>
                            
                            <div class="auth-divider">
                                <span><?php echo $lang === 'ar' ? 'أو' : 'OR'; ?></span>
                            </div>
                            
                            <!-- Social Register Options (Optional) -->
                            <div class="social-login">
                                <button type="button" class="btn btn-social btn-google">
                                    <i class="fab fa-google"></i>
                                    <?php echo $lang === 'ar' ? 'التسجيل بجوجل' : 'Register with Google'; ?>
                                </button>
                            </div>
                            
                            <div class="auth-footer">
                                <p>
                                    <?php echo $lang === 'ar' ? 'لديك حساب بالفعل؟' : "Already have an account?"; ?>
                                    <a href="<?php echo SITE_URL; ?>/login.php" class="auth-link">
                                        <?php echo trans('login'); ?>
                                    </a>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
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
            "<?php echo htmlspecialchars($flashMessage['message']); ?>"
        );
        <?php endif; ?>
        
        // Mobile Menu Toggle
        const navbarToggle = document.getElementById('navbarToggle');
        const navbarMenu = document.getElementById('navbarMenu');
        
        if (navbarToggle && navbarMenu) {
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
        }
        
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
        
        // Password Strength Checker
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('passwordStrengthProgress');
        const strengthText = document.getElementById('passwordStrengthText');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            if (password.length >= 8) strength += 25;
            if (password.match(/[a-z]/)) strength += 25;
            if (password.match(/[A-Z]/)) strength += 25;
            if (password.match(/[0-9]/)) strength += 12.5;
            if (password.match(/[^a-zA-Z0-9]/)) strength += 12.5;
            
            strengthBar.style.width = strength + '%';
            
            if (strength < 40) {
                strengthBar.style.backgroundColor = '#e74c3c';
                strengthText.textContent = '<?php echo $lang === 'ar' ? 'ضعيفة' : 'Weak'; ?>';
                strengthText.style.color = '#e74c3c';
            } else if (strength < 70) {
                strengthBar.style.backgroundColor = '#f39c12';
                strengthText.textContent = '<?php echo $lang === 'ar' ? 'متوسطة' : 'Medium'; ?>';
                strengthText.style.color = '#f39c12';
            } else {
                strengthBar.style.backgroundColor = '#27ae60';
                strengthText.textContent = '<?php echo $lang === 'ar' ? 'قوية' : 'Strong'; ?>';
                strengthText.style.color = '#27ae60';
            }
            
            if (password.length === 0) {
                strengthBar.style.width = '0%';
                strengthText.textContent = '';
            }
        });
        
        // User Type Selection - Show/Hide Expert Fields
        document.querySelectorAll('input[name="user_type"]').forEach(input => {
            input.addEventListener('change', function() {
                const expertFields = document.getElementById('expertFields');
                const isExpert = this.value === 'expert';
                
                expertFields.style.display = isExpert ? 'block' : 'none';
                
                // Make expert fields required when expert is selected
                document.getElementById('specialization').required = isExpert;
                document.getElementById('bio').required = isExpert;
                document.getElementById('experience_years').required = isExpert;
                document.getElementById('verification_doc').required = isExpert;
                
                // Update card selection
                document.querySelectorAll('.user-type-card').forEach(card => {
                    card.classList.remove('selected');
                });
                this.closest('.user-type-card').classList.add('selected');
            });
        });
        
        // Form Validation
        const registerForm = document.getElementById('registerForm');
        const nameInput = document.getElementById('full_name');
        const emailInput = document.getElementById('email');
        const phoneInput = document.getElementById('phone');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const registerBtn = document.getElementById('registerBtn');
        
        registerForm.addEventListener('submit', function(e) {
            let isValid = true;
            
            // Clear previous errors
            document.querySelectorAll('.form-text-error').forEach(el => el.textContent = '');
            
            // User type validation
            const userType = document.querySelector('input[name="user_type"]:checked');
            if (!userType) {
                document.getElementById('userTypeError').textContent = '<?php echo $lang === 'ar' ? 'يرجى اختيار نوع الحساب' : 'Please select account type'; ?>';
                isValid = false;
            }
            
            // Expert fields validation
            if (userType && userType.value === 'expert') {
                const specialization = document.getElementById('specialization').value;
                const bio = document.getElementById('bio').value;
                const experience = document.getElementById('experience_years').value;
                const cv = document.getElementById('verification_doc').files.length;
                
                if (!specialization) {
                    document.getElementById('specializationError').textContent = '<?php echo $lang === 'ar' ? 'التخصص مطلوب' : 'Specialization is required'; ?>';
                    isValid = false;
                }
                
                if (!bio || bio.trim().length < 10) {
                    document.getElementById('bioError').textContent = '<?php echo $lang === 'ar' ? 'النبذة التعريفية مطلوبة (10 أحرف على الأقل)' : 'Bio is required (min 10 characters)'; ?>';
                    isValid = false;
                }
                
                if (!experience || experience < 1) {
                    document.getElementById('experienceError').textContent = '<?php echo $lang === 'ar' ? 'سنوات الخبرة مطلوبة' : 'Experience years is required'; ?>';
                    isValid = false;
                }
                
                if (cv === 0) {
                    document.getElementById('cvError').textContent = '<?php echo $lang === 'ar' ? 'السيرة الذاتية مطلوبة' : 'CV is required'; ?>';
                    isValid = false;
                }
            }
            
            // Name validation
            if (nameInput.value.trim().length < 3) {
                document.getElementById('nameError').textContent = '<?php echo $lang === 'ar' ? 'الاسم يجب أن يكون 3 أحرف على الأقل' : 'Name must be at least 3 characters'; ?>';
                isValid = false;
            }
            
            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(emailInput.value)) {
                document.getElementById('emailError').textContent = '<?php echo $lang === 'ar' ? 'البريد الإلكتروني غير صحيح' : 'Invalid email address'; ?>';
                isValid = false;
            }
            
            // Phone validation (optional but if provided must be valid)
            if (phoneInput.value && !phoneInput.value.match(/^(05|5)(5|0|3|6|4|9|1|8|7)([0-9]{7})$/)) {
                document.getElementById('phoneError').textContent = '<?php echo $lang === 'ar' ? 'رقم الجوال غير صحيح' : 'Invalid phone number'; ?>';
                isValid = false;
            }
            
            // Password validation
            if (passwordInput.value.length < 8) {
                document.getElementById('passwordError').textContent = '<?php echo $lang === 'ar' ? 'كلمة المرور يجب أن تكون 8 أحرف على الأقل' : 'Password must be at least 8 characters'; ?>';
                isValid = false;
            }
            
            // Confirm password validation
            if (passwordInput.value !== confirmPasswordInput.value) {
                document.getElementById('confirmPasswordError').textContent = '<?php echo $lang === 'ar' ? 'كلمة المرور غير متطابقة' : 'Passwords do not match'; ?>';
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                toastr.error('<?php echo $lang === 'ar' ? 'يرجى تصحيح الأخطاء في النموذج' : 'Please correct the errors in the form'; ?>');
            } else {
                // Show loading state
                registerBtn.disabled = true;
                registerBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <?php echo $lang === 'ar' ? 'جاري التسجيل...' : 'Registering...'; ?>';
            }
        });
        
        // Real-time validation
        confirmPasswordInput.addEventListener('input', function() {
            if (this.value && passwordInput.value !== this.value) {
                document.getElementById('confirmPasswordError').textContent = '<?php echo $lang === 'ar' ? 'كلمة المرور غير متطابقة' : 'Passwords do not match'; ?>';
            } else {
                document.getElementById('confirmPasswordError').textContent = '';
            }
        });
        
        // Social Register (Optional)
        document.querySelector('.btn-google')?.addEventListener('click', function() {
            toastr.info('<?php echo $lang === 'ar' ? 'قريباً: التسجيل بجوجل' : 'Coming soon: Google registration'; ?>');
        });
        
        // Auto-fill detection for inputs
        [nameInput, emailInput, phoneInput, passwordInput, confirmPasswordInput].forEach(input => {
            input.addEventListener('input', function() {
                if (this.value) {
                    this.classList.add('has-value');
                } else {
                    this.classList.remove('has-value');
                }
            });
        });
    </script>

</body>
</html>