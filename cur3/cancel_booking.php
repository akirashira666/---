<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

echo "=== DEBUG CANCEL_BOOKING ===<br>";
echo "GET: "; print_r($_GET);
echo "SESSION: "; print_r($_SESSION);
echo "<br>";

if (!isset($_SESSION['user_id'])) {
    echo "Ошибка: пользователь не авторизован<br>";
    header('Location: account.php');
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo "Ошибка: ID бронирования не указан<br>";
    $_SESSION['error'] = 'ID бронирования не указан';
    header('Location: account.php?action=bookings');
    exit;
}

$booking_id = (int)$_GET['id'];
$user_id = $_SESSION['user_id'];

echo "Booking ID: $booking_id, User ID: $user_id<br>";

try {
    include 'includes/config.php';
    
    // Проверяем, принадлежит ли бронирование текущему пользователю
    $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    echo "Booking found: "; print_r($booking);
    echo "<br>";
    
    if (!$booking) {
        echo "Ошибка: бронирование не найдено или нет прав<br>";
        $_SESSION['error'] = 'Бронирование не найдено или у вас нет прав для его отмены';
        header('Location: account.php?action=bookings');
        exit;
    }
    
    // Проверяем, можно ли отменить бронирование (только pending)
    if ($booking['status'] !== 'pending') {
        echo "Ошибка: статус не pending, текущий статус: " . $booking['status'] . "<br>";
        $_SESSION['error'] = 'Можно отменять только бронирования со статусом "ожидание"';
        header('Location: account.php?action=bookings');
        exit;
    }
    
    echo "Пытаемся обновить статус на cancelled...<br>";
    
    // Обновляем статус бронирования на "отменено"
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled', cancelled_at = NOW() WHERE id = ?");
    $result = $stmt->execute([$booking_id]);
    
    echo "Update result: "; var_dump($result);
    echo "Rows affected: " . $stmt->rowCount() . "<br>";
    
    $_SESSION['success'] = 'Бронирование успешно отменено';
    
} catch (PDOException $e) {
    echo "Ошибка PDO: " . $e->getMessage() . "<br>";
    $_SESSION['error'] = 'Ошибка при отмене бронирования: ' . $e->getMessage();
}

echo "Перенаправляем на account.php...<br>";
header('Location: account.php?action=bookings');
exit;
?>