<?php
require_once dirname(__DIR__) . '/includes/db.php';
header('Content-Type: text/plain');

echo "--- Fixing Upazilas Table (Adding Tejgaon) ---\n";

$sqlMax = "SELECT MAX(Id) as maxid FROM Upazilas";
$stmtMax = query($conn, $sqlMax);
$rowMax = sqlsrv_fetch_array($stmtMax, SQLSRV_FETCH_ASSOC);
$nextId = ($rowMax['maxid'] ?? 4000) + 1; 

$upazilaName = "Tejgaon";
$districtId = 47; 

$sqlCheck = "SELECT Id FROM Upazilas WHERE Name = ?";
$stmtCheck = query($conn, $sqlCheck, [$upazilaName]);

if (sqlsrv_has_rows($stmtCheck)) {
    echo "Upazila '$upazilaName' already exists.\n";
} else {
    $sqlInsert = "INSERT INTO Upazilas (Id, DistrictId, Name) VALUES (?, ?, ?)";
    if (sqlsrv_query($conn, $sqlInsert, [$nextId, $districtId, $upazilaName])) {
        echo "Successfully added '$upazilaName' (ID: $nextId) to Upazilas table.\n";
    } else {
        echo "Error adding '$upazilaName':\n";
        print_r(sqlsrv_errors());
    }
}
?>
