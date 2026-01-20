<?php
session_start();
require_once 'includes/db.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

// Fetch Current User
$sqlUser = "SELECT * FROM Users WHERE Id = ?";
$stmtUser = query($conn, $sqlUser, array($userId));
$currentUser = sqlsrv_fetch_array($stmtUser, SQLSRV_FETCH_ASSOC);

// Calculating Eligibility
$lastDonation = $currentUser['LastDonationDate'];
$daysSince = 999;
if ($lastDonation) {
    if ($lastDonation instanceof DateTime) {
        $pst = $lastDonation;
    } else {
        $pst = new DateTime($lastDonation);
    }
    $now = new DateTime();
    $diff = $now->diff($pst);
    $daysSince = $diff->days;
}
$isEligible = ($daysSince >= 120);

// Stats
$sqlStats = "SELECT COUNT(*) as total FROM Users WHERE IsAvailable = 1";
$stmtStats = query($conn, $sqlStats);
$stats = sqlsrv_fetch_array($stmtStats, SQLSRV_FETCH_ASSOC);
$totalDonors = $stats['total'];

// Search Logic
$searchResults = [];
$searchPerformed = false;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['search'])) {
    $sBlood = $_POST['blood_group'] ?? '';
    $sDivision = $_POST['division'] ?? '';
    $sDistrict = $_POST['district'] ?? '';
    $sUpazila = $_POST['upazila'] ?? '';
    $sUserSearch = $_POST['user_search'] ?? ''; 

    $whereClauses = ["IsAvailable = 1"];
    $params = [];

    if (!empty($sBlood)) {
        $whereClauses[] = "BloodGroup = ?";
        $params[] = $sBlood;
    }

    if (!empty($sDivision)) {
        $whereClauses[] = "Division LIKE ?";
        $params[] = "%$sDivision%";
    }

    if (!empty($sDistrict)) {
        $whereClauses[] = "District LIKE ?";
        $params[] = "%$sDistrict%";
    }

    if (!empty($sUpazila)) {
        $whereClauses[] = "Upazila LIKE ?";
        $params[] = "%$sUpazila%";
    }

    // Username or ID search
    if (!empty($sUserSearch)) {
        if (is_numeric($sUserSearch)) {
            $whereClauses[] = "Id = ?";
            $params[] = (int) $sUserSearch;
        } else {
            $whereClauses[] = "Username LIKE ?";
            $params[] = "%$sUserSearch%";
        }
    }

    $whereClauses[] = "(LastDonationDate IS NULL OR DATEDIFF(day, LastDonationDate, GETDATE()) >= 120)";
    $whereClauses[] = "Id != ?";
    $params[] = $userId;

    // Exclude admins from search 
    // If admin search he will find admin
    $currentUserRole = $currentUser['Role'] ?? '';
    if ($currentUserRole !== 'Admin') {
        $whereClauses[] = "(Role IS NULL OR Role != 'Admin')";
    }

    $sqlSearch = "SELECT TOP 20 * FROM Users WHERE " . implode(" AND ", $whereClauses);
    // Temporary Debug Logging

    $stmtSearch = query($conn, $sqlSearch, $params);
    while ($row = sqlsrv_fetch_array($stmtSearch, SQLSRV_FETCH_ASSOC)) {
        $searchResults[] = $row;
    }
    $searchPerformed = true;
} else {
    // Show some recent donors
    $currentUserRole = $currentUser['Role'] ?? '';
    if ($currentUserRole === 'Admin') {
        $sqlSearch = "SELECT TOP 6 * FROM Users WHERE Id != ? ORDER BY CreatedAt DESC";
    } else {
        $sqlSearch = "SELECT TOP 6 * FROM Users WHERE Id != ? AND (Role IS NULL OR Role != 'Admin') ORDER BY CreatedAt DESC";
    }
    $stmtSearch = query($conn, $sqlSearch, array($userId));
    while ($row = sqlsrv_fetch_array($stmtSearch, SQLSRV_FETCH_ASSOC)) {
        $searchResults[] = $row;
    }
}

$page_title = "Dashboard";
include 'templates/header.php';
?>

<style>
    .dashboard-container {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
        display: grid;
        grid-template-columns: 250px 1fr;
        gap: 40px;
    }

    .sidebar {
        position: sticky;
        top: 80px;
        height: fit-content;
        align-self: start;
    }

    .user-profile-card {
        text-align: center;
    }

    .user-avatar {
        width: 80px;
        height: 80px;
        background: var(--fl-primary);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        margin: 0 auto 15px;
        font-weight: bold;
        overflow: hidden;
    }

    .user-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .main-content {
        display: flex;
        flex-direction: column;
        gap: 30px;
    }

    .results-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }

    .donor-card {
        background: white;
        border-radius: var(--fl-radius);
        padding: 20px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: transform 0.2s;
    }

    .donor-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }

    .donor-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 15px;
    }

    .blood-badge {
        background: #ffecf0;
        color: var(--fl-primary);
        padding: 5px 10px;
        border-radius: 10px;
        font-weight: bold;
        font-size: 0.9rem;
    }

    .donor-info p {
        margin: 5px 0;
        font-size: 0.9rem;
        color: var(--fl-text);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .availability-tag {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 5px;
        font-size: 0.8rem;
        margin-top: 10px;
    }

    .tag-eligible {
        background: #e1ffc7;
        color: #2e7d32;
    }

    .tag-wait {
        background: #fff3c4;
        color: #b76e00;
    }

    .btn-sm {
        padding: 8px 15px;
        font-size: 0.9rem;
    }

    .btn-outline {
        background: transparent;
        border: 2px solid var(--fl-primary);
        color: var(--fl-primary);
    }

    input[list]::-webkit-calendar-picker-indicator {
        position: absolute;
        right: 8px;
        cursor: pointer;
    }

    input[list] {
        position: relative;
        padding-right: 30px;
    }
</style>


<div class="dashboard-container">
    <!-- Sidebar: User Profile -->
    <aside class="sidebar">
        <div class="fl-card user-profile-card">
            <div class="user-avatar">
                <?php if (!empty($currentUser['ProfilePicture'])): ?>
                    <img src="<?= htmlspecialchars($currentUser['ProfilePicture']) ?>" alt="Profile">
                <?php else: ?>
                    <?= htmlspecialchars($currentUser['BloodGroup']) ?>
                <?php endif; ?>
            </div>
            <h3 style="color: var(--fl-heading); margin-bottom: 5px;">
                <?= htmlspecialchars($currentUser['FullName']) ?>
            </h3>
            <p style="color: var(--fl-text); margin-top: 0;">ID: <?= $currentUser['Id'] ?></p>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 15px 0;">
            <div style="text-align: left;">
                <p><strong>Last Donated:</strong>
                    <?php if ($lastDonation): ?>
                        <span style="color: #555;"><?= $lastDonation->format('Y-m-d') ?></span>
                        <br><small><?= $daysSince ?> days ago</small>
                    <?php else: ?>
                        <span style="color: #999;">Never</span>
                    <?php endif; ?>
                </p>
                <p><strong>Status:</strong>
                    <?php if ($isEligible): ?>
                        <span class="availability-tag tag-eligible">Eligible to Donate</span>
                    <?php else: ?>
                        <span class="availability-tag tag-wait">Wait <?= (120 - $daysSince) ?> days</span>
                    <?php endif; ?>
                </p>

            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">

        <!-- Quick User Search -->
        <section class="fl-card" style="margin-bottom: 20px;">
            <h2 style="color: var(--fl-heading); margin-top: 0; font-size: 1.3rem;">Quick User Search</h2>
            <form method="POST" style="display: flex; gap: 10px; align-items: end;">
                <input type="hidden" name="search" value="1">
                <div class="fl-form-group" style="flex: 1; margin: 0;">
                    <label class="fl-label">Search by Username or ID</label>
                    <input type="text" name="user_search" class="fl-input" placeholder="Enter username or user ID..."
                        autocomplete="off">
                </div>
                <button type="submit" class="fl-btn" style="margin: 0;">Search</button>
            </form>
        </section>

        <!-- Search Panel -->
        <section class="fl-card search-panel">
            <h2 style="color: var(--fl-heading); margin-top: 0;">Find Blood Donors</h2>
            <form class="fl-grid-2" style="grid-template-columns: repeat(4, 1fr); align-items: end;" method="POST">
                <input type="hidden" name="search" value="1">
                <div class="fl-form-group">
                    <label class="fl-label">Blood Group</label>
                    <input type="text" name="blood_group" class="fl-input" list="bloodList"
                        placeholder="Search Blood..." autocomplete="off">
                    <datalist id="bloodList">
                        <option value="A+">
                        <option value="A-">
                        <option value="B+">
                        <option value="B-">
                        <option value="AB+">
                        <option value="AB-">
                        <option value="O+">
                        <option value="O-">
                    </datalist>
                </div>

                <div class="fl-form-group">
                    <label class="fl-label">Division</label>
                    <input type="text" name="division" id="sDivInput" class="fl-input" list="sDivList"
                        placeholder="Search Division..." autocomplete="off">
                    <datalist id="sDivList"></datalist>
                </div>

                <div class="fl-form-group">
                    <label class="fl-label">District</label>
                    <input type="text" name="district" id="sDistInput" class="fl-input" list="sDistList"
                        placeholder="Search District..." autocomplete="off">
                    <datalist id="sDistList"></datalist>
                </div>

                <div class="fl-form-group">
                    <label class="fl-label">Thana</label>
                    <input type="text" name="upazila" id="sUpzInput" class="fl-input" list="sUpzList"
                        placeholder="Search Thana..." autocomplete="off">
                    <datalist id="sUpzList"></datalist>
                </div>

                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        const sDivInput = document.getElementById('sDivInput');
                        const sDistInput = document.getElementById('sDistInput');
                        const sUpzInput = document.getElementById('sUpzInput');

                        const sDivList = document.getElementById('sDivList');
                        const sDistList = document.getElementById('sDistList');
                        const sUpzList = document.getElementById('sUpzList');

                        let allDivisions = [];
                        let allDistricts = [];
                        let allUpazilas = [];

                        // Helper: Populate Datalist with filtering
                        function populate(list, data, searchVal = '') {
                            list.innerHTML = '';
                            const filtered = data.filter(d =>
                                d.Name.toLowerCase().includes(searchVal.toLowerCase())
                            );
                            // Limit to 10 for better suggestion coverage
                            filtered.slice(0, 10).forEach(d => {
                                const opt = document.createElement('option');
                                opt.value = d.Name;
                                list.appendChild(opt);
                            });
                        }

                        Promise.all([
                            fetch('api/get_locations.php?type=divisions').then(r => r.json()),
                            fetch('api/get_locations.php?type=districts').then(r => r.json()),
                            fetch('api/get_locations.php?type=upazilas').then(r => r.json())
                        ]).then(([divs, dists, upzs]) => {
                            allDivisions = divs;
                            allDistricts = dists;
                            allUpazilas = upzs;

                            populate(sDivList, allDivisions);
                            populate(sDistList, allDistricts);
                            populate(sUpzList, allUpazilas);
                        }).catch(err => console.error("Error loading location data:", err));

                        // Division Input Logic
                        sDivInput.addEventListener('input', function () {
                            const val = sDivInput.value.trim().toLowerCase();
                            populate(sDivList, allDivisions, val);

                            const div = allDivisions.find(d => d.Name.toLowerCase() === val);
                            if (div) {
                                const filteredDists = allDistricts.filter(d => d.DivisionId == div.Id);
                                populate(sDistList, filteredDists);
                                sDistInput.dataset.parent = div.Id;
                            } else {
                                populate(sDistList, allDistricts);
                                delete sDistInput.dataset.parent;
                            }
                        });

                        // District Input Logic
                        sDistInput.addEventListener('input', function () {
                            const val = sDistInput.value.trim().toLowerCase();
                            const parentDivId = sDistInput.dataset.parent;

                            const sourceDists = parentDivId ? allDistricts.filter(d => d.DivisionId == parentDivId) : allDistricts;
                            populate(sDistList, sourceDists, val);

                            const dist = allDistricts.find(d => d.Name.toLowerCase() === val);
                            if (dist) {
                                const filteredUpzs = allUpazilas.filter(u => u.DistrictId == dist.Id);
                                populate(sUpzList, filteredUpzs);
                                sUpzInput.dataset.parent = dist.Id;

                                if (!sDivInput.value) {
                                    const parentDiv = allDivisions.find(dv => dv.Id == dist.DivisionId);
                                    if (parentDiv) sDivInput.value = parentDiv.Name;
                                }
                            } else {
                                populate(sUpzList, allUpazilas);
                                delete sUpzInput.dataset.parent;
                            }
                        });

                        // Upazila Input Logic
                        sUpzInput.addEventListener('input', function () {
                            const val = sUpzInput.value.trim().toLowerCase();
                            const parentDistId = sUpzInput.dataset.parent;

                            const sourceUpzs = parentDistId ? allUpazilas.filter(u => u.DistrictId == parentDistId) : allUpazilas;
                            populate(sUpzList, sourceUpzs, val);

                            const upz = allUpazilas.find(u => u.Name.toLowerCase() === val);
                            if (upz && !sDistInput.value) {
                                const parentDist = allDistricts.find(d => d.Id == upz.DistrictId);
                                if (parentDist) {
                                    sDistInput.value = parentDist.Name;
                                    const divParent = allDivisions.find(dv => dv.Id == parentDist.DivisionId);
                                    if (divParent && !sDivInput.value) sDivInput.value = divParent.Name;
                                }
                            }
                        });
                    });
                </script>

                <!-- Button -->
                <div style="grid-column: 1 / -1; text-align: right; margin-top: 10px;">
                    <button type="submit" name="search" class="fl-btn">Search Donors</button>
                </div>
            </form>
        </section>

        <!-- Results -->
        <?php if ($searchPerformed): ?>
            <h3 style="color: var(--fl-heading); margin-bottom: 10px;">Search Results</h3>
            <div class="results-grid">
                <?php if (count($searchResults) > 0): ?>
                    <?php foreach ($searchResults as $donor): ?>
                        <div class="donor-card">
                            <div class="donor-header">
                                <h4 style="margin: 0; font-size: 1.2rem; color: var(--fl-heading);">
                                    <?= htmlspecialchars($donor['FullName']) ?>
                                    <small
                                        style="display: block; font-size: 0.8rem; color: #888; font-weight: normal; margin-top: 3px;">ID:
                                        <?= $donor['Id'] ?></small>
                                </h4>
                                <span class="blood-badge"><?= htmlspecialchars($donor['BloodGroup']) ?></span>
                            </div>
                            <div class="donor-info">
                                <p>📍 <?php
                                echo htmlspecialchars($donor['District']);
                                if (!empty($donor['Upazila']))
                                    echo ', ' . htmlspecialchars($donor['Upazila']);
                                ?>
                                </p>
                                <p class="text-muted" style="font-size: 0.8rem; margin: 10px 0;">
                                    <span style="background: #eee; padding: 3px 8px; border-radius: 4px;">Contact Hidden</span>
                                </p>
                            </div>
                            <div class="action-row">
                                <a href="donor_details.php?id=<?= $donor['Id'] ?>" class="fl-btn btn-sm"
                                    style="text-decoration: none; width: 100%; text-align: center;">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="grid-column: 1/-1; text-align:center; padding: 20px;">
                        <p>No eligible donors found matching your criteria.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; color: #aaa; margin-top: 50px;">
                <p>Select criteria above to find heroes nearby.</p>
            </div>
        <?php endif; ?>
    </main>
</div>

<?php include 'templates/footer.php'; ?>