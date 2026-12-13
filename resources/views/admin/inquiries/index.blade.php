@extends('layouts.admin')

@section('title', 'WhatsApp Inquiries & Client Messages')

@section('content')
<div class="flex items-center md:justify-between flex-wrap gap-2 mb-6">
    <div>
        <h4 class="text-default-900 text-lg font-semibold flex items-center gap-2">
            <i class="ti ti-brand-whatsapp text-green-600 text-2xl"></i>
            WhatsApp Leads, Ideas & Client Requests
        </h4>
        <p class="text-xs text-default-500">Live stream of incoming customer chats, service inquiries, and payment requests from your Baileys WhatsApp bot.</p>
    </div>

    <div class="flex items-center gap-3 text-sm font-semibold">
        <a href="{{ route('admin.whatsapp.connect') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 inline-flex items-center gap-1.5 shadow-sm">
            <i class="ti ti-qrcode text-sm"></i> Scan QR / Sync Server
        </a>
        <div class="md:flex hidden items-center gap-3">
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-default-700">Luxenet</a>
            <i class="ti ti-chevron-right text-lg flex-shrink-0 text-default-500 rtl:rotate-180"></i>
            <a href="#" class="text-sm font-medium text-default-700" aria-current="page">WhatsApp Leads</a>
        </div>
    </div>
</div>

<!-- Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-6">
    <div class="card p-4 flex items-center gap-4 border-l-4 border-blue-500">
        <div class="size-12 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-2xl">
            <i class="ti ti-messages"></i>
        </div>
        <div>
            <p class="text-xs text-default-500 uppercase font-semibold">Total Inquiries</p>
            <h3 class="text-xl font-bold text-default-900">{{ $totalInquiries }}</h3>
        </div>
    </div>

    <div class="card p-4 flex items-center gap-4 border-l-4 border-amber-500">
        <div class="size-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-2xl">
            <i class="ti ti-bulb"></i>
        </div>
        <div>
            <p class="text-xs text-default-500 uppercase font-semibold">Client Project Ideas</p>
            <h3 class="text-xl font-bold text-amber-600">{{ $totalIdeas }}</h3>
        </div>
    </div>

    <div class="card p-4 flex items-center gap-4 border-l-4 border-red-500">
        <div class="size-12 rounded-full bg-red-100 text-red-600 flex items-center justify-center text-2xl">
            <i class="ti ti-alert-triangle"></i>
        </div>
        <div>
            <p class="text-xs text-default-500 uppercase font-semibold">Customer Complaints</p>
            <h3 class="text-xl font-bold text-red-600">{{ $totalComplaints }}</h3>
        </div>
    </div>
</div>

<!-- Direct WhatsApp Quick Reply Box -->
<div class="card mb-6 border border-emerald-200 bg-gradient-to-r from-emerald-50/50 via-white to-blue-50/40">
    <div class="card-header border-b border-emerald-100 flex flex-wrap justify-between items-center gap-3 p-4">
        <div class="flex items-center gap-2">
            <span class="size-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center font-bold text-lg">
                <i class="ti ti-brand-whatsapp"></i>
            </span>
            <div>
                <h4 class="card-title font-bold text-sm text-emerald-950">Direct WhatsApp Reply Console</h4>
                <p class="text-[11px] text-default-500">Click <strong>"Reply"</strong> on any message below or enter a phone number to send a direct WhatsApp message from your connected bot.</p>
            </div>
        </div>
        <span id="waSendStatusBadge" class="text-xs font-semibold text-emerald-600">Ready</span>
    </div>

    <div class="card-body p-4">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div>
                <label class="block text-[11px] font-bold text-default-600 mb-1">Target WhatsApp Phone</label>
                <input type="text" id="waTargetPhone" placeholder="e.g. 256770112233 or 254712001122" class="form-input w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" />
                <input type="hidden" id="waTargetInquiryId" value="" />
            </div>
            <div class="lg:col-span-2">
                <label class="block text-[11px] font-bold text-default-600 mb-1">Message to Send</label>
                <div class="flex gap-2">
                    <textarea id="waReplyMessage" rows="2" placeholder="Type your reply to send directly to the client on WhatsApp..." class="form-input w-full text-xs border border-emerald-300 rounded-lg p-2 bg-white"></textarea>
                    <button type="button" onclick="sendDirectWhatsAppReply()" class="px-4 py-2 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition-all inline-flex items-center gap-1.5 shadow-sm whitespace-nowrap">
                        <i class="ti ti-send text-sm"></i> Send on WhatsApp
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
    <div class="bg-green-100 text-green-700 p-3 mb-4 rounded text-xs font-bold">
        {{ session('success') }}
    </div>
@endif

<div class="card mb-6">
    <div class="card-header border-b border-default-200 flex flex-wrap justify-between items-center gap-2 p-4">
        <h4 class="card-title font-bold text-sm">All WhatsApp Messages</h4>

        <!-- Filters -->
        <form method="GET" action="{{ route('admin.inquiries.index') }}" class="flex items-center gap-2">
            <select name="category" class="form-input text-xs border border-gray-300 rounded p-1.5" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <option value="idea" {{ request('category') === 'idea' ? 'selected' : '' }}>💡 Ideas</option>
                <option value="complaint" {{ request('category') === 'complaint' ? 'selected' : '' }}>🚨 Complaints</option>
                <option value="inquiry" {{ request('category') === 'inquiry' ? 'selected' : '' }}>💬 Inquiries</option>
                <option value="payment" {{ request('category') === 'payment' ? 'selected' : '' }}>💳 Payments</option>
                <option value="support" {{ request('category') === 'support' ? 'selected' : '' }}>🛠️ Support</option>
            </select>

            <select name="country" class="form-input text-xs border border-gray-300 rounded p-1.5" onchange="this.form.submit()">
                <option value="">All Regions</option>
                <option value="KE" {{ request('country') === 'KE' ? 'selected' : '' }}>🇰🇪 Kenya</option>
                <option value="UG" {{ request('country') === 'UG' ? 'selected' : '' }}>🇺🇬 Uganda</option>
            </select>
        </form>
    </div>

    <div class="card-body p-0">
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse text-xs">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left">Sender</th>
                        <th class="px-4 py-3 text-left">Region</th>
                        <th class="px-4 py-3 text-left">Category</th>
                        <th class="px-4 py-3 text-left">Message</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($inquiries as $inq)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-3">
                            <div class="font-bold text-default-900">{{ $inq->name ?: 'Customer' }}</div>
                            <a href="https://wa.me/{{ $inq->phone }}" target="_blank" class="text-green-600 hover:underline flex items-center gap-1 font-mono">
                                <i class="ti ti-brand-whatsapp"></i> +{{ $inq->phone }}
                            </a>
                        </td>
                        <td class="px-4 py-3">
                            @if($inq->country === 'UG')
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-800">🇺🇬 Uganda</span>
                            @elseif($inq->country === 'KE')
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-blue-100 text-blue-800">🇰🇪 Kenya</span>
                            @else
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-700">🌍 Global</span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            @if($inq->category === 'idea')
                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-yellow-100 text-yellow-800">💡 Project Idea</span>
                            @elseif($inq->category === 'complaint')
                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-red-100 text-red-800">🚨 Complaint</span>
                            @elseif($inq->category === 'payment')
                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-green-100 text-green-800">💳 Payment</span>
                            @else
                                <span class="px-2 py-1 rounded text-[10px] font-bold bg-default-100 text-default-800">{{ ucfirst($inq->category) }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 max-w-xs">
                            <p class="truncate font-medium text-default-900" title="{{ $inq->message }}">{{ $inq->message }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $inq->status === 'resolved' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ ucfirst($inq->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-default-500 whitespace-nowrap">{{ $inq->created_at->format('M d, H:i') }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button"
                                    onclick="selectInquiryForReply({{ json_encode($inq->id) }}, {{ json_encode($inq->phone) }}, {{ json_encode($inq->name ?: 'Customer') }})"
                                    class="px-2.5 py-1 rounded text-[10px] font-bold bg-emerald-600 text-white hover:bg-emerald-700 flex items-center gap-1">
                                    <i class="ti ti-message-reply"></i> Reply
                                </button>
                                <a href="https://wa.me/{{ $inq->phone }}?text={{ urlencode('Hello! Reaching out from Luxenetworks regarding your WhatsApp message.') }}" target="_blank" class="btn bg-green-600 text-white px-2 py-1 rounded text-[10px] font-bold flex items-center gap-1 hover:bg-green-700">
                                    <i class="ti ti-brand-whatsapp"></i> Chat
                                </a>
                                <form action="{{ route('admin.inquiries.destroy', $inq) }}" method="POST" onsubmit="return confirm('Delete this record?');">
                                    @csrf @method('DELETE')
                                    <button class="text-red-500 hover:text-red-700 p-1"><i class="ti ti-trash size-4"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-default-500">No WhatsApp inquiries received yet. Start your Baileys bot to stream messages.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($inquiries->hasPages())
        <div class="p-4 border-t border-default-200">
            {{ $inquiries->links() }}
        </div>
        @endif
    </div>
</div>

<script>
    function selectInquiryForReply(id, phone, name) {
        document.getElementById('waTargetInquiryId').value = id || '';
        document.getElementById('waTargetPhone').value = phone || '';
        const msgBox = document.getElementById('waReplyMessage');
        msgBox.value = `Hello ${name}, thank you for contacting Luxenetworks! `;
        msgBox.focus();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function sendDirectWhatsAppReply() {
        const phone = document.getElementById('waTargetPhone').value.trim();
        const message = document.getElementById('waReplyMessage').value.trim();
        const inquiryId = document.getElementById('waTargetInquiryId').value;
        const badgeEl = document.getElementById('waSendStatusBadge');

        if (!phone) {
            alert('Please enter the client WhatsApp phone number.');
            return;
        }
        if (!message) {
            alert('Please type a reply message first.');
            return;
        }

        badgeEl.textContent = '📲 Sending to WhatsApp...';
        try {
            const res = await fetch('{{ route("admin.inquiries.send-reply") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    phone: phone,
                    message: message,
                    inquiry_id: inquiryId ? parseInt(inquiryId, 10) : null
                })
            });
            const data = await res.json();
            if (data.success) {
                badgeEl.textContent = '✅ Sent to +' + phone + '!';
                alert(data.message);
            } else {
                badgeEl.textContent = '⚠️ ' + (data.message || 'Send failed');
                alert(data.message || 'Could not send message.');
            }
        } catch (err) {
            badgeEl.textContent = '⚠️ Network error';
            alert('Error sending WhatsApp message: ' + err.message);
        }
    }
</script>
@endsection
