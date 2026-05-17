<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

// --- Optional dummy data seed on first run per DB ---
$hasAny = (int)$pdo->query('SELECT COUNT(*) AS c FROM trips')->fetch()['c'];
if ($hasAny === 0) {
    // Create demo trip for first user (if exists)
    $firstUser = $pdo->query('SELECT user_id FROM users ORDER BY user_id ASC LIMIT 1')->fetch();
    if ($firstUser) {
        $demoTripId = null;
        $pdo->prepare('INSERT INTO trips (user_id, destination, days, start_date, end_date, persons, travel_mode, estimated_budget, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())')
            ->execute([
                (int)$firstUser['user_id'],
                'Goa',
                4,
                date('Y-m-d', strtotime('+1 day')),
                date('Y-m-d', strtotime('+4 days')),
                5,
                'Flights',
                20000
            ]);
        $demoTripId = (int)$pdo->lastInsertId();

        // Members
        $members = [
            ['Rahul', 'rahul@example.com', '9000000001'],
            ['Amit', 'amit@example.com', '9000000002'],
            ['Priya', 'priya@example.com', '9000000003'],
            ['Neha', 'neha@example.com', '9000000004'],
            ['Karan', 'karan@example.com', '9000000005'],
        ];
        $st = $pdo->prepare('INSERT INTO trip_members (trip_id, member_name, email, phone) VALUES (?, ?, ?, ?)');
        foreach ($members as $m) {
            $st->execute([$demoTripId, $m[0], $m[1], $m[2]]);
        }

        // Expenses
        $cats = ['Hotel', 'Food', 'Travel', 'Activities', 'Shopping', 'Miscellaneous'];
        $expSt = $pdo->prepare('INSERT INTO expenses (trip_id, title, category, amount, paid_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $expSt->execute([$demoTripId, 'Beach Resort', 'Hotel', 6000, 1]);
        $expSt->execute([$demoTripId, 'Dinner', 'Food', 2500, 2]);
        $expSt->execute([$demoTripId, 'Local Transport', 'Travel', 1800, 3]);
        $expSt->execute([$demoTripId, 'Museum Entry', 'Activities', 1200, 4]);
        $expSt->execute([$demoTripId, 'Snacks & Drinks', 'Miscellaneous', 700, 5]);

        // Itinerary
        $itSt = $pdo->prepare('INSERT INTO itinerary (trip_id, day_number, activity, location, notes, estimated_cost) VALUES (?, ?, ?, ?, ?, ?)');
        $itSt->execute([$demoTripId, 1, 'Arrival & Check-in', 'Candolim', 'Relax and explore nearby places.', 1800]);
        $itSt->execute([$demoTripId, 2, 'North Goa Tour', 'North Goa', 'Cabs for key spots.', 2500]);

        // Schedule
        $schSt = $pdo->prepare('INSERT INTO trip_schedule (trip_id, activity, start_time, end_time) VALUES (?, ?, ?, ?)');
        $schSt->execute([$demoTripId, 'Breakfast + Planning', '09:00:00', '10:00:00']);
        $schSt->execute([$demoTripId, 'Beach Time', '11:00:00', '13:30:00']);

        // Initialize location tracking with dummy coordinates (optional)
        $latBase = 15.4909; $lngBase = 73.8278;
        $locSt = $pdo->prepare('INSERT INTO location_tracking (trip_id, member_id, latitude, longitude, updated_at) VALUES (?, ?, ?, ?, NOW())');
        $memIds = $pdo->query('SELECT member_id FROM trip_members WHERE trip_id = ' . (int)$demoTripId)->fetchAll();
        $i = 0;
        foreach ($memIds as $row) {
            $i++;
            $locSt->execute([$demoTripId, (int)$row['member_id'], $latBase + ($i * 0.001), $lngBase + ($i * 0.001)]);
        }
    }
}

// --- Metrics for logged user ---
$counts = [
    'trips' => (int)$pdo->prepare('SELECT COUNT(*) c FROM trips WHERE user_id = ?')->execute([$userId]) ?: null,
];

$stTrips = $pdo->prepare('SELECT COUNT(*) AS c FROM trips WHERE user_id = ?');
$stTrips->execute([$userId]);
$totalTrips = (int)$stTrips->fetch()['c'];

$stMembers = $pdo->prepare('SELECT COUNT(*) AS c FROM trip_members tm JOIN trips t ON t.trip_id = tm.trip_id WHERE t.user_id = ?');
$stMembers->execute([$userId]);
$totalMembers = (int)$stMembers->fetch()['c'];

$stBudget = $pdo->prepare('SELECT COALESCE(SUM(estimated_budget),0) AS b FROM trips WHERE user_id = ?');
$stBudget->execute([$userId]);
$totalBudget = (float)$stBudget->fetch()['b'];

$stExpenses = $pdo->prepare('SELECT COALESCE(SUM(amount),0) AS e FROM expenses ex JOIN trips t ON t.trip_id = ex.trip_id WHERE t.user_id = ?');
$stExpenses->execute([$userId]);
$totalExpenses = (float)$stExpenses->fetch()['e'];

$remainingBudget = $totalBudget - $totalExpenses;
if ($remainingBudget < 0) $remainingBudget = 0;

// Upcoming activities: show soon schedule items
$stUpcoming = $pdo->prepare('SELECT t.destination, ts.activity, ts.start_time, ts.end_time, t.trip_id FROM trip_schedule ts JOIN trips t ON t.trip_id = ts.trip_id WHERE t.user_id = ? ORDER BY ts.start_time ASC LIMIT 4');
$stUpcoming->execute([$userId]);
$upcoming = $stUpcoming->fetchAll();

// Default selected trip for module pages
$stFirstTrip = $pdo->prepare('SELECT trip_id, destination FROM trips WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
$stFirstTrip->execute([$userId]);
$firstTrip = $stFirstTrip->fetch();
$activeTripId = $firstTrip ? (int)$firstTrip['trip_id'] : 0;

$percent = $totalBudget > 0 ? min(100, ($totalExpenses / $totalBudget) * 100) : 0;

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>TripWise - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="app">
  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="brand">
      <div class="logo"><i class="fa-solid fa-route"></i></div>
      <div>
        <div class="title">TripWise</div>
        <div class="small text-muted">SaaS Trip Suite</div>
      </div>
    </div>

    <nav class="nav">
      <a class="active" href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
      <a href="trips.php"><i class="fa-solid fa-map"></i> Trips</a>
      <a href="expenses.php"><i class="fa-solid fa-receipt"></i> Expenses</a>
      <a href="itinerary.php"><i class="fa-solid fa-calendar-days"></i> Itinerary</a>
      <a href="location.php"><i class="fa-solid fa-location-dot"></i> Live Location</a>
      <a href="reports.php"><i class="fa-solid fa-file-lines"></i> Reports</a>
    </nav>

    <div class="mt-4">
      <a class="text-muted small" href="profile.php" style="display:flex;gap:10px;align-items:center;padding:8px 12px;border-radius:14px;border:1px solid rgba(229,231,235,.7);background:rgba(255,255,255,.6)">
        <span class="avatar"><i class="fa-solid fa-user"></i></span>
        <span class="fw-semibold"><?= htmlspecialchars((string)$_SESSION['user_name']) ?></span>
      </a>
      <a class="btn btn-soft w-100 mt-2" href="logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
    </div>
  </aside>

  <!-- Main -->
  <main class="main">
    <header class="topbar fade-in">
      <div>
        <div class="fw-bold fs-4">Dashboard</div>
        <div class="text-muted">Manage trips, expenses, schedules & real-time location.</div>
      </div>
      <div class="right">
        <div class="text-end">
          <div class="small text-muted">Active Trip</div>
          <div class="fw-bold"><?= $activeTripId ? htmlspecialchars((string)$firstTrip['destination']) : 'No trip yet' ?></div>
        </div>
      </div>
    </header>

    <section class="grid fade-in">
      <div class="card"><div class="icon"><i class="fa-solid fa-route"></i></div><div class="label">Total Trips</div><div class="kpi"><?= $totalTrips ?></div></div>
      <div class="card"><div class="icon"><i class="fa-solid fa-users"></i></div><div class="label">Number of Members</div><div class="kpi"><?= $totalMembers ?></div></div>
      <div class="card"><div class="icon"><i class="fa-solid fa-money-bill-wave"></i></div><div class="label">Total Budget</div><div class="kpi">₹ <?= number_format($totalBudget,0) ?></div></div>
      <div class="card"><div class="icon"><i class="fa-solid fa-receipt"></i></div><div class="label">Total Expenses</div><div class="kpi">₹ <?= number_format($totalExpenses,0) ?></div></div>

      <div class="card" style="grid-column: span 6;">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="label">Remaining Budget</div>
            <div class="kpi mb-0">₹ <?= number_format($remainingBudget,0) ?></div>
          </div>
          <div class="text-end">
            <div class="label">Budget Used</div>
            <div class="fw-bold" style="font-size:20px;"><?= round($percent) ?>%</div>
          </div>
        </div>
        <div class="mt-3 progress">
          <div class="progress-bar" style="width: <?= $percent ?>%; background: linear-gradient(90deg, #2563eb, #60a5fa);"></div>
        </div>
        <div class="small text-muted mt-2">Estimated vs Actual spending for all your trips.</div>
      </div>

      <div class="card" style="grid-column: span 6;">
        <div class="d-flex justify-content-between">
          <div>
            <div class="label">Expense Analytics</div>
            <div class="fw-bold" style="font-size:20px;">Categories Breakdown</div>
          </div>
          <div class="icon" style="background:rgba(37,99,235,.08)"><i class="fa-solid fa-chart-pie"></i></div>
        </div>
        <div class="mt-3" style="height:210px">
          <canvas id="expenseChart"></canvas>
        </div>
      </div>
    </section>

    <section class="grid fade-in" style="grid-template-columns: repeat(12,1fr)">
      <div class="card" style="grid-column: span 7;">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="label">Upcoming Activities</div>
            <div class="fw-bold" style="font-size:20px;">Next scheduled items</div>
          </div>
          <i class="fa-solid fa-bell" style="color:var(--primary)"></i>
        </div>
        <div class="table-wrap mt-3">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Trip</th>
                <th>Activity</th>
                <th>Time</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($upcoming): foreach ($upcoming as $u): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars((string)$u['destination']) ?></td>
                  <td><?= htmlspecialchars((string)$u['activity']) ?></td>
                  <td class="text-muted"><?= htmlspecialchars((string)$u['start_time']) ?> - <?= htmlspecialchars((string)$u['end_time']) ?></td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="3" class="text-muted">No upcoming schedules yet.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card" style="grid-column: span 5;">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="label">Quick Actions</div>
            <div class="fw-bold" style="font-size:20px;">Start planning</div>
          </div>
          <i class="fa-solid fa-wand-magic-sparkles" style="color:var(--primary)"></i>
        </div>
        <div class="mt-3 d-grid gap-2">
          <a class="btn btn-soft fw-semibold" href="trips.php"><i class="fa-solid fa-plus me-2"></i> Create / Manage Trips</a>
          <a class="btn btn-soft fw-semibold" href="expenses.php"><i class="fa-solid fa-plus me-2"></i> Add Expenses</a>
          <a class="btn btn-soft fw-semibold" href="itinerary.php"><i class="fa-solid fa-plus me-2"></i> Add Itinerary</a>
          <a class="btn btn-soft fw-semibold" href="location.php"><i class="fa-solid fa-location-dot me-2"></i> Track Live Location</a>
        </div>

        <div class="mt-4">
          <div class="label">Monthly spending (last 6 months)</div>
          <div class="mt-2" style="height:210px">
            <canvas id="monthChart"></canvas>
          </div>
        </div>
      </div>
    </section>
  </main>
</div>

<script>
  // Expense category pie chart
  const expenseData = <?php
    $catSt = $pdo->prepare('SELECT category, SUM(amount) AS total FROM expenses ex JOIN trips t ON t.trip_id = ex.trip_id WHERE t.user_id = ? GROUP BY category');
    $catSt->execute([$userId]);
    $rows = $catSt->fetchAll();
    $labels = [];
    $values = [];
    foreach ($rows as $r){
      $labels[] = $r['category'];
      $values[] = (float)$r['total'];
    }
    echo json_encode(['labels'=>$labels,'values'=>$values]);
  ?>;

  const ctx1 = document.getElementById('expenseChart');
  new Chart(ctx1, {
    type: 'pie',
    data: {
      labels: expenseData.labels,
      datasets: [{
        data: expenseData.values,
        backgroundColor: ['#2563eb','#60a5fa','#22c55e','#f59e0b','#ef4444','#a855f7'],
        borderWidth: 0
      }]
    },
    options: { responsive:true, plugins:{ legend:{ position:'bottom' } } }
  });

  const monthData = <?php
    $mSt = $pdo->prepare('SELECT DATE_FORMAT(created_at, "%Y-%m") AS ym, SUM(amount) AS total FROM expenses ex JOIN trips t ON t.trip_id = ex.trip_id WHERE t.user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym');
    $mSt->execute([$userId]);
    $rows = $mSt->fetchAll();
    $labels=[];$vals=[];
    foreach($rows as $r){$labels[]=$r['ym'];$vals[]=(float)$r['total'];}
    echo json_encode(['labels'=>$labels,'values'=>$vals]);
  ?>;

  new Chart(document.getElementById('monthChart'), {
    type: 'bar',
    data: { labels: monthData.labels, datasets: [{
      label: 'Spent',
      data: monthData.values,
      backgroundColor: 'rgba(37,99,235,.28)',
      borderColor: '#2563eb',
      borderWidth: 1
    }]},
    options: { responsive:true, plugins:{ legend:{ display:false } }, scales:{ y:{ beginAtZero:true } } }
  });
</script>
</body>
</html>

