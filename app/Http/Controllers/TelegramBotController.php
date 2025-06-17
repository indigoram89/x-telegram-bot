<?php

namespace App\Http\Controllers;

use App\Services\PostProcessorService;
use SergiX44\Nutgram\Nutgram;
use Illuminate\Support\Facades\Log;

class TelegramBotController extends Controller
{
    private Nutgram $bot;

    public function __construct()
    {
        $this->bot = new Nutgram(config('services.telegram.bot_token'));
        $this->registerHandlers();
    }

    public function handle()
    {
        try {
            $this->bot->run();
        } catch (\Exception $e) {
            Log::error('Telegram bot error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    public function startPolling()
    {
        try {
            Log::info('Starting Telegram bot polling...');
            $this->bot->run();
        } catch (\Exception $e) {
            Log::error('Telegram polling error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
    }

    private function registerHandlers()
    {
        $this->bot->onCommand('start', function (Nutgram $bot) {
            $bot->sendMessage(
                '🤖 X-Telegram Bot запущен!

Доступные команды:
/start - Показать это сообщение
/status - Статистика обработки постов
/fetch - Запустить получение новых постов
/help - Помощь

Бот автоматически получает новые посты из вашей ленты X каждый час.',
                parse_mode: 'HTML'
            );
        });

        $this->bot->onCommand('status', function (Nutgram $bot) {
            try {
                $processor = app(PostProcessorService::class);
                $stats = $processor->getProcessingStats();

                $message = "📊 <b>Статистика за последние 7 дней:</b>\n\n";
                $message .= "🔄 Обработано постов: {$stats['total_processed']}\n";
                $message .= "📤 Отправлено в Telegram: {$stats['total_sent']}\n\n";
                $message .= "<b>Последние посты:</b>\n";

                foreach ($stats['recent_posts'] as $post) {
                    $status = $post['sent_to_telegram'] ? '✅' : '⏳';
                    $message .= "{$status} @{$post['author']}: {$post['content_preview']}\n";
                }

                $bot->sendMessage($message, parse_mode: 'HTML');

            } catch (\Exception $e) {
                Log::error('Status command error', ['error' => $e->getMessage()]);
                $bot->sendMessage('❌ Ошибка при получении статистики');
            }
        });

        $this->bot->onCommand('fetch', function (Nutgram $bot) {
            try {
                $bot->sendMessage('🔄 Начинаю поиск новых постов...');
                
                $processor = app(PostProcessorService::class);
                $result = $processor->fetchAndProcessPosts();

                $message = "✅ <b>Обработка завершена</b>\n\n";
                $message .= "📥 Обработано: {$result['processed']}\n";
                $message .= "📤 Отправлено: {$result['sent']}\n";
                
                if ($result['errors'] > 0) {
                    $message .= "⚠️ Ошибок: {$result['errors']}\n";
                }

                $bot->sendMessage($message, parse_mode: 'HTML');

            } catch (\Exception $e) {
                Log::error('Fetch command error', ['error' => $e->getMessage()]);
                $bot->sendMessage('❌ Ошибка при получении постов');
            }
        });

        $this->bot->onCommand('help', function (Nutgram $bot) {
            $bot->sendMessage(
                '🆘 <b>Помощь по X-Telegram Bot</b>

<b>Что делает бот:</b>
• Получает новые посты из вашей ленты X (Twitter)
• Фильтрует их (исключает ретвиты и ответы)
• Отправляет в этот Telegram чат
• Сохраняет информацию о обработанных постах

<b>Команды:</b>
/start - Приветственное сообщение
/status - Статистика за последние 7 дней
/fetch - Принудительно получить новые посты
/help - Эта справка

<b>Автоматическая работа:</b>
Бот автоматически проверяет новые посты каждый час через cron.

<b>Настройка:</b>
Для работы нужны API ключи X и токен Telegram бота в файле .env',
                parse_mode: 'HTML'
            );
        });

        $this->bot->onText('.*', function (Nutgram $bot) {
            $bot->sendMessage(
                'Используйте команды для управления ботом. Напишите /help для справки.'
            );
        });
    }
}