<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    redirect(SITE_URL . '/login.php');
}

// التحقق من صلاحية الخبير
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'expert') {
    redirect(SITE_URL . '/index.php');
}

$lang = getCurrentLang();
$user_id = $_SESSION['user_id'];

// جلب بيانات الخبير
try {
    $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $expert = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$expert) {
        $insert = $pdo->prepare("INSERT INTO experts (user_id, expert_level, created_at) VALUES (?, 'practitioner', NOW())");
        $insert->execute([$user_id]);
        
        $stmt = $pdo->prepare("SELECT * FROM experts WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $expert = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    $expert_id = $expert['expert_id'];

} catch (PDOException $e) {
    error_log("Expert services error: " . $e->getMessage());
    redirect(SITE_URL . '/logout.php');
}

// معالجة إضافة خدمة جديدة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_service'])) {
    $service_id = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
    $sub_service_id = filter_input(INPUT_POST, 'sub_service_id', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $duration_minutes = filter_input(INPUT_POST, 'duration_minutes', FILTER_VALIDATE_INT);
    $description_ar = trim(filter_input(INPUT_POST, 'description_ar', FILTER_SANITIZE_STRING));
    $description_en = trim(filter_input(INPUT_POST, 'description_en', FILTER_SANITIZE_STRING));
    
    if ($service_id > 0 && $price > 0 && $duration_minutes > 0) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO expert_services (
                    expert_id, service_id, sub_service_id, price, duration_minutes, 
                    description_ar, description_en, status, created_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())
            ");
            $stmt->execute([
                $expert_id, 
                $service_id, 
                $sub_service_id > 0 ? $sub_service_id : null, 
                $price, 
                $duration_minutes,
                $description_ar,
                $description_en
            ]);
            
            $_SESSION['success_message'] = $lang === 'ar' ? 'تمت إضافة الخدمة بنجاح' : 'Service added successfully';
            redirect(SITE_URL . '/expert/services.php');
            
        } catch (PDOException $e) {
            error_log("Add service error: " . $e->getMessage());
            $_SESSION['error_message'] = $lang === 'ar' ? 'حدث خطأ أثناء إضافة الخدمة' : 'Error adding service';
        }
    } else {
        $_SESSION['error_message'] = $lang === 'ar' ? 'الرجاء إدخال جميع البيانات بشكل صحيح' : 'Please fill all fields correctly';
    }
}

// معالجة تعديل خدمة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_service'])) {
    $expert_service_id = filter_input(INPUT_POST, 'expert_service_id', FILTER_VALIDATE_INT);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $duration_minutes = filter_input(INPUT_POST, 'duration_minutes', FILTER_VALIDATE_INT);
    $description_ar = trim(filter_input(INPUT_POST, 'description_ar', FILTER_SANITIZE_STRING));
    $description_en = trim(filter_input(INPUT_POST, 'description_en', FILTER_SANITIZE_STRING));
    
    if ($expert_service_id > 0 && $price > 0 && $duration_minutes > 0) {
        try {
            $stmt = $pdo->prepare("
                UPDATE expert_services 
                SET price = ?, duration_minutes = ?, description_ar = ?, description_en = ?
                WHERE expert_service_id = ? AND expert_id = ?
            ");
            $stmt->execute([
                $price, 
                $duration_minutes, 
                $description_ar, 
                $description_en,
                $expert_service_id, 
                $expert_id
            ]);
            
            $_SESSION['success_message'] = $lang === 'ar' ? 'تم تحديث الخدمة بنجاح' : 'Service updated successfully';
            redirect(SITE_URL . '/expert/services.php');
            
        } catch (PDOException $e) {
            error_log("Update service error: " . $e->getMessage());
            $_SESSION['error_message'] = $lang === 'ar' ? 'حدث خطأ أثناء تحديث الخدمة' : 'Error updating service';
        }
    }
}

// جلب الخدمات المتاحة (للإضافة)
try {
    $stmt = $pdo->query("SELECT * FROM services WHERE status = 'active' ORDER BY service_id");
    $available_services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $available_services = [];
}

// جلب خدمات الخبير
try {
    $stmt = $pdo->prepare("
        SELECT 
            es.*,
            s.name_ar as service_name_ar,
            s.name_en as service_name_en,
            s.icon,
            ss.name_ar as sub_service_name_ar,
            ss.name_en as sub_service_name_en,
            COUNT(DISTINCT b.booking_id) as total_bookings,
            COALESCE(SUM(CASE WHEN b.status = 'completed' THEN b.total_price ELSE 0 END), 0) as total_revenue
        FROM expert_services es
        INNER JOIN services s ON es.service_id = s.service_id
        LEFT JOIN sub_services ss ON es.sub_service_id = ss.sub_service_id
        LEFT JOIN bookings b ON es.expert_service_id = b.expert_service_id
        WHERE es.expert_id = ?
        GROUP BY es.expert_service_id
        ORDER BY es.created_at DESC
    ");
    $stmt->execute([$expert_id]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Fetch services error: " . $e->getMessage());
    $services = [];
}

$pageTitle = trans('my_services');
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo $lang === 'ar' ? 'rtl' : 'ltr'; ?>">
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
                <li><a href="<?php echo SITE_URL; ?>/expert/services.php" class="active"><i class="fas fa-briefcase"></i> <?php echo trans('my_services'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/reviews.php"><i class="fas fa-star"></i> <?php echo trans('reviews'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/messages.php"><i class="fas fa-envelope"></i> <?php echo trans('messages'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/earnings.php"><i class="fas fa-wallet"></i> <?php echo $lang === 'ar' ? 'الأرباح' : 'Earnings'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/profile.php"><i class="fas fa-user"></i> <?php echo trans('profile'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1>
                        <i class="fas fa-briefcase"></i>
                        <?php echo trans('my_services'); ?>
                    </h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'إدارة خدماتك المقدمة' : 'Manage your offered services'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <?php if (empty($services)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <i class="fas fa-briefcase" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد خدمات' : 'No Services'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تقم بإضافة أي خدمات بعد. أضف خدمتك الأولى لتبدأ في استقبال الحجوزات' : 'You haven\'t added any services yet. Add your first service to start receiving bookings'; ?></p>
                    <button class="btn btn-primary mt-3" onclick="openAddServiceModal()">
                        <i class="fas fa-plus"></i>
                        <?php echo $lang === 'ar' ? 'إضافة خدمة' : 'Add Service'; ?>
                    </button>
                </div>
            </div>
            <?php else: ?>
            <div class="mb-4">
                <button class="btn btn-primary" onclick="openAddServiceModal()">
                    <i class="fas fa-plus"></i>
                    <?php echo $lang === 'ar' ? 'إضافة خدمة جديدة' : 'Add New Service'; ?>
                </button>
            </div>
            
            <div class="row">
                <?php foreach ($services as $service): ?>
                <div class="col-12 col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex align-center mb-3">
                                <div style="width: 60px; height: 60px; border-radius: 12px; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); display: flex; align-items: center; justify-content: center; <?php echo $lang === 'ar' ? 'margin-left' : 'margin-right'; ?>: 15px;">
                                    <i class="<?php echo $service['icon']; ?>" style="color: white; font-size: 1.8rem;"></i>
                                </div>
                                <div style="flex: 1;">
                                    <h4 style="margin: 0 0 5px 0; font-size: 1.1rem;">
                                        <?php echo htmlspecialchars($lang === 'ar' ? $service['service_name_ar'] : $service['service_name_en']); ?>
                                    </h4>
                                    <?php if ($service['sub_service_name_ar']): ?>
                                    <p class="text-gray" style="margin: 0; font-size: 0.85rem;">
                                        <?php echo htmlspecialchars($lang === 'ar' ? $service['sub_service_name_ar'] : $service['sub_service_name_en']); ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($service['description_ar']) || !empty($service['description_en'])): ?>
                            <p style="margin-bottom: 15px; color: var(--gray); font-size: 0.9rem; line-height: 1.6;">
                                <?php 
                                $desc = $lang === 'ar' ? $service['description_ar'] : $service['description_en'];
                                echo htmlspecialchars(mb_substr($desc, 0, 100) . (mb_strlen($desc) > 100 ? '...' : '')); 
                                ?>
                            </p>
                            <?php endif; ?>
                            
                            <div class="mb-3" style="border-top: 1px solid #e5e5e5; padding-top: 15px;">
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-money-bill-wave" style="width: 20px; color: var(--primary);"></i>
                                    <strong><?php echo formatPrice($service['price'], $lang); ?></strong>
                                </p>
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-clock" style="width: 20px; color: var(--primary);"></i>
                                    <?php echo $service['duration_minutes']; ?> <?php echo $lang === 'ar' ? 'دقيقة' : 'minutes'; ?>
                                </p>
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-calendar-check" style="width: 20px; color: var(--primary);"></i>
                                    <?php echo $service['total_bookings']; ?> <?php echo $lang === 'ar' ? 'حجز' : 'bookings'; ?>
                                </p>
                                <p style="margin: 8px 0;">
                                    <i class="fas fa-chart-line" style="width: 20px; color: var(--primary);"></i>
                                    <?php echo formatPrice($service['total_revenue'], $lang); ?>
                                </p>
                            </div>
                            
                            <div style="margin-bottom: 10px;">
                                <span class="badge badge-<?php echo $service['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo $service['status'] === 'active' ? ($lang === 'ar' ? 'نشطة' : 'Active') : ($lang === 'ar' ? 'غير نشطة' : 'Inactive'); ?>
                                </span>
                            </div>
                            
                            <div class="d-flex" style="gap: 10px;">
                                <button class="btn btn-outline btn-sm" onclick='editService(<?php echo json_encode($service); ?>)' style="flex: 1;">
                                    <i class="fas fa-edit"></i>
                                    <?php echo $lang === 'ar' ? 'تعديل' : 'Edit'; ?>
                                </button>
                                <button class="btn btn-<?php echo $service['status'] === 'active' ? 'warning' : 'success'; ?> btn-sm" 
                                        onclick="toggleServiceStatus(<?php echo $service['expert_service_id']; ?>, '<?php echo $service['status']; ?>')">
                                    <i class="fas fa-<?php echo $service['status'] === 'active' ? 'pause' : 'play'; ?>"></i>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteService(<?php echo $service['expert_service_id']; ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
        const availableServices = <?php echo json_encode($available_services); ?>;
        const lang = '<?php echo $lang; ?>';
        
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "<?php echo $lang === 'ar' ? 'toast-top-left' : 'toast-top-right'; ?>",
            "timeOut": "3000"
        };
        
        // Display flash messages
        <?php if (isset($_SESSION['success_message'])): ?>
        toastr.success("<?php echo $_SESSION['success_message']; ?>");
        <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error_message'])): ?>
        toastr.error("<?php echo $_SESSION['error_message']; ?>");
        <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>
        
        function openAddServiceModal() {
            let servicesOptions = '';
            availableServices.forEach(service => {
                servicesOptions += `<option value="${service.service_id}">${lang === 'ar' ? service.name_ar : service.name_en}</option>`;
            });
            
            Swal.fire({
                title: lang === 'ar' ? 'إضافة خدمة جديدة' : 'Add New Service',
                html: `
                    <form id="addServiceForm" method="POST" style="text-align: ${lang === 'ar' ? 'right' : 'left'};">
                        <input type="hidden" name="add_service" value="1">
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'الخدمة' : 'Service'} *</label>
                            <select name="service_id" class="form-control" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                                <option value="">${lang === 'ar' ? 'اختر الخدمة' : 'Select Service'}</option>
                                ${servicesOptions}
                            </select>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'السعر' : 'Price'} (${lang === 'ar' ? 'ريال' : 'SAR'}) *</label>
                            <input type="number" name="price" class="form-control" min="1" step="0.01" required 
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'المدة (بالدقائق)' : 'Duration (minutes)'} *</label>
                            <input type="number" name="duration_minutes" class="form-control" min="15" step="15" required 
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'الوصف (عربي)' : 'Description (Arabic)'}</label>
                            <textarea name="description_ar" class="form-control" rows="3" 
                                      style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'الوصف (إنجليزي)' : 'Description (English)'}</label>
                            <textarea name="description_en" class="form-control" rows="3" 
                                      style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;"></textarea>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonColor: '#006C35',
                cancelButtonColor: '#6c757d',
                confirmButtonText: lang === 'ar' ? 'إضافة' : 'Add',
                cancelButtonText: lang === 'ar' ? 'إلغاء' : 'Cancel',
                width: '600px',
                preConfirm: () => {
                    document.getElementById('addServiceForm').submit();
                }
            });
        }
        
        function editService(service) {
            Swal.fire({
                title: lang === 'ar' ? 'تعديل الخدمة' : 'Edit Service',
                html: `
                    <form id="editServiceForm" method="POST" style="text-align: ${lang === 'ar' ? 'right' : 'left'};">
                        <input type="hidden" name="edit_service" value="1">
                        <input type="hidden" name="expert_service_id" value="${service.expert_service_id}">
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'السعر' : 'Price'} (${lang === 'ar' ? 'ريال' : 'SAR'}) *</label>
                            <input type="number" name="price" class="form-control" min="1" step="0.01" value="${service.price}" required 
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'المدة (بالدقائق)' : 'Duration (minutes)'} *</label>
                            <input type="number" name="duration_minutes" class="form-control" min="15" step="15" value="${service.duration_minutes}" required 
                                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'الوصف (عربي)' : 'Description (Arabic)'}</label>
                            <textarea name="description_ar" class="form-control" rows="3" 
                                      style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">${service.description_ar || ''}</textarea>
                        </div>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label style="display: block; margin-bottom: 5px; font-weight: 600;">${lang === 'ar' ? 'الوصف (إنجليزي)' : 'Description (English)'}</label>
                            <textarea name="description_en" class="form-control" rows="3" 
                                      style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">${service.description_en || ''}</textarea>
                        </div>
                    </form>
                `,
                showCancelButton: true,
                confirmButtonColor: '#006C35',
                cancelButtonColor: '#6c757d',
                confirmButtonText: lang === 'ar' ? 'حفظ' : 'Save',
                cancelButtonText: lang === 'ar' ? 'إلغاء' : 'Cancel',
                width: '600px',
                preConfirm: () => {
                    document.getElementById('editServiceForm').submit();
                }
            });
        }
        
        function toggleServiceStatus(id, currentStatus) {
            const newStatus = currentStatus === 'active' ? 'inactive' : 'active';
            const action = newStatus === 'active' ? (lang === 'ar' ? 'تفعيل' : 'activate') : (lang === 'ar' ? 'إيقاف' : 'deactivate');
            
            Swal.fire({
                title: lang === 'ar' ? `${action} الخدمة؟` : `${action} service?`,
                text: lang === 'ar' ? `هل تريد ${action} هذه الخدمة؟` : `Do you want to ${action} this service?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: newStatus === 'active' ? '#28a745' : '#ffc107',
                cancelButtonColor: '#6c757d',
                confirmButtonText: lang === 'ar' ? 'نعم' : 'Yes',
                cancelButtonText: lang === 'ar' ? 'إلغاء' : 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?php echo SITE_URL; ?>/api/expert/toggle-service-status.php',
                        method: 'POST',
                        data: { 
                            expert_service_id: id,
                            status: newStatus
                        },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                toastr.success(lang === 'ar' ? 'تم تحديث حالة الخدمة' : 'Service status updated');
                                setTimeout(() => location.reload(), 1500);
                            } else {
                                toastr.error(response.message || (lang === 'ar' ? 'حدث خطأ' : 'An error occurred'));
                            }
                        },
                        error: function() {
                            toastr.error(lang === 'ar' ? 'خطأ في الاتصال' : 'Connection error');
                        }
                    });
                }
            });
        }
        
        function deleteService(id) {
            Swal.fire({
                title: lang === 'ar' ? 'هل أنت متأكد؟' : 'Are you sure?',
                text: lang === 'ar' ? 'هل تريد حذف هذه الخدمة؟ سيتم حذف جميع الحجوزات المرتبطة بها' : 'Do you want to delete this service? All related bookings will be deleted',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: lang === 'ar' ? 'نعم، حذف' : 'Yes, delete',
                cancelButtonText: lang === 'ar' ? 'إلغاء' : 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: '<?php echo SITE_URL; ?>/api/expert/delete-service.php',
                        method: 'POST',
                        data: { expert_service_id: id },
                        dataType: 'json',
                        success: function(response) {
                            if (response.success) {
                                toastr.success(lang === 'ar' ? 'تم حذف الخدمة بنجاح' : 'Service deleted successfully');
                                setTimeout(() => location.reload(), 1500);
                            } else {
                                toastr.error(response.message || (lang === 'ar' ? 'حدث خطأ' : 'An error occurred'));
                            }
                        },
                        error: function() {
                            toastr.error(lang === 'ar' ? 'خطأ في الاتصال' : 'Connection error');
                        }
                    });
                }
            });
        }
    </script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
</body>
</html>