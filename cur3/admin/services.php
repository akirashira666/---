<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Иконки для выбора
$icons = [
    'home' => 'Дом', 'paw' => 'Лапа', 'crown' => 'Корона', 'star' => 'Звезда',
    'bed' => 'Кровать', 'shield-alt' => 'Защита', 'heart' => 'Сердце',
    'spa' => 'Спа', 'utensils' => 'Еда', 'walking' => 'Прогулка',
    'tv' => 'ТВ', 'wifi' => 'WiFi', 'sun' => 'Солнце'
];

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = $_POST['price'];
        $duration = $_POST['duration'];
        $icon = $_POST['icon'] ?? 'paw';
        $is_popular = isset($_POST['is_popular']) ? 1 : 0;
        $features = trim($_POST['features']);
        $max_pets = $_POST['max_pets'] ?? 1;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Обработка загрузки изображения
        $image = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/services/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $file_name = uniqid() . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                    $image = 'uploads/services/' . $file_name;
                }
            }
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO services (name, description, price, duration, icon, is_popular, features, image, max_pets, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $duration, $icon, $is_popular, $features, $image, $max_pets, $is_active]);
            
            header('Location: services.php?message=Услуга создана');
            exit;
        } catch(PDOException $e) {
            $error = "Ошибка при создании: " . $e->getMessage();
        }
    } elseif ($action === 'edit' && $id) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = $_POST['price'];
        $duration = $_POST['duration'];
        $icon = $_POST['icon'] ?? 'paw';
        $is_popular = isset($_POST['is_popular']) ? 1 : 0;
        $features = trim($_POST['features']);
        $max_pets = $_POST['max_pets'] ?? 1;
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        
        // Получаем текущие данные для изображения
        $current_stmt = $pdo->prepare("SELECT image FROM services WHERE id = ?");
        $current_stmt->execute([$id]);
        $current = $current_stmt->fetch();
        $image = $current['image'];
        
        // Обработка загрузки нового изображения
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/services/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'webp'];
            
            if (in_array($file_ext, $allowed_ext)) {
                $file_name = uniqid() . '_' . time() . '.' . $file_ext;
                $file_path = $upload_dir . $file_name;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                    // Удаляем старое изображение если есть
                    if ($image && file_exists('../' . $image)) {
                        unlink('../' . $image);
                    }
                    $image = 'uploads/services/' . $file_name;
                }
            }
        }
        
        // Удаление изображения если отмечено
        if (isset($_POST['delete_image']) && $image) {
            if (file_exists('../' . $image)) {
                unlink('../' . $image);
            }
            $image = null;
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE services SET name = ?, description = ?, price = ?, duration = ?, icon = ?, is_popular = ?, features = ?, image = ?, max_pets = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price, $duration, $icon, $is_popular, $features, $image, $max_pets, $is_active, $id]);
            
            header('Location: services.php?message=Услуга обновлена');
            exit;
        } catch(PDOException $e) {
            $error = "Ошибка при обновлении: " . $e->getMessage();
        }
    }
}

// Обработка удаления
if ($action === 'delete' && $id) {
    try {
        // Проверяем есть ли активные бронирования
        $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE service_id = ? AND status IN ('pending', 'confirmed')");
        $check_stmt->execute([$id]);
        $active_bookings = $check_stmt->fetchColumn();
        
        if ($active_bookings > 0) {
            header('Location: services.php?error=Нельзя удалить услугу с активными бронированиями');
            exit;
        }
        
        // Получаем данные для удаления изображения
        $stmt = $pdo->prepare("SELECT image FROM services WHERE id = ?");
        $stmt->execute([$id]);
        $service = $stmt->fetch();
        
        // Удаляем изображение если есть
        if ($service['image'] && file_exists('../' . $service['image'])) {
            unlink('../' . $service['image']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
        $stmt->execute([$id]);
        
        header('Location: services.php?message=Услуга удалена');
        exit;
    } catch(PDOException $e) {
        header('Location: services.php?error=Ошибка при удалении: ' . $e->getMessage());
        exit;
    }
}

// Получение данных
if ($action === 'list') {
    $stmt = $pdo->query("SELECT s.*, COUNT(b.id) as booking_count FROM services s LEFT JOIN bookings b ON s.id = b.service_id GROUP BY s.id ORDER BY s.is_popular DESC, s.id");
    $services = $stmt->fetchAll();
} elseif (($action === 'edit' || $action === 'view') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$id]);
    $service = $stmt->fetch();
    
    if (!$service) {
        header('Location: services.php?error=Услуга не найдена');
        exit;
    }
    
    // Получаем бронирования для этой услуги
    $bookings_stmt = $pdo->prepare("
        SELECT b.*, u.full_name, p.name as pet_name 
        FROM bookings b 
        LEFT JOIN users u ON b.user_id = u.id 
        LEFT JOIN pets p ON b.pet_id = p.id 
        WHERE b.service_id = ? 
        ORDER BY b.created_at DESC
    ");
    $bookings_stmt->execute([$id]);
    $bookings = $bookings_stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление услугами - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .service-card-admin {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .service-card-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .icon-preview {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #007bff, #0056b3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            margin: 0 auto;
        }
        .feature-badge {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
        }
        .image-preview {
            max-width: 200px;
            max-height: 150px;
            border-radius: 10px;
            object-fit: cover;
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
                                <i class="fas fa-concierge-bell me-2"></i>Управление услугами
                            </h2>
                            <p class="text-muted mb-0">Создание и редактирование услуг для питомцев</p>
                        </div>
                        <a href="services.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Добавить услугу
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

                    <?php if ($action === 'list'): ?>
                    
                    <!-- Статистика -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= count($services) ?></h4>
                                            <p class="mb-0">Всего услуг</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-concierge-bell fa-2x opacity-50"></i>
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
                                            <h4 class="mb-0"><?= array_sum(array_column($services, 'is_popular')) ?></h4>
                                            <p class="mb-0">Популярные</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-star fa-2x opacity-50"></i>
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
                                            <h4 class="mb-0"><?= array_sum(array_column($services, 'is_active')) ?></h4>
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
                                            <h4 class="mb-0"><?= array_sum(array_column($services, 'booking_count')) ?></h4>
                                            <p class="mb-0">Всего броней</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-calendar-check fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Таблица услуг -->
                    <div class="card service-card-admin">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>Список услуг
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="80">ID</th>
                                            <th width="80">Иконка</th>
                                            <th>Услуга</th>
                                            <th>Описание</th>
                                            <th>Стоимость</th>
                                            <th>Бронирований</th>
                                            <th>Статус</th>
                                            <th width="150">Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($services as $service): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-secondary">#<?= $service['id'] ?></span>
                                            </td>
                                            <td>
                                                <div class="icon-preview-sm">
                                                    <i class="fas fa-<?= $service['icon'] ?? 'paw' ?>"></i>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($service['name']) ?></div>
                                                <?php if($service['is_popular']): ?>
                                                    <span class="badge feature-badge mt-1">
                                                        <i class="fas fa-star me-1"></i>Популярно
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="text-muted small"><?= htmlspecialchars($service['description']) ?></div>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-primary"><?= number_format($service['price'], 0, ',', ' ') ?> ₽</span>
                                                <div class="text-muted small">/ <?= $service['duration'] ?> суток</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= $service['booking_count'] ?></span>
                                            </td>
                                            <td>
                                                <?php if($service['is_active']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check me-1"></i>Активна
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">
                                                        <i class="fas fa-pause me-1"></i>Неактивна
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="services.php?action=view&id=<?= $service['id'] ?>" class="btn btn-outline-info" title="Просмотр">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="services.php?action=edit&id=<?= $service['id'] ?>" class="btn btn-outline-primary" title="Редактировать">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="services.php?action=delete&id=<?= $service['id'] ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Удалить услугу <?= htmlspecialchars($service['name']) ?>?')" title="Удалить">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($action === 'create'): ?>
                    
                    <!-- Создание услуги -->
                    <div class="card service-card-admin">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-plus-circle me-2"></i>Создание новой услуги
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row g-4">
                                    <div class="col-12">
                                        <label class="form-label">Название услуги *</label>
                                        <input type="text" class="form-control" name="name" required placeholder="Например: Стандартный номер">
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Описание *</label>
                                        <textarea class="form-control" name="description" rows="3" required placeholder="Подробное описание услуги..."></textarea>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Стоимость (₽) *</label>
                                        <input type="number" class="form-control" name="price" step="0.01" min="0" required placeholder="1500">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Длительность (дней) *</label>
                                        <input type="number" class="form-control" name="duration" min="1" value="1" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Иконка</label>
                                        <select class="form-select" name="icon">
                                            <?php foreach($icons as $icon_value => $icon_name): ?>
                                                <option value="<?= $icon_value ?>"><?= $icon_name ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="text-center mt-2">
                                            <div class="icon-preview">
                                                <i class="fas fa-paw"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Макс. питомцев</label>
                                        <input type="number" class="form-control" name="max_pets" min="1" value="1">
                                        <small class="text-muted">Максимальное количество питомцев в одном номере</small>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Включенные опции</label>
                                        <textarea class="form-control" name="features" rows="3" placeholder="Каждая опция с новой строки&#10;Круглосуточный присмотр&#10;Фотоотчеты 2 раза в день&#10;Сбалансированное питание"></textarea>
                                        <small class="text-muted">Перечислите опции через запятую или с новой строки</small>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Изображение услуги</label>
                                        <input type="file" class="form-control" name="image" accept="image/*">
                                        <small class="text-muted">Рекомендуемый размер: 400x300px</small>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_popular" id="is_popular">
                                            <label class="form-check-label" for="is_popular">
                                                Популярная услуга
                                            </label>
                                        </div>
                                        <small class="text-muted">Будет отмечена специальным бейджем</small>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" checked>
                                            <label class="form-check-label" for="is_active">
                                                Активная услуга
                                            </label>
                                        </div>
                                        <small class="text-muted">Если выключено, услуга не будет отображаться на сайте</small>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="fas fa-save me-1"></i>Создать услугу
                                        </button>
                                        <a href="services.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'edit' && isset($service)): ?>
                    
                    <!-- Редактирование услуги -->
                    <div class="card service-card-admin">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-edit me-2"></i>Редактирование услуги: <?= htmlspecialchars($service['name']) ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row g-4">
                                    <div class="col-12">
                                        <label class="form-label">Название услуги *</label>
                                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($service['name']) ?>" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Описание *</label>
                                        <textarea class="form-control" name="description" rows="3" required><?= htmlspecialchars($service['description']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Стоимость (₽) *</label>
                                        <input type="number" class="form-control" name="price" step="0.01" min="0" value="<?= $service['price'] ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Длительность (дней) *</label>
                                        <input type="number" class="form-control" name="duration" min="1" value="<?= $service['duration'] ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Иконка</label>
                                        <select class="form-select" name="icon" id="icon_select">
                                            <?php foreach($icons as $icon_value => $icon_name): ?>
                                                <option value="<?= $icon_value ?>" <?= ($service['icon'] ?? 'paw') === $icon_value ? 'selected' : '' ?>>
                                                    <?= $icon_name ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="text-center mt-2">
                                            <div class="icon-preview">
                                                <i class="fas fa-<?= $service['icon'] ?? 'paw' ?>" id="icon_preview"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Макс. питомцев</label>
                                        <input type="number" class="form-control" name="max_pets" min="1" value="<?= $service['max_pets'] ?? 1 ?>">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Включенные опции</label>
                                        <textarea class="form-control" name="features" rows="3" placeholder="Каждая опция с новой строки"><?= htmlspecialchars($service['features'] ?? '') ?></textarea>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Изображение услуги</label>
                                        <?php if($service['image']): ?>
                                            <div class="mb-3">
                                                <img src="../<?= $service['image'] ?>" class="image-preview mb-2" alt="Current image">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="delete_image" id="delete_image">
                                                    <label class="form-check-label text-danger" for="delete_image">
                                                        Удалить текущее изображение
                                                    </label>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                        <input type="file" class="form-control" name="image" accept="image/*">
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_popular" id="is_popular" <?= $service['is_popular'] ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="is_popular">
                                                Популярная услуга
                                            </label>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" <?= ($service['is_active'] ?? 1) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="is_active">
                                                Активная услуга
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-warning px-4">
                                            <i class="fas fa-save me-1"></i>Сохранить изменения
                                        </button>
                                        <a href="services.php" class="btn btn-secondary">Отмена</a>
                                        <a href="services.php?action=view&id=<?= $service['id'] ?>" class="btn btn-outline-info">
                                            <i class="fas fa-eye me-1"></i>Просмотр
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'view' && isset($service)): ?>
                    
                    <!-- Просмотр услуги -->
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="card service-card-admin">
                                <div class="card-header bg-info text-white">
                                    <h5 class="card-title mb-0">
                                        <i class="fas fa-info-circle me-2"></i>Информация об услуге
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <?php if($service['image']): ?>
                                        <div class="text-center mb-4">
                                            <img src="../<?= $service['image'] ?>" class="img-fluid rounded" style="max-height: 200px;" alt="Service image">
                                        </div>
                                    <?php endif; ?>
                                    
                                    <table class="table table-bordered">
                                        <tr>
                                            <th width="40%">Название:</th>
                                            <td>
                                                <?= htmlspecialchars($service['name']) ?>
                                                <?php if($service['is_popular']): ?>
                                                    <span class="badge feature-badge ms-2">
                                                        <i class="fas fa-star me-1"></i>Популярно
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Описание:</th>
                                            <td><?= htmlspecialchars($service['description']) ?></td>
                                        </tr>
                                        <tr>
                                            <th>Стоимость:</th>
                                            <td class="fw-bold text-primary"><?= number_format($service['price'], 0, ',', ' ') ?> ₽</td>
                                        </tr>
                                        <tr>
                                            <th>Длительность:</th>
                                            <td><?= $service['duration'] ?> суток</td>
                                        </tr>
                                        <tr>
                                            <th>Иконка:</th>
                                            <td>
                                                <div class="icon-preview-sm d-inline-flex">
                                                    <i class="fas fa-<?= $service['icon'] ?? 'paw' ?>"></i>
                                                </div>
                                                <span class="ms-2"><?= $icons[$service['icon'] ?? 'paw'] ?? 'Лапа' ?></span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Макс. питомцев:</th>
                                            <td><?= $service['max_pets'] ?? 1 ?></td>
                                        </tr>
                                        <tr>
                                            <th>Статус:</th>
                                            <td>
                                                <?php if($service['is_active']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check me-1"></i>Активна
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">
                                                        <i class="fas fa-pause me-1"></i>Неактивна
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php if($service['features']): ?>
                                        <tr>
                                            <th>Включенные опции:</th>
                                            <td>
                                                <?php 
                                                $features = explode(',', $service['features']);
                                                foreach($features as $feature): 
                                                    if(trim($feature)):
                                                ?>
                                                    <span class="badge bg-light text-dark border me-1 mb-1">✓ <?= htmlspecialchars(trim($feature)) ?></span>
                                                <?php 
                                                    endif;
                                                endforeach; 
                                                ?>
                                            </td>
                                        </tr>
                                        <?php endif; ?>
                                    </table>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="services.php?action=edit&id=<?= $service['id'] ?>" class="btn btn-warning">
                                            <i class="fas fa-edit me-1"></i>Редактировать
                                        </a>
                                        <a href="services.php?action=delete&id=<?= $service['id'] ?>" class="btn btn-outline-danger" 
                                           onclick="return confirm('Удалить услугу <?= htmlspecialchars($service['name']) ?>?')">
                                            <i class="fas fa-trash me-1"></i>Удалить
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6">
                            <!-- Бронирования для этой услуги -->
                            <div class="card service-card-admin h-100">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="card-title mb-0">
                                        <i class="fas fa-calendar-alt me-2"></i>Последние бронирования
                                        <span class="badge bg-light text-primary ms-2"><?= count($bookings) ?></span>
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <?php if ($bookings): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Клиент</th>
                                                        <th>Питомец</th>
                                                        <th>Дата</th>
                                                        <th>Статус</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach(array_slice($bookings, 0, 5) as $booking): ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($booking['full_name']) ?></td>
                                                        <td><?= htmlspecialchars($booking['pet_name']) ?></td>
                                                        <td><?= date('d.m.Y', strtotime($booking['start_date'])) ?></td>
                                                        <td>
                                                            <span class="badge bg-<?= 
                                                                $booking['status'] === 'confirmed' ? 'success' : 
                                                                ($booking['status'] === 'pending' ? 'warning' : 
                                                                ($booking['status'] === 'completed' ? 'info' : 'secondary')) 
                                                            ?>">
                                                                <?= $booking['status'] ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                        <?php if (count($bookings) > 5): ?>
                                            <div class="text-center mt-2">
                                                <small class="text-muted">Показано 5 из <?= count($bookings) ?> бронирований</small>
                                            </div>
                                        <?php endif; ?>
                                        <div class="text-center mt-3">
                                            <a href="bookings.php?filter_service=<?= $service['id'] ?>" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-external-link-alt me-1"></i>Все бронирования
                                            </a>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                            <p class="text-muted mb-0">Бронирований нет</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
        // Обновление превью иконки
        document.addEventListener('DOMContentLoaded', function() {
            const iconSelect = document.getElementById('icon_select');
            const iconPreview = document.getElementById('icon_preview');
            
            if (iconSelect && iconPreview) {
                iconSelect.addEventListener('change', function() {
                    iconPreview.className = 'fas fa-' + this.value;
                });
            }
            
            // Превью иконки при создании
            const createIconSelect = document.querySelector('select[name="icon"]');
            const createIconPreview = document.querySelector('.icon-preview i');
            
            if (createIconSelect && createIconPreview) {
                createIconSelect.addEventListener('change', function() {
                    createIconPreview.className = 'fas fa-' + this.value;
                });
            }
        });
    </script>
</body>
</html>