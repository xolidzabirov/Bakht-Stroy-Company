<?php

declare(strict_types=1);

namespace App\Modules\Account\Notifications;

use App\Shared\Support\MailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to the new email address (on-demand notification).
 */
final class EmailChangeCodeNotification extends Notification implements ShouldQueue
{
    use Queueable;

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
        $subject = "{$this->code} — подтверждение нового email в Bakht Stroy";
        $targetEmail = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('mail')
            : null;

        $details = [
            ['label' => 'Действие', 'value' => 'Смена email в личном кабинете'],
            ['label' => 'Срок действия', 'value' => "{$this->ttlMinutes} мин."],
            ['label' => 'Время запроса', 'value' => MailBrand::formatDateTime(now()).' (Душанбе)'],
        ];

        if (is_string($targetEmail) && $targetEmail !== '') {
            array_unshift($details, ['label' => 'Новый email', 'value' => $targetEmail]);
        }

        return (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.code', 'text' => 'mail.code-text'], [
                'brand' => $brand,
                'subject' => $subject,
                'preheader' => 'Подтвердите привязку этого email к вашему аккаунту Bakht Stroy.',
                'badge' => 'Смена email',
                'badgeBg' => '#DBEAFE',
                'badgeColor' => '#1E40AF',
                'accentColor' => '#2563EB',
                'heading' => 'Подтвердите новый адрес почты',
                'greeting' => 'Здравствуйте!',
                'intro' => 'Кто-то указал этот email как новый адрес для входа в аккаунт Bakht Stroy Company. Чтобы завершить смену, введите код подтверждения в настройках профиля.',
                'codeLabel' => 'Код подтверждения нового email',
                'code' => $this->code,
                'ttlMinutes' => $this->ttlMinutes,
                'codeBoxBg' => '#EFF6FF',
                'codeBoxBorder' => '#93C5FD',
                'codeLabelColor' => '#1E40AF',
                'codeTextColor' => '#0A0A0A',
                'codeMetaColor' => '#1E3A8A',
                'details' => $details,
                'securityNote' => 'После подтверждения все коды безопасности и уведомления о заказах будут приходить на этот адрес. Никому не сообщайте код.',
                'ignoreNote' => 'Если вы не меняли email в профиле Bakht Stroy, просто проигнорируйте это письмо — адрес не будет привязан.',
            ]);
    }
}
