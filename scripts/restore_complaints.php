<?php
require_once dirname(__DIR__) . '/includes/db.php';

echo "<h2>Complaints Table Status</h2>";

// Checking if table exists
$checkTable = "SELECT * FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = 'Complaints'";
$stmt = query($conn, $checkTable);
if (sqlsrv_has_rows($stmt)) {
    echo "<p style='color:green'>Table 'Complaints' exists.</p>";

    // Counting rows
    $countSql = "SELECT COUNT(*) as c FROM Complaints";
    $stmtCount = query($conn, $countSql);
    $row = sqlsrv_fetch_array($stmtCount, SQLSRV_FETCH_ASSOC);
    echo "<p>Total Rows: <strong>" . $row['c'] . "</strong></p>";

    if ($row['c'] == 0) {
        echo "<p style='color:orange'>The table is empty.</p>";
    } else {
        echo "<table border='1' cellpadding='5'><tr><th>Id</th><th>Description</th><th>Status</th></tr>";
        $dataSql = "SELECT TOP 10 * FROM Complaints ORDER BY Id DESC";
        $stmtData = query($conn, $dataSql);
        while ($r = sqlsrv_fetch_array($stmtData, SQLSRV_FETCH_ASSOC)) {
            echo "<tr>";
            echo "<td>" . $r['Id'] . "</td>";
            echo "<td>" . (isset($r['Description']) ? htmlspecialchars($r['Description']) : '') . "</td>";
            echo "<td>" . (isset($r['Status']) ? $r['Status'] : '') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }

} else {
    echo "<p style='color:red'>Table 'Complaints' DOES NOT exist.</p>";
    echo "<p>Attempting to create it...</p>";

    $createSql = "
    CREATE TABLE Complaints (
        Id BIGINT IDENTITY(1,1) PRIMARY KEY,
        ComplainerId BIGINT,
        AccusedId BIGINT,
        Description NVARCHAR(MAX),
        Status NVARCHAR(20) DEFAULT 'Pending',
        CreatedAt DATETIME DEFAULT GETDATE()
    );";

    $stmtCreate = sqlsrv_query($conn, $createSql);
    if ($stmtCreate) {
        echo "<p style='color:green'>Table 'Complaints' created successfully!</p>";
    } else {
        echo "<p style='color:red'>Failed to create table.</p>";
        print_r(sqlsrv_errors());
    }
}
?>
