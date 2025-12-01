<?php
include 'includes/header.php';
include 'includes/config.php';
include 'includes/telegram_bot.php';

// Проверяем авторизацию
if (!isset($_SESSION['user_id'])) {
    header('Location: account.php?action=login');
    exit;
}

$user_id = $_SESSION['user_id'];

// Проверим существует ли пользователь
$check_user = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ?");
$check_user->execute([$user_id]);
$current_user = $check_user->fetch();

if (!$current_user) {
    error_log("ОШИБКА: Пользователь с ID $user_id не найден в базе!");
    header('Location: logout.php');
    exit;
}

// Получаем услуги с новыми полями
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY is_popular DESC, price ASC")->fetchAll();

// Получаем питомцев пользователя
$pets_stmt = $pdo->prepare("SELECT * FROM pets WHERE user_id = ?");
$pets_stmt->execute([$user_id]);
$user_pets = $pets_stmt->fetchAll();

// Получаем данные из GET для быстрого бронирования
$service_id = $_GET['service'] ?? '';
$checkin = $_GET['checkin'] ?? '';
$checkout = $_GET['checkout'] ?? '';

// Обработка формы бронирования
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pet_id = $_POST['pet_id'];
    $service_id = $_POST['service_id'];
    $start_date = $_POST['start_date'];
    $end_date = $_POST['end_date'];
    $special_requests = $_POST['special_requests'];
    
    try {
        // Получаем данные услуги
        $service_stmt = $pdo->prepare("SELECT price, name, max_pets FROM services WHERE id = ?");
        $service_stmt->execute([$service_id]);
        $service = $service_stmt->fetch();
        
        // Проверяем доступность дат
        $availability_stmt = $pdo->prepare("
            SELECT COUNT(*) as overlapping_bookings 
            FROM bookings 
            WHERE service_id = ? 
            AND status IN ('pending', 'confirmed')
            AND ((start_date BETWEEN ? AND ?) OR (end_date BETWEEN ? AND ?) OR (? BETWEEN start_date AND end_date))
        ");
        $availability_stmt->execute([$service_id, $start_date, $end_date, $start_date, $end_date, $start_date]);
        $overlapping = $availability_stmt->fetchColumn();
        
        if ($overlapping > 0) {
            echo "<script>showNotification('На выбранные даты услуга уже забронирована. Пожалуйста, выберите другие даты.', 'warning')</script>";
        } else {
            // Рассчитываем стоимость
            $start = new DateTime($start_date);
            $end = new DateTime($end_date);
            $days = $end->diff($start)->days;
            $total_price = $days * $service['price'];
            
            // Создаем бронирование
            $stmt = $pdo->prepare("INSERT INTO bookings (user_id, pet_id, service_id, start_date, end_date, special_requests, total_price, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $pet_id, $service_id, $start_date, $end_date, $special_requests, $total_price, $user_id]);
            $booking_id = $pdo->lastInsertId();
            
            // Получаем данные для уведомлений
            $user_stmt = $pdo->prepare("SELECT full_name, telegram_chat_id FROM users WHERE id = ?");
            $user_stmt->execute([$user_id]);
            $user = $user_stmt->fetch();
            
            $pet_stmt = $pdo->prepare("SELECT name FROM pets WHERE id = ?");
            $pet_stmt->execute([$pet_id]);
            $pet = $pet_stmt->fetch();
            
            $service_stmt = $pdo->prepare("SELECT name FROM services WHERE id = ?");
            $service_stmt->execute([$service_id]);
            $service_data = $service_stmt->fetch();
            
            $dates = date('d.m.Y', strtotime($start_date)) . ' - ' . date('d.m.Y', strtotime($end_date));
            $price_formatted = number_format($total_price, 0, ',', ' ') . ' ₽';
            
            // Отправляем уведомление админу в Telegram
            if (defined('TELEGRAM_BOT_TOKEN') && defined('ADMIN_CHAT_ID')) {
                $result = $telegramBot->sendBookingNotification(
                    ADMIN_CHAT_ID,
                    $booking_id,
                    $user['full_name'],
                    $pet['name'],
                    $service_data['name'],
                    $dates,
                    $price_formatted
                );
            }
            
            // Сохраняем данные для модального окна
            $_SESSION['booking_success'] = true;
            $_SESSION['booking_service'] = $service_data['name'];
            $_SESSION['booking_start_date'] = $start_date;
            $_SESSION['booking_end_date'] = $end_date;
            $_SESSION['booking_total_price'] = $total_price;
            $_SESSION['booking_days'] = $days;
            
            // Перенаправляем чтобы избежать повторной отправки формы
            header('Location: booking.php?success=1');
            exit;
        }
        
    } catch(PDOException $e) {
        echo "<script>showNotification('Ошибка при бронировании: " . $e->getMessage() . "', 'danger')</script>";
    }
}

// Проверяем успешное бронирование из GET параметра
$show_success_modal = false;
$booking_data = [];
if (isset($_GET['success']) && $_GET['success'] == 1 && isset($_SESSION['booking_success'])) {
    $show_success_modal = true;
    $booking_data = [
        'service' => $_SESSION['booking_service'],
        'start_date' => $_SESSION['booking_start_date'],
        'end_date' => $_SESSION['booking_end_date'],
        'total_price' => $_SESSION['booking_total_price'],
        'days' => $_SESSION['booking_days']
    ];
    // Очищаем сессию
    unset($_SESSION['booking_success'], $_SESSION['booking_service'], $_SESSION['booking_start_date'], $_SESSION['booking_end_date'], $_SESSION['booking_total_price'], $_SESSION['booking_days']);
}

// Вспомогательная функция для правильного склонения слова "день"
function getDayText($days) {
    $lastDigit = $days % 10;
    $lastTwoDigits = $days % 100;
    
    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 19) {
        return 'дней';
    }
    
    switch ($lastDigit) {
        case 1: return 'день';
        case 2:
        case 3:
        case 4: return 'дня';
        default: return 'дней';
    }
}
?>

<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="card shadow-lg border-0">
                    <div class="card-header bg-primary text-white py-4">
                        <div class="row align-items-center">
                            <div class="col">
                                <h2 class="h3 mb-0"><i class="fas fa-calendar-check me-2"></i>Бронирование номера</h2>
                                <p class="mb-0 opacity-75">Забронируйте комфортабельный номер для вашего питомца</p>
                            </div>
                            <div class="col-auto">
                                <div class="bg-white bg-opacity-20 rounded-circle p-3">
                                    <i class="fas fa-paw fa-lg"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card-body p-5">
                        <form method="POST" id="bookingForm">
                            <div class="row g-4">
                                <!-- Даты бронирования -->
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label fw-bold">📅 Дата заезда *</label>
                                        <input type="date" class="form-control form-control-lg" name="start_date" id="startDate" 
                                               value="<?= htmlspecialchars($checkin) ?>" 
                                               min="<?= date('Y-m-d') ?>" required>
                                        <div class="form-text">Минимальная дата: сегодня</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="form-label fw-bold">📅 Дата выезда *</label>
                                        <input type="date" class="form-control form-control-lg" name="end_date" id="endDate" 
                                               value="<?= htmlspecialchars($checkout) ?>" required>
                                        <div class="form-text">Дата должна быть позже даты заезда</div>
                                    </div>
                                </div>
                                
                                <!-- Выбор услуги -->
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="form-label fw-bold">🎯 Выберите услугу *</label>
                                        <select class="form-select form-select-lg" name="service_id" id="serviceSelect" required>
                                            <option value="">Выберите услугу...</option>
                                            <?php foreach($services as $service): ?>
                                            <option value="<?= $service['id'] ?>" 
                                                    data-price="<?= $service['price'] ?>"
                                                    data-icon="<?= $service['icon'] ?? 'paw' ?>"
                                                    data-features="<?= htmlspecialchars($service['features'] ?? '') ?>"
                                                    data-description="<?= htmlspecialchars($service['description']) ?>"
                                                    data-max-pets="<?= $service['max_pets'] ?? 1 ?>"
                                                    data-popular="<?= $service['is_popular'] ?>"
                                                    <?= ($service_id == $service['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($service['name']) ?> - <?= number_format($service['price'], 0, ',', ' ') ?> ₽/сутки
                                                <?= $service['is_popular'] ? ' ⭐' : '' ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <!-- Превью выбранной услуги -->
                                <div class="col-12">
                                    <div id="servicePreview" class="card bg-light border-0 d-none">
                                        <div class="card-body">
                                            <div class="row align-items-center">
                                                <div class="col-auto">
                                                    <div class="service-preview-icon">
                                                        <i class="fas fa-paw" id="previewIcon"></i>
                                                    </div>
                                                </div>
                                                <div class="col">
                                                    <h5 id="previewTitle" class="mb-1"></h5>
                                                    <p id="previewDescription" class="text-muted mb-2"></p>
                                                    <div id="previewFeatures" class="mb-2"></div>
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge bg-info me-2" id="previewMaxPets"></span>
                                                        <span class="badge bg-warning text-dark d-none" id="popularBadge">
                                                            <i class="fas fa-star me-1"></i>Популярно
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Выбор питомца -->
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="form-label fw-bold">🐾 Выберите питомца *</label>
                                        <?php if ($user_pets): ?>
                                            <select class="form-select form-select-lg" name="pet_id" id="petSelect" required>
                                                <option value="">Выберите питомца...</option>
                                                <?php foreach($user_pets as $pet): ?>
                                                <option value="<?= $pet['id'] ?>">
                                                    <?= htmlspecialchars($pet['name']) ?> 
                                                    (<?= $pet['type'] === 'dog' ? 'Собака' : ($pet['type'] === 'cat' ? 'Кошка' : $pet['type']) ?> 
                                                    - <?= $pet['breed'] ?>)
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="mt-2">
                                                <a href="account.php?action=add_pet" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-plus me-1"></i>Добавить питомца
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-warning">
                                                <div class="d-flex align-items-center">
                                                    <i class="fas fa-exclamation-triangle fa-2x me-3"></i>
                                                    <div>
                                                        <p class="mb-2 fw-bold">У вас нет добавленных питомцев</p>
                                                        <a href="account.php?action=add_pet" class="btn btn-sm btn-primary">
                                                            Добавить первого питомца
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <!-- Особые пожелания -->
                                <!-- Особые пожелания -->
<div class="col-12">
    <div class="form-group">
        <label class="form-label fw-bold">💬 Особые пожелания</label>
        <textarea class="form-control" name="special_requests" rows="4" 
                  placeholder="Расскажите об особых потребностях вашего питомца..."></textarea>
        <div class="form-text">Эта информация поможет нам обеспечить лучший уход</div>
    </div>
</div>

                                
                                <!-- Расчет стоимости -->
                                <div class="col-12">
                                    <div class="card bg-gradient-primary text-white">
                                        <div class="card-body">
                                            <h5 class="card-title">
                                                <i class="fas fa-calculator me-2"></i>Стоимость бронирования
                                            </h5>
                                            <div id="priceCalculation">
                                                <p class="mb-1 opacity-75">Выберите даты и услугу для расчета стоимости</p>
                                            </div>
                                            <div id="totalPrice" class="h2 mt-3 fw-bold"></div>
                                            <div id="priceDetails" class="small mt-2 opacity-75"></div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Кнопка бронирования -->
                                <div class="col-12">
                                    <?php if ($user_pets): ?>
                                        <button type="submit" class="btn btn-success btn-lg w-100 py-3 fw-bold" id="submitBtn">
                                            <i class="fas fa-calendar-check me-2"></i>Забронировать номер
                                        </button>
                                        <div class="text-center mt-3">
                                            <small class="text-muted">
                                                <i class="fas fa-shield-alt me-1"></i>
                                                Ваши данные защищены. После бронирования мы свяжемся с вами для подтверждения.
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <div class="alert alert-warning text-center py-4">
                                            <i class="fas fa-paw fa-2x mb-3"></i>
                                            <h5>Для бронирования необходимо добавить питомца</h5>
                                            <p class="mb-3">Добавьте информацию о вашем питомце чтобы продолжить</p>
                                            <a href="account.php?action=add_pet" class="btn btn-primary btn-lg">
                                                Добавить питомца
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Информация о услугах -->
                <div class="card mt-4 shadow-sm">
                    <div class="card-header bg-light">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle me-2"></i>Наши услуги
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach($services as $service): ?>
                            <div class="col-md-6 col-lg-4">
                                <div class="card service-card h-100 border-0 shadow-sm">
                                    <div class="card-body">
                                        <div class="d-flex align-items-start mb-3">
                                            <div class="service-icon-sm me-3">
                                                <i class="fas fa-<?= $service['icon'] ?? 'paw' ?>"></i>
                                            </div>
                                            <div>
                                                <h6 class="card-title mb-1">
                                                    <?= htmlspecialchars($service['name']) ?>
                                                    <?php if($service['is_popular']): ?>
                                                        <span class="badge bg-warning text-dark ms-1">⭐</span>
                                                    <?php endif; ?>
                                                </h6>
                                                <p class="card-text text-muted small mb-2"><?= htmlspecialchars($service['description']) ?></p>
                                            </div>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="fw-bold text-primary"><?= number_format($service['price'], 0, ',', ' ') ?> ₽/сутки</span>
                                            <a href="booking.php?service=<?= $service['id'] ?>" class="btn btn-sm btn-outline-primary">Выбрать</a>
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
</section>

<!-- Модальное окно успешного бронирования -->
<div class="modal fade" id="successModal" tabindex="-1" aria-labelledby="successModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 bg-success text-white">
                <h5 class="modal-title" id="successModalLabel">
                    <i class="fas fa-check-circle me-2"></i>Бронирование успешно создано!
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center py-4">
                <div class="mb-3">
                    <i class="fas fa-calendar-check text-success" style="font-size: 4rem;"></i>
                </div>
                <h4 class="text-success mb-3">Спасибо за ваше бронирование!</h4>
                <p class="text-muted">Мы свяжемся с вами в ближайшее время для подтверждения бронирования.</p>
                
                <div class="booking-details mt-4 p-4 bg-light rounded">
                    <h6 class="mb-3">Детали бронирования:</h6>
                    <div class="row text-start">
                        <div class="col-6">
                            <strong>Услуга:</strong>
                        </div>
                        <div class="col-6" id="modalServiceName">
                            <?= htmlspecialchars($booking_data['service'] ?? '') ?>
                        </div>
                        
                        <div class="col-6">
                            <strong>Период:</strong>
                        </div>
                        <div class="col-6" id="modalDates">
                            <?php if (isset($booking_data['start_date'])): ?>
                                <?= date('d.m.Y', strtotime($booking_data['start_date'])) ?> - <?= date('d.m.Y', strtotime($booking_data['end_date'])) ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-6">
                            <strong>Продолжительность:</strong>
                        </div>
                        <div class="col-6" id="modalDuration">
                            <?php if (isset($booking_data['days'])): ?>
                                <?= $booking_data['days'] ?> <?= getDayText($booking_data['days']) ?>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-6">
                            <strong>Стоимость:</strong>
                        </div>
                        <div class="col-6 fw-bold text-success" id="modalPrice">
                            <?php if (isset($booking_data['total_price'])): ?>
                                <?= number_format($booking_data['total_price'], 0, ',', ' ') ?> ₽
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Продолжить бронирование</button>
                <a href="account.php?action=bookings" class="btn btn-success">
                    <i class="fas fa-list me-1"></i>Мои бронирования
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.service-preview-icon {
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #007bff, #0056b3);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 1.5rem;
}

.service-icon-sm {
    width: 40px;
    height: 40px;
    background: #f8f9fa;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #007bff;
    flex-shrink: 0;
}

.service-card {
    transition: all 0.3s ease;
}

.service-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1) !important;
}

.bg-gradient-primary {
    background: linear-gradient(135deg, #007bff 0%, #0056b3 100%) !important;
}

.form-control-lg {
    padding: 12px 16px;
    font-size: 1.1rem;
}

.btn-lg {
    padding: 12px 30px;
    font-size: 1.1rem;
}

.feature-badge {
    background: #e7f3ff;
    color: #0066cc;
    border: 1px solid #b3d9ff;
    font-size: 0.8rem;
    margin-right: 5px;
    margin-bottom: 5px;
    display: inline-block;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');
    const serviceSelect = document.getElementById('serviceSelect');
    const priceCalculation = document.getElementById('priceCalculation');
    const totalPrice = document.getElementById('totalPrice');
    const priceDetails = document.getElementById('priceDetails');
    const servicePreview = document.getElementById('servicePreview');
    const submitBtn = document.getElementById('submitBtn');

    // Превью услуги
    function updateServicePreview() {
        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        
        if (!selectedOption.value) {
            servicePreview.classList.add('d-none');
            return;
        }
        
        const icon = selectedOption.getAttribute('data-icon');
        const description = selectedOption.getAttribute('data-description');
        const features = selectedOption.getAttribute('data-features');
        const maxPets = selectedOption.getAttribute('data-max-pets');
        const isPopular = selectedOption.getAttribute('data-popular') === '1';
        const serviceName = selectedOption.text.split(' - ')[0];
        
        // Обновляем иконку
        document.getElementById('previewIcon').className = `fas fa-${icon}`;
        
        // Обновляем заголовок и описание
        document.getElementById('previewTitle').textContent = serviceName;
        document.getElementById('previewDescription').textContent = description;
        
        // Обновляем максимальное количество питомцев
        document.getElementById('previewMaxPets').textContent = `До ${maxPets} питомцев`;
        
        // Показываем/скрываем бейдж популярности
        const popularBadge = document.getElementById('popularBadge');
        if (isPopular) {
            popularBadge.classList.remove('d-none');
        } else {
            popularBadge.classList.add('d-none');
        }
        
        // Обновляем фичи
        const featuresContainer = document.getElementById('previewFeatures');
        featuresContainer.innerHTML = '';
        
        if (features) {
            const featureList = features.split(',').slice(0, 3);
            featureList.forEach(feature => {
                if (feature.trim()) {
                    const badge = document.createElement('span');
                    badge.className = 'feature-badge badge';
                    badge.innerHTML = `<i class="fas fa-check me-1"></i>${feature.trim()}`;
                    featuresContainer.appendChild(badge);
                }
            });
        }
        
        servicePreview.classList.remove('d-none');
    }

    // Расчет стоимости
    function calculatePrice() {
        const start = new Date(startDate.value);
        const end = new Date(endDate.value);
        const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
        
        if (!startDate.value || !endDate.value || !selectedOption.value) {
            priceCalculation.innerHTML = '<p class="mb-1 opacity-75">Выберите даты и услугу для расчета стоимости</p>';
            totalPrice.textContent = '';
            priceDetails.textContent = '';
            if (submitBtn) submitBtn.disabled = true;
            return;
        }

        if (end <= start) {
            priceCalculation.innerHTML = '<p class="text-warning mb-1"><i class="fas fa-exclamation-triangle me-1"></i>Дата выезда должна быть позже даты заезда</p>';
            totalPrice.textContent = '';
            priceDetails.textContent = '';
            if (submitBtn) submitBtn.disabled = true;
            return;
        }

        const days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
        const pricePerDay = parseFloat(selectedOption.getAttribute('data-price'));
        const total = days * pricePerDay;

        priceCalculation.innerHTML = `
            <div class="d-flex justify-content-between">
                <span>${days} ${getDayText(days)}</span>
                <span>× ${pricePerDay.toLocaleString()} ₽/сутки</span>
            </div>
        `;
        
        totalPrice.textContent = `${total.toLocaleString()} ₽`;
        priceDetails.textContent = `Итоговая стоимость за ${days} ${getDayText(days)}`;
        
        if (submitBtn) submitBtn.disabled = false;
    }

    // Вспомогательная функция для склонения дней
    function getDayText(days) {
        const lastDigit = days % 10;
        const lastTwoDigits = days % 100;
        
        if (lastTwoDigits >= 11 && lastTwoDigits <= 19) {
            return 'дней';
        }
        
        switch (lastDigit) {
            case 1: return 'день';
            case 2:
            case 3:
            case 4: return 'дня';
            default: return 'дней';
        }
    }

    // События
    startDate.addEventListener('change', function() {
        const minEndDate = new Date(this.value);
        minEndDate.setDate(minEndDate.getDate() + 1);
        endDate.min = minEndDate.toISOString().split('T')[0];
        
        if (endDate.value && new Date(endDate.value) <= new Date(this.value)) {
            endDate.value = '';
        }
        
        calculatePrice();
    });

    endDate.addEventListener('change', calculatePrice);
    serviceSelect.addEventListener('change', function() {
        updateServicePreview();
        calculatePrice();
    });

    // Автоматический расчет при загрузке
    if (startDate.value && endDate.value && serviceSelect.value) {
        updateServicePreview();
        calculatePrice();
    }

    // Валидация формы
    document.getElementById('bookingForm').addEventListener('submit', function(e) {
        const start = new Date(startDate.value);
        const end = new Date(endDate.value);
        
        if (end <= start) {
            e.preventDefault();
            showNotification('Дата выезда должна быть позже даты заезда', 'warning');
            return false;
        }
        
        if (!serviceSelect.value) {
            e.preventDefault();
            showNotification('Пожалуйста, выберите услугу', 'warning');
            return false;
        }
        
        const petSelect = document.querySelector('select[name="pet_id"]');
        if (petSelect && !petSelect.value) {
            e.preventDefault();
            showNotification('Пожалуйста, выберите питомца', 'warning');
            return false;
        }
        
        // Показываем индикатор загрузки
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Бронируем...';
        }
    });
});

// Показ модального окна успеха
<?php if ($show_success_modal): ?>
document.addEventListener('DOMContentLoaded', function() {
    const successModal = new bootstrap.Modal(document.getElementById('successModal'));
    successModal.show();
    
    // Очищаем форму после показа модального окна
    document.getElementById('bookingForm').reset();
    document.getElementById('servicePreview').classList.add('d-none');
    document.getElementById('priceCalculation').innerHTML = '<p class="mb-1 opacity-75">Выберите даты и услугу для расчета стоимости</p>';
    document.getElementById('totalPrice').textContent = '';
    document.getElementById('priceDetails').textContent = '';
});
<?php endif; ?>

// Функция показа уведомлений
function showNotification(message, type = 'info') {
    const alertClass = {
        'success': 'alert-success',
        'warning': 'alert-warning', 
        'danger': 'alert-danger',
        'info': 'alert-info'
    }[type] || 'alert-info';
    
    const notification = document.createElement('div');
    notification.className = `alert ${alertClass} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    document.body.appendChild(notification);
    
    // Автоматическое скрытие через 5 секунд
    setTimeout(() => {
        if (notification.parentNode) {
            notification.remove();
        }
    }, 5000);
}
</script>

<?php include 'includes/footer.php'; ?>