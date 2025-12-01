<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Обработка создания питомца
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $breed = trim($_POST['breed']);
    $age = $_POST['age'];
    $weight = $_POST['weight'];
    $special_notes = trim($_POST['special_notes']);
    $user_id = $_POST['user_id'];
    
    try {
        $photo_path = null;
        
        // Обработка загрузки фото
        if ($_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $photo_path = uploadPetPhoto($_FILES['photo']);
        }
        
        $stmt = $pdo->prepare("INSERT INTO pets (user_id, name, type, breed, age, weight, special_notes, photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $name, $type, $breed, $age, $weight, $special_notes, $photo_path]);
        
        header('Location: pets.php?message=Питомец успешно добавлен');
        exit;
    } catch(PDOException $e) {
        $error = "Ошибка при создании: " . $e->getMessage();
    } catch (Exception $e) {
        $error = "Ошибка загрузки фото: " . $e->getMessage();
    }
}

// Обработка редактирования питомца
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit' && $id) {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $breed = trim($_POST['breed']);
    $age = $_POST['age'];
    $weight = $_POST['weight'];
    $special_notes = trim($_POST['special_notes']);
    
    try {
        // Получаем текущее фото
        $stmt = $pdo->prepare("SELECT photo FROM pets WHERE id = ?");
        $stmt->execute([$id]);
        $current_pet = $stmt->fetch();
        $current_photo = $current_pet['photo'];
        
        $photo_path = $current_photo;
        
        // Обработка удаления фото
        if (isset($_POST['delete_photo']) && $current_photo) {
            if (file_exists('../' . $current_photo)) {
                unlink('../' . $current_photo);
            }
            $photo_path = null;
        }
        
        // Обработка загрузки нового фото
        if ($_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            // Удаляем старое фото если есть
            if ($current_photo && file_exists('../' . $current_photo)) {
                unlink('../' . $current_photo);
            }
            
            $photo_path = uploadPetPhoto($_FILES['photo']);
        }
        
        $stmt = $pdo->prepare("UPDATE pets SET name = ?, type = ?, breed = ?, age = ?, weight = ?, special_notes = ?, photo = ? WHERE id = ?");
        $stmt->execute([$name, $type, $breed, $age, $weight, $special_notes, $photo_path, $id]);
        
        header('Location: pets.php?message=Питомец успешно обновлен');
        exit;
    } catch(PDOException $e) {
        $error = "Ошибка при обновлении: " . $e->getMessage();
    } catch (Exception $e) {
        $error = "Ошибка загрузки фото: " . $e->getMessage();
    }
}

// Обработка удаления питомца
if ($action === 'delete' && $id) {
    try {
        // ОТКЛЮЧАЕМ проверку внешних ключей
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // Удаляем питомца
        $stmt = $pdo->prepare("DELETE FROM pets WHERE id = ?");
        $stmt->execute([$id]);
        
        // ВКЛЮЧАЕМ обратно
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        header('Location: pets.php?message=Питомец успешно удален');
        exit;
        
    } catch(PDOException $e) {
        // Всегда включаем обратно при ошибке
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        header('Location: pets.php?error=Ошибка при удалении: ' . $e->getMessage());
        exit;
    }
}

// Обработка форс-удаления
if ($action === 'force_delete' && $id) {
    try {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
        
        // Сначала удаляем бронирования
        $stmt = $pdo->prepare("DELETE FROM bookings WHERE pet_id = ?");
        $stmt->execute([$id]);
        
        // Потом питомца
        $stmt = $pdo->prepare("DELETE FROM pets WHERE id = ?");
        $stmt->execute([$id]);
        
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        
        header('Location: pets.php?message=Питомец и все бронирования удалены');
        exit;
        
    } catch(PDOException $e) {
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        header('Location: pets.php?error=Ошибка при удалении: ' . $e->getMessage());
        exit;
    }
}

// Получение данных
if ($action === 'list') {
    $search = $_GET['search'] ?? '';
    $type_filter = $_GET['type'] ?? '';
    $user_filter = $_GET['user'] ?? '';
    
    $sql = "
        SELECT p.*, u.full_name as owner_name, u.email, 
               COUNT(b.id) as booking_count
        FROM pets p
        LEFT JOIN users u ON p.user_id = u.id
        LEFT JOIN bookings b ON p.id = b.pet_id
        WHERE 1=1
    ";
    $params = [];
    
    if ($search) {
        $sql .= " AND (p.name LIKE ? OR u.full_name LIKE ?)";
        $search_term = "%$search%";
        $params[] = $search_term;
        $params[] = $search_term;
    }
    
    if ($type_filter) {
        $sql .= " AND p.type = ?";
        $params[] = $type_filter;
    }
    
    if ($user_filter) {
        $sql .= " AND p.user_id = ?";
        $params[] = $user_filter;
    }

$sql .= " GROUP BY p.id ORDER BY p.id DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pets = $stmt->fetchAll();
    
    // Получаем пользователей для фильтра
    $users = $pdo->query("SELECT id, full_name FROM users WHERE role = 'user' ORDER BY full_name")->fetchAll();
} elseif ($action === 'view' && $id) {
    $stmt = $pdo->prepare("
        SELECT p.*, u.full_name as owner_name, u.email, u.phone 
        FROM pets p 
        LEFT JOIN users u ON p.user_id = u.id 
        WHERE p.id = ?
    ");
    $stmt->execute([$id]);
    $pet = $stmt->fetch();
    
    if (!$pet) {
        header('Location: pets.php?error=Питомец не найден');
        exit;
    }
    
    // Получаем бронирования питомца
    $bookings_stmt = $pdo->prepare("
        SELECT b.*, s.name as service_name 
        FROM bookings b 
        LEFT JOIN services s ON b.service_id = s.id 
        WHERE b.pet_id = ? 
        ORDER BY b.created_at DESC
    ");
    $bookings_stmt->execute([$id]);
    $bookings = $bookings_stmt->fetchAll();
} elseif (($action === 'edit' || $action === 'create') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM pets WHERE id = ?");
    $stmt->execute([$id]);
    $pet = $stmt->fetch();
    
    if (!$pet && $action === 'edit') {
        header('Location: pets.php?error=Питомец не найден');
        exit;
    }
    
    // Получаем пользователей для формы
    $users = $pdo->query("SELECT id, full_name, email FROM users WHERE role = 'user' ORDER BY full_name")->fetchAll();
}

// Функция загрузки фото питомца
function uploadPetPhoto($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Ошибка загрузки файла');
    }
    
    $upload_dir = '../uploads/pets/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    if (!in_array($file_ext, $allowed_ext)) {
        throw new Exception('Недопустимый формат файла');
    }
    
    $file_name = uniqid() . '_' . time() . '.' . $file_ext;
    $file_path = $upload_dir . $file_name;
    
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
        throw new Exception('Ошибка сохранения файла');
    }
    
    return 'uploads/pets/' . $file_name;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление питомцами - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .pet-card-admin {
            transition: all 0.3s ease;
            border: none;
            border-radius: 15px;
        }
        .pet-card-admin:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
        }
        .pet-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #28a745;
        }
        .pet-avatar-placeholder {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            border: 3px solid #28a745;
        }
        .type-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
        }
        .dog-bg { background: linear-gradient(135deg, #fd7e14 0%, #e8590c 100%); }
        .cat-bg { background: linear-gradient(135deg, #6f42c1 0%, #5a32a3 100%); }
        .bird-bg { background: linear-gradient(135deg, #20c997 0%, #099268 100%); }
        .rabbit-bg { background: linear-gradient(135deg, #e83e8c 0%, #c2255c 100%); }
        .other-bg { background: linear-gradient(135deg, #6c757d 0%, #495057 100%); }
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
                                <i class="fas fa-paw me-2"></i>Управление питомцами
                            </h2>
                            <p class="text-muted mb-0">Создание и управление питомцами пользователей</p>
                        </div>
                        <a href="pets.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Добавить питомца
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
                        $total_pets = count($pets);
                        $dog_count = 0;
                        $cat_count = 0;
                        $bird_count = 0;
                        $other_count = 0;
                        $with_photo_count = 0;
                        
                        foreach($pets as $pet) {
                            switch($pet['type']) {
                                case 'dog': $dog_count++; break;
                                case 'cat': $cat_count++; break;
                                case 'bird': $bird_count++; break;
                                default: $other_count++; break;
                            }
                            if ($pet['photo']) $with_photo_count++;
                        }
                        ?>
                        <div class="col-xl-3 col-md-6">
                            <div class="card stats-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4 class="mb-0"><?= $total_pets ?></h4>
                                            <p class="mb-0">Всего питомцев</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-paw fa-2x opacity-50"></i>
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
                                            <h4 class="mb-0"><?= $dog_count ?></h4>
                                            <p class="mb-0">Собак</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-dog fa-2x opacity-50"></i>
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
                                            <h4 class="mb-0"><?= $cat_count ?></h4>
                                            <p class="mb-0">Кошек</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-cat fa-2x opacity-50"></i>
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
                                            <h4 class="mb-0"><?= $with_photo_count ?></h4>
                                            <p class="mb-0">С фото</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-camera fa-2x opacity-50"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Фильтры и поиск -->
                    <div class="card pet-card-admin mb-4">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-filter me-2"></i>Фильтры и поиск
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" class="row g-3">
                                <div class="col-md-3">
                                    <label class="form-label">Вид</label>
                                    <select name="type" class="form-select">
                                        <option value="">Все виды</option>
                                        <option value="dog" <?= $type_filter === 'dog' ? 'selected' : '' ?>>Собака</option>
                                        <option value="cat" <?= $type_filter === 'cat' ? 'selected' : '' ?>>Кошка</option>
                                        <option value="bird" <?= $type_filter === 'bird' ? 'selected' : '' ?>>Птица</option>
                                        <option value="rabbit" <?= $type_filter === 'rabbit' ? 'selected' : '' ?>>Кролик</option>
                                        <option value="other" <?= $type_filter === 'other' ? 'selected' : '' ?>>Другое</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Владелец</label>
                                    <select name="user" class="form-select">
                                        <option value="">Все владельцы</option>
                                        <?php foreach($users as $user): ?>
                                            <option value="<?= $user['id'] ?>" <?= $user_filter == $user['id'] ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($user['full_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Поиск</label>
                                    <input type="text" name="search" class="form-control" placeholder="Кличка или владелец..." value="<?= htmlspecialchars($search) ?>">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100 me-2">
                                        <i class="fas fa-search me-1"></i>Применить
                                    </button>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <a href="pets.php" class="btn btn-secondary w-100">
                                        <i class="fas fa-refresh me-1"></i>Сбросить
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Таблица питомцев -->
                    <div class="card pet-card-admin">
                        <div class="card-header bg-transparent">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-list me-2"></i>Список питомцев
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="80">Фото</th>
                                            <th>Питомец</th>
                                            <th>Владелец</th>
                                            <th>Вид/Порода</th>
                                            <th>Возраст/Вес</th>
                                            <th>Бронирований</th>
                                            <th width="150">Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($pets as $pet): ?>
                                        <tr>
                                            <td>
                                                <?php if ($pet['photo']): ?>
                                                    <img src="../<?= $pet['photo'] ?>" alt="Фото питомца" class="pet-avatar">
                                                <?php else: ?>
                                                    <div class="pet-avatar-placeholder">
                                                        <i class="fas fa-<?= 
                                                            $pet['type'] === 'dog' ? 'dog' : 
                                                            ($pet['type'] === 'cat' ? 'cat' : 
                                                            ($pet['type'] === 'bird' ? 'dove' : 'paw'))
                                                        ?>"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($pet['name']) ?></div>
                                                <small class="text-muted">Добавлен: <?= date('d.m.Y', strtotime($pet['created_at'])) ?></small>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($pet['owner_name']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars($pet['email']) ?></small>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="type-icon <?= $pet['type'] ?>-bg me-2">
                                                        <i class="fas fa-<?= 
                                                            $pet['type'] === 'dog' ? 'dog' : 
                                                            ($pet['type'] === 'cat' ? 'cat' : 
                                                            ($pet['type'] === 'bird' ? 'dove' : 'paw'))
                                                        ?>"></i>
                                                    </div>
                                                    <div>
                                                        <div class="fw-bold text-capitalize"><?= $pet['type'] ?></div>
                                                        <small class="text-muted"><?= htmlspecialchars($pet['breed']) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?= $pet['age'] ?> лет</div>
                                                <small class="text-muted"><?= $pet['weight'] ?> кг</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?= $pet['booking_count'] ?></span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="pets.php?action=view&id=<?= $pet['id'] ?>" class="btn btn-outline-info" title="Просмотр">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="pets.php?action=edit&id=<?= $pet['id'] ?>" class="btn btn-outline-primary" title="Редактировать">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="pets.php?action=delete&id=<?= $pet['id'] ?>" class="btn btn-outline-danger" 
                                                       onclick="return confirm('Удалить питомца <?= htmlspecialchars($pet['name']) ?>?')" title="Удалить">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <?php if (empty($pets)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-paw fa-3x text-muted mb-3"></i>
                                        <h5>Питомцы не найдены</h5>
                                        <p class="text-muted">Попробуйте изменить параметры поиска</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($action === 'create'): ?>
                    
                    <!-- Создание питомца -->
                    <div class="card pet-card-admin">
                        <div class="card-header bg-primary text-white">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-plus-circle me-2"></i>Добавление нового питомца
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Кличка *</label>
                                        <input type="text" class="form-control" name="name" required placeholder="Введите кличку питомца">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Владелец *</label>
                                        <select class="form-select" name="user_id" required>
                                            <option value="">Выберите владельца</option>
                                            <?php foreach($users as $user): ?>
                                                <option value="<?= $user['id'] ?>">
                                                    <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Вид *</label>
                                        <select class="form-select" name="type" required>
                                            <option value="">Выберите вид</option>
                                            <option value="dog">Собака</option>
                                            <option value="cat">Кошка</option>
                                            <option value="bird">Птица</option>
                                            <option value="rabbit">Кролик</option>
                                            <option value="other">Другое</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Порода *</label>
                                        <input type="text" class="form-control" name="breed" required placeholder="Например: Лабрадор, Сиамская и т.д.">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Возраст (лет) *</label>
                                        <input type="number" class="form-control" name="age" min="0" max="50" step="0.1" required placeholder="0.5">
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Вес (кг) *</label>
                                        <input type="number" class="form-control" name="weight" min="0" max="200" step="0.1" required placeholder="5.5">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Фото питомца</label>
                                        <input type="file" class="form-control" name="photo" accept="image/*" id="photo_input">
                                        <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                                        <img id="photo_preview" class="pet-avatar mt-2" style="display: none;" alt="Предпросмотр">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Особые примечания</label>
                                        <textarea class="form-control" name="special_notes" rows="3" placeholder="Особенности здоровья, поведения, питания и т.д."></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="fas fa-save me-1"></i>Добавить питомца
                                        </button>
                                        <a href="pets.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'edit' && isset($pet)): ?>
                    
                    <!-- Редактирование питомца -->
                    <div class="card pet-card-admin">
                        <div class="card-header bg-warning text-dark">
                            <h5 class="card-title mb-0">
                                <i class="fas fa-edit me-2"></i>Редактирование питомца: <?= htmlspecialchars($pet['name']) ?>
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row g-4">
                                    <div class="col-md-6">
                                        <label class="form-label">Кличка *</label>
                                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($pet['name']) ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Владелец</label>
                                        <select class="form-select" name="user_id" disabled>
                                            <?php foreach($users as $user): ?>
                                                <option value="<?= $user['id'] ?>" <?= $pet['user_id'] == $user['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($user['full_name']) ?> (<?= htmlspecialchars($user['email']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text">Владельца нельзя изменить</div>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Вид *</label>
                                        <select class="form-select" name="type" required>
                                            <option value="dog" <?= $pet['type'] === 'dog' ? 'selected' : '' ?>>Собака</option>
                                            <option value="cat" <?= $pet['type'] === 'cat' ? 'selected' : '' ?>>Кошка</option>
                                            <option value="bird" <?= $pet['type'] === 'bird' ? 'selected' : '' ?>>Птица</option>
                                            <option value="rabbit" <?= $pet['type'] === 'rabbit' ? 'selected' : '' ?>>Кролик</option>
                                            <option value="other" <?= $pet['type'] === 'other' ? 'selected' : '' ?>>Другое</option>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Порода *</label>
                                        <input type="text" class="form-control" name="breed" value="<?= htmlspecialchars($pet['breed']) ?>" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Возраст (лет) *</label>
                                        <input type="number" class="form-control" name="age" value="<?= $pet['age'] ?>" min="0" max="50" step="0.1" required>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label">Вес (кг) *</label>
                                        <input type="number" class="form-control" name="weight" value="<?= $pet['weight'] ?>" min="0" max="200" step="0.1" required>
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Фото питомца</label>
                                        
                                        <?php if ($pet['photo'] && file_exists('../' . $pet['photo'])): ?>
                                        <div class="mb-3">
                                            <p class="text-success mb-2"><i class="fas fa-check-circle me-1"></i>Текущее фото:</p>
                                            <img src="../<?= $pet['photo'] ?>" alt="Текущее фото" class="pet-avatar mb-2">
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
                                        <img id="photo_preview" class="pet-avatar mt-2" style="display: none;" alt="Предпросмотр">
                                    </div>

                                    <div class="col-12">
                                        <label class="form-label">Особые примечания</label>
                                        <textarea class="form-control" name="special_notes" rows="3"><?= htmlspecialchars($pet['special_notes']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-warning px-4">
                                            <i class="fas fa-save me-1"></i>Сохранить изменения
                                        </button>
                                        <a href="pets.php" class="btn btn-secondary">Отмена</a>
                                        <a href="pets.php?action=view&id=<?= $pet['id'] ?>" class="btn btn-outline-info">
                                            <i class="fas fa-eye me-1"></i>Просмотр
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'view' && isset($pet)): ?>
                    
                    <!-- Просмотр питомца -->
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="card pet-card-admin">
                                <div class="card-body text-center">
                                    <?php if ($pet['photo'] && file_exists('../' . $pet['photo'])): ?>
                                        <img src="../<?= $pet['photo'] ?>" alt="Фото питомца" class="pet-avatar mb-3">
                                    <?php else: ?>
                                        <div class="pet-avatar-placeholder mb-3 mx-auto">
                                            <i class="fas fa-<?= 
                                                $pet['type'] === 'dog' ? 'dog' : 
                                                ($pet['type'] === 'cat' ? 'cat' : 
                                                ($pet['type'] === 'bird' ? 'dove' : 'paw'))
                                            ?>"></i>
                                        </div>
                                    <?php endif; ?>
                                    <h4><?= htmlspecialchars($pet['name']) ?></h4>
                                    <p class="text-muted text-capitalize"><?= $pet['type'] ?> • <?= htmlspecialchars($pet['breed']) ?></p>
                                    
                                    <div class="d-grid gap-2">
                                        <a href="pets.php?action=edit&id=<?= $pet['id'] ?>" class="btn btn-warning">
                                            <i class="fas fa-edit me-1"></i>Редактировать
                                        </a>
                                        <a href="pets.php?action=delete&id=<?= $pet['id'] ?>" class="btn btn-outline-danger" 
                                           onclick="return confirm('Удалить питомца <?= htmlspecialchars($pet['name']) ?>?')">
                                            <i class="fas fa-trash me-1"></i>Удалить
                                        </a>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card pet-card-admin mt-4">
                                <div class="card-header bg-transparent">
                                    <h6 class="card-title mb-0">Информация о владельце</h6>
                                </div>
                                <div class="card-body">
                                    <p><strong>Имя:</strong> <?= htmlspecialchars($pet['owner_name']) ?></p>
                                    <p><strong>Email:</strong> <?= htmlspecialchars($pet['email']) ?></p>
                                    <p><strong>Телефон:</strong> <?= htmlspecialchars($pet['phone']) ?></p>
                                    <a href="users.php?action=view&id=<?= $pet['user_id'] ?>" class="btn btn-sm btn-outline-primary w-100">
                                        <i class="fas fa-external-link-alt me-1"></i>Профиль владельца
                                    </a>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-8">
                            <!-- Информация о питомце -->
                            <div class="card pet-card-admin">
                                <div class="card-header bg-transparent">
                                    <h6 class="card-title mb-0">Информация о питомце</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Кличка:</strong> <?= htmlspecialchars($pet['name']) ?></p>
                                            <p><strong>Вид:</strong> 
                                                <span class="badge bg-<?= 
                                                    $pet['type'] === 'dog' ? 'warning' : 
                                                    ($pet['type'] === 'cat' ? 'info' : 
                                                    ($pet['type'] === 'bird' ? 'success' : 'secondary')) 
                                                ?> text-capitalize">
                                                    <?= $pet['type'] ?>
                                                </span>
                                            </p>
                                            <p><strong>Порода:</strong> <?= htmlspecialchars($pet['breed']) ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Возраст:</strong> <?= $pet['age'] ?> лет</p>
                                            <p><strong>Вес:</strong> <?= $pet['weight'] ?> кг</p>
                                            <p><strong>Добавлен:</strong> <?= date('d.m.Y', strtotime($pet['created_at'])) ?></p>
                                        </div>
                                    </div>
                                    
                                    <?php if ($pet['special_notes']): ?>
                                        <div class="mt-3">
                                            <strong>Особые примечания:</strong>
                                            <div class="alert alert-light border mt-2">
                                                <?= nl2br(htmlspecialchars($pet['special_notes'])) ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            
                            <!-- Бронирования питомца -->
                            <div class="card pet-card-admin mt-4">
                                <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                                    <h6 class="card-title mb-0">История бронирований</h6>
                                    <span class="badge bg-info"><?= count($bookings) ?></span>
                                </div>
                                <div class="card-body">
                                    <?php if ($bookings): ?>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>ID</th>
                                                        <th>Услуга</th>
                                                        <th>Даты</th>
                                                        <th>Статус</th>
                                                        <th>Стоимость</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach($bookings as $booking): ?>
                                                    <tr>
                                                        <td>#<?= $booking['id'] ?></td>
                                                        <td><?= htmlspecialchars($booking['service_name']) ?></td>
                                                        <td>
                                                            <?= date('d.m.Y', strtotime($booking['start_date'])) ?> - 
                                                            <?= date('d.m.Y', strtotime($booking['end_date'])) ?>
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
                                                        <td>
                                                            <?= $booking['total_price'] ? number_format($booking['total_price'], 0, ',', ' ') . ' ₽' : '-' ?>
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

    <script src="../js/bootstrap.bundle.min.js"></script>
    <script>
    // Превью фото при выборе файла
    document.getElementById('photo_input')?.addEventListener('change', function(e) {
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
    document.getElementById('delete_photo')?.addEventListener('change', function(e) {
        const fileInput = document.getElementById('photo_input');
        if (this.checked) {
            fileInput.disabled = true;
            document.getElementById('photo_preview').style.display = 'none';
        } else {
            fileInput.disabled = false;
        }
    });
    </script>
</body>
</html>