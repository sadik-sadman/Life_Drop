<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$site_title = isset($page_title) ? "LifeDrop - $page_title" : "LifeDrop - Blood Donation Platform";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?= $site_title ?>
    </title>
    <link rel="stylesheet" href="assets/css/flow.css">
    <?php if (isset($extra_css)):
        echo $extra_css;
    endif; ?>
</head>

<body>
    <div class="fl-bg-blob fl-blob-1"></div>
    <div class="fl-bg-blob fl-blob-2"></div>

    <nav class="fl-nav">
        <a href="<?= isset($_SESSION['user_id']) ? 'dashboard.php' : 'index.php' ?>" class="fl-logo">LifeDrop</a>
        <div class="fl-links">
            <?php if (basename($_SERVER['PHP_SELF']) !== 'index.php' && ($page_title ?? '') !== 'Welcome'): ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                    $notifCount = 0;
                    if (function_exists('query') && isset($conn)) {
                        $userId = $_SESSION['user_id'];
                        $countSql = "SELECT COUNT(*) as cnt FROM ContactRequests WHERE DonorId = ? AND Status = 'Pending'";
                        $countStmt = query($conn, $countSql, array($userId));
                        $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
                        $notifCount = $countRow['cnt'] ?? 0;
                    }
                    ?>
                    <span class="nav-user-greeting" style="margin-right: 15px; font-weight: 500;">Hello,
                        <?= htmlspecialchars($_SESSION['user_name']) ?>
                    </span>
                    <?php if (($_SESSION['role'] ?? '') === 'Admin'): ?>
                        <a href="admin.php" class="fl-btn btn-admin"
                            style="background:#d32f2f; border-color:#d32f2f; margin-right:5px;">Admin Panel</a>
                    <?php endif; ?>
                    <button class="menu-toggle-btn" onclick="toggleSideMenu()" style="margin-right:5px; position: relative;"
                        title="More options">
                        ⋮
                        <?php if ($notifCount > 0): ?>
                            <span
                                style="position: absolute; top: 0; right: 0; background: #e53935; width: 10px; height: 10px; border-radius: 50%; border: 2px solid white;"></span>
                        <?php endif; ?>
                    </button>
                <?php else: ?>
                    <a href="login.php" class="fl-btn">Login</a>
                    <a href="register.php" class="fl-btn btn-outline">Register</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </nav>