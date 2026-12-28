<?php

declare(strict_types=1);

namespace App\Modules\Auth\Providers;

use App\Modules\Auth\Console\PollTelegram;
use App\Modules\Auth\Console\SetTelegramWebhook;
use App\Modules\Auth\Contracts\PhoneCodeSender;
use App\Modules\Auth\Support\BotPhoneCodeSender;
use App\Modules\Auth\Support\LogPhoneCodeSender;
use App\Modules\Auth\Support\TelegramBot;
use App\Modules\Auth\Support\TelegramGatewaySender;
use App\Shared\Providers\ModuleServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

final class AuthServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->bind(TelegramBot::class, fn () => TelegramBot::fromConfig());

        // Registration codes go to Telegram: through our bot (+ Gateway for numbers the bot does not know yet),
        // Telegram Gateway only, or (development) the log.
        $this->app->bind(PhoneCodeSender::class, function ($app) {
            $config = config('services.telegram_gateway');
            $gateway = filled($config['token'] ?? null) ? new TelegramGatewaySender((string) $config['token'], (string) $config['url']) : null;

            return match ($config['driver'] ?? 'log') {
                'bot' => filled(config('services.telegram_bot.token')) ? new BotPhoneCodeSender($app->make(TelegramBot::class), $gateway) : ($gateway ?? new LogPhoneCodeSender),
                'gateway' => $gateway ?? new LogPhoneCodeSender,
                default => new LogPhoneCodeSender,
            };
        });
    }

    protected function bootModule(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([PollTelegram::class, SetTelegramWebhook::class]);
        }

        // Brute-force & password-spraying protection: 5/min per email+IP, 15/min per IP, 15/10min per email.
        RateLimiter::for('login', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $ip = (string) $request->ip();

            return [
                Limit::perMinute(5)->by($email.'|'.$ip),
                Limit::perMinute(15)->by('login-ip|'.$ip),
                Limit::perMinutes(10, 15)->by('login-email|'.$email),
            ];
        });

        // Every open tab of a visitor may renew at the same moment, and a shop can have many people behind one address.
        RateLimiter::for('refresh-token', fn (Request $request) => Limit::perMinute(120)->by($request->ip()));

        RateLimiter::for('google-sign-in', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        // Is this number free? Answers about registered numbers, so not too often.
        RateLimiter::for('register-phone', fn (Request $request) => Limit::perMinutes(10, 15)->by($request->ip()));

        // Emails with codes: at most 10 per hour from one IP and 5 per hour for one address
        // (plus 1 per minute per address in the action).
        RateLimiter::for('register-code', fn (Request $request) => [
            Limit::perHour(10)->by($request->ip()),
            Limit::perHour(5)->by('email|'.Str::lower(trim((string) $request->input('email')))),
        ]);

        // Checking a code: 10 tries per 10 minutes per IP and 6 per email (stops distributed guessing).
        RateLimiter::for('register-verify', fn (Request $request) => [
            Limit::perMinutes(10, 10)->by($request->ip()),
            Limit::perMinutes(10, 6)->by('verify-email|'.Str::lower(trim((string) $request->input('email')))),
        ]);

        // Email codes for the email change in the account (plus 60s per-user cooldown on success).
        RateLimiter::for('email-code', fn (Request $request) => Limit::perHour(10)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('password-reset-request', fn (Request $request) => [
            Limit::perMinute(5)->by('reset-req-ip|'.$request->ip()),
            Limit::perHour(10)->by('reset-req-hour|'.$request->ip()),
        ]);

        RateLimiter::for('password-reset-confirm', fn (Request $request) => [
            Limit::perMinutes(10, 10)->by('reset-confirm-ip|'.$request->ip()),
            Limit::perMinutes(10, 6)->by('reset-confirm-email|'.Str::lower(trim((string) $request->input('email')))),
        ]);

        // Write guard for account, cart, favorites and order actions.
        RateLimiter::for('write', fn (Request $request) => Limit::perMinute(45)
            ->by((string) ($request->user()?->getAuthIdentifier() ?? $request->ip())));
    }
}
