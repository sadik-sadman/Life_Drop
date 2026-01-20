<?php
require_once dirname(__DIR__) . '/includes/db.php';

// Admin User Details
$adminUsername = 'admin';
$adminPassword = 'password123';
$adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
$adminName = 'System Admin';

// Regular User Details
$userUsername = 'testuser';
$userPassword = 'password123';
$userHash = password_hash($userPassword, PASSWORD_DEFAULT);
$userName = 'Test User';


function createUser($conn, $username, $passwordHash, $name, $role)
{
    $checkSql = "SELECT Id FROM Users WHERE Username = ?";
    $checkStmt = query($conn, $checkSql, array($username));

    if (sqlsrv_has_rows($checkStmt)) {
        echo "User '$username' already exists.<br>";
    } else {
        $sql = "INSERT INTO Users (FullName, Username, PasswordHash, Phone, BloodGroup, Role) VALUES (?, ?, ?, ?, ?, ?)";
        $params = array($name, $username, $passwordHash, '01711111111', 'O+', $role);

        $stmt = query($conn, $sql, $params);
        if ($stmt) {
            echo "Successfully created $role: <strong>$username</strong> (Password: password123)<br>";
        } else {
            echo "Failed to create $username.<br>";
        }
    }
}

echo "<h2>Seeding Users...</h2>";

// Create Admin
createUser($conn, $adminUsername, $adminHash, $adminName, 'Admin');

// Create User
createUser($conn, $userUsername, $userHash, $userName, 'User');

echo "<br><a href='login.php'>Go to Login</a>";
?>
