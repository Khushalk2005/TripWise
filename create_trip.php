<?php
/**
 * TripWise - Create New Trip Page
 */
require_once 'config.php';
require_once 'includes/auth.php';
requireLogin();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $destination = trim($_POST['destination'] ?? '');
    $days = intval($_POST['days'] ?? 0);
    $members = array_filter(array_map('trim', $_POST['members'] ?? []));

    if (empty($destination)) {
        $error = 'Please enter a destination.';
    } elseif ($days < 1) {
        $error = 'Trip must be at least 1 day.';
    } elseif (count($members) < 1) {
        $error = 'Please add at least one member.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO trips (user_id, destination, days, people_count) VALUES (?, ?, ?, ?)"
        );

        if ($stmt->execute([$_SESSION['user_id'], $destination, $days, count($members)])) {
            $trip_id = (int)$pdo->lastInsertId();

            // Insert members into trip_members.
            // Your project may contain multiple DB schema variants (member_name vs other column).
            // Detect the actual column name at runtime and insert accordingly.
            $colsStmt = $pdo->prepare("SHOW COLUMNS FROM trip_members");
            $colsStmt->execute();
            $cols = $colsStmt->fetchAll();
            $colNames = array_map(fn($c) => $c['Field'], $cols);

            if (in_array('member_name', $colNames, true)) {
                $stmtMembers = $pdo->prepare(
                    "INSERT INTO trip_members (trip_id, member_name) VALUES (?, ?)"
                );
                foreach ($members as $member) {
                    $stmtMembers->execute([$trip_id, $member]);
                }
            } elseif (in_array('name', $colNames, true)) {
                $stmtMembers = $pdo->prepare(
                    "INSERT INTO trip_members (trip_id, name) VALUES (?, ?)"
                );
                foreach ($members as $member) {
                    $stmtMembers->execute([$trip_id, $member]);
                }
            } else {
                throw new Exception('Unsupported trip_members schema: missing member_name/name column.');
            }



            header("Location: trip.php?id=$trip_id");
            exit;
        }

        $error = 'Failed to create trip. Please try again.';
    }
}

$page_title = 'Create New Trip';
require_once 'includes/header.php';
?>

<div class="card animate-fadeInUp">
    <div class="card-header">
        <div class="card-title">
            <i class="fas fa-plus-circle"></i>
            Create New Trip
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error mb-2">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="create_trip.php">
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-map-marker-alt mr-1"></i> Destination</label>
                    <input
                        type="text"
                        name="destination"
                        placeholder="e.g., Paris, France"
                        required
                        value="<?php echo isset($_POST['destination']) ? htmlspecialchars($_POST['destination']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-calendar-alt mr-1"></i> Number of Days</label>
                    <input
                        type="number"
                        name="days"
                        min="1"
                        max="90"
                        placeholder="e.g., 5"
                        required
                        value="<?php echo isset($_POST['days']) ? htmlspecialchars($_POST['days']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label><i class="fas fa-users mr-1"></i> Trip Members</label>
                    <p style="font-size:13px;color:#64748b;margin-bottom:12px;">
                        Add all people who will share expenses on this trip.
                    </p>

                    <div id="memberList" class="item-list mb-2"></div>

                    <button type="button" class="btn btn-secondary btn-sm" onclick="addMember()">
                        <i class="fas fa-plus"></i> Add Member
                    </button>
                    <input type="hidden" id="people_count" name="people_count" value="0">
                </div>

                <div class="flex gap-2 mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> Create Trip
                    </button>
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
let memberCount = 0;

function addMember() {
    memberCount++;
    const list = document.getElementById('memberList');
    const div = document.createElement('div');
    div.className = 'item-row';
    div.id = 'member-' + memberCount;

    div.innerHTML = `
        <div class="item-row-left" style="flex:1;">
            <div class="item-avatar" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;font-size:12px;">
                <i class="fas fa-user"></i>
            </div>
            <input
                type="text"
                name="members[]"
                placeholder="Member name"
                required
                style="flex:1;border:none;background:transparent;padding:0;font-size:14px;">
        </div>

        <button
            type="button"
            class="btn btn-danger btn-sm"
            onclick="removeMember(${memberCount})"
            style="width:auto;">
            <i class="fas fa-trash"></i>
        </button>
    `;

    list.appendChild(div);
    updateCount();
}

function removeMember(id) {
    const el = document.getElementById('member-' + id);
    if (el) {
        el.remove();
        updateCount();
    }
}

function updateCount() {
    document.getElementById('people_count').value =
        document.querySelectorAll('input[name="members[]"]').length;
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelectorAll('input[name="members[]"]').length === 0) {
        addMember();
    }
});
</script>

<?php require_once 'includes/footer.php'; ?>

