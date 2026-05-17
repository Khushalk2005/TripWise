<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

function ownsTrip(PDO $pdo, int $userId, int $tripId): bool {
    $st = $pdo->prepare('SELECT 1 FROM trips WHERE trip_id = ? AND user_id = ? LIMIT 1');
    $st->execute([$tripId, $userId]);
    return (bool)$st->fetch();
}

$tripId = isset($_GET['trip_id']) ? (int)$_GET['trip_id'] : 0;
if ($tripId && !ownsTrip($pdo, $userId, $tripId)) {
    $tripId = 0;
}

if (!$tripId) {
    $st = $pdo->prepare('SELECT trip_id FROM trips WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
    $st->execute([$userId]);
    $row = $st->fetch();
    if ($row) $tripId = (int)$row['trip_id'];
}

// add activity
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_activity') {
    $day = (int)($_POST['day_number'] ?? 0);
    $activity = trim((string)($_POST['activity'] ?? ''));
    $location = trim((string)($_POST['location'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));
    $cost = (float)($_POST['estimated_cost'] ?? 0);

    if ($tripId && ownsTrip($pdo, $userId, $tripId) && $day > 0 && $activity !== '' && $location !== '') {
        $pdo->prepare('INSERT INTO itinerary (trip_id, day_number, activity, location, notes, estimated_cost) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$tripId, $day, $activity, $location, $notes, $cost]);
        header('Location: itinerary.php?trip_id=' . $tripId);
        exit;
    }
}

// delete itinerary item
if (isset($_GET['delete']) && $tripId) {
    $itId = (int)$_GET['delete'];
    $pdo->prepare('DELETE FROM itinerary WHERE itinerary_id = ? AND trip_id = ?')->execute([$itId, $tripId]);
    header('Location: itinerary.php?trip_id=' . $tripId);
    exit;
}

$activities = [];
$trip = null;
if ($tripId) {
    $stTrip = $pdo->prepare('SELECT trip_id, destination, days, start_date, end_date FROM trips WHERE trip_id = ? AND user_id = ?');
    $stTrip->execute([$tripId, $userId]);
    $trip = $stTrip->fetch();

    $st = $pdo->prepare('SELECT itinerary_id, day_number, activity, location, notes, estimated_cost FROM itinerary WHERE trip_id = ? ORDER BY day_number ASC, itinerary_id ASC');
    $st->execute([$tripId]);
    $activities = $st->fetchAll();
}

// group by day
$byDay = [];
foreach ($activities as $a) {
    $d = (int)$a['day_number'];
    $byDay[$d][] = $a;
}
ksort($byDay);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>TripWise - Itinerary</title>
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
      <a href="trips.php"><i class="fa-solid fa-map"></i> Trips</a>
      <a href="expenses.php"><i class="fa-solid fa-receipt"></i> Expenses</a>
      <a class="active" href="itinerary.php"><i class="fa-solid fa-calendar-days"></i> Itinerary</a>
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
        <div class="fw-bold fs-4">Itinerary</div>
        <div class="text-muted">Day-wise activities, locations & notes.</div>
      </div>
      <div class="right">
        <?php if ($trip): ?>
          <div class="text-end">
            <div class="small text-muted">Trip</div>
            <div class="fw-bold"><?= htmlspecialchars((string)$trip['destination']) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </header>

    <?php if (!$tripId): ?>
      <div class="alert alert-warning mt-3">Create/select a trip first in <a class="text-primary fw-semibold" href="trips.php">Trips</a>.</div>
    <?php else: ?>

      <div class="grid fade-in" style="grid-template-columns:repeat(12,1fr)">
        <div class="card" style="grid-column: span 7;">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="label">Planned itinerary</div>
              <div class="fw-bold fs-5">Timeline by day</div>
            </div>
            <i class="fa-solid fa-route" style="color:var(--primary)"></i>
          </div>

          <div class="mt-3">
            <?php if ($byDay): foreach ($byDay as $day => $items): ?>
              <div class="p-3 rounded-4 mb-3" style="background:rgba(37,99,235,.06); border:1px solid rgba(37,99,235,.12)">
                <div class="fw-bold fs-5">Day <?= (int)$day ?></div>
                <div class="text-muted small"><?= count($items) ?> item(s)</div>

                <div class="mt-2">
                  <?php foreach ($items as $it): ?>
                    <div class="d-flex justify-content-between align-items-start gap-3 p-2 rounded-3 mb-2" style="background:#fff; border:1px solid var(--border)">
                      <div>
                        <div class="fw-semibold"><?= htmlspecialchars((string)$it['activity']) ?></div>
                        <div class="text-muted small"><i class="fa-solid fa-location-dot me-2" style="color:var(--primary)"></i><?= htmlspecialchars((string)$it['location']) ?></div>
                        <?php if (!empty($it['notes'])): ?>
                          <div class="text-muted small mt-1">📝 <?= htmlspecialchars((string)$it['notes']) ?></div>
                        <?php endif; ?>
                      </div>
                      <div class="text-end">
                        <div class="fw-bold">₹ <?= number_format((float)$it['estimated_cost'],2) ?></div>
                        <a class="btn btn-soft btn-sm mt-2" href="itinerary.php?trip_id=<?= (int)$tripId ?>&delete=<?= (int)$it['itinerary_id'] ?>" onclick="return confirm('Delete this itinerary item?')">
                          <i class="fa-solid fa-trash"></i>
                        </a>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endforeach; else: ?>
              <div class="text-muted">No itinerary items yet. Add one using the form on the right.</div>
            <?php endif; ?>
          </div>
        </div>

        <div class="card" style="grid-column: span 5;">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="label">Add activity</div>
              <div class="fw-bold fs-5">Plan a day</div>
            </div>
            <i class="fa-solid fa-plus" style="color:var(--primary)"></i>
          </div>

          <form method="post" class="mt-3">
            <input type="hidden" name="action" value="add_activity" />
            <div class="mb-3">
              <label class="form-label fw-semibold">Day Number</label>
              <input name="day_number" type="number" min="1" class="form-control" required value="1" />
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Activity</label>
              <input name="activity" class="form-control" required placeholder="e.g., City walk" />
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Location</label>
              <input name="location" class="form-control" required placeholder="e.g., Old Town" />
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Notes</label>
              <textarea name="notes" class="form-control" rows="3" placeholder="Any important details..."></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label fw-semibold">Estimated Cost (₹)</label>
              <input name="estimated_cost" type="number" step="0.01" min="0" class="form-control" value="0" />
            </div>
            <button class="btn btn-primary w-100 py-2 rounded-3 fw-semibold">
              <i class="fa-solid fa-plus me-2"></i>Add to itinerary
            </button>
          </form>
        </div>
      </div>

    <?php endif; ?>
  </main>
</div>
</body>
</html>

