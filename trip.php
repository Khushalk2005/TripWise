<?php
/**
 * TripWise - Trip Details Page
 * Shows expenses, balances, and location
 */
require_once 'config.php';
require_once 'includes/auth.php';
requireLogin();

$trip_id = intval($_GET['id'] ?? 0);
if (!$trip_id) {
    header('Location: index.php');
    exit;
}

// Fetch trip
$stmt = $pdo->prepare('SELECT * FROM trips WHERE id = ? AND user_id = ?');
$stmt->execute([$trip_id, $_SESSION['user_id']]);
$trip = $stmt->fetch();
if (!$trip) {
    header('Location: index.php');
    exit;
}

// Handle adding expense (must redirect before output)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'])) {
    $desc = trim($_POST['title'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $paidBy = intval($_POST['paid_by_member_id'] ?? 0);

    if (empty($desc)) {
        $error = 'Please enter a description.';
    } elseif ($amount <= 0) {
        $error = 'Amount must be greater than zero.';
    } else {
        $stmt = $pdo->prepare('INSERT INTO expenses (trip_id, title, amount, paid_by_member_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$trip_id, $desc, $amount, $paidBy]);
        header("Location: trip.php?id=$trip_id");
        exit;
    }
}

// Fetch members
$stmt = $pdo->prepare('SELECT * FROM trip_members WHERE trip_id = ? ORDER BY id');
$stmt->execute([$trip_id]);
$members = $stmt->fetchAll();

// Determine correct member-name column for join output
$colsStmt = $pdo->prepare('SHOW COLUMNS FROM trip_members');
$colsStmt->execute();
$cols = $colsStmt->fetchAll();
$colNames = array_map(fn($c) => $c['Field'], $cols);
$memberNameCol = in_array('member_name', $colNames, true)
    ? 'member_name'
    : (in_array('name', $colNames, true) ? 'name' : 'member_name');

// Fetch expenses with paid_by_name
$stmt = $pdo->prepare(
    'SELECT e.*, tm.' . $memberNameCol . ' AS paid_by_member_id
     FROM expenses e
     LEFT JOIN trip_members tm ON e.paid_by_member_id = tm.id
     WHERE e.trip_id = ?
     ORDER BY e.created_at DESC'
);
$stmt->execute([$trip_id]);
$expenses = $stmt->fetchAll();

// Calculate balances
$totalExpenses = array_sum(array_map(fn($x) => (float)($x['amount'] ?? 0), $expenses));
$sharePerPerson = count($members) > 0 ? $totalExpenses / count($members) : 0;
$balances = [];

foreach ($members as $member) {
    $mid = (int)($member['id'] ?? 0);
    $paid = 0.0;

    foreach ($expenses as $exp) {
        if (!isset($exp['paid_by_member_id'])) continue;
        if ((int)$exp['paid_by_member_id'] === $mid) {
            $paid += (float)($exp['amount'] ?? 0);
        }
    }

    $balances[$mid] = [
        'name' => ($member['member_name'] ?? ($member['name'] ?? ($member['paid_by_member_id'] ?? 'Unknown'))),
        'paid' => $paid,
        'share' => $sharePerPerson,
        'balance' => $paid - $sharePerPerson
    ];
}

$page_title = 'Trip Details';
require_once 'includes/header.php';
?>

<div class="card animate-fadeInUp">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-map-marker-alt"></i>
            <?php echo htmlspecialchars($trip['destination']); ?>
        </div>
        <div class="flex gap-2">
            <a href="itinerary.php?id=<?php echo $trip_id; ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-map-marked-alt"></i> Itinerary
            </a>
            <a href="index.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>

        <div class="stats-grid" style="margin-bottom:0;">
            <div class="stat-card" style="padding:20px;">
                <div class="stat-icon blue" style="width:44px;height:44px;font-size:18px;">
                    <i class="fas fa-calendar"></i>
                </div>
                <div class="stat-info">
                    <h3 style="font-size:22px;"><?php echo $trip['days']; ?></h3>
                    <p>Days</p>
                </div>
            </div>

            <div class="stat-card" style="padding:20px;">
                <div class="stat-icon green" style="width:44px;height:44px;font-size:18px;">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3 style="font-size:22px;"><?php echo count($members); ?></h3>
                    <p>Members</p>
                </div>
            </div>

            <div class="stat-card" style="padding:20px;">
                <div class="stat-icon purple" style="width:44px;height:44px;font-size:18px;">
                    <i class="fas fa-wallet"></i>
                </div>
                <div class="stat-info">
                    <h3 style="font-size:22px;">₹<?php echo number_format($totalExpenses, 2); ?></h3>
                    <p>Total Spent</p>
                </div>
            </div>

            <div class="stat-card" style="padding:20px;">
                <div class="stat-icon orange" style="width:44px;height:44px;font-size:18px;">
                    <i class="fas fa-receipt"></i>
                </div>
                <div class="stat-info">
                    <h3 style="font-size:22px;"><?php echo count($expenses); ?></h3>
                    <p>Expenses</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card animate-fadeInUp animate-delay-1">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-balance-scale"></i>
                Balance Sheet (Who Owes Whom)
            </div>
            <p style="font-size:14px;color:#64748b;margin-bottom:16px;">
                Fair share per person: <strong>₹<?php echo number_format($sharePerPerson, 2); ?></strong>
            </p>
            <div class="balance-grid">
                <?php foreach ($balances as $bal): ?>
                    <div class="balance-card <?php echo $bal['balance'] >= 0 ? 'owed' : 'owes'; ?>">
                        <h4><?php echo htmlspecialchars($bal['name']); ?></h4>
                        <div class="amount">
                            <?php echo $bal['balance'] >= 0 ? '+' : ''; ?>₹<?php echo number_format($bal['balance'], 2); ?>
                        </div>
                        <p style="font-size:12px;color:#64748b;margin-top:4px;">
                            Paid ₹<?php echo number_format($bal['paid'], 2); ?> of ₹<?php echo number_format($bal['share'], 2); ?> share
                        </p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card animate-fadeInUp animate-delay-2">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-plus-circle"></i>
                Add Expense
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error mb-2">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="trip.php?id=<?php echo $trip_id; ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label>Description</label>
                        <input type="text" name="description" placeholder="e.g., Hotel booking" required>
                    </div>
                    <div class="form-group">
                        <label>Amount (₹)</label>
                        <input type="number" name="amount" step="0.01" min="0.01" placeholder="0.00" required>
                    </div>
                    <div class="form-group">
                        <label>Paid By</label>
                        <select name="paid_by" required>
                            <?php foreach ($members as $member): ?>
                                <option value="<?php echo (int)$member['id']; ?>">
                                    <?php echo htmlspecialchars($member['member_name'] ?? ($member['name'] ?? '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Expense
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($expenses)): ?>
        <div class="card animate-fadeInUp animate-delay-3">
            <div class="card-header">
                <div class="card-title">
                    <i class="fas fa-list"></i>
                    All Expenses
                </div>
            </div>
            <div class="item-list">
                <?php foreach ($expenses as $exp): ?>
                    <div class="item-row">
                        <div class="item-row-left">
                            <div class="item-avatar" style="background:linear-gradient(135deg,#f59e0b,#f97316);color:white;">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div class="item-details">
                                <h4><?php echo htmlspecialchars($exp['title']); ?></h4>
                                <p>
                                    Paid by <?php echo htmlspecialchars($exp['paid_by_member_id'] ?? 'Unknown'); ?>
                                    • <?php echo date('M j, Y', strtotime($exp['created_at'])); ?>
                                </p>
                            </div>
                        <div class="item-amount positive">
                            ₹<?php echo number_format((float)$exp['amount'], 2); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card animate-fadeInUp animate-delay-3">
        <div class="card-header">
            <div class="card-title">
                <i class="fas fa-map"></i>
                Location
            </div>
            <div class="map-container" id="map">
                <div class="map-placeholder">
                    <i class="fas fa-map-marked-alt"></i>
                    <p>Add Google Maps API key in <code>config.php</code> for live map</p>
                    <small>Destination: <?php echo htmlspecialchars($trip['destination']); ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

