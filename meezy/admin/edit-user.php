<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// الحصول على معرف المستخدم
$user_id = $_GET['id'] ?? 0;

if (empty($user_id) || !is_numeric($user_id)) {
    setFlashMessage('error', $lang === 'ar' ? 'معرف المستخدم غير صحيح' : 'Invalid user ID');
    redirect(SITE_URL . '/admin/users.php');
}

// معالجة التحديث
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $status = $_POST['status'] ?? 'active';
    $password = trim($_POST['password'] ?? '');
    
    $errors = [];
    
    // التحقق من البيانات
    if (empty($full_name)) {
        $errors[] = $lang === 'ar' ? 'الاسم الكامل مطلوب' : 'Full name is required';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = $lang === 'ar' ? 'البريد الإلكتروني غير صحيح' : 'Invalid email address';
    }
    
    if (!in_array($status, ['active', 'inactive', 'suspended'])) {
        $errors[] = $lang === 'ar' ? 'الحالة غير صحيحة' : 'Invalid status';
    }
    
    // التحقق من عدم تكرار البريد
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
    $stmt->execute([$email, $user_id]);
    if ($stmt->fetch()) {
        $errors[] = $lang === 'ar' ? 'البريد الإلكتروني مستخدم بالفعل' : 'Email already exists';
    }
    
    if (empty($errors)) {
        try {
            // تحديث البيانات
            if (!empty($password)) {
                // تحديث مع كلمة المرور
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, email = ?, phone = ?, status = ?, password = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$full_name, $email, $phone, $status, $hashed_password, $user_id]);
            } else {
                // تحديث بدون كلمة المرور
                $stmt = $pdo->prepare("
                    UPDATE users 
                    SET full_name = ?, email = ?, phone = ?, status = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([$full_name, $email, $phone, $status, $user_id]);
            }
            
            setFlashMessage('success', $lang === 'ar' ? 'تم تحديث المستخدم بنجاح' : 'User updated successfully');
            redirect(SITE_URL . '/admin/users.php');
            
        } catch (PDOException $e) {
            error_log("Update user error: " . $e->getMessage());
            $errors[] = $lang === 'ar' ? 'حدث خطأ أثناء التحديث' : 'An error occurred during update';
        }
    }
}

// جلب بيانات المستخدم
try {
    $stmt = $pdo->prepare("
        SELECT u.*,
               CASE 
                   WHEN u.user_type = 'client' THEN (SELECT COUNT(*) FROM bookings WHERE client_id = u.user_id)
                   WHEN u.user_type = 'expert' THEN (SELECT COUNT(*) FROM bookings b INNER JOIN experts e ON b.expert_id = e.expert_id WHERE e.user_id = u.user_id)
                   ELSE 0
               END as total_bookings
        FROM users u
        WHERE u.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $edit_user = $stmt->fetch();
    
    if (!$edit_user) {
        setFlashMessage('error', $lang === 'ar' ? 'المستخدم غير موجود' : 'User not found');
        redirect(SITE_URL . '/admin/users.php');
    }
    
    if ($edit_user['user_type'] === 'admin') {
        setFlashMessage('error', $lang === 'ar' ? 'لا يمكن تعديل حساب المشرف' : 'Cannot edit admin account');
        redirect(SITE_URL . '/admin/users.php');
    }
    
} catch (PDOException $e) {
    error_log("Fetch user error: " . $e->getMessage());
    setFlashMessage('error', $lang === 'ar' ? 'حدث خطأ' : 'An error occurred');
    redirect(SITE_URL . '/admin/users.php');
}

$pageTitle = $lang === 'ar' ? 'تعديل المستخدم' : 'Edit User';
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
                <li><a href="<?php echo SITE_URL; ?>/admin/users.php" class="active"><i class="fas fa-users"></i> <?php echo $lang === 'ar' ? 'المستخدمين' : 'Users'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/experts.php"><i class="fas fa-user-tie"></i> <?php echo $lang === 'ar' ? 'الخبراء' : 'Experts'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/reports.php"><i class="fas fa-chart-bar"></i> <?php echo $lang === 'ar' ? 'التقارير' : 'Reports'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/admin/settings.php"><i class="fas fa-cog"></i> <?php echo $lang === 'ar' ? 'الإعدادات' : 'Settings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-user-edit"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'تعديل بيانات المستخدم' : 'Edit user information'; ?></p>
                </div>
                <div>
                    <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-outline btn-sm">
                        <i class="fas fa-arrow-<?php echo $lang === 'ar' ? 'right' : 'left'; ?>"></i>
                        <?php echo $lang === 'ar' ? 'رجوع' : 'Back'; ?>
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

            <div class="row">
                <div class="col-12 col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-user-circle"></i>
                                <?php echo $lang === 'ar' ? 'معلومات المستخدم' : 'User Information'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-user"></i>
                                        <?php echo $lang === 'ar' ? 'الاسم الكامل' : 'Full Name'; ?> *
                                    </label>
                                    <input type="text" 
                                           name="full_name" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($edit_user['full_name']); ?>" 
                                           required>
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-envelope"></i>
                                        <?php echo $lang === 'ar' ? 'البريد الإلكتروني' : 'Email Address'; ?> *
                                    </label>
                                    <input type="email" 
                                           name="email" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($edit_user['email']); ?>" 
                                           required>
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-phone"></i>
                                        <?php echo $lang === 'ar' ? 'رقم الهاتف' : 'Phone Number'; ?>
                                    </label>
                                    <input type="tel" 
                                           name="phone" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($edit_user['phone'] ?? ''); ?>">
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-toggle-on"></i>
                                        <?php echo $lang === 'ar' ? 'الحالة' : 'Status'; ?> *
                                    </label>
                                    <select name="status" class="form-control" required>
                                        <option value="active" <?php echo $edit_user['status'] === 'active' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'نشط' : 'Active'; ?></option>
                                        <option value="inactive" <?php echo $edit_user['status'] === 'inactive' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'غير نشط' : 'Inactive'; ?></option>
                                        <option value="suspended" <?php echo $edit_user['status'] === 'suspended' ? 'selected' : ''; ?>><?php echo $lang === 'ar' ? 'معلق' : 'Suspended'; ?></option>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-lock"></i>
                                        <?php echo $lang === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'; ?>
                                    </label>
                                    <input type="password" 
                                           name="password" 
                                           class="form-control" 
                                           placeholder="<?php echo $lang === 'ar' ? 'اتركه فارغاً إذا كنت لا تريد التغيير' : 'Leave blank to keep current password'; ?>">
                                    <small class="text-gray">
                                        <i class="fas fa-info-circle"></i>
                                        <?php echo $lang === 'ar' ? 'اتركه فارغاً إذا كنت لا تريد تغيير كلمة المرور' : 'Leave blank if you don\'t want to change the password'; ?>
                                    </small>
                                </div>

                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save"></i>
                                        <?php echo $lang === 'ar' ? 'حفظ التعديلات' : 'Save Changes'; ?>
                                    </button>
                                    <a href="<?php echo SITE_URL; ?>/admin/users.php" class="btn btn-outline btn-lg">
                                        <i class="fas fa-times"></i>
                                        <?php echo $lang === 'ar' ? 'إلغاء' : 'Cancel'; ?>
                                    </a>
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
                                <?php echo $lang === 'ar' ? 'معلومات إضافية' : 'Additional Info'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div class="info-item">
                                <strong><?php echo $lang === 'ar' ? 'نوع المستخدم:' : 'User Type:'; ?></strong>
                                <span class="role-badge role-<?php echo $edit_user['user_type']; ?>">
                                    <i class="fas fa-<?php echo $edit_user['user_type'] === 'client' ? 'user' : 'user-tie'; ?>"></i>
                                    <?php echo trans($edit_user['user_type']); ?>
                                </span>
                            </div>

                            <div class="info-item">
                                <strong><?php echo $lang === 'ar' ? 'عدد الحجوزات:' : 'Total Bookings:'; ?></strong>
                                <span><?php echo $edit_user['total_bookings']; ?></span>
                            </div>

                            <div class="info-item">
                                <strong><?php echo $lang === 'ar' ? 'تاريخ التسجيل:' : 'Registration Date:'; ?></strong>
                                <span><?php echo formatDate($edit_user['created_at'], $lang); ?></span>
                            </div>

                            <div class="info-item">
                                <strong><?php echo $lang === 'ar' ? 'آخر تحديث:' : 'Last Updated:'; ?></strong>
                                <span><?php echo formatDate($edit_user['updated_at'] ?? $edit_user['created_at'], $lang); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        <?php
        $flashMessage = getFlashMessage();
        if ($flashMessage):
        ?>
        toastr.<?php echo $flashMessage['type'] === 'error' ? 'error' : 'success'; ?>(
            "<?php echo htmlspecialchars($flashMessage['message']); ?>"
        );
        <?php endif; ?>
    </script>

    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

    <style>
        .info-item {
            padding: 15px 0;
            border-bottom: 1px solid var(--gray-light);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .info-item:last-child {
            border-bottom: none;
        }
        
        .info-item strong {
            color: var(--dark-gray);
        }
        
        .role-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .role-client {
            background: rgba(23, 162, 184, 0.15);
            color: #17a2b8;
        }
        
        .role-expert {
            background: rgba(0, 166, 81, 0.15);
            color: #00a651;
        }
    </style>
</body>
</html>