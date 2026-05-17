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
if ($tripId && !ownsTrip($pdo, $userId, $tripId)) $tripId = 0;
if (!$tripId) {
    $st = $pdo->prepare('SELECT trip_id FROM trips WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
    $st->execute([$userId]);
    $row = $st->fetch();
    if ($row) $tripId = (int)$row['trip_id'];
}

$members = [];
$trip = null;
if ($tripId) {
    $stTrip = $pdo->prepare('SELECT trip_id, destination FROM trips WHERE trip_id = ? AND user_id = ?');
    $stTrip->execute([$tripId, $userId]);
    $trip = $stTrip->fetch();

    $stMem = $pdo->prepare('SELECT member_id, member_name FROM trip_members WHERE trip_id = ? ORDER BY member_name');
    $stMem->execute([$tripId]);
    $members = $stMem->fetchAll();
}

// Choose current member for this browser (simple UI selector)
$currentMemberId = isset($_GET['member_id']) ? (int)$_GET['member_id'] : 0;
if ($currentMemberId) {
    // verify belongs
    $st = $pdo->prepare('SELECT 1 FROM trip_members WHERE trip_id = ? AND member_id = ?');
    $st->execute([$tripId, $currentMemberId]);
    if (!$st->fetch()) $currentMemberId = 0;
}

// HTML API requires Google Maps key (placeholder)
$googleKey = 'YOUR_GOOGLE_MAPS_API_KEY';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>TripWise - Live Location</title>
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
      <a class="active" href="location.php"><i class="fa-solid fa-location-dot"></i> Live Location</a>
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
        <div class="fw-bold fs-4">Live Location Tracking</div>
        <div class="text-muted">Browser Geolocation + AJAX refresh every 10 seconds.</div>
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
        <div class="card" style="grid-column: span 5;">
          <div class="label">This device</div>
          <div class="fw-bold fs-5">Select your member identity</div>
          <div class="text-muted small mt-1">Markers on the map will use the selected member.</div>

          <form method="get" class="mt-3">
            <input type="hidden" name="trip_id" value="<?= (int)$tripId ?>" />
            <div class="mb-3">
              <label class="form-label fw-semibold">Member</label>
              <select name="member_id" class="form-select" required>
                <option value="">Select...</option>
                <?php foreach ($members as $m): ?>
                  <option value="<?= (int)$m['member_id'] ?>" <?= $currentMemberId===(int)$m['member_id'] ? 'selected':'' ?>><?= htmlspecialchars((string)$m['member_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button class="btn btn-soft w-100 fw-semibold" type="submit">
              <i class="fa-solid fa-user-check me-2"></i>Confirm identity
            </button>
          </form>

          <?php if ($currentMemberId): ?>
            <div class="alert alert-info mt-3 py-2">
              You are tracking as <b><?= htmlspecialchars((string)array_values(array_filter($members, fn($x)=> (int)$x['member_id']===$currentMemberId))[0]['member_name'] ?? '') ?></b>.
            </div>
            <div class="d-grid gap-2 mt-3">
              <button id="startTrackingBtn" class="btn btn-primary fw-semibold">
                <i class="fa-solid fa-location-crosshairs me-2"></i>Start tracking
              </button>
              <div class="small text-muted">Location updates will post to `api/update_location.php`.</div>
            </div>
          <?php else: ?>
            <div class="alert alert-warning mt-3">Select member identity first.</div>
          <?php endif; ?>
        </div>

        <div class="card" style="grid-column: span 7;">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="label">Trip map</div>
              <div class="fw-bold fs-5">Member markers</div>
            </div>
            <i class="fa-solid fa-map-location-dot" style="color:var(--primary)"></i>
          </div>
          <div id="map" style="height:520px" class="mt-3 rounded-4 overflow-hidden border"></div>
        </div>
      </div>

    <?php endif; ?>
  </main>
</div>

<script>
  const TRIP_ID = <?= (int)$tripId ?>;
  const MEMBER_ID = <?= (int)$currentMemberId ?>;
  const GOOGLE_KEY = <?= json_encode($googleKey) ?>;

  function apiFetchLocations() {
    return fetch(`api/fetch_location.php?trip_id=${encodeURIComponent(TRIP_ID)}`, { credentials: 'same-origin' })
      .then(r => r.json());
  }

  function apiUpdateLocation(lat, lng) {
    return fetch('api/update_location.php', {
      method: 'POST',
      headers: {'Content-Type':'application/x-www-form-urlencoded'},
      body: new URLSearchParams({ trip_id: TRIP_ID, member_id: MEMBER_ID, latitude: lat, longitude: lng })
    }).then(r => r.json());
  }
</script>

<script src="https://maps.googleapis.com/maps/api/js?key=<?= htmlspecialchars($googleKey) ?>&libraries=places"></script>
<script>
  let map;
  let markers = new Map();

  function ensureMap() {
    if (map) return;
    map = new google.maps.Map(document.getElementById('map'), {
      center: { lat: 20.5937, lng: 78.9629 },
      zoom: 5,
      mapId: undefined
    });
  }

  function setMarkers(locations) {
    const seen = new Set();
    for (const loc of locations) {
      const key = String(loc.member_id);
      seen.add(key);
      const pos = { lat: parseFloat(loc.latitude), lng: parseFloat(loc.longitude) };

      if (!markers.has(key)) {
        const m = new google.maps.Marker({
          position: pos,
          map,
          title: loc.member_name
        });
        const info = new google.maps.InfoWindow({ content: `<b>${loc.member_name}</b><br/><small>${loc.updated_at}</small>` });
        m.addListener('click', () => info.open({ anchor: m, map, shouldFocus: false }));
        markers.set(key, m);
      } else {
        markers.get(key).setPosition(pos);
      }
    }

    // remove old
    for (const [key, marker] of markers.entries()) {
      if (!seen.has(key)) {
        marker.setMap(null);
        markers.delete(key);
      }
    }
  }

  async function refreshLoop() {
    if (!TRIP_ID) return;
    ensureMap();

    try {
      const data = await apiFetchLocations();
      if (data && data.success) {
        setMarkers(data.locations);
      }
    } catch (e) {
      console.error(e);
    }

    setTimeout(refreshLoop, 10000);
  }

  async function startTracking() {
    if (!TRIP_ID || !MEMBER_ID) return;
    if (!navigator.geolocation) {
      alert('Geolocation not supported in this browser.');
      return;
    }

    navigator.geolocation.watchPosition(
      async (pos) => {
        const lat = pos.coords.latitude;
        const lng = pos.coords.longitude;
        try {
          await apiUpdateLocation(lat, lng);
        } catch (e) {
          console.error(e);
        }
      },
      (err) => {
        alert('Location permission error: ' + err.message);
      },
      { enableHighAccuracy: true, maximumAge: 2000, timeout: 10000 }
    );

    alert('Tracking started. Markers will update for all members.');
  }

  document.addEventListener('DOMContentLoaded', () => {
    refreshLoop();
    const btn = document.getElementById('startTrackingBtn');
    if (btn) btn.addEventListener('click', startTracking);
  });
</script>
</body>
</html>

