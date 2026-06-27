<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isAdmin()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

// الحصول على معرف الخدمة
$service_id = $_GET['id'] ?? 0;

if (empty($service_id) || !is_numeric($service_id)) {
    setFlashMessage('error', $lang === 'ar' ? 'معرف الخدمة غير صحيح' : 'Invalid service ID');
    redirect(SITE_URL . '/admin/services.php');
}

// معالجة التحديث
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name_ar = trim($_POST['name_ar'] ?? '');
    $name_en = trim($_POST['name_en'] ?? '');
    $description_ar = trim($_POST['description_ar'] ?? '');
    $description_en = trim($_POST['description_en'] ?? '');
    $icon = trim($_POST['icon'] ?? 'briefcase');
    
    $errors = [];
    
    // التحقق من البيانات
    if (empty($name_ar)) {
        $errors[] = $lang === 'ar' ? 'الاسم بالعربية مطلوب' : 'Arabic name is required';
    }
    
    if (empty($name_en)) {
        $errors[] = $lang === 'ar' ? 'الاسم بالإنجليزية مطلوب' : 'English name is required';
    }
    
    if (empty($description_ar)) {
        $errors[] = $lang === 'ar' ? 'الوصف بالعربية مطلوب' : 'Arabic description is required';
    }
    
    if (empty($description_en)) {
        $errors[] = $lang === 'ar' ? 'الوصف بالإنجليزية مطلوب' : 'English description is required';
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE services 
                SET name_ar = ?, name_en = ?, description_ar = ?, description_en = ?, icon = ?
                WHERE service_id = ?
            ");
            $stmt->execute([$name_ar, $name_en, $description_ar, $description_en, $icon, $service_id]);
            
            setFlashMessage('success', $lang === 'ar' ? 'تم تحديث الخدمة بنجاح' : 'Service updated successfully');
            redirect(SITE_URL . '/admin/services.php');
            
        } catch (PDOException $e) {
            error_log("Update service error: " . $e->getMessage());
            $errors[] = $lang === 'ar' ? 'حدث خطأ أثناء التحديث' : 'An error occurred during update';
        }
    }
}

// جلب بيانات الخدمة
try {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ?");
    $stmt->execute([$service_id]);
    $service = $stmt->fetch();
    
    if (!$service) {
        setFlashMessage('error', $lang === 'ar' ? 'الخدمة غير موجودة' : 'Service not found');
        redirect(SITE_URL . '/admin/services.php');
    }
    
} catch (PDOException $e) {
    error_log("Fetch service error: " . $e->getMessage());
    setFlashMessage('error', $lang === 'ar' ? 'حدث خطأ' : 'An error occurred');
    redirect(SITE_URL . '/admin/services.php');
}

$pageTitle = $lang === 'ar' ? 'تعديل الخدمة' : 'Edit Service';

// قائمة الأيقونات المتاحة
$available_icons = [
    'briefcase' => $lang === 'ar' ? 'حقيبة عمل' : 'Briefcase',
    'gavel' => $lang === 'ar' ? 'قانوني' : 'Legal',
    'user-md' => $lang === 'ar' ? 'طبي' : 'Medical',
    'calculator' => $lang === 'ar' ? 'محاسبة' : 'Accounting',
    'chart-line' => $lang === 'ar' ? 'مالي' : 'Financial',
    'laptop-code' => $lang === 'ar' ? 'برمجة' : 'Programming',
    'paint-brush' => $lang === 'ar' ? 'تصميم' : 'Design',
    'camera' => $lang === 'ar' ? 'تصوير' : 'Photography',
    'bullhorn' => $lang === 'ar' ? 'تسويق' : 'Marketing',
    'graduation-cap' => $lang === 'ar' ? 'تعليمي' : 'Education',
    'home' => $lang === 'ar' ? 'عقاري' : 'Real Estate',
    'car' => $lang === 'ar' ? 'سيارات' : 'Automotive',
    'heartbeat' => $lang === 'ar' ? 'صحة' : 'Health',
    'book' => $lang === 'ar' ? 'كتابة' : 'Writing',
    'microphone' => $lang === 'ar' ? 'صوتيات' : 'Audio',
];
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
        
        .icon-selector {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .icon-option {
            padding: 20px;
            border: 2px solid var(--gray-light);
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }
        
        .icon-option:hover {
            border-color: var(--primary);
            background: rgba(0, 166, 81, 0.05);
            transform: translateY(-3px);
        }
        
        .icon-option.selected {
            border-color: var(--primary);
            background: rgba(0, 166, 81, 0.1);
            box-shadow: 0 0 0 3px rgba(0, 166, 81, 0.2);
        }
        
        .icon-option i {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 8px;
        }
        
        .icon-option-name {
            font-size: 0.85rem;
            color: var(--dark-gray);
            font-weight: 600;
        }
        
        .preview-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            margin-top: 20px;
        }
        
        .preview-icon-wrapper {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            padding: 40px 20px;
            text-align: center;
        }
        
        .preview-icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
        }
        
        .preview-icon i {
            font-size: 2.5rem;
            color: white;
        }
        
        .preview-content {
            padding: 25px;
        }
        
        .preview-title {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--dark-gray);
            margin-bottom: 10px;
        }
        
        .preview-description {
            color: var(--gray);
            line-height: 1.6;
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
                <li><a href="<?php echo SITE_URL; ?>/admin/services.php" class="active"><i class="fas fa-briefcase"></i> <?php echo $lang === 'ar' ? 'الخدمات' : 'Services'; ?></a></li>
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
                        <i class="fas fa-edit"></i>
                        <?php echo $pageTitle; ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'تعديل معلومات الخدمة' : 'Edit service information'; ?></p>
                </div>
                <div>
                    <a href="<?php echo SITE_URL; ?>/admin/services.php" class="btn btn-outline btn-sm">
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
                                <i class="fas fa-info-circle"></i>
                                <?php echo $lang === 'ar' ? 'معلومات الخدمة' : 'Service Information'; ?>
                            </h3>
                        </div>
                        <div class="card-body">
                            <form method="POST" action="">
                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-font"></i>
                                        <?php echo $lang === 'ar' ? 'اسم الخدمة بالعربية' : 'Service Name (Arabic)'; ?> *
                                    </label>
                                    <input type="text" 
                                           name="name_ar" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($service['name_ar']); ?>" 
                                           required
                                           id="nameAr">
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-font"></i>
                                        <?php echo $lang === 'ar' ? 'اسم الخدمة بالإنجليزية' : 'Service Name (English)'; ?> *
                                    </label>
                                    <input type="text" 
                                           name="name_en" 
                                           class="form-control" 
                                           value="<?php echo htmlspecialchars($service['name_en']); ?>" 
                                           required
                                           id="nameEn">
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-align-right"></i>
                                        <?php echo $lang === 'ar' ? 'وصف الخدمة بالعربية' : 'Service Description (Arabic)'; ?> *
                                    </label>
                                    <textarea name="description_ar" 
                                              class="form-control" 
                                              rows="5" 
                                              required
                                              id="descAr"><?php echo htmlspecialchars($service['description_ar']); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-align-left"></i>
                                        <?php echo $lang === 'ar' ? 'وصف الخدمة بالإنجليزية' : 'Service Description (English)'; ?> *
                                    </label>
                                    <textarea name="description_en" 
                                              class="form-control" 
                                              rows="5" 
                                              required
                                              id="descEn"><?php echo htmlspecialchars($service['description_en']); ?></textarea>
                                </div>

                                <div class="form-group">
                                    <label>
                                        <i class="fas fa-icons"></i>
                                        <?php echo $lang === 'ar' ? 'اختر أيقونة الخدمة' : 'Select Service Icon'; ?> *
                                    </label>
                                    <input type="hidden" name="icon" id="selectedIcon" value="<?php echo htmlspecialchars($service['icon']); ?>">
                                    <div class="icon-selector">
                                        <?php foreach ($available_icons as $icon_key => $icon_name): ?>
                                        <div class="icon-option <?php echo $icon_key === $service['icon'] ? 'selected' : ''; ?>" 
                                             data-icon="<?php echo $icon_key; ?>"
                                             onclick="selectIcon('<?php echo $icon_key; ?>')">
                                            <i class="fas fa-<?php echo $icon_key; ?>"></i>
                                            <div class="icon-option-name"><?php echo $icon_name; ?></div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="text-center">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save"></i>
                                        <?php echo $lang === 'ar' ? 'حفظ التعديلات' : 'Save Changes'; ?>
                                    </button>
                                    <a href="<?php echo SITE_URL; ?>/admin/services.php" class="btn btn-outline btn-lg">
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
                                <i class="fas fa-eye"></i>
                                <?php echo $lang === 'ar' ? 'معاينة' : 'Preview'; ?>
                            </h3>
                        </div>
                        <div class="card-body" style="padding: 0;">
                            <div class="preview-card">
                                <div class="preview-icon-wrapper">
                                    <div class="preview-icon">
                                        <i class="fas fa-<?php echo htmlspecialchars($service['icon']); ?>" id="previewIcon"></i>
                                    </div>
                                </div>
                                <div class="preview-content">
                                    <h3 class="preview-title" id="previewTitle">
                                        <?php echo htmlspecialchars($lang === 'ar' ? $service['name_ar'] : $service['name_en']); ?>
                                    </h3>
                                    <p class="preview-description" id="previewDesc">
                                        <?php echo htmlspecialchars($lang === 'ar' ? $service['description_ar'] : $service['description_en']); ?>
                                    </p>
                                </div>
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
        function selectIcon(icon) {
            document.querySelectorAll('.icon-option').forEach(el => {
                el.classList.remove('selected');
            });
            
            event.target.closest('.icon-option').classList.add('selected');
            document.getElementById('selectedIcon').value = icon;
            document.getElementById('previewIcon').className = 'fas fa-' + icon;
        }
        
        // Live preview
        <?php if ($lang === 'ar'): ?>
        document.getElementById('nameAr').addEventListener('input', function() {
            document.getElementById('previewTitle').textContent = this.value;
        });
        
        document.getElementById('descAr').addEventListener('input', function() {
            document.getElementById('previewDesc').textContent = this.value;
        });
        <?php else: ?>
        document.getElementById('nameEn').addEventListener('input', function() {
            document.getElementById('previewTitle').textContent = this.value;
        });
        
        document.getElementById('descEn').addEventListener('input', function() {
            document.getElementById('previewDesc').textContent = this.value;
        });
        <?php endif; ?>
    </script>

    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>

</body>
</html>