<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'functions.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Радужный приют - Гостиница для домашних питомцев</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Навигация -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">
                <i class="fas fa-paw me-2"></i>Радужный приют
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item"><a class="nav-link" href="index.php">Главная</a></li>
                    <li class="nav-item"><a class="nav-link" href="services.php">Услуги</a></li>
                    <li class="nav-item"><a class="nav-link" href="gallery.php">Галерея</a></li>
                    <li class="nav-item"><a class="nav-link" href="booking.php">Бронирование</a></li>
                    <li class="nav-item"><a class="nav-link" href="employees.php">О нас</a></li>
                    <li class="nav-item"><a class="nav-link" href="blog.php">Блог</a></li>
                </ul>
                <div class="navbar-nav">
    <?php if(isset($_SESSION['user_id'])): ?>
    <div class="nav-item dropdown">
    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown">
        <?php 
        $user_photo = $_SESSION['user_photo'] ?? null;
        
        // ДЕБАГ: для проверки что хранится в сессии
        // var_dump($user_photo);
        
        $user_photo_path = getPhotoPath($user['photo'], 'admin');
$photo_exists = checkPhotoExists($user['photo'], 'admin');
        ?>
        
        <?php if ($photo_exists && !empty($photo_path)): ?>
            <img src="<?= $user_photo_path ?>" 
                 alt="<?= htmlspecialchars($_SESSION['full_name'] ?? 'Пользователь') ?>" 
                 class="rounded-circle me-2" 
                 style="width: 32px; height: 32px; object-fit: cover;"
                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" 
                 style="width: 32px; height: 32px; display: none;">
                <i class="fas fa-user text-white" style="font-size: 0.8rem;"></i>
            </div>
        <?php else: ?>
            <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center me-2" 
                 style="width: 32px; height: 32px;">
                <i class="fas fa-user text-white" style="font-size: 0.8rem;"></i>
            </div>
        <?php endif; ?>
        
        <span><?= htmlspecialchars($_SESSION['full_name'] ?? 'Пользователь') ?></span>
        
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <span class="badge bg-danger ms-1">Admin</span>
        <?php endif; ?>
    </a>
    <ul class="dropdown-menu">
        <li><a class="dropdown-item" href="account.php"><i class="fas fa-tachometer-alt me-2"></i>Личный кабинет</a></li>
        <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
            <li><a class="dropdown-item" href="admin/"><i class="fas fa-cog me-2"></i>Админ-панель</a></li>
        <?php endif; ?>
        <li><a class="dropdown-item" href="account.php?action=bookings"><i class="fas fa-calendar-check me-2"></i>Мои бронирования</a></li>
        <li><hr class="dropdown-divider"></li>
        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Выйти</a></li>
    </ul>
</div>
    <?php else: ?>
        <a class="nav-link" href="account.php?action=login"><i class="fas fa-sign-in-alt me-1"></i>Войти</a>
        <a class="nav-link" href="account.php?action=register"><i class="fas fa-user-plus me-1"></i>Регистрация</a>
    <?php endif; ?>
</div>
            </div>
        </div>
    </nav>
    <div style="padding-top: 76px;"><!-- Отступ для фиксированной навигации --></div>

    