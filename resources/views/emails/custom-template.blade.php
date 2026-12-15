<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $emailSubject ?? config('app.name', 'Accessories') }}</title>
    <style>
        @media only screen and (max-width: 620px) {
            .email-shell { padding: 12px !important; }
            .email-card { width: 100% !important; border-radius: 16px !important; }
            .email-content { padding: 26px 20px !important; }
        }
        .email-content p { margin: 0 0 16px; color: #334155; font-size: 15px; line-height: 1.75; }
        .email-content h1, .email-content h2, .email-content h3 { color: #0F172A; line-height: 1.3; font-weight: 700; }
        .email-content a { color: #1F4D1A; font-weight: 600; text-decoration: underline; }
        .email-content ul, .email-content ol { color: #334155; font-size: 15px; line-height: 1.75; padding-left: 20px; }
    </style>
</head>
<body style="margin:0;padding:0;-webkit-text-size-adjust:100%;background-color:#F1F5F9;color:#0F172A;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $emailSubject ?? '' }}</div>
    
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F1F5F9;margin:0;padding:0;width:100%;">
        <tr>
            <td class="email-shell" align="center" style="padding:40px 16px;">
                <table class="email-card" role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:24px;overflow:hidden;box-shadow:0 12px 35px -8px rgba(0, 0, 0, 0.12);">
                    
                    <!-- Monochrome & Forest Lime Brand Header (Matching Website) -->
                    <tr>
                        <td align="center" style="padding:36px 28px 30px;background:#000000;">
                            <p style="margin:0;color:#FFFFFF;font-family:'Montserrat',sans-serif;font-size:38px;font-weight:800;letter-spacing:-0.5px;line-height:1.1;">Accessories</p>
                            <p style="margin:8px 0 0;color:#A3E635;font-size:11px;font-weight:700;letter-spacing:2.5px;text-transform:uppercase;">Loved for a Reason</p>
                        </td>
                    </tr>
                    
                    <!-- Forest Green & Lime Decorative Strip -->
                    <tr>
                        <td style="height:5px;background:linear-gradient(90deg, #1F4D1A 0%, #A3E635 50%, #1F4D1A 100%);font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    
                    <!-- Body Content -->
                    <tr>
                        <td class="email-content" style="padding:38px 42px 30px;background-color:#FFFFFF;">
                            <p style="margin:0 0 20px;color:#1F4D1A;font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase;">A note from Accessories</p>
                            <div>{!! $htmlBody !!}</div>
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding:26px 28px;border-top:1px solid #E2E8F0;background-color:#F8FAFC;color:#64748B;font-size:12px;line-height:1.65;">
                            <p style="margin:0 0 6px;font-style:italic;color:#1F4D1A;font-size:13px;font-family:Georgia,serif;">The pieces you keep coming back to. Discover your everyday rotation.</p>
                            <p style="margin:0 0 4px;font-weight:700;color:#0F172A;">Accessories</p>
                            <p style="margin:0;font-size:11px;color:#94A3B8;">&copy; {{ now()->year }} Accessories. All rights reserved.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
