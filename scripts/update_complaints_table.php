<?php
require_once dirname(__DIR__) . '/includes/db.php';

echo "<h2>Updating Complaints Table Schema</h2>";

$checkColumn = "SELECT * FROM INFORMATION_SCHEMA.COLUMNS 
                WHERE TABLE_NAME = 'Complaints' AND COLUMN_NAME = 'ImageProof'";
$stmt = sqlsrv_query($conn, $checkColumn);

if (sqlsrv_has_rows($stmt)) {
    echo "<p style='color:orange'>Column 'ImageProof' already exists in Complaints table.</p>";
} else {
    echo "<p>Adding 'ImageProof' column to Complaints table...</p>";

    $alterSql = "ALTER TABLE Complaints ADD ImageProof NVARCHAR(255) NULL";
    $stmtAlter = sqlsrv_query($conn, $alterSql);

    if ($stmtAlter) {
        echo "<p style='color:green'>✓ Column 'ImageProof' added successfully!</p>";
    } else {
        echo "<p style='color:red'>✗ Failed to add column.</p>";
        print_r(sqlsrv_errors());
    }
}

echo "<br><h3>Checking Foreign Key Constraints</h3>";

$checkFK1 = "SELECT * FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
             WHERE CONSTRAINT_NAME = 'FK_Complaints_Complainer'";
$stmtFK1 = sqlsrv_query($conn, $checkFK1);

if (!sqlsrv_has_rows($stmtFK1)) {
    echo "<p>Adding foreign key for ComplainerId...</p>";
    $fk1Sql = "ALTER TABLE Complaints 
               ADD CONSTRAINT FK_Complaints_Complainer 
               FOREIGN KEY (ComplainerId) REFERENCES Users(Id)";
    $stmtAddFK1 = sqlsrv_query($conn, $fk1Sql);

    if ($stmtAddFK1) {
        echo "<p style='color:green'>✓ ComplainerId foreign key added!</p>";
    } else {
        echo "<p style='color:orange'>⚠ Could not add ComplainerId FK (may already exist or have data issues)</p>";
    }
} else {
    echo "<p style='color:green'>✓ ComplainerId foreign key already exists.</p>";
}

$checkFK2 = "SELECT * FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
             WHERE CONSTRAINT_NAME = 'FK_Complaints_Accused'";
$stmtFK2 = sqlsrv_query($conn, $checkFK2);

if (!sqlsrv_has_rows($stmtFK2)) {
    echo "<p>Adding foreign key for AccusedId...</p>";
    $fk2Sql = "ALTER TABLE Complaints 
               ADD CONSTRAINT FK_Complaints_Accused 
               FOREIGN KEY (AccusedId) REFERENCES Users(Id)";
    $stmtAddFK2 = sqlsrv_query($conn, $fk2Sql);

    if ($stmtAddFK2) {
        echo "<p style='color:green'>✓ AccusedId foreign key added!</p>";
    } else {
        echo "<p style='color:orange'>⚠ Could not add AccusedId FK (may already exist or have data issues)</p>";
    }
} else {
    echo "<p style='color:green'>✓ AccusedId foreign key already exists.</p>";
}

echo "<br><h3>Final Table Structure</h3>";
$structureSql = "SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE 
                 FROM INFORMATION_SCHEMA.COLUMNS 
                 WHERE TABLE_NAME = 'Complaints' 
                 ORDER BY ORDINAL_POSITION";
$stmtStructure = sqlsrv_query($conn, $structureSql);

echo "<table border='1' cellpadding='8' style='border-collapse:collapse;'>";
echo "<tr><th>Column</th><th>Type</th><th>Max Length</th><th>Nullable</th></tr>";
while ($row = sqlsrv_fetch_array($stmtStructure, SQLSRV_FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td><strong>" . $row['COLUMN_NAME'] . "</strong></td>";
    echo "<td>" . $row['DATA_TYPE'] . "</td>";
    echo "<td>" . ($row['CHARACTER_MAXIMUM_LENGTH'] ?? 'N/A') . "</td>";
    echo "<td>" . $row['IS_NULLABLE'] . "</td>";
    echo "</tr>";
}
echo "</table>";

echo "<br><p style='color:green; font-weight:bold;'>✓ Database migration completed!</p>";
?>
