<?php

declare(strict_types=1);

namespace App\Modules\Order\Notifications;

use App\Modules\Order\Enums\DeliveryType;
use App\Modules\Order\Enums\OrderStatus;
use App\Modules\Order\Enums\PaymentMethod;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Shared\Support\MailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the client: the order moved to a new status.
 */
final class OrderStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(
        public readonly Order $order,
        public readonly OrderStatus $status,
        public readonly ?string $comment = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->order->loadMissing(['items']);
        $brand = MailBrand::context();
        $subject = "Заказ {$this->order->number}: {$this->status->label()} — Bakht Stroy";
        $isDelivery = $this->order->delivery_type === DeliveryType::Delivery;
        $addressLine = $isDelivery
            ? MailBrand::formatAddress($this->order->address)
            : ($brand['pickupAddress'] ?? 'Душанбе (адрес уточнит менеджер)');

        $meta = $this->statusPresentation($isDelivery, $addressLine, $brand);
        $managerComment = is_string($this->comment) && trim($this->comment) !== '' ? trim($this->comment) : null;

        $summaryRows = [
            ['label' => 'Номер заказа', 'value' => $this->order->number],
            ['label' => 'Новый статус', 'value' => $this->status->label()],
            ['label' => 'Способ получения', 'value' => $this->order->delivery_type->label()],
            ['label' => $isDelivery ? 'Адрес доставки' : 'Пункт самовывоза', 'value' => $addressLine],
            ['label' => 'Оплата', 'value' => $this->order->payment_method->label().' — '.$this->order->payment_status->label()],
            ['label' => 'Сумма заказа', 'value' => MailBrand::formatMoney($this->order->total)],
        ];

        return (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.order', 'text' => 'mail.order-text'], [
                'brand' => $brand,
                'subject' => $subject,
                'preheader' => $meta['preheader'],
                'badge' => $this->status->label(),
                'badgeBg' => $meta['badgeBg'],
                'badgeColor' => $meta['badgeColor'],
                'accentColor' => $meta['accentColor'],
                'heading' => "Заказ {$this->order->number}: {$this->status->label()}",
                'intro' => $meta['intro'],
                'calloutTitle' => $meta['calloutTitle'],
                'statusNote' => $meta['statusNote'],
                'calloutBg' => $meta['calloutBg'],
                'calloutBorder' => $meta['calloutBorder'],
                'calloutTitleColor' => $meta['calloutTitleColor'],
                'managerComment' => $managerComment,
                'order' => $this->order,
                'orderUrl' => $brand['frontendUrl'].'/account/orders/'.$this->order->number,
                'summaryRows' => $summaryRows,
                'showPaymentCard' => $this->status === OrderStatus::Confirmed
                    && $this->order->payment_method === PaymentMethod::CardTransfer
                    && $this->order->payment_status === PaymentStatus::Pending,
                'nextSteps' => $meta['nextSteps'],
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'order_status_changed',
            'title' => "Заказ {$this->order->number}: {$this->status->label()}",
            'text' => "Статус заказа изменён на «{$this->status->label()}».",
            'order_number' => $this->order->number,
            'status' => $this->status->value,
        ];
    }

    /**
     * @param  array<string, mixed>  $brand
     * @return array{
     *     preheader: string,
     *     badgeBg: string,
     *     badgeColor: string,
     *     accentColor: string,
     *     intro: string,
     *     calloutTitle: string|null,
     *     statusNote: string|null,
     *     calloutBg: string,
     *     calloutBorder: string,
     *     calloutTitleColor: string,
     *     nextSteps: list<string>,
     * }
     */
    private function statusPresentation(bool $isDelivery, string $addressLine, array $brand): array
    {
        $isPaid = $this->order->payment_status === PaymentStatus::Paid;
        $phone = MailBrand::formatPhone($this->order->customer_phone);

        return match ($this->status) {
            OrderStatus::Confirmed => [
                'preheader' => "Заказ {$this->order->number} подтверждён и готовится к сборке.",
                'badgeBg' => '#DBEAFE',
                'badgeColor' => '#1E40AF',
                'accentColor' => '#2563EB',
                'intro' => 'Менеджер подтвердил ваш заказ и проверил наличие всех позиций на складе.',
                'calloutTitle' => $isPaid ? 'Оплата получена' : 'Следующий этап — оплата и сборка',
                'statusNote' => $isPaid
                    ? 'Мы получили оплату по заказу и передаём его на сборку.'
                    : 'После подтверждения оплаты мы сразу начнём комплектацию заказа на складе.',
                'calloutBg' => '#EFF6FF',
                'calloutBorder' => '#2563EB',
                'calloutTitleColor' => '#1E40AF',
                'nextSteps' => $isDelivery
                    ? ['Проверьте адрес доставки и состав заказа ниже.', 'Мы укомплектуем заказ и сообщим, когда машина выедет.']
                    : ['Проверьте состав заказа ниже.', 'Мы подготовим заказ на складе и сообщим о готовности к выдаче.'],
            ],
            OrderStatus::Assembling => [
                'preheader' => "Заказ {$this->order->number} собирается на складе Bakht Stroy.",
                'badgeBg' => '#FEF3C7',
                'badgeColor' => '#92400E',
                'accentColor' => '#FFB800',
                'intro' => 'Ваш заказ прямо сейчас комплектуется и проверяется сотрудниками склада Bakht Stroy Company.',
                'calloutTitle' => 'Комплектация заказа',
                'statusNote' => $isDelivery
                    ? 'Как только заказ будет полностью собран, мы передадим его водителю и отправим уведомление.'
                    : 'Как только заказ будет готов к самовывозу, мы уведомим вас и будем ждать на складе.',
                'calloutBg' => '#FFFBEB',
                'calloutBorder' => '#FFB800',
                'calloutTitleColor' => '#92400E',
                'nextSteps' => [],
            ],
            OrderStatus::Delivering => [
                'preheader' => "Заказ {$this->order->number} передан в доставку и уже в пути!",
                'badgeBg' => '#E0E7FF',
                'badgeColor' => '#3730A3',
                'accentColor' => '#4F46E5',
                'intro' => 'Заказ укомплектован, погружен и уже направляется к вам.',
                'calloutTitle' => 'Доставка в пути',
                'statusNote' => "Адрес доставки: {$addressLine}. Пожалуйста, держите телефон {$phone} включённым для связи с водителем.",
                'calloutBg' => '#EEF2FF',
                'calloutBorder' => '#4F46E5',
                'calloutTitleColor' => '#3730A3',
                'nextSteps' => [
                    'Ожидайте звонка водителя перед приездом.',
                    'При получении проверьте количество и целостность материалов.',
                ],
            ],
            OrderStatus::Completed => [
                'preheader' => "Заказ {$this->order->number} успешно выполнен. Спасибо за покупку!",
                'badgeBg' => '#DCFCE7',
                'badgeColor' => '#166534',
                'accentColor' => '#16A34A',
                'intro' => 'Ваш заказ успешно выполнен. Спасибо, что выбрали Bakht Stroy Company!',
                'calloutTitle' => 'Заказ завершён',
                'statusNote' => 'Будем рады видеть вас снова. История заказа всегда доступна в вашем личном кабинете для быстрого повтора.',
                'calloutBg' => '#F0FDF4',
                'calloutBorder' => '#16A34A',
                'calloutTitleColor' => '#166534',
                'nextSteps' => [],
            ],
            OrderStatus::Cancelled => [
                'preheader' => "Заказ {$this->order->number} отменён.",
                'badgeBg' => '#FEE2E2',
                'badgeColor' => '#991B1B',
                'accentColor' => '#DC2626',
                'intro' => 'К сожалению, ваш заказ был отменён. Все товары возвращены в наличие.',
                'calloutTitle' => $isPaid ? 'Требуется возврат оплаты' : 'Заказ отменён',
                'statusNote' => $isPaid
                    ? 'По данным системы заказ был оплачен. Пожалуйста, свяжитесь с нашим менеджером по телефону '.($brand['phones'][0]['display'] ?? 'из контактов ниже').' для оформления возврата средств.'
                    : 'Если у вас остались вопросы или вы хотите оформить новый заказ, свяжитесь с нами — менеджер с радостью поможет.',
                'calloutBg' => $isPaid ? '#FEF2F2' : '#FAFAFA',
                'calloutBorder' => $isPaid ? '#DC2626' : '#A1A1AA',
                'calloutTitleColor' => $isPaid ? '#991B1B' : '#3F3F46',
                'nextSteps' => [],
            ],
            OrderStatus::New => [
                'preheader' => "Статус заказа {$this->order->number}: Новый.",
                'badgeBg' => '#FEF3C7',
                'badgeColor' => '#92400E',
                'accentColor' => '#FFB800',
                'intro' => 'Статус вашего заказа обновлён на «Новый».',
                'calloutTitle' => null,
                'statusNote' => null,
                'calloutBg' => '#FFFBEB',
                'calloutBorder' => '#FFB800',
                'calloutTitleColor' => '#92400E',
                'nextSteps' => [],
            ],
        };
    }
}
