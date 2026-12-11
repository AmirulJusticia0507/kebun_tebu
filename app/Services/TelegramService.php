<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    public function send(User $user, string $type, string $message, array $data = []): bool
    {
        $token = config('services.telegram.bot_token');
        $chatId = config('services.telegram.chat_id');

        if (! $token || ! $chatId) {
            return false;
        }

        try {
            $response = Http::asJson()
                ->timeout(10)
                ->retry(2, 500)
                ->post(rtrim(config('services.telegram.api_url'), '/').'/bot'.$token.'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => $message,
                    'disable_web_page_preview' => true,
                ]);

            if (! $response->successful() || ! $response->json('ok')) {
                Log::warning('Telegram delivery failed.', ['user_id' => $user->id, 'status' => $response->status()]);
                throw new \RuntimeException('Telegram rejected the message.');
            }

            Notification::create([
                'type' => $type,
                'notifiable_type' => User::class,
                'notifiable_id' => $user->id,
                'data' => $data + ['message' => $message],
                'read_at' => now(),
                'channel' => 'telegram',
                'sent_at' => now(),
            ]);

            return true;
        } catch (\Throwable $exception) {
            Log::warning('Telegram delivery error.', ['user_id' => $user->id, 'error' => $exception->getMessage()]);
            throw $exception;
        }
    }
}
