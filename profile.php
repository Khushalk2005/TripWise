<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];

$st = $pdo->prepare('SELECT name, email, created_at FROM users WHERE user_id = ? LIMIT 1');
$st->execute([$userId]);
$user = $st->fetch();

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>TripWise - Profile</title>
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
        <div class="fw-bold fs-4">Profile</div>
        <div class="text-muted">User details and account information.</div>
      </div>
    </header>

    <div class="grid fade-in">
      <div class="card" style="grid-column: span 7;">
        <div class="label">Account</div>
        <div class="fw-bold fs-5 mt-1">Personal information</div>

        <div class="mt-3">
          <div class="mb-3">
            <div class="text-muted small">Name</div>
            <div class="fw-semibold fs-5"><?= htmlspecialchars((string)($user['name'] ?? '')) ?></div>
          </div>
          <div class="mb-3">
            <div class="text-muted small">Email</div>
            <div class="fw-semibold fs-5"><?= htmlspecialchars((string)($user['email'] ?? '')) ?></div>
          </div>
          <div>
            <div class="text-muted small">Created at</div>
            <div class="fw-semibold"><?= htmlspecialchars((string)($user['created_at'] ?? '')) ?></div>
          </div>
        </div>
      </div>

      <div class="card" style="grid-column: span 5;">
        <div class="label">Status</div>
        <div class="fw-bold fs-5 mt-1">Session management</div>
        <div class="mt-3 text-muted">
          Authentication uses PHP sessions. Passwords are stored using <b>password_hash</b> (bcrypt).
        </div>
      </div>
    </div>

  </main>
</div>
</body>
</html>

