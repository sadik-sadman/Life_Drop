<?php
require_once dirname(__DIR__) . '/includes/db.php';

echo "Checking Complaints table...\n";

$sql = "SELECT count(*) as count FROM Complaints";
$stmt = sqlsrv_query($conn, $sql);

if ($stmt === false) {
    echo "Error querying Complaints table:\n";
    if (($errors = sqlsrv_errors()) != null) {
        foreach ($errors as $error) {
            echo "SQLSTATE: " . $error['SQLSTATE'] . "\n";
            echo "code: " . $error['code'] . "\n";
            echo "message: " . $error['message'] . "\n";
        }
    }
} else {
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    echo "Total rows in Complaints: " . $row['count'] . "\n";

    // Fetch some data if exists
    if ($row['count'] > 0) {
        $sql_all = "SELECT * FROM Complaints";
        $stmt_all = sqlsrv_query($conn, $sql_all);
        echo "Data:\n";
        while ($r = sqlsrv_fetch_array($stmt_all, SQLSRV_FETCH_ASSOC)) {
            print_r($r);
        }
    }
}
?>
