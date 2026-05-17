<?php
/**
 * TripWise - Dashboard Page
 * Shows overview of all trips, expenses, and stats
 */
require_once 'config.php';
require_once 'includes/auth.php';
requireLogin();

// Fetch user's trips
$stmt = $pdo->prepare("SELECT * FROM trips WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$trips = $stmt->fetchAll();

// Calculate total expenses across all trips
$totalSpent = 0;
$totalMembers = 0;
$activeTrips = count($trips);

foreach ($trips as $trip) {
    // Our schema (from tripwise/db.sql) uses:
    // trips.trip_id, trips.persons, expenses.trip_id, expenses.amount
    $totalMembers += (int)($trip['persons'] ?? 0);

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) as total FROM expenses WHERE trip_id = ?");
$stmt->execute([(int)$trip['id']]);
    $result = $stmt->fetch();
    $totalSpent += (float)($result['total'] ?? 0);
}

// Get recent expenses for activity feed (fallback if older DB copy uses different column names)
try {
    $stmt = $pdo->prepare("SELECT e.*, t.destination, tm.member_name as paid_by_member_id 
        FROM expenses e 
        JOIN trips t ON e.trip_id = t.id
        LEFT JOIN trip_members tm ON e.paid_by_member_id = tm.id
        WHERE t.user_id = ? 
        ORDER BY e.created_at DESC 
        LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recentExpenses = $stmt->fetchAll();
} catch (Throwable $e) {
    // Older schema fallback: map member_name/pay_by fields if needed
    $stmt = $pdo->prepare("SELECT e.*, t.destination
        FROM expenses e
        JOIN trips t ON e.trip_id = t.id
        WHERE t.user_id = ?
        ORDER BY e.created_at DESC
        LIMIT 5");
    $stmt->execute([$_SESSION['user_id']]);
    $recentExpenses = $stmt->fetchAll();
    foreach ($recentExpenses as &$x) {
        if (!isset($x['paid_by_member_id'])) $x['paid_by_member_id'] = 'Unknown';
    }
    unset($x);
}


// Robust UI fallback for older DB copies:
// Prefer description, else title, else destination.
foreach ($recentExpenses as &$exp) {
    if (!isset($exp['description'])) {
        if (isset($exp['title'])) $exp['description'] = $exp['title'];
        else $exp['description'] = $exp['destination'] ?? 'Untitled';
    }
}
unset($exp);


// Schema guard: avoid broken fields if the older DB copy uses different columns.
// We only use $recentExpenses['description'] and ['paid_by_name'] in the UI.
// If description isn't present, render destination instead.
foreach ($recentExpenses as &$rx) {
    if (!isset($rx['description']) && isset($rx['title'])) $rx['description'] = $rx['title'];
}
unset($rx);


$page_title = 'Dashboard';
require_once 'includes/header.php';
?>

<!-- Stats Cards -->
<div class="stats-grid animate-fadeInUp">
    <div class="stat-card">
        <div class="stat-icon purple">
            <i class="fas fa-wallet"></i>
        </div>
        <div class="stat-info">
            <h3>₹<?php echo number_format($totalSpent, 2); ?></h3>
            <p>Total Spent</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue">
            <i class="fas fa-plane"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo $activeTrips; ?></h3>
            <p>Active Trips</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo $totalMembers; ?></h3>
            <p>Trip Members</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange">
            <i class="fas fa-receipt"></i>
        </div>
        <div class="stat-info">
            <h3><?php echo count($recentExpenses); ?></h3>
            <p>Recent Expenses</p>
        </div>
    </div>
</div>

<!-- Trips Section -->
<div class="card animate-fadeInUp animate-delay-1" id="trips">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-plane-departure"></i>
            Your Trips
        </div>
        <a href="create_trip.php" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> New Trip
        </a>
    </div>

    <?php if (empty($trips)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <i class="fas fa-plane"></i>
            </div>
            <h3>No trips yet</h3>
            <p>Create your first trip to start tracking expenses and planning itineraries.</p>
            <a href="create_trip.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Create First Trip
            </a>
        </div>
    <?php else: ?>
        <div class="table-container">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Destination</th>
                        <th>Duration</th>
                        <th>Members</th>
                        <th>Created</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
    <?php foreach ($trips as $trip):
                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM expenses WHERE trip_id = ?");
                        $stmt->execute([(int)$trip['id']]);
                        $expCount = $stmt->fetch()['count'];
                    ?>
                    <tr>
                        <td>
                            <div class="item-row-left" style="padding:0;background:none;border:none;">
                                <div class="item-avatar" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;font-size:14px;">
                                    <i class="fas fa-map-marker-alt"></i>
                                </div>
                                <div class="item-details">
                                    <h4><?php echo htmlspecialchars($trip['destination']); ?></h4>
                                    <p><?php echo $expCount; ?> expenses recorded</p>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge badge-blue">
                                <i class="fas fa-calendar"></i> <?php echo $trip['days']; ?> days
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-purple">
                                    <i class="fas fa-users"></i> <?php echo (int)($trip['persons'] ?? $trip['people_count'] ?? 0); ?> people
                            </span>
                        </td>
                        <td><?php echo date('M j, Y', strtotime($trip['created_at'])); ?></td>
                        <td class="text-right">
                            <a href="trip.php?id=<?php echo $trip['id']; ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-eye"></i> View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Recent Activity -->
<?php if (!empty($recentExpenses)): ?>
    <div class="card animate-fadeInUp animate-delay-2" id="expenses">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-clock"></i>
            Recent Expenses
        </div>
    </div>
    <div class="item-list">
        <?php foreach ($recentExpenses as $exp): ?>
        <div class="item-row">
            <div class="item-row-left">
                <div class="item-avatar" style="background:linear-gradient(135deg,#10b981,#34d399);color:white;">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="item-details">
                    <h4><?php echo htmlspecialchars($exp['description']); ?></h4>
                    <p><?php echo htmlspecialchars($exp['destination']); ?> &bull; Paid by <?php echo htmlspecialchars($exp['paid_by_name'] ?? 'Unknown'); ?></p>
                </div>
            </div>
            <div class="item-amount positive">
                ₹<?php echo number_format($exp['amount'], 2); ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

