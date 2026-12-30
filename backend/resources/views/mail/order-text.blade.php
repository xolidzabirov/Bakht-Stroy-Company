{{ $brand['storeName'] }} — {{ $badge }}

{{ $heading }}

Здравствуйте, {{ $order->customer_name }}!

{{ $intro }}
@if(!empty($statusNote))

{{ $calloutTitle }}: {{ $statusNote }}
@endif
@if(!empty($managerComment))

Комментарий менеджера: {{ $managerComment }}
@endif

Информация о заказе:
@foreach($summaryRows as $row)
- {{ $row['label'] }}: {{ $row['value'] }}
@endforeach
@if(!empty($showPaymentCard) && ($brand['paymentCard']['number'] || $brand['paymentCard']['note']))

Оплата переводом на карту:
@if($brand['paymentCard']['bank'])Банк: {{ $brand['paymentCard']['bank'] }}
@endif
@if($brand['paymentCard']['number'])Номер карты: {{ $brand['paymentCard']['number'] }}
@endif
@if($brand['paymentCard']['holder'])Получатель: {{ $brand['paymentCard']['holder'] }}
@endif
@if($brand['paymentCard']['note']){{ $brand['paymentCard']['note'] }}
@endif
@endif
@if($order->items->isNotEmpty())

Состав заказа:
@foreach($order->items as $item)
- {{ $item->product_name }} — {{ \App\Shared\Support\MailBrand::formatQuantity($item->quantity, $item->unit->value, $item->unit->label()) }} x {{ \App\Shared\Support\MailBrand::formatMoney($item->price) }} = {{ \App\Shared\Support\MailBrand::formatMoney($item->total) }}
@endforeach
Товары: {{ \App\Shared\Support\MailBrand::formatMoney($order->subtotal) }}
Доставка: {{ $order->delivery_price > 0 ? \App\Shared\Support\MailBrand::formatMoney($order->delivery_price) : 'Бесплатно' }}
@if($order->discount > 0)Скидка: -{{ \App\Shared\Support\MailBrand::formatMoney($order->discount) }}
@endif
Итого: {{ \App\Shared\Support\MailBrand::formatMoney($order->total) }}
@endif
@if(!empty($nextSteps))

Что дальше?
@foreach($nextSteps as $index => $step)
{{ $index + 1 }}. {{ $step }}
@endforeach
@endif

Открыть заказ: {{ $orderUrl }}

---
{{ $brand['storeName'] }}
@if($brand['address']){{ $brand['address'] }}
@endif
{{ $brand['workHours'] }}
@foreach($brand['phones'] as $phone)
{{ $phone['display'] }}
@endforeach
{{ $brand['frontendUrl'] }}
