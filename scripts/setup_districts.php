<?php
require_once dirname(__DIR__) . '/includes/db.php';

$sqlCreateTable = "
IF NOT EXISTS (SELECT * FROM sysobjects WHERE name='Districts' and xtype='U')
BEGIN
    CREATE TABLE Districts (
        Id INT IDENTITY(1,1) PRIMARY KEY,
        Name NVARCHAR(100) NOT NULL UNIQUE
    );
    PRINT 'Table Districts created.';
END
";
sqlsrv_query($conn, $sqlCreateTable);

$districts = [
    'Bagerhat',
    'Bandarban',
    'Barguna',
    'Barishal',
    'Bhola',
    'Bogura',
    'Brahmanbaria',
    'Chandpur',
    'Chapai Nawabganj',
    'Chattogram',
    'Chuadanga',
    'Cox’s Bazar',
    'Cumilla',
    'Dhaka',
    'Dinajpur',
    'Faridpur',
    'Feni',
    'Gaibandha',
    'Gazipur',
    'Gopalganj',
    'Habiganj',
    'Jamalpur',
    'Jashore',
    'Jhalokathi',
    'Jhenaidah',
    'Joypurhat',
    'Khagrachhari',
    'Khulna',
    'Kishoreganj',
    'Kurigram',
    'Kushtia',
    'Lakshmipur',
    'Lalmonirhat',
    'Madaripur',
    'Magura',
    'Manikganj',
    'Meherpur',
    'Moulvibazar',
    'Munshiganj',
    'Mymensingh',
    'Naogaon',
    'Narail',
    'Narayanganj',
    'Narsingdi',
    'Natore',
    'Netrokona',
    'Nilphamari',
    'Noakhali',
    'Pabna',
    'Panchagarh',
    'Patuakhali',
    'Pirojpur',
    'Rajbari',
    'Rajshahi',
    'Rangamati',
    'Rangpur',
    'Satkhira',
    'Shariatpur',
    'Sherpur',
    'Sirajganj',
    'Sunamganj',
    'Sylhet',
    'Tangail',
    'Thakurgaon'
];

sqlsrv_query($conn, "TRUNCATE TABLE Districts");

foreach ($districts as $district) {
    $district = trim($district);
    if (empty($district))
        continue;

    $sql = "INSERT INTO Districts (Name) VALUES (?)";
    $params = array($district);

    $stmt = sqlsrv_query($conn, $sql, $params);
    if ($stmt === false) {
        $errors = sqlsrv_errors();
        echo "Error inserting $district: " . print_r($errors, true) . "\n";
    }
}

echo "Successfully populated " . count($districts) . " Districts.";
?>
