<!-- Sidebar -->
<style>
        .admin-sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: white;
        }
        .admin-sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 0;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
        }
    </style>

<div class="col-lg-2 admin-sidebar px-0">
    <div class="p-4">
        <h4 class="text-white mb-4">
            <i class="fas fa-cog me-2"></i>Админ-панель
        </h4>
        
        <nav class="nav flex-column">
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>" href="index.php">
                <i class="fas fa-tachometer-alt me-2"></i>Дашборд
            </a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : '' ?>" href="bookings.php">
                <i class="fas fa-calendar-check me-2"></i>Бронирования
            </a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>" href="users.php">
                <i class="fas fa-users me-2"></i>Пользователи
            </a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'pets.php' ? 'active' : '' ?>" href="pets.php">
                <i class="fas fa-paw me-2"></i>Питомцы
            </a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'services.php' ? 'active' : '' ?>" href="services.php">
                <i class="fas fa-concierge-bell me-2"></i>Услуги
            </a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'gallery.php' ? 'active' : '' ?>" href="gallery.php">
    <i class="fas fa-images me-2"></i>Галерея
</a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'employees.php' ? 'active' : '' ?>" href="employees.php">
                <i class="fas fa-user-tie me-2"></i>Сотрудники
            </a>
            <a class="nav-link <?= basename($_SERVER['PHP_SELF']) == 'blog.php' ? 'active' : '' ?>" href="blog.php">
                <i class="fas fa-blog me-2"></i>Блог
            </a>
                <hr class="my-3">
            <a class="nav-link" href="../index.php">
                <i class="fas fa-home me-2"></i>На сайт
            </a>
            <a class="nav-link" href="../logout.php">
                <i class="fas fa-sign-out-alt me-2"></i>Выйти
            </a>
        </nav>
    </div>
</div>