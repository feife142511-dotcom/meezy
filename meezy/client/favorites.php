<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية العميل
if (!isLoggedIn() || $_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();
$user_id = $user['user_id'];

// جلب الخبراء المفضلين
try {
    $stmt = $pdo->prepare("
        SELECT f.*, 
               u.full_name, u.email, u.profile_image,
               e.*, 
               COUNT(DISTINCT b.booking_id) as total_bookings
        FROM favorites f
        INNER JOIN experts e ON f.expert_id = e.expert_id
        INNER JOIN users u ON e.user_id = u.user_id
        LEFT JOIN bookings b ON e.expert_id = b.expert_id AND b.client_id = ?
        WHERE f.client_id = ?
        GROUP BY f.favorite_id
        ORDER BY f.created_at DESC
    ");
    $stmt->execute([$user_id, $user_id]);
    $favorites = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Favorites fetch error: " . $e->getMessage());
    $favorites = [];
}

$pageTitle = trans('favorites');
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
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <!-- Responsive CSS -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
    
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <div class="dashboard">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/dashboard.php">
                        <i class="fas fa-home"></i>
                        <?php echo trans('dashboard'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/bookings.php">
                        <i class="fas fa-calendar-alt"></i>
                        <?php echo trans('my_bookings'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/favorites.php" class="active">
                        <i class="fas fa-heart"></i>
                        <?php echo trans('favorites'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/messages.php">
                        <i class="fas fa-envelope"></i>
                        <?php echo trans('messages'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/client/profile.php">
                        <i class="fas fa-user"></i>
                        <?php echo trans('profile'); ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/index.php">
                        <i class="fas fa-globe"></i>
                        <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <?php echo trans('logout'); ?>
                    </a>
                </li>
            </ul>
        </aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1><?php echo trans('favorites'); ?></h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'خبراؤك المفضلون' : 'Your favorite experts'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <!-- Favorites List -->
            <?php if (empty($favorites)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <i class="fas fa-heart-broken" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد مفضلة' : 'No Favorites'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تقم بإضافة أي خبراء إلى المفضلة بعد' : 'You haven\'t added any experts to favorites yet'; ?></p>
                    <a href="<?php echo SITE_URL; ?>/experts.php" class="btn btn-primary mt-3">
                        <i class="fas fa-search"></i>
                        <?php echo trans('browse_experts'); ?>
                    </a>
                </div>
            </div>
            <?php else: ?>
            <div class="row">
                <?php foreach ($favorites as $fav): ?>
                <div class="col-12 col-md-6 col-lg-4" id="favorite-<?php echo $fav['favorite_id']; ?>">
                    <div class="card expert-card">
                        <button class="favorite-btn active" onclick="removeFavorite(<?php echo $fav['favorite_id']; ?>)" 
                                title="<?php echo $lang === 'ar' ? 'إزالة من المفضلة' : 'Remove from favorites'; ?>">
                            <i class="fas fa-heart"></i>
                        </button>
                        
                        <img src="<?php echo !empty($fav['profile_image']) ? SITE_URL . '/uploads/profiles/' . htmlspecialchars($fav['profile_image']) : 'https://ui-avatars.com/api/?name=' . urlencode($fav['full_name']) . '&size=300&background=006C35&color=fff'; ?>" 
                             alt="<?php echo htmlspecialchars($fav['full_name']); ?>" 
                             class="expert-image">
                        
                        <?php if ($fav['verified']): ?>
                        <span class="expert-badge">
                            <i class="fas fa-check-circle"></i>
                            <?php echo trans('verified_expert'); ?>
                        </span>
                        <?php endif; ?>
                        
                        <div class="expert-info">
                            <h3 class="expert-name"><?php echo htmlspecialchars($fav['full_name']); ?></h3>
                            <p class="expert-specialty">
                                <i class="fas fa-briefcase"></i>
                                <?php echo htmlspecialchars($fav['specialization'] ?: trans('expert')); ?>
                            </p>
                            
                            <div class="expert-rating">
                                <span class="stars">
                                    <?php
                                    $rating = $fav['average_rating'];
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
                            
                            <div class="d-flex justify-between align-center mb-3">
                                <p class="expert-price" style="margin: 0;">
                                    <?php echo formatPrice($fav['hourly_rate'], $lang); ?> / <?php echo $lang === 'ar' ? 'ساعة' : 'hour'; ?>
                                </p>
                                <span class="badge badge-info">
                                    <?php echo $fav['total_bookings']; ?> <?php echo $lang === 'ar' ? 'حجز' : 'bookings'; ?>
                                </span>
                            </div>
                            
                            <div class="d-flex" style="gap: 10px;">
                                <a href="<?php echo SITE_URL; ?>/expert-profile.php?id=<?php echo $fav['expert_id']; ?>" 
                                   class="btn btn-outline btn-sm" style="flex: 1;">
                                    <?php echo trans('view_profile'); ?>
                                </a>
                                <a href="<?php echo SITE_URL; ?>/booking.php?expert_id=<?php echo $fav['expert_id']; ?>" 
                                   class="btn btn-primary btn-sm" style="flex: 1;">
                                    <?php echo trans('book_now'); ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        // Toastr Configuration
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        function removeFavorite(favoriteId) {
            Swal.fire({
                title: '<?php echo $lang === 'ar' ? 'هل أنت متأكد؟' : 'Are you sure?'; ?>',
                text: '<?php echo $lang === 'ar' ? 'هل تريد إزالة هذا الخبير من المفضلة؟' : 'Do you want to remove this expert from favorites?'; ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<?php echo $lang === 'ar' ? 'نعم، إزالة' : 'Yes, remove'; ?>',
                cancelButtonText: '<?php echo $lang === 'ar' ? 'لا' : 'No'; ?>'
            }).then((result) => {
                if (result.isConfirmed) {
                    // AJAX call to remove from favorites
                    $.ajax({
                        url: '<?php echo SITE_URL; ?>/api/remove-favorite.php',
                        method: 'POST',
                        data: { favorite_id: favoriteId },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                toastr.success('<?php echo $lang === 'ar' ? 'تم إزالة الخبير من المفضلة' : 'Expert removed from favorites'; ?>');
                                // إخفاء البطاقة بأنيميشن
                                $('#favorite-' + favoriteId).fadeOut(400, function() {
                                    $(this).remove();
                                    // التحقق إذا ما بقي أي مفضلة
                                    if ($('.expert-card').length === 0) {
                                        location.reload();
                                    }
                                });
                            } else {
                                toastr.error(response.message || '<?php echo $lang === 'ar' ? 'حدث خطأ' : 'An error occurred'; ?>');
                            }
                        },
                        error: function() {
                            toastr.error('<?php echo $lang === 'ar' ? 'حدث خطأ. يرجى المحاولة مرة أخرى' : 'An error occurred. Please try again'; ?>');
                        }
                    });
                }
            });
        }
        
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>