<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Проверяем не запущена ли уже сессия
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Подключение конфигурации базы данных
try {
    include 'includes/functions.php';
    include 'includes/config.php';
    include 'includes/auth.php';
} catch (Exception $e) {
    die("Ошибка подключения к базе данных: " . $e->getMessage());
}

$action = $_GET['action'] ?? 'login';
$message = '';

// Если есть сообщение об успешной регистрации
if (isset($_SESSION['registration_success'])) {
    $message = '<div class="alert alert-success">Регистрация успешна! Теперь вы можете войти.</div>';
    unset($_SESSION['registration_success']);
}

// Обработка форм регистрации и входа
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'register') {
        // Регистрация нового пользователя
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $full_name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        // Валидация данных
        if ($password !== $confirm_password) {
            $message = '<div class="alert alert-danger">Пароли не совпадают</div>';
        } elseif (strlen($password) < 6) {
            $message = '<div class="alert alert-danger">Пароль должен содержать минимум 6 символов</div>';
        } else {
            try {
                // Проверяем существование пользователя
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
                $stmt->execute([$email, $username]);
                
                if ($stmt->fetch()) {
                    $message = '<div class="alert alert-danger">Пользователь с таким email или логином уже существует</div>';
                } else {
                    // Хешируем пароль и создаем пользователя
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, password, full_name, phone, is_verified) VALUES (?, ?, ?, ?, ?, TRUE)");
                    $stmt->execute([$username, $email, $hashed_password, $full_name, $phone]);
                    
                    $_SESSION['registration_success'] = true;
                    header('Location: account.php?action=login');
                    exit;
                }
            } catch(PDOException $e) {
                $message = '<div class="alert alert-danger">Ошибка регистрации: ' . $e->getMessage() . '</div>';
            }
        }

    } elseif ($action === 'login') {
        // Вход пользователя
        $login = trim($_POST['login'] ?? '');
        $password = $_POST['password'] ?? '';
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$login, $login]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                // Успешный вход
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['role'] = $user['role'] ?? 'user';
                $_SESSION['user_photo'] = $user['photo'] ?? null;
                
                // Перенаправляем в личный кабинет
                header('Location: account.php');
                exit;
            } else {
                $message = '<div class="alert alert-danger">Неверный логин или пароль</div>';
            }
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger">Ошибка входа: ' . $e->getMessage() . '</div>';
        }
    }
}


// Обработка привязки Telegram аккаунта - ВЫНЕСЕНА ОТДЕЛЬНО
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'connect_telegram') {
    // Получаем user_id из сессии
    $current_user_id = $_SESSION['user_id'] ?? null;
    
    if (!$current_user_id) {
        $message = '<div class="alert alert-danger">Ошибка: пользователь не авторизован</div>';
    } else {
        // Генерируем уникальный код
        $telegram_code = substr(md5(uniqid()), 0, 8);
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET telegram_code = ?, telegram_code_created = NOW() WHERE id = ?");
            $stmt->execute([$telegram_code, $current_user_id]);
            
            $message = '<div class="alert alert-info">Код для привязки Telegram сгенерирован!</div>';
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger">Ошибка при генерации кода: ' . $e->getMessage() . '</div>';
        }
    }
}

// ... остальной код ...


// Если пользователь не авторизован, показываем формы входа/регистрации
if (!isset($_SESSION['user_id'])) {
    include 'includes/header.php';
    ?>
    
    <section class="py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="card shadow">
                        <div class="card-body p-5">
                            
                            <?php if ($action === 'register'): ?>
                            
                            <!-- Форма регистрации -->
                            <h2 class="text-center mb-4">Регистрация</h2>
                            <?php echo $message; ?>
                            
                            <form method="POST">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Имя пользователя *</label>
                                        <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">ФИО *</label>
                                        <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Email *</label>
                                        <input type="email" class="form-control" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Телефон</label>
                                        <input type="tel" class="form-control" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Пароль *</label>
                                        <input type="password" class="form-control" name="password" required minlength="6">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Подтверждение пароля *</label>
                                        <input type="password" class="form-control" name="confirm_password" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary w-100 btn-lg">Зарегистрироваться</button>
                                    </div>
                                    
                                    <div class="col-12 text-center">
                                        <p class="mb-0">Уже есть аккаунт? <a href="account.php?action=login" class="text-decoration-none">Войти</a></p>
                                    </div>
                                </div>
                            </form>
                            
                            <?php else: ?>
                            
                            <!-- Форма входа -->
                            <h2 class="text-center mb-4">Вход в систему</h2>
                            <?php echo $message; ?>
                            
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Email или логин *</label>
                                    <input type="text" class="form-control" name="login" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Пароль *</label>
                                    <input type="password" class="form-control" name="password" required>
                                </div>
                                
                                <div class="mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember">
                                    <label class="form-check-label" for="remember">Запомнить меня</label>
                                </div>
                                
                                <div class="mb-4">
                                    <button type="submit" class="btn btn-primary w-100 btn-lg">Войти</button>
                                </div>
                                
                                <div class="text-center">
                                    <p class="mb-0">
                                        Нет аккаунта? <a href="account.php?action=register" class="text-decoration-none">Зарегистрироваться</a>
                                    </p>
                                </div>
                            </form>

                            
                            
                            <?php endif; ?>
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php
    include 'includes/footer.php';
    exit;
}



// Код для авторизованных пользователей (личный кабинет)
$user_id = $_SESSION['user_id'];

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Обновляем фото в сессии если его нет или оно устарело
if (empty($_SESSION['user_photo']) && !empty($user['photo'])) {
    $_SESSION['user_photo'] = $user['photo'];
}

// Получаем данные пользователя
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Получаем питомцев пользователя
$pets_stmt = $pdo->prepare("SELECT * FROM pets WHERE user_id = ?");
$pets_stmt->execute([$user_id]);
$pets = $pets_stmt->fetchAll();

// Получаем бронирования пользователя
$bookings_stmt = $pdo->prepare("
    SELECT b.*, s.name as service_name, p.name as pet_name 
    FROM bookings b 
    LEFT JOIN services s ON b.service_id = s.id 
    LEFT JOIN pets p ON b.pet_id = p.id 
    WHERE b.user_id = ? 
    ORDER BY b.created_at DESC
");
$bookings_stmt->execute([$user_id]);
$bookings = $bookings_stmt->fetchAll();

// Обработка добавления питомца
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add_pet') {
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $breed = trim($_POST['breed']);
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $weight = !empty($_POST['weight']) ? (float)$_POST['weight'] : null;
    $special_notes = trim($_POST['special_notes']);
    
    // Валидация обязательных полей
    if (empty($name) || empty($type)) {
        $message = '<div class="alert alert-danger">Заполните обязательные поля: имя и вид питомца</div>';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO pets (user_id, name, type, breed, age, weight, special_notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $name, $type, $breed, $age, $weight, $special_notes]);
            
            $message = '<div class="alert alert-success">Питомец успешно добавлен!</div>';
            header('Location: account.php?action=pets');
            exit;
        } catch(PDOException $e) {
            $message = '<div class="alert alert-danger">Ошибка при добавлении питомца: ' . $e->getMessage() . '</div>';
        }
    }
}

// Обработка обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'profile') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    try {
        // Получаем текущее фото
        $stmt = $pdo->prepare("SELECT photo FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $current_user = $stmt->fetch();
        $current_photo = $current_user['photo'];
        
        $photo_path = $current_photo;
        
        // Обработка удаления фото
        if (isset($_POST['delete_photo']) && $current_photo) {
            deleteOldPhoto($current_photo);
            $photo_path = null;
            $_SESSION['user_photo'] = null;
        }
        
        // Обработка загрузки нового фото
if ($_FILES['photo']['error'] === UPLOAD_ERR_OK) {
    // Удаляем старое фото если есть
    if ($current_photo) {
        deleteOldPhoto($current_photo);
    }
    
    $photo_path = uploadPhoto($_FILES['photo'], 'users');
    $_SESSION['user_photo'] = $photo_path; // ОБНОВЛЯЕМ СЕССИЮ
}
        
        // Обновляем профиль
        $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, address = ?, photo = ? WHERE id = ?");
        $stmt->execute([$full_name, $phone, $address, $photo_path, $user_id]);
        
        $_SESSION['full_name'] = $full_name;
        $message = '<div class="alert alert-success">Профиль успешно обновлен!</div>';
        
    } catch(PDOException $e) {
        $message = '<div class="alert alert-danger">Ошибка при обновлении профиля: ' . $e->getMessage() . '</div>';
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Ошибка загрузки фото: ' . $e->getMessage() . '</div>';
    }
}

// Подключаем header для авторизованных пользователей
include 'includes/header.php';

// Показываем сообщения если есть
if ($message) {
    echo $message;
}
?>

<div class="container-fluid py-4">
    <div class="row">
        <!-- Боковая панель -->
        <div class="col-lg-3">
            <div class="card shadow-sm">
                <div class="card-body">
                    
    
   <div class="text-center mb-4">
    <?php 
    $user_photo_path = getPhotoPath($user['photo'], 'frontend');
    $photo_exists = $user_photo_path && file_exists(ltrim($user_photo_path, '/'));
    ?>
    
    <?php if ($photo_exists): ?>
        <img src="<?= $user_photo_path ?>" alt="<?= htmlspecialchars($user['full_name']) ?>" class="rounded-circle mb-3" style="width: 80px; height: 80px; object-fit: cover;">
    <?php else: ?>
        <div class="bg-primary rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
            <i class="fas fa-user fa-2x text-white"></i>
        </div>
    <?php endif; ?>
    
    <h5 class="mt-3 mb-1"><?= htmlspecialchars($user['full_name']) ?></h5>
    <p class="text-muted mb-0"><?= htmlspecialchars($user['email']) ?></p>
    <?php if ($user['telegram_chat_id']): ?>
        <span class="badge bg-success mt-1"><i class="fab fa-telegram me-1"></i>Telegram подключен</span>
    <?php else: ?>
        <span class="badge bg-secondary mt-1"><i class="fab fa-telegram me-1"></i>Telegram не подключен</span>
    <?php endif; ?>
    <?php if ($user['role'] === 'admin'): ?>
        <span class="badge bg-danger mt-1">Администратор</span>
    <?php endif; ?>
</div>
                    
                    <nav class="nav flex-column">
                        <a class="nav-link <?= $action === 'dashboard' ? 'active' : '' ?>" href="account.php">
                            <i class="fas fa-tachometer-alt me-2"></i>Обзор
                        </a>
                        <a class="nav-link <?= $action === 'profile' ? 'active' : '' ?>" href="account.php?action=profile">
                            <i class="fas fa-user-edit me-2"></i>Профиль
                        </a>
                        <a class="nav-link <?= $action === 'pets' ? 'active' : '' ?>" href="account.php?action=pets">
                            <i class="fas fa-paw me-2"></i>Мои питомцы
                        </a>
                         <a class="nav-link <?= $action === 'connect_telegram' ? 'active' : '' ?>" href="account.php?action=connect_telegram">
        <i class="fab fa-telegram me-2"></i>Привязать Telegram
    </a>
                        <a class="nav-link <?= $action === 'bookings' ? 'active' : '' ?>" href="account.php?action=bookings">
                            <i class="fas fa-calendar-check me-2"></i>Бронирования
                        </a>
                        <?php if ($user['role'] === 'admin'): ?>
                            <a class="nav-link" href="admin/">
                                <i class="fas fa-cog me-2"></i>Админ-панель
                            </a>
                        <?php endif; ?>
                        <a class="nav-link text-danger" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i>Выйти
                        </a>
                    </nav>
                </div>
            </div>
        </div>
        
        <!-- Основной контент -->
        <div class="col-lg-9">
            
            <?php if ($action === 'dashboard' || $action === 'login'): ?>
            
            <!-- Дашборд -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="card-title">Обзор аккаунта</h4>
                    
                    <div class="row g-4 mt-3">
                        <div class="col-md-4">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4><?= count($pets) ?></h4>
                                            <p class="mb-0">Питомцев</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-paw fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h4><?= count($bookings) ?></h4>
                                            <p class="mb-0">Бронирований</p>
                                        </div>
                                        <div class="flex-shrink-0">
                                            <i class="fas fa-calendar-check fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-4">
    <div class="card bg-info text-white">
        <div class="card-body">
            <div class="d-flex align-items-center">
                <div class="flex-grow-1">
                    <h4><?= count(array_filter($bookings, function($b) { return $b['status'] === 'confirmed'; })) ?></h4>
                    <p class="mb-0">Активных</p>
                </div>
                <div class="flex-shrink-0">
                    <i class="fas fa-home fa-2x"></i>
                </div>
            </div>
        </div>
    </div>
</div>
                    </div>
                    
                    <!-- Быстрые действия -->
                    <div class="row mt-4">
                        <div class="col-md-6">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-plus-circle fa-3x text-primary mb-3"></i>
                                    <h5>Добавить питомца</h5>
                                    <p class="text-muted">Добавьте нового питомца для бронирования</p>
                                    <a href="account.php?action=add_pet" class="btn btn-primary">Добавить</a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card border-0 bg-light">
                                <div class="card-body text-center">
                                    <i class="fas fa-calendar-plus fa-3x text-success mb-3"></i>
                                    <h5>Забронировать</h5>
                                    <p class="text-muted">Забронируйте номер для вашего питомца</p>
                                    <a href="booking.php" class="btn btn-success">Забронировать</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Последние бронирования -->
                    <div class="mt-5">
                        <h5>Последние бронирования</h5>
                        <?php if ($bookings): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Питомец</th>
                                            <th>Услуга</th>
                                            <th>Даты</th>
                                            <th>Статус</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach(array_slice($bookings, 0, 5) as $booking): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($booking['pet_name']) ?></td>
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
                                                    <?= $booking['status'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (count($bookings) > 5): ?>
                                <div class="text-center">
                                    <a href="account.php?action=bookings" class="btn btn-outline-primary">Все бронирования</a>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                                <h5>Бронирований нет</h5>
                                <p class="text-muted">У вас пока нет забронированных номеров</p>
                                <a href="booking.php" class="btn btn-primary">Забронировать номер</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php elseif ($action === 'profile'): ?>

<!-- Редактирование профиля -->
<div class="card shadow-sm">
    <div class="card-body">
        <h4 class="card-title">Редактирование профиля</h4>
        
        <form method="POST" enctype="multipart/form-data">
            <div class="row g-3">
                <!-- Блок с фото профиля -->
                <div class="col-12">
    <label class="form-label">Фото профиля</label>
    <div class="d-flex align-items-center mb-3">
        <?php 
        $current_photo_path = getPhotoPath($user['photo'], 'frontend');
        $current_photo_exists = checkPhotoExists($user['photo'], 'frontend');
        ?>
        
        <?php if (!empty($current_photo_path) && $current_photo_exists): ?>
            <img src="<?= $current_photo_path ?>" alt="Фото профиля" class="rounded-circle me-3" style="width: 80px; height: 80px; object-fit: cover;">
        <?php else: ?>
            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 80px; height: 80px;">
                <i class="fas fa-user fa-2x text-white"></i>
            </div>
        <?php endif; ?>
        <div>
            <input type="file" class="form-control" name="photo" accept="image/*">
            <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
            <?php if ($user['photo'] && $current_photo_exists): ?>
                <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox" name="delete_photo" id="delete_photo">
                    <label class="form-check-label" for="delete_photo">Удалить текущее фото</label>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
                
                <div class="col-md-6">
                    <label class="form-label">ФИО</label>
                    <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                    <small class="text-muted">Email нельзя изменить</small>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Телефон</label>
                    <input type="tel" class="form-control" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Логин</label>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" disabled>
                </div>
                
                <div class="col-12">
                    <label class="form-label">Адрес</label>
                    <textarea class="form-control" name="address" rows="3"><?= htmlspecialchars($user['address'] ?? '') ?></textarea>
                </div>
                
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                    <a href="account.php" class="btn btn-secondary">Отмена</a>
                </div>
            </div>
        </form>
    </div>
</div>
            </div>
            
            <?php elseif ($action === 'pets'): ?>
            
            <!-- Мои питомцы -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4 class="card-title mb-0">Мои питомцы</h4>
                        <a href="account.php?action=add_pet" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Добавить питомца
                        </a>
                    </div>
                    
                    <?php if ($pets): ?>
    <div class="row g-4">
        <?php foreach($pets as $pet): ?>
        <div class="col-md-6 col-lg-4">
            <div class="card pet-card card-hover h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex align-items-start">
                        <div class="flex-shrink-0">
                            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 60px; height: 60px;">
                                <i class="fas fa-<?= 
                                    $pet['type'] === 'dog' ? 'dog' : 
                                    ($pet['type'] === 'cat' ? 'cat' : 
                                    ($pet['type'] === 'bird' ? 'dove' : 'paw'))
                                ?> fa-2x text-white"></i>
                            </div>
                        </div>
                        <div class="flex-grow-1 ms-3 d-flex flex-column">
                            <h5 class="mb-1"><?= htmlspecialchars($pet['name']) ?></h5>
                            <p class="text-muted mb-1">
                                <?= ucfirst($pet['type']) ?> 
                                <?= $pet['breed'] ? '• ' . htmlspecialchars($pet['breed']) : '' ?>
                            </p>
                            <p class="mb-1">
                                <?= $pet['age'] ? $pet['age'] . ' лет' : '' ?>
                                <?= $pet['weight'] ? '• ' . $pet['weight'] . ' кг' : '' ?>
                            </p>
                            <?php if ($pet['special_notes']): ?>
                                <div class="mt-auto pt-2">
                                    <p class="text-muted small mb-0 line-clamp-2">
                                        <?= htmlspecialchars($pet['special_notes']) ?>
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="mt-auto"></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-paw fa-3x text-muted mb-3"></i>
                            <h5>Питомцы не добавлены</h5>
                            <p class="text-muted">Добавьте ваших питомцев для быстрого бронирования</p>
                            <a href="account.php?action=add_pet" class="btn btn-primary">Добавить первого питомца</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php elseif ($action === 'add_pet'): ?>

<!-- Добавление питомца -->
<div class="card shadow-sm">
    <div class="card-body">
        <h4 class="card-title">Добавить питомца</h4>
        
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Имя питомца *</label>
                    <input type="text" class="form-control" name="name" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Вид *</label>
                    <select class="form-select" name="type" required>
                        <option value="">Выберите вид...</option>
                        <option value="dog">Собака</option>
                        <option value="cat">Кошка</option>
                        <option value="bird">Птица</option>
                        <option value="rabbit">Кролик</option>
                        <option value="other">Другое</option>
                    </select>
                </div>
                
                <div class="col-md-6">
                    <label class="form-label">Порода</label>
                    <input type="text" class="form-control" name="breed" placeholder="Не обязательно">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Возраст (лет)</label>
                    <input type="number" class="form-control" name="age" min="0" max="50" placeholder="Не обязательно">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Вес (кг)</label>
                    <input type="number" class="form-control" name="weight" step="0.1" min="0" placeholder="Не обязательно">
                </div>
                
                <div class="col-12">
                    <label class="form-label">Особые примечания</label>
                    <textarea class="form-control" name="special_notes" rows="3" placeholder="Аллергии, особенности поведения, медицинские показания... (не обязательно)"></textarea>
                </div>
                
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">Добавить питомца</button>
                    <a href="account.php?action=pets" class="btn btn-secondary">Отмена</a>
                </div>
            </div>
        </form>
    </div>
</div>
            
<?php elseif ($action === 'connect_telegram'): ?>

<!-- Привязка Telegram аккаунта -->
<div class="card shadow-sm">
    <div class="card-body">
        <h4 class="card-title">Привязка Telegram аккаунта</h4>
        
        <?php
        // Получаем текущий код пользователя
        $stmt = $pdo->prepare("SELECT telegram_chat_id, telegram_code FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_data = $stmt->fetch();
        
        $telegram_connected = !empty($user_data['telegram_chat_id']);
        $current_code = $user_data['telegram_code'];
        ?>
        
        <?php if ($telegram_connected): ?>
            <div class="alert alert-success">
                <h5><i class="fab fa-telegram me-2"></i>Telegram аккаунт привязан!</h5>
                <p class="mb-0">Вы будете получать уведомления о статусе ваших бронирований.</p>
            </div>
            
            <div class="text-center py-4">
                <i class="fab fa-telegram fa-4x text-primary mb-3"></i>
                <h5>Аккаунт подключен</h5>
                <p class="text-muted">Телеграм аккаунт успешно привязан к вашему профилю</p>
            </div>
            
        <?php else: ?>
            <div class="alert alert-info">
                <h5><i class="fab fa-telegram me-2"></i>Привяжите Telegram для уведомлений</h5>
                <p class="mb-0">Получайте мгновенные уведомления о статусе бронирований прямо в Telegram.</p>
            </div>
            
            <?php if ($current_code): ?>
                <div class="card border-primary">
                    <div class="card-body">
                        <h5 class="text-primary">Код для привязки сгенерирован!</h5>
                        <p>Для привязки Telegram:</p>
                        <ol>
                            <li>Найдите нашего бота: <strong>@RainbowShelterBot</strong></li>
                            <li>Отправьте ему команду: 
                                <code class="bg-light p-2 rounded d-inline-block mt-1">/start <?= $current_code ?></code>
                            </li>
                            <li>Бот автоматически привяжется к вашему аккаунту</li>
                        </ol>
                        
                        <div class="mt-4 p-3 bg-light rounded">
                            <h6>Ваш код привязки:</h6>
                            <div class="text-center">
                                <span class="display-6 text-primary font-monospace"><?= $current_code ?></span>
                            </div>
                            <p class="text-muted small mt-2 mb-0">Код действителен в течение 24 часов</p>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center py-4">
                    <i class="fab fa-telegram fa-4x text-muted mb-3"></i>
                    <h5>Привяжите Telegram</h5>
                    <p class="text-muted">Получайте уведомления о статусе бронирований</p>
                    
                    <form method="POST">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fab fa-telegram me-2"></i>Сгенерировать код привязки
                        </button>
                    </form>
                    
                    <div class="mt-4 p-3 bg-light rounded text-start">
                        <h6>Как это работает:</h6>
                        <ol class="mb-0">
                            <li>Нажмите кнопку выше чтобы получить код</li>
                            <li>Найдите нашего бота в Telegram</li>
                            <li>Отправьте боту команду с вашим кодом</li>
                            <li>Аккаунт будет автоматически привязан</li>
                        </ol>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <div class="mt-4">
            <a href="account.php" class="btn btn-secondary">Назад в кабинет</a>
        </div>
    </div>
</div>



            <?php elseif ($action === 'bookings'): ?>
            
            <!-- Бронирования -->
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="card-title">Мои бронирования</h4>
                    
                    <?php if ($bookings): ?>
                        <div class="table-responsive">
                            <table class="table table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Питомец</th>
            <th>Услуга</th>
            <th>Даты</th>
            <th>Пожелания</th>
            <th>Стоимость</th>
            <th>Статус</th>
            <th>Действия</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($bookings as $booking): ?>
        <tr>
            <td>#<?= $booking['id'] ?></td>
            <td><?= htmlspecialchars($booking['pet_name']) ?></td>
            <td><?= htmlspecialchars($booking['service_name']) ?></td>
            <td>
                <?= date('d.m.Y', strtotime($booking['start_date'])) ?> - 
                <?= date('d.m.Y', strtotime($booking['end_date'])) ?>
            </td>
            <td>
                <?php if (!empty($booking['special_requests'])): ?>
                    <button type="button" class="btn btn-sm btn-outline-info" 
                            data-bs-toggle="popover" 
                            data-bs-title="Особые пожелания" 
                            data-bs-content="<?= htmlspecialchars($booking['special_requests']) ?>">
                        <i class="fas fa-eye"></i>
                    </button>
                <?php else: ?>
                    <span class="text-muted">-</span>
                <?php endif; ?>
            </td>
            <td>
                <?= $booking['total_price'] ? number_format($booking['total_price'], 0, ',', ' ') . ' ₽' : 'Расчет' ?>
            </td>
            <td>
                <span class="badge bg-<?= 
                    $booking['status'] === 'confirmed' ? 'success' : 
                    ($booking['status'] === 'pending' ? 'warning' : 
                    ($booking['status'] === 'completed' ? 'info' : 'secondary')) 
                ?>">
                    <?= $booking['status'] ?>
                </span>
            </td>
            <td>
                <?php if ($booking['status'] === 'pending'): ?>
                    <a href="cancel_booking.php?id=<?= $booking['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Отменить бронирование?')">Отменить</a>
                <?php else: ?>
                    <span class="text-muted">-</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                            <h5>Бронирования не найдены</h5>
                            <p class="text-muted">У вас пока нет забронированных номеров</p>
                            <a href="booking.php" class="btn btn-primary">Забронировать номер</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
<?php endif; ?>
            
        </div>
    </div>
</div>

<script>
// Активация popover для просмотра пожеланий
document.addEventListener('DOMContentLoaded', function() {
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl)
    })
});
</script>

<?php include 'includes/footer.php'; ?>