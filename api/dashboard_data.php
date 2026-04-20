<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../db/database.php';

$db = Database::getInstance()->getPDO();

$totalTrucks  = $db->query("SELECT COUNT(*) FROM trucks")->fetchColumn();
$alertToday   = $db->query("SELECT COUNT(*) FROM alerts WHERE DATE(created_at)=DATE('now')")->fetchColumn();
$alertTrucks  = $db->query("SELECT COUNT(*) FROM trucks WHERE status='alert'")->fetchColumn();
$normalTrucks = $db->query("SELECT COUNT(*) FROM trucks WHERE status='normal'")->fetchColumn();
$totalAlerts  = $db->query("SELECT COUNT(*) FROM alerts")->fetchColumn();
$volHilang    = $db->query("SELECT COALESCE(SUM(volume_estimate),0) FROM alerts WHERE DATE(created_at)=DATE('now')")->fetchColumn();

$trucks = $db->query("
    SELECT t.*,
           (SELECT psi_value FROM sensor_readings WHERE spot_id=t.spot_id ORDER BY recorded_at DESC LIMIT 1) as last_psi,
           (SELECT recorded_at FROM sensor_readings WHERE spot_id=t.spot_id ORDER BY recorded_at DESC LIMIT 1) as last_reading_time
    FROM trucks t ORDER BY CASE t.status WHEN 'alert' THEN 0 WHEN 'offline' THEN 1 ELSE 2 END, t.driver_name
")->fetchAll();

$recentAlerts = $db->query("SELECT * FROM alerts ORDER BY created_at DESC LIMIT 10")->fetchAll();

// Chart: PSI last 30 readings per truck
$chartData = [];
foreach ($trucks as $truck) {
    $s = $db->prepare("SELECT psi_value, strftime('%H:%i', recorded_at) as t FROM sensor_readings WHERE spot_id=? ORDER BY recorded_at DESC LIMIT 30");
    $s->execute([$truck['spot_id']]);
    $rows = array_reverse($s->fetchAll());
    $chartData[$truck['spot_id']] = $rows;
}

// Weekly alert count
$weeklyAlerts = $db->query("
    SELECT strftime('%w', created_at) as dow, COUNT(*) as cnt
    FROM alerts
    WHERE created_at >= datetime('now','-7 days')
    GROUP BY dow ORDER BY dow
")->fetchAll();

echo json_encode([
    'stats'         => [
        'total_trucks'  => (int)$totalTrucks,
        'alert_today'   => (int)$alertToday,
        'alert_trucks'  => (int)$alertTrucks,
        'normal_trucks' => (int)$normalTrucks,
        'total_alerts'  => (int)$totalAlerts,
        'vol_hilang'    => round((float)$volHilang, 1),
    ],
    'trucks'        => $trucks,
    'recent_alerts' => $recentAlerts,
    'chart_data'    => $chartData,
    'weekly_alerts' => $weeklyAlerts,
]);
