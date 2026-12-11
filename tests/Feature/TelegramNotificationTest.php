<?php

use App\Jobs\SendTelegramNotification;
use App\Models\Notification;
use App\Models\User;
use App\Services\TelegramService;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

it('sends Telegram notification and records successful delivery', function () {
    config([
        'services.telegram.bot_token' => 'test-token',
        'services.telegram.chat_id' => '-100123456789',
        'services.telegram.api_url' => 'https://api.telegram.org',
    ]);

    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 42]], 200),
    ]);

    $user = User::factory()->create();

    (new SendTelegramNotification($user->id, 'report.created', 'Laporan baru'))->handle(app(TelegramService::class));

    Http::assertSent(fn ($request) => $request->url() === 'https://api.telegram.org/bottest-token/sendMessage'
        && $request['chat_id'] === '-100123456789'
        && $request['text'] === 'Laporan baru');

    expect(Notification::query()->where('channel', 'telegram')->where('notifiable_id', $user->id)->exists())->toBeTrue();
});

it('retries Telegram provider errors through the queued job', function () {
    config([
        'services.telegram.bot_token' => 'test-token',
        'services.telegram.chat_id' => '123456789',
        'services.telegram.api_url' => 'https://api.telegram.org',
    ]);

    Http::fake([
        'api.telegram.org/*' => Http::response(['ok' => false, 'description' => 'bot was blocked by the user'], 400),
    ]);

    $user = User::factory()->create();
    $job = new SendTelegramNotification($user->id, 'report.created', 'Laporan baru');

    expect(fn () => $job->handle(app(TelegramService::class)))->toThrow(RequestException::class);
});

it('skips Telegram delivery when credentials are not configured', function () {
    config(['services.telegram.bot_token' => null, 'services.telegram.chat_id' => null]);

    Http::fake();

    $user = User::factory()->create();
    (new SendTelegramNotification($user->id, 'report.created', 'Laporan baru'))->handle(app(TelegramService::class));

    Http::assertNothingSent();
    expect(Notification::query()->where('channel', 'telegram')->exists())->toBeFalse();
});
