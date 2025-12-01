<?php
session_start();

function isAdmin() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    if (!isAdmin()) {
        // Используем абсолютный путь
        $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
        $host = $_SERVER['HTTP_HOST'];
        $url = $protocol . "://" . $host . "/ffiifif/account.php?action=login";
        header('Location: ' . $url);
        exit;
    }
}

function getAdminStats($pdo) {
    $stats = [];
    
    // Общая статистика
    $stats['total_bookings'] = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    $stats['pending_bookings'] = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
    $stats['confirmed_bookings'] = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed'")->fetchColumn();
    $stats['total_users'] = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $stats['total_pets'] = $pdo->query("SELECT COUNT(*) FROM pets")->fetchColumn();
    
    // Доходы за текущий месяц
    $current_month = date('Y-m');
    $stats['monthly_revenue'] = $pdo->query(
        "SELECT COALESCE(SUM(total_price), 0) FROM bookings 
         WHERE status = 'completed' 
         AND DATE_FORMAT(created_at, '%Y-%m') = '$current_month'"
    )->fetchColumn();
    
    return $stats;
}

// Функция проверки активных бронирований
function hasActiveBookings($pdo, $type, $id) {
    switch($type) {
        case 'user':
            $sql = "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('pending', 'confirmed')";
            break;
        case 'pet':
            $sql = "SELECT COUNT(*) FROM bookings WHERE pet_id = ? AND status IN ('pending', 'confirmed')";
            break;
        case 'service':
            $sql = "SELECT COUNT(*) FROM bookings WHERE service_id = ? AND status IN ('pending', 'confirmed')";
            break;
        default:
            return 0;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetchColumn();
}

// Функция для получения информации о бронированиях
function getBookingInfo($pdo, $type, $id) {
    switch($type) {
        case 'user':
            $sql = "SELECT b.id, b.start_date, b.end_date, p.name as pet_name, s.name as service_name 
                    FROM bookings b 
                    LEFT JOIN pets p ON b.pet_id = p.id 
                    LEFT JOIN services s ON b.service_id = s.id 
                    WHERE b.user_id = ? AND b.status IN ('pending', 'confirmed') 
                    ORDER BY b.start_date";
            break;
        case 'pet':
            $sql = "SELECT b.id, b.start_date, b.end_date, u.full_name as user_name, s.name as service_name 
                    FROM bookings b 
                    LEFT JOIN users u ON b.user_id = u.id 
                    LEFT JOIN services s ON b.service_id = s.id 
                    WHERE b.pet_id = ? AND b.status IN ('pending', 'confirmed') 
                    ORDER BY b.start_date";
            break;
        case 'service':
            $sql = "SELECT b.id, b.start_date, b.end_date, u.full_name as user_name, p.name as pet_name 
                    FROM bookings b 
                    LEFT JOIN users u ON b.user_id = u.id 
                    LEFT JOIN pets p ON b.pet_id = p.id 
                    WHERE b.service_id = ? AND b.status IN ('pending', 'confirmed') 
                    ORDER BY b.start_date";
            break;
        default:
            return [];
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    return $stmt->fetchAll();
}



?>

