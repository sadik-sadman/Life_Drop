<?php
require_once dirname(__DIR__) . '/includes/db.php';

$sql = "
IF NOT EXISTS (SELECT * FROM sysobjects WHERE name='ContactRequests' and xtype='U')
BEGIN
    CREATE TABLE ContactRequests (
        Id BIGINT IDENTITY(1,1) PRIMARY KEY,
        RequesterId BIGINT NOT NULL,
        DonorId BIGINT NOT NULL,
        Status NVARCHAR(20) DEFAULT 'Pending', -- 'Pending', 'Approved', 'Rejected', 'Expired'
        RequestDate DATETIME DEFAULT GETDATE(),
        ApprovedUntil DATETIME NULL, -- Populated when Approved
        FOREIGN KEY (RequesterId) REFERENCES Users(Id),
        FOREIGN KEY (DonorId) REFERENCES Users(Id)
    );
    PRINT 'Table ContactRequests created successfully.';
END
ELSE
BEGIN
    PRINT 'Table ContactRequests already exists.';
END
";

$stmt = sqlsrv_query($conn, $sql);
if ($stmt === false) {
    die(print_r(sqlsrv_errors(), true));
} else {
    echo "Database setup completed successfully.";
}
?>
