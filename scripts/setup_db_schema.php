<?php
require_once __DIR__ . '/../includes/db.php';

function executeSQL($conn, $sql, $tableName)
{
    if (!$conn) {
        die("Database connection failed.\n");
    }

    // Checking if table exists
    $checkSql = "SELECT * FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = '$tableName'";
    $stmt = sqlsrv_query($conn, $checkSql);
    if ($stmt && sqlsrv_has_rows($stmt)) {
        echo "Table '$tableName' already exists.\n";
        return;
    }

    $stmt = sqlsrv_query($conn, $sql);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        echo "Error creating table '$tableName': " . $errors[0]['message'] . "\n";
    } else {
        echo "Table '$tableName' created successfully.\n";
    }
}

// Create ContactRequests Table
$sqlContactRequests = "
CREATE TABLE ContactRequests (
    Id BIGINT IDENTITY(1,1) PRIMARY KEY,
    RequesterId BIGINT NOT NULL,
    DonorId BIGINT NOT NULL,
    Status NVARCHAR(20) DEFAULT 'Pending',
    RequestDate DATETIME DEFAULT GETDATE(),
    ApprovedUntil DATETIME NULL,
    FOREIGN KEY (RequesterId) REFERENCES Users(Id),
    FOREIGN KEY (DonorId) REFERENCES Users(Id)
);
";
executeSQL($conn, $sqlContactRequests, 'ContactRequests');

// Create Complaints Table
$sqlComplaints = "
CREATE TABLE Complaints (
    Id BIGINT IDENTITY(1,1) PRIMARY KEY,
    ComplainerId BIGINT NOT NULL,
    AccusedId BIGINT NULL,
    Description NVARCHAR(MAX) NOT NULL,
    ImageProof NVARCHAR(255) NULL,
    Status NVARCHAR(20) DEFAULT 'Pending',
    CreatedAt DATETIME DEFAULT GETDATE(),
    FOREIGN KEY (ComplainerId) REFERENCES Users(Id),
    FOREIGN KEY (AccusedId) REFERENCES Users(Id)
);
";
executeSQL($conn, $sqlComplaints, 'Complaints');

echo "Database schema setup completed.\n";
?>
