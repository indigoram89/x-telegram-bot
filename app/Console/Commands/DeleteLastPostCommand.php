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
            // Пытаемся удалить из Telegram (это сложно, так как нужен message_id)
            $this->warn('Внимание: Автоматическое удаление из Telegram не поддерживается.');
            $this->info('Вам нужно будет удалить сообщение вручную в Telegram чате.');
            
            $chat_id = config('services.telegram.chat_id');
            $this->line("Chat ID: {$chat_id}");
            $this->line("Текст для поиска: @{$last_post->author_username}");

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
