<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$err = '';

// Create trip
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $destination = trim((string)($_POST['destination'] ?? ''));
    $days = (int)($_POST['days'] ?? 0);
    $startDate = (string)($_POST['start_date'] ?? '');
    $endDate = (string)($_POST['end_date'] ?? '');
    $persons = (int)($_POST['persons'] ?? 0);
    $travelMode = trim((string)($_POST['travel_mode'] ?? ''));
    $estimatedBudget = (float)($_POST['estimated_budget'] ?? 0);

    if ($destination === '' || $days <= 0 || !$startDate || !$endDate || $persons <= 0 || $travelMode === '' || $estimatedBudget <= 0) {
        $err = 'Please fill all trip fields correctly.';
    } else {
        $st = $pdo->prepare('INSERT INTO trips (user_id, destination, days, start_date, end_date, persons, travel_mode, estimated_budget, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
        $st->execute([$userId, $destination, $days, $startDate, $endDate, $persons, $travelMode, $estimatedBudget]);
        header('Location: trips.php');
        exit;
    }
}

// Delete trip
if (isset($_GET['delete'])) {
    $tripId = (int)$_GET['delete'];
    $pdo->prepare('DELETE FROM trips WHERE trip_id = ? AND user_id = ?')->execute([$tripId, $userId]);
    header('Location: trips.php');
    exit;
}

// List trips
$stTrips = $pdo->prepare('SELECT trip_id, destination, days, start_date, end_date, persons, travel_mode, estimated_budget, created_at FROM trips WHERE user_id = ? ORDER BY created_at DESC');
$stTrips->execute([$userId]);
$trips = $stTrips->fetchAll();

$stMembers = null;
$selectedTripId = isset($_GET['trip_id']) ? (int)$_GET['trip_id'] : (count($trips) ? (int)$trips[0]['trip_id'] : 0);
if ($selectedTripId) {
    $stMembers = $pdo->prepare('SELECT member_id, member_name, email, phone FROM trip_members WHERE trip_id = ?');
    $stMembers->execute([$selectedTripId]);
    $members = $stMembers->fetchAll();
} else {
    $members = [];
}

// Add members
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_member') {
    $tripId = (int)($_POST['trip_id'] ?? 0);
    $memberName = trim((string)($_POST['member_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));

    // ensure trip belongs to user
    $owns = $pdo->prepare('SELECT trip_id FROM trips WHERE trip_id = ? AND user_id = ?');
    $owns->execute([$tripId, $userId]);
    if (!$owns->fetch()) {
        $err = 'Invalid trip.';
    } elseif ($memberName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '') {
        $err = 'Please provide valid member details.';
    } else {
        $pdo->prepare('INSERT INTO trip_members (trip_id, member_name, email, phone) VALUES (?, ?, ?, ?)')
            ->execute([$tripId, $memberName, $email, $phone]);
        header('Location: trips.php?trip_id=' . $tripId);
        exit;
    }
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>TripWise - Trips</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../assets/css/style.css" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet" />
</head>
<body>
<div class="app">
  <aside class="sidebar">
    <div class="brand">
      <div class="logo"><i class="fa-solid fa-route"></i></div>
      <div>
        <div class="title">TripWise</div>
        <div class="small text-muted">SaaS Trip Suite</div>
      </div>
    </div>

    <nav class="nav">
      <a href="dashboard.php"><i class="fa-solid fa-house"></i> Dashboard</a>
      <a class="active" href="trips.php"><i class="fa-solid fa-map"></i> Trips</a>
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

  <main class="main">
    <header class="topbar fade-in">
      <div>
        <div class="fw-bold fs-4">Trips</div>
        <div class="text-muted">Create trips and manage group members.</div>
      </div>
      <div class="right">
        <a class="btn btn-soft fw-semibold" href="expenses.php"><i class="fa-solid fa-arrow-right me-2"></i> Next: Expenses</a>
      </div>
    </header>

    <?php if ($err): ?>
      <div class="alert alert-danger mt-3 fade-in"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <div class="grid fade-in" style="grid-template-columns:repeat(12,1fr)">
      <div class="card" style="grid-column: span 7;">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="label">Your trips</div>
            <div class="fw-bold fs-5">Create & manage</div>
          </div>
          <i class="fa-solid fa-plane-departure" style="color:var(--primary)"></i>
        </div>

        <div class="table-wrap mt-3">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Destination</th>
                <th>Dates</th>
                <th>Budget</th>
                <th style="width:120px">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($trips): foreach ($trips as $t): ?>
                <tr>
                  <td>
                    <a class="fw-semibold" href="trips.php?trip_id=<?= (int)$t['trip_id'] ?>"><?= htmlspecialchars((string)$t['destination']) ?></a>
                    <div class="text-muted small">Mode: <?= htmlspecialchars((string)$t['travel_mode']) ?> • <?= (int)$t['persons'] ?> people</div>
                  </td>
                  <td class="text-muted"><?= htmlspecialchars((string)$t['start_date']) ?> to <?= htmlspecialchars((string)$t['end_date']) ?></td>
                  <td class="fw-semibold">₹ <?= number_format((float)$t['estimated_budget'],0) ?></td>
                  <td>
                    <div class="d-flex gap-2">
                      <a class="btn btn-soft btn-sm" href="expenses.php?trip_id=<?= (int)$t['trip_id'] ?>"><i class="fa-solid fa-receipt"></i></a>
                      <a class="btn btn-soft btn-sm" onclick="return confirm('Delete this trip?')" href="trips.php?delete=<?= (int)$t['trip_id'] ?>"><i class="fa-solid fa-trash"></i></a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="4" class="text-muted">No trips yet. Create your first trip below.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card" style="grid-column: span 5;">
        <div class="label">Create trip</div>
        <div class="fw-bold fs-5">Trip details</div>

        <form method="post" class="mt-3" aria-label="Create trip">
          <input type="hidden" name="action" value="create"/>
          <div class="mb-3">
            <label class="form-label fw-semibold">Destination</label>
            <input name="destination" class="form-control" required />
          </div>
          <div class="row g-2">
            <div class="col-6 mb-3">
              <label class="form-label fw-semibold">Number of Days</label>
              <input name="days" type="number" class="form-control" min="1" required />
            </div>
            <div class="col-6 mb-3">
              <label class="form-label fw-semibold">Number of People</label>
              <input name="persons" type="number" class="form-control" min="1" required />
            </div>
          </div>
          <div class="row g-2">
            <div class="col-6 mb-3">
              <label class="form-label fw-semibold">Start Date</label>
              <input name="start_date" type="date" class="form-control" required />
            </div>
            <div class="col-6 mb-3">
              <label class="form-label fw-semibold">End Date</label>
              <input name="end_date" type="date" class="form-control" required />
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Travel Mode</label>
            <select name="travel_mode" class="form-select" required>
              <option value="Flights">Flights</option>
              <option value="Train">Train</option>
              <option value="Road Trip">Road Trip</option>
              <option value="Bus">Bus</option>
              <option value="Other">Other</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Estimated Budget (₹)</label>
            <input name="estimated_budget" type="number" step="0.01" class="form-control" min="0" required />
          </div>

          <button class="btn btn-primary w-100 py-2 rounded-3 fw-semibold">
            <i class="fa-solid fa-plus me-2"></i>Create Trip
          </button>
        </form>
      </div>
    </div>

    <div class="grid fade-in" style="grid-template-columns:repeat(12,1fr)">
      <div class="card" style="grid-column: span 12;">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <div class="label">Members</div>
            <div class="fw-bold fs-5">Trip group list</div>
            <div class="text-muted small">Manage members for the selected trip.</div>
          </div>
          <i class="fa-solid fa-users" style="color:var(--primary)"></i>
        </div>

        <div class="row g-3 mt-2">
          <div class="col-lg-7">
            <div class="table-wrap">
              <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Name</th><th>Email</th><th>Phone</th></tr></thead>
                <tbody>
                <?php if ($members): foreach ($members as $m): ?>
                  <tr>
                    <td class="fw-semibold"><?= htmlspecialchars((string)$m['member_name']) ?></td>
                    <td class="text-muted"><?= htmlspecialchars((string)$m['email']) ?></td>
                    <td class="text-muted"><?= htmlspecialchars((string)$m['phone']) ?></td>
                  </tr>
                <?php endforeach; else: ?>
                  <tr><td colspan="3" class="text-muted">Select a trip and add members.</td></tr>
                <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="col-lg-5">
            <form method="post" class="p-2">
              <input type="hidden" name="action" value="add_member"/>
              <input type="hidden" name="trip_id" value="<?= (int)$selectedTripId ?>"/>

              <div class="mb-3">
                <label class="form-label fw-semibold">Member Name</label>
                <input name="member_name" class="form-control" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Email</label>
                <input name="email" type="email" class="form-control" required />
              </div>
              <div class="mb-3">
                <label class="form-label fw-semibold">Phone</label>
                <input name="phone" class="form-control" required />
              </div>

              <button class="btn btn-soft w-100 fw-semibold" <?= $selectedTripId ? '' : 'disabled' ?> >
                <i class="fa-solid fa-user-plus me-2"></i>Add Member
              </button>
              <?php if (!$selectedTripId): ?>
                <div class="text-muted small mt-2">Create/select a trip to add members.</div>
              <?php endif; ?>
            </form>

            <div class="mt-3">
              <a class="btn btn-primary w-100" href="expenses.php?trip_id=<?= (int)$selectedTripId ?>" <?= $selectedTripId ? '' : 'style="pointer-events:none;opacity:.6"' ?>>
                <i class="fa-solid fa-receipt me-2"></i>Go to Expense Split
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </main>
</div>

</body>
</html>

