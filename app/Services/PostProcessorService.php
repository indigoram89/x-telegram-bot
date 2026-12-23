<?php

namespace App\Services;

use App\Models\ProcessedPost;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class PostProcessorService
{
    public function __construct(
        private XApiService $xApiService,
        private TelegramService $telegramService
    ) {}

    public function fetchAndProcessPosts(): array
    {
        Log::info('Starting post processing');

        $lastProcessedPost = ProcessedPost::latest('x_created_at')->first();
        $sinceId = $lastProcessedPost?->x_post_id;

        $posts = $this->xApiService->getHomeTimeline(20, $sinceId);
        
        Log::info('API Response', ['posts_count' => $posts->count(), 'since_id' => $sinceId]);
        
        if ($posts->isEmpty()) {
            Log::info('No new posts found');
            return ['processed' => 0, 'sent' => 0, 'errors' => 0];
        }

        Log::info('Found posts', ['count' => $posts->count(), 'first_post_id' => $posts->first()['id'] ?? 'none']);

        $stats = ['processed' => 0, 'sent' => 0, 'errors' => 0];

        foreach ($posts as $post) {
            try {
                if ($this->isPostAlreadyProcessed($post['id'])) {
                    continue;
                }

                $processedPost = $this->savePost($post);
                $stats['processed']++;

                if ($this->shouldSendPost($post)) {
                    $result = $this->telegramService->sendPost($post);
                    
                    if ($result['success']) {
                        $processedPost->update([
                            'telegram_sent_at' => now(),
                            'telegram_message_id' => $result['message_id']
                        ]);
                        $stats['sent']++;
                        Log::info('Post sent to Telegram', [
                            'post_id' => $post['id'], 
                            'message_id' => $result['message_id']
                        ]);
                    } else {
                        $stats['errors']++;
                        Log::warning('Failed to send post to Telegram', ['post_id' => $post['id']]);
                    }
                }

            } catch (\Exception $e) {
                $stats['errors']++;
                Log::error('Error processing post', [
                    'post_id' => $post['id'] ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
            }
        }

        Log::info('Post processing completed', $stats);
        return $stats;
    }

    private function isPostAlreadyProcessed(string $postId): bool
    {
        return ProcessedPost::where('x_post_id', $postId)->exists();
    }

    private function savePost(array $post): ProcessedPost
    {
        return ProcessedPost::create([
            'x_post_id' => $post['id'],
            'author_username' => $post['author']['username'],
            'author_name' => $post['author']['name'],
            'content' => $post['text'],
            'media_urls' => $post['media_urls'],
            'x_created_at' => $post['created_at'],
        ]);
    }

    private function shouldSendPost(array $post): bool
    {
        if (empty($post['text'])) {
            return false;
        }

        if ($this->isReply($post['text'])) {
            return false;
        }

        return true;
    }

    private function isRetweet(string $text): bool
    {
        return str_starts_with($text, 'RT @');
    }

    private function isReply(string $text): bool
    {
        return str_starts_with($text, '@');
    }

    public function getProcessingStats(int $days = 7): array
    {
        $startDate = Carbon::now()->subDays($days);

        return [
            'total_processed' => ProcessedPost::where('created_at', '>=', $startDate)->count(),
            'total_sent' => ProcessedPost::whereNotNull('telegram_sent_at')
                ->where('created_at', '>=', $startDate)->count(),
            'recent_posts' => ProcessedPost::with([])
                ->where('created_at', '>=', $startDate)
                ->latest('x_created_at')
                ->limit(10)
                ->get()
                ->map(function ($post) {
                    return [
                        'author' => $post->author_username,
                        'content_preview' => substr($post->content, 0, 50) . '...',
                        'sent_to_telegram' => !is_null($post->telegram_sent_at),
                        'created_at' => $post->x_created_at->format('Y-m-d H:i:s')
                    ];
                })
        ];
    }
}