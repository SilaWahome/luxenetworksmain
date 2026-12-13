@extends('layouts.admin')

@section('title', 'Manage Mailing List')

@section('content')
<div class="flex items-center md:justify-between flex-wrap gap-2 mb-6">
    <h4 class="text-default-900 text-lg font-semibold">Mailing List</h4>

    <div class="md:flex hidden items-center gap-3 text-sm font-semibold">
        <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-default-700">Luxenet</a>
        <i class="ti ti-chevron-right text-lg flex-shrink-0 text-default-500 rtl:rotate-180"></i>
        <a href="#" class="text-sm font-medium text-default-700" aria-current="page">Subscribers</a>
    </div>
</div>

@if($errors->any())
    <div class="bg-red-100 text-red-700 p-3 mb-4 rounded text-xs font-bold">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if(session('success'))
    <div class="bg-green-100 text-green-700 p-3 mb-4 rounded text-xs font-bold">
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="bg-red-100 text-red-700 p-3 mb-4 rounded text-xs font-bold">
        {{ session('error') }}
    </div>
@endif

<!-- Email Clients: New Services & Shop Offers (Resend) -->
<div id="client-offers" class="card mb-6 border border-primary/20 shadow-sm">
    <div class="card-header border-b border-default-200 flex flex-wrap justify-between items-center gap-2 bg-primary/5 p-4">
        <div class="flex items-center gap-2">
            <i class="ti ti-sparkles text-primary text-xl"></i>
            <div>
                <h4 class="card-title text-default-900 font-bold text-base">Email Clients: Services &amp; Shop Offers (Resend)</h4>
                <p class="text-[11px] text-default-500">Send new services, promotions, and featured e-commerce shop products to invoice clients and subscribers via Resend.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-800 border border-emerald-300">
                <i class="ti ti-file-invoice"></i>
                Invoice Clients: <strong>{{ $invoiceClientCount ?? 0 }}</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800 border border-blue-300">
                <i class="ti ti-users"></i>
                Subscribers: <strong>{{ $totalSubscribers ?? $subscribers->count() }}</strong>
            </span>
        </div>
    </div>
    <div class="card-body p-4">
        <form action="{{ route('admin.subscribers.sendOffer') }}" method="POST" onsubmit="return confirm('Send this offer email to the selected audience via Resend?');">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-default-700 mb-1">Audience <span class="text-red-500">*</span></label>
                    <select name="audience" required class="form-input w-full border border-gray-300 rounded p-2 text-sm bg-white">
                        <option value="all">All Collected Emails (Invoice Clients + Subscribers)</option>
                        <option value="invoice_clients">Invoice Clients Only ({{ $invoiceClientCount ?? 0 }} emails)</option>
                        <option value="subscribers">Mailing List Subscribers Only ({{ $totalSubscribers ?? $subscribers->count() }} emails)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-default-700 mb-1">Email Subject <span class="text-red-500">*</span></label>
                    <input type="text" name="subject" required placeholder="New Services &amp; Offers from LuxeNetworks" class="form-input w-full border border-gray-300 rounded p-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-default-700 mb-1">Max Recipients (Batch Limit)</label>
                    <input type="number" name="batch_limit" value="100" min="1" max="500" class="form-input w-full border border-gray-300 rounded p-2 text-sm">
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-medium text-default-700 mb-1">Message / Offer Details <span class="text-red-500">*</span></label>
                <textarea name="message" rows="4" required placeholder="Hi! Check out our latest managed ICT services and special deals in the LuxeNetworks Shop..." class="form-input w-full border border-gray-300 rounded p-2 text-sm"></textarea>
            </div>

            @if(isset($products) && $products->isNotEmpty())
                <div class="mb-4">
                    <label class="block text-sm font-medium text-default-700 mb-2">Attach E-Commerce Shop Offers (Optional)</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-48 overflow-y-auto border border-default-200 rounded p-3 bg-default-50">
                        @foreach($products as $product)
                            <label class="flex items-start gap-2 text-xs text-default-700 cursor-pointer p-1.5 rounded hover:bg-white">
                                <input type="checkbox" name="product_ids[]" value="{{ $product->id }}" class="mt-0.5 rounded border-gray-300 text-primary">
                                <span>
                                    <strong class="block text-default-900">{{ $product->name }}</strong>
                                    <span class="text-[11px] text-default-500">KES {{ number_format((float) $product->selling_price) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-default-100">
                <p class="text-xs text-default-500 flex items-center gap-1">
                    <i class="ti ti-brand-resend text-primary text-sm"></i>
                    <span>
                        @if(config('services.resend.key'))
                            Resend API key detected — emails will send via <strong>Resend</strong>.
                        @else
                            <strong>RESEND_API_KEY</strong> is not set in <code>.env</code> yet — currently using <code>{{ config('mail.default') }}</code>.
                        @endif
                    </span>
                </p>
                <button type="submit" class="btn bg-primary text-white py-2 px-5 rounded-md font-bold text-xs uppercase flex items-center gap-1.5 hover:opacity-90 transition">
                    <i class="ti ti-send"></i> Send Client Offer Email
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Broadcast to Mailing List -->
<div class="card mb-6 border border-primary/20 shadow-sm">
    <div class="card-header border-b border-default-200 flex flex-wrap justify-between items-center gap-2 bg-primary/5 p-4">
        <div class="flex items-center gap-2">
            <i class="ti ti-mail-forward text-primary text-xl"></i>
            <div>
                <h4 class="card-title text-default-900 font-bold text-base">Broadcast Blog to Mailing List</h4>
                <p class="text-[11px] text-default-500">Send blog post announcements to your subscribers in daily batches to comply with quota limits.</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-300">
                <i class="ti ti-clock-hour-4"></i>
                Daily Quota: <strong>100 emails/day</strong>
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-blue-100 text-blue-800 border border-blue-300">
                <i class="ti ti-users"></i>
                Total: <strong>{{ $totalSubscribers ?? $subscribers->count() }}</strong> subscribers
            </span>
        </div>
    </div>
    <div class="card-body p-4">
        @if(!isset($blogs) || $blogs->isEmpty())
            <div class="text-sm text-amber-700 bg-amber-50 p-3 rounded flex items-center justify-between">
                <span>No published blogs available to broadcast.</span>
                <a href="{{ route('admin.blogs.create') }}" class="btn bg-primary text-white py-1 px-3 rounded text-xs font-bold uppercase">Write New Blog</a>
            </div>
        @elseif(($totalSubscribers ?? $subscribers->count()) == 0)
            <div class="text-sm text-gray-500 bg-gray-50 p-3 rounded">
                No subscribers yet. Add subscribers below before broadcasting.
            </div>
        @else
            <form action="{{ route('admin.subscribers.broadcast') }}" method="POST" id="broadcastForm" onsubmit="return confirmBroadcast();">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <!-- Blog Selection -->
                    <div>
                        <label class="block text-sm font-medium text-default-700 mb-1">Select Blog Post <span class="text-red-500">*</span></label>
                        <select name="blog_id" required class="form-input w-full border border-gray-300 rounded p-2 text-sm bg-white">
                            <option value="">-- Choose a Blog to Share --</option>
                            @foreach($blogs as $b)
                                <option value="{{ $b->id }}">{{ $b->title }} ({{ $b->created_at->format('M d, Y') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Batch Selection -->
                    <div>
                        <label class="block text-sm font-medium text-default-700 mb-1">Select Daily Batch (100 Quota) <span class="text-red-500">*</span></label>
                        <select name="batch" id="batchSelect" class="form-input w-full border border-gray-300 rounded p-2 text-sm bg-white" onchange="toggleCustomRange(this.value)">
                            @php
                                $total = $totalSubscribers ?? $subscribers->count();
                                $batchSize = 100;
                                $numBatches = max(1, (int) ceil($total / $batchSize));
                            @endphp
                            @for($i = 0; $i < $numBatches; $i++)
                                @php
                                    $start = ($i * $batchSize) + 1;
                                    $end = min(($i + 1) * $batchSize, $total);
                                    $count = max(0, $end - $start + 1);
                                @endphp
                                <option value="{{ $i * $batchSize }}">
                                    Batch {{ $i + 1 }}: Subscribers #{{ $start }} to #{{ $end }} ({{ $count }} users)
                                    @if($i == 0) — Day 1 (Recommended) @else — Day {{ $i + 1 }} @endif
                                </option>
                            @endfor
                            <option value="custom">Custom Range (Specify custom start & count)...</option>
                            <option value="all">All Subscribers ({{ $total }} users) — Warning: Exceeds 100 limit if > 100</option>
                        </select>
                    </div>
                </div>

                <!-- Custom Range inputs (hidden by default) -->
                <div id="customRangeFields" class="hidden bg-gray-50 border border-gray-200 rounded p-3 mb-4">
                    <p class="text-xs font-semibold text-gray-700 mb-2">Custom Range Settings:</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Start at Subscriber #</label>
                            <input type="number" name="custom_start" id="custom_start" value="1" min="1" max="{{ $total }}" class="form-input w-full border border-gray-300 rounded p-1.5 text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-600 mb-1">Number of Subscribers to Send (Max 100 recommended)</label>
                            <input type="number" name="custom_limit" id="custom_limit" value="100" min="1" max="500" class="form-input w-full border border-gray-300 rounded p-1.5 text-xs">
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-default-100">
                    <p class="text-xs text-default-500 flex items-center gap-1">
                        <i class="ti ti-info-circle text-primary text-sm"></i>
                        <span>Send <strong>Batch 1</strong> on Day 1, <strong>Batch 2</strong> on Day 2, etc. to respect your 100/day limit.</span>
                    </p>
                    <button type="submit" class="btn bg-primary text-white py-2 px-5 rounded-md font-bold text-xs uppercase flex items-center gap-1.5 hover:opacity-90 transition">
                        <i class="ti ti-send"></i> Send to Selected Batch
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    <!-- Add Single Subscriber -->
    <div class="card">
        <div class="card-header border-b border-default-200">
            <h4 class="card-title">Add Subscriber Manually</h4>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('admin.subscribers.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="block text-sm font-medium text-default-700 mb-1">Email Address <span class="text-red-500">*</span></label>
                    <input type="email" name="email" class="form-input w-full border border-gray-300 rounded p-2 text-sm" required placeholder="john@example.com">
                </div>
                <div class="mb-3">
                    <label class="block text-sm font-medium text-default-700 mb-1">Name (Optional)</label>
                    <input type="text" name="name" class="form-input w-full border border-gray-300 rounded p-2 text-sm" placeholder="John Doe">
                </div>
                <button type="submit" class="btn bg-primary text-white py-2 px-4 rounded-md font-bold text-xs uppercase w-full">Add Subscriber</button>
            </form>
        </div>
    </div>

    <!-- Import CSV -->
    <div class="card">
        <div class="card-header border-b border-default-200">
            <h4 class="card-title">Import Subscribers (CSV/TXT)</h4>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('admin.subscribers.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <p class="text-xs text-gray-500 mb-3">Upload a CSV file containing emails. The system expects the first column to be the email address, and optionally the second column to be the name.</p>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-default-700 mb-1">Select File <span class="text-red-500">*</span></label>
                    <input type="file" name="file" accept=".csv, .txt" class="form-input w-full border border-gray-300 rounded p-2 text-sm" required>
                </div>
                <button type="submit" class="btn bg-green-600 text-white py-2 px-4 rounded-md font-bold text-xs uppercase w-full">Import from File</button>
            </form>
        </div>
    </div>
</div>

<div class="card mb-6">
    <div class="card-header border-b border-default-200 flex justify-between items-center">
        <h4 class="card-title">All Subscribers ({{ $subscribers->count() }})</h4>
    </div>
    <div class="card-body p-0">
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse text-xs">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left w-14">#</th>
                        <th class="px-4 py-3 text-left">Email</th>
                        <th class="px-4 py-3 text-left">Name</th>
                        <th class="px-4 py-3 text-left">Added On</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($subscribers as $sub)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-3 font-mono font-semibold text-default-500">#{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 font-semibold">{{ $sub->email }}</td>
                        <td class="px-4 py-3">{{ $sub->name ?: 'N/A' }}</td>
                        <td class="px-4 py-3">{{ $sub->created_at->format('M d, Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <form action="{{ route('admin.subscribers.destroy', $sub) }}" method="POST" onsubmit="return confirm('Remove this subscriber?');">
                                @csrf @method('DELETE')
                                <button class="text-red-500 hover:text-red-700 transition-all"><i class="ti ti-trash size-5"></i> Remove</button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-default-500">No subscribers found. Add or import above.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    function toggleCustomRange(val) {
        const fields = document.getElementById('customRangeFields');
        if (!fields) return;
        if (val === 'custom') {
            fields.classList.remove('hidden');
        } else {
            fields.classList.add('hidden');
        }
    }

    function confirmBroadcast() {
        const select = document.getElementById('batchSelect');
        if (!select) return true;
        const selectedText = select.options[select.selectedIndex].text;
        return confirm("Are you sure you want to queue emails for:\n" + selectedText.trim() + "?");
    }
</script>
@endsection
