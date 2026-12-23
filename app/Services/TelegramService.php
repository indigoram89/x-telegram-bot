<?php

namespace App\Services;

use SergiX44\Nutgram\Nutgram;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private Nutgram $bot;
    private string $chatId;

    public function __construct()
    {
        $this->bot = new Nutgram(config('services.telegram.bot_token'));
        $this->chatId = config('services.telegram.chat_id');
    }

    public function sendPost(array $postData): array
    {
        try {
            $message = $this->formatMessage($postData);
            
            if (!empty($postData['media_urls'])) {
                return $this->sendWithMedia($message, $postData['media_urls']);
            }

            $result = $this->bot->sendMessage(
                text: $message,
                chat_id: $this->chatId,
                parse_mode: 'HTML',
                disable_web_page_preview: true
            );

            if ($result !== null) {
                return ['success' => true, 'message_id' => $result->message_id];
            }

            return ['success' => false, 'message_id' => null];

        } catch (\Exception $e) {
            Log::error('Telegram send error', [
                'error' => $e->getMessage(),
                'post_id' => $postData['id'] ?? 'unknown'
            ]);
            return ['success' => false, 'message_id' => null];
        }
    }

    private function formatMessage(array $postData): string
    {
        $author = $postData['author'];
        $text = $postData['text'];
        
        // Проверяем, является ли это репостом
        if ($this->isRetweet($text)) {
            return $this->formatRetweet($postData);
        }
        
        $message = "<b>{$author['name']}</b> (@{$author['username']})\n\n";
        $message .= $this->escapeHtml($text);
        
        $xUrl = "https://x.com/{$author['username']}/status/{$postData['id']}";
        $message .= "\n\n<a href=\"{$xUrl}\">🔗 Открыть в X</a>";
        
        return $message;
    }

    private function isRetweet(string $text): bool
    {
        return str_starts_with($text, 'RT @');
    }

    private function formatRetweet(array $postData): string
    {
        $author = $postData['author'];
        $text = $postData['text'];
        
        // Извлекаем информацию о репосте: RT @username: текст
        if (preg_match('/^RT @(\w+): (.+)$/s', $text, $matches)) {
            $originalAuthor = $matches[1];
            $originalText = $matches[2];
            
            $message = "🔄 <b>{$author['name']}</b> (@{$author['username']}) <i>репостнул:</i>\n\n";
            $message .= "<b>@{$originalAuthor}</b>\n";
            $message .= $this->escapeHtml($originalText);
        } else {
            // Если формат не распознан, используем обычное форматирование
            $message = "🔄 <b>{$author['name']}</b> (@{$author['username']})\n\n";
            $message .= $this->escapeHtml($text);
        }
        
        $xUrl = "https://x.com/{$author['username']}/status/{$postData['id']}";
        $message .= "\n\n<a href=\"{$xUrl}\">🔗 Открыть в X</a>";
        
        return $message;
    }

    private function sendWithMedia(string $message, array $mediaUrls): array
    {
        try {
            if (count($mediaUrls) === 1) {
                $result = $this->bot->sendPhoto(
                    photo: $mediaUrls[0],
                    caption: $message,
                    chat_id: $this->chatId,
                    parse_mode: 'HTML'
                );
            } else {
                $mediaGroup = array_map(function ($url, $index) use ($message) {
                    return [
                        'type' => 'photo',
                        'media' => $url,
                        'caption' => $index === 0 ? $message : null,
                        'parse_mode' => $index === 0 ? 'HTML' : null
                    ];
                }, $mediaUrls, array_keys($mediaUrls));

                $result = $this->bot->sendMediaGroup(
                    media: $mediaGroup,
                    chat_id: $this->chatId
                );
            }

            if ($result !== null) {
                // Для media group берем ID первого сообщения
                $message_id = is_array($result) ? $result[0]->message_id : $result->message_id;
                return ['success' => true, 'message_id' => $message_id];
            }

            return ['success' => false, 'message_id' => null];

        } catch (\Exception $e) {
            Log::error('Telegram media send error', [
                'error' => $e->getMessage(),
                'media_count' => count($mediaUrls)
            ]);
            
            return $this->sendText($message);
        }
    }

    private function sendText(string $message): array
    {
        try {
            $result = $this->bot->sendMessage(
                text: $message,
                chat_id: $this->chatId,
                parse_mode: 'HTML',
                disable_web_page_preview: true
            );

            if ($result !== null) {
                return ['success' => true, 'message_id' => $result->message_id];
            }

            return ['success' => false, 'message_id' => null];
        } catch (\Exception $e) {
            Log::error('Telegram text fallback error', ['error' => $e->getMessage()]);
            return ['success' => false, 'message_id' => null];
        }
    }

    private function escapeHtml(string $text): string
    {
        // Экранируем только специальные HTML-символы для Telegram
        $text = str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], $text);
        return $text;
    }

    public function sendStatus(string $message): bool
    {
        try {
            $result = $this->bot->sendMessage(
                text: $message,
                chat_id: $this->chatId
            );

            return $result !== null;
        } catch (\Exception $e) {
            Log::error('Telegram status error', ['error' => $e->getMessage()]);
            return false;
        }
    }
}