@extends('layouts.admin')

@section('title', 'WhatsApp Server Sync & QR Scanner')

@section('content')
<div class="flex items-center md:justify-between flex-wrap gap-3 mb-6">
    <div>
        <h4 class="text-default-900 text-lg font-semibold flex items-center gap-2">
            <i class="ti ti-qrcode text-emerald-600 text-2xl"></i>
            WhatsApp Server Sync &amp; QR Code Scanner
        </h4>
        <p class="text-xs text-default-500">Link your WhatsApp account to the Luxenet Baileys server by scanning the live QR code below.</p>
    </div>

    <div class="flex items-center gap-3">
        <span id="waHeaderBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
            <span id="waHeaderDot" class="size-2 rounded-full bg-gray-400"></span>
            <span id="waHeaderStatusText">Checking server...</span>
        </span>
        <a href="{{ route('admin.inquiries.index') }}" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-default-200 text-default-700 hover:bg-default-50 inline-flex items-center gap-1.5">
            <i class="ti ti-brand-whatsapp text-emerald-600"></i> WhatsApp Leads
        </a>
    </div>
</div>

<!-- Toast / Feedback Banner -->
<div id="waAlertBanner" class="hidden mb-5 rounded-lg p-3.5 text-xs font-semibold border flex items-center justify-between gap-3" role="status" aria-live="polite">
    <span id="waAlertText"></span>
    <button type="button" onclick="hideWaAlert()" class="opacity-70 hover:opacity-100 text-base leading-none" aria-label="Dismiss">&times;</button>
</div>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <!-- Left Column: Live QR Code / Connected Device -->
    <div class="lg:col-span-7 flex flex-col gap-6">
        <div class="card border border-default-200 overflow-hidden">
            <div class="card-header border-b border-default-200 p-4 flex flex-wrap items-center justify-between gap-2 bg-gradient-to-r from-emerald-50/60 via-white to-white">
                <div class="flex items-center gap-2.5">
                    <span class="size-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center text-lg">
                        <i class="ti ti-brand-whatsapp"></i>
                    </span>
                    <div>
                        <h5 class="font-bold text-sm text-default-900">Device Linking &amp; Sync</h5>
                        <p class="text-[11px] text-default-500">Auto-refreshes every 3 seconds while awaiting scan.</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" id="btnRefreshStatus" onclick="pollWhatsAppStatus(true)" class="px-3 py-1.5 rounded-lg text-xs font-semibold border border-default-200 bg-white text-default-700 hover:bg-default-50 inline-flex items-center gap-1">
                        <i class="ti ti-refresh"></i> Refresh
                    </button>
                    <button type="button" id="btnReconnect" onclick="triggerReconnect()" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-500 text-white hover:bg-amber-600 inline-flex items-center gap-1">
                        <i class="ti ti-plug-connected"></i> Reconnect
                    </button>
                </div>
            </div>

            <div class="card-body p-6">
                <!-- State 1: Loading / Initializing -->
                <div id="stateLoading" class="py-10 text-center">
                    <div class="inline-flex items-center justify-center size-14 rounded-full bg-emerald-50 text-emerald-600 mb-3">
                        <i class="ti ti-loader-2 text-3xl animate-spin"></i>
                    </div>
                    <h6 class="text-sm font-bold text-default-800 mb-1">Connecting to WhatsApp Server...</h6>
                    <p class="text-xs text-default-500 max-w-md mx-auto">Waiting for the Baileys WhatsApp daemon to respond or generate a QR code.</p>
                </div>

                <!-- State 2: QR Ready for Scanning -->
                <div id="stateQrReady" class="hidden">
                    <div class="flex flex-col md:flex-row items-center gap-6">
                        <div class="flex-shrink-0 flex flex-col items-center">
                            <div class="p-3 bg-white rounded-2xl border-2 border-emerald-500 shadow-md">
                                <img id="waQrImage" src="" alt="WhatsApp QR Code" class="w-60 h-60 block select-none" />
                            </div>
                            <p id="waQrTimestamp" class="mt-2 text-[11px] text-default-500 font-mono">QR updated just now</p>
                        </div>

                        <div class="flex-1 space-y-3">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold">
                                <i class="ti ti-scan"></i> Ready to Scan
                            </div>
                            <h6 class="text-base font-bold text-default-900">Scan with WhatsApp on your phone</h6>
                            <ol class="text-xs text-default-600 space-y-2 list-decimal list-inside">
                                <li>Open <strong>WhatsApp</strong> on your phone.</li>
                                <li>Tap <strong>Menu (⋮)</strong> on Android or <strong>Settings</strong> on iPhone.</li>
                                <li>Select <strong>Linked Devices</strong>, then tap <strong>Link a Device</strong>.</li>
                                <li>Point your camera at this QR code to sync with the server.</li>
                            </ol>
                            <p class="text-[11px] text-default-500 pt-1">
                                <i class="ti ti-info-circle text-emerald-600"></i>
                                QR codes rotate automatically for security. Once scanned, this screen will switch to <strong>Connected</strong> immediately.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- State 3: Connected -->
                <div id="stateConnected" class="hidden py-6 text-center">
                    <div class="inline-flex items-center justify-center size-16 rounded-full bg-emerald-100 text-emerald-600 mb-3">
                        <i class="ti ti-circle-check text-4xl"></i>
                    </div>
                    <h5 class="text-lg font-bold text-emerald-900 mb-1">WhatsApp Synced &amp; Online</h5>
                    <p class="text-xs text-default-600 mb-4">Your WhatsApp service is actively connected to the server and handling automated replies &amp; admin notifications.</p>

                    <div class="inline-flex flex-wrap items-center justify-center gap-4 px-5 py-3 rounded-xl bg-emerald-50 border border-emerald-200 mb-5 text-left">
                        <div>
                            <p class="text-[10px] uppercase font-bold text-emerald-700">Linked Number</p>
                            <p id="waConnectedPhone" class="text-sm font-bold font-mono text-emerald-950">-</p>
                        </div>
                        <div class="h-8 w-px bg-emerald-200 hidden sm:block"></div>
                        <div>
                            <p class="text-[10px] uppercase font-bold text-emerald-700">Profile Name</p>
                            <p id="waConnectedName" class="text-sm font-semibold text-emerald-950">-</p>
                        </div>
                        <div class="h-8 w-px bg-emerald-200 hidden sm:block"></div>
                        <div>
                            <p class="text-[10px] uppercase font-bold text-emerald-700">Connected Since</p>
                            <p id="waConnectedSince" class="text-xs font-mono text-emerald-900">-</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-3">
                        <button type="button" onclick="openUnlinkDialog()" class="px-4 py-2 rounded-lg text-xs font-bold bg-red-600 text-white hover:bg-red-700 inline-flex items-center gap-1.5">
                            <i class="ti ti-unlink"></i> Unlink Device &amp; Scan New QR
                        </button>
                    </div>
                </div>

                <!-- State 4: Logged Out -->
                <div id="stateLoggedOut" class="hidden py-8 text-center">
                    <div class="inline-flex items-center justify-center size-14 rounded-full bg-amber-100 text-amber-600 mb-3">
                        <i class="ti ti-logout text-3xl"></i>
                    </div>
                    <h6 class="text-base font-bold text-default-900 mb-1">WhatsApp Session Logged Out</h6>
                    <p class="text-xs text-default-500 max-w-md mx-auto mb-4">This device was unlinked from WhatsApp. Reset the session to generate a fresh QR code and re-sync.</p>
                    <button type="button" onclick="triggerLogout(true)" class="px-4 py-2 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 inline-flex items-center gap-1.5">
                        <i class="ti ti-qrcode"></i> Generate New QR Code
                    </button>
                </div>

                <!-- State 5: Service Offline / Unreachable -->
                <div id="stateOffline" class="hidden py-6">
                    <div class="rounded-xl border border-red-200 bg-red-50/70 p-5 text-center">
                        <div class="inline-flex items-center justify-center size-14 rounded-full bg-red-100 text-red-600 mb-3">
                            <i class="ti ti-server-off text-3xl"></i>
                        </div>
                        <h6 class="text-base font-bold text-red-900 mb-1">WhatsApp Server Not Reachable</h6>
                        <p id="waOfflineMessage" class="text-xs text-red-700 max-w-lg mx-auto mb-4">
                            Could not connect to the Node.js Baileys service at <code class="font-mono font-bold">{{ $botUrl }}</code>.
                        </p>

                        <div class="text-left max-w-lg mx-auto bg-gray-900 text-gray-100 rounded-lg p-3.5 text-[11px] font-mono mb-4 space-y-1">
                            <div class="text-gray-400"># Start the WhatsApp bot server:</div>
                            <div>cd whatsapp-bot &amp;&amp; npm start</div>
                            <div class="text-gray-400 pt-1"># Or keep it running in the background with PM2:</div>
                            <div>pm2 start whatsapp-bot/index.js --name luxenet-whatsapp</div>
                        </div>

                        <button type="button" onclick="pollWhatsAppStatus(true)" class="px-4 py-2 rounded-lg text-xs font-bold bg-red-600 text-white hover:bg-red-700 inline-flex items-center gap-1.5">
                            <i class="ti ti-refresh"></i> Retry Connection
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Alternative: Link with 8-Digit Pairing Code -->
        <div id="pairingCodeCard" class="card border border-default-200">
            <div class="card-header border-b border-default-200 p-4 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="ti ti-device-mobile-code text-lg text-primary"></i>
                    <div>
                        <h5 class="font-bold text-sm text-default-900">Alternative: Link with Phone Number (8-Digit Code)</h5>
                        <p class="text-[11px] text-default-500">Use this if you cannot scan the QR code with a camera.</p>
                    </div>
                </div>
            </div>
            <div class="card-body p-4">
                <form id="pairingForm" onsubmit="requestPairingCode(event)" class="flex flex-col sm:flex-row gap-3">
                    <div class="flex-1">
                        <label for="pairingPhone" class="sr-only">WhatsApp Phone Number</label>
                        <input type="text" id="pairingPhone" name="phone" value="{{ $adminNumber }}" placeholder="e.g. 256763206676 (with country code, no +)"
                            class="form-input w-full text-xs border border-gray-300 rounded-lg p-2.5 font-mono" required />
                    </div>
                    <button type="submit" id="btnRequestPairing" class="px-4 py-2.5 rounded-lg text-xs font-bold bg-primary text-white hover:opacity-90 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <i class="ti ti-key"></i> Get Pairing Code
                    </button>
                </form>

                <div id="pairingResultBox" class="hidden mt-4 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-center">
                    <p class="text-[11px] font-semibold text-emerald-800 mb-1">Enter this code in WhatsApp &rarr; Linked Devices &rarr; Link with phone number instead:</p>
                    <div id="pairingCodeValue" class="text-2xl font-extrabold tracking-[0.25em] font-mono text-emerald-950 select-all py-1"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column: Server Diagnostics & Quick Test -->
    <div class="lg:col-span-5 flex flex-col gap-6">
        <!-- Server Info Card -->
        <div class="card border border-default-200">
            <div class="card-header border-b border-default-200 p-4">
                <h5 class="font-bold text-sm text-default-900 flex items-center gap-2">
                    <i class="ti ti-server text-primary"></i> WhatsApp Service Diagnostics
                </h5>
            </div>
            <div class="card-body p-4 space-y-3 text-xs">
                <div class="flex items-center justify-between py-1.5 border-b border-default-100">
                    <span class="text-default-500">Gateway Endpoint</span>
                    <code class="font-mono text-default-800 bg-default-100 px-2 py-0.5 rounded">{{ $botUrl }}</code>
                </div>
                <div class="flex items-center justify-between py-1.5 border-b border-default-100">
                    <span class="text-default-500">Server Reachable</span>
                    <span id="diagReachable" class="font-semibold text-default-700">Checking...</span>
                </div>
                <div class="flex items-center justify-between py-1.5 border-b border-default-100">
                    <span class="text-default-500">Session State</span>
                    <span id="diagState" class="font-mono font-semibold text-default-700">-</span>
                </div>
                <div class="flex items-center justify-between py-1.5 border-b border-default-100">
                    <span class="text-default-500">Admin Alert Number</span>
                    <span class="font-mono text-default-800">+{{ $adminNumber }}</span>
                </div>
                <div class="flex items-center justify-between py-1.5">
                    <span class="text-default-500">Last Sync Check</span>
                    <span id="diagLastCheck" class="font-mono text-default-600">-</span>
                </div>
            </div>
        </div>

        <!-- Quick Test Message Card -->
        <div class="card border border-default-200">
            <div class="card-header border-b border-default-200 p-4">
                <h5 class="font-bold text-sm text-default-900 flex items-center gap-2">
                    <i class="ti ti-send text-emerald-600"></i> Verify Sync (Send Test Message)
                </h5>
            </div>
            <div class="card-body p-4">
                <form onsubmit="sendTestMessage(event)" class="space-y-3">
                    <div>
                        <label for="testPhone" class="block text-[11px] font-bold text-default-600 mb-1">Recipient Phone (with country code)</label>
                        <input type="text" id="testPhone" value="{{ $adminNumber }}" placeholder="256763206676"
                            class="form-input w-full text-xs border border-gray-300 rounded-lg p-2 font-mono" required />
                    </div>
                    <div>
                        <label for="testMessage" class="block text-[11px] font-bold text-default-600 mb-1">Test Message</label>
                        <textarea id="testMessage" rows="2" class="form-input w-full text-xs border border-gray-300 rounded-lg p-2" required>Hello from Luxenet Admin! WhatsApp server sync is working.</textarea>
                    </div>
                    <button type="submit" id="btnSendTest" disabled
                        class="w-full px-4 py-2 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center justify-center gap-1.5">
                        <i class="ti ti-brand-whatsapp text-sm"></i> Send Test WhatsApp Message
                    </button>
                    <p id="testDisabledHint" class="text-[11px] text-default-500 text-center">Connect WhatsApp above to enable test messages.</p>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Native Confirmation Dialog for Unlinking -->
<dialog id="unlinkConfirmDialog" class="rounded-xl p-0 max-w-md w-full shadow-2xl border border-default-200 backdrop:bg-gray-900/60">
    <div class="p-5">
        <div class="flex items-start gap-3">
            <div class="size-10 rounded-full bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                <i class="ti ti-alert-triangle text-xl"></i>
            </div>
            <div>
                <h6 class="text-sm font-bold text-default-900">Unlink Current WhatsApp Device?</h6>
                <p class="text-xs text-default-600 mt-1">
                    This will log out the currently linked WhatsApp account, clear the saved server session, and generate a brand-new QR code to scan.
                </p>
            </div>
        </div>
        <div class="flex justify-end gap-2 mt-5">
            <button type="button" onclick="closeUnlinkDialog()" class="px-3.5 py-2 rounded-lg text-xs font-semibold border border-default-200 text-default-700 hover:bg-default-50">
                Cancel
            </button>
            <button type="button" id="btnConfirmUnlink" onclick="triggerLogout(false)" class="px-4 py-2 rounded-lg text-xs font-bold bg-red-600 text-white hover:bg-red-700">
                Yes, Unlink &amp; Reset QR
            </button>
        </div>
    </div>
</dialog>
@endsection

@push('js')
<script>
    const WA_ROUTES = {
        status: "{{ route('admin.whatsapp.status') }}",
        reconnect: "{{ route('admin.whatsapp.reconnect') }}",
        logout: "{{ route('admin.whatsapp.logout') }}",
        pairingCode: "{{ route('admin.whatsapp.pairing-code') }}",
        testMessage: "{{ route('admin.whatsapp.test-message') }}",
    };
    const CSRF_TOKEN = "{{ csrf_token() }}";

    let pollTimer = null;
    let currentOnline = false;

    function showWaAlert(type, message) {
        const banner = document.getElementById('waAlertBanner');
        const text = document.getElementById('waAlertText');
        const styles = {
            success: 'bg-emerald-50 border-emerald-300 text-emerald-900',
            error: 'bg-red-50 border-red-300 text-red-900',
            info: 'bg-blue-50 border-blue-300 text-blue-900',
        };
        banner.className = 'mb-5 rounded-lg p-3.5 text-xs font-semibold border flex items-center justify-between gap-3 ' + (styles[type] || styles.info);
        text.textContent = message;
        banner.classList.remove('hidden');
    }

    function hideWaAlert() {
        document.getElementById('waAlertBanner').classList.add('hidden');
    }

    function showOnlyState(activeId) {
        ['stateLoading', 'stateQrReady', 'stateConnected', 'stateLoggedOut', 'stateOffline'].forEach((id) => {
            document.getElementById(id).classList.toggle('hidden', id !== activeId);
        });
    }

    function updateHeaderBadge(colorClass, dotClass, label) {
        const badge = document.getElementById('waHeaderBadge');
        const dot = document.getElementById('waHeaderDot');
        const text = document.getElementById('waHeaderStatusText');
        badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold ' + colorClass;
        dot.className = 'size-2 rounded-full ' + dotClass;
        text.textContent = label;
    }

    function formatIsoTime(iso) {
        if (!iso) return '-';
        try {
            return new Date(iso).toLocaleString();
        } catch (e) {
            return iso;
        }
    }

    async function pollWhatsAppStatus(manual = false) {
        const btn = document.getElementById('btnRefreshStatus');
        if (manual && btn) btn.disabled = true;

        try {
            const res = await fetch(WA_ROUTES.status, {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
            });
            const data = await res.json();

            document.getElementById('diagLastCheck').textContent = new Date().toLocaleTimeString();

            if (!data.reachable) {
                currentOnline = false;
                showOnlyState('stateOffline');
                updateHeaderBadge('bg-red-100 text-red-700', 'bg-red-500', 'Service Offline');
                document.getElementById('diagReachable').textContent = 'No (Offline)';
                document.getElementById('diagReachable').className = 'font-semibold text-red-600';
                document.getElementById('diagState').textContent = data.state || 'offline';
                document.getElementById('waOfflineMessage').textContent = data.message || 'Could not reach the WhatsApp Baileys service.';
                toggleTestAndPairing(false);
                scheduleNextPoll(5000);
                return;
            }

            document.getElementById('diagReachable').textContent = 'Yes (Online)';
            document.getElementById('diagReachable').className = 'font-semibold text-emerald-600';
            document.getElementById('diagState').textContent = data.state || (data.online ? 'connected' : 'connecting');

            if (data.online) {
                currentOnline = true;
                showOnlyState('stateConnected');
                updateHeaderBadge('bg-emerald-100 text-emerald-800', 'bg-emerald-500', 'Synced & Connected');

                const phone = data.phone || (data.user?.id ? data.user.id.split(':')[0] : 'Linked');
                document.getElementById('waConnectedPhone').textContent = phone ? '+' + phone : 'Linked';
                document.getElementById('waConnectedName').textContent = data.user?.name || 'Luxenet WhatsApp';
                document.getElementById('waConnectedSince').textContent = formatIsoTime(data.connectedAt);

                toggleTestAndPairing(true);
                scheduleNextPoll(10000);
            } else if (data.qrAvailable && data.qrDataUrl) {
                currentOnline = false;
                showOnlyState('stateQrReady');
                updateHeaderBadge('bg-amber-100 text-amber-800', 'bg-amber-500 animate-pulse', 'Waiting for QR Scan');

                const qrImg = document.getElementById('waQrImage');
                if (qrImg.src !== data.qrDataUrl) {
                    qrImg.src = data.qrDataUrl;
                }
                document.getElementById('waQrTimestamp').textContent = 'QR generated: ' + formatIsoTime(data.qrGeneratedAt);

                toggleTestAndPairing(false);
                scheduleNextPoll(3000);
            } else if (data.state === 'logged_out') {
                currentOnline = false;
                showOnlyState('stateLoggedOut');
                updateHeaderBadge('bg-amber-100 text-amber-800', 'bg-amber-500', 'Logged Out');
                toggleTestAndPairing(false);
                scheduleNextPoll(5000);
            } else {
                currentOnline = false;
                showOnlyState('stateLoading');
                updateHeaderBadge('bg-blue-100 text-blue-700', 'bg-blue-500 animate-pulse', 'Generating QR...');
                toggleTestAndPairing(false);
                scheduleNextPoll(2500);
            }
        } catch (err) {
            currentOnline = false;
            showOnlyState('stateOffline');
            updateHeaderBadge('bg-red-100 text-red-700', 'bg-red-500', 'Connection Error');
            document.getElementById('diagReachable').textContent = 'Error';
            document.getElementById('diagReachable').className = 'font-semibold text-red-600';
            toggleTestAndPairing(false);
            scheduleNextPoll(5000);
        } finally {
            if (manual && btn) btn.disabled = false;
        }
    }

    function toggleTestAndPairing(isConnected) {
        const btnSendTest = document.getElementById('btnSendTest');
        const hint = document.getElementById('testDisabledHint');
        const pairingCard = document.getElementById('pairingCodeCard');

        btnSendTest.disabled = !isConnected;
        hint.classList.toggle('hidden', isConnected);
        pairingCard.classList.toggle('hidden', isConnected);
    }

    function scheduleNextPoll(ms) {
        if (pollTimer) clearTimeout(pollTimer);
        pollTimer = setTimeout(() => pollWhatsAppStatus(false), ms);
    }

    async function triggerReconnect() {
        const btn = document.getElementById('btnReconnect');
        btn.disabled = true;
        showWaAlert('info', 'Reconnecting WhatsApp server...');

        try {
            const res = await fetch(WA_ROUTES.reconnect, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (res.ok && data.success) {
                showWaAlert('success', data.message || 'Reconnect initiated.');
                showOnlyState('stateLoading');
                setTimeout(() => pollWhatsAppStatus(false), 1500);
            } else {
                showWaAlert('error', data.error || 'Reconnect failed.');
            }
        } catch (err) {
            showWaAlert('error', 'Failed to reach server for reconnect.');
        } finally {
            btn.disabled = false;
        }
    }

    function openUnlinkDialog() {
        const dialog = document.getElementById('unlinkConfirmDialog');
        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else if (confirm('Unlink the current WhatsApp device and generate a new QR code?')) {
            triggerLogout(true);
        }
    }

    function closeUnlinkDialog() {
        const dialog = document.getElementById('unlinkConfirmDialog');
        if (dialog && dialog.open) dialog.close();
    }

    async function triggerLogout(skipDialogClose = false) {
        if (!skipDialogClose) closeUnlinkDialog();
        showWaAlert('info', 'Clearing WhatsApp session and generating a fresh QR code...');
        showOnlyState('stateLoading');

        try {
            const res = await fetch(WA_ROUTES.logout, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
            });
            const data = await res.json();
            if (res.ok && data.success) {
                showWaAlert('success', data.message || 'Session cleared. New QR code is generating...');
                setTimeout(() => pollWhatsAppStatus(false), 2000);
            } else {
                showWaAlert('error', data.error || 'Could not reset WhatsApp session.');
                pollWhatsAppStatus(false);
            }
        } catch (err) {
            showWaAlert('error', 'Failed to communicate with server.');
            pollWhatsAppStatus(false);
        }
    }

    async function requestPairingCode(event) {
        event.preventDefault();
        const phone = document.getElementById('pairingPhone').value.trim();
        const btn = document.getElementById('btnRequestPairing');
        const box = document.getElementById('pairingResultBox');
        const codeEl = document.getElementById('pairingCodeValue');

        if (!phone) return;
        btn.disabled = true;
        box.classList.add('hidden');

        try {
            const res = await fetch(WA_ROUTES.pairingCode, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ phone }),
            });
            const data = await res.json();
            if (res.ok && data.success && data.code) {
                codeEl.textContent = data.code;
                box.classList.remove('hidden');
                showWaAlert('success', 'Pairing code generated for +' + data.phone + '. Enter it in WhatsApp on your phone.');
            } else {
                showWaAlert('error', data.error || 'Could not generate pairing code.');
            }
        } catch (err) {
            showWaAlert('error', 'Failed to request pairing code.');
        } finally {
            btn.disabled = false;
        }
    }

    async function sendTestMessage(event) {
        event.preventDefault();
        const phone = document.getElementById('testPhone').value.trim();
        const message = document.getElementById('testMessage').value.trim();
        const btn = document.getElementById('btnSendTest');

        if (!phone || !message) return;
        btn.disabled = true;

        try {
            const res = await fetch(WA_ROUTES.testMessage, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ phone, message }),
            });
            const data = await res.json();
            if (res.ok && data.success) {
                showWaAlert('success', data.message || 'Test message sent!');
            } else {
                showWaAlert('error', data.error || 'Failed to send test message.');
            }
        } catch (err) {
            showWaAlert('error', 'Error sending test message.');
        } finally {
            btn.disabled = !currentOnline;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        pollWhatsAppStatus(false);
    });
</script>
@endpush
