<?php
include 'includes/header.php';
include 'includes/config.php';

// Получаем основные услуги (номера) и дополнительные услуги
$stmt = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY is_popular DESC, price ASC");
$all_services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Разделяем на основные (номера) и дополнительные
$main_services = array_filter($all_services, function($service) {
    return stripos($service['name'], 'номер') !== false || 
           stripos($service['name'], 'апартамент') !== false ||
           stripos($service['name'], 'люкс') !== false ||
           stripos($service['name'], 'стандарт') !== false ||
           stripos($service['name'], 'vip') !== false;
});

$additional_services = array_filter($all_services, function($service) use ($main_services) {
    return !in_array($service, $main_services);
});

// Если не нашли по ключевым словам, берем первые 3 как основные
if (empty($main_services) && count($all_services) > 0) {
    $main_services = array_slice($all_services, 0, 3);
    $additional_services = array_slice($all_services, 3);
}

// Получаем отзывы для услуг
$reviews_stmt = $pdo->query("
    SELECT r.*, s.name as service_name 
    FROM reviews r 
    LEFT JOIN services s ON r.service_id = s.id 
    WHERE r.approved = 1 
    ORDER BY r.created_at DESC 
    LIMIT 6
");
$reviews = $reviews_stmt->fetchAll(PDO::FETCH_ASSOC);

// Считаем статистику
$stats_stmt = $pdo->query("
    SELECT 
        COUNT(*) as total_bookings,
        (SELECT COUNT(*) FROM pets) as total_pets,
        (SELECT COUNT(*) FROM users WHERE role = 'user') as happy_clients
    FROM bookings 
    WHERE status = 'completed'
");
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
?>

<section class="py-5">
    <div class="container">
        <!-- Статистика вверху -->
        <div class="row mb-5">
            <div class="col-12">
                <div class="bg-light rounded-3 p-4 shadow-sm">
                    <div class="row text-center">
                        <div class="col-md-4">
                            <div class="stat-item">
                                <h3 class="text-primary fw-bold"><?= number_format($stats['total_bookings'] ?? 500, 0, ',', ' ') ?>+</h3>
                                <p class="text-muted mb-0">Успешных бронирований</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-item">
                                <h3 class="text-primary fw-bold"><?= number_format($stats['total_pets'] ?? 300, 0, ',', ' ') ?>+</h3>
                                <p class="text-muted mb-0">Довольных питомцев</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stat-item">
                                <h3 class="text-primary fw-bold"><?= number_format($stats['happy_clients'] ?? 250, 0, ',', ' ') ?>+</h3>
                                <p class="text-muted mb-0">Счастливых клиентов</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row text-center mb-5">
            <div class="col">
                <h2 class="display-5 fw-bold">Наши услуги</h2>
                <p class="lead">Комплексный уход для ваших питомцев</p>
            </div>
        </div>
        
        <!-- Основные услуги (номера) - всегда видны -->
        <div class="row g-4 mb-5">
            <?php foreach($main_services as $service): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card service-card shadow card-hover h-100">
                    <!-- Бейдж популярности -->
                    <?php if($service['is_popular']): ?>
                    <div class="position-absolute top-0 start-50 translate-middle mt-2">
                        <span class="badge bg-warning text-dark px-3 py-2">
                            <i class="fas fa-star me-1"></i>Популярно
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Изображение услуги -->
                    <?php if($service['image']): ?>
                    <div class="service-image-container">
                        <img src="<?= $service['image'] ?>" class="card-img-top service-image" alt="<?= htmlspecialchars($service['name']) ?>">
                    </div>
                    <?php endif; ?>
                    
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <div class="feature-icon">
                                <i class="fas fa-<?= htmlspecialchars($service['icon'] ?? 'paw') ?> fa-2x"></i>
                            </div>
                        </div>
                        <h4 class="text-center mb-3"><?= htmlspecialchars($service['name']) ?></h4>
                        <p class="text-muted text-center mb-4"><?= htmlspecialchars($service['description']) ?></p>
                        
                        <!-- Включенные опции -->
                        <?php if(!empty($service['features'])): ?>
                        <div class="service-features mb-4">
                            <?php 
                            $features = explode(',', $service['features']);
                            foreach(array_slice($features, 0, 3) as $feature): 
                                if(trim($feature)):
                            ?>
                            <div class="d-flex align-items-center mb-2">
                                <i class="fas fa-check text-success me-2"></i>
                                <small><?= htmlspecialchars(trim($feature)) ?></small>
                            </div>
                            <?php 
                                endif;
                            endforeach; 
                            ?>
                            <?php if(count($features) > 3): ?>
                            <div class="text-center">
                                <small class="text-muted">+ ещё <?= count($features) - 3 ?> опций</small>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="service-meta mb-3">
                            <div class="row text-center">
                                <div class="col-6">
                                    <small class="text-muted d-block">Длительность</small>
                                    <strong><?= $service['duration'] ?> суток</strong>
                                </div>
                                <div class="col-6">
                                    <small class="text-muted d-block">Макс. питомцев</small>
                                    <strong><?= $service['max_pets'] ?? 1 ?></strong>
                                </div>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="h5 text-primary mb-0"><?= number_format($service['price'], 0, ',', ' ') ?> ₽</span>
                            <span class="text-muted">/ сутки</span>
                        </div>
                        
                        <div class="text-center mt-4">
                            <a href="booking.php?service=<?= $service['id'] ?>" class="btn btn-primary px-4">
                                <i class="fas fa-calendar-check me-2"></i>Забронировать
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Дополнительные услуги с аккордеоном -->
        <?php if(!empty($additional_services)): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="text-center mb-4">
                    <button class="btn btn-outline-primary btn-lg" type="button" data-bs-toggle="collapse" data-bs-target="#additionalServices" aria-expanded="false" aria-controls="additionalServices">
                        <i class="fas fa-chevron-down me-2"></i>
                        Ещё больше услуг
                        <span class="badge bg-primary ms-2"><?= count($additional_services) ?></span>
                    </button>
                </div>

                <div class="collapse" id="additionalServices">
                    <div class="card shadow">
                        <div class="card-body p-4">
                            <h4 class="text-center mb-4">Дополнительные услуги</h4>
                            <div class="row g-4">
                                <?php foreach($additional_services as $service): ?>
                                <div class="col-lg-6">
                                    <div class="card additional-service-card h-100">
                                        <div class="card-body">
                                            <div class="row align-items-center">
                                                <div class="col-auto">
                                                    <div class="feature-icon-sm">
                                                        <i class="fas fa-<?= htmlspecialchars($service['icon'] ?? 'paw') ?>"></i>
                                                    </div>
                                                </div>
                                                <div class="col">
                                                    <h5 class="mb-1"><?= htmlspecialchars($service['name']) ?></h5>
                                                    <p class="text-muted mb-2 small"><?= htmlspecialchars($service['description']) ?></p>
                                                    
                                                    <?php if(!empty($service['features'])): ?>
                                                    <div class="mb-2">
                                                        <?php 
                                                        $features = explode(',', $service['features']);
                                                        foreach(array_slice($features, 0, 2) as $feature): 
                                                            if(trim($feature)):
                                                        ?>
                                                        <span class="badge bg-light text-dark border me-1 mb-1">
                                                            <i class="fas fa-check text-success me-1"></i><?= htmlspecialchars(trim($feature)) ?>
                                                        </span>
                                                        <?php 
                                                            endif;
                                                        endforeach; 
                                                        ?>
                                                    </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <div>
                                                            <span class="h6 text-primary mb-0"><?= number_format($service['price'], 0, ',', ' ') ?> ₽</span>
                                                            <small class="text-muted">/ <?= $service['duration'] ?> суток</small>
                                                        </div>
                                                        <a href="booking.php?service=<?= $service['id'] ?>" class="btn btn-outline-primary btn-sm">
                                                            <i class="fas fa-calendar-check me-1"></i>Забронировать
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Сравнение услуг -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <h3 class="text-center mb-5">Сравнение услуг</h3>
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Услуга</th>
                                        <th>Стандартный номер</th>
                                        <th>Люкс номер</th>
                                        <th>VIP апартаменты</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>Стоимость (сутки)</strong></td>
                                        <td class="text-success fw-bold">1 500 ₽</td>
                                        <td class="text-success fw-bold">2 500 ₽</td>
                                        <td class="text-success fw-bold">3 500 ₽</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Площадь номера</strong></td>
                                        <td>8 м²</td>
                                        <td>12 м²</td>
                                        <td>20 м²</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Выгул</strong></td>
                                        <td>3 раза в день</td>
                                        <td>4 раза в день</td>
                                        <td>5 раз в день</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Фотоотчеты</strong></td>
                                        <td>1 раз в день</td>
                                        <td>2 раза в день</td>
                                        <td>3 раза в день</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Видеонаблюдение</strong></td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                    </tr>
                                    <tr>
                                        <td><strong>Индивидуальные игры</strong></td>
                                        <td><i class="fas fa-times text-muted"></i></td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                    </tr>
                                    <tr>
                                        <td><strong>SPA процедуры</strong></td>
                                        <td><i class="fas fa-times text-muted"></i></td>
                                        <td><i class="fas fa-times text-muted"></i></td>
                                        <td><i class="fas fa-check text-success"></i></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FAQ секция -->
        <div class="row mt-5">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <h3 class="text-center mb-5">Частые вопросы</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="faq-item mb-4">
                                    <h5 class="text-primary">❓ Какие документы нужны для передержки?</h5>
                                    <p class="text-muted">Паспорт питомца с отметками о прививках и ваш документ удостоверяющий личность.</p>
                                </div>
                                <div class="faq-item mb-4">
                                    <h5 class="text-primary">❓ Можно ли срочно забронировать?</h5>
                                    <p class="text-muted">Да, срочное бронирование возможно за 2 часа до заселения при наличии свободных мест.</p>
                                </div>
                                <div class="faq-item mb-4">
                                    <h5 class="text-primary">❓ Что делать если питомец заболел?</h5>
                                    <p class="text-muted">У нас есть дежурный ветеринар 24/7. Мы сразу свяжемся с вами и окажем помощь.</p>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="faq-item mb-4">
                                    <h5 class="text-primary">❓ Что включено в стоимость?</h5>
                                    <p class="text-muted">Питание, прогулки, игры, фотоотчеты и круглосуточный уход.</p>
                                </div>
                                <div class="faq-item mb-4">
                                    <h5 class="text-primary">❓ Есть ли видеонаблюдение?</h5>
                                    <p class="text-muted">Да, в общих зонах установлены камеры для безопасности питомцев.</p>
                                </div>
                                <div class="faq-item mb-4">
                                    <h5 class="text-primary">❓ Можно ли привезти свои корма?</h5>
                                    <p class="text-muted">Конечно! Мы кормим питомцев по вашему расписанию и рациону.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Отзывы -->
        <?php if(!empty($reviews)): ?>
        <div class="row mt-5">
            <div class="col-12">
                <h3 class="text-center mb-4">Отзывы наших клиентов</h3>
                <div class="row g-4">
                    <?php foreach($reviews as $review): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card review-card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rating me-3">
                                        <?php for($i = 1; $i <= 5; $i++): ?>
                                            <i class="fas fa-star <?= $i <= $review['rating'] ? 'text-warning' : 'text-muted' ?>"></i>
                                        <?php endfor; ?>
                                    </div>
                                    <?php if(!empty($review['service_name'])): ?>
                                    <span class="badge bg-primary"><?= htmlspecialchars($review['service_name']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="mb-3">"<?= htmlspecialchars($review['comment']) ?>"</p>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar bg-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <span class="text-white fw-bold"><?= strtoupper(substr($review['author_name'] ?? 'Г', 0, 1)) ?></span>
                                    </div>
                                    <div>
                                        <h6 class="mb-0"><?= htmlspecialchars($review['author_name'] ?? 'Гость') ?></h6>
                                        <small class="text-muted"><?= date('d.m.Y', strtotime($review['created_at'])) ?></small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- Заглушка отзывов если нет в базе -->
        <div class="row mt-5">
            <div class="col-12">
                <h3 class="text-center mb-4">Отзывы наших клиентов</h3>
                <div class="row g-4">
                    <div class="col-lg-4 col-md-6">
                        <div class="card review-card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rating me-3">
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                    </div>
                                    <span class="badge bg-primary">Стандарт</span>
                                </div>
                                <p class="mb-3">"Оставили кота на 5 дней, очень переживали, но зря! Присылали фото, кот был доволен. Обязательно вернемся!"</p>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar bg-primary rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <span class="text-white fw-bold">М</span>
                                    </div>
                                    <div>
                                        <h6 class="mb-0">Марина</h6>
                                        <small class="text-muted">15.12.2024</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="card review-card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rating me-3">
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                    </div>
                                    <span class="badge bg-success">Комфорт</span>
                                </div>
                                <p class="mb-3">"Собака вернулась счастливая и ухоженная! Спасибо за профессионализм и заботу о нашем питомце."</p>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar bg-success rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <span class="text-white fw-bold">А</span>
                                    </div>
                                    <div>
                                        <h6 class="mb-0">Алексей</h6>
                                        <small class="text-muted">10.12.2024</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 col-md-6">
                        <div class="card review-card h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="rating me-3">
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-warning"></i>
                                        <i class="fas fa-star text-muted"></i>
                                    </div>
                                    <span class="badge bg-warning">Люкс</span>
                                </div>
                                <p class="mb-3">"Отличный сервис! Коту понравилось, нам тоже. Единственное - немного дороговато, но качество того стоит."</p>
                                <div class="d-flex align-items-center">
                                    <div class="user-avatar bg-warning rounded-circle me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                        <span class="text-white fw-bold">С</span>
                                    </div>
                                    <div>
                                        <h6 class="mb-0">Светлана</h6>
                                        <small class="text-muted">05.12.2024</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<style>
.service-card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
    border: none;
    border-radius: 15px;
    overflow: hidden;
}
.service-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 25px rgba(0,0,0,0.1) !important;
}
.additional-service-card {
    border: 1px solid #e9ecef;
    border-radius: 10px;
    transition: all 0.3s ease;
}
.additional-service-card:hover {
    border-color: #007bff;
    box-shadow: 0 2px 10px rgba(0,123,255,0.1);
}
.feature-icon {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto;
    color: white;
}
.feature-icon-sm {
    width: 50px;
    height: 50px;
    background: #f8f9fa;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #007bff;
    flex-shrink: 0;
}
.card-hover {
    transition: all 0.3s ease;
}
.stat-item {
    padding: 15px;
}
.review-card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    transition: transform 0.3s ease;
}
.review-card:hover {
    transform: translateY(-3px);
}
.faq-item {
    border-left: 3px solid #007bff;
    padding-left: 15px;
}
.rating {
    font-size: 0.9rem;
}
.service-image-container {
    height: 200px;
    overflow: hidden;
}
.service-image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.3s ease;
}
.service-card:hover .service-image {
    transform: scale(1.05);
}
.service-meta {
    border-top: 1px solid #e9ecef;
    border-bottom: 1px solid #e9ecef;
    padding: 15px 0;
    margin: 15px 0;
}
.service-features {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 10px;
}
.table th {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border: none;
}
.btn-more-services {
    background: linear-gradient(135deg, #007bff, #0056b3);
    color: white;
    border: none;
    padding: 12px 30px;
    font-size: 1.1rem;
    border-radius: 25px;
    transition: all 0.3s ease;
}
.btn-more-services:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(0,123,255,0.3);
}
</style>

<?php include 'includes/footer.php'; ?>