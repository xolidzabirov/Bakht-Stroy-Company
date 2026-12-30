<?php

declare(strict_types=1);

namespace App\Modules\Order\Notifications;

use App\Modules\Order\Enums\DeliveryType;
use App\Modules\Order\Enums\PaymentMethod;
use App\Modules\Order\Enums\PaymentStatus;
use App\Modules\Order\Models\Order;
use App\Shared\Support\MailBrand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * To the client: the order is accepted.
 */
final class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly Order $order) {}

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
        $total = MailBrand::formatMoney($this->order->total);
        $subject = "Заказ {$this->order->number} принят — Bakht Stroy";
        $isDelivery = $this->order->delivery_type === DeliveryType::Delivery;
        $addressLine = $isDelivery
            ? MailBrand::formatAddress($this->order->address)
            : ($brand['pickupAddress'] ?? 'Душанбе (адрес уточнит менеджер)');

        $summaryRows = [
            ['label' => 'Номер заказа', 'value' => $this->order->number],
            ['label' => 'Дата оформления', 'value' => MailBrand::formatDateTime($this->order->created_at).' (Душанбе)'],
            ['label' => 'Телефон для связи', 'value' => MailBrand::formatPhone($this->order->customer_phone)],
            ['label' => 'Способ получения', 'value' => $this->order->delivery_type->label()],
            ['label' => $isDelivery ? 'Адрес доставки' : 'Пункт самовывоза', 'value' => $addressLine],
            ['label' => 'Оплата', 'value' => $this->order->payment_method->label().' — '.$this->order->payment_status->label()],
            ['label' => 'Сумма заказа', 'value' => $total],
        ];

        if (is_string($this->order->comment) && trim($this->order->comment) !== '') {
            $summaryRows[] = ['label' => 'Ваш комментарий', 'value' => trim($this->order->comment)];
        }

        $nextSteps = [
            'Менеджер свяжется с вами по телефону '.MailBrand::formatPhone($this->order->customer_phone).' для подтверждения наличия и времени.',
            $this->order->payment_method === PaymentMethod::CardTransfer
                ? 'После подтверждения оплатите заказ переводом на карту и отправьте чек менеджеру.'
                : 'Согласуем удобный способ оплаты и детали получения заказа.',
            $isDelivery
                ? 'Мы укомплектуем материалы на складе и организуем доставку по указанному адресу.'
                : 'Мы подготовим заказ к самовывозу и сообщим, когда можно забрать его со склада.',
        ];

        return (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.order', 'text' => 'mail.order-text'], [
                'brand' => $brand,
                'subject' => $subject,
                'preheader' => "Заказ {$this->order->number} на сумму {$total} принят. Менеджер скоро свяжется с вами.",
                'badge' => 'Принят',
                'badgeBg' => '#FEF3C7',
                'badgeColor' => '#92400E',
                'accentColor' => '#FFB800',
                'heading' => "Заказ {$this->order->number} принят",
                'intro' => "Спасибо за заказ в Bakht Stroy Company! Мы получили вашу заявку на сумму {$total} и уже передали её менеджеру в работу.",
                'calloutTitle' => null,
                'statusNote' => null,
                'calloutBg' => '#FFFBEB',
                'calloutBorder' => '#FFB800',
                'calloutTitleColor' => '#92400E',
                'managerComment' => null,
                'order' => $this->order,
                'orderUrl' => $brand['frontendUrl'].'/account/orders/'.$this->order->number,
                'summaryRows' => $summaryRows,
                'showPaymentCard' => $this->order->payment_method === PaymentMethod::CardTransfer
                    && $this->order->payment_status === PaymentStatus::Pending,
                'nextSteps' => $nextSteps,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'order_placed',
            'title' => "Заказ {$this->order->number} принят",
            'text' => 'Менеджер свяжется с вами для подтверждения.',
            'order_number' => $this->order->number,
        ];
    }
}
