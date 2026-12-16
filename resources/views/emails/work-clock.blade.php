<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }} | WIBEST</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;color:#14263c;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f1f5f9;">
        <tr><td align="center" style="padding:24px 12px;">
            <!--[if mso]><table role="presentation" width="600"><tr><td><![endif]-->
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border:1px solid #d6e0ea;border-radius:14px;overflow:hidden;">
                <tr><td style="padding:20px 24px;background:#12243a;color:#ffffff;border-bottom:4px solid #42ceb2;">
                    <p style="margin:0;font-size:19px;font-weight:bold;letter-spacing:1px;">WIBEST <span style="font-size:13px;font-weight:normal;letter-spacing:0;color:#a6efdf;">&nbsp; RCP</span></p>
                </td></tr>
                <tr><td style="padding:26px 24px 30px;">
                    <p style="margin:0 0 8px;font-size:13px;line-height:20px;font-weight:bold;color:#12695c;">{{ $category }}</p>
                    <h1 style="margin:0 0 12px;font-size:27px;line-height:33px;">{{ $heading }}</h1>
                    <p style="margin:0 0 24px;font-size:16px;line-height:24px;">{{ $summary }}</p>

                    @foreach (['Szczegóły' => $details, 'Urządzenie (według nagłówka przeglądarki)' => $device] as $section => $rows)
                        @continue(!$rows)
                        <h2 style="margin:20px 0 8px;font-size:16px;line-height:22px;">{{ $section }}</h2>
                        <table width="100%" cellspacing="0" cellpadding="0" style="table-layout:fixed;border:1px solid #d6e0ea;border-radius:8px;background:#f6f9fc;">
                            @foreach ($rows as $name => $value)
                                <tr>
                                    <th scope="row" width="42%" style="padding:9px 10px;text-align:left;vertical-align:top;border-bottom:1px solid #d6e0ea;font-size:13px;line-height:18px;color:#425870;">{{ $name }}</th>
                                    <td style="padding:9px 10px;vertical-align:top;border-bottom:1px solid #d6e0ea;font-size:14px;line-height:19px;overflow-wrap:anywhere;word-break:break-word;">{{ $value }}</td>
                                </tr>
                            @endforeach
                        </table>
                    @endforeach

                    @if ($dashboardUrl)
                        <p style="margin:24px 0 0;"><a href="{{ $dashboardUrl }}" style="display:inline-block;background:#12695c;color:#ffffff;padding:12px 18px;font-size:15px;line-height:20px;border-radius:7px;text-decoration:none;font-weight:bold;">Otwórz panel WIBEST</a></p>
                    @endif
                </td></tr>
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td></tr>
    </table>
</body>
</html>
