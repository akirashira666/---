<?php
// includes/telegram_bot.php

class TelegramBot {
    private $token;
    private $apiUrl;
    
    public function __construct($token) {
        $this->token = $token;
        $this->apiUrl = "https://api.telegram.org/bot{$token}/";
    }
    
    // Отправка сообщения
    public function sendMessage($chat_id, $text, $reply_markup = null) {
        $data = [
            'chat_id' => $chat_id,
            'text' => $text,
            'parse_mode' => 'HTML'
        ];
        
        if ($reply_markup) {
            $data['reply_markup'] = $reply_markup;
        }
        
        return $this->request('sendMessage', $data);
    }
    
    // Отправка уведомления о новом бронировании
    public function sendBookingNotification($admin_chat_id, $booking_id, $user_name, $pet_name, $service_name, $dates, $price) {
        $text = "📋 <b>НОВОЕ БРОНИРОВАНИЕ #{$booking_id}</b>\n\n";
        $text .= "👤 <b>Клиент:</b> {$user_name}\n";
        $text .= "🐾 <b>Питомец:</b> {$pet_name}\n";
        $text .= "🏠 <b>Услуга:</b> {$service_name}\n";
        $text .= "📅 <b>Даты:</b> {$dates}\n";
        $text .= "💰 <b>Стоимость:</b> {$price} ₽\n\n";
        $text .= "Подтвердите бронирование:";
        
        $keyboard = [
            'inline_keyboard' => [
                [
                    [
                        'text' => '✅ Подтвердить',
                        'callback_data' => "confirm_booking:{$booking_id}"
                    ],
                    [
                        'text' => '❌ Отклонить', 
                        'callback_data' => "reject_booking:{$booking_id}"
                    ]
                ],
                [
                    [
                        'text' => '👀 Посмотреть детали',
                        'url' => "http://localhost/cur3/admin/bookings.php?id={$booking_id}"
                    ]
                ]
            ]
        ];
        
        return $this->sendMessage($admin_chat_id, $text, json_encode($keyboard));
    }
    
    // Отправка уведомления клиенту
    public function sendClientNotification($client_chat_id, $booking_id, $status, $admin_comment = '') {
        $status_text = $status === 'confirmed' ? '✅ ПОДТВЕРЖДЕНО' : '❌ ОТКЛОНЕНО';
        
        $text = "📋 <b>СТАТУС ВАШЕГО БРОНИРОВАНИЯ #{$booking_id}</b>\n\n";
        $text .= "Статус: <b>{$status_text}</b>\n";
        
        if ($admin_comment) {
            $text .= "Комментарий: {$admin_comment}\n";
        }
        
        if ($status === 'confirmed') {
            $text .= "\n🎉 Ваше бронирование подтверждено! Ждем вас и вашего питомца!";
        } else {
            $text .= "\n😔 К сожалению, мы не можем принять ваше бронирование. Свяжитесь с нами для уточнения деталей.";
        }
        
        return $this->sendMessage($client_chat_id, $text);
    }
    
    // Обработка callback от кнопок
    public function answerCallbackQuery($callback_query_id, $text = '') {
        $data = [
            'callback_query_id' => $callback_query_id,
            'text' => $text
        ];
        
        return $this->request('answerCallbackQuery', $data);
    }
    
    private function request($method, $data) {
        $url = $this->apiUrl . $method;
        
        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data)
            ]
        ];
        
        $context = stream_context_create($options);
        $result = file_get_contents($url, false, $context);
        
        return $result ? json_decode($result, true) : false;
    }

    // Редактирование сообщения
public function editMessageText($chat_id, $message_id, $text, $parse_mode = 'HTML') {
    $data = [
        'chat_id' => $chat_id,
        'message_id' => $message_id,
        'text' => $text,
        'parse_mode' => $parse_mode
    ];
    
    return $this->request('editMessageText', $data);
}
}

// Создание экземпляра бота
$telegramBot = new TelegramBot(TELEGRAM_BOT_TOKEN);



// Функция для отправки уведомления о новом бронировании
function sendNewBookingNotification($booking_id) {
    global $pdo, $telegramBot;
    
    try {
        // Получаем информацию о бронировании
        $stmt = $pdo->prepare("
            SELECT b.*, u.full_name, p.name as pet_name, s.name as service_name 
            FROM bookings b 
            LEFT JOIN users u ON b.user_id = u.id 
            LEFT JOIN pets p ON b.pet_id = p.id 
            LEFT JOIN services s ON b.service_id = s.id 
            WHERE b.id = ?
        ");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
        
        if ($booking) {
            $dates = date('d.m.Y', strtotime($booking['start_date'])) . ' - ' . date('d.m.Y', strtotime($booking['end_date']));
            $price = number_format($booking['total_price'], 0, ',', ' ') . ' ₽';
            
            $telegramBot->sendBookingNotification(
                ADMIN_CHAT_ID,
                $booking_id,
                $booking['full_name'],
                $booking['pet_name'],
                $booking['service_name'],
                $dates,
                $price
            );
            
            return true;
        }
    } catch (Exception $e) {
        error_log("Ошибка отправки уведомления: " . $e->getMessage());
    }
    
    return false;
}

// ТОЛЬКО ОДНА ФУНКЦИЯ testBotConnection - УДАЛИ ВТОРУЮ!
function testBotConnection() {
    $result = sendTelegramNotification(ADMIN_CHAT_ID, "🤖 Бот подключен к сайту!");
    return $result['ok'] ?? false;
}

?>

