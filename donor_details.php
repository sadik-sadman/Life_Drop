<?php
session_start();
require_once 'includes/db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$currentUserId = $_SESSION['user_id'];
$donorId = isset($_GET['id']) ? $_GET['id'] : 0;

if ($donorId == 0) {
    header("Location: dashboard.php");
    exit();
}

// Fetch Donor Details
$sqlDonor = "SELECT * FROM Users WHERE Id = ?";
$stmtDonor = query($conn, $sqlDonor, array($donorId));
$donor = sqlsrv_fetch_array($stmtDonor, SQLSRV_FETCH_ASSOC);

if (!$donor) {
    die("Donor not found.");
}

// Check Permission Status
$status = 'None'; 
$contactNumber = null;

// Check for existing request
$sqlReq = "SELECT TOP 1 * FROM ContactRequests WHERE RequesterId = ? AND DonorId = ? ORDER BY RequestDate DESC";
$stmtReq = query($conn, $sqlReq, array($currentUserId, $donorId));
$req = sqlsrv_fetch_array($stmtReq, SQLSRV_FETCH_ASSOC);

if ($req) {
    $status = $req['Status'];
    // Check expiration if Approved
    if ($status == 'Approved') {
        $approvedUntil = $req['ApprovedUntil'];
        if ($approvedUntil instanceof DateTime) {
            $now = new DateTime();
            if ($now > $approvedUntil) {
                $status = 'Expired';
            } else {
                // Access Granted
                $contactNumber = $donor['Phone'];
            }
        }
    }
}

// Handle Request Submission
$msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['request_access'])) {
    if ($status == 'None' || $status == 'Expired' || $status == 'Rejected') { // Allow re-request if expired/rejected? Let's say yes for Expired.
        $sqlInsert = "INSERT INTO ContactRequests (RequesterId, DonorId, Status, RequestDate) VALUES (?, ?, 'Pending', GETDATE())";
        if (query($conn, $sqlInsert, array($currentUserId, $donorId))) {
            $status = 'Pending';
            $msg = "Request sent successfully!";
        } else {
            $msg = "Error sending request.";
        }
    }
}

// Eligibility Calc
$lastDonation = $donor['LastDonationDate'];
$daysSince = 999;
if ($lastDonation) {
    $pst = ($lastDonation instanceof DateTime) ? $lastDonation : new DateTime($lastDonation);
    $diff = (new DateTime())->diff($pst);
    $daysSince = $diff->days;
}
$isEligible = ($daysSince >= 120);

$page_title = "Donor Details";
include 'templates/header.php';
?>
<style>
    body {
        background-color: #f8f9fa;
    }

    .container {
        max-width: 800px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .profile-header {
        background: white;
        border-radius: 20px;
        padding: 40px;
        text-align: center;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        position: relative;
        overflow: hidden;
    }

    .profile-bg {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 120px;
        background: linear-gradient(135deg, var(--fl-primary), #a18cd1);
        opacity: 0.1;
    }

    .avatar-lg {
        width: 120px;
        height: 120px;
        background: white;
        border: 4px solid white;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        border-radius: 50%;
        margin: 0 auto 20px;
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 3rem;
        color: var(--fl-primary);
        font-weight: bold;
        overflow: hidden;
    }

    .avatar-lg img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .blood-badge-lg {
        background: #ffecf0;
        color: var(--fl-primary);
        padding: 8px 16px;
        border-radius: 20px;
        font-weight: bold;
        font-size: 1.1rem;
        display: inline-block;
        margin-bottom: 15px;
    }

    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin-top: 30px;
        text-align: left;
    }

    .info-card {
        background: #fdfdfd;
        border: 1px solid #eee;
        padding: 20px;
        border-radius: 12px;
    }

    .info-label {
        color: #888;
        font-size: 0.9rem;
        margin-bottom: 5px;
    }

    .info-value {
        font-size: 1.1rem;
        font-weight: 500;
        color: #333;
    }

    .contact-box {
        background: #fff8e1;
        border: 1px solid #ffe0b2;
        padding: 25px;
        border-radius: 12px;
        margin-top: 30px;
    }

    .contact-box.unlocked {
        background: #e8f5e9;
        border-color: #c8e6c9;
    }

    .btn-request {
        background: var(--fl-primary);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 30px;
        font-size: 1rem;
        cursor: pointer;
        transition: 0.3s;
        box-shadow: 0 4px 10px rgba(108, 92, 231, 0.3);
    }

    .btn-request:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 15px rgba(108, 92, 231, 0.4);
    }

    .status-badge {
        display: inline-block;
        padding: 5px 12px;
        border-radius: 15px;
        font-size: 0.9rem;
        font-weight: 600;
    }

    .status-pending {
        background: #fff3e0;
        color: #ef6c00;
    }

    .status-rejected {
        background: #ffebee;
        color: #c62828;
    }

    .status-approved {
        background: #e8f5e9;
        color: #2e7d32;
    }
</style>

<div class="container">
    <div class="fl-links" style="margin-bottom: 20px;">
        <a href="dashboard.php" class="fl-btn btn-outline"
            style="border: 2px solid var(--fl-primary); background: transparent; color: var(--fl-primary);">Back to
            Dashboard</a>
    </div>
    <div class="profile-header">
        <div class="profile-bg"></div>

        <div class="avatar-lg">
            <?php if (!empty($donor['ProfilePicture'])): ?>
                <img src="<?= htmlspecialchars($donor['ProfilePicture']) ?>" alt="Profile">
            <?php else: ?>
                <?= htmlspecialchars($donor['BloodGroup']) ?>
            <?php endif; ?>
        </div>

        <h1 style="margin: 0 0 15px; color: var(--fl-heading);"><?= htmlspecialchars($donor['FullName']) ?></h1>

        <div
            style="font-size: 1rem; color: #555; display: inline-block; text-align: left; background: #f8f9fa; padding: 15px 25px; border-radius: 10px; margin-bottom: 20px;">
            <p style="margin: 5px 0;"><strong>Username:</strong> <?= htmlspecialchars($donor['Username']) ?></p>
            <p style="margin: 5px 0;"><strong>ID:</strong> <?= htmlspecialchars($donor['Id']) ?></p>
            <p style="margin: 5px 0;"><strong>Blood Group:</strong> <span
                    style="font-weight: bold; color: var(--fl-primary);"><?= htmlspecialchars($donor['BloodGroup']) ?></span>
            </p>
        </div>

        <div class="info-grid">
            <div class="info-card">
                <div class="info-label">Location (District, Thana)</div>
                <div class="info-value">
                    <?= htmlspecialchars($donor['District']) ?>
                    <?php if ($donor['Upazila'])
                        echo ", " . htmlspecialchars($donor['Upazila']); ?>
                </div>
            </div>
            <div class="info-card">
                <div class="info-label">Last Donation</div>
                <div class="info-value">
                    <?php if ($lastDonation): ?>
                        <?= ($lastDonation instanceof DateTime) ? $lastDonation->format('M d, Y') : $lastDonation ?>
                    <?php else: ?>
                        Never
                    <?php endif; ?>
                </div>
            </div>
            <div class="info-card">
                <div class="info-label">Availability</div>
                <div class="info-value">
                    <?php if ($isEligible): ?>
                        <span style="color: #2e7d32; display: flex; align-items: center; gap: 5px;">
                            ● Eligible
                        </span>
                    <?php else: ?>
                        <span style="color: #ef6c00; display: flex; align-items: center; gap: 5px;">
                            ● Waiting (<?= 120 - $daysSince ?> days left)
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Contact / Permission Section -->
        <div
            class="contact-box <?= ($status == 'Approved' || $donorId == $currentUserId || ($donor['ShowContactInfo'] ?? 0) == 1) ? 'unlocked' : '' ?>">
            <?php if ($donorId == $currentUserId): ?>
                <h3>This is your profile preview.</h3>
                <p class="info-value">Phone: <?= htmlspecialchars($donor['Phone']) ?></p>
            <?php elseif (($donor['ShowContactInfo'] ?? 0) == 1): ?>
                <h3 style="color: #2e7d32; margin-top: 0;">Public Contact Information</h3>
                <p style="margin-bottom: 20px;">This donor has made their contact information public.</p>
                <a href="tel:<?= htmlspecialchars($donor['Phone']) ?>"
                    style="font-size: 1.5rem; font-weight: bold; color: var(--fl-primary); text-decoration: none; display: block; margin-bottom: 10px;">
                    <?= htmlspecialchars($donor['Phone']) ?>
                </a>
            <?php elseif ($status == 'Approved'): ?>
                <h3 style="color: #2e7d32; margin-top: 0;">Contact Request Approved!</h3>
                <p style="margin-bottom: 20px;">You have access to this donor's contact information.</p>
                <a href="tel:<?= htmlspecialchars($contactNumber) ?>"
                    style="font-size: 1.5rem; font-weight: bold; color: var(--fl-primary); text-decoration: none; display: block; margin-bottom: 10px;">
                    <?= htmlspecialchars($contactNumber) ?>
                </a>
                <small>Access expires on: <?= $req['ApprovedUntil']->format('M d, Y h:i A') ?></small>
            <?php else: ?>
                <h3 style="margin-top: 0;">Contact Information Locked</h3>
                <p style="color: #666; margin-bottom: 20px;">
                    To protect privacy, phone numbers are hidden. You can request access from the donor.
                    If approved, you'll see the number here.
                </p>

                <div style="margin-top: 20px;">
                    <?php if ($status == 'Pending'): ?>
                        <span class="status-badge status-pending">Request Pending...</span>
                        <p style="margin-top: 10px; font-size: 0.9rem;">Waiting for donor approval.</p>
                    <?php elseif ($status == 'Rejected'): ?>
                        <span class="status-badge status-rejected">Request Rejected</span>
                        <p style="margin-top: 10px; font-size: 0.9rem;">The donor declined your request.</p>
                    <?php else: ?>
                        <form method="POST">
                            <button type="submit" name="request_access" class="btn-request">Request Contact Info</button>
                        </form>
                        <?php if ($msg): ?>
                            <p style="color: green; margin-top: 10px;"><?= $msg ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php include 'templates/footer.php'; ?>
</body>

</html>