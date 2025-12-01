<?php
require_once 'includes/config.php';
?>

<?php include 'includes/header.php'; ?>

<!-- О нас - Hero Section -->
<section class="hero-section" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/about-hero.jpg') no-repeat center center; background-size: cover;">
    <div class="container">
        <div class="row align-items-center min-vh-80 text-white text-center">
            <div class="col-lg-8 mx-auto">
                <h1 class="display-4 fw-bold mb-4">О нашем приюте</h1>
                <p class="lead mb-4">Более 10 лет дарим любовь и заботу вашим питомцам</p>
            </div>
        </div>
    </div>
</section>

<!-- Наша история -->
<section class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0">
                <img src="images/about-story.jpg" alt="Наша история" class="img-fluid rounded shadow">
            </div>
            <div class="col-lg-6">
                <h2 class="display-5 mb-4">Наша история</h2>
                <p class="lead mb-4">Радужный приют был основан в 2015 году с одной простой целью - создать идеальное место, где домашние питомцы будут чувствовать себя как дома, пока их хозяева в отъезде.</p>
                <p>Начав с небольшого помещения на 10 животных, сегодня мы выросли в современный комплекс с 50 просторными вольерами, собственной территорией для выгула и командой из 15 профессиональных сотрудников.</p>
                <p>За годы работы мы приняли более 2000 питомцев и заслужили доверие сотен семей. Наша философия проста: каждый питомец заслуживает любви, внимания и комфорта.</p>
            </div>
        </div>
    </div>
</section>

<!-- Наши ценности -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col">
                <h2 class="display-5">Наши ценности</h2>
                <p class="lead">То, что делает нас особенными</p>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-heart fa-3x text-primary"></i>
                        </div>
                        <h5>Любовь к животным</h5>
                        <p class="text-muted">Мы относимся к каждому питомцу как к члену семьи, с теплотой и вниманием</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-shield-alt fa-3x text-primary"></i>
                        </div>
                        <h5>Безопасность</h5>
                        <p class="text-muted">Круглосуточное видеонаблюдение, контроль доступа и строгие санитарные нормы</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center p-4">
                        <div class="feature-icon mb-3">
                            <i class="fas fa-hand-holding-heart fa-3x text-primary"></i>
                        </div>
                        <h5>Профессионализм</h5>
                        <p class="text-muted">Наши сотрудники - дипломированные ветеринары, кинологи и зоопсихологи</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Наша команда -->
<section class="py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col">
                <h2 class="display-5">Наша команда</h2>
                <p class="lead">Профессионалы, которые заботятся о ваших питомцах</p>
            </div>
        </div>
        
        <?php
        // Получаем сотрудников из базы данных
        try {
            $stmt = $pdo->query("SELECT * FROM employees ORDER BY RAND() LIMIT 3");
            $employees = $stmt->fetchAll();
            
            if ($employees): ?>
                <div class="row g-4">
                    <?php foreach($employees as $employee): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="card border-0 shadow-sm h-100 text-center employee-card">
                            <?php if ($employee['photo'] && file_exists($employee['photo'])): ?>
                                <img src="<?= $employee['photo'] ?>" class="card-img-top team-img" alt="<?= htmlspecialchars($employee['name']) ?>">
                            <?php else: ?>
                                <div class="card-img-top team-img bg-primary text-white d-flex align-items-center justify-content-center">
                                    <i class="fas fa-user-tie fa-3x"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="card-body">
                                <h5 class="card-title"><?= htmlspecialchars($employee['name']) ?></h5>
                                <p class="text-primary fw-bold"><?= htmlspecialchars($employee['position']) ?></p>
                                <p class="text-muted small mb-3">
                                    <i class="fas fa-briefcase me-1"></i>Опыт работы: <?= $employee['experience_years'] ?> лет
                                </p>
                                <p class="card-text"><?= htmlspecialchars($employee['bio']) ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                    <h5>Команда формируется</h5>
                    <p class="text-muted">Наши специалисты скоро появятся здесь</p>
                </div>
            <?php endif;
            
        } catch(PDOException $e) {
            echo '<div class="alert alert-warning text-center">Информация о команде временно недоступна</div>';
        }
        ?>
    </div>
</section>

<!-- Наши преимущества -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-6 mb-4">
                <h2 class="display-5 mb-4">Почему выбирают нас?</h2>
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check text-primary fa-lg me-3"></i>
                    </div>
                    <div>
                        <h5>Профессиональный уход</h5>
                        <p class="text-muted">Круглосуточный присмотр, сбалансированное питание, регулярные прогулки</p>
                    </div>
                </div>
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check text-primary fa-lg me-3"></i>
                    </div>
                    <div>
                        <h5>Ветеринарный контроль</h5>
                        <p class="text-muted">Ежедневный осмотр, экстренная помощь, сотрудничество с лучшими клиниками</p>
                    </div>
                </div>
                <div class="d-flex mb-3">
                    <div class="flex-shrink-0">
                        <i class="fas fa-check text-primary fa-lg me-3"></i>
                    </div>
                    <div>
                        <h5>Индивидуальный подход</h5>
                        <p class="text-muted">Учитываем характер, возраст и особенности каждого питомца</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow">
                    <div class="card-body p-4">
                        <h4 class="mb-4">Наши достижения</h4>
                        <div class="row text-center">
                            <div class="col-6 mb-4">
                                <div class="display-6 fw-bold text-primary">2000+</div>
                                <div class="text-muted">Довольных питомцев</div>
                            </div>
                            <div class="col-6 mb-4">
                                <div class="display-6 fw-bold text-primary">10+</div>
                                <div class="text-muted">Лет опыта</div>
                            </div>
                            <div class="col-6">
                                <div class="display-6 fw-bold text-primary">24/7</div>
                                <div class="text-muted">Круглосуточная работа</div>
                            </div>
                            <div class="col-6">
                                <div class="display-6 fw-bold text-primary">100%</div>
                                <div class="text-muted">Безопасность</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Призыв к действию -->
<section class="py-5 bg-primary text-white">
    <div class="container">
        <div class="row text-center">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 mb-4">Готовы доверить нам своего питомца?</h2>
                <p class="lead mb-4">Забронируйте место для вашего любимца прямо сейчас и получите бесплатную консультацию</p>
                <div class="d-flex gap-3 justify-content-center">
                    <a href="booking.php" class="btn btn-light btn-lg">Забронировать</a>
                    <a href="contact.php" class="btn btn-outline-light btn-lg">Задать вопрос</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Кнопка "Наверх" -->
<button id="backToTop" style="display: none;">
    <i class="fas fa-arrow-up"></i>
</button>

<style>
/* Перезаписываем все стили для кнопки "Наверх" */
#backToTop {
    border-radius: 50% !important;
    width: 60px !important;
    height: 60px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
    border: none !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2) !important;
    position: fixed !important;
    bottom: 20px !important;
    right: 20px !important;
    z-index: 1000 !important;
    padding: 0 !important;
    margin: 0 !important;
    transition: all 0.3s ease !important;
    color: white !important;
    font-size: 1.2rem !important;
    cursor: pointer !important;
}

#backToTop:hover {
    transform: translateY(-3px) !important;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3) !important;
    background: linear-gradient(135deg, #764ba2 0%, #667eea 100%) !important;
}

#backToTop i {
    margin: 0 !important;
    padding: 0 !important;
    line-height: 1 !important;
}
    </style>

<script>
// Скрипт для кнопки "Наверх"
const backToTopButton = document.getElementById('backToTop');

window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
        backToTopButton.style.display = 'block';
    } else {
        backToTopButton.style.display = 'none';
    }
});

backToTopButton.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
});
</script>

<?php include 'includes/footer.php'; ?>