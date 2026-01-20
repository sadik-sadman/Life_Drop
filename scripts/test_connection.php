<?php
require_once dirname(__DIR__) . '/includes/db.php';

if ($conn) {
    echo "SUCCESS: Connected to database '" . $connectionOptions['Database'] . "' on '" . $serverName . "'.";
} else {
    echo "ERROR: Connection failed.\n";
    print_r(sqlsrv_errors());
}
?>
