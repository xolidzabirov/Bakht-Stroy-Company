@extends('mail.layout', [
    'title' => 'Проверка почты — '.$brand['storeName'],
    'preheader' => 'Почта магазина успешно подключена через Gmail API и готова к отправке писем.',
    'badge' => 'Подключено',
    'badgeBg' => '#DCFCE7',
    'badgeColor' => '#166534',
    'accentColor' => '#16A34A',
])

@section('content')
    <h1 style="margin:0 0 12px 0;font-size:22px;line-height:1.3;font-weight:800;letter-spacing:-0.02em;color:#0A0A0A;">
        Почта магазина работает отлично
    </h1>

    <p style="margin:0 0 22px 0;font-size:15px;line-height:1.6;color:#3F3F46;">
        Это проверочное письмо подтверждает, что подключение <strong>{{ $brand['storeName'] }}</strong> к Gmail успешно настроено. Все письма клиентам теперь отправляются в фирменном оформлении с этого адреса.
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 22px 0;background-color:#FAFAFA;border:1px solid #E4E4E7;border-radius:12px;">
        <tr>
            <td style="padding:18px 20px;">
                <div style="font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#71717A;margin-bottom:10px;">
                    Параметры отправки
                </div>
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                    <tr>
                        <td style="font-size:13px;line-height:1.7;color:#71717A;width:40%;vertical-align:top;">Адрес отправителя</td>
                        <td style="font-size:13px;line-height:1.7;color:#18181B;font-weight:600;vertical-align:top;">{{ $email }}</td>
                    </tr>
                    <tr>
                        <td style="font-size:13px;line-height:1.7;color:#71717A;vertical-align:top;">Канал доставки</td>
                        <td style="font-size:13px;line-height:1.7;color:#18181B;font-weight:600;vertical-align:top;">{{ $mailerLabel }}</td>
                    </tr>
                    <tr>
                        <td style="font-size:13px;line-height:1.7;color:#71717A;vertical-align:top;">Время проверки</td>
                        <td style="font-size:13px;line-height:1.7;color:#18181B;font-weight:600;vertical-align:top;">{{ $checkedAt }} (Душанбе)</td>
                    </tr>
                    <tr>
                        <td style="font-size:13px;line-height:1.7;color:#71717A;vertical-align:top;">Витрина магазина</td>
                        <td style="font-size:13px;line-height:1.7;color:#18181B;font-weight:600;vertical-align:top;">{{ $brand['frontendUrl'] }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:#71717A;margin:0 0 10px 0;">
        Какие письма теперь приходят клиентам
    </div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;">
        <tr>
            <td style="font-size:13px;line-height:1.7;color:#3F3F46;">
                &bull;&nbsp; <strong>Коды регистрации</strong> — подтверждение email при создании аккаунта<br>
                &bull;&nbsp; <strong>Коды сброса пароля</strong> — безопасное восстановление доступа<br>
                &bull;&nbsp; <strong>Смена email</strong> — подтверждение нового адреса в профиле<br>
                &bull;&nbsp; <strong>Подтверждение заказа</strong> — полный состав, сумма, адрес и оплата<br>
                &bull;&nbsp; <strong>Обновления статуса</strong> — сборка, доставка, выполнение или отмена
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td align="left">
                <a href="{{ $brand['frontendUrl'] }}/admin/settings" class="bs-btn" style="display:inline-block;background-color:#FFB800;color:#0A0A0A;text-decoration:none;font-size:14px;font-weight:800;padding:13px 26px;border-radius:10px;">
                    Открыть настройки магазина
                </a>
            </td>
        </tr>
    </table>
@endsection
