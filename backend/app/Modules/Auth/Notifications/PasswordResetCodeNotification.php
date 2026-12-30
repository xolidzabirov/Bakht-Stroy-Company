<?php

declare(strict_types=1);

namespace App\Modules\Auth\Notifications;

use App\Modules\User\Models\User;
use App\Shared\Notifications\Channels\SmsChannel;
use App\Shared\Notifications\SmsMessage;
use App\Shared\Support\MailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class PasswordResetCodeNotification extends Notification implements ShouldQueue, SmsMessage
{
    use Queueable;

    public function __construct(
        public readonly string $code,
        public readonly int $ttlMinutes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(User $notifiable): array
    {
        return $notifiable->phone ? ['mail', SmsChannel::class] : ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $brand = MailBrand::context();
        $subject = "{$this->code} — код для сброса пароля в Bakht Stroy";

        return (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.code', 'text' => 'mail.code-text'], [
                'brand' => $brand,
                'subject' => $subject,
                'preheader' => "Запрошен сброс пароля для {$notifiable->email}. Код действует {$this->ttlMinutes} мин.",
                'badge' => 'Безопасность',
                'badgeBg' => '#FEE2E2',
                'badgeColor' => '#991B1B',
                'accentColor' => '#0A0A0A',
                'heading' => 'Сброс пароля аккаунта',
                'greeting' => "Здравствуйте, {$notifiable->name}!",
                'intro' => 'Мы получили запрос на восстановление доступа к вашему аккаунту в Bakht Stroy Company. Введите этот код на странице сброса пароля, чтобы задать новый пароль.',
                'codeLabel' => 'Код для сброса пароля',
                'code' => $this->code,
                'ttlMinutes' => $this->ttlMinutes,
                'codeBoxBg' => '#18181B',
                'codeBoxBorder' => '#0A0A0A',
                'codeLabelColor' => '#FBBF24',
                'codeTextColor' => '#FFFFFF',
                'codeMetaColor' => '#D4D4D8',
                'details' => [
                    ['label' => 'Аккаунт', 'value' => $notifiable->email],
                    ['label' => 'Действие', 'value' => 'Сброс пароля'],
                    ['label' => 'Срок действия', 'value' => "{$this->ttlMinutes} мин."],
                    ['label' => 'Время запроса', 'value' => MailBrand::formatDateTime(now()).' (Душанбе)'],
                ],
                'securityNote' => 'Никому не передавайте этот код. После ввода кода вы сможете задать новый пароль — рекомендуем не использовать старые пароли от других сервисов.',
                'ignoreNote' => 'Если вы не запрашивали сброс пароля, просто проигнорируйте это письмо: ваш текущий пароль останется прежним.',
            ]);
    }

    public function toSms(object $notifiable): string
    {
        return "Bakht Stroy: код для сброса пароля {$this->code}. Действует {$this->ttlMinutes} мин.";
    }
}
