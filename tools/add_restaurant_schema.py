"""Agrega las tablas de restaurante (personal, mesas, cuentas y comandas) a schema.sql y las cuentas de prueba a migrate.php."""
from pathlib import Path

PUB = Path(__file__).resolve().parent.parent / "public" / "app"

SQL = """
CREATE TABLE IF NOT EXISTS staff (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  pass_hash VARCHAR(255) NOT NULL,
  role VARCHAR(12) NOT NULL DEFAULT 'mesero',
  active TINYINT(1) NOT NULL DEFAULT 1,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dining_tables (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  label VARCHAR(40) NOT NULL,
  token CHAR(16) NOT NULL UNIQUE,
  sort_order INT NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bills (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  table_id INT UNSIGNED NOT NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'abierta',
  method VARCHAR(12) NOT NULL DEFAULT '',
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  requested_at DATETIME NULL,
  pey_link_id VARCHAR(40) NULL,
  pey_url VARCHAR(500) NULL,
  pey_amount DECIMAL(10,2) NULL,
  opened_at DATETIME NOT NULL,
  paid_at DATETIME NULL,
  closed_by INT UNSIGNED NULL,
  KEY idx_table_status (table_id, status),
  KEY idx_pey (pey_link_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comandas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  bill_id INT UNSIGNED NOT NULL,
  table_id INT UNSIGNED NOT NULL,
  source VARCHAR(10) NOT NULL DEFAULT 'mesero',
  staff_id INT UNSIGNED NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'nueva',
  notes VARCHAR(300) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY idx_status (status, created_at),
  KEY idx_bill (bill_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS comanda_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  comanda_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  option_text VARCHAR(160) NOT NULL DEFAULT '',
  note VARCHAR(300) NOT NULL DEFAULT '',
  unit_price DECIMAL(10,2) NOT NULL,
  qty INT NOT NULL,
  KEY idx_comanda (comanda_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""
p = PUB / "schema.sql"
s = p.read_text(encoding="utf-8")
if "CREATE TABLE IF NOT EXISTS staff" not in s:
    p.write_text(s.rstrip() + "\n" + SQL, encoding="utf-8", newline="\n")

SEED = r"""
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
"""
p = PUB / "migrate.php"
s = p.read_text(encoding="utf-8")
if "dining_tables" not in s:
    s = s.replace('echo "Migración terminada.\\n";', SEED + 'echo "Migración terminada.\\n";')
    p.write_text(s, encoding="utf-8", newline="\n")
print("ok")
