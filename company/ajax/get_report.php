<?php
require_once '../../includes/auth_check.php';
requireRole('company');

header('Content-Type: application/json');

$id = $_GET['id'] ?? null;

if (!$id) {
    echo json_encode(['success' => false, 'message' => 'Missing report ID.']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM progress_reports WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $user_info['id']]);
    $report = $stmt->fetch();

    if ($report) {
        echo json_encode(['success' => true, 'report' => $report]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Report not found.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
