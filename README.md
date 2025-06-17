# X-Telegram Bot

Сервис для автоматической пересылки новых постов из ленты X (Twitter) в Telegram через бота.

## Возможности

- ✅ Получение новых постов из home timeline X через API v2
- ✅ Фильтрация ретвитов и ответов
- ✅ Отправка постов в Telegram с медиа-контентом
- ✅ Автоматический запуск каждый час через cron
- ✅ Telegram бот с командами управления
- ✅ Режим polling для разработки
- ✅ Логирование и обработка ошибок

## Установка

1. **Клонирование и установка зависимостей:**
```bash
git clone <repository>
cd x-telegram-bot
composer install
```

2. **Настройка окружения:**
```bash
cp .env.example .env
php artisan key:generate
```

3. **Настройка базы данных:**
```bash
# Используется SQLite по умолчанию
php artisan migrate
```

## Настройка API ключей

### X (Twitter) API

1. Создайте приложение на [developer.twitter.com](https://developer.twitter.com)
2. Получите следующие ключи:
   - API Key
   - API Key Secret  
   - Access Token
   - Access Token Secret

3. Добавьте в `.env`:
```env
X_API_KEY=your_api_key
X_API_SECRET=your_api_secret
X_ACCESS_TOKEN=your_access_token
X_ACCESS_TOKEN_SECRET=your_access_token_secret
```

### Telegram Bot

1. Создайте бота через [@BotFather](https://t.me/BotFather)
2. Получите токен бота
3. Узнайте ID чата (можно через [@userinfobot](https://t.me/userinfobot))

4. Добавьте в `.env`:
```env
TELEGRAM_BOT_TOKEN=your_bot_token
TELEGRAM_CHAT_ID=your_chat_id
```

## Запуск

### Режим разработки (polling)

```bash
php artisan telegram:polling
```

### Получение постов вручную

```bash
php artisan x:fetch-posts
```

### Автоматический режим (cron)

Добавьте в crontab:
```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

## Команды Telegram бота

- `/start` - Приветственное сообщение
- `/status` - Статистика обработки постов за 7 дней
- `/fetch` - Принудительно получить новые посты
- `/help` - Справка по командам

## Структура проекта

```
app/
├── Services/
│   ├── XApiService.php         # Работа с X API
│   ├── TelegramService.php     # Отправка в Telegram
│   └── PostProcessorService.php # Обработка постов
├── Console/Commands/
│   ├── TelegramPolling.php     # Polling режим
│   └── FetchXPosts.php         # Получение постов
├── Models/
│   └── ProcessedPost.php       # Модель обработанных постов
└── Http/Controllers/
    └── TelegramBotController.php # Контроллер бота
```

## Логирование

Логи сохраняются в `storage/logs/laravel.log`:
- Информация о обработке постов
- Ошибки API X и Telegram
- Статистика отправленных сообщений

## Возможные ошибки и решения

### X API Errors
- Проверьте правильность API ключей
- Убедитесь что у приложения есть доступ к чтению timeline
- Проверьте лимиты запросов

### Telegram Errors  
- Убедитесь что бот добавлен в чат
- Проверьте правильность chat_id
- Убедитесь что бот имеет права на отправку сообщений

### База данных
- Убедитесь что файл `database/database.sqlite` существует
- Запустите миграции: `php artisan migrate`

## Дополнительные возможности

Можно расширить функционал:
- Фильтрация по ключевым словам
- Поддержка нескольких Telegram каналов
- Веб-интерфейс для мониторинга
- Настройка интервалов обновления