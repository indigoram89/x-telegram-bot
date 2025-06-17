# План разработки сервиса X-Telegram Bot

## 1. Выбор пакетов для интеграции с X API
Рекомендую рассмотреть:
- **abraham/twitteroauth** - популярный и стабильный пакет для работы с Twitter/X API v2
- **noweh/twitter-api-v2-php** - современный пакет с поддержкой Twitter API v2
- **atymic/twitter** - Laravel-ориентированный пакет с удобной интеграцией

## 2. Архитектура приложения
```
├── app/
│   ├── Services/
│   │   ├── XApiService.php         # Работа с X API
│   │   ├── TelegramService.php     # Отправка постов в Telegram
│   │   └── PostProcessorService.php # Обработка и фильтрация постов
│   ├── Console/Commands/
│   │   └── FetchXPosts.php         # Artisan команда
│   ├── Models/
│   │   └── ProcessedPost.php       # Модель для хранения обработанных постов
│   └── Http/Controllers/
│       └── TelegramBotController.php # Webhook/polling контроллер
```

## 3. Этапы реализации

### Этап 1: Настройка окружения
- Установка nutgram/nutgram
- Установка выбранного пакета для X API
- Настройка .env переменных:
  ```
  X_API_KEY=
  X_API_SECRET=
  X_ACCESS_TOKEN=
  X_ACCESS_TOKEN_SECRET=
  
  TELEGRAM_BOT_TOKEN=
  TELEGRAM_CHAT_ID=
  ```

### Этап 2: Базовая структура
- Создание миграции для таблицы `processed_posts` (хранение ID обработанных постов)
- Создание моделей и сервисов
- Настройка Nutgram в режиме polling

### Этап 3: Интеграция с X API
- Реализация получения timeline (home_timeline endpoint)
- Фильтрация новых постов
- Обработка медиа-контента

### Этап 4: Telegram бот
- Настройка команд бота (/start, /status, /fetch)
- Форматирование постов для Telegram
- Обработка медиа (фото, видео)

### Этап 5: Автоматизация
- Создание artisan команды `x:fetch-posts`
- Настройка Task Scheduling в `app/Console/Kernel.php`
- Добавление логирования

## 4. Ключевые особенности реализации
- Использование БД для отслеживания обработанных постов
- Обработка rate limits X API
- Форматирование длинных постов для Telegram
- Поддержка медиа-контента
- Graceful error handling

## 5. Дополнительные возможности
- Фильтры по ключевым словам
- Настройка частоты обновлений через бота
- Поддержка нескольких Telegram каналов
- Веб-интерфейс для мониторинга