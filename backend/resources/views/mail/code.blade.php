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
        {{ $greeting }}
    </p>

    <p style="margin:0 0 24px 0;font-size:15px;line-height:1.6;color:#3F3F46;">
        {{ $intro }}
    </p>

    {{-- Code card --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 24px 0;">
        <tr>
            <td align="center" style="background-color:{{ $codeBoxBg }};border:2px solid {{ $codeBoxBorder }};border-radius:14px;padding:24px 16px;">
                <div style="font-size:11px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:{{ $codeLabelColor }};margin-bottom:10px;">
                    {{ $codeLabel }}
                </div>
                <div class="bs-code" style="font-family:'SFMono-Regular',Consolas,'Liberation Mono',Menlo,Courier,monospace;font-size:38px;line-height:1.15;font-weight:800;letter-spacing:10px;color:{{ $codeTextColor }};padding-left:10px;">
                    {{ $code }}
                </div>
                <div style="font-size:12px;color:{{ $codeMetaColor }};margin-top:12px;">
                    Код действует <strong>{{ $ttlMinutes }} мин.</strong> (одноразовый)
                </div>
            </td>
        </tr>
    </table>

    {{-- Helpful details --}}
    @if(!empty($details))
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px 0;background-color:#FAFAFA;border:1px solid #E4E4E7;border-radius:10px;">
            <tr>
                <td style="padding:16px 20px;">
                    <div style="font-size:12px;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:#71717A;margin-bottom:10px;">
                        Детали запроса
                    </div>
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                        @foreach($details as $row)
                            <tr>
                                <td style="font-size:13px;line-height:1.6;color:#71717A;padding:3px 12px 3px 0;width:42%;vertical-align:top;">{{ $row['label'] }}</td>
                                <td style="font-size:13px;line-height:1.6;color:#18181B;font-weight:600;padding:3px 0;vertical-align:top;">{{ $row['value'] }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        </table>
    @endif

    {{-- Security note --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px 0;">
        <tr>
            <td style="border-left:3px solid {{ $accentColor }};background-color:#FAFAFA;padding:12px 16px;border-radius:0 8px 8px 0;">
                <p style="margin:0;font-size:13px;line-height:1.55;color:#3F3F46;">
                    <strong style="color:#0A0A0A;">Безопасность:</strong> {{ $securityNote }}
                </p>
            </td>
        </tr>
    </table>

    <p style="margin:0;font-size:13px;line-height:1.6;color:#71717A;">
        {{ $ignoreNote }}
    </p>
@endsection
