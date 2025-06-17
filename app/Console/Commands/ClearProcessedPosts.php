<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ProcessedPost;

class ClearProcessedPosts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'x:clear-posts {--force : Принудительная очистка без подтверждения}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Очистка таблицы обработанных постов';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = ProcessedPost::count();
        
        if ($count === 0) {
            $this->info('Таблица уже пуста');
            return Command::SUCCESS;
        }
        
        $this->info("Найдено записей: {$count}");
        
        if (!$this->option('force')) {
            if (!$this->confirm('Удалить все записи?')) {
                $this->info('Отменено');
                return Command::SUCCESS;
            }
        }
        
        ProcessedPost::truncate();
        $this->info('Все записи удалены');
        
        return Command::SUCCESS;
    }
}
