<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../db/database.php';
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); echo json_encode(['error'=>'Method not allowed']); exit;
}
$body = json_decode(file_get_contents('php://input'), true);
if (!$body || !isset($body['psi']) || !isset($body['spot_id'])) {
    http_response_code(400); echo json_encode(['error'=>'Invalid payload']); exit;
}
$psi     = floatval($body['psi']);
$spot_id = $body['spot_id'];
$field_id= $body['field_id'] ?? 'rtu';
$db = Database::getInstance()->getPDO();

$db->prepare("INSERT INTO sensor_readings (spot_id, field_id, psi_value) VALUES (?,?,?)")
   ->execute([$spot_id, $field_id, $psi]);
$db->prepare("UPDATE trucks SET last_seen = datetime('now'), status = CASE WHEN status='alert' THEN 'alert' ELSE 'normal' END WHERE spot_id=?")
   ->execute([$spot_id]);

// Fraud detection
$stmt = $db->prepare("SELECT psi_value FROM sensor_readings WHERE spot_id=? ORDER BY recorded_at DESC LIMIT ?");
$stmt->execute([$spot_id, FRAUD_CHECK_READINGS + 1]);
$readings = $stmt->fetchAll(PDO::FETCH_COLUMN);
$alertCreated = false;

if (count($readings) >= 3) {
    $current  = $readings[0];
    $baseline = max(array_slice($readings, 2));
    $drop = $baseline - $current;
    if ($drop >= FRAUD_THRESHOLD_PSI) {
        $recent = $db->prepare("SELECT id FROM alerts WHERE spot_id=? AND created_at >= datetime('now','-300 seconds')");
        $recent->execute([$spot_id]);
        if (!$recent->fetch()) {
            $truck = $db->prepare("SELECT * FROM trucks WHERE spot_id=?");
            $truck->execute([$spot_id]);
            $t = $truck->fetch();
            $vol = round($drop * 15, 1);
            $db->prepare("INSERT INTO alerts (spot_id,driver_name,truck_number,psi_before,psi_after,psi_drop,volume_estimate,description) VALUES (?,?,?,?,?,?,?,?)")
               ->execute([$spot_id, $t['driver_name']??'Unknown', $t['truck_number']??'Unknown', $baseline, $current, round($drop,2), $vol, "Penurunan tekanan mendadak: {$baseline} PSI → {$current} PSI"]);
            $db->prepare("UPDATE trucks SET status='alert' WHERE spot_id=?")->execute([$spot_id]);
            $alertCreated = true;
        }
    }
}
echo json_encode(['success'=>true,'psi'=>$psi,'alert'=>$alertCreated]);
