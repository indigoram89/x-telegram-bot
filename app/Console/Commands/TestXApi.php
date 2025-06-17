<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\XApiService;

class TestXApi extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'x:test-api';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Тестирование подключения к X API';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Тестирование подключения к X API...');
        
        try {
            $connection = new \Abraham\TwitterOAuth\TwitterOAuth(
                config('services.x.api_key'),
                config('services.x.api_secret'),
                config('services.x.access_token'),
                config('services.x.access_token_secret')
            );
            $connection->setApiVersion('2');
            
            $userId = config('services.x.user_id');
            $this->info("Используем User ID: {$userId}");
            
            // Проверим доступ к /users/me
            $userResponse = $connection->get('users/me');
            $this->info("HTTP Code для /users/me: " . $connection->getLastHttpCode());
            if ($connection->getLastHttpCode() === 200) {
                $this->info("Пользователь: @{$userResponse->data->username}");
            } else {
                $this->error("Ошибка /users/me: " . json_encode($userResponse));
                return Command::FAILURE;
            }
            
            // Проверим timeline
            $parameters = [
                'max_results' => 5,
                'tweet.fields' => 'id,text,created_at,author_id',
                'user.fields' => 'id,name,username',
                'expansions' => 'author_id'
            ];
            
            $response = $connection->get("users/{$userId}/timelines/reverse_chronological", $parameters);
            $httpCode = $connection->getLastHttpCode();
            
            $this->info("HTTP Code для timeline: {$httpCode}");
            
            if ($httpCode === 200) {
                $count = isset($response->data) ? count($response->data) : 0;
                $this->info("Получено постов: {$count}");
                
                if ($count > 0) {
                    $this->info("Первые посты:");
                    foreach (array_slice($response->data, 0, 3) as $post) {
                        $this->line("- ID: {$post->id}: " . substr($post->text, 0, 80) . "...");
                    }
                }
            } else {
                $this->error("Ошибка timeline: " . json_encode($response));
                
                if ($httpCode === 403) {
                    $this->warn("Ошибка 403: Возможно, нет доступа к timeline endpoint. Требуется Essential+ план.");
                } elseif ($httpCode === 429) {
                    $this->warn("Ошибка 429: Превышен лимит запросов. Нужно подождать.");
                    $this->info("Попробуйте через 15 минут или используйте другой endpoint.");
                }
            }
            
        } catch (\Exception $e) {
            $this->error("Ошибка: " . $e->getMessage());
        }
        
        return Command::SUCCESS;
    }
}
