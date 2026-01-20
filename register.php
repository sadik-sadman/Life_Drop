<?php
session_start();
require_once 'includes/db.php';

$message = "";
$fullName = "";
$username = "";
$phone = "";
$password = "";
$confirmPassword = "";
$bloodGroup = "";
$division = "";
$district = "";
$upazila = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullName = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $bloodGroup = $_POST['blood_group'] ?? '';
    $division = trim($_POST['division'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $upazila = trim($_POST['upazila'] ?? '');

    // Fields Validation
    if (empty($fullName) || empty($username) || empty($phone) || empty($password) || empty($bloodGroup) || empty($division) || empty($district) || empty($upazila)) {
        $message = "Please fill in all sections of the form.";
    }
    // Phone Number Validation 
    elseif (!preg_match('/^01[0-9]{9}$/', $phone)) {
        $message = "Phone number must start with '01' and be exactly 11 digits.";
    }
    // Password Validation
    elseif (strlen($password) < 6) {
        $message = "Password must be at least 6 characters.";
    } elseif ($password !== $confirmPassword) {
        $message = "Passwords do not match!";
    } else {
        // Check Unique Username and Phone
        $checkSql = "SELECT Username, Phone FROM Users WHERE Username = ? OR Phone = ?";
        $checkStmt = query($conn, $checkSql, array($username, $phone));

        $exists = false;
        while ($row = sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {
            if (strcasecmp($row['Username'], $username) === 0) {
                $message = "Username already exists!";
                $username = ""; // Clear only the username
                $exists = true;
                break;
            }
            if ($row['Phone'] === $phone) {
                $message = "Phone number already registered!";
                $phone = ""; // Clear only the phone
                $exists = true;
                break;
            }
        }

        if (!$exists) {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO Users (FullName, Username, PasswordHash, Phone, BloodGroup, Division, District, Upazila, IsAvailable) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
            $params = array($fullName, $username, $passwordHash, $phone, $bloodGroup, $division, $district, $upazila);

            $stmt = query($conn, $sql, $params);

            if ($stmt) {
                header("Location: login.php?registered=1");
                exit();
            } else {
                $message = "Error registering user.";
            }
        }
    }
}

$page_title = "Register";
include 'templates/header.php';
?>

<div class="auth-container">
    <div class="auth-header">
        <h2>Join as a Hero</h2>
        <p>Create your account to donate or Request blood.</p>
    </div>

    <form class="fl-card" method="POST" action="">
        <div class="fl-form-group">
            <label class="fl-label">Full Name</label>
            <input type="text" name="name" class="fl-input" placeholder="e.g. Sadik Sadman"
                value="<?= htmlspecialchars($fullName) ?>" required>
        </div>

        <div class="fl-form-group">
            <label class="fl-label" style="display: flex; justify-content: space-between; align-items: center;">
                Username
                <span id="username-feedback" style="font-size: 0.8rem; font-weight: 700; text-transform: none;"></span>
            </label>
            <input type="text" name="username" id="usernameInput" class="fl-input" placeholder="Unique username"
                value="<?= htmlspecialchars($username) ?>" required>
        </div>

        <div class="fl-form-group">
            <label class="fl-label">Phone Number</label>
            <input type="tel" name="phone" class="fl-input" placeholder="e.g. 01XXXXXXXXX" pattern="01[0-9]{9}"
                maxlength="11" minlength="11" value="<?= htmlspecialchars($phone) ?>" required>
        </div>

        <div class="fl-grid-2">
            <div class="fl-form-group">
                <label class="fl-label">Password</label>
                <input type="password" name="password" class="fl-input" placeholder="Min. 6 characters" minlength="6"
                    value="<?= htmlspecialchars($password) ?>" required>
            </div>
            <div class="fl-form-group">
                <label class="fl-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="fl-input" placeholder="Retype password"
                    value="<?= htmlspecialchars($confirmPassword) ?>" required>
            </div>
        </div>

        <div class="fl-form-group">
            <label class="fl-label">Blood Group</label>
            <select name="blood_group" class="fl-select" required>
                <option value="">Select Group</option>
                <?php
                $groups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
                foreach ($groups as $g) {
                    $selected = ($bloodGroup === $g) ? 'selected' : '';
                    echo "<option value=\"$g\" $selected>$g</option>";
                }
                ?>
            </select>
        </div>

        <!-- Enhanced Location Search -->
        <div class="fl-grid-2">
            <div class="fl-form-group">
                <label class="fl-label">Division</label>
                <input type="text" name="division" id="divInput" class="fl-input" list="divList"
                    placeholder="Type to search..." autocomplete="off" value="<?= htmlspecialchars($division) ?>"
                    required>
                <datalist id="divList"></datalist>
            </div>
            <div class="fl-form-group">
                <label class="fl-label">District</label>
                <input type="text" name="district" id="distInput" class="fl-input" list="distList"
                    placeholder="Type to search..." autocomplete="off" value="<?= htmlspecialchars($district) ?>"
                    required>
                <datalist id="distList"></datalist>
            </div>
        </div>

        <div class="fl-form-group">
            <label class="fl-label">Thana</label>
            <input type="text" name="upazila" id="upzInput" class="fl-input" list="upzList"
                placeholder="Type to search..." autocomplete="off" value="<?= htmlspecialchars($upazila) ?>" required>
            <datalist id="upzList"></datalist>
        </div>

        <div class="fl-form-group" style="margin-bottom: 0;">
            <button type="submit" class="fl-btn" style="width: 100%;">Register Account</button>
        </div>
        <?php if ($message && $message !== "Phone number already registered!"): ?>
            <div
                style="background: #ffdce0; padding: 10px; border-radius: 8px; margin-top: 15px; color: #d00000; text-align: center;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <!-- Toast Notification Container -->
        <div id="registration-toast" class="notification-toast">
            <span class="toast-icon" style="font-size: 1.5rem;">🚨</span>
            <span class="toast-message" style="color: #d32f2f;"></span>
        </div>
    </form>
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
            populate(distList, allDistricts);
            populate(upzList, allUpazilas);
        }).catch(err => console.error("Location search failed to load:", err));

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

    // Username Check in every stroke
    const usernameInput = document.getElementById('usernameInput');
    const feedback = document.getElementById('username-feedback');
    let timeout = null;

    usernameInput.addEventListener('input', function () {
        const username = usernameInput.value.trim();
        clearTimeout(timeout);

        if (username.length < 3) {
            feedback.textContent = '';
            return;
        }

        timeout = setTimeout(() => {
            fetch(`api/check_username.php?username=${encodeURIComponent(username)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.available) {
                        feedback.textContent = '*username is available';
                        feedback.style.color = '#28a745';
                    } else {
                        feedback.textContent = '*username is not available';
                        feedback.style.color = '#dc3545';
                    }
                })
                .catch(err => console.error("Username check failed", err));
        }, 300);
    });

    // Handling errors
    <?php if ($message === "Phone number already registered!"): ?>
        const toast = document.getElementById('registration-toast');
        const toastMsg = toast.querySelector('.toast-message');
        toastMsg.textContent = "<?= $message ?>";
        toast.classList.add('active');
        setTimeout(() => {
            toast.classList.remove('active');
        }, 3000);
    <?php endif; ?>
</script>
<?php include 'templates/footer.php'; ?>
</body>

</html>