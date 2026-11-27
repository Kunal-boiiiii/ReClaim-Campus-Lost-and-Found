</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="index.php" class="brand">
                <img src="images/logo.svg" alt="ReClaim Logo" class="brand-logo">
                <div class="brand-text">
                    <span class="brand-name">ReClaim</span>
                    <span class="brand-tag">Campus Lost &amp; Found</span>
                </div>
            </a>
            <p class="footer-desc">
                A centralized campus lost and found management platform helping students report, verify, and safely recover misplaced belongings.
            </p>
        </div>

        <div class="footer-col">
            <h4>Platform</h4>
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="browse.php">Browse Reported Items</a></li>
                <li><a href="report.php">Report Lost / Found Item</a></li>
                <li><a href="dashboard.php">Student Dashboard</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Categories</h4>
            <ul>
                <li><a href="browse.php?category=Electronics">Electronics</a></li>
                <li><a href="browse.php?category=Books+%26+Notes">Books &amp; Notes</a></li>
                <li><a href="browse.php?category=ID+Cards">ID Cards</a></li>
                <li><a href="browse.php?category=Accessories">Accessories</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Campus Helpdesk</h4>
            <ul>
                <li><i class="fa-solid fa-location-dot"></i> Student Affairs Office, Main Block</li>
                <li><i class="fa-solid fa-envelope"></i> helpdesk@campus.edu</li>
                <li><i class="fa-solid fa-clock"></i> Mon – Sat, 9:00 AM – 6:00 PM</li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p>&copy; <?= date('Y') ?> ReClaim — Campus Lost &amp; Found Management System. Built with PHP, MySQL, HTML5, CSS3 &amp; Vanilla JS.</p>
            <p class="footer-note">Full Stack Development Academic Project</p>
        </div>
    </div>
</footer>

<script src="js/script.js"></script>
</body>
</html>
