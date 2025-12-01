<?php
// includes/functions.php

if (!function_exists('uploadPhoto')) {
    function uploadPhoto($file, $folder = 'users') {
        $upload_dir = "../uploads/$folder/";
        
        // Создаем директорию если не существует
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        // Проверяем ошибки загрузки
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Ошибка загрузки файла');
        }
        
        // Проверяем размер файла (макс. 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            throw new Exception('Файл слишком большой. Максимум 5MB');
        }
        
        // Проверяем тип файла
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (!in_array($file_ext, $allowed_ext)) {
            throw new Exception('Недопустимый формат файла. Разрешены: JPG, PNG, GIF, WebP');
        }
        
        // Генерируем уникальное имя файла
        $file_name = uniqid() . '_' . time() . '.' . $file_ext;
        $file_path = $upload_dir . $file_name;
        
        // Перемещаем файл
        if (!move_uploaded_file($file['tmp_name'], $file_path)) {
            throw new Exception('Ошибка при сохранении файла');
        }
        
        return "uploads/$folder/" . $file_name;
    }
}

if (!function_exists('deleteOldPhoto')) {
    function deleteOldPhoto($photo_path) {
        if ($photo_path && file_exists("../" . $photo_path)) {
            unlink("../" . $photo_path);
        }
    }
}

if (!function_exists('getPhotoPath')) {
    function getPhotoPath($photo_path, $context = 'frontend') {
        if (empty($photo_path)) {
            return null;
        }
        
        // Если путь уже абсолютный (начинается с http), возвращаем как есть
        if (strpos($photo_path, 'http') === 0) {
            return $photo_path;
        }
        
        // Для фронтенда (header.php, account.php) - путь относительно корня сайта
        if ($context === 'frontend') {
            // Убедимся, что путь правильный
            if (strpos($photo_path, 'uploads/') === 0) {
                return $photo_path; // uploads/users/xxx.jpg
            } else {
                return 'uploads/users/' . $photo_path;
            }
        }
        
        // Для админки (users.php) - нужен ../ перед путем
        if ($context === 'admin') {
            if (strpos($photo_path, 'uploads/') === 0) {
                return "../" . $photo_path; // ../uploads/users/xxx.jpg
            } else {
                return "../uploads/users/" . $photo_path;
            }
        }
        
        return $photo_path;
    }
}

if (!function_exists('checkPhotoExists')) {
    function checkPhotoExists($photo_path, $context = 'frontend') {
        if (empty($photo_path)) {
            return false;
        }
        
        $full_path = getPhotoPath($photo_path, $context);
        
        if (empty($full_path)) {
            return false;
        }
        
        // Для абсолютных URL всегда возвращаем true (предполагаем, что файл существует)
        if (strpos($full_path, 'http') === 0) {
            return true;
        }
        
        // Проверяем существование файла
        return file_exists($full_path);
    }
}