<?php
require_once '../includes/functions.php';
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Обработка принудительного удаления
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['force_delete']) && isset($_POST['id'])) {
    $user_id = (int)$_POST['id'];
    
    if ($user_id == $_SESSION['user_id']) {
        $_SESSION['error'] = 'Нельзя удалить самого себя';
        header('Location: users.php');
        exit;
    }
    
    try {
        // Удаляем бронирования пользователя
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        // Удаляем питомцев пользователя
        $stmt = $pdo->prepare("DELETE FROM pets WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        // Удаляем пользователя
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        $_SESSION['message'] = 'Пользователь и все связанные данные успешно удалены';
        header('Location: users.php');
        exit;
    } catch(PDOException $e) {
        $_SESSION['error'] = 'Ошибка при удалении: ' . $e->getMessage();
        header('Location: users.php');
        exit;
    }
}

// Обработка удаления пользователя
if ($action === 'delete' && $id) {
    // Нельзя удалить самого себя
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = 'Нельзя удалить самого себя';
        header('Location: users.php');
        exit;
    }
    
    // Проверяем активные бронирования
    $active_bookings = hasActiveBookings($pdo, 'user', $id);
    
    // Проверяем наличие питомцев
    $stmt = $pdo->prepare("SELECT COUNT(*) as pet_count FROM pets WHERE user_id = ?");
    $stmt->execute([$id]);
    $pet_count = $stmt->fetch()['pet_count'];
    
    if ($active_bookings > 0 || $pet_count > 0) {
        $booking_info = $active_bookings > 0 ? getBookingInfo($pdo, 'user', $id) : [];
        
        // Получаем информацию о питомцах
        $pets_stmt = $pdo->prepare("SELECT * FROM pets WHERE user_id = ?");
        $pets_stmt->execute([$id]);
        $pets_info = $pets_stmt->fetchAll();
        
        // Сохраняем информацию для показа в модальном окне
        $_SESSION['delete_error'] = [
            'type' => 'user',
            'id' => $id,
            'name' => 'Пользователь',
            'bookings' => $booking_info,
            'bookings_count' => $active_bookings,
            'pets' => $pets_info,
            'pets_count' => $pet_count
        ];
        
        header('Location: users.php?show_error=1');
        exit;
    }
    
    try {
        // Если нет активных бронирований и питомцев - удаляем
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['message'] = 'Пользователь успешно удален';
        header('Location: users.php');
        exit;
    } catch(PDOException $e) {
        $_SESSION['error'] = 'Ошибка при удалении: ' . $e->getMessage();
        header('Location: users.php');
        exit;
    }
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $full_name = trim($_POST['full_name']);
        $phone = trim($_POST['phone']);
        $role = $_POST['role'];
        
        try {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, role, is_verified) VALUES (?, ?, ?, ?, ?, ?, TRUE)");
            $stmt->execute([$username, $email, $hashed_password, $full_name, $phone, $role]);
            
            header('Location: users.php?message=Пользователь создан');
            exit;
        } catch(PDOException $e) {
            $error = "Ошибка при создании: " . $e->getMessage();
        }
    } elseif ($action === 'edit' && $id) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $role = $_POST['role'];
    $is_verified = isset($_POST['is_verified']) ? 1 : 0;
    
    try {
        // Получаем текущее фото
$stmt = $pdo->prepare("SELECT photo FROM users WHERE id = ?");
$stmt->execute([$id]);
$current_user = $stmt->fetch();
$current_photo = $current_user['photo'];

$photo_path = $current_photo;

// Обработка удаления фото
if (isset($_POST['delete_photo']) && $current_photo) {
    deleteOldPhoto($current_photo);
    $photo_path = null;
}

// Обработка загрузки нового фото
if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    // Удаляем старое фото если есть
    if ($current_photo) {
        deleteOldPhoto($current_photo);
    }
    
    $photo_path = uploadPhoto($_FILES['photo'], 'users');
}
        
        // Обновляем пользователя
        $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, full_name = ?, phone = ?, role = ?, is_verified = ?, photo = ? WHERE id = ?");
        $stmt->execute([$username, $email, $full_name, $phone, $role, $is_verified, $photo_path, $id]);
        
        header('Location: users.php?message=Пользователь успешно обновлен');
        exit;
    } catch(PDOException $e) {
        $error = "Ошибка при обновлении: " . $e->getMessage();
    }
}
}

// Получение данных
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $role_filter = $_GET['role'] ?? '';
    
    $sql = "SELECT * FROM users WHERE 1=1";
    $params = [];
    
    if ($search) {
        $sql .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($role_filter) {
        $sql .= " AND role = ?";
        $params[] = $role_filter;
    }
    
    $sql .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} elseif (($action === 'edit' || $action === 'view') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    
    if (!$user) {
        header('Location: users.php?error=Пользователь не найден');
        exit;
    }
    
    // Получаем питомцев пользователя
    $pets_stmt = $pdo->prepare("SELECT * FROM pets WHERE user_id = ?");
    $pets_stmt->execute([$id]);
    $pets = $pets_stmt->fetchAll();
    
    // Получаем бронирования пользователя
    $bookings_stmt = $pdo->prepare("
        SELECT b.*, p.name as pet_name, s.name as service_name 
        FROM bookings b 
        LEFT JOIN pets p ON b.pet_id = p.id 
        LEFT JOIN services s ON b.service_id = s.id 
        WHERE b.user_id = ? 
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
    <title>Управление пользователями - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .user-card-admin {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .user-card-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #007bff;
        }
        .avatar-placeholder {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            border: 3px solid #007bff;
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
                                <i class="fas fa-users me-2"></i>Управление пользователями
                            </h2>
                            <p class="text-muted mb-0">Создание и управление пользователями системы</p>
                        </div>
                        <a href="users.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Добавить пользователя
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
                    
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($action === 'list'): ?>
                    
                    <!-- Статистика -->
<div class="row mb-4">
    <?php
    $total_users = count($users);
    
    // ИСПРАВЛЕННЫЙ ПОДСЧЕТ АДМИНИСТРАТОРОВ
    $admin_count = 0;
    foreach($users as $user) {
        if ($user['role'] === 'admin') {
            $admin_count++;
        }
    }
    
    // ИСПРАВЛЕННЫЙ ПОДСЧЕТ ПОДТВЕРЖДЕННЫХ
    $verified_count = 0;
    foreach($users as $user) {
        if ($user['is_verified']) {
            $verified_count++;
        }
    }
    
    $today_count = 0;
    $today = date('Y-m-d');
    foreach($users as $user) {
        if (date('Y-m-d', strtotime($user['created_at'])) === $today) {
            $today_count++;
        }
    }
    ?>
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= $total_users ?></h4>
                                            <p class="mb-0">Всего пользователей</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-users fa-2x opacity-50"></i>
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
                                            <h4 class="mb-0"><?= $admin_count ?></h4>
                                            <p class="mb-0">Администраторов</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-user-shield fa-2x opacity-50"></i>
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
                                            <h4 class="mb-0"><?= $verified_count ?></h4>
                                            <p class="mb-0">Подтвержденных</p>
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
                                            <h4 class="mb-0"><?= $today_count ?></h4>
                                            <p class="mb-0">Новых сегодня</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-user-plus fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Фильтры и поиск -->
                    <div class="card user-card-admin mb-4">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-filter me-2"></i>Фильтры и поиск
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Роль</label>
                                    <select name="role" class="form-select">
                                        <option value="">Все роли</option>
                                        <option value="user" <?= $role_filter === 'user' ? 'selected' : '' ?>>Пользователь</option>
                                        <option value="admin" <?= $role_filter === 'admin' ? 'selected' : '' ?>>Администратор</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Поиск</label>
                                    <input type="text" name="search" class="form-control" placeholder="Имя, email или логин..." value="<?= htmlspecialchars($search) ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100 me-2">
                                        <i class="fas fa-search me-1"></i>Применить
                                    </button>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <a href="users.php" class="btn btn-secondary w-100">
                                        <i class="fas fa-refresh me-1"></i>Сбросить
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Таблица пользователей -->
                    <div class="card user-card-admin">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>Список пользователей
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="80">Аватар</th>
                                            <th>Пользователь</th>
                                            <th>Контакт</th>
                                            <th>Роль</th>
                                            <th>Статус</th>
                                            <th>Дата регистрации</th>
                                            <th width="150">Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($users as $user): ?>
                                        <tr>
                                            <td>
    <?php 
    $user_photo_path = getPhotoPath($user['photo'], 'admin');
    $photo_exists = checkPhotoExists($user['photo'], 'admin');
    ?>
    
    <?php if (!empty($user_photo_path) && $photo_exists): ?>
        <img src="<?= $user_photo_path ?>" alt="Аватар" class="user-avatar">
    <?php else: ?>
        <div class="avatar-placeholder">
            <i class="fas fa-user"></i>
        </div>
    <?php endif; ?>
</td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($user['full_name']) ?></div>
                                                <small class="text-muted">@<?= htmlspecialchars($user['username']) ?></small>
                                            </td>
                                            <td>
                                                <div><?= htmlspecialchars($user['email']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($user['phone']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                                    <i class="fas fa-<?= $user['role'] === 'admin' ? 'user-shield' : 'user' ?> me-1"></i>
                                                    <?= $user['role'] === 'admin' ? 'Админ' : 'Пользователь' ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if($user['is_verified']): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check-circle me-1"></i>Подтвержден
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">
                                                        <i class="fas fa-clock me-1"></i>Ожидает
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <small><?= date('d.m.Y', strtotime($user['created_at'])) ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="users.php?action=view&id=<?= $user['id'] ?>" class="btn btn-outline-info" title="Просмотр">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="users.php?action=edit&id=<?= $user['id'] ?>" class="btn btn-outline-primary" title="Редактировать">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                                    <a href="users.php?action=delete&id=<?= $user['id'] ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Удалить пользователя <?= htmlspecialchars($user['full_name']) ?>?')" title="Удалить">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <?php if (empty($users)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-users-slash fa-3x text-muted mb-3"></i>
                                        <h5>Пользователи не найдены</h5>
                                        <p class="text-muted">Попробуйте изменить параметры поиска</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($action === 'create'): ?>
                    
                    <!-- Создание пользователя -->
                    <div class="card user-card-admin">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-plus-circle me-2"></i>Создание нового пользователя
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Логин *</label>
                                        <input type="text" class="form-control" name="username" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email *</label>
                                        <input type="email" class="form-control" name="email" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Пароль *</label>
                                        <input type="password" class="form-control" name="password" required minlength="6">
                                        <div class="form-text">Минимум 6 символов</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">ФИО *</label>
                                        <input type="text" class="form-control" name="full_name" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Телефон</label>
                                        <input type="tel" class="form-control" name="phone">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Роль *</label>
                                        <select name="role" class="form-select" required>
                                            <option value="user">Пользователь</option>
                                            <option value="admin">Администратор</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="fas fa-save me-1"></i>Создать пользователя
                                        </button>
                                        <a href="users.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'edit' && isset($user)): ?>
                    
<!-- Редактирование пользователя -->
<div class="card user-card-admin">
    <div class="card-header bg-warning text-dark">
        <h5 class="card-title mb-0">
            <i class="fas fa-edit me-2"></i>Редактирование пользователя: <?= htmlspecialchars($user['full_name']) ?>
        </h5>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">  <!-- ДОБАВИЛ enctype -->
            <div class="row g-4">
                <div class="col-md-6">
                    <label class="form-label">Логин *</label>
                    <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Email *</label>
                    <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">ФИО *</label>
                    <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Телефон</label>
                    <input type="tel" class="form-control" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Роль *</label>
                    <select name="role" class="form-select" required>
                        <option value="user" <?= $user['role'] === 'user' ? 'selected' : '' ?>>Пользователь</option>
                        <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Администратор</option>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Статус</label>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" name="is_verified" id="is_verified" <?= $user['is_verified'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_verified">
                            Email подтвержден
                        </label>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label">Фото профиля</label>
                    
                    <?php 
$user_photo_path = getPhotoPath($user['photo'], 'admin');
$photo_exists = checkPhotoExists($user['photo'], 'admin');
?>

<?php if (!empty($user_photo_path) && $photo_exists): ?>
    <img src="<?= $user_photo_path ?>" alt="Аватар" class="user-avatar">
<?php else: ?>
    <div class="avatar-placeholder">
        <i class="fas fa-user"></i>
    </div>
<?php endif; ?>

<?php if ($current_photo_path && file_exists('../' . $user['photo'])): ?>
<div class="mb-3">
    <p class="text-success mb-2"><i class="fas fa-check-circle me-1"></i>Текущее фото:</p>
    <img src="<?= $current_photo_path ?>" alt="Текущее фото" class="user-avatar mb-2">
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="delete_photo" id="delete_photo">
        <label class="form-check-label text-danger" for="delete_photo">
            <i class="fas fa-trash me-1"></i>Удалить текущее фото
        </label>
    </div>
</div>
<?php else: ?>
    <p class="text-muted mb-2">Фото не загружено</p>
<?php endif; ?>
                    
                    <label class="form-label">Загрузить новое фото:</label>
                    <input type="file" class="form-control" name="photo" accept="image/*" id="photo_input">
                    <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                    
                    <!-- Превью нового фото -->
                    <img id="photo_preview" class="user-avatar mt-2" style="display: none;" alt="Предпросмотр">
                </div>
                
                <div class="col-12">
                    <button type="submit" class="btn btn-warning px-4">
                        <i class="fas fa-save me-1"></i>Сохранить изменения
                    </button>
                    <a href="users.php" class="btn btn-secondary">Отмена</a>
                    <a href="users.php?action=view&id=<?= $user['id'] ?>" class="btn btn-outline-info">
                        <i class="fas fa-eye me-1"></i>Просмотр
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

                    <?php elseif ($action === 'view' && isset($user)): ?>
                    
                    <!-- Просмотр пользователя -->
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="card user-card-admin">
                                <div class="card-body text-center">
                                    <?php 
$user_photo_path = getPhotoPath($user['photo'], '../');
?>

<?php if ($user_photo_path): ?>
    <img src="<?= $user_photo_path ?>" alt="Аватар" class="user-avatar mb-3">
<?php else: ?>
    <div class="avatar-placeholder mb-3 mx-auto">
        <i class="fas fa-user"></i>
    </div>
<?php endif; ?>
                                    <h4><?= htmlspecialchars($user['full_name']) ?></h4>
                                    <p class="text-muted">@<?= htmlspecialchars($user['username']) ?></p>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="users.php?action=edit&id=<?= $user['id'] ?>" class="btn btn-warning">
                                            <i class="fas fa-edit me-1"></i>Редактировать
                                        </a>
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="users.php?action=delete&id=<?= $user['id'] ?>" class="btn btn-outline-danger" 
                                           onclick="return confirm('Удалить пользователя <?= htmlspecialchars($user['full_name']) ?>?')">
                                            <i class="fas fa-trash me-1"></i>Удалить
                                        </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card user-card-admin mt-4">
                                <div class="card-header bg-transparent">
                                    <h6 class="card-title mb-0">Информация</h6>
                                </div>
                                <div class="card-body">
                                    <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
                                    <p><strong>Телефон:</strong> <?= htmlspecialchars($user['phone']) ?></p>
                                    <p><strong>Роль:</strong> 
                                        <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : 'primary' ?>">
                                            <i class="fas fa-<?= $user['role'] === 'admin' ? 'user-shield' : 'user' ?> me-1"></i>
                                            <?= $user['role'] === 'admin' ? 'Администратор' : 'Пользователь' ?>
                                        </span>
                                    </p>
                                    <p><strong>Статус:</strong> 
                                        <span class="badge bg-<?= $user['is_verified'] ? 'success' : 'warning' ?>">
                                            <i class="fas fa-<?= $user['is_verified'] ? 'check-circle' : 'clock' ?> me-1"></i>
                                            <?= $user['is_verified'] ? 'Подтвержден' : 'Ожидает' ?>
                                        </span>
                                    </p>
                                    <p><strong>Зарегистрирован:</strong> <?= date('d.m.Y H:i', strtotime($user['created_at'])) ?></p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-8">
                            <!-- Питомцы пользователя -->
                            <div class="card user-card-admin">
                                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0">Питомцы</h6>
                                    <span class="badge bg-primary"><?= count($pets) ?></span>
                                </div>
                                <div class="card-body">
                                    <?php if ($pets): ?>
                                        <div class="row g-3">
                                            <?php foreach($pets as $pet): ?>
                                            <div class="col-md-6">
                                                <div class="card border">
                                                    <div class="card-body">
                                                        <div class="d-flex align-items-start">
                                                            <div class="flex-shrink-0">
                                                                <i class="fas fa-<?= 
                                                                    $pet['type'] === 'dog' ? 'dog' : 
                                                                    ($pet['type'] === 'cat' ? 'cat' : 
                                                                    ($pet['type'] === 'bird' ? 'dove' : 'paw'))
                                                                ?> fa-2x text-primary"></i>
                                                            </div>
                                                            <div class="flex-grow-1 ms-3">
                                                                <h6 class="mb-1"><?= htmlspecialchars($pet['name']) ?></h6>
                                                                <p class="text-muted mb-1 small">
                                                                    <?= ucfirst($pet['type']) ?> • <?= htmlspecialchars($pet['breed']) ?>
                                                                </p>
                                                                <p class="mb-0 small">
                                                                    <?= $pet['age'] ?> лет • <?= $pet['weight'] ?> кг
                                                                </p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center py-4">
                                            <i class="fas fa-paw fa-3x text-muted mb-3"></i>
                                            <p class="text-muted mb-0">Питомцы не добавлены</p>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Бронирования пользователя -->
                            <div class="card user-card-admin mt-4">
                                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0">Бронирования</h6>
                                    <span class="badge bg-info"><?= count($bookings) ?></span>
                                </div>
                                <div class="card-body">
                                    <?php if ($bookings): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Питомец</th>
                                                        <th>Услуга</th>
                                                        <th>Даты</th>
                                                        <th>Статус</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($bookings as $booking): ?>
                                                    <tr>
                                                        <td>#<?= $booking['id'] ?></td>
                                                        <td><?= htmlspecialchars($booking['pet_name']) ?></td>
                                                        <td><?= htmlspecialchars($booking['service_name']) ?></td>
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

    <!-- Модальное окно при ошибке удаления -->
    <?php if ($_GET['show_error'] ?? false && isset($_SESSION['delete_error'])): 
        $error_data = $_SESSION['delete_error'];
        unset($_SESSION['delete_error']);
    ?>
    <div class="modal fade show" style="display: block; background: rgba(0,0,0,0.5);" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">❌ Внимание! Удаление пользователя</h5>
                    <a href="users.php" class="btn-close btn-close-white"></a>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <strong>При удалении пользователя также будут удалены:</strong>
                        <ul class="mb-0">
                            <?php if ($error_data['bookings_count'] > 0): ?>
                                <li><?= $error_data['bookings_count'] ?> активных бронирований</li>
                            <?php endif; ?>
                            <?php if ($error_data['pets_count'] > 0): ?>
                                <li><?= $error_data['pets_count'] ?> питомцев</li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <?php if ($error_data['bookings_count'] > 0): ?>
                    <h6>Активные бронирования:</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>ID брони</th>
                                    <th>Даты</th>
                                    <th>Питомец</th>
                                    <th>Услуга</th>
                                    <th>Статус</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($error_data['bookings'] as $booking): ?>
                                <tr>
                                    <td>#<?= $booking['id'] ?></td>
                                    <td>
                                        <?= date('d.m.Y', strtotime($booking['start_date'])) ?> - 
                                        <?= date('d.m.Y', strtotime($booking['end_date'])) ?>
                                    </td>
                                    <td><?= htmlspecialchars($booking['pet_name']) ?></td>
                                    <td><?= htmlspecialchars($booking['service_name']) ?></td>
                                    <td><span class="badge bg-warning">Активно</span></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <?php if ($error_data['pets_count'] > 0): ?>
                    <h6>Питомцы пользователя:</h6>
                    <div class="table-responsive mb-4">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Имя</th>
                                    <th>Вид</th>
                                    <th>Порода</th>
                                    <th>Возраст</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($error_data['pets'] as $pet): ?>
                                <tr>
                                    <td><?= htmlspecialchars($pet['name']) ?></td>
                                    <td><?= ucfirst($pet['type']) ?></td>
                                    <td><?= htmlspecialchars($pet['breed']) ?></td>
                                    <td><?= $pet['age'] ?> лет</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                    
                    <div class="alert alert-info">
                        <strong>Рекомендации:</strong>
                        <ul class="mb-0">
                            <li>Завершите или переназначьте активные бронирования</li>
                            <li>Удалите или передайте питомцев другому пользователю</li>
                            <li>Только после этого можно безопасно удалить пользователя</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <?php if ($error_data['bookings_count'] > 0): ?>
                    <a href="bookings.php?filter_user=<?= $error_data['id'] ?>" class="btn btn-primary">
                        📅 Управление бронированиями
                    </a>
                    <?php endif; ?>
                    <?php if ($error_data['pets_count'] > 0): ?>
                    <a href="pets.php?filter_user=<?= $error_data['id'] ?>" class="btn btn-info">
                        🐾 Управление питомцами
                    </a>
                    <?php endif; ?>
                    <a href="users.php" class="btn btn-secondary">Отмена</a>
                    
                    <!-- Кнопка принудительного удаления -->
                    <form method="POST" action="users.php" style="display: inline;">
                        <input type="hidden" name="force_delete" value="1">
                        <input type="hidden" name="id" value="<?= $error_data['id'] ?>">
                        <button type="submit" class="btn btn-danger" onclick="return confirm('ВНИМАНИЕ! Это удалит пользователя, всех его питомцев и бронирования. Продолжить?')">
                            💥 Удалить принудительно
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<script>
// Превью фото при выборе файла
document.getElementById('photo_input').addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('photo_preview');
    
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(file);
    } else {
        preview.style.display = 'none';
    }
});

// Блокировка загрузки при выборе удаления текущего фото
document.getElementById('delete_photo').addEventListener('change', function(e) {
    const fileInput = document.getElementById('photo_input');
    if (this.checked) {
        fileInput.disabled = true;
        document.getElementById('photo_preview').style.display = 'none';
    } else {
        fileInput.disabled = false;
    }
});
</script>
    <script src="../js/bootstrap.bundle.min.js"></script>
</body>
</html>