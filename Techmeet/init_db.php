<?php
// Run this once via browser: http://yourdomain.com/Techmeet/init_db.php
try {
    $db = new SQLite3('database.sqlite');
    $db->exec("CREATE TABLE IF NOT EXISTS confirmations (
        id               INTEGER PRIMARY KEY AUTOINCREMENT,
        phone            TEXT,
        name             TEXT,
        email            TEXT,
        payment_ref      TEXT,
        payment_provider TEXT DEFAULT 'iotech',
        amount_paid      REAL DEFAULT 0.00,
        status           TEXT DEFAULT 'pending',
        is_downloaded    INTEGER DEFAULT 0,
        created_at       DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Safe column additions for existing installs
    $cols = $db->query("PRAGMA table_info(confirmations)");
    $existing = [];
    while ($c = $cols->fetchArray()) { $existing[] = $c['name']; }

    $toAdd = [
        'email'            => 'TEXT',
        'payment_provider' => "TEXT DEFAULT 'iotech'",
        'amount_paid'      => 'REAL DEFAULT 0.00',
        'is_downloaded'    => 'INTEGER DEFAULT 0',
        'status'           => "TEXT DEFAULT 'pending'",
    ];
    foreach ($toAdd as $col => $def) {
        if (!in_array($col, $existing)) {
            $db->exec("ALTER TABLE confirmations ADD COLUMN $col $def");
            echo "Added column: $col<br>";
        }
    }

    echo "<strong style='color:green'>✓ Database initialized successfully.</strong><br>";
    echo "All required columns are present.";
} catch (Exception $e) {
    echo "<strong style='color:red'>Error: " . $e->getMessage() . "</strong>";
}
?>
