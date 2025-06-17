<?php

namespace App\Services;

use Abraham\TwitterOAuth\TwitterOAuth;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class XApiService
{
    private TwitterOAuth $connection;

    public function __construct()
    {
        $this->connection = new TwitterOAuth(
            config('services.x.api_key'),
            config('services.x.api_secret'),
            config('services.x.access_token'),
            config('services.x.access_token_secret')
        );

        $this->connection->setApiVersion('2');
    }

    public function getHomeTimeline(int $maxResults = 20, ?string $sinceId = null): Collection
    {
        try {
            // Используем ID пользователя из конфигурации
            $userId = config('services.x.user_id');
            if (!$userId) {
                Log::error('X_USER_ID not set in configuration');
                return collect();
            }

            $parameters = [
                'max_results' => min($maxResults, 100),
                'tweet.fields' => 'id,text,created_at,author_id,attachments',
                'user.fields' => 'id,name,username',
                'expansions' => 'author_id,attachments.media_keys',
                'media.fields' => 'type,url,preview_image_url'
            ];

            if ($sinceId) {
                $parameters['since_id'] = $sinceId;
            }

            $response = $this->connection->get("users/{$userId}/timelines/reverse_chronological", $parameters);

            $httpCode = $this->connection->getLastHttpCode();
            
            if ($httpCode !== 200) {
                if ($httpCode === 429) {
                    Log::warning('X API Rate limit exceeded', [
                        'code' => $httpCode,
                        'message' => 'Превышен лимит запросов. Попробуйте позже.'
                    ]);
                } else {
                    Log::error('X API Error', [
                        'code' => $httpCode,
                        'response' => $response
                    ]);
                }
                return collect();
            }

            return $this->formatTweets($response);

        } catch (\Exception $e) {
            Log::error('X API Exception', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return collect();
        }
    }

    private function getCurrentUserId(): ?string
    {
        try {
            $response = $this->connection->get('users/me');
            
            if ($this->connection->getLastHttpCode() === 200 && isset($response->data->id)) {
                return $response->data->id;
            }
            
            Log::error('Failed to get current user ID', [
                'code' => $this->connection->getLastHttpCode(),
                'response' => $response
            ]);
            return null;
            
        } catch (\Exception $e) {
            Log::error('Exception getting user ID', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function formatTweets($response): Collection
    {
        if (!isset($response->data)) {
            return collect();
        }

        $users = collect($response->includes->users ?? [])->keyBy('id');
        $media = collect($response->includes->media ?? [])->keyBy('media_key');

        return collect($response->data)->map(function ($tweet) use ($users, $media) {
            $author = $users->get($tweet->author_id);
            $mediaUrls = [];

            if (isset($tweet->attachments->media_keys)) {
                foreach ($tweet->attachments->media_keys as $mediaKey) {
                    $mediaItem = $media->get($mediaKey);
                    if ($mediaItem) {
                        $mediaUrls[] = $mediaItem->url ?? $mediaItem->preview_image_url;
                    }
                }
            }

            return [
                'id' => $tweet->id,
                'text' => $tweet->text,
                'created_at' => Carbon::parse($tweet->created_at),
                'author' => [
                    'id' => $author->id ?? null,
                    'name' => $author->name ?? 'Unknown',
                    'username' => $author->username ?? 'unknown'
                ],
                'media_urls' => array_filter($mediaUrls)
            ];
        });
    }

    public function getRateLimitStatus(): array
    {
        try {
            $response = $this->connection->get('application/rate_limit_status');
            return (array) $response;
        } catch (\Exception $e) {
            Log::error('Rate limit check failed', ['error' => $e->getMessage()]);
            return [];
        }
    }
}