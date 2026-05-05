<?php
require_once 'config.php';

// Simple admin auth (change these credentials!)
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'paraiso2024');

$auth_error = '';
$logged_in  = isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $u = $_POST['username'] ?? '';
    $p = $_POST['password'] ?? '';
    if ($u === ADMIN_USER && $p === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        $logged_in = true;
    } else {
        $auth_error = 'Invalid credentials. Please try again.';
    }
}

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: adminpage.php');
    exit;
}

// Update booking status
$status_msg = '';
if ($logged_in && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $booking_id    = intval($_POST['booking_id']);
    $action        = $_POST['action'];
    $new_status    = ($action === 'approve') ? 'approved' : (($action === 'reject') ? 'rejected' : 'pending');

    $result = supabase_request(
        'bookings?id=eq.' . $booking_id,
        'PATCH',
        ['status' => $new_status],
        true
    );

    if ($result['status'] === 200) {
        $status_msg = ucfirst($new_status) . ' — booking #' . $booking_id . ' updated.';
    } else {
        $status_msg = 'Error updating booking. Code: ' . $result['status'];
    }
}

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch bookings
$bookings = [];
$stats    = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];

if ($logged_in) {
    $endpoint = 'bookings?order=created_at.desc';
    if ($filter !== 'all') {
        $endpoint .= '&status=eq.' . urlencode($filter);
    }
    if (!empty($search)) {
        $endpoint .= '&or=(name.ilike.*' . urlencode($search) . '*,email.ilike.*' . urlencode($search) . '*,room_type.ilike.*' . urlencode($search) . '*)';
    }

    $result = supabase_request($endpoint, 'GET', null, true);
    if ($result['status'] === 200 && is_array($result['data'])) {
        $bookings = $result['data'];
    }

    // Stats (all bookings)
    $all_result = supabase_request('bookings?select=status', 'GET', null, true);
    if ($all_result['status'] === 200 && is_array($all_result['data'])) {
        $stats['total'] = count($all_result['data']);
        foreach ($all_result['data'] as $b) {
            $s = $b['status'] ?? 'pending';
            if (isset($stats[$s])) $stats[$s]++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paraiso Resort — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="adminpage.css">
</head>
<body>

<?php if (!$logged_in): ?>
<!-- ── LOGIN ── -->
<div class="login-wrap">
    <div class="login-box">
        <div class="login-logo">
            <h1>✦ Paraiso Resort</h1>
            <p>Admin Dashboard</p>
        </div>
        <form method="POST">
            <label class="login-label" for="username">Username</label>
            <input class="login-input" type="text" id="username" name="username" placeholder="admin" required>
            <label class="login-label" for="password">Password</label>
            <input class="login-input" type="password" id="password" name="password" placeholder="••••••••" required>
            <button type="submit" name="login" class="login-btn">Sign In →</button>
            <?php if ($auth_error): ?>
            <div class="login-error">⚠️ <?= htmlspecialchars($auth_error) ?></div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php else: ?>
<!-- ── ADMIN LAYOUT ── -->
<div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-logo">
            <h2>✦ Paraiso</h2>
            <span>Admin Panel</span>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section">
                <div class="nav-label">Reservations</div>
                <a class="nav-item active" href="?filter=all">
                    📋 All Bookings
                    <span class="nav-count"><?= $stats['total'] ?></span>
                </a>
                <a class="nav-item" href="?filter=pending">
                    ⏳ Pending
                    <span class="nav-count"><?= $stats['pending'] ?></span>
                </a>
                <a class="nav-item" href="?filter=approved">
                    ✅ Approved
                    <span class="nav-count"><?= $stats['approved'] ?></span>
                </a>
                <a class="nav-item" href="?filter=rejected">
                    ❌ Rejected
                    <span class="nav-count"><?= $stats['rejected'] ?></span>
                </a>
            </div>
        </nav>
        <div class="sidebar-footer">
            <a class="logout-btn" href="?logout=1">⎋ Sign Out</a>
        </div>
    </aside>

    <!-- Main -->
    <main class="main">
        <div class="main-header">
            <div>
                <h1>Booking Management</h1>
                <p>Review and manage guest reservations</p>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-label">Total Bookings</div>
                <div class="stat-value"><?= $stats['total'] ?></div>
            </div>
            <div class="stat-card s-pending">
                <div class="stat-label">Pending</div>
                <div class="stat-value"><?= $stats['pending'] ?></div>
            </div>
            <div class="stat-card s-approved">
                <div class="stat-label">Approved</div>
                <div class="stat-value"><?= $stats['approved'] ?></div>
            </div>
            <div class="stat-card s-rejected">
                <div class="stat-label">Rejected</div>
                <div class="stat-value"><?= $stats['rejected'] ?></div>
            </div>
        </div>

        <?php if ($status_msg): ?>
        <div class="status-msg">✓ <?= htmlspecialchars($status_msg) ?></div>
        <?php endif; ?>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="filter-tabs">
                <a class="filter-tab <?= $filter === 'all'      ? 'active' : '' ?>" href="?filter=all">All</a>
                <a class="filter-tab <?= $filter === 'pending'  ? 'active' : '' ?>" href="?filter=pending">Pending</a>
                <a class="filter-tab <?= $filter === 'approved' ? 'active' : '' ?>" href="?filter=approved">Approved</a>
                <a class="filter-tab <?= $filter === 'rejected' ? 'active' : '' ?>" href="?filter=rejected">Rejected</a>
            </div>
            <form method="GET" class="search-wrap" style="margin:0;">
                <input type="hidden" name="filter" value="<?= htmlspecialchars($filter) ?>">
                <span class="search-icon">🔍</span>
                <input class="search-input" type="text" name="search" placeholder="Search name, email, room…"
                       value="<?= htmlspecialchars($search) ?>" onchange="this.form.submit()">
            </form>
        </div>

        <!-- Table -->
        <div class="table-wrap">
            <?php if (empty($bookings)): ?>
            <div class="empty-state">
                <div class="empty-icon">🏝️</div>
                <p>No bookings found<?= !empty($search) ? ' for "' . htmlspecialchars($search) . '"' : '' ?>.</p>
            </div>
            <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Ref #</th>
                        <th>Guest</th>
                        <th>Contact</th>
                        <th>Room Type</th>
                        <th>Room ID</th>
                        <th>Check-in</th>
                        <th>Nights</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b):
                        $status = $b['status'] ?? 'pending';
                        $bid    = $b['id'] ?? 0;

                        // Format date
                        $ci = '';
                        if (!empty($b['check_in_date'])) {
                            $dt = DateTime::createFromFormat('Y-m-d', substr($b['check_in_date'], 0, 10));
                            $ci = $dt ? $dt->format('M j, Y') : $b['check_in_date'];
                        }
                    ?>
                    <tr>
                        <td><span class="ref-id">#<?= $bid ?></span></td>
                        <td class="td-name"><?= htmlspecialchars($b['name'] ?? '—') ?></td>
                        <td>
                            <div style="font-size:0.82rem;"><?= htmlspecialchars($b['email'] ?? '—') ?></div>
                            <div style="font-size:0.78rem;color:rgba(255,255,255,0.4);"><?= htmlspecialchars($b['phone'] ?? '') ?></div>
                        </td>
                        <td><span class="td-room"><?= htmlspecialchars($b['room_type'] ?? '—') ?></span></td>
                        <td>
                            <?php if (!empty($b['room_id'])): ?>
                            <span style="font-family:monospace;font-size:0.8rem;background:rgba(16,185,129,0.1);color:#6ee7b7;padding:3px 9px;border-radius:6px;border:1px solid rgba(16,185,129,0.25);">
                                <?= htmlspecialchars(strtoupper($b['room_id'])) ?>
                            </span>
                            <?php else: ?>
                            <span style="color:rgba(255,255,255,0.2);font-size:0.78rem;">unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td class="date-cell"><?= htmlspecialchars($ci) ?></td>
                        <td style="text-align:center;"><?= intval($b['number_of_days'] ?? 0) ?></td>
                        <td>
                            <span class="badge <?= htmlspecialchars($status) ?>">
                                <?= $status === 'pending' ? '⏳' : ($status === 'approved' ? '✅' : '❌') ?>
                                <?= ucfirst(htmlspecialchars($status)) ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-btns">
                                <?php if ($status !== 'approved'): ?>
                                <form method="POST">
                                    <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="btn-approve" onclick="return confirm('Approve this booking?')">Approve</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($status !== 'rejected'): ?>
                                <form method="POST">
                                    <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="btn-reject" onclick="return confirm('Reject this booking?')">Reject</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($status !== 'pending'): ?>
                                <form method="POST">
                                    <input type="hidden" name="booking_id" value="<?= $bid ?>">
                                    <input type="hidden" name="action" value="pending">
                                    <button type="submit" class="btn-pending">Reset</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>

        <p style="margin-top:14px;font-size:0.75rem;color:rgba(255,255,255,0.2);text-align:center;">
            Showing <?= count($bookings) ?> booking(s) · Paraiso Resort Admin Panel
        </p>
    </main>
</div>
<?php endif; ?>

</body>
</html>