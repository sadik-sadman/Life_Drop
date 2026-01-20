<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
$serverName = "SADIK\\SQLEXPRESS"; 
$connectionOptions = array(
    "Database" => "LifeDropDB",   
);

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die(print_r(sqlsrv_errors(), true));
}

function query($conn, $sql, $params = [])
{
    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    return $stmt;
}
?>