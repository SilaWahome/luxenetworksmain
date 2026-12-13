<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Successful | Luxenet</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { background-color: #060d14; color: white; font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-[#0d1824] border border-white/10 rounded-2xl p-8 text-center shadow-2xl relative overflow-hidden">
        <!-- Glow accent -->
        <div class="absolute -top-24 -left-24 w-48 h-48 bg-[#b8962a]/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -right-24 w-48 h-48 bg-emerald-500/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="w-20 h-20 bg-emerald-500/10 text-emerald-400 rounded-full flex items-center justify-center mx-auto mb-6 border border-emerald-500/30 shadow-lg">
            <i class="fas fa-check text-3xl"></i>
        </div>

        <h2 class="text-2xl font-extrabold text-white mb-2">Payment Confirmed!</h2>
        <p class="text-sm text-gray-400 mb-6">Your transaction has been received and verified successfully.</p>

        <div class="bg-white/5 border border-white/10 rounded-xl p-4 text-left space-y-3 mb-6 text-sm">
            <div class="flex justify-between items-center py-1 border-b border-white/5">
                <span class="text-gray-400">Amount Paid:</span>
                <span class="text-emerald-400 font-bold text-base">{{ $payment->formatted_amount }}</span>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-white/5">
                <span class="text-gray-400">Payment Purpose:</span>
                <span class="text-white font-medium">{{ $payment->purpose }}</span>
            </div>
            @php
                $mpesaReceipt = $payment->metadata['mpesa_receipt'] ?? null;
                $receiptLabel = ($payment->gateway === 'iotech') ? 'Telecom Receipt No:' : 'M-Pesa Receipt No:';
            @endphp
            @if($mpesaReceipt)
            <div class="flex justify-between items-center py-1.5 border-b border-white/5 bg-emerald-500/10 px-2.5 rounded-lg">
                <span class="text-emerald-300 font-semibold">{{ $receiptLabel }}</span>
                <span class="font-mono text-sm text-emerald-400 font-extrabold tracking-wider">{{ $mpesaReceipt }}</span>
            </div>
            @endif
            <div class="flex justify-between items-center py-1 border-b border-white/5">
                <span class="text-gray-400">System Ref:</span>
                <span class="font-mono text-xs text-amber-300 font-bold">{{ $payment->reference }}</span>
            </div>
            <div class="flex justify-between items-center py-1 border-b border-white/5">
                <span class="text-gray-400">Customer Phone:</span>
                <span class="text-gray-300 font-mono">+{{ $payment->phone }}</span>
            </div>
            <div class="flex justify-between items-center py-1">
                <span class="text-gray-400">Status:</span>
                <span class="inline-flex items-center gap-1 text-emerald-400 text-xs font-bold uppercase tracking-wider">
                    <i class="fas fa-circle text-[8px]"></i> Complete
                </span>
            </div>
        </div>

        <p class="text-xs text-gray-400 mb-6">
            A confirmation receipt has also been dispatched to your WhatsApp (+{{ $payment->phone }}).
        </p>

        <div class="flex flex-col gap-3">
            <a href="https://wa.me/{{ $payment->phone }}" class="w-full py-3 px-4 bg-emerald-600 hover:bg-emerald-500 text-white rounded-xl font-bold text-sm transition-all flex items-center justify-center gap-2 shadow-lg shadow-emerald-600/30">
                <i class="fab fa-whatsapp text-lg"></i> Return to WhatsApp Chat
            </a>
            <a href="{{ url('/') }}" class="w-full py-3 px-4 bg-white/5 hover:bg-white/10 text-gray-300 rounded-xl font-medium text-sm transition-all">
                Visit Luxenet Homepage
            </a>
        </div>
    </div>
</body>
</html>

