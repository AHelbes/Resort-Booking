<?php
require_once 'config.php';

// ── ROOM INVENTORY (must match availability.php) ─────────────
function get_room_inventory(): array {
    return [
        'Family Room'                 => ['famroom1','famroom2','famroom3','famroom4'],
        'Kubo House'                  => ['kubohouse1'],
        'Standard Room with Bunk Bed' => ['bunkroom1','bunkroom2','bunkroom3'],
        'Standard Room with 1 Bed'    => ['singleroom1'],
        'Triangle House'              => ['trianglehouse1'],
        'Poolside Kubo'               => ['poolsidekubo1','poolsidekubo2','poolsidekubo3','poolsidekubo4'],
        'Beach Side Kubo'             => ['beachsidekubo1','beachsidekubo2'],
    ];
}

/**
 * Find the first room_id of the given type that has NO overlapping
 * non-rejected booking for the period [checkin, checkout).
 * Returns null if all rooms are taken.
 */
function assign_room_id(string $room_type, string $checkin, string $checkout): ?string {
    $inventory = get_room_inventory();
    if (!isset($inventory[$room_type])) return null;
    $ids = $inventory[$room_type];

    // Fetch existing non-rejected bookings for this room type
    $enc    = urlencode($room_type);
    $result = supabase_request(
        'bookings?select=room_id,check_in_date,check_out_date&room_type=eq.' . $enc . '&status=neq.rejected',
        'GET', null, true   // service key — we need accurate data at booking time
    );
    $bookings = ($result['status'] === 200 && is_array($result['data'])) ? $result['data'] : [];

    $ci = new DateTime($checkin);
    $co = new DateTime($checkout);

    foreach ($ids as $rid) {
        $occupied = false;
        foreach ($bookings as $b) {
            if (($b['room_id'] ?? '') !== $rid) continue;
            $bci = new DateTime($b['check_in_date']);
            $bco = new DateTime($b['check_out_date']);
            // Overlap check: bci < co AND bco > ci
            if ($bci < $co && $bco > $ci) { $occupied = true; break; }
        }
        if (!$occupied) return $rid;
    }
    return null; // all rooms taken
}

// ─────────────────────────────────────────────────────────────
$room    = isset($_GET['room'])    ? htmlspecialchars($_GET['room'])    : '';
$checkin = isset($_GET['checkin']) ? htmlspecialchars($_GET['checkin']) : '';
$days    = isset($_GET['days'])    ? intval($_GET['days'])              : 1;

if (empty($room) || empty($checkin)) {
    header('Location: mainbookingpage.php');
    exit;
}

$error   = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name         = trim($_POST['name']    ?? '');
    $email        = trim($_POST['email']   ?? '');
    $phone        = trim($_POST['phone']   ?? '');
    $room_post    = trim($_POST['room']    ?? $room);
    $checkin_post = trim($_POST['checkin'] ?? $checkin);
    $days_post    = intval($_POST['days']  ?? $days);

    if (empty($name) || empty($email) || empty($phone)) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        // Compute checkout date
        $checkin_dt   = new DateTime($checkin_post);
        $checkout_dt  = (clone $checkin_dt)->modify("+{$days_post} days");
        $checkout_str = $checkout_dt->format('Y-m-d');

        // Assign a specific room ID (first available unit)
        $assigned_room_id = assign_room_id($room_post, $checkin_post, $checkout_str);

        if ($assigned_room_id === null) {
            $error = 'Sorry, all rooms of this type are fully booked for your selected dates. Please go back and choose different dates.';
        } else {
            $payload = [
                'name'           => $name,
                'email'          => $email,
                'phone'          => $phone,
                'category'       => 'booking',
                'room_type'      => $room_post,
                'room_id'        => $assigned_room_id,
                'check_in_date'  => $checkin_post,
                'check_out_date' => $checkout_str,
                'number_of_days' => $days_post,
                'status'         => 'pending'
            ];

            $result = supabase_request('bookings', 'POST', $payload, true);

            if ($result['status'] === 201 || $result['status'] === 200) {
                $success = true;
                $_SESSION['booking_ref']     = $result['data'][0]['id'] ?? 'N/A';
                $_SESSION['booking_name']    = $name;
                $_SESSION['booking_room_id'] = $assigned_room_id;
            } else {
                $detail = '';
                if (!empty($result['data']['message'])) $detail = ' — ' . $result['data']['message'];
                elseif (!empty($result['data']['error'])) $detail = ' — ' . $result['data']['error'];
                $error = 'Unable to save your booking. Please try again. (HTTP ' . ($result['status'] ?? 'unknown') . $detail . ')';
            }
        }
    }
}

// Format check-in date nicely
$checkin_display = '';
if (!empty($checkin)) {
    $dt = DateTime::createFromFormat('Y-m-d', $checkin);
    $checkin_display = $dt ? $dt->format('l, F j, Y') : $checkin;
}
$checkout_display = '';
if (!empty($checkin)) {
    $dt2 = DateTime::createFromFormat('Y-m-d', $checkin);
    if ($dt2) {
        $dt2->modify('+' . $days . ' days');
        $checkout_display = $dt2->format('l, F j, Y');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paraiso Resort — Your Details</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="inputinfopage.css">
</head>
<body>

<div class="topbar">
    <span class="topbar-brand">✦ Paraiso Resort</span>
    <?php if (!$success): ?>
    <a class="topbar-back" href="calendarpage.php?room=<?= urlencode($room) ?>">← Change Dates</a>
    <?php endif; ?>
</div>

<div class="steps">
    <div class="step done"><div class="step-dot">✓</div><span>Room</span></div>
    <div class="step-line"></div>
    <div class="step done"><div class="step-dot">✓</div><span>Dates</span></div>
    <div class="step-line"></div>
    <div class="step <?= $success ? 'done' : 'active' ?>"><div class="step-dot"><?= $success ? '✓' : '3' ?></div><span>Your Info</span></div>
    <div class="step-line"></div>
    <div class="step <?= $success ? 'active' : '' ?>"><div class="step-dot">4</div><span>Confirm</span></div>
</div>

<div class="page-body">

    <?php if ($success): ?>
    <!-- ── SUCCESS ── -->
    <div class="success-screen">
        <div class="success-icon">🏝️</div>
        <h2>Booking Received!</h2>
        <p>Thank you, <strong><?= htmlspecialchars($_SESSION['booking_name'] ?? '') ?></strong>! Your reservation is under review. We'll reach out shortly to confirm your stay.</p>
        <div class="ref-label">Booking Reference</div>
        <div class="ref-badge">#<?= htmlspecialchars($_SESSION['booking_ref'] ?? 'N/A') ?></div>
        <?php if (!empty($_SESSION['booking_room_id'])): ?>
        <br>
        <div class="ref-label" style="margin-top:16px;">Assigned Room ID</div>
        <div class="ref-badge" style="background:#e8f4e8;border-color:#3d7a4a;color:#3d7a4a;">
            🛏️ <?= htmlspecialchars(strtoupper($_SESSION['booking_room_id'])) ?>
        </div>
        <?php endif; ?>
        <br>
        <div class="status-badge">⏳ Status: Pending Approval</div>
        <br>
        <a class="btn-secondary" href="mainbookingpage.php">Book Another Room</a>
    </div>

    <?php else: ?>
    <!-- ── FORM ── -->
    <div class="page-title">
        <h2>Your Details</h2>
        <p>Almost there! Tell us a little about yourself so we can prepare for your arrival.</p>
    </div>

    <!-- Booking strip -->
    <div class="booking-strip">
        <div class="strip-item">
            <div class="strip-label">Room</div>
            <div class="strip-value"><?= htmlspecialchars($room) ?></div>
        </div>
        <div class="strip-item">
            <div class="strip-label">Check-in</div>
            <div class="strip-value"><?= htmlspecialchars($checkin_display) ?></div>
        </div>
        <div class="strip-item">
            <div class="strip-label">Check-out</div>
            <div class="strip-value"><?= htmlspecialchars($checkout_display) ?></div>
        </div>
        <div class="strip-item">
            <div class="strip-label">Duration</div>
            <div class="strip-value"><?= $days ?> Night<?= $days > 1 ? 's' : '' ?></div>
        </div>
    </div>

    <?php if ($error): ?>
    <div class="error-msg">⚠️ <?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="form-card">
        <form method="POST" action="" onsubmit="return validateForm()">
            <!-- Hidden booking fields -->
            <div class="hidden-fields">
                <input type="hidden" name="room"    value="<?= htmlspecialchars($room) ?>">
                <input type="hidden" name="checkin" value="<?= htmlspecialchars($checkin) ?>">
                <input type="hidden" name="days"    value="<?= $days ?>">
            </div>

            <div class="form-group">
                <label for="name">Full Name</label>
                <div class="input-icon-wrap">
                    <input type="text" id="name" name="name" placeholder="e.g. Maria Santos" required
                           value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
                    <span class="input-icon">👤</span>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <div class="input-icon-wrap">
                        <input type="email" id="email" name="email" placeholder="you@example.com" required
                               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        <span class="input-icon">✉️</span>
                    </div>
                </div>
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <div class="input-icon-wrap">
                        <input type="tel" id="phone" name="phone" placeholder="+63 912 345 6789" required
                               value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                        <span class="input-icon">📱</span>
                    </div>
                </div>
            </div>

            <hr class="divider">

            <div class="cta-bar">
                <button type="submit" class="btn-primary" id="submitBtn">
                    Submit Booking Request ✓
                </button>
            </div>
            <p class="privacy-note">🔒 Your information is secure and will only be used for your reservation.</p>
        </form>
    </div>
    <?php endif; ?>
</div>

<script>
function validateForm() {
    const btn = document.getElementById('submitBtn');
    if (btn) {
        btn.textContent = 'Submitting…';
        btn.disabled = true;
    }
    return true;
}
</script>

</body>
</html>