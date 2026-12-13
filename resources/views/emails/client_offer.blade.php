<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $emailSubject }}</title>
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
                            <h2 style="margin:0 0 16px;font-size:20px;color:#0f172a;">{{ $emailSubject }}</h2>
                            <p style="margin:0 0 14px;font-size:15px;line-height:1.6;color:#334155;">
                                Hello {{ $recipientName ?: 'Valued Client' }},
                            </p>
                            <div style="font-size:15px;line-height:1.7;color:#334155;margin-bottom:24px;">
                                {!! nl2br(e($messageBody)) !!}
                            </div>

                            @if($products->isNotEmpty())
                                <h3 style="margin:24px 0 14px;font-size:16px;color:#001f3f;border-bottom:2px solid #e2e8f0;padding-bottom:8px;">
                                    Featured Offers from Our Shop
                                </h3>
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                    @foreach($products as $product)
                                        <tr>
                                            <td style="padding:14px;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:12px;display:block;background:#f8fafc;">
                                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                                    <tr>
                                                        <td style="vertical-align:top;">
                                                            <div style="font-size:15px;font-weight:700;color:#0f172a;margin-bottom:4px;">{{ $product->name }}</div>
                                                            @if($product->description)
                                                                <div style="font-size:13px;color:#475569;line-height:1.5;margin-bottom:8px;">
                                                                    {{ \Illuminate\Support\Str::limit(strip_tags($product->description), 130) }}
                                                                </div>
                                                            @endif
                                                            <div style="font-size:14px;font-weight:700;color:#b8962a;">
                                                                KES {{ number_format((float) $product->selling_price) }}
                                                            </div>
                                                        </td>
                                                        <td align="right" style="vertical-align:middle;padding-left:12px;white-space:nowrap;">
                                                            <a href="{{ route('shop.show', $product->id) }}" style="display:inline-block;padding:8px 14px;background:#001f3f;color:#ffffff;text-decoration:none;border-radius:6px;font-size:12px;font-weight:700;">
                                                                View Offer
                                                            </a>
                                                        </td>
                                                    </tr>
                                                </table>
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            <div style="text-align:center;margin-top:28px;">
                                <a href="{{ route('shop.catalog') }}" style="display:inline-block;padding:12px 28px;background:#b8962a;color:#001f3f;text-decoration:none;border-radius:8px;font-size:14px;font-weight:700;">
                                    Visit LuxeNetworks Shop &amp; Services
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
                                <a href="{{ route('shop.catalog') }}" style="color:#001f3f;text-decoration:none;">Shop</a> &bull;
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

