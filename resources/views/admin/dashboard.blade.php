@extends('layouts.admin')

@section('title', 'System Intelligence')

@section('content')
    <!-- Page Title Start -->
    <div class="flex items-center md:justify-between flex-wrap gap-2 mb-6">
        <h4 class="text-default-900 text-lg font-semibold">Dashboard Overview</h4>

        <div class="flex items-center gap-3 text-sm font-semibold">
            <a href="{{ route('admin.whatsapp.connect') }}" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 inline-flex items-center gap-1.5 shadow-sm">
                <i class="ti ti-qrcode text-sm"></i> WhatsApp QR Sync
            </a>
            <div class="md:flex hidden items-center gap-3">
                <a href="#" class="text-sm font-medium text-default-700">Luxenet</a>
                <i class="ti ti-chevron-right text-lg flex-shrink-0 text-default-500 rtl:rotate-180"></i>
                <a href="#" class="text-sm font-medium text-default-700" aria-current="page">Intelligence</a>
            </div>
        </div>
    </div>
    <!-- Page Title End -->

    <div class="grid xl:grid-cols-4 md:grid-cols-2 gap-6 mb-6">
        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Amount Owed (KSH)</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ number_format($invoiceStats['ksh_owed']) }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-red-100 text-red-600">
                        <i class="ti ti-cash text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Amount Owed (UGX)</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ number_format($invoiceStats['ugx_owed']) }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-red-100 text-red-600">
                        <i class="ti ti-coins text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Total Income (KSH)</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ number_format($invoiceStats['ksh_income']) }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-green-100 text-green-600">
                        <i class="ti ti-receipt-2 text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Total Income (UGX)</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ number_format($invoiceStats['ugx_income']) }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-green-100 text-green-600">
                        <i class="ti ti-wallet text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid xl:grid-cols-4 md:grid-cols-2 gap-6 mb-6">
        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Total Users</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ $users->count() }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-primary/10 text-primary">
                        <i class="ti ti-users text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Capacity Requests</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ $capacityRequests->count() }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-secondary/10 text-secondary">
                        <i class="ti ti-file-invoice text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Active Nodes</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ $users->whereNotNull('password')->count() }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-success/10 text-success">
                        <i class="ti ti-shield-check text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">New Leads</p>
                        <h4 class="font-semibold text-2xl text-default-700">{{ $users->whereNull('password')->count() }}</h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-warning/10 text-warning">
                        <i class="ti ti-user-plus text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="card group overflow-hidden transition-all duration-500 hover:shadow-lg hover:-translate-y-0.5">
            <div class="card-body">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-xs tracking-wide font-semibold uppercase text-default-700 mb-3">Top Reader</p>
                        <h4 class="font-semibold text-lg text-default-700 line-clamp-1">
                            @if($topReader && $topReader->blogs_read > 0)
                                {{ $topReader->name ?? $topReader->first_name }} ({{ $topReader->blogs_read }})
                            @else
                                None Yet
                            @endif
                        </h4>
                    </div>
                    <div class="rounded-full flex justify-center items-center size-14 bg-purple-100 text-purple-600">
                        <i class="ti ti-star text-2xl transition-all"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Read Blogs Chart -->
    <div class="card mb-6">
        <div class="card-body">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h4 class="text-default-900 text-base font-bold">📊 Most Read Blogs</h4>
                    <p class="text-xs text-default-500 mt-1">Top 10 blog posts by read count</p>
                </div>
                <a href="{{ route('admin.top_blogs.export') }}"
                   class="btn bg-primary text-white py-2 px-4 rounded-md font-bold text-xs uppercase flex items-center gap-2">
                    <i class="ti ti-download"></i> Export CSV
                </a>
            </div>

            @if($topBlogs->count() > 0)
                <canvas id="topBlogsChart" height="120"></canvas>
                <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const ctx = document.getElementById('topBlogsChart').getContext('2d');
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: @json($topBlogs->pluck('title')),
                                datasets: [{
                                    label: 'Read Count',
                                    data: @json($topBlogs->pluck('read_count')),
                                    backgroundColor: [
                                        'rgba(99,102,241,0.7)',
                                        'rgba(16,185,129,0.7)',
                                        'rgba(245,158,11,0.7)',
                                        'rgba(239,68,68,0.7)',
                                        'rgba(59,130,246,0.7)',
                                        'rgba(168,85,247,0.7)',
                                        'rgba(236,72,153,0.7)',
                                        'rgba(20,184,166,0.7)',
                                        'rgba(249,115,22,0.7)',
                                        'rgba(132,204,22,0.7)'
                                    ],
                                    borderRadius: 6,
                                    borderWidth: 0
                                }]
                            },
                            options: {
                                indexAxis: 'y',
                                responsive: true,
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        callbacks: {
                                            label: ctx => ` ${ctx.parsed.x} reads`
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        beginAtZero: true,
                                        ticks: { precision: 0 },
                                        grid: { color: 'rgba(0,0,0,0.05)' }
                                    },
                                    y: {
                                        grid: { display: false },
                                        ticks: {
                                            font: { size: 12 },
                                            callback: function(val, idx) {
                                                const label = this.getLabelForValue(val);
                                                return label.length > 35 ? label.substring(0, 35) + '…' : label;
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    });
                </script>
            @else
                <div class="text-center py-10 text-default-400">
                    <i class="ti ti-chart-bar text-5xl mb-3 block"></i>
                    <p class="text-sm">No blog reads yet. Share your blogs to start tracking!</p>
                </div>
            @endif
        </div>
    </div>
    <!-- End Top Read Blogs Chart -->

    <!-- Network Registrations Table -->
    <div class="card mb-6" id="users">
        <div class="card-header flex justify-between items-center">
            <h4 class="card-title">Network Registrations</h4>
            <div class="flex items-center gap-2">
                <input type="text" placeholder="Search identities..." class="form-input text-xs py-1 px-3 rounded-md bg-default-100 border-transparent w-48">
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse text-xs">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">First Name</th>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">Last Name</th>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">Company</th>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">Email Address</th>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">Phone Number</th>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-left font-semibold text-default-700 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($users as $user)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 rounded bg-primary/10 text-primary font-bold font-mono">{{ $user->custom_id }}</span>
                        </td>
                        <td class="px-4 py-4 font-semibold text-default-800">
                            {{ $user->first_name }}
                        </td>
                        <td class="px-4 py-4 font-semibold text-default-800">
                            {{ $user->second_name }}
                        </td>
                        <td class="px-4 py-4 text-default-600">
                            {{ $user->company_name ?? 'Individual' }}
                        </td>
                        <td class="px-4 py-4 text-default-700 font-mono">
                            {{ $user->email }}
                        </td>
                        <td class="px-4 py-4 text-default-600">
                            {{ $user->phone_number }}
                        </td>
                        <td class="px-4 py-4">
                            @if($user->password)
                                <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    <span class="size-1.5 rounded-full bg-green-500"></span>
                                    Active Operator
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 py-1 px-2.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                    <span class="size-1.5 rounded-full bg-yellow-500"></span>
                                    Lead
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <div class="flex items-center gap-2">
                                <button class="p-1.5 rounded bg-default-100 text-default-600 hover:bg-primary/10 hover:text-primary transition-all" title="Edit">
                                    <i class="ti ti-pencil size-4"></i>
                                </button>
                                <button class="p-1.5 rounded bg-default-100 text-default-600 hover:bg-primary/10 hover:text-primary transition-all" title="View Details">
                                    <i class="ti ti-eye size-4"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-default-500">No registered users found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Capacity Requests -->
    <div class="card" id="capacity">
        <div class="card-header">
            <h4 class="card-title text-red-500">High Capacity Requests</h4>
        </div>
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Token</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Requestor</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Specification</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Survey Fee</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($capacityRequests as $request)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-4 text-xs font-bold text-red-400 font-mono">REQ-{{ str_pad($request->id, 3, '0', STR_PAD_LEFT) }}</td>
                        <td class="px-4 py-4">
                            <div class="font-semibold text-default-800">{{ $request->name }}</div>
                            <div class="text-xs text-default-500">{{ $request->email }}</div>
                        </td>
                        <td class="px-4 py-4">
                            <span class="px-2 py-1 rounded bg-default-100 text-default-600 text-xs font-medium border border-default-200">
                                {{ $request->capacity }}
                            </span>
                        </td>
                        <td class="px-4 py-4">
                            <span class="text-sm font-bold text-green-600">{{ $request->survey_fee }}</span>
                        </td>
                        <td class="px-4 py-4">
                            <button class="p-1.5 rounded bg-red-50 text-red-500 hover:bg-red-500 hover:text-white transition-all">
                                <i class="ti ti-trash size-4"></i>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-default-500">No active capacity requests.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- VPS Server Provisioning Orders -->
    <div class="card mb-6 mt-6" id="vps-orders">

        <div class="card-header flex items-center justify-between">
            <h4 class="card-title text-primary flex items-center gap-2">
                <i class="ti ti-server text-xl"></i> VPS & Cloud Provisioning Orders
            </h4>
            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary">
                {{ isset($vpsOrders) ? $vpsOrders->count() : 0 }} Total Orders
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Order Ref / Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Customer Email</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Hostname & OS</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Server Specifications</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Location</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Price & Currency</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Payment Gateway</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($vpsOrders ?? [] as $vpsOrder)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-4 text-xs font-mono">
                            <span class="font-bold text-primary">{{ $vpsOrder->paystack_reference }}</span>
                            <div class="text-default-400 text-xs mt-1">{{ $vpsOrder->created_at->format('M d, Y H:i') }}</div>
                        </td>
                        <td class="px-4 py-4 font-semibold text-default-800 text-sm">
                            {{ $vpsOrder->email }}
                        </td>
                        <td class="px-4 py-4">
                            <div class="font-bold text-default-800 text-xs">{{ $vpsOrder->hostname }}</div>
                            <span class="px-2 py-0.5 rounded bg-default-100 text-default-600 text-xs font-medium">
                                {{ $vpsOrder->os }}
                            </span>
                        </td>
                        <td class="px-4 py-4 text-xs">
                            <div class="font-semibold text-default-700">{{ $vpsOrder->plan_name }}</div>
                            <div class="text-default-500 font-mono mt-0.5">
                                {{ $vpsOrder->vcpus }} Cores | {{ $vpsOrder->ram_gb }}GB RAM | {{ $vpsOrder->storage_gb }}GB NVMe
                            </div>
                        </td>
                        <td class="px-4 py-4 text-xs font-medium text-default-700">
                            {{ $vpsOrder->location }}
                        </td>
                        <td class="px-4 py-4 text-sm font-bold text-green-600">
                            ${{ number_format($vpsOrder->total_price, 2) }}
                            @if($vpsOrder->currency === 'UGX')
                                <div class="text-xs font-normal text-amber-500 font-mono">≈ UGX {{ number_format($vpsOrder->total_price * 4000, 0) }}</div>
                            @elseif($vpsOrder->currency === 'KES' || str_contains($vpsOrder->notes ?? '', 'Paystack'))
                                <div class="text-xs font-normal text-default-400 font-mono">≈ KES {{ number_format($vpsOrder->total_price * 130, 0) }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            @if($vpsOrder->currency === 'UGX' || str_contains($vpsOrder->notes ?? '', 'IOtech'))
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-500 inline-flex items-center gap-1 border border-amber-500/20">
                                    🇺🇬 IOtech (UGX)
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-500 inline-flex items-center gap-1 border border-blue-500/20">
                                    🇰🇪 Paystack (KES)
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            @if($vpsOrder->status === 'paid')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 inline-flex items-center gap-1">
                                    <i class="ti ti-check text-xs"></i> Paid
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-700 inline-flex items-center gap-1">
                                    <i class="ti ti-clock text-xs"></i> {{ ucfirst($vpsOrder->status) }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-default-500">No VPS provisioning orders received yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- WhatsApp Direct Payments & Collections -->
    <div class="card mb-6 mt-6" id="whatsapp-payments">
        <div class="card-header flex items-center justify-between">
            <h4 class="card-title text-emerald-600 flex items-center gap-2 font-bold">
                <i class="ti ti-brand-whatsapp text-2xl text-emerald-600"></i> WhatsApp Payments & Collections
            </h4>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-500/10 text-emerald-600 border border-emerald-500/20">
                    {{ isset($whatsappPayments) ? $whatsappPayments->count() : 0 }} Transactions
                </span>
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">
                    KES {{ number_format(isset($whatsappPayments) ? $whatsappPayments->where('currency', 'KES')->where('status', 'paid')->sum('amount') : 0) }} / 
                    UGX {{ number_format(isset($whatsappPayments) ? $whatsappPayments->where('currency', 'UGX')->where('status', 'paid')->sum('amount') : 0) }} Received
                </span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Ref / Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Customer</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Purpose</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Gateway</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($whatsappPayments ?? [] as $pay)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-4 text-xs font-mono">
                            <span class="font-bold text-primary">{{ $pay->reference }}</span>
                            @if(!empty($pay->metadata['mpesa_receipt']))
                                <div class="mt-1">
                                    <span class="px-2 py-0.5 rounded bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 font-bold text-[11px]">
                                        🧾 {{ $pay->gateway === 'iotech' ? 'MoMo' : 'M-Pesa' }}: {{ $pay->metadata['mpesa_receipt'] }}
                                    </span>
                                </div>
                            @endif
                            <div class="text-default-400 text-xs mt-1">{{ $pay->created_at->format('M d, Y H:i') }}</div>
                        </td>
                        <td class="px-4 py-4">
                            <div class="font-semibold text-default-800 text-sm">{{ $pay->customer_name ?: 'WhatsApp Client' }}</div>
                            <div class="text-default-500 font-mono text-xs">+{{ $pay->phone }}</div>
                        </td>
                        <td class="px-4 py-4 text-xs font-medium text-default-700">
                            {{ $pay->purpose }}
                        </td>
                        <td class="px-4 py-4 text-sm font-bold {{ $pay->status === 'paid' ? 'text-emerald-600' : 'text-default-800' }}">
                            {{ $pay->currency }} {{ number_format($pay->amount, $pay->currency === 'UGX' ? 0 : 2) }}
                        </td>
                        <td class="px-4 py-4">
                            @if($pay->gateway === 'iotech')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-500/10 text-amber-600 inline-flex items-center gap-1 border border-amber-500/20">
                                    🇺🇬 ioTec MoMo
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-blue-500/10 text-blue-600 inline-flex items-center gap-1 border border-blue-500/20">
                                    🇰🇪 Paystack M-Pesa
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            @if($pay->status === 'paid')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 inline-flex items-center gap-1">
                                    <i class="ti ti-check text-xs"></i> Paid
                                </span>
                            @elseif($pay->status === 'failed')
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700 inline-flex items-center gap-1">
                                    <i class="ti ti-x text-xs"></i> Failed
                                </span>
                            @else
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-700 inline-flex items-center gap-1">
                                        <i class="ti ti-clock text-xs"></i> Pending
                                    </span>
                                    <form action="{{ route('admin.whatsapp.payments.confirm', $pay->id) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 transition-all inline-flex items-center gap-1">
                                            <i class="ti ti-check text-xs"></i> Mark Paid
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-default-500">No WhatsApp payments recorded yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- WhatsApp Client Requests, Leads & Inquiries -->
    <div class="card mb-6 mt-6" id="whatsapp-inquiries">
        <div class="card-header flex items-center justify-between">
            <h4 class="card-title text-green-600 flex items-center gap-2 font-bold">
                <i class="ti ti-messages text-2xl text-green-600"></i> WhatsApp Client Requests & Messages
            </h4>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-500/10 text-green-600 border border-green-500/20">
                    {{ isset($whatsappInquiries) ? $whatsappInquiries->count() : 0 }} Recent Messages
                </span>
                <a href="{{ route('admin.inquiries.index') }}" class="px-3 py-1 rounded-lg text-xs font-bold bg-green-600 text-white hover:bg-green-700 transition-all inline-flex items-center gap-1">
                    <i class="ti ti-external-link"></i> View All WhatsApp Leads
                </a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Client / Phone</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Region</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Category</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Message</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase tracking-wider">Date</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold text-default-700 uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($whatsappInquiries ?? [] as $inq)
                    <tr class="hover:bg-default-50 transition-all">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-default-800 text-sm">{{ $inq->name ?: 'WhatsApp Client' }}</div>
                            <a href="https://wa.me/{{ $inq->phone }}" target="_blank" class="text-green-600 hover:underline font-mono text-xs flex items-center gap-1">
                                <i class="ti ti-brand-whatsapp"></i> +{{ $inq->phone }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            @if($inq->country === 'UG')
                                <span class="px-2 py-0.5 rounded font-bold bg-amber-100 text-amber-800">🇺🇬 Uganda</span>
                            @elseif($inq->country === 'KE')
                                <span class="px-2 py-0.5 rounded font-bold bg-blue-100 text-blue-800">🇰🇪 Kenya</span>
                            @else
                                <span class="px-2 py-0.5 rounded font-bold bg-gray-100 text-gray-700">🌍 Global</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <span class="px-2 py-1 rounded font-bold bg-default-100 text-default-800">
                                {{ ucfirst($inq->category) }}{{ $inq->service ? ' (' . $inq->service . ')' : '' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-xs text-default-800 max-w-md">
                            {{ \Illuminate\Support\Str::limit($inq->message, 120) }}
                        </td>
                        <td class="px-4 py-3 text-xs text-default-500 whitespace-nowrap">
                            {{ $inq->created_at ? $inq->created_at->format('M d, Y H:i') : '' }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="https://wa.me/{{ $inq->phone }}" target="_blank" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-green-600 text-white hover:bg-green-700 inline-flex items-center gap-1">
                                <i class="ti ti-brand-whatsapp"></i> Reply
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-default-500">No WhatsApp messages recorded yet.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
