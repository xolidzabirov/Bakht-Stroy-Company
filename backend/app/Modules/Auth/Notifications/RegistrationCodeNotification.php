<?php

declare(strict_types=1);

namespace App\Modules\Auth\Notifications;

use App\Shared\Support\MailBrand;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The code that confirms the email of a new account (on-demand notification, the account does not exist yet).
 */
final class RegistrationCodeNotification extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly int $ttlMinutes,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $brand = MailBrand::context();
        $subject = "{$this->code} — код регистрации в Bakht Stroy";
        $targetEmail = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('mail')
            : null;

        $details = [
            ['label' => 'Действие', 'value' => 'Регистрация нового аккаунта'],
            ['label' => 'Срок действия', 'value' => "{$this->ttlMinutes} мин."],
            ['label' => 'Время запроса', 'value' => MailBrand::formatDateTime(now()).' (Душанбе)'],
        ];

        if (is_string($targetEmail) && $targetEmail !== '') {
            array_unshift($details, ['label' => 'Email аккаунта', 'value' => $targetEmail]);
        }

        return (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.code', 'text' => 'mail.code-text'], [
                'brand' => $brand,
                'subject' => $subject,
                'preheader' => "Введите код {$this->code}, чтобы подтвердить email и завершить регистрацию.",
                'badge' => 'Регистрация',
                'badgeBg' => '#FEF3C7',
                'badgeColor' => '#92400E',
                'accentColor' => '#FFB800',
                'heading' => 'Подтвердите ваш email',
                'greeting' => 'Здравствуйте!',
                'intro' => 'Вы начали регистрацию в интернет-магазине Bakht Stroy Company. Чтобы подтвердить почту и продолжить создание аккаунта, введите этот 6‑значный код на сайте.',
                'codeLabel' => 'Код подтверждения регистрации',
                'code' => $this->code,
                'ttlMinutes' => $this->ttlMinutes,
                'codeBoxBg' => '#FFFBEB',
                'codeBoxBorder' => '#FCD34D',
                'codeLabelColor' => '#92400E',
                'codeTextColor' => '#0A0A0A',
                'codeMetaColor' => '#78350F',
                'details' => $details,
                'securityNote' => 'Никому не сообщайте этот код. Сотрудники Bakht Stroy никогда не запрашивают коды подтверждения по телефону, в WhatsApp или Telegram.',
                'ignoreNote' => 'Если вы не регистрировались на нашем сайте, просто проигнорируйте это письмо — аккаунт создан не будет.',
            ]);
    }
}
