<?php
require_once dirname(__DIR__) . '/includes/db.php';
header('Content-Type: text/plain');

echo "--- Searching for 'Tejgaon' in Upazilas ---\n";
$sql = "SELECT * FROM Upazilas WHERE Name LIKE '%Tejgaon%'";
$stmt = query($conn, $sql);
while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
    echo "ID: " . $row['Id'] . ", Name: [" . $row['Name'] . "], DistrictId: " . $row['DistrictId'] . "\n";
}

echo "\n--- Exact match check for 'Tejgaon' ---\n";
$sql2 = "SELECT COUNT(*) as cnt FROM Upazilas WHERE Name = 'Tejgaon'";
$stmt2 = query($conn, $sql2);
$row2 = sqlsrv_fetch_array($stmt2, SQLSRV_FETCH_ASSOC);
echo "Exact matches: " . $row2['cnt'] . "\n";

echo "\n--- User Upazila check ---\n";
$sql3 = "SELECT DISTINCT Upazila FROM Users WHERE Upazila LIKE '%Tejgaon%'";
$stmt3 = query($conn, $sql3);
while ($row3 = sqlsrv_fetch_array($stmt3, SQLSRV_FETCH_ASSOC)) {
    echo "User Upazila: [" . $row3['Upazila'] . "]\n";
}
?>
