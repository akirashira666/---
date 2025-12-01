<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$stats = getAdminStats($pdo);

// Получаем последние бронирования
$recent_bookings = $pdo->query("
    SELECT b.*, u.full_name as user_name, u.email, p.name as pet_name, s.name as service_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN pets p ON b.pet_id = p.id
    LEFT JOIN services s ON b.service_id = s.id
    ORDER BY b.created_at DESC
    LIMIT 10
")->fetchAll();

// Получаем бронирования на сегодня
$today = date('Y-m-d');
$today_bookings = $pdo->prepare("
    SELECT b.*, u.full_name, p.name as pet_name, s.name as service_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN pets p ON b.pet_id = p.id
    LEFT JOIN services s ON b.service_id = s.id
    WHERE b.start_date <= ? AND b.end_date >= ? AND b.status = 'confirmed'
    ORDER BY b.start_date
");
$today_bookings->execute([$today, $today]);
$today_bookings = $today_bookings->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Дашборд - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .stat-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
            color: white;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .dashboard-card {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .dashboard-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'sidebar.php'; ?>
            
            <!-- Main Content -->
            <div class="col-lg-10">
                <div class="p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <div>
                            <h2 class="h3 mb-0">
                                <i class="fas fa-tachometer-alt me-2"></i>Дашборд администратора
                            </h2>
                            <p class="text-muted mb-0">Обзор статистики и активности системы</p>
                        </div>
                        <div class="text-muted">
                            <i class="fas fa-calendar me-1"></i>Сегодня: <?= date('d.m.Y') ?>
                        </div>
                    </div>

                    <?php if (isset($_GET['message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($_GET['message']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($_GET['error']) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Статистика -->
                    <div class="row g-4 mb-5">
                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card stats-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= $stats['total_bookings'] ?></h4>
                                            <p class="mb-0">Всего бронирований</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-calendar-check fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card bg-warning text-dark">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= $stats['pending_bookings'] ?></h4>
                                            <p class="mb-0">Ожидают подтверждения</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-clock fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= number_format($stats['monthly_revenue'], 0, ',', ' ') ?> ₽</h4>
                                            <p class="mb-0">Доход за месяц</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-ruble-sign fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-xl-3 col-md-6">
                            <div class="card stat-card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= $stats['total_users'] ?></h4>
                                            <p class="mb-0">Пользователей</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-users fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row g-4">
                        <!-- Бронирования на сегодня -->
                        <div class="col-lg-6">
                            <div class="card dashboard-card">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-calendar-day me-2"></i>Бронирования на сегодня
                                        <span class="badge bg-light text-primary ms-2"><?= count($today_bookings) ?></span>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($today_bookings): ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover table-sm">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Питомец</th>
                                                        <th>Клиент</th>
                                                        <th>Услуга</th>
                                                        <th>Статус</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($today_bookings as $booking): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="fw-bold"><?= htmlspecialchars($booking['pet_name']) ?></div>
                                                        </td>
                                                        <td><?= htmlspecialchars($booking['full_name']) ?></td>
                                                        <td><?= htmlspecialchars($booking['service_name']) ?></td>
                                                        <td>
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check me-1"></i>Активно
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                            <p class="text-muted mb-0">На сегодня бронирований нет</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Последние бронирования -->
                        <div class="col-lg-6">
                            <div class="card dashboard-card">
                                <div class="card-header bg-info text-white">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-history me-2"></i>Последние бронирования
                                        <span class="badge bg-light text-info ms-2"><?= count($recent_bookings) ?></span>
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if ($recent_bookings): ?>
                                        <div class="table-responsive">
                                            <table class="table table-hover table-sm">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Клиент</th>
                                                        <th>Питомец</th>
                                                        <th>Даты</th>
                                                        <th>Статус</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($recent_bookings as $booking): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="fw-bold"><?= htmlspecialchars($booking['user_name']) ?></div>
                                                            <small class="text-muted"><?= htmlspecialchars($booking['email']) ?></small>
                                                        </td>
                                                        <td><?= htmlspecialchars($booking['pet_name']) ?></td>
                                                        <td>
                                                            <small><?= date('d.m.Y', strtotime($booking['start_date'])) ?></small>
                                                        </td>
                                                        <td>
                                                            <span class="badge bg-<?= 
                                                                $booking['status'] === 'confirmed' ? 'success' : 
                                                                ($booking['status'] === 'pending' ? 'warning' : 
                                                                ($booking['status'] === 'completed' ? 'info' : 'secondary')) 
                                                            ?>">
                                                                <?= $booking['status'] === 'confirmed' ? 'Подтверждено' : 
                                                                   ($booking['status'] === 'pending' ? 'Ожидание' : 
                                                                   ($booking['status'] === 'completed' ? 'Завершено' : 'Отменено')) ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <div class="text-center mt-3">
                                            <a href="bookings.php" class="btn btn-outline-info btn-sm">
                                                <i class="fas fa-external-link-alt me-1"></i>Все бронирования
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                            <p class="text-muted mb-0">Бронирований пока нет</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Быстрый доступ -->
                    <div class="row mt-5">
                        <div class="col-12">
                            <div class="card dashboard-card">
                                <div class="card-header bg-light">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-rocket me-2"></i>Быстрый доступ
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-md-3">
                                            <a href="bookings.php?action=create" class="btn btn-outline-primary w-100 h-100 py-3">
                                                <i class="fas fa-plus-circle fa-2x mb-2"></i>
                                                <div>Новое бронирование</div>
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <a href="users.php?action=create" class="btn btn-outline-success w-100 h-100 py-3">
                                                <i class="fas fa-user-plus fa-2x mb-2"></i>
                                                <div>Добавить пользователя</div>
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <a href="services.php?action=create" class="btn btn-outline-info w-100 h-100 py-3">
                                                <i class="fas fa-concierge-bell fa-2x mb-2"></i>
                                                <div>Создать услугу</div>
                                            </a>
                                        </div>
                                        <div class="col-md-3">
                                            <a href="bookings.php?status=pending" class="btn btn-outline-warning w-100 h-100 py-3">
                                                <i class="fas fa-clock fa-2x mb-2"></i>
                                                <div>Ожидают подтверждения</div>
                                                <small class="badge bg-warning text-dark"><?= $stats['pending_bookings'] ?></small>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/bootstrap.bundle.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>