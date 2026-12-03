<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $content->subject }}</title>
</head>
<body style="background:#f6f7fb;margin:0;padding:0;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center" style="padding:32px 12px;">
            <table role="presentation" width="600" style="max-width:600px;background:#fff;border-radius:16px;box-shadow:0 4px 18px rgba(0,0,0,0.06);">
                <tr>
                    <td align="center" style="padding:28px 32px 12px;">
                        <img src="{{ asset('static/images/logo_preta_png.png') }}" width="160" alt="Integrando" style="display:block;max-width:160px;height:auto;">
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:20px 32px;font-family:Arial,sans-serif;color:#0f172a;">
                        <h1 style="margin:0 0 20px;font-size:24px;font-weight:700;">{{ $content->heading }}</h1>
                        @foreach ($content->paragraphs as $paragraph)
                            <p style="margin:0 0 16px;font-size:16px;">{!! nl2br(e($paragraph)) !!}</p>
                        @endforeach
                        @if ($content->details)
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 16px;font-size:16px;text-align:left;">
                                @foreach ($content->details as $name => $value)
                                    <tr>
                                        <td valign="top" style="padding:4px 16px 4px 0;font-weight:700;">{{ $name }}</td>
                                        <td valign="top" style="padding:4px 0;">{!! nl2br(e($value)) !!}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif
                        @if ($content->button)
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:8px 0 0;">
                                <tr>
                                    <td bgcolor="#ffc555" style="border-radius:10px;">
                                        <a href="{{ $content->button[1] }}" target="_blank" style="display:inline-block;padding:14px 22px;font-size:16px;font-weight:700;font-family:Arial,sans-serif;color:#585858;text-decoration:none;border-radius:10px;">{{ $content->button[0] }}</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:24px 0 0;font-size:12px;color:#475569;">
                                Se o botão não funcionar, copie e cole este link:<br>
                                <a href="{{ $content->button[1] }}" target="_blank" style="color:#2563eb;word-break:break-all;">{{ $content->button[1] }}</a>
                            </p>
                        @endif
                        @if ($content->closing)
                            <p style="margin:24px 0 0;font-size:14px;">{{ $content->closing }}</p>
                        @endif
                        <hr style="margin:24px 0;border:none;border-top:1px solid #e5e7eb;">
                        <p style="margin:0;font-size:12px;color:#64748b;">Este é um e-mail automático. Não responda.</p>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:20px;font-family:Arial,sans-serif;font-size:12px;color:#94a3b8;">
                        <img src="{{ asset('static/images/integrandoIcon.png') }}" width="24" height="24" alt="" style="vertical-align:middle;margin-right:8px;">
                        <a href="{{ route('home') }}" target="_blank" style="color:#2563eb;text-decoration:underline;">{{ parse_url(route('home'), PHP_URL_HOST) }}</a>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
