<?php
require_once __DIR__ . '/../config.php';

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        $dir = dirname(DB_PATH);
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $this->pdo = new PDO('sqlite:' . DB_PATH);
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->initTables();
    }

    public static function getInstance() {
        if (!self::$instance) self::$instance = new self();
        return self::$instance;
    }

    public function getPDO() { return $this->pdo; }

    private function initTables() {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS trucks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                driver_name TEXT NOT NULL,
                truck_number TEXT NOT NULL,
                spot_id TEXT UNIQUE NOT NULL,
                field_id TEXT NOT NULL,
                route TEXT,
                status TEXT DEFAULT 'normal',
                last_seen DATETIME
            );
            CREATE TABLE IF NOT EXISTS sensor_readings (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                spot_id TEXT NOT NULL,
                field_id TEXT NOT NULL,
                psi_value REAL NOT NULL,
                recorded_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
            CREATE TABLE IF NOT EXISTS alerts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                spot_id TEXT NOT NULL,
                driver_name TEXT,
                truck_number TEXT,
                alert_type TEXT DEFAULT 'penurunan_tekanan',
                psi_before REAL,
                psi_after REAL,
                psi_drop REAL,
                volume_estimate REAL,
                description TEXT,
                status TEXT DEFAULT 'baru',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $count = $this->pdo->query("SELECT COUNT(*) FROM trucks")->fetchColumn();
        if ($count == 0) {
            $trucks = [
                ['Budi Santoso',    'BM 1234 AB', 'rtu1', 'rtu', 'Dumai → Pekanbaru'],
                ['Ahmad Fauzi',     'BM 5678 CD', 'rtu2', 'rtu', 'Pekanbaru → Rengat'],
                ['Dedi Kurniawan',  'BM 9012 EF', 'rtu3', 'rtu', 'Siak → Bangkinang'],
                ['Rudi Hermawan',   'BM 3456 GH', 'rtu4', 'rtu', 'Minas → Pangkalan Kerinci'],
                ['Eko Prasetyo',    'BM 7890 IJ', 'rtu5', 'rtu', 'Lirik → Tembilahan'],
            ];
            $stmt = $this->pdo->prepare(
                "INSERT INTO trucks (driver_name, truck_number, spot_id, field_id, route, status, last_seen)
                 VALUES (?, ?, ?, ?, ?, 'normal', datetime('now'))"
            );
            foreach ($trucks as $t) $stmt->execute($t);
        }
    }
}
