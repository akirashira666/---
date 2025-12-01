@echo off
title Telegram Bot Worker
echo 🤖 Запуск Telegram бота в режиме polling...
echo 🚀 Бот будет работать пока это окно открыто
echo ⏹️  Для остановки закрой окно или нажми Ctrl+C
echo.

php bot_polling_worker.php

pause