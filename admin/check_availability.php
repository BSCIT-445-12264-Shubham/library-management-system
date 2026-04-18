<?php
// admin/check_availability.php — AJAX: check ISBN uniqueness
require_once 'includes/config.php';
admin_auth();

header('Content-Type: application/json');

$isbn   = trim($_POST['isbn'] ?? '');
$bookId = (int)($_POST['book_id'] ?? 0); // exclude current when editing

if (!$isbn) { echo json_encode(['available' => true]); exit; }

$stmt = $pdo->prepare("SELECT id FROM tblbooks WHERE isbn=?" . ($bookId ? " AND id!=?" : ""));
$params = [$isbn];
if ($bookId) $params[] = $bookId;
$stmt->execute($params);

echo json_encode(['available' => $stmt->rowCount() === 0]);
