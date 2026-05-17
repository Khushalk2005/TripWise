<?php
/**
 * TripWise Footer Template
 * Closes layout containers and includes global scripts
 */
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
$authPages = ['login', 'register'];
$isAuthPage = in_array($currentPage, $authPages);
?>

<?php if (!$isAuthPage && isLoggedIn()): ?>
    </div><!-- /page-content -->
</div><!-- /main-content -->

<!-- Mobile sidebar toggle -->
<button class="mobile-toggle" id="mobileToggle" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
}
// Close sidebar when clicking outside on mobile
document.addEventListener('click', function(e) {
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('mobileToggle');
    if (window.innerWidth <= 768 && sidebar.classList.contains('open')) {
        if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
            sidebar.classList.remove('open');
        }
    }
});
</script>
<?php else: ?>
    </div><!-- /auth-container -->
</div><!-- /auth-page -->
<?php endif; ?>

<script src="js/app.js"></script>
</body>
</html>

