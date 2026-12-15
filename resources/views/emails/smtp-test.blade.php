<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>Accessories SMTP configuration test</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style>
        @media only screen and (max-width: 620px) {
            .email-shell { padding: 12px !important; }
            .email-card { width: 100% !important; border-radius: 16px !important; }
            .email-content { padding: 24px 18px !important; }
            .meta-row { display: block !important; width: 100% !important; }
            .meta-label { width: 100% !important; padding-bottom: 2px !important; }
            .meta-value { width: 100% !important; padding-bottom: 10px !important; }
            .badge-stack { display: block !important; width: 100% !important; text-align: center !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;-webkit-text-size-adjust:100%;background-color:#F1F5F9;color:#0F172A;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">Accessories SMTP configuration test. Outbound mail transport verified successfully.</div>
    
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F1F5F9;margin:0;padding:0;width:100%;">
        <tr>
            <td class="email-shell" align="center" style="padding:40px 16px;">
                <!-- Main Container -->
                <table class="email-card" role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background-color:#FFFFFF;border:1px solid #E2E8F0;border-radius:24px;overflow:hidden;box-shadow:0 12px 35px -8px rgba(0, 0, 0, 0.12);">
                    
                    <!-- Monochrome Brand Header -->
                    <tr>
                        <td align="center" style="padding:36px 28px 30px;background:#000000;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td align="center">
                                        <p style="margin:0;color:#FFFFFF;font-family:'Montserrat',sans-serif;font-size:36px;font-weight:800;letter-spacing:-0.5px;line-height:1.1;">Accessories</p>
                                        <p style="margin:6px 0 0;color:#A3E635;font-size:11px;font-weight:700;letter-spacing:2.5px;text-transform:uppercase;">Women's Accessories &bull; System Diagnostic</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    
                    <!-- Forest Green & Lime Decorative Divider Strip -->
                    <tr>
                        <td style="height:4px;background:linear-gradient(90deg, #1F4D1A 0%, #A3E635 50%, #1F4D1A 100%);font-size:0;line-height:0;">&nbsp;</td>
                    </tr>
                    
                    <!-- Content Body -->
                    <tr>
                        <td class="email-content" style="padding:40px 40px 32px;background-color:#FFFFFF;">
                            
                            <!-- Success Pill Badge -->
                            <div style="text-align:center;margin-bottom:24px;">
                                <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                                    <tr>
                                        <td style="background-color:#ECFDF5;border:1px solid #A7F3D0;border-radius:30px;padding:8px 20px;">
                                            <span style="color:#065F46;font-size:13px;font-weight:700;letter-spacing:0.3px;">
                                                ✓ SMTP Transport Connected &amp; Verified
                                            </span>
                                        </td>
                                    </tr>
                                </table>
                            </div>

                            <!-- Headline -->
                            <h1 style="margin:0 0 14px;color:#0F172A;font-size:22px;font-weight:700;text-align:center;line-height:1.35;">
                                Outbound Mail Connection Test
                            </h1>
                            
                            <p style="margin:0 0 28px;text-align:center;color:#475569;font-size:14px;line-height:1.65;">
                                This test email confirms that your outgoing mail server configuration (SMTP) is properly connected and actively transmitting messages for the <strong>Accessories</strong> e-commerce platform.
                            </p>

                            <!-- Server Diagnostics Meta Table -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8FAFC;border:1px solid #E2E8F0;border-radius:16px;margin:0 0 26px;overflow:hidden;">
                                <tr>
                                    <td style="padding:22px 24px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                <td class="meta-label" style="padding:7px 0;color:#64748B;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;width:34%;">Status</td>
                                                <td class="meta-value" style="padding:7px 0;color:#059669;font-size:13px;font-weight:700;">
                                                    <span style="display:inline-block;width:8px;height:8px;background-color:#10B981;border-radius:50%;margin-right:6px;vertical-align:middle;"></span>Active &amp; Transmitting
                                                </td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label" style="padding:7px 0;color:#64748B;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;">Recipient</td>
                                                <td class="meta-value" style="padding:7px 0;color:#0F172A;font-size:13px;font-weight:600;">{{ $recipientEmail }}</td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label" style="padding:7px 0;color:#64748B;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;">Sender</td>
                                                <td class="meta-value" style="padding:7px 0;color:#0F172A;font-size:13px;">{{ $fromName }} &lt;{{ $fromAddress }}&gt;</td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label" style="padding:7px 0;color:#64748B;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;">SMTP Host</td>
                                                <td class="meta-value" style="padding:7px 0;color:#0F172A;font-size:13px;font-family:SFMono-Regular,Consolas,'Liberation Mono',Menlo,monospace;font-weight:600;">{{ $host }}</td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label" style="padding:7px 0;color:#64748B;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;">Timestamp</td>
                                                <td class="meta-value" style="padding:7px 0;color:#0F172A;font-size:13px;">{{ $sentAt }}</td>
                                            </tr>
                                            <tr>
                                                <td class="meta-label" style="padding:7px 0;color:#64748B;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;">Environment</td>
                                                <td class="meta-value" style="padding:7px 0;color:#0F172A;font-size:13px;text-transform:capitalize;font-weight:600;">{{ $environment }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Capabilities / Verified Pills -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 24px;">
                                <tr>
                                    <td align="center">
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" align="center">
                                            <tr>
                                                <td style="padding:4px 6px;">
                                                    <span style="display:inline-block;padding:5px 12px;background-color:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;color:#1E40AF;font-size:11px;font-weight:700;letter-spacing:0.3px;">✓ HTML Rendering</span>
                                                </td>
                                                <td style="padding:4px 6px;">
                                                    <span style="display:inline-block;padding:5px 12px;background-color:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;color:#1E40AF;font-size:11px;font-weight:700;letter-spacing:0.3px;">✓ TLS Encryption</span>
                                                </td>
                                                <td style="padding:4px 6px;">
                                                    <span style="display:inline-block;padding:5px 12px;background-color:#EFF6FF;border:1px solid #BFDBFE;border-radius:12px;color:#1E40AF;font-size:11px;font-weight:700;letter-spacing:0.3px;">✓ UTF-8 Encoding</span>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Security / Data Notice Box -->
                            <div style="background-color:#F0FDF4;border-left:4px solid #1F4D1A;padding:16px 18px;border-radius:0 12px 12px 0;margin:0 0 10px;">
                                <p style="margin:0;color:#1E3A8A;font-size:12px;line-height:1.6;">
                                    <strong>Security Notice:</strong> Accessories SMTP configuration test. This message contains no customer credentials, payment tokens, or order data. It was triggered directly from the Admin Panel.
                                </p>
                            </div>

                        </td>
                    </tr>
                    
                    <!-- Elegant Footer -->
                    <tr>
                        <td align="center" style="padding:28px 30px 30px;border-top:1px solid #E2E8F0;background-color:#F8FAFC;color:#64748B;font-size:12px;line-height:1.65;">
                            <p style="margin:0 0 6px;font-style:italic;color:#1F4D1A;font-size:13px;font-family:Georgia,serif;">The pieces you keep coming back to. Chosen to feel like you.</p>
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
