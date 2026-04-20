<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../db/database.php';
require_once __DIR__ . '/../config.php';

$db = Database::getInstance()->getPDO();
$trucks = $db->query("SELECT * FROM trucks")->fetchAll();
$results = [];

foreach ($trucks as $truck) {
    $lastStmt = $db->prepare("SELECT psi_value FROM sensor_readings WHERE spot_id=? ORDER BY recorded_at DESC LIMIT 1");
    $lastStmt->execute([$truck['spot_id']]);
    $last = $lastStmt->fetchColumn();

    if ($last === false) {
        $psi = round(rand(280, 380) / 10, 2); // 28-38 PSI
    } else {
        $change = (rand(-25, 25) / 100); // ±0.25 PSI normal
        // 8% chance of simulated fraud
        if (rand(1, 13) === 1) {
            $change = -(rand(60, 140) / 10); // 6-14 PSI drop
        }
        $psi = round(max(0, $last + $change), 2);
    }

    $db->prepare("INSERT INTO sensor_readings (spot_id, field_id, psi_value) VALUES (?,?,?)")
       ->execute([$truck['spot_id'], $truck['field_id'], $psi]);
    $db->prepare("UPDATE trucks SET last_seen=datetime('now') WHERE spot_id=?")
       ->execute([$truck['spot_id']]);

    // Fraud detection
    $rStmt = $db->prepare("SELECT psi_value FROM sensor_readings WHERE spot_id=? ORDER BY recorded_at DESC LIMIT ?");
    $rStmt->execute([$truck['spot_id'], FRAUD_CHECK_READINGS + 1]);
    $readings = $rStmt->fetchAll(PDO::FETCH_COLUMN);

    if (count($readings) >= 3) {
        $current  = $readings[0];
        $baseline = max(array_slice($readings, 2));
        $drop = $baseline - $current;
        if ($drop >= FRAUD_THRESHOLD_PSI) {
            $rc = $db->prepare("SELECT id FROM alerts WHERE spot_id=? AND created_at >= datetime('now','-300 seconds')");
            $rc->execute([$truck['spot_id']]);
            if (!$rc->fetch()) {
                $vol = round($drop * 15, 1);
                $db->prepare("INSERT INTO alerts (spot_id,driver_name,truck_number,psi_before,psi_after,psi_drop,volume_estimate,description) VALUES (?,?,?,?,?,?,?,?)")
                   ->execute([$truck['spot_id'], $truck['driver_name'], $truck['truck_number'], round($baseline,2), round($current,2), round($drop,2), $vol, "Penurunan tekanan mendadak: " . round($baseline,1) . " PSI → " . round($current,1) . " PSI (selisih: " . round($drop,1) . " PSI)"]);
                $db->prepare("UPDATE trucks SET status='alert' WHERE spot_id=?")->execute([$truck['spot_id']]);
            }
        }
    }
    $results[] = ['spot_id'=>$truck['spot_id'], 'driver'=>$truck['driver_name'], 'psi'=>$psi];
}
echo json_encode(['success'=>true,'data'=>$results]);
