<?php
include 'includes/config.php';

echo "<h2>Добавляем колонки для фото</h2>";

try {
    // Добавляем photo в таблицу users
    $pdo->exec("ALTER TABLE users ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
    echo "<p style='color: green;'>✅ Колонка photo добавлена в users</p>";
    
    // Добавляем photo в таблицу pets
    $pdo->exec("ALTER TABLE pets ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
    echo "<p style='color: green;'>✅ Колонка photo добавлена в pets</p>";
    
    // Добавляем photo в таблицу employees
    $pdo->exec("ALTER TABLE employees ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
    echo "<p style='color: green;'>✅ Колонка photo добавлена в employees</p>";
    
    // Добавляем photo в таблицу services
    $pdo->exec("ALTER TABLE services ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
    echo "<p style='color: green;'>✅ Колонка photo добавлена в services</p>";
    
    // Добавляем photo в таблицу blog_posts
    $pdo->exec("ALTER TABLE blog_posts ADD COLUMN photo VARCHAR(255) DEFAULT NULL");
    echo "<p style='color: green;'>✅ Колонка photo добавлена в blog_posts</p>";
    
    echo "<h3 style='color: green;'>✅ Все колонки добавлены!</h3>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>Ошибка: " . $e->getMessage() . "</p>";
}
?>