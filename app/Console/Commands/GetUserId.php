<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Abraham\TwitterOAuth\TwitterOAuth;

class GetUserId extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'x:get-user-id';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Получить ID текущего пользователя X';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $connection = new TwitterOAuth(
                config('services.x.api_key'),
                config('services.x.api_secret'),
                config('services.x.access_token'),
                config('services.x.access_token_secret')
            );
            $connection->setApiVersion('2');
            
            $response = $connection->get('users/me');
            
            if ($connection->getLastHttpCode() === 200 && isset($response->data)) {
                $user = $response->data;
                $this->info("Ваш ID: {$user->id}");
                $this->info("Username: @{$user->username}");
                $this->info("Name: {$user->name}");
                $this->line("\nДобавьте в .env файл:");
                $this->line("X_USER_ID={$user->id}");
            } else {
                $this->error('Ошибка получения данных пользователя');
                $this->line("HTTP Code: " . $connection->getLastHttpCode());
                $this->line("Response: " . json_encode($response));
            }
            
        } catch (\Exception $e) {
            $this->error('Ошибка: ' . $e->getMessage());
        }
        
        return Command::SUCCESS;
    }
}
