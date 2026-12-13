@extends('layouts.admin')

@section('title', 'Domain Orders')

@section('content')
    <div class="flex items-center md:justify-between flex-wrap gap-2 mb-6">
        <h4 class="text-default-900 text-lg font-semibold">Domain Registration Orders</h4>

        <div class="md:flex hidden items-center gap-3 text-sm font-semibold">
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-default-700">Luxenet</a>
            <i class="ti ti-chevron-right text-lg flex-shrink-0 text-default-500 rtl:rotate-180"></i>
            <a href="#" class="text-sm font-medium text-default-700" aria-current="page">Domain Orders</a>
        </div>
    </div>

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

    <div class="card">
        <div class="card-header flex justify-between items-center">
            <h4 class="card-title">Client Domain Requests</h4>
            <span class="text-xs text-default-500">Total: {{ $orders->count() }}</span>
        </div>
        <div class="overflow-x-auto">
            <table class="table-auto w-full border-collapse">
                <thead class="bg-default-100 border-b border-default-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase">Ref / Domain</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase">Client</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase">Price</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold text-default-700 uppercase">Status &amp; Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-default-200">
                    @forelse($orders as $order)
                        <tr>
                            <td class="px-4 py-4 align-top">
                                <span class="px-2 py-0.5 rounded bg-primary/10 text-primary text-xs font-mono font-bold">{{ $order->reference }}</span>
                                <div class="font-bold text-default-900 text-sm mt-1">{{ $order->domain_name }}</div>
                                <div class="text-[11px] text-default-500">{{ $order->created_at->format('M d, Y H:i') }}</div>
                                @if($order->cloudflare_zone_id)
                                    <div class="mt-1.5 inline-block px-2 py-0.5 rounded bg-orange-100 text-orange-700 text-[10px] font-bold">
                                        CF Zone: {{ $order->cloudflare_status ?? 'active' }}
                                    </div>
                                @endif
                                <form action="{{ route('admin.domains.cloudflare', $order) }}" method="POST" class="mt-2">
                                    @csrf
                                    <button type="submit" class="px-2 py-1 rounded border border-orange-400 text-orange-600 hover:bg-orange-50 text-[11px] font-semibold">
                                        {{ $order->cloudflare_zone_id ? 'Sync Cloudflare DNS' : 'Provision Cloudflare Zone' }}
                                    </button>
                                </form>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <div class="font-semibold text-sm text-default-800">{{ $order->client->name ?? 'N/A' }}</div>
                                <div class="text-xs text-default-500">{{ $order->client->email ?? '' }}</div>
                                <div class="text-xs text-primary">{{ $order->client->phone ?? '' }}</div>
                            </td>
                            <td class="px-4 py-4 align-top whitespace-nowrap">
                                <div class="font-bold text-sm text-default-800">${{ number_format((float) $order->total_price_usd, 2) }}</div>
                                <div class="text-[11px] text-default-500">Base ${{ number_format((float) $order->base_price_usd, 2) }} + ${{ number_format((float) $order->markup_usd, 2) }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $order->payment_status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">
                                    {{ $order->payment_status }}
                                </span>
                            </td>
                            <td class="px-4 py-4 align-top">
                                <form action="{{ route('admin.domains.update', $order) }}" method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="form-input text-xs rounded border border-gray-300 p-1.5">
                                        <option value="pending_approval" @selected($order->status === 'pending_approval')>Pending Approval</option>
                                        <option value="approved" @selected($order->status === 'approved')>Approved (Payment Confirmed)</option>
                                        <option value="active" @selected($order->status === 'active')>Active</option>
                                        <option value="rejected" @selected($order->status === 'rejected')>Rejected</option>
                                    </select>
                                    <input type="date" name="expires_at" value="{{ $order->expires_at ? $order->expires_at->format('Y-m-d') : '' }}" class="form-input text-xs rounded border border-gray-300 p-1.5" title="Expiry Date">
                                    <input type="text" name="nameservers" value="{{ $order->nameservers }}" placeholder="Nameservers (e.g. ns1.host.com, ns2.host.com)" class="form-input text-xs rounded border border-gray-300 p-1.5 md:col-span-2">
                                    <textarea name="server_details" rows="2" placeholder="Server Details (IP, cPanel/hosting URL, SSH/DNS info)" class="form-input text-xs rounded border border-gray-300 p-1.5 md:col-span-2">{{ $order->server_details }}</textarea>
                                    <input type="text" name="registrar_notes" value="{{ $order->registrar_notes }}" placeholder="Domain / DNS notes visible in client semi-account" class="form-input text-xs rounded border border-gray-300 p-1.5 md:col-span-2">
                                    <div class="md:col-span-2">
                                        <button type="submit" class="btn bg-primary text-white text-xs px-3 py-1.5 rounded font-semibold">
                                            Save &amp; Email + WhatsApp Client
                                        </button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-10 text-center text-default-500">No domain orders yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
