<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\TelegramBotController;

class TelegramPolling extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telegram:polling';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Запуск Telegram бота в режиме polling';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Запуск Telegram бота в режиме polling...');
        $this->info('Для остановки нажмите Ctrl+C');
        
        $controller = new TelegramBotController();
        $controller->startPolling();
        
        return Command::SUCCESS;
    }
}
