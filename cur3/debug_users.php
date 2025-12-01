<?php
session_start();
include 'includes/functions.php';

echo "<h1>Debug Photos - FIXED</h1>";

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
echo "File exists: " . (checkPhotoExists($test_photo, 'frontend') ? 'YES' : 'NO') . "<br>";

$admin_path = getPhotoPath($test_photo, 'admin');
echo "Admin path: " . $admin_path . "<br>";
echo "File exists: " . (checkPhotoExists($test_photo, 'admin') ? 'YES' : 'NO') . "<br>";

// Проверяем доступность через браузер
echo "<h3>Browser Access Test:</h3>";
echo "<a href='$frontend_path' target='_blank'>Try to open frontend path</a><br>";
echo "<a href='$admin_path' target='_blank'>Try to open admin path</a><br>";
?>