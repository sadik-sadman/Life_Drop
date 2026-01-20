<?php
$page_title = "Welcome";
include 'templates/header.php';
?>

<div class="landing-hero" style="text-align: center; padding: 60px 20px;">
    <h1 style="font-size: 3.5rem; margin-bottom: 20px; color: var(--fl-heading);">
        Give Blood, <span style="color: var(--fl-primary);">Save Life</span>
    </h1>
    <p
        style="font-size: 1.2rem; margin-bottom: 40px; color: var(--fl-text); max-width: 600px; margin-left: auto; margin-right: auto;">
        Join our community of heroes. Connect with donors, request blood, and save lives with just a few clicks.
    </p>

    <div style="display: flex; gap: 20px; justify-content: center; margin-bottom: 60px;">
        <a href="register.php" class="fl-btn" style="padding: 15px 40px; font-size: 1.1rem;">Become a Donor</a>
        <a href="login.php" class="fl-btn btn-outline" style="padding: 15px 40px; font-size: 1.1rem;">Login</a>
    </div>

    <div class="fl-card" style="max-width: 800px; margin: 0 auto; text-align: left;">
        <h3 style="margin-top: 0; color: var(--fl-heading);">Why LifeDrop?</h3>
        <div class="fl-grid-2" style="margin-top: 20px;">
            <div>
                <strong style="display: block; font-size: 1.1rem; margin-bottom: 5px;">🚀 Fast & Easy</strong>
                <p style="margin: 0; color: var(--fl-text);">Find donors near you in seconds with our advanced search.
                </p>
            </div>
            <div>
                <strong style="display: block; font-size: 1.1rem; margin-bottom: 5px;">🛡️ Secure & Private</strong>
                <p style="margin: 0; color: var(--fl-text);">Your data is safe with us. We prioritize your privacy.</p>
            </div>
            <div>
                <strong style="display: block; font-size: 1.1rem; margin-bottom: 5px;">❤️ Community Driven</strong>
                <p style="margin: 0; color: var(--fl-text);">Built by the community, for the community.</p>
            </div>
            <div>
                <strong style="display: block; font-size: 1.1rem; margin-bottom: 5px;">🔔 Real-time Alerts</strong>
                <p style="margin: 0; color: var(--fl-text);">Receive instant notifications for urgent blood requirements
                    in your area.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>