-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Ноя 29 2025 г., 02:26
-- Версия сервера: 8.0.30
-- Версия PHP: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `rainbov_shelter`
--

-- --------------------------------------------------------

--
-- Структура таблицы `blog_posts`
--

CREATE TABLE `blog_posts` (
  `id` int NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `excerpt` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `author` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `blog_posts`
--

INSERT INTO `blog_posts` (`id`, `title`, `content`, `excerpt`, `author`, `image`, `created_at`, `updated_at`) VALUES
(1, 'Как подготовить питомца к отпуску', 'Для подготовки питомца к отпуску необходимо решить, кто будет за ним ухаживать, оформить ветеринарные документы, а также психологически подготовить его к разлуке, особенно если вы планируете путешествовать вместе. Заранее определите, останется ли питомец дома под присмотром, поедет с вами или отправится в гостиницу для животных. Важно заранее посетить ветеринара для профилактического осмотра и сделать необходимые прививки и обработки от паразитов. \r\nДокументы\r\nВетеринарный паспорт: Убедитесь, что все прививки, особенно от бешенства, актуальны и внесены в паспорт.\r\nСправка о состоянии здоровья: Для поездок по России (например, на поезде или самолете) может потребоваться ветеринарное свидетельство формы №1.\r\nЧипирование: Многие страны требуют чипирование животного для въезда.\r\nДля поездок за границу: Заранее узнайте требования страны назначения, так как они могут включать дополнительные прививки, карантин или специальные бланки. \r\nПсихологическая подготовка\r\nПостепенное увеличение времени одиночества: Начните с коротких отлучек (15-20 минут), постепенно увеличивая время, чтобы животное привыкло.\r\nРитуалы: Отучите питомца ассоциировать ваши сборы (взять ключи, надеть обувь) с вашим уходом, совершая эти действия, но не уходя сразу.\r\nПрощание: Старайтесь не прощаться громко и долго, чтобы не усилить тревогу питомца. Оставьте ему любимые игрушки или предмет с вашим запахом.\r\nСоблюдайте режим: Сохраняйте привычный график кормления, прогулок и игр. \r\nЕсли питомец остается дома\r\nКто будет ухаживать: Найдите человека, который сможет регулярно навещать питомца, кормить и выводить на прогулку, особенно если вы уезжаете надолго.\r\nПодготовьте все необходимое: Заранее купите достаточно привычного корма и оставьте его в достаточном количестве.\r\nСовременные технологии: Используйте \"умные\" кормушки и поилки, которые могут дозировать корм и воду по расписанию. \r\nЕсли вы путешествуете вместе\r\nПриучите к переноске: Начните приучать питомца к переноске или боксу за несколько месяцев до поездки. Положите в него игрушки и подстилку, чтобы он привык к новому месту.\r\nПриучите к транспорту: Регулярно совершайте короткие поездки на машине в переноске, чтобы животное привыкло к движению.\r\nПозаботьтесь о комфорте: Возьмите с собой любимые игрушки, подстилку, корм и воду. Если предстоит длительный перелет, приучите животное пить из специальной поилки, если она нужна.\r\nЗащита от солнца и насекомых: Если едете на море или в лес, позаботьтесь о защите питомца от солнца, надев на него солнцезащитный крем и избегая прогулок в пик жары. \r\nЕсли вы оставляете питомца на передержке\r\nВыбор места: Выбирайте зоогостиницу или зооняню, исходя из индивидуальных особенностей вашего питомца (темперамент, пол, возраст).\r\nПредупредите о нюансах: Обязательно сообщите ухаживающему лицу об особенностях характера и поведения питомца, чтобы избежать проблем с другими животными на передержке.', 'Полезные советы по подготовке вашего питомца к пребыванию в гостинице', 'Администратор', 'uploads/blog/692838a64f9f9_1764243622.jpg', '2025-11-23 09:07:32', '2025-11-27 11:40:22'),
(6, 'CBD-масло для животных: модный тренд или реальная помощь? Ветеринарный врач отвечает на главные вопросы 🐕🌿', 'CBD-масло для животных: модный тренд или реальная помощь? Ветеринарный врач отвечает на главные вопросы 🐕🌿\r\nЧто происходит на рынке?\r\nВ последние годы полки зоомагазинов заполнились продуктами с CBD. Владельцы животных массово покупают \"чудо-капли\" от стресса, боли и аллергии. Но так ли они безопасны? Давайте разбираться с экспертом.\r\n\r\nРеальные случаи из практики:\r\n✅ Когда CBD действительно помог:\r\n*«У 8-летнего лабрадора Тайсона был диагностирован артрит. Владелец начал давать CBD-масло в дополнение к основной терапии. Через 3 недели собака стала активнее, появилась \"искорка в глазах\". Но важно: это было именно дополнение к лечению, а не замена его»* — рассказывает ветеринар Ирина Петрова.\r\n\r\n❌ Когда навредил:\r\n«Кот Барсик получил тяжелую интоксикацию после приема \"натурального\" CBD из непроверенного источника. Оказалось, в составе были следы тяжелых металлов».\r\n\r\nЧто говорит наука? 🔬\r\nДоказанные эффекты:\r\n\r\nСнижение тревожности у собак во время фейерверков\r\n\r\nУмеренное обезболивающее действие при хронических болях\r\n\r\nПротивовоспалительный эффект при артритах\r\n\r\nМифы:\r\n\r\n\"Вылечит рак\" — нет научных подтверждений\r\n\r\n\"Полностью заменит традиционную терапию\" — опасно для жизни питомца!\r\n\r\n\"Абсолютно безопасно\" — возможны побочные эффекты\r\n\r\nПравила безопасности, которые спасут жизнь:\r\nТолько после консультации с ветеринаром!\r\n\r\nПроверяйте сертификаты качества (не доверяйте надписи \"натуральный\")\r\n\r\nНачинайте с микродоз — 0.1 мг на 1 кг веса\r\n\r\nВыбирайте продукты, созданные specifically для животных\r\n\r\nИзбегайте составов с THC — для животных это яд!\r\n\r\nАльтернативы, которые работают:\r\nЕсли боитесь давать CBD, но хотите помочь питомцу:\r\n\r\nФеромон-диффузоры от стресса\r\n\r\nОртопедические матрасы при болях в суставах\r\n\r\nСпециализированные корма с противовоспалительными добавками\r\n\r\nФизиотерапия и массаж\r\n\r\nВывод от эксперта:\r\n«CBD может быть полезным инструментом в комплексной терапии, но не панацеей. Главное — профессиональный подход и отсутствие самолечения. Ваш питомец заслуживает научно обоснованной помощи, а не экспериментов!»', 'Что происходит на рынке?\r\nВ последние годы полки зоомагазинов заполнились продуктами с CBD. Владельцы животных массово покупают \"чудо-капли\" от стресса, боли и аллергии. Но так ли они безопасны? Давайте разбираться с экспертом.', 'Ветеринар', 'uploads/blog/6928460c50ffc_1764247052.jpg', '2025-11-27 12:37:32', '2025-11-27 12:37:32');

-- --------------------------------------------------------

--
-- Структура таблицы `bookings`
--

CREATE TABLE `bookings` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `pet_id` int DEFAULT NULL,
  `service_id` int DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `total_price` decimal(8,2) DEFAULT NULL,
  `special_requests` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `admin_notes` text,
  `cancelled_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `pet_id`, `service_id`, `start_date`, `end_date`, `status`, `total_price`, `special_requests`, `created_at`, `created_by`, `updated_at`, `admin_notes`, `cancelled_at`) VALUES
(34, 3, 11, 3, '2025-11-27', '2025-11-30', 'completed', '10500.00', '', '2025-11-27 14:57:26', 3, '2025-11-27 17:05:17', NULL, NULL),
(35, 3, 11, 6, '2025-11-27', '2025-12-07', 'completed', '40000.00', '', '2025-11-27 15:54:38', 3, '2025-11-27 17:05:17', NULL, '2025-11-27 15:55:29'),
(37, 3, 11, 2, '2025-12-01', '2026-01-10', 'completed', '100000.00', '', '2025-11-27 16:35:00', 3, '2025-11-27 17:05:17', NULL, NULL),
(38, 10, 12, 3, '2025-11-27', '2025-12-07', 'completed', '35000.00', '', '2025-11-27 17:04:34', 3, '2025-11-27 17:05:17', 'ываываываыва', NULL),
(39, 3, 11, 2, '2025-11-28', '2025-11-30', 'pending', '5000.00', '', '2025-11-28 11:41:49', 3, '2025-11-28 11:41:49', NULL, NULL),
(40, 3, 11, 1, '2025-11-28', '2025-12-03', 'pending', '7500.00', 'бла бла бла бла', '2025-11-28 20:44:44', 3, '2025-11-28 20:44:44', NULL, NULL),
(41, 3, 11, 3, '2025-11-29', '2025-12-07', 'pending', '28000.00', '', '2025-11-28 20:57:59', 3, '2025-11-28 20:57:59', NULL, NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `employees`
--

CREATE TABLE `employees` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `position` varchar(100) DEFAULT NULL,
  `bio` text,
  `photo` varchar(255) DEFAULT NULL,
  `experience_years` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `employees`
--

INSERT INTO `employees` (`id`, `name`, `position`, `bio`, `photo`, `experience_years`) VALUES
(2, 'Михаил Петров', 'Кинолог', 'Специалист по дрессировке и уходу за собаками', 'uploads/employees/69246d0028fa9_1763994880.jpg', 8),
(7, 'Михаил Петров', 'Грумер', 'Проф груммер', 'uploads/employees/69246ed7daa0d_1763995351.jpg', 5),
(8, 'Елена Сидорова', 'Грумер', 'Хороший грумер', 'uploads/employees/6928470614a67_1764247302.jpg', 4),
(9, 'Михаил Петров', 'массижист', 'ываываываыва', 'uploads/employees/692848898ed32_1764247689.jpg', 2);

-- --------------------------------------------------------

--
-- Структура таблицы `gallery`
--

CREATE TABLE `gallery` (
  `id` int NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `image_path` varchar(255) NOT NULL,
  `category` enum('pets','facility','team','activities') DEFAULT 'pets',
  `is_featured` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `description`, `image_path`, `category`, `is_featured`, `created_at`) VALUES
(1, 'Пес', 'Гуляем', 'uploads/gallery/69282d3a9560a_1764240698.jpg', 'pets', 0, '2025-11-27 10:51:38'),
(2, 'КОТ', 'котяра', 'uploads/gallery/69282e8c0b109_1764241036.jpg', 'pets', 0, '2025-11-27 10:57:16'),
(3, 'ГУляем', 'да', 'uploads/gallery/69282ea187bbe_1764241057.jpg', 'team', 0, '2025-11-27 10:57:37');

-- --------------------------------------------------------

--
-- Структура таблицы `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `pets`
--

CREATE TABLE `pets` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `name` varchar(50) NOT NULL,
  `type` enum('dog','cat','bird','rabbit','other') NOT NULL,
  `breed` varchar(50) DEFAULT NULL,
  `age` int DEFAULT NULL,
  `weight` decimal(4,2) DEFAULT NULL,
  `special_notes` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `pets`
--

INSERT INTO `pets` (`id`, `user_id`, `name`, `type`, `breed`, `age`, `weight`, `special_notes`) VALUES
(11, 3, 'Антон', 'cat', '', NULL, NULL, ''),
(12, 10, 'Антон', 'cat', 'Вислоухий', 4, '0.50', 'sdfsdfsdf');

-- --------------------------------------------------------

--
-- Структура таблицы `reviews`
--

CREATE TABLE `reviews` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `service_id` int DEFAULT NULL,
  `rating` int DEFAULT NULL,
  `comment` text,
  `approved` tinyint(1) DEFAULT '0',
  `author_name` varchar(100) DEFAULT NULL,
  `author_email` varchar(100) DEFAULT NULL,
  `admin_response` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Структура таблицы `services`
--

CREATE TABLE `services` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text,
  `price` decimal(8,2) DEFAULT NULL,
  `duration` int DEFAULT NULL,
  `icon` varchar(50) DEFAULT 'paw',
  `is_popular` tinyint(1) DEFAULT '0',
  `features` text,
  `image` varchar(255) DEFAULT NULL,
  `max_pets` int DEFAULT '1',
  `is_active` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `services`
--

INSERT INTO `services` (`id`, `name`, `description`, `price`, `duration`, `icon`, `is_popular`, `features`, `image`, `max_pets`, `is_active`) VALUES
(1, 'Стандартный номер', 'Комфортабельный номер с регулярными прогулками', '1500.00', 1, 'paw', 1, '', 'uploads/services/69298ae7f10c5_1764330215.jpg', 1, 1),
(2, 'Люкс номер', 'Просторный номер с дополнительными услугами', '2500.00', 1, 'paw', 1, '', 'uploads/services/69298b021d268_1764330242.jpg', 1, 1),
(3, 'VIP апартаменты', 'Элитные условия проживания', '3500.00', 1, 'paw', 0, '', 'uploads/services/69298b0920546_1764330249.jpg', 1, 1),
(6, 'фвыаываыва', 'вапывапывп', '4000.00', 1, 'walking', 0, 'ыапывапывапывапывап', NULL, 1, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `address` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `is_verified` tinyint(1) DEFAULT '0',
  `verification_token` varchar(100) DEFAULT NULL,
  `reset_token` varchar(100) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `telegram_chat_id` varchar(50) DEFAULT NULL,
  `telegram_code` varchar(20) DEFAULT NULL,
  `telegram_code_created` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `photo`, `address`, `created_at`, `is_verified`, `verification_token`, `reset_token`, `reset_token_expires`, `role`, `telegram_chat_id`, `telegram_code`, `telegram_code_created`) VALUES
(3, 'Админ', 'kavai@gmail.com', '$2y$10$HS5PJCtWsEOVkLnoIyU1jui09S5.anSquEyD7hzj7wifYG1Y/GuVu', 'Админ', '79149045756', 'uploads/users/692887557dff7_1764263765.jpg', '', '2025-11-24 07:52:57', 1, NULL, NULL, NULL, 'admin', '1254359639', '3e65f643', '2025-11-27 16:05:42'),
(10, 'Тест', 'test@gmail.com', '$2y$10$LfbaUzpjd6HuVLTUs8yLH.oRe5kMA5TFhcbg0R2KcPT1ZOt85XcHC', 'test', '79149045756', 'uploads/users/69289cb270751_1764269234.jpg', '', '2025-11-27 16:51:47', 1, NULL, NULL, NULL, 'admin', NULL, 'dc094923', '2025-11-28 04:47:46');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `blog_posts`
--
ALTER TABLE `blog_posts`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `pet_id` (`pet_id`),
  ADD KEY `service_id` (`service_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Индексы таблицы `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `pets`
--
ALTER TABLE `pets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `blog_posts`
--
ALTER TABLE `blog_posts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT для таблицы `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT для таблицы `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT для таблицы `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `pets`
--
ALTER TABLE `pets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT для таблицы `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `services`
--
ALTER TABLE `services`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`),
  ADD CONSTRAINT `bookings_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Ограничения внешнего ключа таблицы `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ограничения внешнего ключа таблицы `pets`
--
ALTER TABLE `pets`
  ADD CONSTRAINT `pets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ограничения внешнего ключа таблицы `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
