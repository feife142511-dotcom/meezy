<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول وصلاحية الخبير
if (!isLoggedIn() || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'expert') {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];

// جلب بيانات المستخدم والخبير من قاعدة البيانات
try {
    $stmt = $pdo->prepare("
        SELECT u.*, e.*
        FROM users u
        INNER JOIN experts e ON u.user_id = e.user_id
        WHERE u.user_id = ?
    ");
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

// معالجة رفع الصورة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_image'])) {
    $file = $_FILES['profile_image'];
    
    if ($file['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $file['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            if ($file['size'] <= 2097152) { // 2MB
                
                $new_filename = 'profile_' . $user_id . '_' . time() . '.' . $ext;
                
                // المسار الصحيح
                $base_dir = dirname(__DIR__);
                $upload_dir = $base_dir . '/uploads/profiles/';
                
                // إنشاء المجلد
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $target_file = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file['tmp_name'], $target_file)) {
                    
                    // حذف الصورة القديمة
                    if (!empty($user['profile_image']) && $user['profile_image'] !== 'default-avatar.png') {
                        $old_file = $upload_dir . $user['profile_image'];
                        if (file_exists($old_file)) {
                            @unlink($old_file);
                        }
                    }
                    
                    try {
                        $stmt = $pdo->prepare("UPDATE users SET profile_image = ? WHERE user_id = ?");
                        $stmt->execute([$new_filename, $user_id]);
                        
                        $_SESSION['success_message'] = $lang === 'ar' ? 'تم تحديث الصورة بنجاح' : 'Profile image updated successfully';
                        header("Location: " . SITE_URL . '/expert/profile.php');
                        exit();
                    } catch (PDOException $e) {
                        error_log("Image save error: " . $e->getMessage());
                        $image_error = $lang === 'ar' ? 'حدث خطأ أثناء حفظ الصورة' : 'Error saving image';
                    }
                } else {
                    $image_error = $lang === 'ar' ? 'فشل رفع الصورة' : 'Failed to upload image';
                    error_log("Move failed: " . $file['tmp_name'] . " to " . $target_file);
                }
            } else {
                $image_error = $lang === 'ar' ? 'حجم الملف كبير جداً (الحد الأقصى 2MB)' : 'File too large (max 2MB)';
            }
        } else {
            $image_error = $lang === 'ar' ? 'نوع الملف غير مدعوم' : 'Unsupported file type';
        }
    } else {
        $image_error = $lang === 'ar' ? 'خطأ في رفع الملف' : 'Upload error';
    }
}

// معالجة تحديث الملف الشخصي
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim(filter_input(INPUT_POST, 'full_name', FILTER_SANITIZE_STRING));
    $email = trim(filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL));
    $phone = trim(filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING));
    $specialization = trim(filter_input(INPUT_POST, 'specialization', FILTER_SANITIZE_STRING));
    $bio_ar = trim(filter_input(INPUT_POST, 'bio_ar', FILTER_SANITIZE_STRING));
    $bio_en = trim(filter_input(INPUT_POST, 'bio_en', FILTER_SANITIZE_STRING));
    $hourly_rate = filter_input(INPUT_POST, 'hourly_rate', FILTER_VALIDATE_FLOAT);
    $years_of_experience = filter_input(INPUT_POST, 'years_of_experience', FILTER_VALIDATE_INT);
    $expert_level = filter_input(INPUT_POST, 'expert_level', FILTER_SANITIZE_STRING);
    $linkedin_url = trim(filter_input(INPUT_POST, 'linkedin_url', FILTER_SANITIZE_URL));
    $portfolio_url = trim(filter_input(INPUT_POST, 'portfolio_url', FILTER_SANITIZE_URL));
    
    // ✅ التحقق من وجود تغيير فعلي في البيانات
    $has_changes = (
        $full_name !== $user['full_name'] ||
        $email !== $user['email'] ||
        $phone !== ($user['phone'] ?? '') ||
        $specialization !== ($user['specialization'] ?? '') ||
        $bio_ar !== ($user['bio_ar'] ?? '') ||
        $bio_en !== ($user['bio_en'] ?? '') ||
        $hourly_rate != ($user['hourly_rate'] ?? 0) ||
        $years_of_experience != ($user['years_of_experience'] ?? 0) ||
        $expert_level !== ($user['expert_level'] ?? 'practitioner') ||
        $linkedin_url !== ($user['linkedin_url'] ?? '') ||
        $portfolio_url !== ($user['portfolio_url'] ?? '')
    );
    
    if (!$has_changes) {
        $error = $lang === 'ar' ? 'لم يتم إجراء أي تغييرات' : 'No changes were made';
    } elseif (empty($full_name) || empty($email)) {
        $error = $lang === 'ar' ? 'الاسم والبريد الإلكتروني مطلوبان' : 'Name and email are required';
    } else {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $stmt->execute([$email, $user_id]);
            
            if ($stmt->fetch()) {
                $error = $lang === 'ar' ? 'البريد الإلكتروني مستخدم بالفعل' : 'Email already in use';
                $pdo->rollBack();
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?");
                $stmt->execute([$full_name, $email, $phone, $user_id]);
                
                $stmt = $pdo->prepare("
                    UPDATE experts 
                    SET specialization = ?, 
                        bio_ar = ?, 
                        bio_en = ?, 
                        hourly_rate = ?, 
                        years_of_experience = ?, 
                        expert_level = ?,
                        linkedin_url = ?,
                        portfolio_url = ?
                    WHERE user_id = ?
                ");
                $stmt->execute([
                    $specialization, 
                    $bio_ar, 
                    $bio_en, 
                    $hourly_rate, 
                    $years_of_experience, 
                    $expert_level,
                    $linkedin_url,
                    $portfolio_url,
                    $user_id
                ]);
                
                $pdo->commit();
                
                $_SESSION['success_message'] = $lang === 'ar' ? 'تم تحديث الملف الشخصي بنجاح' : 'Profile updated successfully';
                header("Location: " . SITE_URL . '/expert/profile.php');
                exit();
            }
        } catch (PDOException $e) {
            $pdo->rollBack();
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
            header("Location: " . SITE_URL . '/expert/profile.php');
            exit();
        } catch (PDOException $e) {
            error_log("Password change error: " . $e->getMessage());
            $password_error = $lang === 'ar' ? 'حدث خطأ أثناء تغيير كلمة المرور' : 'An error occurred while changing password';
        }
    }
}

// جلب الإحصائيات
try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM bookings 
        WHERE expert_id = ? AND status = 'completed'
    ");
    $stmt->execute([$user['expert_id']]);
    $total_sessions = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM bookings 
        WHERE expert_id = ? AND status IN ('pending', 'confirmed') AND booking_date >= CURDATE()
    ");
    $stmt->execute([$user['expert_id']]);
    $upcoming_bookings = $stmt->fetchColumn();
    
    // ✅ إصلاح: استخدام total_price بدلاً من service_price
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total_price), 0) 
        FROM bookings 
        WHERE expert_id = ? AND status = 'completed'
    ");
    $stmt->execute([$user['expert_id']]);
    $total_earnings = $stmt->fetchColumn();
    
    $stmt = $pdo->prepare("
        SELECT COALESCE(AVG(rating), 0) as avg_rating, COUNT(*) as total_reviews
        FROM reviews 
        WHERE expert_id = ?
    ");
    $stmt->execute([$user['expert_id']]);
    $rating_data = $stmt->fetch();
    $average_rating = round($rating_data['avg_rating'], 1);
    $total_reviews = $rating_data['total_reviews'];
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    $unread_messages = $stmt->fetchColumn();
    
} catch (PDOException $e) {
    error_log("Stats fetch error: " . $e->getMessage());
    $total_sessions = 0;
    $upcoming_bookings = 0;
    $total_earnings = 0;
    $average_rating = 0;
    $total_reviews = 0;
    $unread_messages = 0;
}

// ✅ جلب آخر 5 تقييمات للخبير
try {
    $stmt = $pdo->prepare("
        SELECT r.*, u.full_name as client_name, u.profile_image as client_image
        FROM reviews r
        INNER JOIN users u ON r.client_id = u.user_id
        WHERE r.expert_id = ?
        ORDER BY r.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$user['expert_id']]);
    $recent_reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Reviews fetch error: " . $e->getMessage());
    $recent_reviews = [];
}

$pageTitle = trans('profile');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle . ' - ' . trans('site_name'); ?></title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">
    <!-- Responsive CSS -->
<link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css">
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
        }
        
        .profile-image-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.6);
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
            font-size: 2rem;
        }
        
        #profileImageInput {
            display: none;
        }
        
        .rating-display {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 1.2rem;
        }
        
        .rating-stars {
            color: #FFD700;
        }
    </style>
</head>
<body class="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">

    <div class="dashboard">
        <aside class="sidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/index.php" class="navbar-brand">
                    <i class="fas fa-handshake"></i>
                    <?php echo trans('site_name'); ?>
                </a>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="<?php echo SITE_URL; ?>/expert/dashboard.php"><i class="fas fa-home"></i> <?php echo trans('dashboard'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/bookings.php"><i class="fas fa-calendar-alt"></i> <?php echo trans('my_bookings'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/services.php"><i class="fas fa-briefcase"></i> <?php echo trans('my_services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/reviews.php"><i class="fas fa-star"></i> <?php echo trans('reviews'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/messages.php"><i class="fas fa-envelope"></i> <?php echo trans('messages'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/earnings.php"><i class="fas fa-wallet"></i> <?php echo $lang === 'ar' ? 'الأرباح' : 'Earnings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/profile.php" class="active"><i class="fas fa-user"></i> <?php echo trans('profile'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-user-tie"></i>
                        <?php echo trans('profile'); ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة ملفك الشخصي كخبير' : 'Manage your expert profile'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-lg-8">
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-id-card"></i>
                                <?php echo $lang === 'ar' ? 'المعلومات الشخصية' : 'Personal Information'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <?php if (isset($error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label><?php echo trans('full_name'); ?> *</label>
                                            <input type="text" name="full_name" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label><?php echo trans('email'); ?> *</label>
                                            <input type="email" name="email" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['email']); ?>" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label><?php echo trans('phone'); ?></label>
                                            <input type="tel" name="phone" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label><?php echo $lang === 'ar' ? 'التخصص' : 'Specialization'; ?></label>
                                            <input type="text" name="specialization" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['specialization'] ?? ''); ?>"
                                                   placeholder="<?php echo $lang === 'ar' ? 'مثال: مستشار قانوني' : 'e.g., Legal Consultant'; ?>">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-4">
                                        <div class="form-group">
                                            <label><?php echo $lang === 'ar' ? 'سعر الساعة (ريال)' : 'Hourly Rate (SAR)'; ?></label>
                                            <input type="number" name="hourly_rate" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['hourly_rate'] ?? '0'); ?>" 
                                                   min="0" step="0.01">
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 col-md-4">
                                        <div class="form-group">
                                            <label><?php echo $lang === 'ar' ? 'سنوات الخبرة' : 'Years of Experience'; ?></label>
                                            <input type="number" name="years_of_experience" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['years_of_experience'] ?? '0'); ?>" 
                                                   min="0">
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 col-md-4">
                                        <div class="form-group">
                                            <label><?php echo $lang === 'ar' ? 'مستوى الخبير' : 'Expert Level'; ?></label>
                                            <select name="expert_level" class="form-control">
                                                <option value="student" <?php echo ($user['expert_level'] ?? '') === 'student' ? 'selected' : ''; ?>>
                                                    <?php echo $lang === 'ar' ? 'طالب' : 'Student'; ?>
                                                </option>
                                                <option value="practitioner" <?php echo ($user['expert_level'] ?? 'practitioner') === 'practitioner' ? 'selected' : ''; ?>>
                                                    <?php echo $lang === 'ar' ? 'ممارس' : 'Practitioner'; ?>
                                                </option>
                                                <option value="expert" <?php echo ($user['expert_level'] ?? '') === 'expert' ? 'selected' : ''; ?>>
                                                    <?php echo $lang === 'ar' ? 'خبير' : 'Expert'; ?>
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label><?php echo $lang === 'ar' ? 'السيرة الذاتية (عربي)' : 'Bio (Arabic)'; ?></label>
                                    <textarea name="bio_ar" class="form-control" rows="3" 
                                              placeholder="<?php echo $lang === 'ar' ? 'اكتب نبذة عنك...' : 'Write about yourself...'; ?>"><?php echo htmlspecialchars($user['bio_ar'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label><?php echo $lang === 'ar' ? 'السيرة الذاتية (إنجليزي)' : 'Bio (English)'; ?></label>
                                    <textarea name="bio_en" class="form-control" rows="3" 
                                              placeholder="Write about yourself..."><?php echo htmlspecialchars($user['bio_en'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label>
                                                <i class="fab fa-linkedin"></i>
                                                <?php echo $lang === 'ar' ? 'رابط LinkedIn' : 'LinkedIn URL'; ?>
                                            </label>
                                            <input type="url" name="linkedin_url" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['linkedin_url'] ?? ''); ?>"
                                                   placeholder="https://linkedin.com/in/...">
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label>
                                                <i class="fas fa-briefcase"></i>
                                                <?php echo $lang === 'ar' ? 'رابط Portfolio' : 'Portfolio URL'; ?>
                                            </label>
                                            <input type="url" name="portfolio_url" class="form-control" 
                                                   value="<?php echo htmlspecialchars($user['portfolio_url'] ?? ''); ?>"
                                                   placeholder="https://...">
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" name="update_profile" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    <?php echo trans('save_changes'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-key"></i>
                                <?php echo $lang === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'; ?>
                            </h3>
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
                                
                                <div class="row">
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label><?php echo $lang === 'ar' ? 'كلمة المرور الجديدة' : 'New Password'; ?> *</label>
                                            <input type="password" name="new_password" class="form-control" required minlength="6">
                                            <small class="text-gray"><?php echo $lang === 'ar' ? '6 أحرف على الأقل' : 'At least 6 characters'; ?></small>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12 col-md-6">
                                        <div class="form-group">
                                            <label><?php echo $lang === 'ar' ? 'تأكيد كلمة المرور' : 'Confirm Password'; ?> *</label>
                                            <input type="password" name="confirm_password" class="form-control" required minlength="6">
                                        </div>
                                    </div>
                                </div>
                                
                                <button type="submit" name="change_password" class="btn btn-primary">
                                    <i class="fas fa-key"></i>
                                    <?php echo $lang === 'ar' ? 'تغيير كلمة المرور' : 'Change Password'; ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-lg-4">
                    <div class="card mb-4">
                        <div class="card-body text-center" style="padding: 40px 20px;">
                            <?php if (isset($image_error)): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($image_error); ?></div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data" id="imageForm">
                                <label for="profileImageInput" class="profile-image-wrapper">
                                    <?php
                                    $profile_img = 'https://ui-avatars.com/api/?name=' . urlencode($user['full_name']) . '&size=300&background=006C35&color=fff&bold=true';
                                    
                                    if (!empty($user['profile_image']) && $user['profile_image'] !== 'default-avatar.png') {
                                        $profile_img = SITE_URL . '/uploads/profiles/' . htmlspecialchars($user['profile_image']) . '?v=' . time();
                                    }
                                    ?>
                                    <img src="<?php echo $profile_img; ?>" 
                                         alt="<?php echo htmlspecialchars($user['full_name']); ?>" 
                                         class="profile-image"
                                         id="profileImagePreview"
                                         onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['full_name']); ?>&size=300&background=006C35&color=fff&bold=true'">
                                    <div class="profile-image-overlay">
                                        <i class="fas fa-camera"></i>
                                    </div>
                                </label>
                                <input type="file" name="profile_image" id="profileImageInput" accept="image/*">
                            </form>
                            
                            <h3><?php echo htmlspecialchars($user['full_name']); ?></h3>
                            <p class="text-gray"><?php echo htmlspecialchars($user['specialization'] ?? trans('expert')); ?></p>
                            
                            <div class="rating-display mt-2 mb-3" style="justify-content: center;">
                                <div class="rating-stars">
                                    <?php 
                                    for ($i = 1; $i <= 5; $i++) {
                                        if ($i <= floor($average_rating)) {
                                            echo '<i class="fas fa-star"></i>';
                                        } elseif ($i - 0.5 <= $average_rating) {
                                            echo '<i class="fas fa-star-half-alt"></i>';
                                        } else {
                                            echo '<i class="far fa-star"></i>';
                                        }
                                    }
                                    ?>
                                </div>
                                <span><strong><?php echo $average_rating; ?></strong></span>
                                <span class="text-gray">(<?php echo $total_reviews; ?>)</span>
                            </div>
                            
                            <div class="mt-3">
                                <span class="badge badge-success">
                                    <i class="fas fa-check-circle"></i>
                                    <?php echo trans('active'); ?>
                                </span>
                                <?php if ($user['verified']): ?>
                                <span class="badge badge-primary">
                                    <i class="fas fa-certificate"></i>
                                    <?php echo $lang === 'ar' ? 'موثّق' : 'Verified'; ?>
                                </span>
                                <?php endif; ?>
                                <span class="badge badge-info">
                                    <?php 
                                    $level_labels = [
                                        'student' => $lang === 'ar' ? 'طالب' : 'Student',
                                        'practitioner' => $lang === 'ar' ? 'ممارس' : 'Practitioner',
                                        'expert' => $lang === 'ar' ? 'خبير' : 'Expert'
                                    ];
                                    echo $level_labels[$user['expert_level'] ?? 'practitioner'] ?? trans('expert');
                                    ?>
                                </span>
                            </div>
                            
                            <div class="mt-4" style="padding-top: 20px; border-top: 1px solid var(--light);">
                                <p style="margin: 10px 0;">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo $lang === 'ar' ? 'خبير منذ' : 'Expert since'; ?>
                                </p>
                                <p style="margin: 0; font-weight: 600;">
                                    <?php echo formatDate($user['created_at'], $lang); ?>
                                </p>
                            </div>
                            
                            <?php if (!empty($user['linkedin_url']) || !empty($user['portfolio_url'])): ?>
                            <div class="mt-3" style="display: flex; gap: 10px; justify-content: center;">
                                <?php if (!empty($user['linkedin_url'])): ?>
                                <a href="<?php echo htmlspecialchars($user['linkedin_url']); ?>" target="_blank" class="btn btn-outline btn-sm">
                                    <i class="fab fa-linkedin"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (!empty($user['portfolio_url'])): ?>
                                <a href="<?php echo htmlspecialchars($user['portfolio_url']); ?>" target="_blank" class="btn btn-outline btn-sm">
                                    <i class="fas fa-briefcase"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="card mb-4">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-chart-line"></i>
                                <?php echo $lang === 'ar' ? 'إحصائيات سريعة' : 'Quick Stats'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <div style="padding: 15px 0; border-bottom: 1px solid var(--light);">
                                <div class="d-flex justify-between align-center">
                                    <span><i class="fas fa-check-circle text-success"></i> <?php echo $lang === 'ar' ? 'جلسات مكتملة' : 'Completed Sessions'; ?></span>
                                    <strong><?php echo $total_sessions; ?></strong>
                                </div>
                            </div>
                            <div style="padding: 15px 0; border-bottom: 1px solid var(--light);">
                                <div class="d-flex justify-between align-center">
                                    <span><i class="fas fa-calendar-check text-primary"></i> <?php echo $lang === 'ar' ? 'حجوزات قادمة' : 'Upcoming Bookings'; ?></span>
                                    <strong><?php echo $upcoming_bookings; ?></strong>
                                </div>
                            </div>
                            <div style="padding: 15px 0; border-bottom: 1px solid var(--light);">
                                <div class="d-flex justify-between align-center">
                                    <span><i class="fas fa-dollar-sign text-warning"></i> <?php echo $lang === 'ar' ? 'إجمالي الأرباح' : 'Total Earnings'; ?></span>
                                    <strong><?php echo number_format($total_earnings, 2); ?> <?php echo $lang === 'ar' ? 'ريال' : 'SAR'; ?></strong>
                                </div>
                            </div>
                            <div style="padding: 15px 0;">
                                <div class="d-flex justify-between align-center">
                                    <span><i class="fas fa-envelope text-info"></i> <?php echo $lang === 'ar' ? 'رسائل غير مقروءة' : 'Unread Messages'; ?></span>
                                    <strong><?php echo $unread_messages; ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($recent_reviews)): ?>
                    <!-- ✅ قسم التقييمات الجديد -->
                    <div class="card">
                        <div class="card-header">
                            <h3>
                                <i class="fas fa-star"></i>
                                <?php echo $lang === 'ar' ? 'آخر التقييمات' : 'Recent Reviews'; ?>
                            </h3>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <?php foreach ($recent_reviews as $index => $review): ?>
                            <div style="padding: 20px; <?php echo $index < count($recent_reviews) - 1 ? 'border-bottom: 1px solid #e0e0e0;' : ''; ?>">
                                <div class="d-flex" style="gap: 12px;">
                                    <img src="<?php 
                                        if (!empty($review['client_image']) && $review['client_image'] !== 'default-avatar.png') {
                                            echo SITE_URL . '/uploads/profiles/' . htmlspecialchars($review['client_image']);
                                        } else {
                                            echo 'https://ui-avatars.com/api/?name=' . urlencode($review['client_name']) . '&size=80&background=006C35&color=fff&bold=true';
                                        }
                                    ?>" 
                                    alt="<?php echo htmlspecialchars($review['client_name']); ?>"
                                    style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid #006C35;">
                                    
                                    <div style="flex: 1;">
                                        <div class="d-flex justify-between align-center">
                                            <strong><?php echo htmlspecialchars($review['client_name']); ?></strong>
                                            <small class="text-gray"><?php echo formatDate($review['created_at'], $lang); ?></small>
                                        </div>
                                        
                                        <div style="color: #FFD700; margin: 5px 0;">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <?php if ($i <= $review['rating']): ?>
                                                    <i class="fas fa-star"></i>
                                                <?php else: ?>
                                                    <i class="far fa-star"></i>
                                                <?php endif; ?>
                                            <?php endfor; ?>
                                        </div>
                                        
                                        <?php if (!empty($review['comment'])): ?>
                                        <p style="margin: 8px 0 0 0; color: #666; font-size: 0.9rem; line-height: 1.5;">
                                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                                        </p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            
                            <?php if ($total_reviews > 5): ?>
                            <div style="padding: 15px; text-align: center; background: #f8f9fa;">
                                <a href="<?php echo SITE_URL; ?>/expert/reviews.php" class="btn btn-outline btn-sm">
                                    <i class="fas fa-eye"></i>
                                    <?php echo $lang === 'ar' ? 'عرض جميع التقييمات' : 'View All Reviews'; ?>
                                    (<?php echo $total_reviews; ?>)
                                </a>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <!-- ✅ نهاية قسم التقييمات -->
                    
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
        
        <?php if (isset($_SESSION['success_message'])): ?>
        toastr.success("<?php echo $_SESSION['success_message']; ?>");
        <?php unset($_SESSION['success_message']); endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        toastr.error("<?php echo $_SESSION['error_message']; ?>");
        <?php unset($_SESSION['error_message']); endif; ?>
        
        $('#profileImageInput').on('change', function() {
            const file = this.files[0];
            if (file) {
                if (file.size > 2097152) {
                    toastr.error("<?php echo $lang === 'ar' ? 'حجم الملف كبير جداً (الحد الأقصى 2MB)' : 'File too large (max 2MB)'; ?>");
                    this.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    $('#profileImagePreview').attr('src', e.target.result);
                };
                reader.readAsDataURL(file);
                
                $('#imageForm').submit();
            }
        });
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>