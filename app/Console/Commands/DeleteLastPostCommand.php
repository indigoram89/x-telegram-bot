<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ProcessedPost;
use SergiX44\Nutgram\Nutgram;

class DeleteLastPostCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'x:delete-last-post {--force : Принудительное удаление без подтверждения}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Удаление последнего поста из базы данных и Telegram чата';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $last_post = ProcessedPost::whereNotNull('telegram_sent_at')
            ->latest('telegram_sent_at')
            ->first();

        if (!$last_post) {
            $this->info('Нет постов для удаления');
            return Command::SUCCESS;
        }

        $this->info("Найден последний пост:");
        $this->line("ID: {$last_post->x_post_id}");
        $this->line("Автор: @{$last_post->author_username}");
        $this->line("Содержимое: " . substr($last_post->content, 0, 100) . "...");
        $this->line("Отправлен в Telegram: {$last_post->telegram_sent_at}");

        if (!$this->option('force')) {
            if (!$this->confirm('Удалить этот пост из базы данных и попытаться удалить из Telegram?')) {
                $this->info('Отменено');
                return Command::SUCCESS;
            }
        }

        try {
            // Пытаемся удалить из Telegram если есть message_id
            if ($last_post->telegram_message_id) {
                $this->info('Удаление сообщения из Telegram...');
                
                $bot = new Nutgram(config('services.telegram.bot_token'));
                $delete_result = $bot->deleteMessage(
                    chat_id: config('services.telegram.chat_id'),
                    message_id: $last_post->telegram_message_id
                );
                
                if ($delete_result) {
                    $this->info('Сообщение успешно удалено из Telegram');
                } else {
                    $this->warn('Не удалось удалить сообщение из Telegram (возможно, оно уже удалено)');
                }
            } else {
                $this->warn('Message ID не найден, невозможно удалить из Telegram автоматически');
                $this->info('Найдите и удалите сообщение вручную: @' . $last_post->author_username);
            }

            // Удаляем из базы данных
            $last_post->delete();
            $this->info('Пост успешно удален из базы данных');

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Ошибка при удалении поста: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
