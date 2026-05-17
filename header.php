<?php
/**
 * TripWise Header Template
 * Includes sidebar navigation for logged-in users
 */
require_once __DIR__ . '/../config.php';

// Helper to get current page name for active nav highlighting
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

// Check if this is an auth page (no sidebar)
$authPages = ['login', 'register'];
$isAuthPage = in_array($currentPage, $authPages);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title : APP_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php if (!empty(GOOGLE_MAPS_API_KEY)): ?>
    <script async defer src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&callback=initMap" onerror="console.log('Google Maps failed to load')"></script>
    <?php endif; ?>
</head>
<body>

<?php if (!$isAuthPage && isLoggedIn()): ?>
<!-- SIDEBAR (shown for logged-in users on non-auth pages) -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="fas fa-plane"></i>
        </div>
        <div class="sidebar-brand-text">TripWise</div>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-nav-title">Menu</div>

        <a href="index.php" class="sidebar-link <?php echo $currentPage === 'index' ? 'active' : ''; ?>">
            <i class="fas fa-chart-pie"></i>
            <span>Dashboard</span>
        </a>

        <a href="create_trip.php" class="sidebar-link <?php echo $currentPage === 'create_trip' ? 'active' : ''; ?>">
            <i class="fas fa-plus-circle"></i>
            <span>New Trip</span>
        </a>

        <div class="sidebar-nav-title">Management</div>

        <a href="index.php#trips" class="sidebar-link <?php echo $currentPage === 'trip' ? 'active' : ''; ?>">
            <i class="fas fa-plane-departure"></i>
            <span>My Trips</span>
        </a>

        <a href="index.php#expenses" class="sidebar-link">
            <i class="fas fa-receipt"></i>
            <span>Expenses</span>
        </a>

        <a href="index.php#itineraries" class="sidebar-link">
            <i class="fas fa-map-marked-alt"></i>
            <span>Itineraries</span>
        </a>

        <div class="sidebar-nav-title">Account</div>

        <a href="logout.php" class="sidebar-link">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar">
                <?php echo strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)); ?>
            </div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?></div>
                <div class="sidebar-user-role">Traveler</div>
            </div>
        </div>
    </div>
</aside>

<!-- MAIN CONTENT WRAPPER -->
<div class="main-content">
    <header class="top-header">
        <h2 class="top-header-title"><?php echo isset($page_title) ? $page_title : 'Dashboard'; ?></h2>
        <div class="top-header-actions">
            <a href="create_trip.php" class="btn btn-primary btn-sm">
                <i class="fas fa-plus"></i> New Trip
            </a>
        </div>
    </header>
    <div class="page-content">

<?php else: ?>
<!-- AUTH PAGES: No sidebar, full-width centered layout -->
<div class="auth-page">
    <div class="auth-container">

<?php endif; ?>

