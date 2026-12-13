<?php
session_start();
$is_logged_in = isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true;

$config_file = __DIR__ . '/config.json';
$cfg = file_exists($config_file) ? json_decode(file_get_contents($config_file), true) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin – Techmeet Command Center</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-container { max-width: 1100px; width: 95%; margin: 2rem auto; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        .logout-btn { background: transparent; border: 1px solid var(--glass-border); padding: .5rem 1.2rem; width: auto; margin: 0; font-size: .85rem; }

        /* Stats */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.2rem; margin-bottom: 2rem; }
        .stat-card { background: var(--glass-bg); border: 1px solid var(--glass-border); padding: 1.4rem; border-radius: 20px; text-align: center; backdrop-filter: blur(10px); }
        .stat-value { font-size: 2.4rem; font-weight: 800; color: var(--secondary); margin-bottom: .3rem; }
        .stat-label { font-size: .75rem; text-transform: uppercase; letter-spacing: 1px; color: var(--text-secondary); }

        /* Event Config Card */
        .config-card { background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 24px; padding: 1.8rem; backdrop-filter: blur(15px); margin-bottom: 2rem; }
        .config-card h2 { font-size: 1rem; text-transform: uppercase; letter-spacing: .1em; color: var(--secondary); margin-bottom: 1.2rem; }
        .config-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; }
        .config-grid .form-group { margin-bottom: 0; }
        .config-grid input, .config-grid select {
            width: 100%; padding: .6rem .9rem; border-radius: 10px;
            background: rgba(255,255,255,.07); border: 1px solid var(--glass-border);
            color: #fff; font-size: .9rem; font-family: inherit;
        }
        .save-btn { margin-top: 1.2rem; width: auto; padding: .65rem 1.8rem; font-size: .9rem; }
        .save-msg { font-size: .85rem; color: #00cccc; margin-top: .6rem; display: none; }

        /* Attendees table */
        .admin-card { background: var(--glass-bg); border: 1px solid var(--glass-border); border-radius: 24px; padding: 2rem; backdrop-filter: blur(15px); overflow-x: auto; }
        .admin-card h2 { font-size: 1rem; text-transform: uppercase; letter-spacing: .1em; color: var(--secondary); margin-bottom: 1.2rem; }
        table { width: 100%; border-collapse: collapse; color: #fff; }
        th { text-align: left; padding: .9rem 1rem; border-bottom: 1px solid var(--glass-border); color: var(--secondary); font-size: .75rem; text-transform: uppercase; letter-spacing: 1px; }
        td { padding: .85rem 1rem; border-bottom: 1px solid rgba(255,255,255,.05); font-size: .88rem; }
        .badge { padding: .25rem .65rem; border-radius: 6px; font-size: .72rem; font-weight: 700; text-transform: uppercase; white-space: nowrap; }
        .badge-confirmed { background: rgba(0,200,120,.15); color: #00cc88; border: 1px solid rgba(0,200,120,.25); }
        .badge-pending   { background: rgba(255,180,0,.1);  color: #ffb800; border: 1px solid rgba(255,180,0,.2); }
        .badge-failed    { background: rgba(255,60,60,.1);  color: #ff4d4d; border: 1px solid rgba(255,60,60,.2); }
        .badge-free      { background: rgba(100,200,255,.1);color: #64c8ff; border: 1px solid rgba(100,200,255,.2); }
        .badge-dl        { background: rgba(0,128,128,.2);  color: #00cccc; border: 1px solid rgba(0,128,128,.3); }

        /* Login */
        .login-box { max-width: 400px; margin: 10vh auto; }

        @media (max-width: 768px) {
            th:nth-child(3), td:nth-child(3) { display: none; }
        }
    </style>
</head>
<body>

<div class="admin-container">
<?php if (!$is_logged_in): ?>
    <div class="card login-box">
        <h1 class="hero-title" style="font-size:2rem;">Admin Login</h1>
        <p class="subtitle">Secure access – Techmeet Command Center</p>
        <form id="login-form">
            <div class="form-group">
                <label>Email</label>
                <input type="email" id="email" required placeholder="admin@email.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" id="password" required placeholder="•••••">
            </div>
            <button type="submit">Unlock Dashboard</button>
            <div id="login-error" style="color:#ff4d4d;margin-top:1rem;text-align:center;font-size:.9rem;"></div>
        </form>
    </div>
<?php else: ?>

    <!-- ── Header ── -->
    <div class="header-flex">
        <div>
            <h1 class="hero-title" style="text-align:left;font-size:2rem;margin:0;">Command Center</h1>
            <p style="color:var(--text-secondary);">Real-time attendee monitoring &amp; event management</p>
        </div>
        <button class="logout-btn" onclick="logout()">Logout</button>
    </div>

    <!-- ── Stats ── -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-value" id="stat-confirmed">0</div>
            <div class="stat-label">Confirmed &amp; Paid</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" id="stat-pending">0</div>
            <div class="stat-label">Payment Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" id="stat-downloaded">0</div>
            <div class="stat-label">Tickets Downloaded</div>
        </div>
        <div class="stat-card">
            <div class="stat-value" id="stat-revenue">0</div>
            <div class="stat-label">Revenue Collected</div>
        </div>
    </div>

    <!-- ── Event Config ── -->
    <div class="config-card">
        <h2>⚙ Event Configuration</h2>
        <div class="config-grid">
            <div class="form-group">
                <label>Event Title / Ticket Name</label>
                <input type="text" id="cfg-title" value="<?= htmlspecialchars($cfg['event_title'] ?? 'TECHMEET') ?>">
            </div>
            <div class="form-group">
                <label>Date</label>
                <input type="text" id="cfg-date" value="<?= htmlspecialchars($cfg['event_date'] ?? '') ?>" placeholder="e.g. APR 06, 2026">
            </div>
            <div class="form-group">
                <label>Time</label>
                <input type="text" id="cfg-time" value="<?= htmlspecialchars($cfg['event_time'] ?? '') ?>" placeholder="e.g. 2:30 PM">
            </div>
            <div class="form-group">
                <label>Location</label>
                <input type="text" id="cfg-location" value="<?= htmlspecialchars($cfg['event_location'] ?? '') ?>" placeholder="e.g. SILVERBACK LOUNGE">
            </div>
            <div class="form-group">
                <label>Ticket Price (0 = Free)</label>
                <input type="number" id="cfg-price" value="<?= htmlspecialchars($cfg['event_ticket_price'] ?? 0) ?>" min="0" step="1">
            </div>
            <div class="form-group">
                <label>Currency</label>
                <select id="cfg-currency">
                    <?php foreach (['KES','UGX','USD','TZS'] as $cur): ?>
                    <option value="<?= $cur ?>" <?= ($cfg['currency'] ?? 'KES') === $cur ? 'selected' : '' ?>><?= $cur ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button class="save-btn" onclick="saveConfig()">💾 Save Event Config</button>
        <div class="save-msg" id="save-msg">✓ Configuration saved successfully!</div>
    </div>

    <!-- ── Attendees ── -->
    <div class="admin-card">
        <h2>👥 Attendees</h2>
        <table>
            <thead>
                <tr>
                    <th>Guest Name</th>
                    <th>Phone</th>
                    <th>Payment Ref</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Ticket</th>
                    <th>Registered</th>
                </tr>
            </thead>
            <tbody id="attendee-list">
                <tr><td colspan="7" style="text-align:center;color:var(--text-secondary);padding:2rem;">Loading…</td></tr>
            </tbody>
        </table>
    </div>

<?php endif; ?>
</div>

<script>
async function logout() {
    await fetch('api.php?action=admin_logout');
    location.reload();
}

// ── Login ────────────────────────────────────────────────────────
const loginForm = document.getElementById('login-form');
if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const f = new FormData();
        f.append('email',    document.getElementById('email').value);
        f.append('password', document.getElementById('password').value);
        try {
            const res = await fetch('api.php?action=admin_login', { method: 'POST', body: f });
            const d   = await res.json();
            if (d.success) { location.reload(); }
            else { document.getElementById('login-error').innerText = d.message; }
        } catch (err) { document.getElementById('login-error').innerText = 'Server error. Try again.'; }
    });
}

// ── Save event config ─────────────────────────────────────────────
async function saveConfig() {
    const f = new FormData();
    f.append('event_title',        document.getElementById('cfg-title').value);
    f.append('event_date',         document.getElementById('cfg-date').value);
    f.append('event_time',         document.getElementById('cfg-time').value);
    f.append('event_location',     document.getElementById('cfg-location').value);
    f.append('event_ticket_price', document.getElementById('cfg-price').value);
    f.append('currency',           document.getElementById('cfg-currency').value);
    try {
        const res = await fetch('api.php?action=save_event_config', { method: 'POST', body: f });
        const d   = await res.json();
        if (d.success) {
            const msg = document.getElementById('save-msg');
            msg.style.display = 'block';
            setTimeout(() => { msg.style.display = 'none'; }, 3000);
        }
    } catch (e) { alert('Save failed. Please try again.'); }
}

// ── Load attendee data ────────────────────────────────────────────
<?php if ($is_logged_in): ?>
async function loadData() {
    try {
        const res = await fetch('api.php?action=get_admin_data');
        const d   = await res.json();
        if (!d.success) return;

        document.getElementById('stat-confirmed').innerText  = d.stats.total;
        document.getElementById('stat-pending').innerText    = d.stats.pending;
        document.getElementById('stat-downloaded').innerText = d.stats.downloaded;

        // Revenue = sum of amount_paid for confirmed
        const rev = d.attendees
            .filter(a => a.status === 'confirmed')
            .reduce((sum, a) => sum + parseFloat(a.amount_paid || 0), 0);
        document.getElementById('stat-revenue').innerText = rev.toLocaleString();

        const tbody = document.getElementById('attendee-list');
        if (!d.attendees.length) {
            tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;color:var(--text-secondary);padding:2rem;">No attendees yet.</td></tr>';
            return;
        }

        tbody.innerHTML = d.attendees.map(a => {
            const statusBadge = a.status === 'confirmed'
                ? `<span class="badge badge-confirmed">✓ Confirmed</span>`
                : a.status === 'failed'
                ? `<span class="badge badge-failed">✕ Failed</span>`
                : `<span class="badge badge-pending">⏳ Pending</span>`;

            const providerBadge = a.payment_provider === 'free'
                ? `<span class="badge badge-free">Free</span>`
                : `<span class="badge" style="background:rgba(184,150,42,.15);color:#b8962a;border:1px solid #b8962a;">IOtech</span>`;

            const dlBadge = a.is_downloaded
                ? `<span class="badge badge-dl">Downloaded</span>`
                : `<span style="color:var(--text-secondary);font-size:.75rem;">Not yet</span>`;

            const date = new Date(a.created_at);
            const dateStr = isNaN(date) ? a.created_at : date.toLocaleDateString() + ' ' + date.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});

            return `<tr>
                <td style="font-weight:700;">${a.name || '—'}</td>
                <td>${a.phone || '—'}</td>
                <td style="max-width:220px;font-size:.75rem;color:#ccc;word-break:break-all;">${a.payment_ref || '—'} ${providerBadge}</td>
                <td style="font-weight:700;color:var(--secondary);">${parseFloat(a.amount_paid||0) > 0 ? parseFloat(a.amount_paid).toLocaleString() : '—'}</td>
                <td>${statusBadge}</td>
                <td>${dlBadge}</td>
                <td style="color:var(--text-secondary);font-size:.75rem;">${dateStr}</td>
            </tr>`;
        }).join('');
    } catch (err) { console.error('Failed to load admin data', err); }
}

loadData();
setInterval(loadData, 15000); // refresh every 15s
<?php endif; ?>
</script>

</body>
</html>
