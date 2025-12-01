<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Обработка удаления статьи
if ($_GET['action'] === 'delete' && $_GET['id']) {
    $id_to_delete = $_GET['id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM blog_posts WHERE id = ?");
        $stmt->execute([$id_to_delete]);
        
        header('Location: blog.php?message=Статья успешно удалена');
        exit;
    } catch(PDOException $e) {
        header('Location: blog.php?error=Ошибка при удалении: ' . $e->getMessage());
        exit;
    }
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $title = trim($_POST['title']);
        $excerpt = trim($_POST['excerpt']);
        $content = trim($_POST['content']);
        $author = trim($_POST['author']);
        $image_path = null;
        
        // Обработка загрузки фото
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            try {
                $image_path = uploadPhoto($_FILES['image'], 'blog');
            } catch (Exception $e) {
                $error = "Ошибка при загрузке изображения: " . $e->getMessage();
            }
        }
        
        if (!isset($error)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO blog_posts (title, excerpt, content, author, image) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$title, $excerpt, $content, $author, $image_path]);
                
                header('Location: blog.php?message=Статья создана');
                exit;
            } catch(PDOException $e) {
                $error = "Ошибка при создании: " . $e->getMessage();
            }
        }
    } elseif ($action === 'edit' && $id) {
        $title = trim($_POST['title']);
        $excerpt = trim($_POST['excerpt']);
        $content = trim($_POST['content']);
        $author = trim($_POST['author']);
        
        try {
            // Сначала получаем текущие данные
            $stmt = $pdo->prepare("SELECT image FROM blog_posts WHERE id = ?");
            $stmt->execute([$id]);
            $current_post = $stmt->fetch();
            
            $image_path = $current_post['image'];
            
            // Обработка удаления текущего изображения
            if (isset($_POST['delete_image']) && $_POST['delete_image'] === 'on' && $image_path) {
                deleteOldPhoto($image_path);
                $image_path = null;
            }
            
            // Обработка загрузки нового изображения
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                // Удаляем старое изображение если есть
                if ($image_path) {
                    deleteOldPhoto($image_path);
                }
                
                $image_path = uploadPhoto($_FILES['image'], 'blog');
            }
            
            $stmt = $pdo->prepare("UPDATE blog_posts SET title = ?, excerpt = ?, content = ?, author = ?, image = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$title, $excerpt, $content, $author, $image_path, $id]);
            
            header('Location: blog.php?message=Статья обновлена');
            exit;
        } catch(PDOException $e) {
            $error = "Ошибка при обновлении: " . $e->getMessage();
        } catch (Exception $e) {
            $error = "Ошибка при обработке изображения: " . $e->getMessage();
        }
    }
}

// Получение данных
if ($action === 'list') {
    $stmt = $pdo->query("SELECT * FROM blog_posts ORDER BY created_at DESC");
    $posts = $stmt->fetchAll();
} elseif (($action === 'edit' || $action === 'view') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch();
    
    if (!$post) {
        header('Location: blog.php?error=Статья не найдена');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление блогом - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                        <h2 class="h3 mb-0">
                            <i class="fas fa-blog me-2"></i>Управление блогом
                        </h2>
                        <a href="blog.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Новая статья
                        </a>
                    </div>

                    <?php if (isset($_GET['message'])): ?>
                        <div class="alert alert-success"><?= htmlspecialchars($_GET['message']) ?></div>
                    <?php endif; ?>
                    
                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($_GET['error']) ?></div>
                    <?php endif; ?>

                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <?php if ($action === 'list'): ?>
                    
                    <!-- Таблица статей -->
                    <div class="card">
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Заголовок</th>
                                            <th>Автор</th>
                                            <th>Дата</th>
                                            <th>Действия</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($posts as $post): ?>
                                        <tr>
                                            <td><?= $post['id'] ?></td>
                                            <td>
                                                <div class="fw-bold"><?= htmlspecialchars($post['title']) ?></div>
                                                <small class="text-muted"><?= htmlspecialchars(mb_substr($post['excerpt'], 0, 100)) ?>...</small>
                                            </td>
                                            <td><?= htmlspecialchars($post['author']) ?></td>
                                            <td>
                                                <small><?= date('d.m.Y', strtotime($post['created_at'])) ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="../blog.php?id=<?= $post['id'] ?>" class="btn btn-outline-secondary" target="_blank">
                                                        <i class="fas fa-external-link-alt"></i>
                                                    </a>
                                                    <a href="blog.php?action=view&id=<?= $post['id'] ?>" class="btn btn-outline-info">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="blog.php?action=edit&id=<?= $post['id'] ?>" class="btn btn-outline-primary">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="blog.php?action=delete&id=<?= $post['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Удалить статью?')">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                
                                <?php if (empty($posts)): ?>
                                    <div class="text-center py-5">
                                        <i class="fas fa-blog fa-3x text-muted mb-3"></i>
                                        <h5>Статьи не найдены</h5>
                                        <p class="text-muted">Создайте первую статью для блога</p>
                                        <a href="blog.php?action=create" class="btn btn-primary">Создать статью</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php elseif ($action === 'create'): ?>
                    
                    <!-- Создание статьи -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Создание статьи</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Заголовок *</label>
                                        <input type="text" class="form-control" name="title" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Краткое описание *</label>
                                        <textarea class="form-control" name="excerpt" rows="2" required></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Автор *</label>
                                        <input type="text" class="form-control" name="author" value="<?= $_SESSION['full_name'] ?>" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Изображение статьи</label>
                                        <input type="file" class="form-control" name="image" accept="image/*">
                                        <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                                        <img id="imagePreview" class="photo-preview mt-2" alt="Предпросмотр" style="display: none; max-width: 300px;">
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Содержание *</label>
                                        <textarea class="form-control" name="content" rows="12" required></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">Опубликовать</button>
                                        <a href="blog.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'edit' && isset($post)): ?>
                    
                    <!-- Редактирование статьи -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Редактирование статьи: <?= htmlspecialchars($post['title']) ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Заголовок *</label>
                                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($post['title']) ?>" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Краткое описание *</label>
                                        <textarea class="form-control" name="excerpt" rows="2" required><?= htmlspecialchars($post['excerpt']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Автор *</label>
                                        <input type="text" class="form-control" name="author" value="<?= htmlspecialchars($post['author']) ?>" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Изображение статьи</label>
                                        
                                        <?php if ($post['image'] && file_exists('../' . $post['image'])): ?>
                                            <div class="mb-3">
                                                <p class="text-success mb-2"><i class="fas fa-check-circle"></i> Текущее изображение:</p>
                                                <img src="../<?= $post['image'] ?>" alt="Текущее изображение" class="current-photo mb-2" style="max-width: 300px;">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" name="delete_image" id="delete_image">
                                                    <label class="form-check-label text-danger" for="delete_image">
                                                        <i class="fas fa-trash"></i> Удалить текущее изображение
                                                    </label>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <p class="text-muted">Изображение не загружено</p>
                                        <?php endif; ?>
                                        
                                        <label class="form-label">Загрузить новое изображение:</label>
                                        <input type="file" class="form-control" name="image" accept="image/*">
                                        <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                                        <img id="imagePreview" class="photo-preview mt-2" alt="Предпросмотр" style="display: none; max-width: 300px;">
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Содержание *</label>
                                        <textarea class="form-control" name="content" rows="12" required><?= htmlspecialchars($post['content']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                                        <a href="blog.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'view' && isset($post)): ?>
                    
                    <!-- Просмотр статьи -->
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0"><?= htmlspecialchars($post['title']) ?></h5>
                                <div>
                                    <a href="blog.php?action=edit&id=<?= $post['id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-edit me-1"></i>Редактировать
                                    </a>
                                    <a href="blog.php?action=delete&id=<?= $post['id'] ?>" class="btn btn-outline-danger btn-sm" 
                                       onclick="return confirm('Удалить статью <?= htmlspecialchars($post['title']) ?>?')">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="mb-4">
                                <p class="text-muted mb-2">
                                    <i class="fas fa-user me-1"></i><?= htmlspecialchars($post['author']) ?>
                                </p>
                                <p class="text-muted mb-0">
                                    <i class="fas fa-calendar me-1"></i>
                                    Опубликовано: <?= date('d.m.Y H:i', strtotime($post['created_at'])) ?>
                                    <?php if ($post['updated_at'] != $post['created_at']): ?>
                                        <br><i class="fas fa-edit me-1"></i>
                                        Обновлено: <?= date('d.m.Y H:i', strtotime($post['updated_at'])) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            
                            <div class="mb-4">
                                <h6>Краткое описание:</h6>
                                <p class="text-muted"><?= nl2br(htmlspecialchars($post['excerpt'])) ?></p>
                            </div>
                            
                            <div>
                                <h6>Содержание:</h6>
                                <div class="border rounded p-4 bg-light">
                                    <?= nl2br(htmlspecialchars($post['content'])) ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<script>
// Предпросмотр изображения
document.querySelector('input[name="image"]')?.addEventListener('change', function(e) {
    const file = e.target.files[0];
    const preview = document.getElementById('imagePreview');
    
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

// Блокировка загрузки при удалении текущего изображения
document.getElementById('delete_image')?.addEventListener('change', function(e) {
    const fileInput = document.querySelector('input[name="image"]');
    if (this.checked) {
        fileInput.disabled = true;
    } else {
        fileInput.disabled = false;
    }
});
</script>

    <script src="../js/bootstrap.bundle.min.js"></script>
</body>
</html>