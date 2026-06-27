<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية العميل
if (!isLoggedIn() || $_SESSION['user_type'] !== 'client') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];

// جلب بيانات المستخدم كاملة من قاعدة البيانات
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        redirect(SITE_URL . '/login.php');
    }
} catch (PDOException $e) {
    error_log("User fetch error: " . $e->getMessage());
    redirect(SITE_URL . '/login.php');
}

// جلب الإحصائيات الحقيقية
try {
    // عدد الحجوزات
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE client_id = ?");
    $stmt->execute([$user_id]);
    $total_bookings = $stmt->fetchColumn();
    
    // عدد المفضلة
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM favorites WHERE client_id = ?");
    $stmt->execute([$user_id]);
    $total_favorites = $stmt->fetchColumn();
    
    // عدد الرسائل غير المقروءة
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_messages = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Stats fetch error: " . $e->getMessage());
    $total_bookings = 0;
    $total_favorites = 0;
    $unread_messages = 0;
}

// معالجة رفع الصورة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    $file = $_FILES['profile_image'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $file['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
            $upload_path = '../uploads/profiles/' . $new_filename;
            
            if (move_uploaded_file($file['tmp_name'], $upload_path)) {
                // حذف الصورة القديمة
                if (!empty($user['profile_image']) && file_exists('../uploads/profiles/' . $user['profile_image'])) {
                    unlink('../uploads/profiles/' . $user['profile_image']);
                }
                
                try {
                    $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                    $stmt->execute([$new_filename, $user_id]);
                    
                    $_SESSION['success_message'] = $lang === 'ar' ? 'تم تحديث الصورة بنجاح' : 'Profile image updated successfully';
                    redirect(SITE_URL . '/client/profile.php');
                } catch (PDOException $e) {
                    $image_error = $lang === 'ar' ? 'حدث خطأ أثناء حفظ الصورة' : 'Error saving image';
                }
            } else {
                $image_error = $lang === 'ar' ? 'فشل رفع الصورة' : 'Failed to upload image';
            }
        } else {
            $image_error = $lang === 'ar' ? 'نوع الملف غير مدعوم' : 'Unsupported file type';
        }
    }
}

// معالجة تحديث الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim(filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $phone = trim(filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING));
    
    if (empty($full_name) || empty($email)) {
        $error = $lang === 'ar' ? 'الاسم والبريد الإلكتروني مطلوبان' : 'Name and email are required';
    } else {
        try {
            // التحقق من عدم وجود البريد الإلكتروني لمستخدم آخر
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $stmt->execute([$email, $user_id]);
            
            if ($stmt->fetch()) {
                $error = $lang === 'ar' ? 'البريد الإلكتروني مستخدم بالفعل' : 'Email already in use';
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
                $stmt->execute([$full_name, $email, $phone, $user_id]);
                
                $_SESSION['success_message'] = $lang === 'ar' ? 'تم تحديث الملف الشخصي بنجاح' : 'Profile updated successfully';
                redirect(SITE_URL . '/client/profile.php');
            }
        } catch (PDOException $e) {
            error_log("Profile update error: " . $e->getMessage());
            $error = $lang === 'ar' ? 'حدث خطأ أثناء تحديث الملف الشخصي' : 'An error occurred while updating profile';
        }
    }
}

// معالجة تغيير كلمة المرور
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (strlen($new_password) < 6) {
        $password_error = $lang === 'ar' ? 'كلمة المرور يجب أن تكون 6 أحرف على الأقل' : 'Password must be at least 6 characters';
    } elseif ($new_password !== $confirm_password) {
        $password_error = $lang === 'ar' ? 'كلمات المرور غير متطابقة' : 'Passwords do not match';
    } elseif (!password_verify($current_password, $user['password'])) {
        $password_error = $lang === 'ar' ? 'كلمة المرور الحالية غير صحيحة' : 'Current password is incorrect';
    } else {
        try {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_id = ?");
            $stmt->execute([$hashed_password, $user_id]);
            
            $_SESSION['success_message'] = $lang === 'ar' ? 'تم تغيير كلمة المرور بنجاح' : 'Password changed successfully';
            redirect(SITE_URL . '/client/profile.php');
        } catch (PDOException $e) {
            error_log("Password change error: " . $e->getMessage());
            $password_error = $lang === 'ar' ? 'حدث خطأ أثناء تغيير كلمة المرور' : 'An error occurred while changing password';
        }
    }
}

$pageTitle = trans('profile');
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
    
    <style>
        .profile-image-wrapper {
        position: relative;
        width: 150px;              /* خليه يساوي حجم الصورة */
        height: 150px;
        margin: 0 auto 20px;
        cursor: pointer;
        display: flex;             /* هذا يضمن التوسيط تمامًا */
        justify-content: center;
        align-items: center;
    }

    .profile-image {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 4px solid var(--primary);
        box-shadow: 0 4px 12px rgba(0, 108, 53, 0.2);
        display: block;
    }

       

        
        .profile-image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s;
        }
        
        .profile-image-wrapper:hover .profile-image-overlay {
            opacity: 1;
        }
        
        .profile-image-overlay i {
            color: white;
            font-size: 1.5rem;
        }
        
        #profileImageInput {
            display: none;
        }
    </style>
    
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
                    <a href="<?php echo SITE_URL; ?>/client/favorites.php">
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
                    <a href="<?php echo SITE_URL; ?>/client/profile.php" class="active">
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
                    <h1><?php echo trans('profile'); ?></h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة معلوماتك الشخصية' : 'Manage your personal information'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- Profile Information -->
                <div class="col-12 col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'المعلومات الشخصية' : 'Personal Information'; ?></h3>
                        </div>
                        <div class="card-body">
                            <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label><?php echo trans('full_name'); ?> *</label>
                                    <input type="text" name="full_name" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><?php echo trans('email'); ?> *</label>
                                    <input type="email" name="email" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><?php echo trans('phone'); ?></label>
                                    <input type="tel" name="phone" class="form-control" 
                                           value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label><?php echo $lang === 'ar' ? 'تاريخ التسجيل' : 'Registration Date'; ?></label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo formatDate($user['created_at'], $lang); ?>" readonly>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo trans('save_changes'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Change Password -->
                    <div class="card">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'; ?></h3>
                        </div>
                        <div class="card-body">
                            <?php if (isset($password_error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($password_error); ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label><?php echo $lang === 'ar' ? 'كلمة المرور الحالية' : 'Current Password'; ?> *</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><?php echo $lang === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'; ?> *</label>
                                    <input type="password" name="new_password" class="form-control" required minlength="6">
                                    <small class="text-gray"><?php echo $lang === 'ar' ? '6 أحرف على الأقل' : 'At least 6 characters'; ?></small>
                                </div>
                                
                                <div class="form-group">
                                    <label><?php echo $lang === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'; ?> *</label>
                                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    <i class="fas fa-key"></i>
                                    <?php echo $lang === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Card -->
                <div class="col-12 col-lg-4">
                    <div class="card">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <?php if (isset($image_error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($image_error); ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data" id="imageForm">
                                <label for="profileImageInput" class="profile-image-wrapper">
                                    <img src="<?php echo !empty($user['profile_image']) ? SITE_URL . '/uploads/profiles/' . htmlspecialchars($user['profile_image']) : 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&size=200&background=006C35&color=fff'; ?>" 
                                         alt="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                         class="profile-image"
                                         id="profileImagePreview">
                                    <div class="profile-image-overlay">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                </label>
                                <input type="file" name="profile_image" id="profileImageInput" accept="image/*">
                            </form>
                            
                            <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                            <p class="text-gray"><?php echo htmlspecialchars($user['email']); ?></p>
                            
                            <div class="mt-4">
                                <span class="badge badge-success">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo trans('active'); ?>
                                </span>
                                <span class="badge badge-info">
                                    <?php echo trans('client'); ?>
                                </span>
                            </div>
                            
                            <div class="mt-4" style="padding-top: 20px; border-top: 1px solid var(--light);">
                                <p style="margin: 10px 0;">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo $lang === 'ar' ? 'عضو منذ' : 'Member since'; ?>
                                </p>
                                <p style="margin: 0; font-weight: 600;">
                                    <?php echo formatDate($user['created_at'], $lang); ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Quick Stats -->
                    <div class="card mt-4">
                        <div class="card-header">
                            <h3><?php echo $lang === 'ar' ? 'إحصائيات سريعة' : 'Quick Stats'; ?></h3>
                        </div>
                        <div class="card-body">
                            <div style="padding: 15px 0; border-bottom: 1px solid var(--light);">
                                <div class="d-flex justify-between align-center">
                                    <span><i class="fas fa-calendar-check"></i> <?php echo $lang === 'ar' ? 'الحجوزات' : 'Bookings'; ?></span>
                                    <strong><?php echo $total_bookings; ?></strong>
                                </div>
                            </div>
                            <div style="padding: 15px 0; border-bottom: 1px solid var(--light);">
                                <div class="d-flex justify-between align-center">
                                    <span><i class="fas fa-heart"></i> <?php echo trans('favorites'); ?></span>
                                    <strong><?php echo $total_favorites; ?></strong>
                                </div>
                            </div>
                            <div style="padding: 15px 0;">
                                <div class="d-flex justify-between align-center">
                                    <span><i class="fas fa-envelope"></i> <?php echo $lang === 'ar' ? 'رسائل غير مقروءة' : 'Unread messages'; ?></span>
                                    <strong><?php echo $unread_messages; ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Toastr JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    
    <script>
        // Toastr Configuration
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        <?php if (isset($_SESSION['success_message'])): ?>
        toastr.success("<?php echo $_SESSION['success_message']; ?>");
        <?php unset($_SESSION['success_message']); endif; ?>
        
        // Image preview and auto-submit
        $('#profileImageInput').on('change', function() {
            const file = this.files[0];
            if (file) {
                // Preview
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#profileImagePreview').attr('src', e.target.result);
                };
                reader.readAsDataURL(file);
                
                // Auto-submit
                $('#imageForm').submit();
            }
        });
        
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>
