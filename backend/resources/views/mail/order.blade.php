@extends('mail.layout', [
    'title' => $subject,
    'preheader' => $preheader,
    'badge' => $badge,
    'badgeBg' => $badgeBg,
    'badgeColor' => $badgeColor,
    'accentColor' => $accentColor,
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:22px;line-height:1.3;font-weight:800;letter-spacing:-0.02em;color:#0A0A0A;">
        {{ $heading }}
    </h1>

    <p style="margin:0 0 12px 0;font-size:15px;line-height:1.6;color:#27272A;">
        Здравствуйте, {{ $order->customer_name }}!
    </p>

    <p style="margin:0 0 20px 0;font-size:15px;line-height:1.6;color:#3F3F46;">
        {{ $intro }}
    </p>

    {{-- Status callout / manager comment --}}
    @if(!empty($statusNote))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px 0;">
            <tr>
                <td style="background-color:{{ $calloutBg }};border-left:4px solid {{ $calloutBorder }};border-radius:0 10px 10px 0;padding:14px 18px;">
                    <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:{{ $calloutTitleColor }};margin-bottom:4px;">
                        {{ $calloutTitle }}
                    </div>
                    <div style="font-size:14px;line-height:1.55;color:#18181B;">
                        {{ $statusNote }}
                    </div>
                </td>
            </tr>
        </table>
    @endif

    @if(!empty($managerComment))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px 0;background-color:#FAFAFA;border:1px solid #E4E4E7;border-radius:10px;">
            <tr>
                <td style="padding:14px 18px;">
                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#71717A;margin-bottom:4px;">
                        Комментарий менеджера
                    </div>
                    <div style="font-size:14px;line-height:1.55;color:#18181B;">
                        {{ $managerComment }}
                    </div>
                </td>
            </tr>
        </table>
    @endif

    {{-- Key order info --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0;background-color:#FAFAFA;border:1px solid #E4E4E7;border-radius:12px;">
        <tr>
            <td style="padding:18px 20px;">
                <div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#71717A;margin-bottom:10px;">
                    Информация о заказе
                </div>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    @foreach($summaryRows as $row)
                        <tr>
                            <td style="font-size:13px;line-height:1.65;color:#71717A;padding:3px 12px 3px 0;width:40%;vertical-align:top;">{{ $row['label'] }}</td>
                            <td style="font-size:13px;line-height:1.65;color:#18181B;font-weight:600;padding:3px 0;vertical-align:top;">{{ $row['value'] }}</td>
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>

    {{-- Payment card instructions when applicable --}}
    @if(!empty($showPaymentCard) && ($brand['paymentCard']['number'] || $brand['paymentCard']['note']))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0;background-color:#FFFBEB;border:1px solid #FDE68A;border-radius:12px;">
            <tr>
                <td style="padding:16px 20px;">
                    <div style="font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#92400E;margin-bottom:8px;">
                        Оплата переводом на карту
                    </div>
                    @if($brand['paymentCard']['bank'])
                        <div style="font-size:13px;color:#3F3F46;line-height:1.6;">Банк: <strong style="color:#0A0A0A;">{{ $brand['paymentCard']['bank'] }}</strong></div>
                    @endif
                    @if($brand['paymentCard']['number'])
                        <div style="font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,monospace;font-size:17px;font-weight:800;letter-spacing:0.06em;color:#0A0A0A;margin:4px 0;">{{ $brand['paymentCard']['number'] }}</div>
                    @endif
                    @if($brand['paymentCard']['holder'])
                        <div style="font-size:13px;color:#3F3F46;line-height:1.6;">Получатель: <strong style="color:#0A0A0A;">{{ $brand['paymentCard']['holder'] }}</strong></div>
                    @endif
                    @if($brand['paymentCard']['note'])
                        <div style="font-size:12px;color:#78350F;line-height:1.5;margin-top:6px;">{{ $brand['paymentCard']['note'] }}</div>
                    @endif
                </td>
            </tr>
        </table>
    @endif

    {{-- Items table --}}
    @if($order->items->isNotEmpty())
        <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#71717A;margin:0 0 10px 0;">
            Состав заказа
        </div>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0;border:1px solid #E4E4E7;border-radius:12px;overflow:hidden;">
            <tr style="background-color:#F4F4F5;">
                <th align="left" style="padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#52525B;border-bottom:1px solid #E4E4E7;">Товар</th>
                <th align="center" style="padding:10px 8px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#52525B;border-bottom:1px solid #E4E4E7;white-space:nowrap;">Кол-во</th>
                <th align="right" style="padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#52525B;border-bottom:1px solid #E4E4E7;white-space:nowrap;">Сумма</th>
            </tr>
            @foreach($order->items as $item)
                <tr>
                    <td style="padding:11px 14px;font-size:13px;line-height:1.45;color:#18181B;border-bottom:1px solid #F4F4F5;vertical-align:top;">
                        <strong>{{ $item->product_name }}</strong>
                        <div style="font-size:11px;color:#71717A;margin-top:2px;">
                            @if($item->product_sku)Арт.: {{ $item->product_sku }} &middot; @endif{{ \App\Shared\Support\MailBrand::formatMoney($item->price) }} / {{ $item->unit->label() }}
                        </div>
                    </td>
                    <td align="center" style="padding:11px 8px;font-size:13px;color:#3F3F46;border-bottom:1px solid #F4F4F5;vertical-align:top;white-space:nowrap;">
                        {{ \App\Shared\Support\MailBrand::formatQuantity($item->quantity, $item->unit->value, $item->unit->label()) }}
                    </td>
                    <td align="right" style="padding:11px 14px;font-size:13px;font-weight:700;color:#18181B;border-bottom:1px solid #F4F4F5;vertical-align:top;white-space:nowrap;">
                        {{ \App\Shared\Support\MailBrand::formatMoney($item->total) }}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2" align="right" style="padding:9px 12px 4px 14px;font-size:13px;color:#71717A;">Товары:</td>
                <td align="right" style="padding:9px 14px 4px 8px;font-size:13px;font-weight:600;color:#18181B;white-space:nowrap;">{{ \App\Shared\Support\MailBrand::formatMoney($order->subtotal) }}</td>
            </tr>
            <tr>
                <td colspan="2" align="right" style="padding:4px 12px;font-size:13px;color:#71717A;">Доставка:</td>
                <td align="right" style="padding:4px 14px 4px 8px;font-size:13px;font-weight:600;color:#18181B;white-space:nowrap;">
                    {{ $order->delivery_price > 0 ? \App\Shared\Support\MailBrand::formatMoney($order->delivery_price) : 'Бесплатно' }}
                </td>
            </tr>
            @if($order->discount > 0)
                <tr>
                    <td colspan="2" align="right" style="padding:4px 12px;font-size:13px;color:#15803D;">Скидка:</td>
                    <td align="right" style="padding:4px 14px 4px 8px;font-size:13px;font-weight:600;color:#15803D;white-space:nowrap;">&minus;{{ \App\Shared\Support\MailBrand::formatMoney($order->discount) }}</td>
                </tr>
            @endif
            <tr style="background-color:#FAFAFA;">
                <td colspan="2" align="right" style="padding:12px 12px 12px 14px;font-size:14px;font-weight:800;color:#0A0A0A;border-top:1px solid #E4E4E7;">Итого:</td>
                <td align="right" style="padding:12px 14px 12px 8px;font-size:16px;font-weight:800;color:#0A0A0A;border-top:1px solid #E4E4E7;white-space:nowrap;">{{ \App\Shared\Support\MailBrand::formatMoney($order->total) }}</td>
            </tr>
        </table>
    @endif

    {{-- Next steps --}}
    @if(!empty($nextSteps))
        <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#71717A;margin:0 0 8px 0;">
            Что дальше?
        </div>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;">
            @foreach($nextSteps as $index => $step)
                <tr>
                    <td valign="top" style="width:26px;padding:4px 0;">
                        <span style="display:inline-block;width:20px;height:20px;border-radius:999px;background-color:#FFB800;color:#0A0A0A;font-size:11px;font-weight:800;line-height:20px;text-align:center;">{{ $index + 1 }}</span>
                    </td>
                    <td style="font-size:13px;line-height:1.55;color:#3F3F46;padding:4px 0 6px 6px;">
                        {{ $step }}
                    </td>
                </tr>
            @endforeach
        </table>
    @endif

    {{-- CTA button --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 8px 0;">
        <tr>
            <td align="left">
                <a href="{{ $orderUrl }}" class="bs-btn" style="display:inline-block;background-color:#0A0A0A;color:#FFFFFF;text-decoration:none;font-size:14px;font-weight:700;padding:13px 26px;border-radius:10px;">
                    Открыть заказ {{ $order->number }}
                </a>
            </td>
        </tr>
    </table>
@endsection
