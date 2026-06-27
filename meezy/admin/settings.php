<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// معالجة التحديث
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        
        $errors = [];
        
        if (empty($full_name)) {
            $errors[] = $lang === 'ar' ? 'الاسم مطلوب' : 'Name is required';
        }
        
        if (empty($email)) {
            $errors[] = $lang === 'ar' ? 'البريد الإلكتروني مطلوب' : 'Email is required';
        }
        
        // تحديث البيانات الأساسية
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
                $stmt->execute([$full_name, $email, $phone, $user['user_id']]);
                
                // تحديث كلمة المرور إذا تم إدخالها
                if (!empty($new_password)) {
                    if (empty($current_password)) {
                        $errors[] = $lang === 'ar' ? 'كلمة المرور الحالية مطلوبة' : 'Current password is required';
                    } elseif (!password_verify($current_password, $user['password'])) {
                        $errors[] = $lang === 'ar' ? 'كلمة المرور الحالية غير صحيحة' : 'Current password is incorrect';
                    } else {
                        $hashed = password_hash($new_password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                        $stmt->execute([$hashed, $user['user_id']]);
                    }
                }
                
                if (empty($errors)) {
                    setFlashMessage('success', $lang === 'ar' ? 'تم تحديث الملف الشخصي بنجاح' : 'Profile updated successfully');
                    redirect(SITE_URL . '/admin/settings.php');
                }
            } catch (PDOException $e) {
                error_log("Update profile error: " . $e->getMessage());
                $errors[] = $lang === 'ar' ? 'حدث خطأ أثناء التحديث' : 'An error occurred during update';
            }
        }
    }
}

// جلب الإحصائيات
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type != 'admin'");
    $total_users = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
    $total_bookings = $stmt->fetchColumn();
    
    $stmt = $pdo->query("SELECT COUNT(*) FROM services");
    $total_services = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Settings stats error: " . $e->getMessage());
    $total_users = 0;
    $total_bookings = 0;
    $total_services = 0;
}

$pageTitle = $lang === 'ar' ? 'الإعدادات' : 'Settings';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    
    <style>
        .admin-badge {
            position: fixed;
            top: 15px;
            left: 15px;
            background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
            z-index: 100;
        }
        
        body.ltr .admin-badge {
            left: auto;
            right: 15px;
        }
        
        .settings-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            border-bottom: 2px solid var(--gray-light);
        }
        
        .settings-tab {
            padding: 15px 25px;
            border: none;
            background: none;
            cursor: pointer;
            font-weight: 600;
            color: var(--gray);
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .settings-tab:hover {
            color: var(--primary);
        }
        
        .settings-tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        .info-box {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        
        .info-box h3 {
            margin: 0 0 10px 0;
            color: white;
        }
        
        .info-box p {
            margin: 0;
            opacity: 0.95;
            color: white;
        }
        
        .info-box i {
            color: white;
        }
        
        .system-info-item {
            display: flex;
            justify-content: space-between;
            padding: 15px 0;
            border-bottom: 1px solid var(--gray-light);
        }
        
        .system-info-item:last-child {
            border-bottom: none;
        }
        
        .system-info-label {
            font-weight: 600;
            color: var(--gray);
        }
        
        .system-info-value {
            font-weight: 700;
            color: var(--dark-gray);
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <div class="admin-badge">
        <i class="fas fa-shield-alt"></i>
        <?php echo $lang === 'ar' ? 'مشرف' : 'Admin'; ?>
    </div>

    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="<?php echo SITE_URL; ?>/admin/dashboard.php"><i class="fas fa-home"></i> <?php echo trans('dashboard'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/users.php"><i class="fas fa-users"></i> <?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/experts.php"><i class="fas fa-user-tie"></i> <?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/reports.php"><i class="fas fa-chart-bar"></i> <?php echo $lang === 'ar' ? 'التقارير' : 'Reports'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/settings.php" class="active"><i class="fas fa-cog"></i> <?php echo $lang === 'ar' ? 'الإعدادات' : 'Settings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-cogs"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة إعدادات المنصة' : 'Manage platform settings'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <ul style="margin: 10px 0 0 0; padding: 0 0 0 20px;">
                    <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <!-- Tabs -->
            <div class="settings-tabs">
                <button class="settings-tab active" onclick="switchTab('profile')">
                    <i class="fas fa-user"></i>
                    <?php echo $lang === 'ar' ? 'الملف الشخصي' : 'Profile'; ?>
                </button>
                <button class="settings-tab" onclick="switchTab('system')">
                    <i class="fas fa-server"></i>
                    <?php echo $lang === 'ar' ? 'معلومات النظام' : 'System Info'; ?>
                </button>
                <button class="settings-tab" onclick="switchTab('about')">
                    <i class="fas fa-info-circle"></i>
                    <?php echo $lang === 'ar' ? 'حول المنصة' : 'About'; ?>
                </button>
            </div>

            <!-- Profile Tab -->
            <div id="profile-tab" class="tab-content active">
                <div class="info-box">
                    <h3>
                        <i class="fas fa-user-shield"></i>
                        <?php echo $lang === 'ar' ? 'مرحباً، ' . htmlspecialchars($user['full_name']) : 'Welcome, ' . htmlspecialchars($user['full_name']); ?>
                    </h3>
                    <p><?php echo $lang === 'ar' ? 'أنت مسجل دخول كمشرف للمنصة' : 'You are logged in as platform administrator'; ?></p>
                </div>

                <div class="row">
                    <div class="col-12 col-lg-8">
                        <div class="card">
                            <div class="card-header">
                                <h3>
                                    <i class="fas fa-edit"></i>
                                    <?php echo $lang === 'ar' ? 'تحديث المعلومات الشخصية' : 'Update Personal Information'; ?>
                                </h3>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="update_profile">
                                    
                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-user"></i>
                                            <?php echo $lang === 'ar' ? 'الاسم الكامل' : 'Full Name'; ?>
                                        </label>
                                        <input type="text" 
                                               name="full_name" 
                                               class="form-control" 
                                               value="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                               required>
                                    </div>

                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-envelope"></i>
                                            <?php echo $lang === 'ar' ? 'البريد الإلكتروني' : 'Email'; ?>
                                        </label>
                                        <input type="email" 
                                               name="email" 
                                               class="form-control" 
                                               value="<?php echo htmlspecialchars($user['email']); ?>" 
                                               required>
                                    </div>

                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-phone"></i>
                                            <?php echo $lang === 'ar' ? 'رقم الهاتف' : 'Phone'; ?>
                                        </label>
                                        <input type="text" 
                                               name="phone" 
                                               class="form-control" 
                                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                    </div>

                                    <hr>

                                    <h4><?php echo $lang === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'; ?></h4>

                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-lock"></i>
                                            <?php echo $lang === 'ar' ? 'كلمة المرور الحالية' : 'Current Password'; ?>
                                        </label>
                                        <input type="password" 
                                               name="current_password" 
                                               class="form-control">
                                        <small class="text-gray"><?php echo $lang === 'ar' ? 'اتركها فارغة إذا كنت لا تريد تغيير كلمة المرور' : 'Leave empty if you don\'t want to change password'; ?></small>
                                    </div>

                                    <div class="form-group">
                                        <label>
                                            <i class="fas fa-key"></i>
                                            <?php echo $lang === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'; ?>
                                        </label>
                                        <input type="password" 
                                               name="new_password" 
                                               class="form-control">
                                    </div>

                                    <div class="text-center">
                                        <button type="submit" class="btn btn-primary btn-lg">
                                            <i class="fas fa-save"></i>
                                            <?php echo $lang === 'ar' ? 'حفظ التغييرات' : 'Save Changes'; ?>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="card">
                            <div class="card-header">
                                <h3>
                                    <i class="fas fa-info-circle"></i>
                                    <?php echo $lang === 'ar' ? 'معلومات الحساب' : 'Account Info'; ?>
                                </h3>
                            </div>
                            <div class="card-body">
                                <div class="system-info-item">
                                    <span class="system-info-label"><?php echo $lang === 'ar' ? 'نوع الحساب:' : 'Account Type:'; ?></span>
                                    <span class="system-info-value">
                                        <span class="badge badge-danger">
                                            <i class="fas fa-shield-alt"></i>
                                            <?php echo $lang === 'ar' ? 'مشرف' : 'Admin'; ?>
                                        </span>
                                    </span>
                                </div>
                                <div class="system-info-item">
                                    <span class="system-info-label"><?php echo $lang === 'ar' ? 'تاريخ التسجيل:' : 'Joined:'; ?></span>
                                    <span class="system-info-value">
                                        <?php 
                                        if (isset($user['created_at']) && !empty($user['created_at'])) {
                                            echo formatDate($user['created_at'], $lang);
                                        } else {
                                            echo $lang === 'ar' ? 'غير متوفر' : 'Not available';
                                        }
                                        ?>
                                    </span>
                                </div>
                                <div class="system-info-item">
                                    <span class="system-info-label"><?php echo $lang === 'ar' ? 'الحالة:' : 'Status:'; ?></span>
                                    <span class="system-info-value">
                                        <span class="badge badge-success">
                                            <i class="fas fa-check-circle"></i>
                                            <?php echo $lang === 'ar' ? 'نشط' : 'Active'; ?>
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Tab -->
            <div id="system-tab" class="tab-content">
                <div class="row">
                    <div class="col-12 col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-users" style="font-size: 3rem; color: var(--primary); margin-bottom: 15px;"></i>
                                <h2 style="color: var(--primary);"><?php echo $total_users; ?></h2>
                                <p class="text-gray"><?php echo $lang === 'ar' ? 'إجمالي المستخدمين' : 'Total Users'; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-calendar" style="font-size: 3rem; color: #17a2b8; margin-bottom: 15px;"></i>
                                <h2 style="color: #17a2b8;"><?php echo $total_bookings; ?></h2>
                                <p class="text-gray"><?php echo $lang === 'ar' ? 'إجمالي الحجوزات' : 'Total Bookings'; ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-md-4 mb-4">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-briefcase" style="font-size: 3rem; color: #ffc107; margin-bottom: 15px;"></i>
                                <h2 style="color: #ffc107;"><?php echo $total_services; ?></h2>
                                <p class="text-gray"><?php echo $lang === 'ar' ? 'إجمالي الخدمات' : 'Total Services'; ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-server"></i>
                            <?php echo $lang === 'ar' ? 'معلومات الخادم' : 'Server Information'; ?>
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="system-info-item">
                            <span class="system-info-label"><?php echo $lang === 'ar' ? 'إصدار PHP:' : 'PHP Version:'; ?></span>
                            <span class="system-info-value"><?php echo phpversion(); ?></span>
                        </div>
                        <div class="system-info-item">
                            <span class="system-info-label"><?php echo $lang === 'ar' ? 'قاعدة البيانات:' : 'Database:'; ?></span>
                            <span class="system-info-value">MySQL</span>
                        </div>
                        <div class="system-info-item">
                            <span class="system-info-label"><?php echo $lang === 'ar' ? 'الخادم:' : 'Server:'; ?></span>
                            <span class="system-info-value"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                        </div>
                        <div class="system-info-item">
                            <span class="system-info-label"><?php echo $lang === 'ar' ? 'المنطقة الزمنية:' : 'Timezone:'; ?></span>
                            <span class="system-info-value"><?php echo date_default_timezone_get(); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- About Tab -->
            <div id="about-tab" class="tab-content">
                <div class="card">
                    <div class="card-body text-center" style="padding: 60px 20px;">
                        <i class="fas fa-handshake" style="font-size: 5rem; color: var(--primary); margin-bottom: 25px;"></i>
                        <h1 style="color: var(--primary); margin-bottom: 15px;"><?php echo trans('site_name'); ?></h1>
                        <p style="font-size: 1.2rem; color: var(--gray); max-width: 600px; margin: 0 auto 30px;">
                            <?php echo $lang === 'ar' 
                                ? 'منصة احترافية لربط العملاء بالخبراء في مختلف المجالات' 
                                : 'Professional platform connecting clients with experts across various fields'; ?>
                        </p>
                        <div style="margin-top: 40px;">
                            <p style="color: var(--gray);">
                                <i class="fas fa-code"></i>
                                <?php echo $lang === 'ar' ? 'تم التطوير بواسطة فريق Meezy' : 'Developed by Meezy Team'; ?>
                            </p>
                            <p style="color: var(--gray); margin-top: 10px;">
                                <i class="fas fa-calendar"></i>
                                © <?php echo date('Y'); ?> <?php echo trans('site_name'); ?>. <?php echo $lang === 'ar' ? 'جميع الحقوق محفوظة' : 'All rights reserved'; ?>.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active from all buttons
            document.querySelectorAll('.settings-tab').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName + '-tab').classList.add('active');
            event.target.classList.add('active');
        }
    </script>

    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>