<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Dashboard | LuxeNetworks</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .portal-shell {
            display: grid;
            grid-template-columns: 250px 1fr;
            gap: 24px;
            padding: 28px 0 56px;
            align-items: start;
        }
        .portal-sidebar {
            background: var(--lx-surface);
            border: 1px solid var(--lx-border);
            border-radius: 16px;
            padding: 18px;
            position: sticky;
            top: 90px;
            box-shadow: var(--lx-shadow);
        }
        .side-user {
            padding-bottom: 14px;
            margin-bottom: 14px;
            border-bottom: 1px solid var(--lx-border);
        }
        .side-nav {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .side-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            color: var(--lx-muted);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 700;
            transition: all 0.2s;
        }
        .side-link:hover, .side-link.active {
            background: var(--lx-surface-alt);
            color: var(--lx-ink);
        }
        .side-link i { color: var(--lx-gold); width: 16px; text-align: center; }

        .panel-card {
            background: var(--lx-surface);
            border: 1px solid var(--lx-border);
            border-radius: 16px;
            padding: 22px;
            box-shadow: var(--lx-shadow);
            margin-bottom: 20px;
        }
        .stats-row {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-bottom: 22px;
        }
        .stat-box {
            background: var(--lx-surface);
            border: 1px solid var(--lx-border);
            border-radius: 14px;
            padding: 16px 18px;
        }
        .stat-label { font-size: 12px; color: var(--lx-muted); font-weight: 600; }
        .stat-val { font-size: 22px; font-weight: 800; color: var(--lx-ink); margin-top: 4px; }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin: 24px 0 14px;
        }
        .section-heading h2 { margin: 0; font-size: 18px; font-weight: 800; color: var(--lx-ink); }

        .tiers-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(235px, 1fr));
            gap: 16px;
            margin-bottom: 28px;
        }
        .tier-card {
            background: var(--lx-surface);
            border: 1px solid var(--lx-border);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .tier-card.featured {
            border: 2px solid var(--lx-gold);
            box-shadow: 0 10px 28px rgba(184, 150, 42, 0.12);
        }

        .field-sm {
            width: 100%;
            box-sizing: border-box;
            background: var(--lx-bg);
            border: 1px solid var(--lx-border);
            color: var(--lx-ink);
            padding: 9px 11px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
        }
        .badge-pending { background: #fef3c7; color: #b45309; }
        .badge-approved { background: #dbeafe; color: #1d4ed8; }
        .badge-active { background: #d1fae5; color: #047857; }
        .badge-rejected { background: #fee2e2; color: #b91c1c; }

        .ref {
            font-family: monospace;
            font-size: 12px;
            background: rgba(184, 150, 42, 0.14);
            color: var(--lx-gold);
            padding: 3px 8px;
            border-radius: 6px;
            margin-right: 8px;
            font-weight: 700;
        }
        .details-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 12px;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid var(--lx-border);
            font-size: 13px;
        }
        .lbl {
            display: block;
            font-size: 11px;
            color: var(--lx-muted);
            text-transform: uppercase;
            font-weight: 700;
            margin-bottom: 3px;
        }
        .sub-box {
            margin-top: 14px;
            padding: 14px;
            background: var(--lx-bg);
            border: 1px solid var(--lx-border);
            border-radius: 12px;
            font-size: 13px;
        }
        .alert-ok {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 13.5px;
            font-weight: 600;
        }
        .alert-err {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 18px;
            font-size: 13.5px;
            font-weight: 600;
        }

        @media (max-width: 900px) {
            .portal-shell { grid-template-columns: 1fr; }
            .portal-sidebar { position: static; }
            .stats-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="lx-body">
    @include('partials.frontend_header')

    <div class="lx-container">
        <div class="portal-shell">
            <!-- Left Hostinger-Style Sidebar -->
            <aside class="portal-sidebar">
                <div class="side-user">
                    <div style="font-size:15px;font-weight:800;color:var(--lx-ink);">{{ $client->name }}</div>
                    <div style="font-size:12px;color:var(--lx-muted);word-break:break-all;">{{ $client->email }}</div>
                    <div style="margin-top:8px;">
                        @if($client->email_verified_at)
                            <span class="badge badge-active"><i class="fas fa-check-circle"></i> Verified</span>
                        @else
                            <span class="badge badge-pending">OTP Pending</span>
                        @endif
                    </div>
                </div>

                <nav class="side-nav">
                    <a href="#overview" class="side-link active"><i class="fas fa-th-large"></i> Overview</a>
                    <a href="#vps-tiers" class="side-link"><i class="fas fa-server"></i> Hosting &amp; VPS Tiers</a>
                    <a href="#my-domains" class="side-link"><i class="fas fa-globe"></i> My Domains ({{ $client->orders->count() }})</a>
                    <a href="#my-vps" class="side-link"><i class="fas fa-hdd"></i> My Servers ({{ $vpsOrders->count() }})</a>
                    <a href="{{ url('/#domains') }}" class="side-link"><i class="fas fa-search"></i> Register New Domain</a>
                </nav>

                <form action="{{ route('domain.portal.logout') }}" method="POST" style="margin-top:18px;padding-top:14px;border-top:1px solid var(--lx-border);">
                    @csrf
                    <button type="submit" class="lx-btn lx-btn-outline" style="width:100%;">
                        <i class="fas fa-sign-out-alt"></i> Sign Out
                    </button>
                </form>
            </aside>

            <!-- Main Content -->
            <main id="overview">
                @if(session('success'))
                    <div class="alert-ok">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                    <div class="alert-err">{{ session('error') }}</div>
                @endif

                @if(!$client->email_verified_at)
                    <div class="panel-card" style="border-color:#f59e0b;background:#fffbeb;color:#78350f;">
                        <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;">
                            <div>
                                <div style="font-weight:800;font-size:15px;">Verify Your Email Address</div>
                                <div style="font-size:13px;">Enter the 6-digit OTP sent to <strong>{{ $client->email }}</strong> (and your WhatsApp if connected).</div>
                            </div>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                <form action="{{ route('domain.portal.verifyOtp') }}" method="POST" style="display:flex;gap:8px;align-items:center;">
                                    @csrf
                                    <input type="text" name="otp" maxlength="6" required placeholder="6-digit OTP" style="width:125px;padding:8px 10px;border-radius:8px;border:1px solid #d97706;background:#fff;color:#0f172a;font-weight:700;letter-spacing:0.15em;text-align:center;">
                                    <button type="submit" class="lx-btn lx-btn-primary">Verify</button>
                                </form>
                                <form action="{{ route('domain.portal.resendOtp') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="lx-btn lx-btn-outline">Resend OTP</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="stats-row">
                    <div class="stat-box">
                        <div class="stat-label">Registered Domains</div>
                        <div class="stat-val">{{ $client->orders->count() }}</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-label">Hosting &amp; VPS Servers</div>
                        <div class="stat-val">{{ $vpsOrders->count() }}</div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-label">Account Status</div>
                        <div class="stat-val" style="font-size:16px;color:{{ $client->email_verified_at ? '#059669' : '#d97706' }};">
                            {{ $client->email_verified_at ? 'Active & Verified' : 'Awaiting OTP' }}
                        </div>
                    </div>
                </div>

                <!-- HOSTING & VPS TIERS -->
                <div class="section-heading" id="vps-tiers">
                    <h2>Choose a Hosting &amp; VPS Tier</h2>
                    <span style="font-size:12.5px;color:var(--lx-muted);">Paystack (USD) or ioTec Mobile Money (UGX)</span>
                </div>
                <div class="tiers-grid">
                    @foreach($tiers as $key => $tier)
                        <div class="tier-card {{ $key === 'growth' ? 'featured' : '' }}">
                            <div>
                                <span class="badge {{ $key === 'growth' ? 'badge-approved' : 'badge-pending' }}" style="margin-bottom:10px;">{{ $tier['badge'] }}</span>
                                <h3 style="margin:0 0 6px;font-size:17px;font-weight:800;color:var(--lx-ink);">{{ $tier['name'] }}</h3>
                                <div style="font-size:24px;font-weight:800;color:var(--lx-gold);margin-bottom:12px;">
                                    ${{ number_format($tier['price_usd'], 2) }} <span style="font-size:13px;color:var(--lx-muted);font-weight:500;">/ mo</span>
                                </div>
                                <ul style="list-style:none;padding:0;margin:0 0 16px;font-size:13px;color:var(--lx-muted);line-height:1.9;">
                                    <li>&bull; <strong style="color:var(--lx-ink);">{{ $tier['vcpus'] }} vCPU</strong> AMD EPYC</li>
                                    <li>&bull; <strong style="color:var(--lx-ink);">{{ $tier['ram_gb'] }} GB</strong> DDR5 RAM</li>
                                    <li>&bull; <strong style="color:var(--lx-ink);">{{ $tier['storage_gb'] }} GB</strong> 100% NVMe Storage</li>
                                </ul>
                            </div>
                            <form action="{{ route('domain.portal.vpsTier') }}" method="POST">
                                @csrf
                                <input type="hidden" name="tier" value="{{ $key }}">
                                <input type="text" name="hostname" placeholder="Hostname (optional, e.g. app.yourdomain.com)" class="field-sm">
                                <select name="os" class="field-sm">
                                    <option value="Ubuntu 24.04 LTS">Ubuntu 24.04 LTS</option>
                                    <option value="Debian 12">Debian 12</option>
                                    <option value="AlmaLinux 9">AlmaLinux 9</option>
                                </select>
                                <select name="gateway" class="field-sm">
                                    <option value="paystack">Paystack (Card / Bank - USD)</option>
                                    <option value="iotech">ioTec Pay (Mobile Money - UGX)</option>
                                </select>
                                <button type="submit" class="lx-btn lx-btn-primary" style="width:100%;">Order {{ $tier['name'] }}</button>
                            </form>
                        </div>
                    @endforeach
                </div>

                <!-- MY DOMAINS -->
                <div class="section-heading" id="my-domains">
                    <h2>My Domains ({{ $client->orders->count() }})</h2>
                    <a href="{{ url('/#domains') }}" class="lx-btn lx-btn-outline">+ Register Domain</a>
                </div>
                @forelse($client->orders as $order)
                    <div class="panel-card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
                            <div>
                                <div style="margin-bottom:6px;">
                                    <span class="ref">{{ $order->reference }}</span>
                                    <span style="font-size:12px;color:var(--lx-muted);">Requested {{ $order->created_at->format('M d, Y H:i') }}</span>
                                </div>
                                <div style="font-size:19px;font-weight:800;color:var(--lx-ink);">{{ $order->domain_name }}</div>
                            </div>
                            <div style="text-align:right;">
                                @php
                                    $badgeClass = match($order->status) {
                                        'active', 'approved' => 'badge-active',
                                        'rejected' => 'badge-rejected',
                                        default => 'badge-pending',
                                    };
                                @endphp
                                <span class="badge {{ $badgeClass }}">{{ str_replace('_', ' ', $order->status) }}</span>
                                <span class="badge {{ $order->payment_status === 'paid' ? 'badge-active' : 'badge-pending' }}" style="margin-left:6px;">
                                    {{ $order->payment_status === 'paid' ? 'PAID' : 'UNPAID' }}
                                </span>
                                <div style="font-size:18px;font-weight:800;color:var(--lx-gold);margin-top:6px;">${{ number_format((float) $order->total_price_usd, 2) }} / yr</div>
                                @if($order->payment_status !== 'paid')
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end;margin-top:8px;">
                                        <a href="{{ route('domain.pay', $order) }}" class="lx-btn lx-btn-primary" style="padding:6px 12px;font-size:12px;">Paystack</a>
                                        <a href="{{ route('domain.pay', [$order, 'gateway' => 'iotech']) }}" class="lx-btn lx-btn-outline" style="padding:6px 12px;font-size:12px;">ioTec (MoMo)</a>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="details-grid">
                            <div>
                                <span class="lbl">Nameservers</span>
                                <strong>{{ $order->nameservers ?: 'Pending setup' }}</strong>
                            </div>
                            <div>
                                <span class="lbl">Approved At</span>
                                <strong>{{ $order->approved_at ? $order->approved_at->format('M d, Y') : 'Awaiting approval' }}</strong>
                            </div>
                            <div>
                                <span class="lbl">Expiry Date</span>
                                <strong>{{ $order->expires_at ? $order->expires_at->format('M d, Y') : 'Assigned on activation' }}</strong>
                            </div>
                        </div>

                        @if($order->server_details || $order->registrar_notes)
                            <div class="sub-box">
                                @if($order->server_details)
                                    <div style="margin-bottom:8px;">
                                        <strong style="color:var(--lx-gold);">Server Details:</strong><br>
                                        {!! nl2br(e($order->server_details)) !!}
                                    </div>
                                @endif
                                @if($order->registrar_notes)
                                    <div>
                                        <strong style="color:var(--lx-gold);">Registrar / DNS Details:</strong><br>
                                        {!! nl2br(e($order->registrar_notes)) !!}
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($cloudflareConfigured && in_array($order->status, ['approved', 'active'], true))
                            @php($cfRecords = $dnsRecordsByOrder[$order->id] ?? [])
                            <div class="sub-box">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:10px;">
                                    <strong style="color:#ea580c;"><i class="fas fa-cloud"></i> Cloudflare DNS &amp; Nameservers</strong>
                                    @if($order->cloudflare_zone_id)
                                        <span class="badge badge-approved">Zone: {{ $order->cloudflare_status ?? 'active' }}</span>
                                    @endif
                                </div>

                                @if(count($cfRecords) > 0)
                                    <div style="overflow-x:auto;margin-bottom:12px;">
                                        <table style="width:100%;border-collapse:collapse;font-size:12px;">
                                            <thead>
                                                <tr style="border-bottom:1px solid var(--lx-border);color:var(--lx-muted);text-align:left;">
                                                    <th style="padding:6px 4px;">Type</th>
                                                    <th style="padding:6px 4px;">Name</th>
                                                    <th style="padding:6px 4px;">Content</th>
                                                    <th style="padding:6px 4px;">Proxy</th>
                                                    <th style="padding:6px 4px;text-align:right;">Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($cfRecords as $rec)
                                                    <tr style="border-bottom:1px solid var(--lx-border);">
                                                        <td style="padding:6px 4px;font-weight:700;color:var(--lx-gold);">{{ $rec['type'] ?? '' }}</td>
                                                        <td style="padding:6px 4px;">{{ $rec['name'] ?? '' }}</td>
                                                        <td style="padding:6px 4px;word-break:break-all;">{{ $rec['content'] ?? '' }}</td>
                                                        <td style="padding:6px 4px;">{{ !empty($rec['proxied']) ? 'Proxied' : 'DNS Only' }}</td>
                                                        <td style="padding:6px 4px;text-align:right;">
                                                            <form method="POST" action="{{ route('domain.portal.dns.destroy', [$order, $rec['id']]) }}" style="display:inline;">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:11px;font-weight:700;">Delete</button>
                                                            </form>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <p style="font-size:12px;color:var(--lx-muted);margin:0 0 10px;">
                                        {{ $order->cloudflare_zone_id ? 'No DNS records added yet. Add your VPS IP or records below.' : 'Add your first DNS record below to auto-create your Cloudflare zone.' }}
                                    </p>
                                @endif

                                <form method="POST" action="{{ route('domain.portal.dns.store', $order) }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                                    @csrf
                                    <select name="type" class="field-sm" style="width:auto;margin:0;">
                                        <option value="A">A</option>
                                        <option value="AAAA">AAAA</option>
                                        <option value="CNAME">CNAME</option>
                                        <option value="MX">MX</option>
                                        <option value="TXT">TXT</option>
                                    </select>
                                    <input type="text" name="name" required placeholder="Host (@, www, mail)" class="field-sm" style="width:140px;margin:0;">
                                    <input type="text" name="content" required placeholder="IP / Target (e.g. 192.0.2.10)" class="field-sm" style="flex:1;min-width:170px;margin:0;">
                                    <label style="display:flex;align-items:center;gap:4px;font-size:12px;color:var(--lx-muted);">
                                        <input type="checkbox" name="proxied" value="1" checked> Proxy
                                    </label>
                                    <button type="submit" class="lx-btn lx-btn-primary" style="padding:8px 14px;">Add DNS Record</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="panel-card" style="text-align:center;padding:34px;">
                        <p style="color:var(--lx-muted);margin:0 0 14px;">No domain orders yet.</p>
                        <a href="{{ url('/#domains') }}" class="lx-btn lx-btn-primary">Search Domains</a>
                    </div>
                @endforelse

                <!-- MY HOSTING & VPS SERVERS -->
                <div class="section-heading" id="my-vps">
                    <h2>My Hosting &amp; VPS Servers ({{ $vpsOrders->count() }})</h2>
                </div>
                @forelse($vpsOrders as $vps)
                    <div class="panel-card">
                        <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
                            <div>
                                <div style="margin-bottom:6px;">
                                    <span class="ref">{{ $vps->payment_reference }}</span>
                                    <span style="font-size:12px;color:var(--lx-muted);">Ordered {{ $vps->created_at->format('M d, Y H:i') }}</span>
                                </div>
                                <div style="font-size:18px;font-weight:800;color:var(--lx-ink);">{{ $vps->plan_name }} &mdash; {{ $vps->hostname }}</div>
                            </div>
                            <div style="text-align:right;">
                                <span class="badge {{ in_array($vps->status, ['active', 'paid']) ? 'badge-active' : 'badge-pending' }}">{{ $vps->status }}</span>
                                <div style="font-size:18px;font-weight:800;color:var(--lx-gold);margin-top:6px;">${{ number_format((float) $vps->total_price, 2) }} / mo</div>
                            </div>
                        </div>
                        <div class="details-grid">
                            <div><span class="lbl">Specs</span><strong>{{ $vps->vcpus }} vCPU / {{ $vps->ram_gb }} GB RAM / {{ $vps->storage_gb }} GB NVMe</strong></div>
                            <div><span class="lbl">OS</span><strong>{{ $vps->os }}</strong></div>
                            <div><span class="lbl">Location</span><strong>{{ $vps->location }}</strong></div>
                        </div>
                        @if($vps->notes)
                            <div class="sub-box">{{ $vps->notes }}</div>
                        @endif
                    </div>
                @empty
                    <div class="panel-card" style="text-align:center;padding:28px;color:var(--lx-muted);">
                        No hosting/VPS servers ordered yet. Choose a tier above to deploy one!
                    </div>
                @endforelse
            </main>
        </div>
    </div>

    @include('partials.frontend_footer')
</body>
</html>
