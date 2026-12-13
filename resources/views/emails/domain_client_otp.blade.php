<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your LuxeNetworks Account</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="560" cellspacing="0" cellpadding="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
                    <tr>
                        <td style="background:#001f3f;padding:24px 32px;text-align:center;">
                            <img src="{{ asset('images/logo-light.png') }}" alt="LuxeNetworks" style="height:42px;width:auto;display:inline-block;">
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;text-align:center;">
                            <h2 style="margin:0 0 12px;font-size:20px;color:#0f172a;">Verify Your Client Account</h2>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
                                Hello {{ $client->name }}, use the 6-digit verification code below to verify your LuxeNetworks Domains &amp; Hosting account:
                            </p>
                            <div style="display:inline-block;padding:16px 32px;background:#f8fafc;border:2px dashed #b8962a;border-radius:12px;font-size:32px;font-weight:800;letter-spacing:8px;color:#001f3f;font-family:monospace;margin-bottom:20px;">
                                {{ $otpCode }}
                            </div>
                            <p style="margin:0 0 24px;font-size:13px;color:#64748b;">
                                This code expires in 15 minutes.
                            </p>
                            <a href="{{ route('domain.portal') }}" style="display:inline-block;padding:12px 26px;background:#b8962a;color:#001f3f;text-decoration:none;border-radius:8px;font-size:14px;font-weight:800;">
                                Open My Dashboard
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f8fafc;padding:18px 32px;border-top:1px solid #e2e8f0;text-align:center;font-size:12px;color:#64748b;">
                            <strong>LuxeNetworks</strong> &bull; Kampala, Uganda &bull; +256 701 783 126
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

