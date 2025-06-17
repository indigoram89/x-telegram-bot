<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PostProcessorService;

class FetchXPosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'x:fetch-posts {--silent : Не выводить детали}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Получает новые посты из X и отправляет их в Telegram';

    /**
     * Execute the console command.
     */
    public function handle(PostProcessorService $processor)
    {
        if (!$this->option('silent')) {
            $this->info('Начинаю получение новых постов из X...');
        }

        try {
            $result = $processor->fetchAndProcessPosts();

            if (!$this->option('silent')) {
                $this->info("Обработка завершена:");
                $this->line("  - Обработано постов: {$result['processed']}");
                $this->line("  - Отправлено в Telegram: {$result['sent']}");
                
                if ($result['errors'] > 0) {
                    $this->warn("  - Ошибок: {$result['errors']}");
                }
            }

            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Ошибка при обработке постов: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
