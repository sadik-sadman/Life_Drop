<?php
session_start();
require_once 'includes/db.php';

$message = "";

if (isset($_GET['registered'])) {
    $message = "Registration successful! Please login.";
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $sql = "SELECT Id, FullName, PasswordHash, Role FROM Users WHERE Username = ?";
    $stmt = query($conn, $sql, array($username));

    if (sqlsrv_has_rows($stmt)) {
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if (password_verify($password, $row['PasswordHash'])) {
            $_SESSION['user_id'] = $row['Id'];
            $_SESSION['user_name'] = $row['FullName'];
            $_SESSION['role'] = $row['Role'] ?? 'User';

            header("Location: dashboard.php");
            exit();
        } else {
            $message = "Invalid password.";
        }
    } else {
        $message = "User not found.";
    }
}

$page_title = "Login";
include 'templates/header.php';
?>

<div class="auth-container" style="max-width: 450px;">
    <div class="auth-header">
        <h2>Welcome Back</h2>
        <p>Login to continue your journey.</p>
    </div>

    <form class="fl-card" method="POST" action="">
        <div class="fl-form-group">
            <label class="fl-label">Username</label>
            <input type="text" name="username" class="fl-input" placeholder="Enter username" required>
        </div>

        <div class="fl-form-group">
            <label class="fl-label">Password</label>
            <input type="password" name="password" class="fl-input" placeholder="********" required>
        </div>

        <button type="submit" class="fl-btn" style="width: 100%; margin-top: 10px;">Login</button>
        <p style="text-align: center; margin-top: 20px; font-size: 0.9rem;">
            Don't have an account? <a href="register.php" style="color: var(--fl-primary); font-weight: 600;">Register
                here</a>
        </p>
        <?php if ($message): ?>
            <div
                style="background: #ffdce0; padding: 10px; border-radius: 8px; margin-top: 15px; color: #d00000; text-align: center;">
                <?= $message ?>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php include 'templates/footer.php'; ?>