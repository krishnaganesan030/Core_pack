<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reply from Accessories Support</title>
    <style>
        .email-content p { margin: 0 0 14px; color: #334155; font-size: 15px; line-height: 1.75; }
        .email-content h1, .email-content h2, .email-content h3 { color: #000000; line-height: 1.3; font-weight: 700; }
        .email-content a { color: #1F4D1A; font-weight: 600; text-decoration: underline; }
        .email-content ul, .email-content ol { color: #334155; font-size: 15px; line-height: 1.75; padding-left: 20px; }
    </style>
</head>
<body style="margin:0;padding:24px 16px;background:#F1F5F9;color:#0F172A;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;background:#F1F5F9;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background:#FFFFFF;border:1px solid #E2E8F0;border-radius:20px;overflow:hidden;box-shadow:0 12px 35px -8px rgba(0,0,0,0.12);">
                    <tr>
                        <td align="center" style="padding:32px 28px 26px;background:#000000;">
                            <p style="margin:0;color:#FFFFFF;font-size:32px;font-weight:800;letter-spacing:-0.5px;">Accessories</p>
                            <p style="margin:8px 0 0;color:#A3E635;font-size:11px;font-weight:700;letter-spacing:2.5px;text-transform:uppercase;">Customer Support</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="height:5px;background:linear-gradient(90deg, #1F4D1A 0%, #A3E635 50%, #1F4D1A 100%);font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    <tr>
                        <td class="email-content" style="padding:36px 40px 28px;background:#FFFFFF;">
                            <p style="margin:0 0 16px;color:#000000;font-weight:600;">Hello {{ $contactName }},</p>
                            <div style="line-height:1.75;color:#334155;font-size:15px;">{!! $replyBody !!}</div>
                            <p style="margin:24px 0 0;color:#1F4D1A;font-weight:600;">Regards,<br>Accessories Support</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:24px 28px;border-top:1px solid #E2E8F0;background:#F8FAFC;font-size:12px;color:#64748B;">
                            <p style="margin:0 0 4px;font-weight:700;color:#1F4D1A;">Accessories</p>
                            <p style="margin:0;color:#94A3B8;">&copy; {{ now()->year }} Accessories. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
