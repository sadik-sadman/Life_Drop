<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LifeDrop - Professional</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/trust.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
</head>

<body class="trust-body">

    <header class="tr-header">
        <div class="tr-logo">
            Life<span>Drop</span>
        </div>
        <nav>
            <a href="login.php" style="margin-left: 20px; color: #555; font-size: 0.95rem;">Find Donors</a>
            <a href="#" style="margin-left: 20px; color: #555; font-size: 0.95rem;">Hospitals</a>
            <a href="login.php" style="margin-left: 20px; font-weight: 500; color: var(--tr-blue);">Admin Login</a>
        </nav>
    </header>

    <div class="tr-container">
        <div class="tr-hero">
            <h1>Reliable Blood Donation Network</h1>
            <p class="tr-subtitle">
                A verified platform connecting donors and patients across Bangladesh.
                Managed with compliance and transparency.
            </p>
            <div>
                <a href="register.php" class="tr-btn">Register as Donor</a>
                <a href="login.php" class="tr-btn secondary">Search Blood</a>
            </div>

            <div style="margin-top: 50px; display: flex; gap: 30px; font-size: 0.9rem; color: #666;">
                <div>
                    <strong style="display:block; color: var(--tr-blue); font-size: 1.2rem;">64</strong> Districts
                </div>
                <div>
                    <strong style="display:block; color: var(--tr-blue); font-size: 1.2rem;">3k+</strong> Active Donors
                </div>
            </div>
        </div>

        <div class="tr-card">
            <h3 style="margin-bottom: 20px; color: #333;">Quick Search</h3>
            <div class="tr-form-preview">
                <select class="tr-input">
                    <option>Select Division</option>
                </select>
                <select class="tr-input">
                    <option>Select District</option>
                </select>
                <select class="tr-input">
                    <option>Select Blood Group</option>
                </select>
                <button class="tr-btn" style="width: 100%;">Search</button>
            </div>
        </div>
    </div>

    <div style="position:fixed; bottom: 20px; left: 20px;">
        <a href="index.php"
            style="background: #e0e0e0; color: #333; padding: 10px 20px; border-radius: 5px; font-size: 0.9rem;">&larr;
            Switch Theme</a>
    </div>

</body>

</html>