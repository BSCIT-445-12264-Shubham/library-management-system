<?php
// admin/get_student.php — AJAX: student info lookup
require_once 'includes/config.php';
admin_auth();

header('Content-Type: application/json');

$sid  = strtoupper(trim($_GET['student_id'] ?? ''));
if (!$sid) { echo json_encode(['found'=>false]); exit; }

$stmt = $pdo->prepare("SELECT * FROM tblstudents WHERE student_id=? AND status=1");
$stmt->execute([$sid]);
$stu = $stmt->fetch();

if (!$stu) { echo json_encode(['found'=>false]); exit; }

$issueCount = $pdo->prepare("SELECT COUNT(*) FROM tblissuedbookdetails WHERE student_id=? AND return_status=0");
$issueCount->execute([$sid]);

echo json_encode([
    'found'        => true,
    'name'         => $stu->full_name,
    'email'        => $stu->email,
    'mobile'       => $stu->mobile,
    'active_issues'=> (int)$issueCount->fetchColumn(),
]);
