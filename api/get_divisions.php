<?php
require_once dirname(__DIR__) . '/includes/db.php';
header('Content-Type: application/json');

$sqlCheck = "SELECT * FROM sysobjects WHERE name='Divisions' and xtype='U'";
$stmtCheck = sqlsrv_query($conn, $sqlCheck);
if ($stmtCheck === false || !sqlsrv_has_rows($stmtCheck)) {
    echo json_encode([]);
    exit;
}

$sql = "SELECT Name FROM Divisions ORDER BY Name ASC";
$stmt = query($conn, $sql);
$data = [];
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    $data[] = $row['Name'];
}
echo json_encode($data);
?>
