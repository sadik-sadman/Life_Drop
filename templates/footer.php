<!-- Side Menu Panel -->
<?php if (isset($_SESSION['user_id'])): ?>
    <div class="side-menu-overlay" id="sideMenuOverlay" onclick="closeSideMenu()"></div>
    <div class="side-menu-panel" id="sideMenuPanel">
        <div class="side-menu-header">
            <h3>Menu</h3>
            <button class="side-menu-close" onclick="closeSideMenu()">&times;</button>
        </div>
        <div class="side-menu-content" style="display: flex; flex-direction: column;">
            <a href="profile.php" class="side-menu-item">
                <span class="menu-icon">👤</span>
                <div class="menu-item-text">
                    <strong>My Profile</strong>
                </div>
            </a>
            <a href="notifications.php" class="side-menu-item">
                <span class="menu-icon">🔔</span>
                <div class="menu-item-text">
                    <strong>Notifications</strong>
                </div>
            </a>
            <a href="complaints.php" class="side-menu-item">
                <span class="menu-icon">📢</span>
                <div class="menu-item-text">
                    <strong>File a Complaint</strong>
                </div>
            </a>
            <a href="dashboard.php" class="side-menu-item">
                <span class="menu-icon">🏠</span>
                <div class="menu-item-text">
                    <strong>Dashboard</strong>
                </div>
            </a>

            <div style="margin-top: auto; padding-top: 10px; border-top: 1px solid #eee;">
                <a href="#" onclick="confirmLogout(event)" class="side-menu-item" style="color: #d32f2f;">
                    <span class="menu-icon">🚪</span>
                    <div class="menu-item-text">
                        <strong>Logout</strong>
                    </div>
                </a>
            </div>
        </div>
    </div>

    <!-- Logout Confirmation Modal -->
    <div id="logoutModal" class="modal-overlay"
        style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
        <div class="modal-content"
            style="background: white; padding: 30px; border-radius: 12px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
            <div style="margin-bottom: 20px; font-size: 3rem;">👋</div>
            <h3 style="margin-top: 0; color: var(--fl-heading);">Leaving already?</h3>
            <p style="color: var(--fl-text); margin-bottom: 25px;">Are you sure you want to log out?</p>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button onclick="closeLogoutModal()" class="fl-btn"
                    style="background: #eee; color: #555; border-color: #eee;">Cancel</button>
                <a href="logout.php" class="fl-btn"
                    style="background: #d32f2f; border-color: #d32f2f; text-decoration: none;">Yes, Log Out</a>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    // Side Menu Functions
    function toggleSideMenu() {
        const panel = document.getElementById('sideMenuPanel');
        const overlay = document.getElementById('sideMenuOverlay');
        if (panel && overlay) {
            const isOpen = panel.classList.contains('active');
            if (isOpen) {
                closeSideMenu();
            } else {
                panel.classList.add('active');
                overlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            }
        }
    }

    function closeSideMenu() {
        const panel = document.getElementById('sideMenuPanel');
        const overlay = document.getElementById('sideMenuOverlay');
        if (panel && overlay) {
            panel.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = 'auto';
        }
    }

    function confirmLogout(event) {
        event.preventDefault();
        closeSideMenu();
        const modal = document.getElementById('logoutModal');
        if (modal) modal.style.display = 'flex';
    }

    function closeLogoutModal() {
        const modal = document.getElementById('logoutModal');
        if (modal) modal.style.display = 'none';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeSideMenu();
            closeLogoutModal();
        }
    });
</script>
<?php if (isset($extra_js)):
    echo $extra_js;
endif; ?>
</body>

</html>