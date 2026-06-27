<?php
require_once 'includes/config.php';
require_once 'includes/language.php';

$lang = getCurrentLang();
$pageTitle = trans('experts');

// معالجة البحث والتصفية
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$service_filter = isset($_GET['service']) ? (int)$_GET['service'] : 0;
$level_filter = isset($_GET['level']) ? sanitize($_GET['level']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'rating';

// Pagination
$per_page = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $per_page;

// بناء استعلام البحث الرئيسي
$query = "
    SELECT u.*, e.* 
    FROM users u 
    INNER JOIN experts e ON u.user_id = e.user_id 
    WHERE u.status = 'active'
";

// بناء استعلام العد
$count_query = "
    SELECT COUNT(*) as total
    FROM users u 
    INNER JOIN experts e ON u.user_id = e.user_id 
    WHERE u.status = 'active'
";

$params = [];
$count_params = [];

// تطبيق الفلاتر
if (!empty($search)) {
    $search_condition = " AND (u.full_name LIKE ? OR e.specialization LIKE ? OR e.bio_ar LIKE ? OR e.bio_en LIKE ?)";
    $query .= $search_condition;
    $count_query .= $search_condition;
    
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    
    $count_params[] = $search_param;
    $count_params[] = $search_param;
    $count_params[] = $search_param;
    $count_params[] = $search_param;
}

if ($service_filter > 0) {
    $service_condition = " AND e.expert_id IN (SELECT expert_id FROM expert_services WHERE service_id = ?)";
    $query .= $service_condition;
    $count_query .= $service_condition;
    
    $params[] = $service_filter;
    $count_params[] = $service_filter;
}

if (!empty($level_filter) && in_array($level_filter, ['student', 'practitioner', 'expert'])) {
    $level_condition = " AND e.expert_level = ?";
    $query .= $level_condition;
    $count_query .= $level_condition;
    
    $params[] = $level_filter;
    $count_params[] = $level_filter;
}

// الترتيب
switch ($sort) {
    case 'rating':
        $query .= " ORDER BY e.average_rating DESC, e.total_sessions DESC";
        break;
    case 'price_low':
        $query .= " ORDER BY e.hourly_rate ASC";
        break;
    case 'price_high':
        $query .= " ORDER BY e.hourly_rate DESC";
        break;
    case 'experience':
        $query .= " ORDER BY e.years_of_experience DESC, e.average_rating DESC";
        break;
    case 'sessions':
        $query .= " ORDER BY e.total_sessions DESC";
        break;
    default:
        $query .= " ORDER BY e.average_rating DESC, e.total_sessions DESC";
}

// إضافة Pagination
$query .= " LIMIT ? OFFSET ?";
$params[] = $per_page;
$params[] = $offset;

// تنفيذ الاستعلامات
try {
    // جلب الخبراء
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $experts = $stmt->fetchAll();
    
    // جلب العدد الكلي
    $count_stmt = $pdo->prepare($count_query);
    $count_stmt->execute($count_params);
    $total_experts = $count_stmt->fetch()['total'];
    $total_pages = ceil($total_experts / $per_page);
} catch (PDOException $e) {
    $experts = [];
    $total_experts = 0;
    $total_pages = 0;
    error_log("Error fetching experts: " . $e->getMessage());
}

// جلب الخدمات للفلتر
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE status = 'active' ORDER BY service_id");
    $services = $stmt->fetchAll();
} catch (PDOException $e) {
    $services = [];
}

// جلب المفضلة للمستخدم الحالي (إذا كان مسجل دخول)
$user_favorites = [];
if (isLoggedIn() && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'client') {
    try {
        $stmt = $pdo->prepare("SELECT expert_id FROM favorites WHERE client_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user_favorites = array_column($stmt->fetchAll(), 'expert_id');
    } catch (PDOException $e) {
        $user_favorites = [];
    }
}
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
    
    <!-- AOS Animation -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    
    <!-- Toastr -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <!-- Responsive CSS -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
    
    <style>
        .favorite-btn {
            position: absolute;
            top: 15px;
            <?php echo $lang === 'ar' ? 'left' : 'right'; ?>: 15px;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: white;
            border: none;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            z-index: 10;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .favorite-btn i {
            color: #ccc;
            font-size: 1.2rem;
            transition: all 0.3s;
        }
        
        .favorite-btn:hover i {
            color: #e74c3c;
            transform: scale(1.1);
        }
        
        .favorite-btn.active i {
            color: #e74c3c;
        }
        
        .expert-card {
            position: relative;
        }
        
        .expert-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .expert-actions .btn {
            flex: 1;
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <!-- Navigation -->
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
                <li><a href="<?php echo SITE_URL; ?>/experts.php" class="active"><?php echo trans('experts'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/about.php"><?php echo trans('about'); ?></a></li>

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
    <section class="hero" style="padding: 60px 0;">
        <div class="container">
            <div class="hero-content">
                <h1><?php echo trans('experts'); ?></h1>
                <p><?php echo $lang === 'ar' ? 'ابحث عن الخبير المناسب لاحتياجاتك' : 'Find the right expert for your needs'; ?></p>
            </div>
        </div>
    </section>

    <!-- Search and Filter Section -->
    <section class="section bg-light" style="padding: 30px 0;">
        <div class="container">
            <form method="GET" action="" class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-3">
                            <div class="form-group">
                                <input type="text" name="search" class="form-control" 
                                       placeholder="<?php echo trans('search'); ?>..." 
                                       value="<?php echo htmlspecialchars($search); ?>">
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-3">
                            <div class="form-group">
                                <select name="service" class="form-control">
                                    <option value=""><?php echo $lang === 'ar' ? 'جميع الخدمات' : 'All Services'; ?></option>
                                    <?php foreach ($services as $service): ?>
                                    <option value="<?php echo $service['service_id']; ?>" 
                                            <?php echo $service_filter == $service['service_id'] ? 'selected' : ''; ?>>
                                        <?php echo $lang === 'ar' ? $service['name_ar'] : $service['name_en']; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-2">
                            <div class="form-group">
                                <select name="level" class="form-control">
                                    <option value=""><?php echo $lang === 'ar' ? 'جميع المستويات' : 'All Levels'; ?></option>
                                    <option value="student" <?php echo $level_filter === 'student' ? 'selected' : ''; ?>>
                                        <?php echo trans('student'); ?>
                                    </option>
                                    <option value="practitioner" <?php echo $level_filter === 'practitioner' ? 'selected' : ''; ?>>
                                        <?php echo trans('practitioner'); ?>
                                    </option>
                                    <option value="expert" <?php echo $level_filter === 'expert' ? 'selected' : ''; ?>>
                                        <?php echo trans('expert'); ?>
                                    </option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-2">
                            <div class="form-group">
                                <select name="sort" class="form-control">
                                    <option value="rating" <?php echo $sort === 'rating' ? 'selected' : ''; ?>>
                                        <?php echo $lang === 'ar' ? 'الأعلى تقييماً' : 'Highest Rated'; ?>
                                    </option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>
                                        <?php echo $lang === 'ar' ? 'السعر: الأقل' : 'Price: Low to High'; ?>
                                    </option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>
                                        <?php echo $lang === 'ar' ? 'السعر: الأعلى' : 'Price: High to Low'; ?>
                                    </option>
                                    <option value="experience" <?php echo $sort === 'experience' ? 'selected' : ''; ?>>
                                        <?php echo $lang === 'ar' ? 'الأكثر خبرة' : 'Most Experienced'; ?>
                                    </option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="col-12 col-md-2">
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-search"></i>
                                <?php echo trans('search'); ?>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <!-- Experts Grid -->
    <section class="section">
        <div class="container">
            <div class="mb-4">
                <p class="text-gray">
                    <?php echo $lang === 'ar' ? 'تم العثور على' : 'Found'; ?> 
                    <strong><?php echo count($experts); ?></strong> 
                    <?php echo $lang === 'ar' ? 'خبير' : 'expert(s)'; ?>
                </p>
            </div>
            
            <?php if (empty($experts)): ?>
            <div class="card text-center" style="padding: 60px 20px;">
                <i class="fas fa-search" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                <h3><?php echo $lang === 'ar' ? 'لم يتم العثور على خبراء' : 'No experts found'; ?></h3>
                <p class="text-gray"><?php echo $lang === 'ar' ? 'جرب تغيير معايير البحث' : 'Try changing your search criteria'; ?></p>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($experts as $expert): ?>
                <div class="col-12 col-md-6 col-lg-4" data-aos="fade-up">
                    <div class="card expert-card">
                        <?php if (isLoggedIn() && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'client'): ?>
                        <button class="favorite-btn <?php echo in_array($expert['expert_id'], $user_favorites) ? 'active' : ''; ?>" 
                                onclick="toggleFavorite(<?php echo $expert['expert_id']; ?>, this)"
                                title="<?php echo $lang === 'ar' ? 'إضافة للمفضلة' : 'Add to favorites'; ?>">
                            <i class="fas fa-heart"></i>
                        </button>
                        <?php endif; ?>
                        
                        <img src="<?php echo !empty($expert['profile_image']) ? SITE_URL . '/uploads/profiles/' . htmlspecialchars($expert['profile_image']) : 'https://ui-avatars.com/api/?name=' . urlencode($expert['full_name']) . '&size=300&background=006C35&color=fff'; ?>" 
                             alt="<?php echo htmlspecialchars($expert['full_name']); ?>" 
                             class="expert-image">
                        
                        <?php if ($expert['verified']): ?>
                        <span class="expert-badge">
                            <i class="fas fa-check-circle"></i>
                            <?php echo trans('verified_expert'); ?>
                        </span>
                        <?php endif; ?>
                        
                        <div class="expert-info">
                            <h3 class="expert-name"><?php echo htmlspecialchars($expert['full_name']); ?></h3>
                            
                            <p class="expert-specialty">
                                <i class="fas fa-briefcase"></i>
                                <?php echo htmlspecialchars($expert['specialization'] ?: trans('expert')); ?>
                            </p>
                            
                            <div class="mb-2">
                                <span class="badge badge-info">
                                    <?php echo trans($expert['expert_level']); ?>
                                </span>
                                <?php if ($expert['years_of_experience'] > 0): ?>
                                <span class="badge badge-secondary">
                                    <?php echo $expert['years_of_experience']; ?> 
                                    <?php echo $lang === 'ar' ? 'سنوات خبرة' : 'years exp.'; ?>
                                </span>
                                <?php endif; ?>
                            </div>
                            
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
                            
                            <p class="text-gray" style="font-size: 0.9rem;">
                                <i class="fas fa-calendar-check"></i>
                                <?php echo $expert['total_sessions']; ?> 
                                <?php echo $lang === 'ar' ? 'جلسة' : 'sessions'; ?>
                            </p>
                            
                            <p class="expert-price">
                                <?php echo formatPrice($expert['hourly_rate'], $lang); ?> / 
                                <?php echo $lang === 'ar' ? 'ساعة' : 'hour'; ?>
                            </p>
                            
                            <div class="expert-actions">
                                <a href="<?php echo SITE_URL; ?>/expert-profile.php?id=<?php echo $expert['expert_id']; ?>" 
                                   class="btn btn-outline btn-sm">
                                    <i class="fas fa-eye"></i>
                                    <?php echo $lang === 'ar' ? 'الملف' : 'Profile'; ?>
                                </a>
                                
                                <?php if (isLoggedIn() && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'client'): ?>
                                <a href="<?php echo SITE_URL; ?>/client/conversation.php?user_id=<?php echo $expert['user_id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-envelope"></i>
                                    <?php echo $lang === 'ar' ? 'راسل' : 'Message'; ?>
                                </a>
                                <?php else: ?>
                                <a href="<?php echo SITE_URL; ?>/booking.php?expert_id=<?php echo $expert['expert_id']; ?>" 
                                   class="btn btn-primary btn-sm">
                                    <i class="fas fa-calendar-check"></i>
                                    <?php echo $lang === 'ar' ? 'احجز' : 'Book'; ?>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if (!isLoggedIn()): ?>
    <section class="cta-section">
        <div class="container text-center" data-aos="fade-up">
            <h2><?php echo $lang === 'ar' ? 'لم تجد ما تبحث عنه؟' : "Didn't find what you're looking for?"; ?></h2>
            <p><?php echo $lang === 'ar' ? 'سجل الآن وسنساعدك في العثور على الخبير المناسب لاحتياجاتك' : "Register now and we'll help you find the right expert for your needs"; ?></p>
            <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-secondary btn-lg">
                <i class="fas fa-user-plus"></i>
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

  

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- AOS Animation -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    
    <!-- Toastr -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true
        });
        
        // Toastr Config
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        // Mobile Menu Toggle
        document.getElementById('navbarToggle').addEventListener('click', function() {
            document.getElementById('navbarMenu').classList.toggle('active');
        });
        
        // Toggle Favorite
        function toggleFavorite(expertId, button) {
            const isActive = button.classList.contains('active');
            const url = '<?php echo SITE_URL; ?>/api/' + (isActive ? 'remove-favorite.php' : 'add-favorite.php');
            
            $.ajax({
                url: url,
                method: 'POST',
                data: isActive ? { favorite_id: button.dataset.favoriteId } : { expert_id: expertId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        button.classList.toggle('active');
                        if (!isActive) {
                            button.dataset.favoriteId = response.favorite_id;
                            toastr.success('<?php echo $lang === 'ar' ? 'تمت الإضافة للمفضلة' : 'Added to favorites'; ?>');
                        } else {
                            toastr.success('<?php echo $lang === 'ar' ? 'تم الحذف من المفضلة' : 'Removed from favorites'; ?>');
                        }
                    } else {
                        toastr.error(response.message || '<?php echo $lang === 'ar' ? 'حدث خطأ' : 'An error occurred'; ?>');
                    }
                },
                error: function() {
                    toastr.error('<?php echo $lang === 'ar' ? 'حدث خطأ. يرجى المحاولة مرة أخرى' : 'An error occurred. Please try again'; ?>');
                }
            });
        }
    </script>
</body>
</html>