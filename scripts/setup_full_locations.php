<?php
require_once dirname(__DIR__) . '/includes/db.php';

set_time_limit(300);

echo "Starting Database Setup...<br>";

$tables = ['Upazilas', 'Districts', 'Divisions'];
foreach ($tables as $table) {
    $checkSql = "SELECT * FROM sysobjects WHERE name='$table' and xtype='U'";
    $stmtCheck = sqlsrv_query($conn, $checkSql);
    if ($stmtCheck && sqlsrv_has_rows($stmtCheck)) {
        $dropSql = "DROP TABLE $table";
        $stmtDrop = sqlsrv_query($conn, $dropSql);
        if ($stmtDrop) {
            echo "Dropped table $table.<br>";
        } else {
            echo "Error dropping table $table: " . print_r(sqlsrv_errors(), true) . "<br>";
            exit; 
        }
    }
}

$sqlDiv = "CREATE TABLE Divisions (
    Id INT PRIMARY KEY,
    Name NVARCHAR(100) NOT NULL,
    BnName NVARCHAR(100) NULL,
    Url NVARCHAR(255) NULL
)";
if (sqlsrv_query($conn, $sqlDiv))
    echo "Created table Divisions.<br>";
else
    echo "Error creating Divisions: " . print_r(sqlsrv_errors(), true) . "<br>";

$sqlDist = "CREATE TABLE Districts (
    Id INT PRIMARY KEY,
    DivisionId INT NOT NULL,
    Name NVARCHAR(100) NOT NULL,
    BnName NVARCHAR(100) NULL,
    Lat NVARCHAR(50) NULL,
    Lon NVARCHAR(50) NULL,
    Url NVARCHAR(255) NULL,
    FOREIGN KEY (DivisionId) REFERENCES Divisions(Id)
)";
if (sqlsrv_query($conn, $sqlDist))
    echo "Created table Districts.<br>";
else
    echo "Error creating Districts: " . print_r(sqlsrv_errors(), true) . "<br>";

$sqlUpz = "CREATE TABLE Upazilas (
    Id INT PRIMARY KEY,
    DistrictId INT NOT NULL,
    Name NVARCHAR(100) NOT NULL,
    BnName NVARCHAR(100) NULL,
    Url NVARCHAR(255) NULL,
    FOREIGN KEY (DistrictId) REFERENCES Districts(Id)
)";
if (sqlsrv_query($conn, $sqlUpz))
    echo "Created table Upazilas.<br>";
else
    echo "Error creating Upazilas: " . print_r(sqlsrv_errors(), true) . "<br>";

function getTableData($filename)
{
    echo "Reading $filename...<br>";
    $json = file_get_contents(__DIR__ . '/' . $filename);
    if ($json === false) {
        echo "Error reading $filename<br>";
        return [];
    }
    $data = json_decode($json, true);
    if ($data === null) {
        echo "Error decoding JSON from $filename<br>";
        return [];
    }

    foreach ($data as $item) {
        if (isset($item['type']) && $item['type'] === 'table') {
            return $item['data'] ?? [];
        }
    }
    return [];
}

$divs = getTableData('divisions.json');
echo "Importing " . count($divs) . " Divisions...<br>";
foreach ($divs as $d) {
    $sql = "INSERT INTO Divisions (Id, Name, BnName, Url) VALUES (?, ?, ?, ?)";
    $params = [$d['id'], $d['name'], $d['bn_name'], $d['url']];
    if (!sqlsrv_query($conn, $sql, $params)) {
        echo "Error inserting Division {$d['name']}: " . print_r(sqlsrv_errors(), true) . "<br>";
    }
}

$dists = getTableData('districts.json');
echo "Importing " . count($dists) . " Districts...<br>";
foreach ($dists as $d) {
    $sql = "INSERT INTO Districts (Id, DivisionId, Name, BnName, Lat, Lon, Url) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $params = [$d['id'], $d['division_id'], $d['name'], $d['bn_name'], $d['lat'], $d['lon'], $d['url']];
    if (!sqlsrv_query($conn, $sql, $params)) {
        echo "Error inserting District {$d['name']}: " . print_r(sqlsrv_errors(), true) . "<br>";
    }
}

$upzs = getTableData('upazilas.json');
echo "Importing " . count($upzs) . " Upazilas...<br>";
$count = 0;
foreach ($upzs as $d) {
    $sql = "INSERT INTO Upazilas (Id, DistrictId, Name, BnName, Url) VALUES (?, ?, ?, ?, ?)";
    $params = [$d['id'], $d['district_id'], $d['name'], $d['bn_name'], $d['url']];
    if (!sqlsrv_query($conn, $sql, $params)) {
        echo "Error inserting Upazila {$d['name']}: " . print_r(sqlsrv_errors(), true) . "<br>";
    }
    $count++;
}
echo "Done! Imported $count Upazilas.<br>";
?>
