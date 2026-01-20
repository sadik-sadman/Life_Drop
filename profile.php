<?php
session_start();
require_once 'includes/db.php';
require_once 'scripts/update_db_public_contact.php';

// Check if logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$message = "";

// Fetch Current Data
$sqlUser = "SELECT * FROM Users WHERE Id = ?";
$stmtUser = query($conn, $sqlUser, array($userId));
$user = sqlsrv_fetch_array($stmtUser, SQLSRV_FETCH_ASSOC);

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // 1. Handle Profile Picture Upload
    $profilePicPath = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['profile_pic']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $uploadDir = 'uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            // Generate unique name: user_10001_time.jpg
            $newFilename = "user_" . $userId . "_" . time() . "." . $ext;
            $destination = $uploadDir . $newFilename;

            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $destination)) {
                $profilePicPath = $destination;

                // Update DB
                $sqlPic = "UPDATE Users SET ProfilePicture = ? WHERE Id = ?";
                query($conn, $sqlPic, array($profilePicPath, $userId));
                $message .= "Profile picture updated. ";
            } else {
                $message .= "Failed to upload image. ";
            }
        } else {
            $message .= "Invalid file type. ";
        }
    }

    // Handle Text Updates only if update_profile is set
    if (isset($_POST['update_profile'])) {
        $fullName = $_POST['name'];
        $username = $_POST['username'];
        $division = $_POST['division'];
        $district = $_POST['district'];
        $upazila = $_POST['upazila'];
        $lastDonation = !empty($_POST['last_donation']) ? $_POST['last_donation'] : null;
        $showContact = isset($_POST['show_contact']) ? 1 : 0;

        $errors = [];

        // Check Username Uniqueness
        if ($username != $user['Username']) {
            $sqlCheck = "SELECT Id FROM Users WHERE Username = ? AND Id != ?";
            $stmtCheck = query($conn, $sqlCheck, array($username, $userId));
            if (sqlsrv_has_rows($stmtCheck)) {
                $errors[] = "Username '$username' is already taken.";
            }
        }

        // Handle Password Update
        $passwordHash = null;
        if (!empty($_POST['password'])) {
            if (strlen($_POST['password']) < 6) {
                $errors[] = "Password must be at least 6 characters.";
            } elseif ($_POST['password'] === $_POST['confirm_password']) {
                $passwordHash = password_hash($_POST['password'], PASSWORD_DEFAULT);
            } else {
                $errors[] = "Passwords do not match.";
            }
        }

        if (empty($errors)) {
            $params = array($fullName, $username, $division, $district, $upazila, $lastDonation, $showContact);
            $sql = "UPDATE Users SET FullName = ?, Username = ?, Division = ?, District = ?, Upazila = ?, LastDonationDate = ?, ShowContactInfo = ?";

            if ($passwordHash) {
                $sql .= ", PasswordHash = ?";
                $params[] = $passwordHash;
            }

            $sql .= " WHERE Id = ?";
            $params[] = $userId;

            if (query($conn, $sql, $params)) {
                $message .= "Profile details updated successfully.";
            } else {
                $message .= "Error updating details.";
            }
        } else {
            $message .= implode("<br>", $errors);
        }
    }
}

// Refresh User Data
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $stmtUser = query($conn, $sqlUser, array($userId));
    $user = sqlsrv_fetch_array($stmtUser, SQLSRV_FETCH_ASSOC);
}

// Format date for input
$donationDateVal = "";
if ($user['LastDonationDate']) {
    if ($user['LastDonationDate'] instanceof DateTime) {
        $donationDateVal = $user['LastDonationDate']->format('Y-m-d');
    } else {
        $donationDateVal = $user['LastDonationDate'];
    }
}

$page_title = "Profile";
include 'templates/header.php';
?>

<style>
    #toast {
        visibility: hidden;
        min-width: 250px;
        margin-left: -125px;
        background-color: #333;
        color: #fff;
        text-align: center;
        border-radius: 2px;
        padding: 16px;
        position: fixed;
        z-index: 1000;
        left: 50%;
        bottom: 30px;
        font-size: 17px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.3);
        opacity: 0;
        transition: opacity 0.5s, bottom 0.5s;
    }

    #toast.show {
        visibility: visible;
        opacity: 1;
        bottom: 50px;
    }
</style>

<div class="auth-container">
    <div class="auth-header">
        <h2>Profile Settings</h2>
        <p>Update your personal information and preferences.</p>
    </div>

    <form class="fl-card" method="POST" enctype="multipart/form-data">
        <div
            style="width: 100px; height: 100px; background: #eee; border-radius: 50%; margin: 0 auto 15px; overflow: hidden; display: flex; align-items: center; justify-content: center;">
            <?php if (!empty($user['ProfilePicture'])): ?>
                <img src="<?= $user['ProfilePicture'] ?>" style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <span style="font-size: 2rem; color: #ccc;">📷</span>
            <?php endif; ?>
        </div>
        <div style="text-align: center; margin-bottom: 20px;">
            <label class="fl-btn" style="padding: 8px 15px; font-size: 0.9rem; background: #555; cursor: pointer;">
                Change Photo
                <input type="file" name="profile_pic" style="display: none;" onchange="this.form.submit()">
            </label>
        </div>

        <hr style="border: 0; border-top: 1px solid rgba(0,0,0,0.1); margin: 25px 0;">

        <h3 style="margin-top: 0; color: #555;">Account Settings</h3>
        <div class="fl-form-group">
            <label class="fl-label">Full Name</label>
            <input type="text" name="name" class="fl-input" value="<?= htmlspecialchars($user['FullName']) ?>" required>
        </div>
        <div class="fl-form-group">
            <label class="fl-label">Username</label>
            <input type="text" name="username" class="fl-input" value="<?= htmlspecialchars($user['Username']) ?>"
                required>
        </div>
        <div class="fl-grid-2">
            <div class="fl-form-group">
                <label class="fl-label">New Password (Optional)</label>
                <input type="password" name="password" class="fl-input">
            </div>
            <div class="fl-form-group">
                <label class="fl-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="fl-input">
            </div>
        </div>

        <h3 style="margin-top: 20px; color: #555;">Location & Privacy</h3>
        <div class="fl-grid-2">
            <div class="fl-form-group">
                <label class="fl-label">Division</label>
                <input type="text" name="division" id="divInput" class="fl-input"
                    value="<?= htmlspecialchars($user['Division'] ?? '') ?>" list="divList"
                    placeholder="Type to search..." autocomplete="off">
                <datalist id="divList"></datalist>
            </div>
            <div class="fl-form-group">
                <label class="fl-label">District</label>
                <input type="text" name="district" id="distInput" class="fl-input"
                    value="<?= htmlspecialchars($user['District'] ?? '') ?>" list="distList"
                    placeholder="Type to search..." autocomplete="off">
                <datalist id="distList"></datalist>
            </div>
        </div>
        <div class="fl-form-group">
            <label class="fl-label">Thana</label>
            <input type="text" name="upazila" id="upzInput" class="fl-input"
                value="<?= htmlspecialchars($user['Upazila'] ?? '') ?>" list="upzList" placeholder="Type to search..."
                autocomplete="off">
            <datalist id="upzList"></datalist>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const divInput = document.getElementById('divInput');
                const distInput = document.getElementById('distInput');
                const upzInput = document.getElementById('upzInput');
                const divList = document.getElementById('divList');
                const distList = document.getElementById('distList');
                const upzList = document.getElementById('upzList');

                let allDivisions = [], allDistricts = [], allUpazilas = [];

                function populate(list, data, searchVal = '') {
                    list.innerHTML = '';
                    const filtered = data.filter(d =>
                        d.Name.toLowerCase().includes(searchVal.toLowerCase())
                    );
                    // Limit to 10 suggestions for better coverage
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

                    populate(divList, allDivisions);

                    // Initial intelligent filtering based on current values
                    const currentDiv = allDivisions.find(d => d.Name.toLowerCase() === divInput.value.trim().toLowerCase());
                    if (currentDiv) {
                        populate(distList, allDistricts.filter(d => d.DivisionId == currentDiv.Id));
                        distInput.dataset.parent = currentDiv.Id;
                    } else {
                        populate(distList, allDistricts);
                    }

                    const currentDist = allDistricts.find(d => d.Name.toLowerCase() === distInput.value.trim().toLowerCase());
                    if (currentDist) {
                        populate(upzList, allUpazilas.filter(u => u.DistrictId == currentDist.Id));
                        upzInput.dataset.parent = currentDist.Id;
                    } else {
                        populate(upzList, allUpazilas);
                    }
                });

                divInput.addEventListener('input', function () {
                    const val = divInput.value.trim().toLowerCase();
                    populate(divList, allDivisions, val);

                    const div = allDivisions.find(d => d.Name.toLowerCase() === val);
                    if (div) {
                        const filteredDists = allDistricts.filter(d => d.DivisionId == div.Id);
                        populate(distList, filteredDists);
                        distInput.dataset.parent = div.Id;
                    } else {
                        populate(distList, allDistricts);
                        delete distInput.dataset.parent;
                    }
                });

                distInput.addEventListener('input', function () {
                    const val = distInput.value.trim().toLowerCase();
                    const parentDivId = distInput.dataset.parent;

                    const sourceDists = parentDivId ? allDistricts.filter(d => d.DivisionId == parentDivId) : allDistricts;
                    populate(distList, sourceDists, val);

                    const dist = allDistricts.find(d => d.Name.toLowerCase() === val);
                    if (dist) {
                        const filteredUpzs = allUpazilas.filter(u => u.DistrictId == dist.Id);
                        populate(upzList, filteredUpzs);
                        upzInput.dataset.parent = dist.Id;

                        if (!divInput.value) {
                            const parent = allDivisions.find(dv => dv.Id == dist.DivisionId);
                            if (parent) divInput.value = parent.Name;
                        }
                    } else {
                        populate(upzList, allUpazilas);
                        delete upzInput.dataset.parent;
                    }
                });

                upzInput.addEventListener('input', function () {
                    const val = upzInput.value.trim().toLowerCase();
                    const parentDistId = upzInput.dataset.parent;

                    const sourceUpzs = parentDistId ? allUpazilas.filter(u => u.DistrictId == parentDistId) : allUpazilas;
                    populate(upzList, sourceUpzs, val);

                    const upz = allUpazilas.find(u => u.Name.toLowerCase() === val);
                    if (upz && !distInput.value) {
                        const parent = allDistricts.find(d => d.Id == upz.DistrictId);
                        if (parent) {
                            distInput.value = parent.Name;
                            const divParent = allDivisions.find(dv => dv.Id == parent.DivisionId);
                            if (divParent && !divInput.value) divInput.value = divParent.Name;
                        }
                    }
                });
            });
        </script>

        <div class="fl-form-group">
            <label class="fl-label">Last Donation Date</label>
            <input type="<?= !empty($donationDateVal) ? 'date' : 'text' ?>" name="last_donation" class="fl-input"
                value="<?= $donationDateVal ?>" placeholder="dd-mm-yyyy" onfocus="this.type='date'"
                onblur="if(!this.value)this.type='text'">
            <small style="color: #777;">Leave empty if you have never donated.</small>
        </div>

        <div class="fl-form-group">
            <label class="fl-label" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                <input type="checkbox" name="show_contact" value="1" <?= (($user['ShowContactInfo'] ?? 0) == 1) ? 'checked' : '' ?> style="width: 20px; height: 20px;">
                <span>Make my contact details public</span>
            </label>
        </div>

        <button type="submit" name="update_profile" class="fl-btn" style="width: 100%; margin-top: 10px;">Save
            Changes</button>
    </form>
</div>

<div id="toast"><?= $message ?></div>
<script>
    <?php if (!empty($message)): ?>
        var toast = document.getElementById("toast");
        toast.className = "show";
        setTimeout(function () { toast.className = toast.className.replace("show", ""); }, 2500);
    <?php endif; ?>
</script>

<?php include 'templates/footer.php'; ?>