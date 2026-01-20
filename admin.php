<?php
session_start();
require_once 'includes/db.php';

// Check if Admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    header("Location: login.php");
    exit();

}

// Ban and Delete users
$msg = "";
if (isset($_GET['action']) && isset($_GET['id'])) {
    $targetId = $_GET['id'];
    if ($_GET['action'] == 'ban') {
        $banUntil = date('Y-m-d', strtotime('+30 days'));
        query($conn, "UPDATE Users SET BannedUntil = ? WHERE Id = ?", array($banUntil, $targetId));
        $msg = "User banned for 30 days.";
    } elseif ($_GET['action'] == 'unban') {
        query($conn, "UPDATE Users SET BannedUntil = NULL WHERE Id = ?", array($targetId));
        $msg = "User unbanned.";
    } elseif ($_GET['action'] == 'delete') {
        query($conn, "DELETE FROM Users WHERE Id = ?", array($targetId));
        $msg = "User deleted.";
    }
}

// Fetch Users
$searchQuery = $_GET['search'] ?? '';
if (!empty($searchQuery)) {
    // searching users by ID or username
    if (is_numeric($searchQuery)) {
        $sqlUsers = "SELECT * FROM Users WHERE Id = ? ORDER BY CreatedAt DESC";
        $stmtUsers = query($conn, $sqlUsers, array((int) $searchQuery));
    } else {
        $sqlUsers = "SELECT * FROM Users WHERE Username LIKE ? ORDER BY CreatedAt DESC";
        $stmtUsers = query($conn, $sqlUsers, array("%$searchQuery%"));
    }
} else {
    $sqlUsers = "SELECT TOP 50 * FROM Users ORDER BY CreatedAt DESC";
    $stmtUsers = query($conn, $sqlUsers);
}

$page_title = "Admin Panel";
include 'templates/header.php';
?>
<style>
    .admin-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        background: white;
        border-radius: 10px;
        overflow: hidden;
    }

    .admin-table th,
    .admin-table td {
        padding: 15px;
        text-align: left;
        border-bottom: 1px solid #eee;
    }

    .admin-table th {
        background: var(--fl-primary);
        color: white;
    }

    .action-link {
        margin-right: 10px;
        text-decoration: none;
        font-weight: bold;
    }

    .text-red {
        color: #d00000;
    }

    .text-green {
        color: #2e7d32;
    }
</style>

<div class="fl-nav" style="justify-content: space-between;">
    <span class="fl-logo" style="font-size: 1.5rem;">LifeDrop Admin</span>
    <div class="fl-links">
        <a href="dashboard.php" class="fl-btn btn-outline"
            style="border: 2px solid var(--fl-primary); background: transparent; color: var(--fl-primary);">Back to
            Dashboard</a>
    </div>
</div>

<div style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <h2>User Management</h2>

    <!-- Search Bar -->
    <form method="GET" style="margin-bottom: 20px;">
        <div style="display: flex; gap: 10px; max-width: 500px;">
            <input type="text" name="search" class="fl-input" placeholder="Search by username or ID..."
                value="<?= htmlspecialchars($searchQuery) ?>" style="flex: 1; margin: 0;">
            <button type="submit" class="fl-btn" style="margin: 0;">Search</button>
            <?php if (!empty($searchQuery)): ?>
                <a href="admin.php" class="fl-btn btn-outline" style="margin: 0; text-decoration: none;">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($msg): ?>
        <div style="padding: 10px; background: #e0f7fa; color: #006064; border-radius: 5px; margin-bottom: 15px;">
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Role</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = sqlsrv_fetch_array($stmtUsers, SQLSRV_FETCH_ASSOC)): ?>
                <tr>
                    <td><?= $row['Id'] ?></td>
                    <td>
                        <?= htmlspecialchars($row['FullName']) ?><br>
                        <small style="color:#777;">@<?= htmlspecialchars($row['Username']) ?></small>
                    </td>
                    <td><?= htmlspecialchars($row['Phone']) ?></td>
                    <td><?= $row['Role'] ?></td>
                    <td>
                        <?php if ($row['BannedUntil']): ?>
                            <span class="text-red">Banned (<?= $row['BannedUntil']->format('M d') ?>)</span>
                        <?php else: ?>
                            <span class="text-green">Active</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($row['BannedUntil']): ?>
                            <a href="?action=unban&id=<?= $row['Id'] ?>" class="action-link text-green">Unban</a>
                        <?php else: ?>
                            <a href="?action=ban&id=<?= $row['Id'] ?>" class="action-link text-red">Ban</a>
                        <?php endif; ?>
                        <a href="?action=delete&id=<?= $row['Id'] ?>" class="action-link text-red"
                            onclick="return confirm('Are you sure?')">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <!-- Complaints Section -->
    <h2 style="margin-top: 50px;">Complaint Management</h2>

    <?php
    // Fetch Complaints
    $sqlComplaints = "SELECT TOP 50 c.*, 
                          u1.FullName as ComplainerName, u1.Username as ComplainerUsername,
                          u2.FullName as AccusedName, u2.Username as AccusedUsername
                          FROM Complaints c
                          LEFT JOIN Users u1 ON c.ComplainerId = u1.Id
                          LEFT JOIN Users u2 ON c.AccusedId = u2.Id
                          ORDER BY c.CreatedAt DESC";
    $stmtComplaints = query($conn, $sqlComplaints);
    ?>

    <table class="admin-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Complainer</th>
                <th>Accused</th>
                <th>Description</th>
                <th>Proof</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $hasComplaints = false;
            while ($complaint = sqlsrv_fetch_array($stmtComplaints, SQLSRV_FETCH_ASSOC)):
                $hasComplaints = true;
                ?>
                <tr>
                    <td><?= $complaint['Id'] ?></td>
                    <td>
                        <?= htmlspecialchars($complaint['ComplainerName'] ?? 'Unknown') ?><br>
                        <small
                            style="color:#777;">@<?= htmlspecialchars($complaint['ComplainerUsername'] ?? 'N/A') ?></small>
                    </td>
                    <td>
                        <?php if ($complaint['AccusedId']): ?>
                            <?= htmlspecialchars($complaint['AccusedName'] ?? 'Unknown') ?><br>
                            <small style="color:#777;">@<?= htmlspecialchars($complaint['AccusedUsername'] ?? 'N/A') ?></small>
                        <?php else: ?>
                            <span style="color:#999;">General Complaint</span>
                        <?php endif; ?>
                    </td>
                    <td style="max-width: 300px;">
                        <?= htmlspecialchars(substr($complaint['Description'], 0, 100)) ?>
                        <?= strlen($complaint['Description']) > 100 ? '...' : '' ?>
                    </td>
                    <td>
                        <?php if (!empty($complaint['ImageProof'])): ?>
                            <a href="<?= htmlspecialchars($complaint['ImageProof']) ?>" target="_blank"
                                style="color: var(--fl-primary); text-decoration: none;">
                                📸 View Image
                            </a>
                        <?php else: ?>
                            <span style="color:#999;">No Image</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span style="padding: 5px 10px; border-radius: 5px; font-size: 0.85rem; 
                                <?php
                                if ($complaint['Status'] == 'Pending')
                                    echo 'background: #fff3c4; color: #b76e00;';
                                elseif ($complaint['Status'] == 'Reviewed')
                                    echo 'background: #e1f5fe; color: #0277bd;';
                                elseif ($complaint['Status'] == 'Resolved')
                                    echo 'background: #e1ffc7; color: #2e7d32;';
                                ?>">
                            <?= htmlspecialchars($complaint['Status']) ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        if ($complaint['CreatedAt'] instanceof DateTime) {
                            echo $complaint['CreatedAt']->format('M d, Y');
                        } else {
                            echo 'N/A';
                        }
                        ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            <?php if (!$hasComplaints): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 30px; color: #999;">
                        No complaints found.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php include 'templates/footer.php'; ?>