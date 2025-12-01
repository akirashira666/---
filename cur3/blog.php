<?php 
require_once 'includes/config.php';

// Если передан ID статьи - показываем статью, иначе список статей
if (isset($_GET['id'])) {
    // Показ одной статьи
    $id = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
        $stmt->execute([$id]);
        $post = $stmt->fetch();
        
        if (!$post) {
            header('Location: blog.php');
            exit;
        }
    } catch(PDOException $e) {
        header('Location: blog.php');
        exit;
    }

    include 'includes/header.php'; 
?>

<!-- Hero Section для статьи -->
<section class="hero-section" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/blog-hero.jpg') no-repeat center center; background-size: cover;">
    <div class="container">
        <div class="row align-items-center min-vh-60 text-white text-center">
            <div class="col-lg-8 mx-auto">
                <h1 class="display-4 fw-bold mb-4"><?= htmlspecialchars($post['title']) ?></h1>
                <div class="blog-meta-large">
                    <span class="me-3">
                        <i class="fas fa-user me-1"></i><?= htmlspecialchars($post['author']) ?>
                    </span>
                    <span>
                        <i class="fas fa-calendar me-1"></i><?= date('d.m.Y', strtotime($post['created_at'])) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Содержание статьи -->
<section class="py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <article class="blog-article">
    <?php if ($post['image'] && file_exists($post['image'])): ?>
        <div class="article-image mb-4">
            <img src="<?= $post['image'] ?>" alt="<?= htmlspecialchars($post['title']) ?>" class="img-fluid rounded">
        </div>
    <?php endif; ?>
                    <div class="article-meta mb-4">
                        <a href="blog.php" class="btn btn-outline-primary btn-sm mb-3">
                            <i class="fas fa-arrow-left me-1"></i>Назад к блогу
                        </a>
                        
                        <?php if ($post['updated_at'] != $post['created_at']): ?>
                            <div class="text-muted small">
                                <i class="fas fa-edit me-1"></i>
                                Обновлено: <?= date('d.m.Y H:i', strtotime($post['updated_at'])) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="article-excerpt mb-4">
                        <div class="lead text-muted p-3 bg-light rounded">
                            <?= nl2br(htmlspecialchars($post['excerpt'])) ?>
                        </div>
                    </div>
                    
                    <div class="article-content">
                        <?= nl2br(htmlspecialchars($post['content'])) ?>
                    </div>
                    
                    <div class="article-footer mt-5 pt-4 border-top">
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="text-muted">
                                <i class="fas fa-clock me-1"></i>
                                Время чтения: ~<?= ceil(str_word_count($post['content']) / 200) ?> мин
                            </div>
                            <a href="blog.php" class="btn btn-outline-primary">
                                <i class="fas fa-list me-1"></i>Все статьи
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </div>
</section>

<?php } else { 
    // Показ списка статей
    include 'includes/header.php'; 
?>

<!-- Hero Section для списка -->
<section class="hero-section" style="background: linear-gradient(rgba(0,0,0,0.6), rgba(0,0,0,0.6)), url('images/blog-hero.jpg') no-repeat center center; background-size: cover;">
    <div class="container">
        <div class="row align-items-center min-vh-60 text-white text-center">
            <div class="col-lg-8 mx-auto">
                <h1 class="display-4 fw-bold mb-4">Наш блог</h1>
                <p class="lead mb-4">Полезные статьи и советы по уходу за питомцами</p>
            </div>
        </div>
    </div>
</section>

<!-- Блог -->
<section class="py-5">
    <div class="container">
        <div class="row g-4" id="blogGrid">
            <?php
            try {
                $stmt = $pdo->query("SELECT * FROM blog_posts ORDER BY created_at DESC");
                $blog_posts = $stmt->fetchAll();
                
                foreach($blog_posts as $post):
            ?>
            <div class="col-lg-4 col-md-6">
    <div class="card blog-card h-100">
        <?php if ($post['image'] && file_exists($post['image'])): ?>
            <img src="<?= $post['image'] ?>" class="card-img-top blog-image" alt="<?= htmlspecialchars($post['title']) ?>">
        <?php endif; ?>
        <div class="card-body">
                        <div class="blog-meta mb-3">
                            <span class="text-muted">
                                <i class="fas fa-calendar me-1"></i>
                                <?= date('d.m.Y', strtotime($post['created_at'])) ?>
                            </span>
                            <span class="text-muted ms-3">
                                <i class="fas fa-user me-1"></i>
                                <?= htmlspecialchars($post['author']) ?>
                            </span>
                        </div>
                        
                        <h5 class="card-title"><?= htmlspecialchars($post['title']) ?></h5>
                        <p class="card-text text-muted"><?= htmlspecialchars($post['excerpt']) ?></p>
                        
                        <div class="mt-auto">
                            <a href="blog.php?id=<?= $post['id'] ?>" class="btn btn-outline-primary btn-sm">
                                Читать далее <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php
                endforeach;
                
                if (empty($blog_posts)):
            ?>
            <div class="col-12 text-center py-5">
                <i class="fas fa-blog fa-3x text-muted mb-3"></i>
                <h5>Статьи скоро появятся</h5>
                <p class="text-muted">Мы готовим для вас полезные материалы</p>
            </div>
            <?php
                endif;
                
            } catch(PDOException $e) {
                echo '<div class="col-12 text-center py-5">';
                echo '<i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>';
                echo '<h5>Ошибка загрузки блога</h5>';
                echo '<p class="text-muted">Попробуйте обновить страницу</p>';
                echo '</div>';
            }
            ?>
        </div>
    </div>
</section>

<?php } ?>

<!-- Кнопка "Наверх" -->
<button id="backToTop" class="btn btn-primary position-fixed" style="bottom: 20px; right: 20px; width: 60px; height: 60px; display: none; z-index: 1000; border-radius: 50%;">
    <i class="fas fa-arrow-up"></i>
</button>

<style>
.min-vh-60 {
    min-height: 60vh;
}

/* Стили для списка статей */
.blog-card {
    border: none;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    transition: all 0.3s ease;
    cursor: pointer;
    background: #fff;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.blog-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0,0,0,0.15);
}

.blog-card .card-body {
    display: flex;
    flex-direction: column;
    height: 100%;
}

.blog-meta {
    font-size: 0.85rem;
}

.blog-card .card-title {
    color: #333;
    margin-bottom: 15px;
    font-weight: 600;
}

.blog-card .card-text {
    flex-grow: 1;
    margin-bottom: 20px;
}

/* Стили для отдельной статьи */
.blog-meta-large {
    font-size: 1.1rem;
    opacity: 0.9;
}

.blog-article {
    line-height: 1.7;
}

.article-content {
    font-size: 1.1rem;
    color: #333;
}

.article-content p {
    margin-bottom: 1.5rem;
}

/* Круглая кнопка "Наверх" */
#backToTop {
    border-radius: 50% !important;
    width: 60px !important;
    height: 60px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%) !important;
    border: none !important;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2) !important;
    position: fixed !important;
    bottom: 20px !important;
    right: 20px !important;
    z-index: 1000 !important;
    padding: 0 !important;
    margin: 0 !important;
    transition: all 0.3s ease !important;
}

#backToTop:hover {
    transform: translateY(-3px) scale(1.1) !important;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3) !important;
    background: linear-gradient(135deg, var(--secondary-color) 0%, var(--primary-color) 100%) !important;
}

#backToTop i {
    font-size: 1.2rem !important;
    margin: 0 !important;
    padding: 0 !important;
    line-height: 1 !important;
}
</style>

<script>
// Кнопка "Наверх"
const backToTopButton = document.getElementById('backToTop');

window.addEventListener('scroll', () => {
    if (window.pageYOffset > 300) {
        backToTopButton.style.display = 'flex';
    } else {
        backToTopButton.style.display = 'none';
    }
});

backToTopButton.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
});
</script>

<?php include 'includes/footer.php'; ?>