<?php
session_start();
include 'includes/functions.php';

echo "<h1>Debug Photos</h1>";

// Проверяем сессию
echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Проверяем существование файлов
$test_photo = $_SESSION['user_photo'] ?? 'uploads/users/test.jpg';
echo "<h3>Photo Path Check:</h3>";
echo "Photo path: " . $test_photo . "<br>";

$frontend_path = getPhotoPath($test_photo, 'frontend');
echo "Frontend path: " . $frontend_path . "<br>";
echo "File exists: " . (file_exists(ltrim($frontend_path, '/')) ? 'YES' : 'NO') . "<br>";

$admin_path = getPhotoPath($test_photo, 'admin');
echo "Admin path: " . $admin_path . "<br>";
echo "File exists: " . (file_exists($admin_path) ? 'YES' : 'NO') . "<br>";

// Проверяем структуру папок
echo "<h3>Directory Structure:</h3>";
if (is_dir('uploads')) {
    echo "uploads/ exists<br>";
    if (is_dir('uploads/users')) {
        echo "uploads/users/ exists<br>";
        $files = scandir('uploads/users');
        echo "Files in uploads/users/: <pre>";
        print_r($files);
        echo "</pre>";
    } else {
        echo "uploads/users/ does NOT exist<br>";
    }
} else {
    echo "uploads/ does NOT exist<br>";
}
?>