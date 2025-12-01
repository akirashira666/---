<?php
// includes/config.php
$host = 'localhost';
$dbname = 'rainbov_shelter';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("SET NAMES utf8mb4");
} catch(PDOException $e) {
    die("Ошибка подключения: " . $e->getMessage());
}

define('TELEGRAM_BOT_TOKEN', '8497381801:AAEoeLht4tZPkT66fWmLIBbJfecCAD9oMj4');
define('ADMIN_CHAT_ID', '1254359639');

?>