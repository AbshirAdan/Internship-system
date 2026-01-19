<?php
require_once '../../includes/auth_check.php';
requireRole('company');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$report_id = $_POST['report_id'] ?? null;
$action = $_POST['action'] ?? 'create';
$student_internship = $_POST['student_internship'] ?? '';
$report_period = $_POST['report_period'] ?? '';
$tasks_completed = $_POST['tasks_completed'] ?? '';
$skills_gained = $_POST['skills_gained'] ?? '';
$work_quality = (int)($_POST['work_quality'] ?? 0);
$communication = (int)($_POST['communication'] ?? 0);
$punctuality = (int)($_POST['punctuality'] ?? 0);
$overall_status = $_POST['overall_status'] ?? '';
$supervisor_feedback = $_POST['supervisor_feedback'] ?? '';

if (empty($student_internship) || empty($report_period) || empty($tasks_completed) || empty($overall_status)) {
    echo json_encode(['success' => false, 'message' => 'All required fields must be filled.']);
    exit();
}

// Split student_id and internship_id
$parts = explode('|', $student_internship);
if (count($parts) !== 2) {
    echo json_encode(['success' => false, 'message' => 'Invalid student/internship selection.']);
    exit();
}
$student_id = (int)$parts[0];
$internship_id = (int)$parts[1];

try {
    // Security check: Ensure the internship belongs to this company
    $stmt = $pdo->prepare("SELECT id FROM internships WHERE id = ? AND company_id = ?");
    $stmt->execute([$internship_id, $user_info['id']]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized internship access.']);
        exit();
    }

    if ($action === 'create') {
        $stmt = $pdo->prepare("
            INSERT INTO progress_reports 
            (company_id, student_id, internship_id, report_period, tasks_completed, skills_gained, work_quality, communication, punctuality, overall_status, supervisor_feedback)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $user_info['id'], $student_id, $internship_id, $report_period, $tasks_completed, $skills_gained, $work_quality, $communication, $punctuality, $overall_status, $supervisor_feedback
        ]);
        echo json_encode(['success' => true, 'message' => 'Report created successfully.']);
    } elseif ($action === 'update' && $report_id) {
        // Security check for update: Ensure the report belongs to this company
        $stmt = $pdo->prepare("SELECT id FROM progress_reports WHERE id = ? AND company_id = ?");
        $stmt->execute([$report_id, $user_info['id']]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized report access.']);
            exit();
        }

        $stmt = $pdo->prepare("
            UPDATE progress_reports 
            SET report_period = ?, tasks_completed = ?, skills_gained = ?, work_quality = ?, communication = ?, punctuality = ?, overall_status = ?, supervisor_feedback = ?, updated_at = CURRENT_TIMESTAMP
            WHERE id = ? AND company_id = ?
        ");
        $stmt->execute([
            $report_period, $tasks_completed, $skills_gained, $work_quality, $communication, $punctuality, $overall_status, $supervisor_feedback, $report_id, $user_info['id']
        ]);
        echo json_encode(['success' => true, 'message' => 'Report updated successfully.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action or missing report ID.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
