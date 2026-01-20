<?php
require_once dirname(__DIR__) . '/includes/db.php';
header('Content-Type: text/plain');

echo "--- Registered Users (Top 10) ---\n";
$sql = "SELECT TOP 10 FullName, Division, District, Upazila, IsAvailable, LastDonationDate FROM Users";
$stmt = query($conn, $sql);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
}
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    echo "Name: {$row['FullName']}, Div: [{$row['Division']}], Dist: [{$row['District']}], Upz: [{$row['Upazila']}], Avail: {$row['IsAvailable']}, Last: " . ($row['LastDonationDate'] ? "Date" : "Null") . "\n";
}

echo "\n--- Reference Data (Sample) ---\n";
$sqlD = "SELECT TOP 3 Name FROM Districts ORDER BY Name";
$stmtD = query($conn, $sqlD);
while ($r = sqlsrv_fetch_array($stmtD))
    echo "Ref Dist: " . $r['Name'] . "\n";
?>
