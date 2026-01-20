<?php
require_once '../includes/db.php';

header('Content-Type: application/json');

$username = trim($_GET['username'] ?? '');

if (empty($username)) {
    echo json_encode(['available' => false, 'message' => 'Username is required']);
    exit;
}

$sql = "SELECT Id FROM Users WHERE Username = ?";
$stmt = query($conn, $sql, array($username));

if (sqlsrv_has_rows($stmt)) {
    echo json_encode(['available' => false]);
} else {
    echo json_encode(['available' => true]);
}
?>