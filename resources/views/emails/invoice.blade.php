<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f6f9; font-family:'Segoe UI', Arial, sans-serif; color:#1e293b;">
    @php
        $balance = max(0, (float) $invoice->total_amount - (float) $invoice->paid_amount);
        $statusLabel = match($invoice->status) {
            'paid' => 'Fully Paid',
            'partially_paid' => 'Partially Paid',
            default => 'Unpaid',
        };
        $recipient = $invoice->person_name ?: $invoice->company_name;
    @endphp
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f6f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="620" cellpadding="0" cellspacing="0" style="max-width:620px; width:100%; background:#ffffff; border-radius:12px; overflow:hidden; box-shadow:0 4px 18px rgba(15,23,42,0.08);">
                    <tr>
                        <td style="background:#001f3f; padding:26px 32px; color:#ffffff;">
                            <div style="font-size:12px; letter-spacing:0.14em; text-transform:uppercase; color:#d4af37; font-weight:700;">Luxenet Billing</div>
                            <h1 style="margin:6px 0 0; font-size:24px; font-weight:700; color:#ffffff;">Invoice {{ $invoice->invoice_number }}</h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px 32px;">
                            <p style="margin:0 0 14px; font-size:15px; line-height:1.6;">
                                Hello <strong>{{ $recipient }}</strong>,
                            </p>
                            <p style="margin:0 0 18px; font-size:15px; line-height:1.6; color:#475569;">
                                Please find attached your official PDF invoice (<strong>{{ $invoice->invoice_number }}</strong>) for <strong>{{ $invoice->company_name }}</strong>.
                            </p>

                            @if(!empty($customMessage))
                                <div style="margin:0 0 20px; padding:14px 16px; background:#f8fafc; border-left:4px solid #0b4f6c; border-radius:6px; font-size:14px; line-height:1.6; color:#334155;">
                                    {!! nl2br(e($customMessage)) !!}
                                </div>
                            @endif

                            <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; margin-bottom:22px; background:#f8fafc; border-radius:8px;">
                                <tr>
                                    <td style="font-size:13px; color:#64748b; border-bottom:1px solid #e2e8f0;">Invoice Number</td>
                                    <td align="right" style="font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #e2e8f0;">{{ $invoice->invoice_number }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size:13px; color:#64748b; border-bottom:1px solid #e2e8f0;">Issue Date</td>
                                    <td align="right" style="font-size:13px; font-weight:600; color:#0f172a; border-bottom:1px solid #e2e8f0;">{{ \Carbon\Carbon::parse($invoice->date)->format('M d, Y') }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size:13px; color:#64748b; border-bottom:1px solid #e2e8f0;">Due Date</td>
                                    <td align="right" style="font-size:13px; font-weight:600; color:#0f172a; border-bottom:1px solid #e2e8f0;">{{ \Carbon\Carbon::parse($invoice->due_date)->format('M d, Y') }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size:13px; color:#64748b; border-bottom:1px solid #e2e8f0;">Status</td>
                                    <td align="right" style="font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #e2e8f0;">{{ $statusLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size:13px; color:#64748b; border-bottom:1px solid #e2e8f0;">Total Amount</td>
                                    <td align="right" style="font-size:13px; font-weight:700; color:#0f172a; border-bottom:1px solid #e2e8f0;">{{ $invoice->currency }} {{ number_format($invoice->total_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size:13px; color:#64748b; border-bottom:1px solid #e2e8f0;">Amount Paid</td>
                                    <td align="right" style="font-size:13px; font-weight:600; color:#15803d; border-bottom:1px solid #e2e8f0;">{{ $invoice->currency }} {{ number_format($invoice->paid_amount, 2) }}</td>
                                </tr>
                                <tr>
                                    <td style="font-size:14px; font-weight:700; color:#0f172a;">Balance Due</td>
                                    <td align="right" style="font-size:15px; font-weight:800; color:#0b4f6c;">{{ $invoice->currency }} {{ number_format($balance, 2) }}</td>
                                </tr>
                            </table>

                            @if($invoice->items->count() > 0)
                                <h3 style="margin:0 0 10px; font-size:14px; text-transform:uppercase; letter-spacing:0.06em; color:#475569;">Line Items</h3>
                                <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; font-size:13px; margin-bottom:20px;">
                                    <thead>
                                        <tr style="background:#001f3f; color:#ffffff;">
                                            <th align="left" style="padding:9px 10px;">Description</th>
                                            <th align="center" style="padding:9px 10px;">Qty</th>
                                            <th align="right" style="padding:9px 10px;">Unit Price</th>
                                            <th align="right" style="padding:9px 10px;">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($invoice->items as $item)
                                            <tr style="border-bottom:1px solid #e2e8f0;">
                                                <td style="padding:9px 10px; color:#1e293b;">{{ $item->description }}</td>
                                                <td align="center" style="padding:9px 10px; color:#475569;">{{ $item->quantity }}</td>
                                                <td align="right" style="padding:9px 10px; color:#475569;">{{ number_format($item->unit_price, 2) }}</td>
                                                <td align="right" style="padding:9px 10px; font-weight:600; color:#0f172a;">{{ number_format($item->total, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif

                            <p style="margin:0; font-size:13px; color:#64748b; line-height:1.6;">
                                The PDF copy of this invoice is attached to this email. If you have any questions, simply reply to this message.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background:#f8fafc; padding:16px 32px; text-align:center; font-size:12px; color:#94a3b8; border-top:1px solid #e2e8f0;">
                            &copy; {{ date('Y') }} Luxenet. All rights reserved.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

