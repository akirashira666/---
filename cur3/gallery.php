<?php 
require_once 'includes/config.php';
include 'includes/header.php'; 
?>

<!-- Hero Section -->
<section class="hero-section" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/gallery-hero.jpg') no-repeat center center; background-size: cover;">
    <div class="container">
        <div class="row align-items-center min-vh-60 text-white text-center">
            <div class="col-lg-8 mx-auto">
                <h1 class="display-4 fw-bold mb-4">Галерея</h1>
                <p class="lead mb-4">Загляните в мир Радужного приюта</p>
            </div>
        </div>
    </div>
</section>

<!-- Фильтры галереи -->
<section class="py-4 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-12">
                <div class="d-flex flex-wrap justify-content-center gap-2" id="galleryFilters">
                    <button class="btn btn-outline-primary active" data-filter="all">Все фото</button>
                    <button class="btn btn-outline-primary" data-filter="pets">Наши питомцы</button>
                    <button class="btn btn-outline-primary" data-filter="facility">Территория</button>
                    <button class="btn btn-outline-primary" data-filter="team">Команда</button>
                    <button class="btn btn-outline-primary" data-filter="activities">Мероприятия</button>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Галерея -->
<section class="py-5">
    <div class="container">
        <div class="row g-4" id="galleryGrid">
            <?php
            try {
                $stmt = $pdo->query("SELECT * FROM gallery ORDER BY is_featured DESC, created_at DESC");
                $gallery_photos = $stmt->fetchAll();
                
                foreach($gallery_photos as $photo):
            ?>
            <div class="col-lg-4 col-md-6 gallery-item" data-category="<?= $photo['category'] ?>">
                <div class="gallery-card">
                    <?php if ($photo['image_path'] && file_exists($photo['image_path'])): ?>
                        <img src="<?= $photo['image_path'] ?>" class="gallery-image" 
                             alt="<?= htmlspecialchars($photo['title']) ?>"
                             data-bs-toggle="modal" data-bs-target="#imageModal"
                             data-bs-image="<?= $photo['image_path'] ?>"
                             data-bs-title="<?= htmlspecialchars($photo['title']) ?>"
                             data-bs-description="<?= htmlspecialchars($photo['description']) ?>">
                    <?php else: ?>
                        <div class="gallery-image bg-light d-flex align-items-center justify-content-center">
                            <i class="fas fa-image fa-2x text-muted"></i>
                        </div>
                    <?php endif; ?>
                    
                    <div class="gallery-overlay">
                        <div class="gallery-info">
                            <h5><?= htmlspecialchars($photo['title']) ?></h5>
                            <p><?= htmlspecialchars($photo['description']) ?></p>
                            <?php if ($photo['is_featured']): ?>
                                <span class="badge bg-warning">
                                    <i class="fas fa-star me-1"></i>Избранное
                                </span>
                            <?php endif; ?>
                            <div class="gallery-actions">
                                <i class="fas fa-search-plus"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php
                endforeach;
                
                if (empty($gallery_photos)):
            ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-images fa-3x text-muted mb-3"></i>
                <h5>Галерея пуста</h5>
                <p class="text-muted">Фотографии скоро появятся</p>
            </div>
            <?php
                endif;
                
            } catch(PDOException $e) {
                echo '<div class="col-12 text-center py-5">';
                echo '<i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>';
                echo '<h5>Ошибка загрузки галереи</h5>';
                echo '<p class="text-muted">Попробуйте обновить страницу</p>';
                echo '</div>';
            }
            ?>
        </div>
    </div>
</section>

<!-- Модальное окно для просмотра фото -->
<div class="modal fade" id="imageModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Название фото</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img src="" alt="" class="img-fluid" id="modalImage">
                <p class="mt-3 text-muted" id="modalDescription">Описание фото</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                <button type="button" class="btn btn-primary" id="downloadBtn">
                    <i class="fas fa-download me-2"></i>Скачать
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Кнопка "Наверх" -->
<button id="backToTop" style="display: none;">
    <i class="fas fa-arrow-up"></i>
</button>

<style>
.min-vh-60 {
    min-height: 60vh;
}

.gallery-card {
    position: relative;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
    cursor: pointer;
    background: #fff;
}

.gallery-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.2);
}

.gallery-image {
    width: 100%;
    height: 300px;
    object-fit: cover;
    transition: transform 0.3s ease;
}

.gallery-card:hover .gallery-image {
    transform: scale(1.05);
}

.gallery-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to bottom, transparent 40%, rgba(0,0,0,0.8) 100%);
    opacity: 0;
    transition: opacity 0.3s ease;
    display: flex;
    align-items: flex-end;
    padding: 20px;
}

.gallery-card:hover .gallery-overlay {
    opacity: 1;
}

.gallery-info {
    color: white;
    transform: translateY(20px);
    transition: transform 0.3s ease;
}

.gallery-card:hover .gallery-info {
    transform: translateY(0);
}

.gallery-info h5 {
    margin-bottom: 5px;
    font-weight: 600;
}

.gallery-info p {
    margin-bottom: 0;
    font-size: 0.9em;
    opacity: 0.9;
}

.gallery-actions {
    position: absolute;
    top: 15px;
    right: 15px;
    background: rgba(255,255,255,0.9);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #333;
    transform: scale(0);
    transition: transform 0.3s ease;
}

.gallery-card:hover .gallery-actions {
    transform: scale(1);
}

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

/* Анимация появления элементов */
.gallery-item {
    animation: fadeInUp 0.6s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
</style>

<script>
// Фильтрация галереи
document.addEventListener('DOMContentLoaded', function() {
    const filterButtons = document.querySelectorAll('#galleryFilters .btn');
    const galleryItems = document.querySelectorAll('.gallery-item');
    
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Убираем активный класс у всех кнопок
            filterButtons.forEach(btn => btn.classList.remove('active'));
            // Добавляем активный класс текущей кнопке
            this.classList.add('active');
            
            const filterValue = this.getAttribute('data-filter');
            
            galleryItems.forEach(item => {
                if (filterValue === 'all' || item.getAttribute('data-category') === filterValue) {
                    item.style.display = 'block';
                    item.style.animation = 'fadeInUp 0.6s ease';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
    
    // Модальное окно
    const imageModal = document.getElementById('imageModal');
    if (imageModal) {
        imageModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const imageSrc = button.getAttribute('data-bs-image');
            const imageTitle = button.getAttribute('data-bs-title');
            const imageDescription = button.getAttribute('data-bs-description');
            
            document.getElementById('modalImage').src = imageSrc;
            document.getElementById('modalTitle').textContent = imageTitle;
            document.getElementById('modalDescription').textContent = imageDescription;
            
            // Кнопка скачивания
            document.getElementById('downloadBtn').onclick = function() {
                const link = document.createElement('a');
                link.href = imageSrc;
                link.download = imageTitle + '.jpg';
                link.click();
            };
        });
    }
    
    // Кнопка "Загрузить еще" (заглушка)
    document.getElementById('loadMore')?.addEventListener('click', function() {
        this.innerHTML = '<i class="fas fa-sync fa-spin me-2"></i>Загрузка...';
        setTimeout(() => {
            this.innerHTML = '<i class="fas fa-check me-2"></i>Все фото загружены';
            this.disabled = true;
            this.classList.remove('btn-outline-primary');
            this.classList.add('btn-outline-secondary');
        }, 1000);
    });
    
    // Кнопка "Наверх"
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
});
</script>

<?php include 'includes/footer.php'; ?>