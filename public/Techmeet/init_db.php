<?php
try {
    $db = new SQLite3(__DIR__ . '/database.sqlite');
    $db->exec('CREATE TABLE IF NOT EXISTS confirmations (
        id INTEGER PRIMARY KEY AUTOINCREMENT, 
        phone TEXT, 
        name TEXT, 
        payment_ref TEXT, 
        status TEXT, 
        is_downloaded INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )');
    
    // Check if column exists, add if not
    $cols = $db->query("PRAGMA table_info(confirmations)");
    $existing = [];
    while ($col = $cols->fetchArray()) {
        $existing[] = $col['name'];
    }

    $toAdd = [
        'email'            => 'TEXT',
        'payment_provider' => "TEXT DEFAULT 'iotech'",
        'amount_paid'      => 'REAL DEFAULT 0.00',
        'is_downloaded'    => 'INTEGER DEFAULT 0',
        'status'           => "TEXT DEFAULT 'pending'",
    ];

    foreach ($toAdd as $colName => $colDef) {
        if (!in_array($colName, $existing)) {
            $db->exec("ALTER TABLE confirmations ADD COLUMN $colName $colDef");
            echo "Added column: $colName\n";
        }
    }

    echo "Database initialized successfully.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
