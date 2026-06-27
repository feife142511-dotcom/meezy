<?php
require_once '../includes/config.php';
require_once '../includes/language.php';

if (!isLoggedIn() || !isExpert()) {
    redirect(SITE_URL . '/login.php');
}

$lang = getCurrentLang();
$user = getCurrentUser();

try {
    $stmt = $pdo->prepare("SELECT e.*, u.full_name FROM experts e INNER JOIN users u ON e.user_id = u.user_id WHERE e.user_id = ?");
    $stmt->execute([$user['user_id']]);
    $expert = $stmt->fetch();
    
    if (!$expert) {
        error_log("Expert not found for user_id: " . $user['user_id']);
        $expert = ['expert_id' => 0, 'hourly_rate' => 0];
    }
    
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name as client_name, s.name_ar, s.name_en
        FROM bookings b
        INNER JOIN users cu ON b.client_id = cu.user_id
        INNER JOIN users u ON cu.user_id = u.user_id
        LEFT JOIN expert_services es ON b.expert_service_id = es.expert_service_id
        LEFT JOIN services s ON es.service_id = s.service_id
        WHERE b.expert_id = ? AND b.status = 'completed' AND b.payment_status = 'paid'
        ORDER BY b.booking_date DESC
    ");
    $stmt->execute([$expert['expert_id']]);
    $earnings = $stmt->fetchAll();
    
    // حساب إجمالي الأرباح مع التحقق من total_price
    $total_earnings = 0;
    foreach ($earnings as $earning) {
        if (!empty($earning['total_price'])) {
            $total_earnings += $earning['total_price'];
        } elseif (!empty($earning['service_price'])) {
            $total_earnings += $earning['service_price'];
        } elseif (!empty($earning['price'])) {
            $total_earnings += $earning['price'];
        }
    }
} catch (PDOException $e) {
    error_log("Earnings fetch error: " . $e->getMessage());
    $earnings = [];
    $total_earnings = 0;
}

$pageTitle = trans('earnings');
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
                <li><a href="<?php echo SITE_URL; ?>/expert/earnings.php" class="active"><i class="fas fa-dollar-sign"></i> <?php echo trans('earnings'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/expert/profile.php"><i class="fas fa-user"></i> <?php echo trans('profile'); ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/index.php"><i class="fas fa-globe"></i> <?php echo $lang === 'ar' ? 'الموقع الرئيسي' : 'Main Site'; ?></a></li>
                <li><a href="<?php echo SITE_URL; ?>/logout.php"><i class="fas fa-sign-out-alt"></i> <?php echo trans('logout'); ?></a></li>
            </ul>
        </aside>

        <main class="main-content">
            <div class="d-flex justify-between align-center mb-4">
                <div>
                    <h1><?php echo trans('earnings'); ?></h1>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'أرباحك من المنصة' : 'Your platform earnings'; ?></p>
                </div>
                <div>
                    <a href="?lang=<?php echo $lang === 'ar' ? 'en' : 'ar'; ?>" class="btn btn-outline btn-sm">
                        <i class="fas fa-language"></i>
                        <?php echo $lang === 'ar' ? 'English' : 'العربية'; ?>
                    </a>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-12 col-md-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-dollar-sign" style="font-size: 2.5rem; color: var(--primary); margin-bottom: 15px;"></i>
                            <h2 style="color: var(--primary); margin-bottom: 10px;"><?php echo formatPrice($total_earnings, $lang); ?></h2>
                            <p class="text-gray"><?php echo $lang === 'ar' ? 'إجمالي الأرباح' : 'Total Earnings'; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-check-circle" style="font-size: 2.5rem; color: var(--success); margin-bottom: 15px;"></i>
                            <h2 style="color: var(--success); margin-bottom: 10px;"><?php echo count($earnings); ?></h2>
                            <p class="text-gray"><?php echo $lang === 'ar' ? 'حجز مكتمل' : 'Completed Bookings'; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-chart-line" style="font-size: 2.5rem; color: var(--secondary); margin-bottom: 15px;"></i>
                            <h2 style="color: var(--secondary); margin-bottom: 10px;">
                                <?php 
                                if (!empty($expert['hourly_rate'])) {
                                    echo formatPrice($expert['hourly_rate'], $lang);
                                } else {
                                    echo formatPrice(0, $lang);
                                }
                                ?>
                            </h2>
                            <p class="text-gray"><?php echo $lang === 'ar' ? 'سعر الساعة' : 'Hourly Rate'; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (empty($earnings)): ?>
            <div class="card">
                <div class="card-body text-center" style="padding: 60px 20px;">
                    <i class="fas fa-wallet" style="font-size: 4rem; color: var(--gray); margin-bottom: 20px;"></i>
                    <h3><?php echo $lang === 'ar' ? 'لا توجد أرباح' : 'No Earnings'; ?></h3>
                    <p class="text-gray"><?php echo $lang === 'ar' ? 'لم تحقق أي أرباح بعد' : 'You haven\'t earned anything yet'; ?></p>
                </div>
            </div>
            <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-list"></i>
                        <?php echo $lang === 'ar' ? 'سجل الأرباح' : 'Earnings History'; ?>
                    </h3>
                </div>
                <div class="card-body" style="padding: 0;">
                    <div class="table-responsive">
                        <table class="earnings-table">
                            <thead>
                                <tr>
                                    <th><?php echo $lang === 'ar' ? 'التاريخ' : 'Date'; ?></th>
                                    <th><?php echo $lang === 'ar' ? 'العميل' : 'Client'; ?></th>
                                    <th><?php echo $lang === 'ar' ? 'الخدمة' : 'Service'; ?></th>
                                    <th><?php echo $lang === 'ar' ? 'المدة' : 'Duration'; ?></th>
                                    <th><?php echo $lang === 'ar' ? 'المبلغ' : 'Amount'; ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($earnings as $earning): ?>
                                <tr>
                                    <td>
                                        <?php 
                                        if (!empty($earning['booking_date'])) {
                                            echo formatDate($earning['booking_date'], $lang);
                                        } elseif (!empty($earning['appointment_date'])) {
                                            echo formatDate($earning['appointment_date'], $lang);
                                        } elseif (!empty($earning['created_at'])) {
                                            echo formatDate($earning['created_at'], $lang);
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($earning['client_name'] ?? ($lang === 'ar' ? 'غير معروف' : 'Unknown')); ?></td>
                                    <td>
                                        <?php 
                                        if (!empty($earning['name_ar']) || !empty($earning['name_en'])) {
                                            echo htmlspecialchars($lang === 'ar' ? ($earning['name_ar'] ?? $earning['name_en']) : ($earning['name_en'] ?? $earning['name_ar']));
                                        } elseif (!empty($earning['service_type'])) {
                                            echo htmlspecialchars($earning['service_type']);
                                        } else {
                                            echo $lang === 'ar' ? 'استشارة' : 'Consultation';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if (!empty($earning['duration'])) {
                                            echo $earning['duration'] . ' ' . ($lang === 'ar' ? 'دقيقة' : 'min');
                                        } elseif (!empty($earning['session_duration'])) {
                                            echo $earning['session_duration'] . ' ' . ($lang === 'ar' ? 'دقيقة' : 'min');
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <strong>
                                            <?php 
                                            $price = 0;
                                            if (!empty($earning['total_price'])) {
                                                $price = $earning['total_price'];
                                            } elseif (!empty($earning['service_price'])) {
                                                $price = $earning['service_price'];
                                            } elseif (!empty($earning['price'])) {
                                                $price = $earning['price'];
                                            }
                                            echo formatPrice($price, $lang);
                                            ?>
                                        </strong>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/responsive.js"></script>
    <style>
        .table-responsive {
            overflow-x: auto;
        }
        
        .earnings-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }
        
        .earnings-table thead {
            background: linear-gradient(135deg, #006C35 0%, #008844 100%);
            color: white;
        }
        
        .earnings-table thead th {
            padding: 18px 20px;
            text-align: <?php echo $lang === 'ar' ? 'right' : 'left'; ?>;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.5px;
            border: none;
        }
        
        .earnings-table tbody td {
            padding: 18px 20px;
            text-align: <?php echo $lang === 'ar' ? 'right' : 'left'; ?>;
            border-bottom: 1px solid #e8e8e8;
            color: #333;
            font-size: 0.95rem;
        }
        
        .earnings-table tbody tr:hover {
            background-color: #f8f9fa;
            transition: background-color 0.2s ease;
        }
        
        .earnings-table tbody tr:last-child td {
            border-bottom: none;
        }
        
        .earnings-table tbody td:last-child {
            font-weight: 600;
            color: #006C35;
            font-size: 1rem;
        }
        
        /* تحسين المظهر على الموبايل */
        @media (max-width: 768px) {
            .earnings-table thead th,
            .earnings-table tbody td {
                padding: 12px 10px;
                font-size: 0.85rem;
            }
        }
    </style>
</body>
</html>