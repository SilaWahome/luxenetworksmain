<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $headline }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f9;font-family:'Helvetica Neue',Helvetica,Arial,sans-serif;color:#1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f9;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.06);">
                    <!-- Header -->
                    <tr>
                        <td style="background:#001f3f;padding:24px 32px;text-align:center;">
                            <img src="{{ asset('images/logo-light.png') }}" alt="LuxeNetworks" style="height:44px;width:auto;display:inline-block;">
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <h2 style="margin:0 0 12px;font-size:21px;color:#0f172a;">{{ $headline }}</h2>
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#334155;">
                                Hello {{ $order->client->name ?? 'Valued Client' }},
                            </p>
                            <p style="margin:0 0 20px;font-size:15px;line-height:1.6;color:#334155;">
                                Thank you for choosing <strong>LuxeNetworks</strong>! Below are your domain order, payment, and server configuration details.
                            </p>

                            <!-- Domain Summary Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:18px;">
                                        <div style="font-size:12px;text-transform:uppercase;letter-spacing:0.06em;color:#64748b;margin-bottom:4px;">Domain Name</div>
                                        <div style="font-size:20px;font-weight:800;color:#001f3f;margin-bottom:12px;">{{ $order->domain_name }}</div>

                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13.5px;color:#334155;">
                                            <tr>
                                                <td style="padding:4px 0;"><strong>Reference:</strong></td>
                                                <td style="padding:4px 0;text-align:right;font-family:monospace;">{{ $order->reference }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;"><strong>Order Status:</strong></td>
                                                <td style="padding:4px 0;text-align:right;text-transform:uppercase;font-weight:700;">{{ str_replace('_', ' ', $order->status) }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;"><strong>Payment Status:</strong></td>
                                                <td style="padding:4px 0;text-align:right;text-transform:uppercase;font-weight:700;color:{{ $order->payment_status === 'paid' ? '#059669' : '#d97706' }};">{{ $order->payment_status }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;"><strong>Amount:</strong></td>
                                                <td style="padding:4px 0;text-align:right;font-weight:700;">
                                                    ${{ number_format((float) $order->total_price_usd, 2) }} / yr
                                                    @if($order->paid_amount && $order->paid_currency)
                                                        ({{ $order->paid_currency }} {{ number_format((float) $order->paid_amount, 2) }})
                                                    @endif
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;"><strong>Nameservers:</strong></td>
                                                <td style="padding:4px 0;text-align:right;">{{ $order->nameservers ?: 'Pending configuration' }}</td>
                                            </tr>
                                            @if($order->expires_at)
                                            <tr>
                                                <td style="padding:4px 0;"><strong>Expiry Date:</strong></td>
                                                <td style="padding:4px 0;text-align:right;">{{ $order->expires_at->format('M d, Y') }}</td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            @if($order->server_details || $order->registrar_notes)
                                <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:16px;margin-bottom:22px;">
                                    <div style="font-size:13px;font-weight:800;color:#92400e;text-transform:uppercase;margin-bottom:8px;">Server &amp; Domain Setup Details</div>
                                    @if($order->server_details)
                                        <div style="font-size:13.5px;line-height:1.6;color:#334155;margin-bottom:8px;">
                                            {!! nl2br(e($order->server_details)) !!}
                                        </div>
                                    @endif
                                    @if($order->registrar_notes)
                                        <div style="font-size:13.5px;line-height:1.6;color:#475569;">
                                            {!! nl2br(e($order->registrar_notes)) !!}
                                        </div>
                                    @endif
                                </div>
                            @endif

                            <p style="margin:0 0 18px;font-size:14px;line-height:1.6;color:#475569;">
                                You can log in anytime using your semi-account email (<strong>{{ $order->client->email ?? '' }}</strong>) to track your domain status, DNS nameservers, and server details:
                            </p>

                            <div style="text-align:center;margin:26px 0;">
                                <a href="{{ route('domain.portal') }}" style="display:inline-block;padding:13px 28px;background:#b8962a;color:#001f3f;text-decoration:none;border-radius:8px;font-size:14px;font-weight:800;">
                                    Login to Your Domain Dashboard
                                </a>
                            </div>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background:#f8fafc;padding:20px 32px;border-top:1px solid #e2e8f0;text-align:center;font-size:12px;color:#64748b;">
                            <p style="margin:0 0 6px;"><strong>LuxeNetworks</strong> &bull; Kampala, Uganda &bull; +256 701 783 126</p>
                            <p style="margin:0;">
                                <a href="{{ url('/') }}" style="color:#001f3f;text-decoration:none;">Website</a> &bull;
                                <a href="{{ route('domain.portal') }}" style="color:#001f3f;text-decoration:none;">Domain Dashboard</a> &bull;
                                <a href="{{ route('terms') }}" style="color:#001f3f;text-decoration:none;">Terms &amp; Conditions</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

