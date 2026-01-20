<?php
session_start();
require_once 'includes/db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$message = "";

// Handle Contact Request Response
if (isset($_POST['req_id']) && isset($_POST['action'])) {
    $reqId = $_POST['req_id'];
    $action = $_POST['action']; 

    $newStatus = 'Pending';
    $expiry = null;

    if ($action == 'reject') {
        $newStatus = 'Rejected';
    } elseif ($action == 'approve_3') {
        $newStatus = 'Approved';
        $expiry = date('Y-m-d H:i:s', strtotime('+3 days'));
    } elseif ($action == 'approve_7') {
        $newStatus = 'Approved';
        $expiry = date('Y-m-d H:i:s', strtotime('+7 days'));
    }

    if ($newStatus != 'Pending') {
        $sqlUpd = "UPDATE ContactRequests SET Status = ?, ApprovedUntil = ? WHERE Id = ? AND DonorId = ?";
        if (query($conn, $sqlUpd, array($newStatus, $expiry, $reqId, $userId))) {
            $message = "Request " . strtolower($newStatus) . " successfully.";
        } else {
            $message = "Error updating request.";
        }
    }
}

// Fetch Incoming Requests
$sqlReqs = "SELECT cr.*, u.FullName, u.BloodGroup, u.Phone FROM ContactRequests cr 
            JOIN Users u ON cr.RequesterId = u.Id 
            WHERE cr.DonorId = ? AND cr.Status = 'Pending' 
            ORDER BY cr.RequestDate DESC";
$stmtReqs = query($conn, $sqlReqs, array($userId));
$requests = [];
while ($row = sqlsrv_fetch_array($stmtReqs, SQLSRV_FETCH_ASSOC)) {
    $requests[] = $row;
}

$page_title = "Notifications";
include 'templates/header.php';
?>

<div class="auth-container">
    <div class="auth-header">
        <h2>Notifications</h2>
        <p>Manage incoming requests and alerts.</p>
    </div>

    <div class="fl-card">
        <h3 style="margin-top: 0; color: var(--fl-primary); display: flex; align-items: center; gap: 10px;">
            <span>🔔</span> Incoming Contact Requests
        </h3>

        <?php if ($message): ?>
            <div
                style="background: #e8f5e9; color: #2e7d32; padding: 12px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #c8e6c9;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if (count($requests) > 0): ?>
            <div style="display: grid; gap: 15px;">
                <?php foreach ($requests as $req): ?>
                    <div
                        style="background: #f8f9fa; padding: 20px; border-radius: 12px; border: 1px solid #eee; transition: transform 0.2s;">
                        <div
                            style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 15px;">
                            <div style="text-align: left;">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 5px;">
                                    <strong style="font-size: 1.1rem; color: #333;">
                                        <?= htmlspecialchars($req['FullName']) ?> (ID: <?= $req['RequesterId'] ?>)
                                    </strong>
                                    <span
                                        style="background: #ffebee; color: #c62828; padding: 2px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: bold;">
                                        <?= $req['BloodGroup'] ?>
                                    </span>
                                </div>
                                <div style="color: #666; font-size: 0.9rem;">
                                    <span>📅 Requested on
                                        <?= $req['RequestDate']->format('M d, Y') ?>
                                    </span>
                                </div>
                            </div>

                            <div style="display: flex; gap: 8px;">
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="req_id" value="<?= $req['Id'] ?>">
                                    <input type="hidden" name="action" value="approve_3">
                                    <button type="submit" class="fl-btn btn-sm"
                                        style="background: #4caf50; border-color: #4caf50; color: white; padding: 6px 12px;">Approve
                                        (3d)</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="req_id" value="<?= $req['Id'] ?>">
                                    <input type="hidden" name="action" value="approve_7">
                                    <button type="submit" class="fl-btn btn-sm"
                                        style="background: #2e7d32; border-color: #2e7d32; color: white; padding: 6px 12px;">Approve
                                        (7d)</button>
                                </form>
                                <form method="POST" style="display: inline;">
                                    <input type="hidden" name="req_id" value="<?= $req['Id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="fl-btn btn-sm"
                                        style="background: #e53935; border-color: #e53935; color: white; padding: 6px 12px;">Reject</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 40px 20px; color: #999;">
                <div style="font-size: 3rem; margin-bottom: 15px;">📥</div>
                <p>No new requests at the moment.</p>
                <a href="dashboard.php" class="fl-btn btn-outline" style="margin-top: 15px; display: inline-block;">Back to
                    Dashboard</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'templates/footer.php'; ?>