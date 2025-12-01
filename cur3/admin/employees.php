<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';
requireAdmin();

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;

// Обработка удаления сотрудника
if ($_GET['action'] === 'delete' && $_GET['id']) {
    $id_to_delete = $_GET['id'];
    
    try {
        // Сначала получаем информацию о фото для удаления
        $stmt = $pdo->prepare("SELECT photo FROM employees WHERE id = ?");
        $stmt->execute([$id_to_delete]);
        $employee = $stmt->fetch();
        
        if ($employee && $employee['photo']) {
            deleteOldPhoto($employee['photo']);
        }
        
        $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->execute([$id_to_delete]);
        
        header('Location: employees.php?message=Сотрудник успешно удален');
        exit;
    } catch(PDOException $e) {
        header('Location: employees.php?error=Ошибка при удалении: ' . $e->getMessage());
        exit;
    }
}

// Обработка действий
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'create') {
        $name = trim($_POST['name']);
        $position = trim($_POST['position']);
        $bio = trim($_POST['bio']);
        $experience_years = $_POST['experience_years'];
        $photo_path = null;
        
        // Обработка загрузки фото
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            try {
                $photo_path = uploadPhoto($_FILES['photo'], 'employees');
            } catch (Exception $e) {
                $error = "Ошибка при загрузке фото: " . $e->getMessage();
            }
        }
        
        try {
            $stmt = $pdo->prepare("INSERT INTO employees (name, position, bio, experience_years, photo) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $position, $bio, $experience_years, $photo_path]);
            
            header('Location: employees.php?message=Сотрудник добавлен');
            exit;
        } catch(PDOException $e) {
            $error = "Ошибка при создании: " . $e->getMessage();
        }
    } elseif ($action === 'edit' && $id) {
        $name = trim($_POST['name']);
        $position = trim($_POST['position']);
        $bio = trim($_POST['bio']);
        $experience_years = $_POST['experience_years'];
        
        try {
            // Сначала получаем текущие данные сотрудника
            $stmt = $pdo->prepare("SELECT photo FROM employees WHERE id = ?");
            $stmt->execute([$id]);
            $current_employee = $stmt->fetch();
            
            $photo_path = $current_employee['photo'];
            
            // Обработка удаления текущего фото
            if (isset($_POST['delete_photo']) && $_POST['delete_photo'] === 'on' && $photo_path) {
                deleteOldPhoto($photo_path);
                $photo_path = null;
            }
            
            // Обработка загрузки нового фото
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                // Удаляем старое фото если есть
                if ($photo_path) {
                    deleteOldPhoto($photo_path);
                }
                
                $photo_path = uploadPhoto($_FILES['photo'], 'employees');
            }
            
            $stmt = $pdo->prepare("UPDATE employees SET name = ?, position = ?, bio = ?, experience_years = ?, photo = ? WHERE id = ?");
            $stmt->execute([$name, $position, $bio, $experience_years, $photo_path, $id]);
            
            header('Location: employees.php?message=Сотрудник обновлен');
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
    $stmt = $pdo->query("SELECT * FROM employees ORDER BY name");
    $employees = $stmt->fetchAll();
} elseif (($action === 'edit' || $action === 'view') && $id) {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$id]);
    $employee = $stmt->fetch();
    
    if (!$employee) {
        header('Location: employees.php?error=Сотрудник не найден');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Управление сотрудниками - Админ-панель</title>
    <link href="../css/bootstrap.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
    .employee-card {
        transition: transform 0.2s;
        border-radius: 0;
        overflow: hidden;
        border: none;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    .employee-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
    }
    .employee-photo-large {
        width: 300px;
        height: 300px;
        object-fit: cover;
        border-radius: 0;
    }
    .photo-placeholder-large {
        width: 300px;
        height: 300px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 0;
        color: white;
    }
    .photo-preview {
        max-width: 200px;
        max-height: 200px;
        border-radius: 0;
        margin-top: 10px;
        display: none;
        border: 2px solid #667eea;
    }
    .current-photo {
        border: 3px solid #28a745;
        border-radius: 0;
    }
    /* Стили для фото в карточках - БЕЗ КРАЕВ */
    .employee-card .card-img-top {
        height: 300px;
        object-fit: cover;
        width: 110%;
        border-radius: 0;
    }
    .employee-card .photo-placeholder-card {
        height: 250px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        border-radius: 0;
    }
    /* Убираем все отступы у карточки */
    .employee-card .card-body {
        padding: 0rem;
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
                            <i class="fas fa-user-tie me-2"></i>Управление сотрудниками
                        </h2>
                        <a href="employees.php?action=create" class="btn btn-primary">
                            <i class="fas fa-plus me-1"></i>Добавить сотрудника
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
                    
                    <!-- Сетка сотрудников -->
                    <div class="row g-4">
                        <?php foreach($employees as $employee): ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="card employee-card h-100 shadow-sm">
                                <?php if ($employee['photo'] && file_exists('../' . $employee['photo'])): ?>
                                    <img src="../<?= $employee['photo'] ?>" alt="<?= htmlspecialchars($employee['name']) ?>" class="card-img-top" style="height: 200px; object-fit: cover; width: 100%;">
                                <?php else: ?>
                                    <div class="card-img-top" style="height: 200px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white;">
                                        <i class="fas fa-user-tie fa-3x"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="card-body">
                                    <h5 class="card-title mb-2"><?= htmlspecialchars($employee['name']) ?></h5>
                                    <p class="text-primary mb-2 fw-bold"><?= htmlspecialchars($employee['position']) ?></p>
                                    <p class="text-muted small mb-3">
                                        <i class="fas fa-briefcase me-1"></i>Опыт работы: <?= $employee['experience_years'] ?> лет
                                    </p>
                                    <p class="card-text small text-muted mb-3">
                                        <?= htmlspecialchars(mb_substr($employee['bio'], 0, 100)) ?>...
                                    </p>
                                    
                                    <div class="btn-group btn-group-sm w-100">
                                        <a href="employees.php?action=view&id=<?= $employee['id'] ?>" class="btn btn-outline-info">
                                            <i class="fas fa-eye"></i> Просмотр
                                        </a>
                                        <a href="employees.php?action=edit&id=<?= $employee['id'] ?>" class="btn btn-outline-primary">
                                            <i class="fas fa-edit"></i> Редакт.
                                        </a>
                                        <a href="employees.php?action=delete&id=<?= $employee['id'] ?>" class="btn btn-outline-danger" onclick="return confirm('Удалить сотрудника?')">
                                            <i class="fas fa-trash"></i> Удалить
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($employees)): ?>
                        <div class="col-12">
                            <div class="text-center py-5">
                                <i class="fas fa-user-tie fa-3x text-muted mb-3"></i>
                                <h5>Сотрудники не найдены</h5>
                                <p class="text-muted">Добавьте первого сотрудника</p>
                                <a href="employees.php?action=create" class="btn btn-primary">Добавить сотрудника</a>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php elseif ($action === 'create'): ?>
                    
                    <!-- Создание сотрудника -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Добавление сотрудника</h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="createForm">
                                <input type="hidden" name="action" value="create">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Имя и фамилия *</label>
                                        <input type="text" class="form-control" name="name" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Должность *</label>
                                        <input type="text" class="form-control" name="position" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Опыт работы (лет) *</label>
                                        <input type="number" class="form-control" name="experience_years" min="0" max="50" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Фото сотрудника</label>
                                        <input type="file" class="form-control" name="photo" id="photoInput" accept="image/*">
                                        <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                                        <img id="photoPreview" class="photo-preview" alt="Предпросмотр">
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Биография *</label>
                                        <textarea class="form-control" name="bio" rows="4" required placeholder="Расскажите о профессиональном опыте и образовании сотрудника..."></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">Добавить сотрудника</button>
                                        <a href="employees.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'edit' && isset($employee)): ?>
                    
                    <!-- Редактирование сотрудника -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Редактирование сотрудника: <?= htmlspecialchars($employee['name']) ?></h5>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="editForm">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= $employee['id'] ?>">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Имя и фамилия *</label>
                                        <input type="text" class="form-control" name="name" value="<?= htmlspecialchars($employee['name']) ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Должность *</label>
                                        <input type="text" class="form-control" name="position" value="<?= htmlspecialchars($employee['position']) ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <label class="form-label">Опыт работы (лет) *</label>
                                        <input type="number" class="form-control" name="experience_years" value="<?= $employee['experience_years'] ?>" min="0" max="50" required>
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Фото сотрудника</label>
                                        
                                        <div class="mb-3">
                                            
                                            <?php if ($employee['photo'] && file_exists('../' . $employee['photo'])): ?>
                                                <div class="current-photo-container">
                                                    <p class="text-success mb-2"><i class="fas fa-check-circle"></i> Текущее фото:</p>
                                                    <img src="../<?= $employee['photo'] ?>" alt="Фото сотрудника" class="employee-photo-large current-photo mb-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="delete_photo" id="delete_photo">
                                                        <label class="form-check-label text-danger" for="delete_photo">
                                                            <i class="fas fa-trash"></i> Удалить текущее фото
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="photo-placeholder-large d-inline-flex mb-2">
                                                    <i class="fas fa-user-tie fa-3x"></i>
                                                </div>
                                                <p class="text-muted small">Фото не загружено</p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <label class="form-label">Загрузить новое фото:</label>
                                        <input type="file" class="form-control" name="photo" id="photoInput" accept="image/*">
                                        <div class="form-text">Макс. размер: 5MB. Допустимые форматы: JPG, PNG, GIF, WebP</div>
                                        <img id="photoPreview" class="photo-preview" alt="Предпросмотр нового фото">
                                    </div>
                                    
                                    <div class="col-12">
                                        <label class="form-label">Биография *</label>
                                        <textarea class="form-control" name="bio" rows="4" required><?= htmlspecialchars($employee['bio']) ?></textarea>
                                    </div>
                                    
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i>Сохранить изменения
                                        </button>
                                        <a href="employees.php" class="btn btn-secondary">Отмена</a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php elseif ($action === 'view' && isset($employee)): ?>
                    
                    <!-- Просмотр сотрудника -->
                    <div class="row">
                        <div class="col-lg-4">
                            <div class="card">
                                <div class="card-body text-center">
                                    <div class="d-flex justify-content-center mb-3">
                                        <?php if ($employee['photo'] && file_exists('../' . $employee['photo'])): ?>
                                            <img src="../<?= $employee['photo'] ?>" alt="<?= htmlspecialchars($employee['name']) ?>" class="employee-photo-large">
                                        <?php else: ?>
                                            <div class="photo-placeholder-large">
                                                <i class="fas fa-user-tie fa-3x"></i>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <h4><?= htmlspecialchars($employee['name']) ?></h4>
                                    <p class="text-primary fs-5 fw-bold"><?= htmlspecialchars($employee['position']) ?></p>
                                    <p class="text-muted">
                                        <i class="fas fa-briefcase me-1"></i>
                                        Опыт работы: <?= $employee['experience_years'] ?> лет
                                    </p>
                                    
                                    <div class="d-grid gap-2 mt-4">
                                        <a href="employees.php?action=edit&id=<?= $employee['id'] ?>" class="btn btn-primary">
                                            <i class="fas fa-edit me-1"></i>Редактировать
                                        </a>
                                        <a href="employees.php?action=delete&id=<?= $employee['id'] ?>" class="btn btn-outline-danger" 
                                           onclick="return confirm('Удалить сотрудника <?= htmlspecialchars($employee['name']) ?>?')">
                                            <i class="fas fa-trash me-1"></i>Удалить
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-lg-8">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title mb-0">Биография</h6>
                                </div>
                                <div class="card-body">
                                    <p class="mb-0"><?= nl2br(htmlspecialchars($employee['bio'])) ?></p>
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
        function setupPhotoPreview(inputId, previewId) {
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

        // Настройка предпросмотра для всех форм
        setupPhotoPreview('photoInput', 'photoPreview');

        // Обработка формы редактирования - скрываем предпросмотр если выбрано удаление фото
        document.getElementById('delete_photo')?.addEventListener('change', function(e) {
            const preview = document.getElementById('photoPreview');
            const fileInput = document.getElementById('photoInput');
            
            if (this.checked) {
                if (preview) preview.style.display = 'none';
                if (fileInput) fileInput.disabled = true;
            } else {
                if (fileInput) fileInput.disabled = false;
            }
        });

        // Включить fileInput если чекбокс снят при загрузке страницы
        document.addEventListener('DOMContentLoaded', function() {
            const deleteCheckbox = document.getElementById('delete_photo');
            const fileInput = document.getElementById('photoInput');
            
            if (deleteCheckbox && fileInput) {
                if (deleteCheckbox.checked) {
                    fileInput.disabled = true;
                }
            }
        });
    </script>
</body>
</html>