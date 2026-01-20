<?php
require_once dirname(__DIR__) . '/includes/db.php';
header('Content-Type: application/json');

$type = $_GET['type'] ?? '';
$from = $_GET['from'] ?? 'ref'; 

if ($from === 'db') {
    
  $data = [];
    if ($type === 'divisions') {
        $sql = "SELECT DISTINCT u.Division as Name, d.Id 
                FROM Users u 
                LEFT JOIN Divisions d ON u.Division = d.Name 
                WHERE u.Division IS NOT NULL AND u.Division != '' AND u.Division != 'Select Division'
                ORDER BY u.Division ASC";
        $stmt = query($conn, $sql);
        while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))
            $data[] = $r;
    } elseif ($type === 'districts') {
        $div = $_GET['division'] ?? '';
        $sql = "SELECT DISTINCT u.District as Name, d.Id, d.DivisionId 
                FROM Users u 
                LEFT JOIN Districts d ON u.District = d.Name 
                WHERE u.District IS NOT NULL AND u.District != '' AND u.District != 'Select District'";
        $params = [];
        if ($div) {
            $sql .= " AND u.Division = ?";
            $params[] = $div;
        }
        $sql .= " ORDER BY u.District ASC";
        $stmt = query($conn, $sql, $params);
        while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))
            $data[] = $r;
    } elseif ($type === 'upazilas') {
        $dist = $_GET['district'] ?? '';
        $sql = "SELECT DISTINCT u.Upazila as Name, up.Id, up.DistrictId 
                FROM Users u 
                LEFT JOIN Upazilas up ON u.Upazila = up.Name 
                WHERE u.Upazila IS NOT NULL AND u.Upazila != '' AND u.Upazila != 'Select Thana'";
        $params = [];
        if ($dist) {
            $sql .= " AND u.District = ?";
            $params[] = $dist;
        }
        $sql .= " ORDER BY u.Upazila ASC";
        $stmt = query($conn, $sql, $params);
        while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC))
            $data[] = $r;
    }
    echo json_encode($data);
    exit;
}

if ($type == 'divisions') {
    $sql = "SELECT Id, Name FROM Divisions ORDER BY Name ASC";
    $stmt = query($conn, $sql);
    $data = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $data[] = $row;
    }
    echo json_encode($data);

} elseif ($type == 'districts') {
    $divId = $_GET['division_id'] ?? '';
    if ($divId) {
        $sql = "SELECT Id, Name, DivisionId FROM Districts WHERE DivisionId = ? ORDER BY Name ASC";
        $stmt = query($conn, $sql, [$divId]);
    } else {
        $sql = "SELECT Id, Name, DivisionId FROM Districts ORDER BY Name ASC";
        $stmt = query($conn, $sql);
    }
    $data = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $data[] = $row;
    }
    echo json_encode($data);

} elseif ($type == 'upazilas') {
    $distId = $_GET['district_id'] ?? '';
    if ($distId) {
        $sql = "SELECT Id, Name, DistrictId FROM Upazilas WHERE DistrictId = ? ORDER BY Name ASC";
        $stmt = query($conn, $sql, [$distId]);
    } else {
        $sql = "SELECT Id, Name, DistrictId FROM Upazilas ORDER BY Name ASC";
        $stmt = query($conn, $sql);
    }
    $data = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $data[] = $row;
    }
    echo json_encode($data);
} else {
    echo json_encode(['error' => 'Invalid type']);
}
?>
