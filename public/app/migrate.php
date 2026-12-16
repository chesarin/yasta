<?php
declare(strict_types=1);
// Uso (solo por consola): php app/migrate.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__ . '/bootstrap.php';

$sql = file_get_contents(__DIR__ . '/schema.sql');
foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
    db()->exec($stmt);
}
// Columnas agregadas después de la primera versión
$addColumns = [
    'orders' => [
        'delivery_point' => "VARCHAR(160) NOT NULL DEFAULT '' AFTER notes",
        'delivery_details' => "VARCHAR(300) NOT NULL DEFAULT '' AFTER delivery_point",
        'google_sub' => "VARCHAR(64) NULL AFTER delivery_details",
        'reward_cookie' => "TINYINT(1) NOT NULL DEFAULT 0 AFTER google_sub",
        'reward_mini' => "TINYINT(1) NOT NULL DEFAULT 0 AFTER reward_cookie",
        'discount_pct' => "DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER reward_mini",
        'lang' => "CHAR(2) NOT NULL DEFAULT 'es' AFTER discount_pct",
        'codi_qr_id' => "VARCHAR(40) NULL",
        'codi_qr_string' => "TEXT NULL",
        'codi_expires_at' => "DATETIME NULL",
    ],
    'bills' => [
        'codi_qr_id' => "VARCHAR(40) NULL AFTER pey_amount",
        'codi_qr_string' => "TEXT NULL AFTER codi_qr_id",
        'codi_amount' => "DECIMAL(10,2) NULL AFTER codi_qr_string",
        'codi_expires_at' => "DATETIME NULL AFTER codi_amount",
    ],
    'products' => [
        'name_en' => "VARCHAR(120) NOT NULL DEFAULT '' AFTER description",
        'description_en' => "TEXT NULL AFTER name_en",
        'options_en' => "TEXT NULL AFTER options",
    ],
];
foreach ($addColumns as $table => $cols) {
    foreach ($cols as $col => $def) {
        $exists = (int)q('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$table, $col])->fetchColumn();
        if (!$exists) {
            db()->exec("ALTER TABLE `$table` ADD COLUMN `$col` $def");
            echo "Columna $table.$col agregada.\n";
        }
    }
}
$hasIdx = (int)q("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND INDEX_NAME = 'idx_email'")->fetchColumn();
if (!$hasIdx) { db()->exec('ALTER TABLE orders ADD KEY idx_email (customer_email)'); }
$hasIdx = (int)q("SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND INDEX_NAME = 'idx_google'")->fetchColumn();
if (!$hasIdx) { db()->exec('ALTER TABLE orders ADD KEY idx_google (google_sub)'); }
echo "Tablas listas.\n";

$now = now_str();

if ((int)q('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
    $products = require __DIR__ . '/menu_seed.php';
    $i = 0;
    foreach ($products as [$cat, $name, $desc, $price, $opts, $note, $img]) {
        $i += 10;
        q('INSERT INTO products (category, name, description, price, options, note_label, image, sort_order, created_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$cat, $name, $desc, $price, $opts, $note, $img, $i, $now, $now]);
    }
    echo "Carta cargada (" . count($products) . " productos).\n";
}

if ((int)q('SELECT COUNT(*) FROM recipes')->fetchColumn() === 0) {
    q('INSERT INTO recipes (title, yield_text, ingredients, steps, sort_order, updated_at) VALUES (?,?,?,?,?,?)', [
        'Receta de ejemplo (bórrala o edítala en el panel)', '1 porción',
        "Harina: 250 g\nMantequilla: 125 g\nAzúcar: 150 g\nHuevo: 2 piezas\nChocolate: 150 g",
        "Mezclar los ingredientes secos.\nIncorporar mantequilla y huevo.\nHornear a 180 °C por 12 minutos.",
        10, $now,
    ]);
    echo "Receta de ejemplo cargada.\n";
}

// ---- Restaurante: mesas y cuentas de personal de PRUEBA (solo si config 'demo_accounts' => true) ----
if ((int)q('SELECT COUNT(*) FROM dining_tables')->fetchColumn() === 0) {
    for ($i = 1; $i <= 8; $i++) {
        q('INSERT INTO dining_tables (label, token, sort_order) VALUES (?,?,?)', ["Mesa $i", bin2hex(random_bytes(8)), $i * 10]);
    }
    echo "8 mesas creadas.\n";
}
if (cfg('demo_accounts', false)) {
    $demo = [
        ['Mesero de prueba', 'mesero@logicacafe.test', 'Mesero2026!', 'mesero'],
        ['Cocina de prueba', 'cocina@logicacafe.test', 'Cocina2026!', 'cocina'],
        ['Admin de prueba', 'admin@logicacafe.test', 'Admin2026!', 'admin'],
    ];
    foreach ($demo as [$n, $m, $pw, $r]) {
        if (!(int)q('SELECT COUNT(*) FROM staff WHERE email = ?', [$m])->fetchColumn()) {
            q('INSERT INTO staff (name, email, pass_hash, role, is_demo, created_at) VALUES (?,?,?,?,1,?)', [$n, $m, password_hash($pw, PASSWORD_DEFAULT), $r, $now]);
            echo "Cuenta de prueba creada: $m\n";
        }
    }
}
echo "Migración terminada.\n";
