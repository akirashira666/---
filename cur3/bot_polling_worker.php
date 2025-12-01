<?php
// bot_polling_worker.php - бот с бесконечным циклом
include 'includes/config.php';
include 'includes/telegram_bot.php';

// Твой токен
define('BOT_TOKEN', '8497381801:AAEoeLht4tZPkT66fWmLIBbJfecCAD9oMj4');
define('ADMIN_CHAT_ID', '1254359639');

$last_update_id = 0;

echo "🤖 Telegram Bot Polling Worker запущен...\n";
echo "Нажми Ctrl+C для остановки\n\n";

// Создаем экземпляр бота
$telegramBot = new TelegramBot(BOT_TOKEN);

// Функция для обработки действий с бронированиями
function handleBookingAction($booking_id, $action, $admin_chat_id, $message_id) {
    global $pdo, $telegramBot;
    
    try {
        // Получаем информацию о бронировании
        $stmt = $pdo->prepare("
            SELECT b.*, u.full_name, u.telegram_chat_id, p.name as pet_name, s.name as service_name 
            FROM bookings b 
            LEFT JOIN users u ON b.user_id = u.id 
            LEFT JOIN pets p ON b.pet_id = p.id 
            LEFT JOIN services s ON b.service_id = s.id 
            WHERE b.id = ?
        ");
        $stmt->execute([$booking_id]);
        $booking = $stmt->fetch();
        
        if (!$booking) {
            $telegramBot->sendMessage($admin_chat_id, "❌ Бронирование не найдено!");
            return;
        }
        
        // Обновляем статус бронирования
        $stmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->execute([$action, $booking_id]);
        
        // Отправляем уведомление админу
        $status_text = $action === 'confirmed' ? '✅ ПОДТВЕРЖДЕНО' : '❌ ОТКЛОНЕНО';
        $telegramBot->sendMessage($admin_chat_id, 
            "📋 <b>СТАТУС БРОНИРОВАНИЯ ИЗМЕНЕН</b>\n\n" .
            "Бронирование #{$booking_id}\n" .
            "Клиент: {$booking['full_name']}\n" .
            "Питомец: {$booking['pet_name']}\n" .
            "Статус: <b>{$status_text}</b>"
        );
        
        // Отправляем уведомление клиенту (если привязан Telegram)
        if ($booking['telegram_chat_id']) {
            $client_message = $action === 'confirmed' 
                ? "🎉 Ваше бронирование #{$booking_id} подтверждено! Ждем вас и {$booking['pet_name']}!"
                : "😔 К сожалению, бронирование #{$booking_id} отклонено. Свяжитесь с нами для уточнения.";
            
            $telegramBot->sendMessage($booking['telegram_chat_id'], $client_message);
        }
        
        // Обновляем сообщение с кнопками (убираем их)
        $telegramBot->editMessageText(
            $admin_chat_id,
            $message_id,
            "📋 <b>БРОНИРОВАНИЕ #{$booking_id}</b>\n\n" .
            "👤 Клиент: {$booking['full_name']}\n" .
            "🐾 Питомец: {$booking['pet_name']}\n" .
            "🏠 Услуга: {$booking['service_name']}\n" .
            "📅 Даты: " . date('d.m.Y', strtotime($booking['start_date'])) . " - " . date('d.m.Y', strtotime($booking['end_date'])) . "\n" .
            "💰 Стоимость: {$booking['total_price']} ₽\n\n" .
            "✅ <b>СТАТУС: {$status_text}</b>",
            'HTML'
        );
        
        echo "✅ Бронирование #{$booking_id} обновлено: {$action}\n";
        
    } catch (Exception $e) {
        echo "❌ Ошибка обработки бронирования: " . $e->getMessage() . "\n";
        $telegramBot->sendMessage($admin_chat_id, "❌ Ошибка при обработке бронирования: " . $e->getMessage());
    }
}

// Функция для привязки аккаунта
function linkTelegramAccount($chat_id, $code) {
    global $pdo, $telegramBot;
    
    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE telegram_code = ?");
    $stmt->execute([$code]);
    $user = $stmt->fetch();
    
    if ($user) {
        $stmt = $pdo->prepare("UPDATE users SET telegram_chat_id = ?, telegram_code = NULL WHERE id = ?");
        $stmt->execute([$chat_id, $user['id']]);
        
        $telegramBot->sendMessage($chat_id, 
            "✅ Аккаунт успешно привязан!\n\n" .
            "Привет, {$user['full_name']}!\n" .
            "Теперь ты будешь получать уведомления о статусе своих бронирований."
        );
        return true;
    } else {
        $telegramBot->sendMessage($chat_id, 
            "❌ Неверный код привязки.\n" .
            "Получи новый код в личном кабинете на сайте."
        );
        return false;
    }
}

// Основной цикл бота
while (true) {
    try {
        $url = "https://api.telegram.org/bot" . BOT_TOKEN . "/getUpdates?offset=" . ($last_update_id + 1) . "&timeout=30";
        $result = file_get_contents($url);
        $updates = json_decode($result, true);
        
        if (isset($updates['result']) && is_array($updates['result'])) {
            foreach ($updates['result'] as $update) {
                $last_update_id = $update['update_id'];
                
                // Обработка обычных сообщений
                if (isset($update['message'])) {
                    $message = $update['message'];
                    $chat_id = $message['chat']['id'];
                    $text = $message['text'] ?? '';
                    $first_name = $message['from']['first_name'] ?? 'Пользователь';
                    
                    echo "[" . date('Y-m-d H:i:s') . "] 📨 От {$first_name}: {$text}\n";
                    
                    // Обработка команды /start
                    if (strpos($text, '/start') === 0) {
                        if (strpos($text, '/start ') === 0) {
                            $code = str_replace('/start ', '', $text);
                            echo "🔑 Код привязки: {$code}\n";
                            
                            if (linkTelegramAccount($chat_id, $code)) {
                                echo "✅ Аккаунт привязан!\n";
                            } else {
                                echo "❌ Ошибка привязки\n";
                            }
                        } else {
                            $telegramBot->sendMessage($chat_id, 
                                "👋 Привет! Я бот Радужного приюта.\n\n" .
                                "Я буду уведомлять тебя о статусе твоих бронирований.\n" .
                                "Для привязки аккаунта:\n" .
                                "1. Зайди в личный кабинет на сайте\n" . 
                                "2. Нажми 'Привязать Telegram'\n" .
                                "3. Отправь мне полученный код командой:\n" .
                                "<code>/start ТВОЙ_КОД</code>"
                            );
                            echo "📤 Отправлено приветственное сообщение\n";
                        }
                    }
                    
                    // Ответ на простые сообщения
                    elseif (!empty(trim($text)) && strpos($text, '/') !== 0) {
                        $telegramBot->sendMessage($chat_id, 
                            "🤖 Я пока умею только привязывать аккаунты и отправлять уведомления о бронированиях.\n\n" .
                            "Для привязки аккаунта используй код из личного кабинета."
                        );
                    }
                }
                
                // Обработка callback от кнопок
                if (isset($update['callback_query'])) {
                    $callback = $update['callback_query'];
                    $data = $callback['data'];
                    $chat_id = $callback['from']['id'];
                    $message_id = $callback['message']['message_id'];
                    
                    echo "[" . date('Y-m-d H:i:s') . "] 🔘 Callback: {$data}\n";
                    
                    // Обрабатываем действия с бронированиями
                    if (strpos($data, 'confirm_booking:') === 0) {
                        $booking_id = str_replace('confirm_booking:', '', $data);
                        handleBookingAction($booking_id, 'confirmed', $chat_id, $message_id);
                        
                    } elseif (strpos($data, 'reject_booking:') === 0) {
                        $booking_id = str_replace('reject_booking:', '', $data);
                        handleBookingAction($booking_id, 'cancelled', $chat_id, $message_id);
                    }
                    
                    // Отвечаем на callback (убираем "часики" у кнопки)
                    $telegramBot->answerCallbackQuery($callback['id'], "Обработано!");
                }
            }
        }
        
        // Ждем 1 секунду перед следующим запросом
        sleep(1);
        
    } catch (Exception $e) {
        echo "❌ Ошибка: " . $e->getMessage() . "\n";
        sleep(5); // Ждем 5 секунд при ошибке
    }
}
?>