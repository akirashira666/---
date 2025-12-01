<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$error = '';
$booking = [];
$bookings = [];

// Обработка создания бронирования
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $user_id = $_POST['user_id'];
    $pet_id = $_POST['pet_id'];
    $service_id = $_POST['service_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $special_requests = trim($_POST['special_requests'] ?? '');
    
    try {
        // Проверяем доступность дат
        $check_stmt = $pdo->prepare("
            SELECT COUNT(*) FROM bookings 
            WHERE pet_id = ? 
            AND status IN ('pending', 'confirmed')
            AND ((start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?))
        ");
        $check_stmt->execute([$pet_id, $start_date, $end_date, $start_date, $end_date]);
        $conflicting_bookings = $check_stmt->fetchColumn();
        
        if ($conflicting_bookings > 0) {
            $error = "У питомца уже есть бронирования на выбранные даты";
        } else {
            // Получаем цену услуги
            $service_stmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
            $service_stmt->execute([$service_id]);
            $service = $service_stmt->fetch();
            
            // Расчет стоимости
            $days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24);
            $total_price = $days * $service['price'];
            
            $stmt = $pdo->prepare("
            INSERT INTO bookings (user_id, pet_id, service_id, start_date, end_date, total_price, special_requests, status, created_by) 
            VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', ?)
        ");
        $stmt->execute([$user_id, $pet_id, $service_id, $start_date, $end_date, $total_price, $special_requests, $_SESSION['user_id']]);
            
            header('Location: bookings.php?message=Бронирование успешно создано');
            exit;
        }
    } catch(PDOException $e) {
        $error = "Ошибка при создании: " . $e->getMessage();
    }
}

// Обработка массовых действий
if ($_GET['action'] === 'bulk_update_status' && isset($_GET['ids']) && isset($_GET['status'])) {
    $ids = explode(',', $_GET['ids']);
    $status = $_GET['status'];
    
    try {
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id IN ($placeholders)");
        $stmt->execute(array_merge([$status], $ids));
        
        header('Location: bookings.php?message=Статус обновлен для ' . count($ids) . ' бронирований');
        exit;
    } catch(PDOException $e) {
        header('Location: bookings.php?error=Ошибка при массовом обновлении: ' . $e->getMessage());
        exit;
    }
}

// Обработка массового удаления
if ($_GET['action'] === 'bulk_delete' && isset($_GET['ids'])) {
    $ids = explode(',', $_GET['ids']);
    
    try {
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        
        header('Location: bookings.php?message=Удалено ' . count($ids) . ' бронирований');
        exit;
    } catch(PDOException $e) {
        header('Location: bookings.php?error=Ошибка при массовом удалении: ' . $e->getMessage());
        exit;
    }
}

// Обработка отмены бронирования
if ($action === 'cancel' && $id) {
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: bookings.php?message=Бронирование отменено');
        exit;
    } catch(PDOException $e) {
        $error = 'Ошибка при отмене: ' . $e->getMessage();
    }
}

// Обработка удаления бронирования
if ($action === 'delete' && $id) {
    try {
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: bookings.php?message=Бронирование удалено');
        exit;
    } catch(PDOException $e) {
        $error = 'Ошибка при удалении: ' . $e->getMessage();
    }
}

// Обработка восстановления бронирования
if ($action === 'restore' && $id) {
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = 'pending', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: bookings.php?message=Бронирование восстановлено');
        exit;
    } catch(PDOException $e) {
        $error = 'Ошибка при восстановлении: ' . $e->getMessage();
    }
}

// Обработка быстрого изменения статуса
if ($action === 'update_status' && $id && isset($_GET['status'])) {
    $status = $_GET['status'];
    
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $id]);
        
        $status_names = [
            'pending' => 'ожидание',
            'confirmed' => 'подтверждено', 
            'completed' => 'завершено',
            'cancelled' => 'отменено'
        ];
        
        header('Location: bookings.php?message=Статус бронирования изменен на: ' . ($status_names[$status] ?? $status));
        exit;
    } catch(PDOException $e) {
        $error = 'Ошибка при изменении статуса: ' . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update' && $id) {
    $status = $_POST['status'];
    $total_price = $_POST['total_price'] ?? 0;
    $admin_notes = $_POST['admin_notes'] ?? '';
    
    try {
        $stmt = $pdo->prepare("UPDATE bookings SET status = ?, total_price = ?, admin_notes = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $total_price, $admin_notes, $id]);
        
        header('Location: bookings.php?message=Бронирование успешно обновлено');
        exit;
    } catch(PDOException $e) {
        $error = 'Ошибка при обновлении: ' . $e->getMessage();
    }
}

// Получение данных для списка
if ($action === 'list') {
    $status_filter = $_GET['status'] ?? '';
    $search = $_GET['search'] ?? '';
    $date_from = $_GET['date_from'] ?? '';
    $date_to = $_GET['date_to'] ?? '';
    
    $sql = "
        SELECT b.*, u.full_name as user_name, u.email, u.phone, 
               p.name as pet_name, p.type as pet_type, p.breed as pet_breed,
               s.name as service_name, s.price as service_price
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN pets p ON b.pet_id = p.id
        LEFT JOIN services s ON b.service_id = s.id
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($status_filter) {
        $sql .= " AND b.status = ?";
        $params[] = $status_filter;
    }
    
    if ($search) {
        $sql .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR p.name LIKE ? OR s.name LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($date_from) {
        $sql .= " AND b.start_date >= ?";
        $params[] = $date_from;
    }
    
    if ($date_to) {
        $sql .= " AND b.end_date <= ?";
        $params[] = $date_to;
    }
    
    $sql .= " ORDER BY b.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll();
    
    // Получаем пользователей и питомцев для формы создания
    $users = $pdo->query("SELECT id, full_name, email FROM users ORDER BY full_name")->fetchAll();
    $pets = $pdo->query("SELECT id, name, type, user_id FROM pets ORDER BY name")->fetchAll();
    $services = $pdo->query("SELECT id, name, price FROM services WHERE is_active = 1 ORDER BY name")->fetchAll();
} elseif (($action === 'edit' || $action === 'view') && $id) {
    // Получение данных для редактирования/просмотра
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name as user_name, u.email, u.phone, 
               p.name as pet_name, p.type as pet_type, p.breed as pet_breed, p.special_notes as pet_notes,
               s.name as service_name, s.price as service_price, s.description as service_description
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN pets p ON b.pet_id = p.id
        LEFT JOIN services s ON b.service_id = s.id
        WHERE b.id = ?
    ");
    $stmt->execute([$id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        header('Location: bookings.php?error=Бронирование не найдено');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление бронированиями - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .booking-card-admin {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .booking-card-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 4px 8px;
        }
        .action-buttons {
            white-space: nowrap;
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
                                <i class="fas fa-calendar-check me-2"></i>Управление бронированиями
                            </h2>
                            <p class="text-muted mb-0">Создание и управление бронированиями питомцев</p>
                        </div>
                        <a href="bookings.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Новое бронирование
                        </a>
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

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($action === 'list'): ?>
                    
                    <!-- Статистика -->
                    <div class="row mb-4">
                        <?php
                        $status_counts = [
                            'pending' => 0,
                            'confirmed' => 0, 
                            'completed' => 0,
                            'cancelled' => 0
                        ];
                        foreach($bookings as $b) {
                            if(isset($status_counts[$b['status']])) {
                                $status_counts[$b['status']]++;
                            }
                        }
                        ?>
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= count($bookings) ?></h4>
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
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= $status_counts['pending'] ?></h4>
                                            <p class="mb-0">Ожидают</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-clock fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= $status_counts['confirmed'] ?></h4>
                                            <p class="mb-0">Активные</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-check-circle fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-6">
                            <div class="card bg-info text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= number_format(array_sum(array_column($bookings, 'total_price')), 0, ',', ' ') ?> ₽</h4>
                                            <p class="mb-0">Общая стоимость</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-ruble-sign fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Фильтры и поиск -->
                    <div class="card booking-card-admin mb-4">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-filter me-2"></i>Фильтры и поиск
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Статус</label>
                                    <select name="status" class="form-select">
                                        <option value="">Все статусы</option>
                                        <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Ожидание</option>
                                        <option value="confirmed" <?= $status_filter === 'confirmed' ? 'selected' : '' ?>>Подтверждено</option>
                                        <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Завершено</option>
                                        <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>Отменено</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Дата с</label>
                                    <input type="date" name="date_from" class="form-control" value="<?= htmlspecialchars($date_from) ?>">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Дата по</label>
                                    <input type="date" name="date_to" class="form-control" value="<?= htmlspecialchars($date_to) ?>">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Поиск</label>
                                    <input type="text" name="search" class="form-control" placeholder="Клиент, питомец или услуга..." value="<?= htmlspecialchars($search) ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100 me-2">
                                        <i class="fas fa-search me-1"></i>Применить
                                    </button>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <a href="bookings.php" class="btn btn-secondary w-100">
                                        <i class="fas fa-refresh me-1"></i>Сбросить
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Массовые действия -->
                    <div class="card booking-card-admin mb-3">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-4">
                                    <select class="form-select" id="bulkAction">
                                        <option value="">Массовые действия...</option>
                                        <option value="confirm">Подтвердить выбранные</option>
                                        <option value="complete">Завершить выбранные</option>
                                        <option value="cancel">Отменить выбранные</option>
                                        <option value="delete">Удалить выбранные</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-primary w-100" onclick="processBulkAction()">
                                        <i class="fas fa-play me-1"></i>Применить
                                    </button>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="selectAll">
                                        <label class="form-check-label" for="selectAll">
                                            Выбрать все (<span id="selectedCount">0</span> выбрано)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Таблица бронирований -->
                    <div class="card booking-card-admin">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>Список бронирований
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="50">
                                                <input type="checkbox" id="selectAllHeader">
                                            </th>
                                            <th width="80">ID</th>
                                            <th>Клиент</th>
                                            <th>Питомец</th>
                                            <th>Услуга</th>
                                            <th>Даты</th>
                                            <th>Дней</th>
                                            <th>Стоимость</th>
                                            <th>Статус</th>
                                            <th width="150">Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($bookings)): ?>
                                            <tr>
                                                <td colspan="10" class="text-center py-5">
                                                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                                    <h5>Бронирования не найдены</h5>
                                                    <p class="text-muted">Попробуйте изменить параметры поиска</p>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach($bookings as $booking): 
                                                $start_date = new DateTime($booking['start_date']);
                                                $end_date = new DateTime($booking['end_date']);
                                                $days = $end_date->diff($start_date)->days;
                                                
                                                // Расчет стоимости
                                                if ($booking['total_price'] && $booking['total_price'] > 0) {
                                                    $display_price = $booking['total_price'];
                                                } else {
                                                    $display_price = $days * $booking['service_price'];
                                                }
                                            ?>
                                            <tr>
                                                <td>
                                                    <input type="checkbox" class="booking-checkbox" name="ids[]" value="<?= $booking['id'] ?>">
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary">#<?= $booking['id'] ?></span>
                                                </td>
                                                <td>
                                                    <div class="fw-bold"><?= htmlspecialchars($booking['user_name'] ?? 'Не указано') ?></div>
                                                    <small class="text-muted"><?= htmlspecialchars($booking['email'] ?? '') ?></small>
                                                    <?php if ($booking['phone']): ?>
                                                        <br><small class="text-muted"><?= htmlspecialchars($booking['phone']) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="fw-bold"><?= htmlspecialchars($booking['pet_name'] ?? 'Не указан') ?></div>
                                                    <small class="text-muted">
                                                        <?= $booking['pet_type'] ?? '?' ?> • <?= $booking['pet_breed'] ?? '?' ?>
                                                    </small>
                                                </td>
                                                <td>
                                                    <div class="fw-bold"><?= htmlspecialchars($booking['service_name'] ?? 'Не указана') ?></div>
                                                    <small class="text-muted"><?= number_format($booking['service_price'], 0, ',', ' ') ?> ₽/сут</small>
                                                </td>
                                                <td>
                                                    <div class="fw-bold"><?= date('d.m.Y', strtotime($booking['start_date'])) ?></div>
                                                    <div class="text-muted small">до <?= date('d.m.Y', strtotime($booking['end_date'])) ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-info"><?= $days ?> дн.</span>
                                                </td>
                                                <td>
                                                    <?php if ($display_price > 0): ?>
                                                        <span class="fw-bold text-primary"><?= number_format($display_price, 0, ',', ' ') ?> ₽</span>
                                                    <?php else: ?>
                                                        <span class="text-muted">Расчет</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $status_badge = [
                                                        'pending' => ['class' => 'bg-warning', 'text' => 'Ожидание', 'icon' => 'clock'],
                                                        'confirmed' => ['class' => 'bg-success', 'text' => 'Подтверждено', 'icon' => 'check-circle'],
                                                        'completed' => ['class' => 'bg-info', 'text' => 'Завершено', 'icon' => 'flag'],
                                                        'cancelled' => ['class' => 'bg-secondary', 'text' => 'Отменено', 'icon' => 'times']
                                                    ];
                                                    $current_status = $booking['status'];
                                                    ?>
                                                    <span class="badge <?= $status_badge[$current_status]['class'] ?? 'bg-secondary' ?> status-badge">
                                                        <i class="fas fa-<?= $status_badge[$current_status]['icon'] ?? 'question' ?> me-1"></i>
                                                        <?= $status_badge[$current_status]['text'] ?? $current_status ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="bookings.php?action=view&id=<?= $booking['id'] ?>" class="btn btn-outline-info" title="Просмотр">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="bookings.php?action=edit&id=<?= $booking['id'] ?>" class="btn btn-outline-primary" title="Редактировать">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="bookings.php?action=delete&id=<?= $booking['id'] ?>" class="btn btn-outline-danger" 
                                                           onclick="return confirm('Удалить бронирование #<?= $booking['id'] ?>?')" title="Удалить">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($action === 'create'): 
    // Получаем только обычных пользователей (не админов)
    $users = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'user' ORDER BY full_name")->fetchAll();
    $services = $pdo->query("SELECT id, name, price FROM services WHERE is_active = 1 ORDER BY name")->fetchAll();
    
    // Получаем всех питомцев с информацией о владельцах
    $all_pets = $pdo->query("
        SELECT p.*, u.full_name as owner_name 
        FROM pets p 
        LEFT JOIN users u ON p.user_id = u.id 
        ORDER BY u.full_name, p.name
    ")->fetchAll();
?>
                    
<!-- Создание бронирования -->
<div class="card booking-card-admin">
    <div class="card-header bg-primary text-white">
        <h5 class="card-title mb-0">
            <i class="fas fa-plus-circle me-2"></i>Создание нового бронирования
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" id="bookingForm">
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Клиент *</label>
                    <select class="form-select" name="user_id" id="user_id" required onchange="filterPets()">
                        <option value="">Выберите клиента</option>
                        <?php foreach($users as $user): ?>
                            <option value="<?= $user['id'] ?>">
                                <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['email']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Питомец *</label>
                    <select class="form-select" name="pet_id" id="pet_id" required>
                        <option value="">Сначала выберите клиента</option>
                        <?php foreach($all_pets as $pet): ?>
                            <option value="<?= $pet['id'] ?>" data-user="<?= $pet['user_id'] ?>" style="display: none;">
                                <?= htmlspecialchars($pet['name']) ?> (<?= $pet['type'] ?> - <?= $pet['breed'] ?>) - <?= htmlspecialchars($pet['owner_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Услуга *</label>
                    <select class="form-select" name="service_id" id="service_id" required onchange="calculatePrice()">
                        <option value="">Выберите услугу</option>
                        <?php foreach($services as $service): ?>
                            <option value="<?= $service['id'] ?>" data-price="<?= $service['price'] ?>">
                                <?= htmlspecialchars($service['name']) ?> - <?= number_format($service['price'], 0, ',', ' ') ?> ₽/сут
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Стоимость</label>
                    <div class="form-control bg-light" id="price_calculation" style="min-height: 38px; display: flex; align-items: center;">
                        <span class="text-muted">Выберите услугу и даты для расчета</span>
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Дата заезда *</label>
                    <input type="date" class="form-control" name="start_date" id="start_date" required 
                           min="<?= date('Y-m-d') ?>" onchange="updateEndDate()">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Дата выезда *</label>
                    <input type="date" class="form-control" name="end_date" id="end_date" required 
                           onchange="calculatePrice()">
                </div>

                <div class="col-12">
                    <label class="form-label">Особые пожелания</label>
                    <textarea class="form-control" name="special_requests" rows="3" 
                              placeholder="Особые требования к уходу, питанию, медицинские указания и т.д."></textarea>
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fas fa-save me-1"></i>Создать бронирование
                    </button>
                    <a href="bookings.php" class="btn btn-secondary">Отмена</a>
                </div>
            </div>
        </form>
    </div>
</div>
                    <?php elseif ($action === 'view' && isset($booking)): 
    // ДОБАВЛЯЕМ ЭТИ СТРОЧКИ ДЛЯ РАСЧЕТА ДНЕЙ
    $start_date = new DateTime($booking['start_date']);
    $end_date = new DateTime($booking['end_date']);
    $days = $end_date->diff($start_date)->days;
?>
                    
<!-- Просмотр бронирования -->
<div class="row">
    <div class="col-lg-6">
        <div class="card booking-card-admin">
            <div class="card-header bg-info text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle me-2"></i>Информация о бронировании
                </h5>
            </div>
            <div class="card-body">
                <table class="table table-bordered">
                                        <tr>
                                            <th width="40%">ID:</th>
                                            <td>#<?= $booking['id'] ?></td>
                                        </tr>
                                        <tr>
                                            <th>Клиент:</th>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($booking['user_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($booking['email']) ?></small>
                                                <?php if ($booking['phone']): ?>
                                                    <br><small class="text-muted"><?= htmlspecialchars($booking['phone']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Питомец:</th>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($booking['pet_name']) ?></div>
                                                <small class="text-muted"><?= $booking['pet_type'] ?> • <?= $booking['pet_breed'] ?></small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Услуга:</th>
                                            <td><?= htmlspecialchars($booking['service_name']) ?></td>
                                        </tr>
                                        <tr>
                                            <th>Даты:</th>
                                            <td>
                                                <?= date('d.m.Y', strtotime($booking['start_date'])) ?> - 
                                                <?= date('d.m.Y', strtotime($booking['end_date'])) ?>
                                                <br><small class="text-muted">(<?= $end_date->diff($start_date)->days ?> дней)</small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Стоимость:</th>
                                            <td class="fw-bold text-primary"><?= number_format($booking['total_price'], 0, ',', ' ') ?> ₽</td>
                                        </tr>
                                        <tr>
                                            <th>Статус:</th>
                                            <td>
                                                <?php
                                                $status_badge = [
                                                    'pending' => ['class' => 'bg-warning', 'text' => 'Ожидание'],
                                                    'confirmed' => ['class' => 'bg-success', 'text' => 'Подтверждено'],
                                                    'completed' => ['class' => 'bg-info', 'text' => 'Завершено'],
                                                    'cancelled' => ['class' => 'bg-secondary', 'text' => 'Отменено']
                                                ];
                                                ?>
                                                <span class="badge <?= $status_badge[$booking['status']]['class'] ?>">
                                                    <?= $status_badge[$booking['status']]['text'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php if ($booking['special_requests']): ?>
                                        <tr>
                                            <th>Особые пожелания:</th>
                                            <td><?= nl2br(htmlspecialchars($booking['special_requests'])) ?></td>
                                        </tr>
                                        <?php endif; ?>
                                    </table>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="bookings.php?action=edit&id=<?= $booking['id'] ?>" class="btn btn-warning">
                                            <i class="fas fa-edit me-1"></i>Редактировать
                                        </a>
                                        <a href="bookings.php?action=delete&id=<?= $booking['id'] ?>" class="btn btn-outline-danger" 
                                           onclick="return confirm('Удалить бронирование #<?= $booking['id'] ?>?')">
                                            <i class="fas fa-trash me-1"></i>Удалить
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
<?php elseif ($action === 'edit' && isset($booking)): 
    $start_date = new DateTime($booking['start_date']);
    $end_date = new DateTime($booking['end_date']);
    $days = $end_date->diff($start_date)->days;
    $calculated_price = $days * $booking['service_price'];
?>

<!-- Редактирование бронирования -->
<div class="card booking-card-admin">
    <div class="card-header bg-warning text-dark">
        <h5 class="card-title mb-0">
            <i class="fas fa-edit me-2"></i>Редактирование бронирования #<?= $booking['id'] ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" action="bookings.php?action=update&id=<?= $booking['id'] ?>">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Информация о клиенте</h6>
                        </div>
                        <div class="card-body">
                            <p><strong>Имя:</strong> <?= htmlspecialchars($booking['user_name']) ?></p>
                            <p><strong>Email:</strong> <?= htmlspecialchars($booking['email']) ?></p>
                            <p><strong>Телефон:</strong> <?= htmlspecialchars($booking['phone'] ?? 'Не указан') ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Информация о питомце</h6>
                        </div>
                        <div class="card-body">
                            <p><strong>Кличка:</strong> <?= htmlspecialchars($booking['pet_name']) ?></p>
                            <p><strong>Вид:</strong> <?= $booking['pet_type'] ?></p>
                            <p><strong>Порода:</strong> <?= $booking['pet_breed'] ?></p>
                            <?php if ($booking['pet_notes']): ?>
                                <p><strong>Особенности:</strong> <?= htmlspecialchars($booking['pet_notes']) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Информация о бронировании</h6>
                        </div>
                        <div class="card-body">
                            <p><strong>Услуга:</strong> <?= htmlspecialchars($booking['service_name']) ?></p>
                            <?php if ($booking['service_description']): ?>
                                <p><strong>Описание:</strong> <?= htmlspecialchars($booking['service_description']) ?></p>
                            <?php endif; ?>
                            <p><strong>Даты:</strong> <?= date('d.m.Y', strtotime($booking['start_date'])) ?> - <?= date('d.m.Y', strtotime($booking['end_date'])) ?></p>
                            <p><strong>Дней:</strong> <?= $days ?></p>
                            <p><strong>Цена за сутки:</strong> <?= number_format($booking['service_price'], 0, ',', ' ') ?> ₽</p>
                            <p><strong>Расчетная стоимость:</strong> <?= number_format($calculated_price, 0, ',', ' ') ?> ₽</p>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Управление бронированием</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Статус бронирования *</label>
                                <select name="status" class="form-select" required>
                                    <option value="pending" <?= $booking['status'] === 'pending' ? 'selected' : '' ?>>Ожидание</option>
                                    <option value="confirmed" <?= $booking['status'] === 'confirmed' ? 'selected' : '' ?>>Подтверждено</option>
                                    <option value="completed" <?= $booking['status'] === 'completed' ? 'selected' : '' ?>>Завершено</option>
                                    <option value="cancelled" <?= $booking['status'] === 'cancelled' ? 'selected' : '' ?>>Отменено</option>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Итоговая стоимость (₽) *</label>
                                <input type="number" class="form-control" name="total_price" 
                                       value="<?= $booking['total_price'] ? $booking['total_price'] : $calculated_price ?>" 
                                       step="0.01" min="0" required>
                                <div class="form-text">Можно изменить расчетную стоимость</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-12">
                    <div class="card">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Дополнительная информация</h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label class="form-label fw-bold">Особые пожелания клиента</label>
                                <textarea class="form-control" rows="3" readonly><?= htmlspecialchars($booking['special_requests'] ?? '') ?></textarea>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label fw-bold">Примечания администратора</label>
                                <textarea class="form-control" name="admin_notes" rows="3" placeholder="Внутренние заметки..."><?= htmlspecialchars($booking['admin_notes'] ?? '') ?></textarea>
                                <div class="form-text">Эти заметки видны только администраторам</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-12">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i>Сохранить изменения
                        </button>
                        <a href="bookings.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i>Назад к списку
                        </a>
                        <a href="bookings.php?action=view&id=<?= $booking['id'] ?>" class="btn btn-info">
                            <i class="fas fa-eye me-1"></i>Просмотр
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<?php endif; ?>


    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
    // Обновление счетчика выбранных элементов
    function updateSelectedCount() {
        const selected = document.querySelectorAll('.booking-checkbox:checked').length;
        document.getElementById('selectedCount').textContent = selected;
    }

    // Выделить все
    document.getElementById('selectAllHeader').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.booking-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateSelectedCount();
    });

    document.getElementById('selectAll').addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.booking-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
        updateSelectedCount();
    });

    // Обновление счетчика при клике на чекбоксы
    document.querySelectorAll('.booking-checkbox').forEach(checkbox => {
        checkbox.addEventListener('change', updateSelectedCount);
    });

    // Массовые действия
    function processBulkAction() {
        const action = document.getElementById('bulkAction').value;
        const selectedIds = [];
        
        document.querySelectorAll('.booking-checkbox:checked').forEach(checkbox => {
            selectedIds.push(checkbox.value);
        });
        
        if (selectedIds.length === 0) {
            alert('Выберите бронирования для действия');
            return;
        }
        
        if (!action) {
            alert('Выберите действие');
            return;
        }
        
        const actions = {
            'confirm': {url: 'bulk_update_status', status: 'confirmed', text: 'подтвердить'},
            'complete': {url: 'bulk_update_status', status: 'completed', text: 'завершить'},
            'cancel': {url: 'bulk_update_status', status: 'cancelled', text: 'отменить'},
            'delete': {url: 'bulk_delete', text: 'удалить'}
        };
        
        const confirmText = `Вы уверены, что хотите ${actions[action].text} выбранные бронирования (${selectedIds.length} шт.)?`;
        
        if (confirm(confirmText)) {
            if (actions[action].url === 'bulk_update_status') {
                window.location.href = `bookings.php?action=bulk_update_status&ids=${selectedIds.join(',')}&status=${actions[action].status}`;
            } else {
                window.location.href = `bookings.php?action=bulk_delete&ids=${selectedIds.join(',')}`;
            }
        }
    }

    // Фильтрация питомцев по выбранному клиенту
function filterPets() {
    const userId = document.getElementById('user_id').value;
    const petSelect = document.getElementById('pet_id');
    const petOptions = petSelect.querySelectorAll('option');
    
    if (userId) {
        petOptions.forEach(option => {
            if (option.value === '') {
                option.textContent = 'Выберите питомца';
                option.style.display = 'block';
            } else if (option.dataset.user === userId) {
                option.style.display = 'block';
            } else {
                option.style.display = 'none';
            }
        });
        petSelect.disabled = false;
    } else {
        petOptions.forEach(option => {
            if (option.value === '') {
                option.textContent = 'Сначала выберите клиента';
                option.style.display = 'block';
            } else {
                option.style.display = 'none';
            }
        });
        petSelect.disabled = true;
    }
    // Сбрасываем выбор питомца
    petSelect.value = '';
}

// Обновление даты выезда
function updateEndDate() {
    const startDate = document.getElementById('start_date').value;
    const endDateInput = document.getElementById('end_date');
    
    if (startDate) {
        // Устанавливаем минимальную дату выезда
        endDateInput.min = startDate;
        
        // Если дата выезда не выбрана или раньше даты заезда, устанавливаем на 1 день вперед
        if (!endDateInput.value || endDateInput.value <= startDate) {
            const nextDay = new Date(startDate);
            nextDay.setDate(nextDay.getDate() + 1);
            endDateInput.value = nextDay.toISOString().split('T')[0];
        }
    }
    
    calculatePrice();
}

// Расчет стоимости
function calculatePrice() {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    const serviceSelect = document.getElementById('service_id');
    const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
    const priceDisplay = document.getElementById('price_calculation');
    
    if (startDate && endDate && selectedOption.value) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
        const pricePerDay = parseFloat(selectedOption.dataset.price);
        
        if (days > 0) {
            const totalPrice = days * pricePerDay;
            priceDisplay.innerHTML = `
                <strong class="text-success fs-5">${totalPrice.toLocaleString('ru-RU')} ₽</strong>
                <span class="ms-2 text-muted">за ${days} дней</span>
            `;
        } else {
            priceDisplay.innerHTML = '<span class="text-danger">Дата выезда должна быть позже даты заезда</span>';
        }
    } else {
        priceDisplay.innerHTML = '<span class="text-muted">Выберите услугу и даты для расчета</span>';
    }
}

// Инициализация
document.addEventListener('DOMContentLoaded', function() {
    filterPets(); // Инициализируем фильтр питомцев
});

// Вспомогательные функции
function getDaysText(days) {
    if (days === 1) return 'день';
    if (days >= 2 && days <= 4) return 'дня';
    return 'дней';
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('ru-RU');
}

// Слушатели событий для расчета цены
document.getElementById('start_date').addEventListener('change', function() {
    const endDateInput = document.getElementById('end_date');
    if (this.value) {
        endDateInput.disabled = false;
        endDateInput.min = this.value;
        // Устанавливаем дату выезда на 1 день позже по умолчанию
        const nextDay = new Date(this.value);
        nextDay.setDate(nextDay.getDate() + 1);
        endDateInput.value = nextDay.toISOString().split('T')[0];
    } else {
        endDateInput.disabled = true;
    }
    calculatePrice();
});

document.getElementById('end_date').addEventListener('change', calculatePrice);
document.getElementById('service_id').addEventListener('change', calculatePrice);

// Валидация формы перед отправкой
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    const startDate = document.getElementById('start_date').value;
    const endDate = document.getElementById('end_date').value;
    
    if (startDate && endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
        
        if (days <= 0) {
            e.preventDefault();
            alert('Дата выезда должна быть позже даты заезда');
            return false;
        }
    }
});


    // Установка минимальной даты для выезда
    document.getElementById('start_date').addEventListener('change', function() {
        document.getElementById('end_date').min = this.value;
    });

    // Инициализация счетчика при загрузке
    document.addEventListener('DOMContentLoaded', updateSelectedCount);
    </script>
</body>
</html>