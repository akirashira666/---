<?php
include 'includes/config.php';

echo "<h2>Проверка пользователей в базе</h2>";

$stmt = $pdo->query("SELECT id, username, email, password, full_name FROM users");
$users = $stmt->fetchAll();

foreach($users as $user) {
    echo "<div style='border:1px solid #ccc; padding:10px; margin:10px;'>";
    echo "<p><strong>ID:</strong> {$user['id']}</p>";
    echo "<p><strong>Логин:</strong> {$user['username']}</p>";
    echo "<p><strong>Email:</strong> {$user['email']}</p>";
    echo "<p><strong>Пароль в базе:</strong> {$user['password']}</p>";
    
    // Проверяем пароль 'password'
    if (password_verify('password', $user['password'])) {
        echo "<p style='color:green;'><strong>✅ Пароль 'password' ПОДХОДИТ</strong></p>";
    } else {
        echo "<p style='color:red;'><strong>❌ Пароль 'password' НЕ ПОДХОДИТ</strong></p>";
    }
    
    echo "</div>";
}
?>