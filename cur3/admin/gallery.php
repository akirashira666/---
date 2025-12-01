<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Обработка удаления фото
if ($_GET['action'] === 'delete' && $_GET['id']) {
    $id_to_delete = $_GET['id'];
    
    try {
        // Сначала получаем информацию о фото для удаления
        $stmt = $pdo->prepare("SELECT image_path FROM gallery WHERE id = ?");
        $stmt->execute([$id_to_delete]);
        $photo = $stmt->fetch();
        
        if ($photo && $photo['image_path']) {
            deleteOldPhoto($photo['image_path']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM gallery WHERE id = ?");
        $stmt->execute([$id_to_delete]);
        
        header('Location: gallery.php?message=Фото успешно удалено');
        exit;
    } catch(PDOException $e) {
        header('Location: gallery.php?error=Ошибка при удалении: ' . $e->getMessage());
        exit;
    }
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        $image_path = null;
        
        // Обработка загрузки фото
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            try {
                $image_path = uploadPhoto($_FILES['image'], 'gallery');
            } catch (Exception $e) {
                $error = "Ошибка при загрузке фото: " . $e->getMessage();
            }
        }
        
        if (!$image_path) {
            $error = "Необходимо загрузить фото";
        }
        
        if (!isset($error)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO gallery (title, description, category, is_featured, image_path) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$title, $description, $category, $is_featured, $image_path]);
                
                header('Location: gallery.php?message=Фото добавлено в галерею');
                exit;
            } catch(PDOException $e) {
                $error = "Ошибка при создании: " . $e->getMessage();
            }
        }
    } elseif ($action === 'edit' && $id) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $category = $_POST['category'];
        $is_featured = isset($_POST['is_featured']) ? 1 : 0;
        
        try {
            // Сначала получаем текущие данные
            $stmt = $pdo->prepare("SELECT image_path FROM gallery WHERE id = ?");
            $stmt->execute([$id]);
            $current_photo = $stmt->fetch();
            
            $image_path = $current_photo['image_path'];
            
            // Обработка удаления текущего фото
            if (isset($_POST['delete_image']) && $_POST['delete_image'] === 'on' && $image_path) {
                deleteOldPhoto($image_path);
                $image_path = null;
            }
            
            // Обработка загрузки нового фото
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                // Удаляем старое фото если есть
                if ($image_path) {
                    deleteOldPhoto($image_path);
                }
                
                $image_path = uploadPhoto($_FILES['image'], 'gallery');
            }
            
            $stmt = $pdo->prepare("UPDATE gallery SET title = ?, description = ?, category = ?, is_featured = ?, image_path = ? WHERE id = ?");
            $stmt->execute([$title, $description, $category, $is_featured, $image_path, $id]);
            
            header('Location: gallery.php?message=Фото обновлено');
            exit;
        } catch(PDOException $e) {
            $error = "Ошибка при обновлении: " . $e->getMessage();
        } catch (Exception $e) {
            $error = "Ошибка при обработке фото: " . $e->getMessage();
        }
    }
}

// Получение данных
if ($action === 'list') {
    $stmt = $pdo->query("SELECT * FROM gallery ORDER BY created_at DESC");
    $photos = $stmt->fetchAll();
} elseif (($action === 'edit' || $action === 'view') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM gallery WHERE id = ?");
    $stmt->execute([$id]);
    $photo = $stmt->fetch();
    
    if (!$photo) {
        header('Location: gallery.php?error=Фото не найдено');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление галереей - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .gallery-card {
            transition: transform 0.2s;
            border-radius: 10px;
            overflow: hidden;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .gallery-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
        }
        .gallery-image {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .photo-placeholder {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        .photo-preview {
            max-width: 300px;
            max-height: 300px;
            border-radius: 10px;
            margin-top: 10px;
            display: none;
            border: 2px solid #667eea;
        }
        .current-photo {
            border: 3px solid #28a745;
            border-radius: 10px;
            max-width: 400px;
        }
        .category-badge {
            font-size: 0.7em;
        }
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
                        <h2 class="h3 mb-0">
                            <i class="fas fa-images me-2"></i>Управление галереей
                        </h2>
                        <a href="gallery.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Добавить фото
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
                    
                    <!-- Сетка фотографий -->
                    <div class="row g-4">
                        <?php foreach($photos as $photo): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card gallery-card h-100">
                                <?php if ($photo['image_path'] && file_exists('../' . $photo['image_path'])): ?>
                                    <img src="../<?= $photo['image_path'] ?>" alt="<?= htmlspecialchars($photo['title']) ?>" class="gallery-image">
                                <?php else: ?>
                                    <div class="photo-placeholder">
                                        <i class="fas fa-image fa-3x"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="card-body">
                                    <h6 class="card-title mb-2"><?= htmlspecialchars($photo['title']) ?></h6>
                                    
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-<?= 
                                            $photo['category'] === 'pets' ? 'primary' : 
                                            ($photo['category'] === 'facility' ? 'success' : 
                                            ($photo['category'] === 'team' ? 'info' : 'warning')) 
                                        ?> category-badge">
                                            <?= $photo['category'] === 'pets' ? 'Питомцы' : 
                                               ($photo['category'] === 'facility' ? 'Территория' : 
                                               ($photo['category'] === 'team' ? 'Команда' : 'Мероприятия')) ?>
                                        </span>
                                        
                                        <?php if ($photo['is_featured']): ?>
                                            <span class="badge bg-warning category-badge">
                                                <i class="fas fa-star me-1"></i>Избранное
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <p class="card-text small text-muted mb-3">
                                        <?= htmlspecialchars(mb_substr($photo['description'], 0, 80)) ?>...
                                    </p>
                                    
                                    <div class="btn-group btn-group-sm w-100">
                                        <a href="gallery.php?action=view&id=<?= $photo['id'] ?>" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="gallery.php?action=edit&id=<?= $photo['id'] ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="gallery.php?action=delete&id=<?= $photo['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Удалить фото?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($photos)): ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-images fa-3x text-muted mb-3"></i>
                                <h5>Галерея пуста</h5>
                                <p class="text-muted">Добавьте первое фото в галерею</p>
                                <a href="gallery.php?action=create" class="btn btn-primary">Добавить фото</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php elseif ($action === 'create'): ?>
                    
                    <!-- Добавление фото -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Добавление фото в галерею</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="createForm">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Название фото *</label>
                                        <input type="text" class="form-control" name="title" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Описание</label>
                                        <textarea class="form-control" name="description" rows="3" placeholder="Краткое описание фото..."></textarea>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Категория *</label>
                                        <select class="form-select" name="category" required>
                                            <option value="pets">Питомцы</option>
                                            <option value="facility">Территория</option>
                                            <option value="team">Команда</option>
                                            <option value="activities">Мероприятия</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Настройки</label>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured">
                                            <label class="form-check-label" for="is_featured">
                                                Сделать избранным
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Фото *</label>
                                        <input type="file" class="form-control" name="image" id="imageInput" accept="image/*" required>
                                        <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                                        <img id="imagePreview" class="photo-preview" alt="Предпросмотр">
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">Добавить в галерею</button>
                                        <a href="gallery.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'edit' && isset($photo)): ?>
                    
                    <!-- Редактирование фото -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Редактирование фото: <?= htmlspecialchars($photo['title']) ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="editForm">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label">Название фото *</label>
                                        <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($photo['title']) ?>" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Описание</label>
                                        <textarea class="form-control" name="description" rows="3"><?= htmlspecialchars($photo['description']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Категория *</label>
                                        <select class="form-select" name="category" required>
                                            <option value="pets" <?= $photo['category'] === 'pets' ? 'selected' : '' ?>>Питомцы</option>
                                            <option value="facility" <?= $photo['category'] === 'facility' ? 'selected' : '' ?>>Территория</option>
                                            <option value="team" <?= $photo['category'] === 'team' ? 'selected' : '' ?>>Команда</option>
                                            <option value="activities" <?= $photo['category'] === 'activities' ? 'selected' : '' ?>>Мероприятия</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Настройки</label>
                                        <div class="form-check mt-2">
                                            <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured" <?= $photo['is_featured'] ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="is_featured">
                                                Сделать избранным
                                            </label>
                                        </div>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Текущее фото</label>
                                        
                                        <div class="mb-3">
                                            <?php if ($photo['image_path'] && file_exists('../' . $photo['image_path'])): ?>
                                                <div class="current-photo-container">
                                                    <p class="text-success mb-2"><i class="fas fa-check-circle"></i> Текущее фото:</p>
                                                    <img src="../<?= $photo['image_path'] ?>" alt="Текущее фото" class="current-photo mb-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="delete_image" id="delete_image">
                                                        <label class="form-check-label text-danger" for="delete_image">
                                                            <i class="fas fa-trash"></i> Удалить текущее фото
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <p class="text-muted">Фото не загружено</p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <label class="form-label">Загрузить новое фото:</label>
                                        <input type="file" class="form-control" name="image" id="imageInput" accept="image/*">
                                        <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                                        <img id="imagePreview" class="photo-preview" alt="Предпросмотр нового фото">
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>Сохранить изменения
                                        </button>
                                        <a href="gallery.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'view' && isset($photo)): ?>
                    
                    <!-- Просмотр фото -->
                    <div class="row">
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-body text-center">
                                    <?php if ($photo['image_path'] && file_exists('../' . $photo['image_path'])): ?>
                                        <img src="../<?= $photo['image_path'] ?>" alt="<?= htmlspecialchars($photo['title']) ?>" class="img-fluid rounded">
                                    <?php else: ?>
                                        <div class="photo-placeholder" style="height: 300px;">
                                            <i class="fas fa-image fa-3x"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-6">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">Информация о фото</h6>
                                </div>
                                <div class="card-body">
                                    <table class="table table-bordered">
                                        <tr>
                                            <th>Название:</th>
                                            <td><?= htmlspecialchars($photo['title']) ?></td>
                                        </tr>
                                        <tr>
                                            <th>Описание:</th>
                                            <td><?= htmlspecialchars($photo['description']) ?: '—' ?></td>
                                        </tr>
                                        <tr>
                                            <th>Категория:</th>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $photo['category'] === 'pets' ? 'primary' : 
                                                    ($photo['category'] === 'facility' ? 'success' : 
                                                    ($photo['category'] === 'team' ? 'info' : 'warning')) 
                                                ?>">
                                                    <?= $photo['category'] === 'pets' ? 'Питомцы' : 
                                                       ($photo['category'] === 'facility' ? 'Территория' : 
                                                       ($photo['category'] === 'team' ? 'Команда' : 'Мероприятия')) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Статус:</th>
                                            <td>
                                                <?php if ($photo['is_featured']): ?>
                                                    <span class="badge bg-warning">
                                                        <i class="fas fa-star me-1"></i>Избранное
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Обычное</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Дата добавления:</th>
                                            <td><?= date('d.m.Y H:i', strtotime($photo['created_at'])) ?></td>
                                        </tr>
                                    </table>
                                    
                                    <div class="d-grid gap-2 mt-4">
                                        <a href="gallery.php?action=edit&id=<?= $photo['id'] ?>" class="btn btn-primary">
                                            <i class="fas fa-edit me-1"></i>Редактировать
                                        </a>
                                        <a href="gallery.php?action=delete&id=<?= $photo['id'] ?>" class="btn btn-outline-danger" 
                                           onclick="return confirm('Удалить фото <?= htmlspecialchars($photo['title']) ?>?')">
                                            <i class="fas fa-trash me-1"></i>Удалить
                                        </a>
                                    </div>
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
        // Предпросмотр фото при выборе файла
        function setupImagePreview(inputId, previewId) {
            const input = document.getElementById(inputId);
            const preview = document.getElementById(previewId);
            
            if (input && preview) {
                input.addEventListener('change', function(e) {
                    const file = e.target.files[0];
                    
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
            }
        }

        // Настройка предпросмотра
        setupImagePreview('imageInput', 'imagePreview');

        // Обработка формы редактирования - скрываем предпросмотр если выбрано удаление фото
        document.getElementById('delete_image')?.addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const fileInput = document.getElementById('imageInput');
            
            if (this.checked) {
                if (preview) preview.style.display = 'none';
                if (fileInput) fileInput.disabled = true;
            } else {
                if (fileInput) fileInput.disabled = false;
            }
        });

        // Включить fileInput если чекбокс снят при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            const deleteCheckbox = document.getElementById('delete_image');
            const fileInput = document.getElementById('imageInput');
            
            if (deleteCheckbox && fileInput) {
                if (deleteCheckbox.checked) {
                    fileInput.disabled = true;
                }
            }
        });
    </script>
</body>
</html>