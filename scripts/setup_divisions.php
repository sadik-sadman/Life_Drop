<?php
require_once dirname(__DIR__) . '/includes/db.php';

$sqlCreateTable = "
IF NOT EXISTS (SELECT * FROM sysobjects WHERE name='Divisions' and xtype='U')
BEGIN
    CREATE TABLE Divisions (
        Id INT IDENTITY(1,1) PRIMARY KEY,
        Name NVARCHAR(100) NOT NULL UNIQUE
    );
    PRINT 'Table Divisions created.';
END
";
sqlsrv_query($conn, $sqlCreateTable);

$divisions = [
    'Dhaka',
    'Chattogram',
    'Rajshahi',
    'Khulna',
    'Barishal',
    'Sylhet',
    'Rangpur',
    'Mymensingh'
];

sqlsrv_query($conn, "TRUNCATE TABLE Divisions");

foreach ($divisions as $division) {
    $division = trim($division);
    if (empty($division))
        continue;

    $sql = "INSERT INTO Divisions (Name) VALUES (?)";
    $params = array($division);

    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        echo "Error inserting $division: " . print_r($errors, true) . "\n";
    }
}

echo "Successfully populated " . count($divisions) . " Divisions.";
?>
