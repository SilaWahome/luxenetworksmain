<?php
header('Content-Type: application/json');
session_start();

$db_file   = __DIR__ . '/database.sqlite';
$google_script_url = 'https://script.google.com/macros/s/AKfycbxSdnWqeEGCIPGGRVMwr6jVKvJ3aVU38XKlql5jKKJ4o_cga8MleaDMqsMmm6CfJB4/exec';
$cache_file    = __DIR__ . '/registrations_cache.json';
$cache_expiry  = 3600; // 1 hour

// ────────────────────────────────────────────────────────────────
// Helper: read a value from the .env file
// ────────────────────────────────────────────────────────────────
function getEnvFilePath() {
    if (file_exists(__DIR__ . '/../.env')) return __DIR__ . '/../.env';
    if (file_exists(__DIR__ . '/../../.env')) return __DIR__ . '/../../.env';
    return null;
}

function getEnvVar($key, $default = '') {
    $envFile = getEnvFilePath();
    if ($envFile && file_exists($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            if (strpos($line, '=') !== false) {
                list($name, $value) = explode('=', $line, 2);
                if (trim($name) === $key) {
                    return trim($value, "\"' ");
                }
            }
        }
    }
    return getenv($key) ?: $default;
}

function getDatabaseConnection() {
    $envFile = getEnvFilePath();
    if (!$envFile || !file_exists($envFile)) return null;

    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $config = [];
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($name, $value) = explode('=', $line, 2);
        $config[trim($name)] = trim($value, " \"'");
    }

    $dbConnection = $config['DB_CONNECTION'] ?? 'mysql';
    if ($dbConnection === 'sqlite') {
        $baseDir = dirname($envFile);
        $dbPath = $baseDir . '/database/' . ($config['DB_DATABASE'] ?? 'database.sqlite');
        if (file_exists($dbPath)) {
            return new PDO("sqlite:" . $dbPath);
        }
        return null;
    }

    $host = $config['DB_HOST'] ?? '127.0.0.1';
    $port = $config['DB_PORT'] ?? '3306';
    $db   = $config['DB_DATABASE'] ?? 'luxenet';
    $user = $config['DB_USERNAME'] ?? 'root';
    $pass = $config['DB_PASSWORD'] ?? '';

    try {
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (\Exception $e) {
        return null;
    }
}

// ────────────────────────────────────────────────────────────────
// Helper: read event config from config.json (written by admin)
// ────────────────────────────────────────────────────────────────
function getEventConfig() {
    $config_file = __DIR__ . '/config.json';
    if (file_exists($config_file)) {
        return json_decode(file_get_contents($config_file), true);
    }
    return [
        'event_title'        => 'TECHMEET',
        'event_date'         => 'APR 06, 2026',
        'event_time'         => '2:30 PM',
        'event_location'     => 'SILVERBACK LOUNGE',
        'event_ticket_price' => 0,
        'currency'           => 'KES',
    ];
}

// ────────────────────────────────────────────────────────────────
// Helper: normalise phone to local 0XXXXXXXXX format
// ────────────────────────────────────────────────────────────────
function normalizePhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strpos($phone, '254') === 0)  { $phone = '0' . substr($phone, 3); }
    if (strpos($phone, '256') === 0)  { $phone = '0' . substr($phone, 3); }
    if (strlen($phone) == 9 && $phone[0] != '0') { $phone = '0' . $phone; }
    return $phone;
}

// ────────────────────────────────────────────────────────────────
// Helper: normalise phone to IOtech/Safaricom 254XXXXXXXXX format
// ────────────────────────────────────────────────────────────────
function toInternationalPhone($phone) {
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strpos($phone, '0') === 0 && strlen($phone) === 10) {
        $phone = '254' . substr($phone, 1);
    }
    return $phone;
}

// ────────────────────────────────────────────────────────────────
// Helper: ensure the SQLite DB schema is up to date
// ────────────────────────────────────────────────────────────────
function ensureDb() {
    global $db_file;
    $db = new SQLite3($db_file);
    $db->exec("CREATE TABLE IF NOT EXISTS confirmations (
        id               INTEGER PRIMARY KEY AUTOINCREMENT,
        phone            TEXT,
        name             TEXT,
        payment_ref      TEXT,
        payment_provider TEXT DEFAULT 'iotech',
        amount_paid      REAL DEFAULT 0.00,
        status           TEXT DEFAULT 'pending',
        is_downloaded    INTEGER DEFAULT 0,
        created_at       DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    // Add columns that may be missing on older installs
    $cols = $db->query("PRAGMA table_info(confirmations)");
    $existing = [];
    while ($c = $cols->fetchArray()) { $existing[] = $c['name']; }
    $toAdd = [
        'payment_provider' => "TEXT DEFAULT 'iotech'",
        'amount_paid'      => 'REAL DEFAULT 0.00',
        'is_downloaded'    => 'INTEGER DEFAULT 0',
        'status'           => "TEXT DEFAULT 'pending'",
    ];
    foreach ($toAdd as $col => $def) {
        if (!in_array($col, $existing)) {
            $db->exec("ALTER TABLE confirmations ADD COLUMN $col $def");
        }
    }
    return $db;
}

// ────────────────────────────────────────────────────────────────
// Helper: fetch Google Sheets registration list (cached)
// ────────────────────────────────────────────────────────────────
function fetchRegistrations() {
    global $google_script_url, $cache_file, $cache_expiry;
    if (file_exists($cache_file) && (time() - filemtime($cache_file) < $cache_expiry)) {
        return json_decode(file_get_contents($cache_file), true);
    }
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $google_script_url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    $response = curl_exec($ch);
    if (curl_errno($ch)) { $err = curl_error($ch); curl_close($ch); return ['error' => $err]; }
    curl_close($ch);
    if ($response) { file_put_contents($cache_file, $response); return json_decode($response, true); }
    if (file_exists($cache_file)) { return json_decode(file_get_contents($cache_file), true); }
    return null;
}

// ────────────────────────────────────────────────────────────────
// Helper: trigger IOtech STK push
// Returns ['success'=>bool, 'reference'=>string, 'message'=>string]
// ────────────────────────────────────────────────────────────────
function triggerIotechStkPush($phone, $amount, $reference, $description, $currency = 'KES') {
    $api_key     = getEnvVar('IOTECH_API_KEY');
    $merchant_id = getEnvVar('IOTECH_MERCHANT_ID');
    $base_url    = rtrim(getEnvVar('IOTECH_API_URL', 'https://api.iotech.co.ke/v1'), '/');
    $callback    = getEnvVar('APP_URL', 'https://tech.luxenetworks.co.ke');
    $callback    = rtrim($callback, '/') . '/Techmeet/api.php?action=iotech_callback';

    if (empty($api_key) || empty($merchant_id)) {
        return ['success' => false, 'message' => 'IOtech payment gateway is not configured. Please contact the administrator.'];
    }

    $payload = [
        'merchant_id' => $merchant_id,
        'phone'       => toInternationalPhone($phone),
        'amount'      => $amount,
        'currency'    => $currency,
        'reference'   => $reference,
        'description' => $description,
        'callback_url'=> $callback,
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $base_url . '/stk/push',
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . $api_key,
            'Content-Type: application/json',
            'Accept: application/json',
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);

    $raw      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        return ['success' => false, 'message' => 'Payment gateway connection failed: ' . $curlErr];
    }

    $result = json_decode($raw, true);

    // IOtech returns 200/201 with status:success or similar
    $ok = ($httpCode >= 200 && $httpCode < 300) &&
          (
              (isset($result['status']) && strtolower($result['status']) === 'success') ||
              (isset($result['success']) && $result['success'] === true) ||
              isset($result['data']['checkout_url']) ||
              isset($result['data']['request_id'])
          );

    if ($ok) {
        return [
            'success'      => true,
            'reference'    => $reference,
            'checkout_url' => $result['data']['checkout_url'] ?? null,
            'request_id'   => $result['data']['request_id'] ?? null,
            'message'      => 'STK Push sent! Check your phone for the payment prompt.',
        ];
    }

    $errMsg = $result['message'] ?? $result['error'] ?? ('Gateway error (HTTP ' . $httpCode . ')');
    return ['success' => false, 'message' => $errMsg];
}

// ════════════════════════════════════════════════════════════════
//  ROUTE DISPATCHER
// ════════════════════════════════════════════════════════════════
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ── 1. VERIFY PHONE ──────────────────────────────────────────────
if ($action === 'verify_phone') {
    $phone = $_GET['phone'] ?? '';
    if (!$phone) {
        echo json_encode(['success' => false, 'message' => 'Phone number is required.']);
        exit;
    }

    $normalized   = normalizePhone($phone);
    $config       = getEventConfig();
    $ticket_price = floatval($config['event_ticket_price'] ?? 0);
    $currency     = $config['currency'] ?? 'KES';

    // 1. Check local DB for an existing ticket
    try {
        $db   = ensureDb();
        $stmt = $db->prepare('SELECT id, name, status, amount_paid FROM confirmations WHERE phone = :phone ORDER BY id DESC LIMIT 1');
        $stmt->bindValue(':phone', $normalized, SQLITE3_TEXT);
        $res  = $stmt->execute();
        $row  = $res->fetchArray(SQLITE3_ASSOC);
        if ($row) {
            $paidAmt = floatval($row['amount_paid'] ?? 0);
            if ($row['status'] === 'confirmed' && ($ticket_price <= 0 || $paidAmt >= $ticket_price)) {
                echo json_encode([
                    'success'          => true,
                    'already_confirmed'=> true,
                    'name'             => $row['name'],
                    'phone'            => $normalized,
                    'ticket_id'        => '#TM-' . str_pad($row['id'], 4, '0', STR_PAD_LEFT),
                ]);
                exit;
            } else {
                // Not confirmed or payment not complete yet: must pay!
                echo json_encode([
                    'success'          => true,
                    'already_confirmed'=> false,
                    'name'             => $row['name'],
                    'phone'            => $normalized,
                    'ticket_price'     => $ticket_price,
                    'currency'         => $currency,
                ]);
                exit;
            }
        }
    } catch (Exception $e) { /* fall through */ }

    // 2. Check Laravel applications table in MySQL
    try {
        $laravelDb = getDatabaseConnection();
        if ($laravelDb) {
            $stmt = $laravelDb->prepare('SELECT name, phone FROM meet_greet_applications');
            $stmt->execute();
            $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($apps as $app) {
                if (normalizePhone($app['phone'] ?? '') === $normalized) {
                    echo json_encode([
                        'success'          => true,
                        'already_confirmed'=> false,
                        'name'             => $app['name'],
                        'phone'            => $normalized,
                        'ticket_price'     => $ticket_price,
                        'currency'         => $currency,
                    ]);
                    exit;
                }
            }
        }
    } catch (Exception $e) { /* fall through */ }

    // 3. Check Google Sheets registration list
    $data = fetchRegistrations();
    if ($data && isset($data['data'])) {
        foreach ($data['data'] as $entry) {
            $regPhone = normalizePhone($entry['Drop your whatsapp phone number Kindly'] ?? '');
            if ($regPhone === $normalized) {
                echo json_encode([
                    'success'          => true,
                    'already_confirmed'=> false,
                    'name'             => $entry['What are the names of people attending?'] ?? 'Guest',
                    'phone'            => $normalized,
                    'ticket_price'     => $ticket_price,
                    'currency'         => $currency,
                ]);
                exit;
            }
        }
    }

    echo json_encode(['success' => false, 'message' => 'Phone number not found in registration list. Please register on the event page first.']);
    exit;
}

// ── 2. INITIATE PAYMENT (STK Push) ───────────────────────────────
// Called when user clicks "Pay & Claim Ticket".
// Triggers IOtech STK push and saves a PENDING record.
// Ticket is only issued after IOtech callback confirms payment.
elseif ($action === 'initiate_payment') {
    $phone         = $_POST['phone']         ?? '';
    $name          = $_POST['name']          ?? '';
    $payment_phone = $_POST['payment_phone'] ?? $phone;

    if (!$phone || !$name) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
        exit;
    }

    $normalized    = normalizePhone($phone);
    $pay_normalized = normalizePhone($payment_phone);
    $config        = getEventConfig();
    $ticket_price  = floatval($config['event_ticket_price'] ?? 0);
    $currency      = $config['currency'] ?? 'KES';
    $event_title   = $config['event_title'] ?? 'Techmeet';

    // If price is 0 — free event, issue ticket immediately
    if ($ticket_price <= 0) {
        try {
            $db   = ensureDb();
            $check = $db->prepare('SELECT id, name FROM confirmations WHERE phone = :phone AND status = "confirmed" LIMIT 1');
            $check->bindValue(':phone', $normalized, SQLITE3_TEXT);
            $existing = $check->execute()->fetchArray(SQLITE3_ASSOC);
            if ($existing) {
                echo json_encode([
                    'success'          => true,
                    'already_confirmed'=> true,
                    'name'             => $existing['name'],
                    'ticket_id'        => '#TM-' . str_pad($existing['id'], 4, '0', STR_PAD_LEFT),
                ]);
                exit;
            }
            $stmt = $db->prepare('INSERT INTO confirmations (phone, name, payment_ref, payment_provider, amount_paid, status) VALUES (:phone, :name, :ref, "free", 0, "confirmed")');
            $stmt->bindValue(':phone', $normalized, SQLITE3_TEXT);
            $stmt->bindValue(':name',  $name,       SQLITE3_TEXT);
            $stmt->bindValue(':ref',   'FREE-' . strtoupper(uniqid()), SQLITE3_TEXT);
            $stmt->execute();
            $new_id = $db->lastInsertRowID();
            echo json_encode([
                'success'   => true,
                'free'      => true,
                'ticket_id' => '#TM-' . str_pad($new_id, 4, '0', STR_PAD_LEFT),
                'name'      => $name,
                'message'   => 'Free ticket issued!',
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Paid event — trigger IOtech STK push
    $reference = 'TM-' . strtoupper(substr(md5($normalized . time()), 0, 10));
    $description = $event_title . ' Ticket – ' . $name;

    $push = triggerIotechStkPush($pay_normalized, $ticket_price, $reference, $description, $currency);

    if (!$push['success']) {
        echo json_encode(['success' => false, 'message' => $push['message']]);
        exit;
    }

    // Save a PENDING record so the callback can update it
    try {
        $db = ensureDb();
        // Delete any stale pending record for this phone
        $db->exec("DELETE FROM confirmations WHERE phone = '" . SQLite3::escapeString($normalized) . "' AND status = 'pending'");

        $stmt = $db->prepare('INSERT INTO confirmations (phone, name, payment_ref, payment_provider, amount_paid, status) VALUES (:phone, :name, :ref, "iotech", :amount, "pending")');
        $stmt->bindValue(':phone',  $normalized,  SQLITE3_TEXT);
        $stmt->bindValue(':name',   $name,        SQLITE3_TEXT);
        $stmt->bindValue(':ref',    $reference,   SQLITE3_TEXT);
        $stmt->bindValue(':amount', $ticket_price, SQLITE3_FLOAT);
        $stmt->execute();
    } catch (Exception $e) {
        // Non-fatal — proceed, callback will handle persistence
    }

    // If IOtech returned a checkout/redirect URL, send it to the client
    if (!empty($push['checkout_url'])) {
        echo json_encode([
            'success'      => true,
            'pending'      => true,
            'checkout_url' => $push['checkout_url'],
            'reference'    => $reference,
            'message'      => 'Redirecting to IOtech payment page...',
        ]);
    } else {
        // STK Push dispatched — tell client to poll for confirmation
        echo json_encode([
            'success'   => true,
            'pending'   => true,
            'reference' => $reference,
            'message'   => $push['message'],
        ]);
    }
    exit;
}

// ── 3. POLL PAYMENT STATUS ────────────────────────────────────────
// Client polls this every few seconds after STK push
elseif ($action === 'check_payment') {
    $reference = $_GET['reference'] ?? '';
    if (!$reference) {
        echo json_encode(['success' => false, 'message' => 'Reference is required.']);
        exit;
    }

    try {
        $db   = ensureDb();
        $stmt = $db->prepare('SELECT id, name, phone, status FROM confirmations WHERE payment_ref = :ref LIMIT 1');
        $stmt->bindValue(':ref', $reference, SQLITE3_TEXT);
        $row  = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

        if (!$row) {
            echo json_encode(['success' => false, 'status' => 'not_found', 'message' => 'Payment record not found.']);
            exit;
        }

        if ($row['status'] === 'confirmed') {
            echo json_encode([
                'success'   => true,
                'status'    => 'confirmed',
                'ticket_id' => '#TM-' . str_pad($row['id'], 4, '0', STR_PAD_LEFT),
                'name'      => $row['name'],
            ]);
        } elseif ($row['status'] === 'failed') {
            echo json_encode(['success' => false, 'status' => 'failed', 'message' => 'Payment failed or was cancelled.']);
        } else {
            echo json_encode(['success' => true, 'status' => 'pending', 'message' => 'Waiting for payment confirmation...']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── 4. IOTECH PAYMENT CALLBACK ────────────────────────────────────
// IOtech POSTs here when payment succeeds/fails
elseif ($action === 'iotech_callback') {
    // Accept raw JSON body or POST fields
    $raw   = file_get_contents('php://input');
    $data  = json_decode($raw, true) ?: $_POST;

    $reference = $data['reference'] ?? $data['order_id'] ?? $data['ref'] ?? '';
    $status    = strtolower($data['status'] ?? $data['payment_status'] ?? '');

    // Log callback for debugging
    file_put_contents(__DIR__ . '/iotech_callback.log', date('Y-m-d H:i:s') . ' | ' . $raw . "\n", FILE_APPEND);

    if (!$reference) {
        http_response_code(400);
        echo json_encode(['error' => 'Reference missing']);
        exit;
    }

    try {
        $db = ensureDb();

        if (in_array($status, ['success', 'successful', 'completed', 'paid'])) {
            $stmt = $db->prepare('UPDATE confirmations SET status = "confirmed" WHERE payment_ref = :ref AND status = "pending"');
        } else {
            $stmt = $db->prepare('UPDATE confirmations SET status = "failed" WHERE payment_ref = :ref AND status = "pending"');
        }
        $stmt->bindValue(':ref', $reference, SQLITE3_TEXT);
        $stmt->execute();

        http_response_code(200);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// ── 5. MARK TICKET AS DOWNLOADED ──────────────────────────────────
elseif ($action === 'mark_downloaded') {
    $phone = $_POST['phone'] ?? '';
    if (!$phone) { echo json_encode(['success' => false, 'message' => 'Phone is required.']); exit; }
    $normalized = normalizePhone($phone);
    try {
        $db   = ensureDb();
        $stmt = $db->prepare('UPDATE confirmations SET is_downloaded = 1 WHERE phone = :phone');
        $stmt->bindValue(':phone', $normalized, SQLITE3_TEXT);
        $stmt->execute();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── 6. ADMIN LOGIN / LOGOUT ───────────────────────────────────────
elseif ($action === 'admin_login') {
    $email    = $_POST['email']    ?? '';
    $password = $_POST['password'] ?? '';
    if ($email === 'silaswahomeg@gmail.com' && $password === '12345') {
        $_SESSION['admin_auth'] = true;
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid credentials.']);
    }
    exit;
}

elseif ($action === 'admin_logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

// ── 7. GET ADMIN DATA ─────────────────────────────────────────────
elseif ($action === 'get_admin_data') {
    if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
    try {
        $db        = ensureDb();
        $total     = $db->querySingle('SELECT COUNT(*) FROM confirmations WHERE status = "confirmed"');
        $pending   = $db->querySingle('SELECT COUNT(*) FROM confirmations WHERE status = "pending"');
        $downloaded= $db->querySingle('SELECT COUNT(*) FROM confirmations WHERE is_downloaded = 1');
        $results   = $db->query('SELECT * FROM confirmations ORDER BY created_at DESC');
        $attendees = [];
        while ($row = $results->fetchArray(SQLITE3_ASSOC)) { $attendees[] = $row; }
        echo json_encode([
            'success'   => true,
            'stats'     => ['total' => $total, 'pending' => $pending, 'downloaded' => $downloaded],
            'attendees' => $attendees,
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

// ── 8. SAVE EVENT CONFIG (admin) ──────────────────────────────────
elseif ($action === 'save_event_config') {
    if (!isset($_SESSION['admin_auth']) || $_SESSION['admin_auth'] !== true) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }
    $cfg = [
        'event_title'        => $_POST['event_title']        ?? 'TECHMEET',
        'event_date'         => $_POST['event_date']         ?? '',
        'event_time'         => $_POST['event_time']         ?? '',
        'event_location'     => $_POST['event_location']     ?? '',
        'event_ticket_price' => floatval($_POST['event_ticket_price'] ?? 0),
        'currency'           => strtoupper($_POST['currency'] ?? 'KES'),
    ];
    file_put_contents(__DIR__ . '/config.json', json_encode($cfg, JSON_PRETTY_PRINT));
    echo json_encode(['success' => true, 'config' => $cfg]);
    exit;
}

// ── 9. GET EVENT CONFIG (public) ──────────────────────────────────
elseif ($action === 'get_event_config') {
    echo json_encode(['success' => true, 'config' => getEventConfig()]);
    exit;
}

else {
    echo json_encode(['success' => false, 'message' => 'Invalid action.']);
}
?>
