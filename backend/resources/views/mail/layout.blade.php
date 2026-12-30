@php
    $logoSrc = $brand['logoUrl'];
    if (isset($message) && $message instanceof \Illuminate\Mail\Message && is_file($brand['logoPath'])) {
        $logoSrc = $message->embed($brand['logoPath']);
    }
    $badgeBg = $badgeBg ?? '#FEF3C7';
    $badgeColor = $badgeColor ?? '#92400E';
    $accentColor = $accentColor ?? '#FFB800';
    $preheader = $preheader ?? $brand['description'];
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $title ?? $brand['storeName'] }}</title>
    <style>
        @media only screen and (max-width: 620px) {
            .bs-outer { padding: 16px 8px !important; }
            .bs-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .bs-code { font-size: 30px !important; letter-spacing: 6px !important; }
            .bs-btn { display: block !important; text-align: center !important; }
            .bs-header-badge { display: none !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#F4F4F5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;color:#18181B;-webkit-font-smoothing:antialiased;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;font-size:1px;line-height:1px;color:#F4F4F5;">
        {{ $preheader }}&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;&nbsp;&zwnj;
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bs-outer" style="background-color:#F4F4F5;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E4E4E7;">
                    {{-- Brand top bar --}}
                    <tr>
                        <td style="height:4px;background-color:{{ $accentColor }};font-size:0;line-height:0;">&nbsp;</td>
                    </tr>

                    {{-- Logo & context header --}}
                    <tr>
                        <td class="bs-pad" style="padding:24px 32px 20px 32px;border-bottom:1px solid #F4F4F5;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <a href="{{ $brand['frontendUrl'] }}" style="text-decoration:none;color:#0A0A0A;display:inline-block;">
                                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                                <tr>
                                                    <td valign="middle" style="padding-right:12px;">
                                                        <img src="{{ $logoSrc }}" alt="{{ $brand['storeName'] }}" width="42" height="42" style="display:block;width:42px;height:42px;border-radius:10px;border:0;">
                                                    </td>
                                                    <td valign="middle">
                                                        <div style="font-size:17px;font-weight:800;line-height:1.1;letter-spacing:-0.02em;color:#0A0A0A;">BAKHT STROY</div>
                                                        <div style="font-size:10px;font-weight:600;line-height:1.4;letter-spacing:0.16em;text-transform:uppercase;color:#71717A;margin-top:2px;">COMPANY &middot; ДУШАНБЕ</div>
                                                    </td>
                                                </tr>
                                            </table>
                                        </a>
                                    </td>
                                    @if(!empty($badge))
                                        <td align="right" valign="middle" class="bs-header-badge">
                                            <span style="display:inline-block;padding:5px 10px;border-radius:999px;background-color:{{ $badgeBg }};color:{{ $badgeColor }};font-size:11px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;white-space:nowrap;">
                                                {{ $badge }}
                                            </span>
                                        </td>
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td class="bs-pad" style="padding:32px 32px 28px 32px;">
                            @yield('content')
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td class="bs-pad" style="padding:24px 32px;background-color:#FAFAFA;border-top:1px solid #E4E4E7;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td style="font-size:13px;font-weight:700;color:#18181B;padding-bottom:6px;">
                                        {{ $brand['storeName'] }}
                                    </td>
                                </tr>
                                @if($brand['address'] || $brand['workHours'])
                                    <tr>
                                        <td style="font-size:12px;line-height:1.6;color:#52525B;padding-bottom:8px;">
                                            @if($brand['address'])
                                                {{ $brand['address'] }}<br>
                                            @endif
                                            {{ $brand['workHours'] }}
                                        </td>
                                    </tr>
                                @endif
                                @if(!empty($brand['phones']) || $brand['email'])
                                    <tr>
                                        <td style="font-size:12px;line-height:1.7;color:#52525B;padding-bottom:12px;">
                                            @foreach($brand['phones'] as $phone)
                                                <a href="tel:{{ $phone['raw'] }}" style="color:#18181B;text-decoration:none;font-weight:600;white-space:nowrap;">{{ $phone['display'] }}</a>@if(!$loop->last) &nbsp;&middot;&nbsp; @endif
                                            @endforeach
                                            @if(!empty($brand['phones']) && $brand['email'])
                                                <br>
                                            @endif
                                            @if($brand['email'])
                                                <a href="mailto:{{ $brand['email'] }}" style="color:#52525B;text-decoration:underline;">{{ $brand['email'] }}</a>
                                            @endif
                                            &nbsp;&middot;&nbsp;
                                            <a href="{{ $brand['frontendUrl'] }}" style="color:#18181B;text-decoration:underline;font-weight:600;">{{ preg_replace('#^https?://#', '', $brand['frontendUrl']) }}</a>
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="font-size:11px;line-height:1.5;color:#A1A1AA;border-top:1px solid #E4E4E7;padding-top:12px;">
                                        Это сервисное письмо, оно отправлено автоматически по вашему запросу в {{ $brand['storeName'] }}.
                                        &copy; {{ $brand['year'] }} {{ $brand['storeName'] }}.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
