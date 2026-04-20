<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
require_once __DIR__ . '/../db/database.php';

$db = Database::getInstance()->getPDO();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'), true);
    $id     = intval($body['alert_id'] ?? 0);
    $action = in_array($body['action']??'', ['diproses','selesai']) ? $body['action'] : 'diproses';
    if ($id) {
        $db->prepare("UPDATE alerts SET status=? WHERE id=?")->execute([$action, $id]);
        if ($action === 'selesai') {
            $a = $db->prepare("SELECT spot_id FROM alerts WHERE id=?");
            $a->execute([$id]); $row = $a->fetch();
            if ($row) $db->prepare("UPDATE trucks SET status='normal' WHERE spot_id=?")->execute([$row['spot_id']]);
        }
        echo json_encode(['success'=>true]);
    } else { echo json_encode(['error'=>'Invalid ID']); }
} else {
    $page  = max(1, intval($_GET['page']??1));
    $limit = 20; $offset = ($page-1)*$limit;
    $status = $_GET['status'] ?? null;
    if ($status && in_array($status, ['baru','diproses','selesai'])) {
        $s = $db->prepare("SELECT * FROM alerts WHERE status=? ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $s->execute([$status, $limit, $offset]);
    } else {
        $s = $db->prepare("SELECT * FROM alerts ORDER BY created_at DESC LIMIT ? OFFSET ?");
        $s->execute([$limit, $offset]);
    }
    $total = $db->query("SELECT COUNT(*) FROM alerts")->fetchColumn();
    echo json_encode(['alerts'=>$s->fetchAll(),'total'=>(int)$total,'page'=>$page,'limit'=>$limit]);
}
