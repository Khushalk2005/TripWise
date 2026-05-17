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

function computeSplits(PDO $pdo, int $expenseId, int $tripId): void {
    // Delete old splits then insert equal shares for current members
    $pdo->prepare('DELETE FROM expense_split WHERE expense_id = ?')->execute([$expenseId]);

    $members = $pdo->prepare('SELECT member_id FROM trip_members WHERE trip_id = ? ORDER BY member_id ASC');
    $members->execute([$tripId]);
    $memberRows = $members->fetchAll();
    $n = count($memberRows);
    if ($n === 0) return;

    $amtRow = $pdo->prepare('SELECT amount FROM expenses WHERE expense_id = ?');
    $amtRow->execute([$expenseId]);
    $amt = (float)$amtRow->fetch()['amount'];

    $base = $amt / $n;
    // distribute rounding cents to first few members to keep sum exact
    $roundedShares = [];
    $sum = 0.0;
    for ($i=0;$i<$n;$i++) {
        $shares = round($base, 2);
        $roundedShares[] = $shares;
        $sum += $shares;
    }
    $diff = round($amt - $sum, 2);
    // adjust diff by 0.01 steps
    $step = $diff > 0 ? 0.01 : -0.01;
    $steps = (int)round(abs($diff) / 0.01);
    for ($i=0;$i<$steps && $i<$n;$i++) {
        $roundedShares[$i] = $roundedShares[$i] + $step;
    }

    $ins = $pdo->prepare('INSERT INTO expense_split (expense_id, member_id, share_amount) VALUES (?, ?, ?)');
    for ($i=0;$i<$n;$i++) {
        $ins->execute([$expenseId, (int)$memberRows[$i]['member_id'], $roundedShares[$i]]);
    }
}

function getTripMembers(PDO $pdo, int $tripId): array {
    $st = $pdo->prepare('SELECT member_id, member_name FROM trip_members WHERE trip_id = ? ORDER BY member_name ASC');
    $st->execute([$tripId]);
    return $st->fetchAll();
}

function getBalances(PDO $pdo, int $tripId): array {
    // Who paid vs who owes using splits.
    $members = getTripMembers($pdo, $tripId);
    if (!$members) return [];

    // total paid per member
    $paidSt = $pdo->prepare('SELECT paid_by AS member_id, SUM(amount) AS paid FROM expenses WHERE trip_id = ? GROUP BY paid_by');
    $paidSt->execute([$tripId]);
    $paidMap = [];
    foreach ($paidSt->fetchAll() as $r) $paidMap[(int)$r['member_id']] = (float)$r['paid'];

    // total owed per member (sum of share_amount)
    $owedSt = $pdo->prepare('SELECT member_id, SUM(share_amount) AS owed FROM expense_split es JOIN expenses e ON e.expense_id = es.expense_id WHERE e.trip_id = ? GROUP BY member_id');
    $owedSt->execute([$tripId]);
    $owedMap = [];
    foreach ($owedSt->fetchAll() as $r) $owedMap[(int)$r['member_id']] = (float)$r['owed'];

    $balances = [];
    foreach ($members as $m) {
        $id = (int)$m['member_id'];
        $paid = $paidMap[$id] ?? 0.0;
        $owed = $owedMap[$id] ?? 0.0;
        $net = round($paid - $owed, 2); // + means paid more (should receive)
        $balances[$id] = ['member_id'=>$id,'member_name'=>$m['member_name'],'paid'=>$paid,'owed'=>$owed,'net'=>$net];
    }
    return array_values($balances);
}

function buildSettlement(array $balances): array {
    // Simple greedy settlement: debtors pay creditors.
    $creditors = [];
    $debtors = [];
    foreach ($balances as $b) {
        if ($b['net'] > 0.009) $creditors[] = ['id'=>$b['member_id'],'name'=>$b['member_name'],'amount'=>$b['net']];
        elseif ($b['net'] < -0.009) $debtors[] = ['id'=>$b['member_id'],'name'=>$b['member_name'],'amount'=>abs($b['net'])];
    }

    usort($creditors, fn($a,$b)=>$b['amount']<=>$a['amount']);
    usort($debtors, fn($a,$b)=>$b['amount']<=>$a['amount']);

    $i=0;$j=0;$out=[];
    while ($i<count($debtors) && $j<count($creditors)) {
        $d = &$debtors[$i];
        $c = &$creditors[$j];
        $pay = round(min($d['amount'],$c['amount']),2);
        if ($pay > 0) {
            $out[] = ['from'=>$d['name'], 'to'=>$c['name'], 'amount'=>$pay];
            $d['amount'] = round($d['amount'] - $pay,2);
            $c['amount'] = round($c['amount'] - $pay,2);
        }
        if ($d['amount'] <= 0.009) $i++;
        if ($c['amount'] <= 0.009) $j++;
    }
    return $out;
}

$tripId = isset($_GET['trip_id']) ? (int)$_GET['trip_id'] : 0;

if ($tripId && !ownsTrip($pdo, $userId, $tripId)) {
    $tripId = 0;
}

$activeTrip = null;
if ($tripId) {
    $stTrip = $pdo->prepare('SELECT trip_id, destination FROM trips WHERE trip_id = ? AND user_id = ? LIMIT 1');
    $stTrip->execute([$tripId, $userId]);
    $activeTrip = $stTrip->fetch();
}

// Auto-pick most recent trip if none provided
if (!$tripId) {
    $stFirst = $pdo->prepare('SELECT trip_id, destination FROM trips WHERE user_id = ? ORDER BY created_at DESC LIMIT 1');
    $stFirst->execute([$userId]);
    $activeTrip = $stFirst->fetch();
    if ($activeTrip) $tripId = (int)$activeTrip['trip_id'];
}

// Handle expense create
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_expense') {
    $title = trim((string)($_POST['title'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    $amount = (float)($_POST['amount'] ?? 0);
    $paidBy = (int)($_POST['paid_by'] ?? 0);

    if ($tripId && ownsTrip($pdo, $userId, $tripId)) {
        if ($title === '' || $category === '' || $amount <= 0 || $paidBy <= 0) {
            // keep silent; UI will show error via $err if needed
            $err = 'Please fill expense details correctly.';
        } else {
            $pdo->prepare('INSERT INTO expenses (trip_id, title, category, amount, paid_by, created_at) VALUES (?, ?, ?, ?, ?, NOW())')
                ->execute([$tripId, $title, $category, $amount, $paidBy]);
            $expenseId = (int)$pdo->lastInsertId();
            computeSplits($pdo, $expenseId, $tripId);
            header('Location: expenses.php?trip_id=' . $tripId);
            exit;
        }
    }
}

// Handle expense delete
if (isset($_GET['delete']) && $tripId) {
    $expenseId = (int)$_GET['delete'];
    $pdo->prepare('DELETE FROM expenses WHERE expense_id = ? AND trip_id = ?')->execute([$expenseId, $tripId]);
    header('Location: expenses.php?trip_id=' . $tripId);
    exit;
}

// Handle expense edit
$editingExpense = null;
if (isset($_GET['edit']) && $tripId) {
    $expenseId = (int)$_GET['edit'];
    $st = $pdo->prepare('SELECT * FROM expenses WHERE expense_id = ? AND trip_id = ?');
    $st->execute([$expenseId, $tripId]);
    $editingExpense = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_expense') {
    $expenseId = (int)($_POST['expense_id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $category = trim((string)($_POST['category'] ?? ''));
    $amount = (float)($_POST['amount'] ?? 0);
    $paidBy = (int)($_POST['paid_by'] ?? 0);

    if ($expenseId > 0 && $tripId) {
        $pdo->prepare('UPDATE expenses SET title=?, category=?, amount=?, paid_by=? WHERE expense_id=? AND trip_id=?')
            ->execute([$title, $category, $amount, $paidBy, $expenseId, $tripId]);
        computeSplits($pdo, $expenseId, $tripId);
        header('Location: expenses.php?trip_id=' . $tripId);
        exit;
    }
}

// Load UI data
$members = $tripId ? getTripMembers($pdo, $tripId) : [];

$expensesSt = $pdo->prepare('SELECT e.expense_id, e.title, e.category, e.amount, e.paid_by, e.created_at, tm.member_name AS paid_name FROM expenses e JOIN trip_members tm ON tm.member_id = e.paid_by WHERE e.trip_id = ? ORDER BY e.created_at DESC');
$expensesSt->execute([$tripId]);
$expenses = $expensesSt->fetchAll();

$balances = $tripId ? getBalances($pdo, $tripId) : [];
$settlement = $tripId ? buildSettlement($balances) : [];

// categories
$categories = ['Hotel','Food','Travel','Shopping','Activities','Miscellaneous'];

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>TripWise - Expenses</title>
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
      <a class="active" href="expenses.php"><i class="fa-solid fa-receipt"></i> Expenses</a>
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
        <div class="fw-bold fs-4">Expenses & Split</div>
        <div class="text-muted">Auto-splits every expense equally among trip members.</div>
      </div>
      <div class="right">
        <?php if ($tripId): ?>
          <div class="text-end">
            <div class="small text-muted">Active Trip</div>
            <div class="fw-bold"><?= htmlspecialchars((string)$activeTrip['destination']) ?></div>
          </div>
        <?php else: ?>
          <div class="text-muted">No trip available</div>
        <?php endif; ?>
      </div>
    </header>

    <?php if (! $tripId): ?>
      <div class="alert alert-warning mt-3 fade-in">Create/select a trip first in <a class="text-primary fw-semibold" href="trips.php">Trips</a>.</div>
    <?php else: ?>

      <?php if (isset($err) && $err): ?>
        <div class="alert alert-danger mt-3 fade-in"><?= htmlspecialchars($err) ?></div>
      <?php endif; ?>

      <div class="grid fade-in" style="grid-template-columns:repeat(12,1fr)">
        <div class="card" style="grid-column: span 7;">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="label">Add expense</div>
              <div class="fw-bold fs-5">Quick entry</div>
            </div>
            <i class="fa-solid fa-coins" style="color:var(--primary)"></i>
          </div>

          <?php if (!$members): ?>
            <div class="alert alert-info mt-3">Add members in <a class="text-primary fw-semibold" href="trips.php?trip_id=<?= (int)$tripId ?>">Trips</a> first.</div>
          <?php else: ?>

            <?php if ($editingExpense): ?>
              <form method="post" class="mt-3">
                <input type="hidden" name="action" value="update_expense"/>
                <input type="hidden" name="expense_id" value="<?= (int)$editingExpense['expense_id'] ?>"/>

                <div class="row g-2">
                  <div class="col-12 mb-2">
                    <label class="form-label fw-semibold">Title</label>
                    <input name="title" class="form-control" required value="<?= htmlspecialchars((string)$editingExpense['title']) ?>"/>
                  </div>
                  <div class="col-md-6 mb-2">
                    <label class="form-label fw-semibold">Category</label>
                    <select name="category" class="form-select" required>
                      <?php foreach($categories as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $editingExpense['category']===$c ? 'selected':'' ?>><?= htmlspecialchars($c) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-6 mb-2">
                    <label class="form-label fw-semibold">Amount (₹)</label>
                    <input name="amount" type="number" step="0.01" min="0" class="form-control" required value="<?= htmlspecialchars((string)$editingExpense['amount']) ?>"/>
                  </div>
                  <div class="col-12 mb-2">
                    <label class="form-label fw-semibold">Paid by</label>
                    <select name="paid_by" class="form-select" required>
                      <?php foreach($members as $m): ?>
                        <option value="<?= (int)$m['member_id'] ?>" <?= (int)$editingExpense['paid_by']===(int)$m['member_id'] ? 'selected':'' ?>><?= htmlspecialchars((string)$m['member_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12 d-flex gap-2 mt-1">
                    <button class="btn btn-primary w-50 fw-semibold" type="submit"><i class="fa-solid fa-floppy-disk me-2"></i>Update</button>
                    <a class="btn btn-soft w-50 fw-semibold" href="expenses.php?trip_id=<?= (int)$tripId ?>"><i class="fa-solid fa-xmark me-2"></i>Cancel</a>
                  </div>
                </div>
              </form>
            <?php else: ?>
              <form method="post" class="mt-3">
                <input type="hidden" name="action" value="add_expense"/>

                <div class="row g-2">
                  <div class="col-12 mb-2">
                    <label class="form-label fw-semibold">Title</label>
                    <input name="title" class="form-control" required placeholder="e.g., Hotel booking"/>
                  </div>
                  <div class="col-md-6 mb-2">
                    <label class="form-label fw-semibold">Category</label>
                    <select name="category" class="form-select" required>
                      <?php foreach($categories as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>"><?= htmlspecialchars($c) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-6 mb-2">
                    <label class="form-label fw-semibold">Amount (₹)</label>
                    <input name="amount" type="number" step="0.01" min="0" class="form-control" required placeholder="e.g., 1200"/>
                  </div>
                  <div class="col-12 mb-3">
                    <label class="form-label fw-semibold">Paid by</label>
                    <select name="paid_by" class="form-select" required>
                      <?php foreach($members as $m): ?>
                        <option value="<?= (int)$m['member_id'] ?>"><?= htmlspecialchars((string)$m['member_name']) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>

                <button class="btn btn-primary w-100 py-2 rounded-3 fw-semibold">
                  <i class="fa-solid fa-plus me-2"></i>Add Expense
                </button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>

        <div class="card" style="grid-column: span 5;">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="label">Settlement</div>
              <div class="fw-bold fs-5">Who owes whom</div>
            </div>
            <i class="fa-solid fa-hand-holding-dollar" style="color:var(--primary)"></i>
          </div>

          <div class="mt-3">
            <div class="text-muted small">Balances (paid - owed)</div>
            <div class="table-wrap mt-2">
              <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Member</th><th class="text-end">Net</th></tr></thead>
                <tbody>
                  <?php if ($balances): foreach ($balances as $b): ?>
                    <?php $net = (float)$b['net']; ?>
                    <tr>
                      <td class="fw-semibold"><?= htmlspecialchars((string)$b['member_name']) ?></td>
                      <td class="text-end fw-semibold" style="color: <?= $net>=0 ? 'var(--primary)' : '#ef4444' ?>">
                        <?= $net>=0 ? '+' : '' ?>₹ <?= number_format($net,2) ?>
                      </td>
                    </tr>
                  <?php endforeach; else: ?>
                    <tr><td colspan="2" class="text-muted">No balances yet.</td></tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>

            <div class="mt-3">
              <div class="text-muted small">Settlement summary</div>
              <div class="mt-2">
                <?php if ($settlement): foreach ($settlement as $s): ?>
                  <div class="d-flex justify-content-between align-items-center p-2 rounded-3" style="background:rgba(37,99,235,.06); border:1px solid rgba(37,99,235,.12); margin-bottom:10px;">
                    <div class="fw-semibold"><?= htmlspecialchars($s['from']) ?> owes <?= htmlspecialchars($s['to']) ?></div>
                    <div class="fw-bold">₹ <?= number_format((float)$s['amount'],2) ?></div>
                  </div>
                <?php endforeach; else: ?>
                  <div class="text-muted">All settled or add expenses to calculate.</div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <div class="card" style="grid-column: span 12;">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <div class="label">Expense history</div>
              <div class="fw-bold fs-5">Table & management</div>
            </div>
            <i class="fa-solid fa-table" style="color:var(--primary)"></i>
          </div>

          <div class="table-wrap mt-3">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Title</th>
                  <th>Category</th>
                  <th>Paid By</th>
                  <th>Amount</th>
                  <th>Created</th>
                  <th style="width:160px">Actions</th>
                </tr>
              </thead>
              <tbody>
              <?php if ($expenses): foreach ($expenses as $e): ?>
                <tr>
                  <td class="fw-semibold"><?= htmlspecialchars((string)$e['title']) ?></td>
                  <td><span class="badge text-bg-primary" style="background:rgba(37,99,235,.10); color: var(--primary); border:1px solid rgba(37,99,235,.22)"><?= htmlspecialchars((string)$e['category']) ?></span></td>
                  <td class="text-muted"><?= htmlspecialchars((string)$e['paid_name']) ?></td>
                  <td class="fw-semibold">₹ <?= number_format((float)$e['amount'],2) ?></td>
                  <td class="text-muted small"><?= htmlspecialchars((string)$e['created_at']) ?></td>
                  <td>
                    <div class="d-flex gap-2">
                      <a class="btn btn-soft btn-sm" href="expenses.php?trip_id=<?= (int)$tripId ?>&edit=<?= (int)$e['expense_id'] ?>"><i class="fa-solid fa-pen"></i></a>
                      <a class="btn btn-soft btn-sm" onclick="return confirm('Delete this expense?')" href="expenses.php?trip_id=<?= (int)$tripId ?>&delete=<?= (int)$e['expense_id'] ?>"><i class="fa-solid fa-trash"></i></a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; else: ?>
                <tr><td colspan="6" class="text-muted">No expenses yet. Add your first expense above.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      </div>

    <?php endif; ?>
  </main>
</div>
</body>
</html>

