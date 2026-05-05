<?php
require_once 'config.php';

$room = isset($_GET['room']) ? trim($_GET['room']) : '';
if (empty($room)) {
    header('Location: mainbookingpage.php');
    exit;
}

// ── ROOM INVENTORY ────────────────────────────────────────────
$INVENTORY = [
    'Family Room'                 => ['famroom1','famroom2','famroom3','famroom4'],
    'Kubo House'                  => ['kubohouse1'],
    'Standard Room with Bunk Bed' => ['bunkroom1','bunkroom2','bunkroom3'],
    'Standard Room with 1 Bed'    => ['singleroom1'],
    'Triangle House'              => ['trianglehouse1'],
    'Poolside Kubo'               => ['poolsidekubo1','poolsidekubo2','poolsidekubo3','poolsidekubo4'],
    'Beach Side Kubo'             => ['beachsidekubo1','beachsidekubo2'],
];

$inventory_ids = $INVENTORY[$room] ?? [];
$total_rooms   = count($inventory_ids);

// ── FETCH ALL NON-REJECTED BOOKINGS FOR THIS ROOM TYPE ───────
$enc      = urlencode($room);
$result   = supabase_request(
    'bookings?select=room_id,check_in_date,check_out_date,status'
    . '&room_type=eq.' . $enc
    . '&status=neq.rejected',
    'GET', null, true   // service key for reliable reads
);
$bookings = ($result['status'] === 200 && is_array($result['data'])) ? $result['data'] : [];

// ── COMPUTE FULLY-BOOKED DATES (next 18 months) ──────────────
// A date is "fully booked" when every room_id in the inventory
// has at least one booking that covers that night.
$fully_booked_dates = [];

$today = new DateTime('today');
$limit = (clone $today)->modify('+18 months');
$cur   = clone $today;

while ($cur < $limit) {
    $ds      = $cur->format('Y-m-d');
    $next_ds = (clone $cur)->modify('+1 day')->format('Y-m-d');

    // Collect all room_ids occupied on this single night
    $occupied_ids = [];
    foreach ($bookings as $b) {
        $rid = $b['room_id'] ?? '';
        if (empty($rid)) continue;
        // booking covers this night if: check_in <= ds AND check_out > ds
        if ($b['check_in_date'] <= $ds && $b['check_out_date'] > $ds) {
            $occupied_ids[] = $rid;
        }
    }

    // All inventory units occupied → date fully booked
    $free = array_diff($inventory_ids, array_unique($occupied_ids));
    if (empty($free)) {
        $fully_booked_dates[] = $ds;
    }

    $cur->modify('+1 day');
}

$fully_booked_json = json_encode($fully_booked_dates);
$total_rooms_json  = json_encode($total_rooms);
$room_json         = json_encode($room);

$fetch_error = ($result['status'] !== 200)
    ? 'Could not load availability (HTTP ' . $result['status'] . '). Dates shown may not be accurate.'
    : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paraiso Resort — Choose Your Dates</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="calendarpage.css">
</head>
<body>

<div class="topbar">
    <span class="topbar-brand">✦ Paraiso Resort</span>
    <a class="topbar-back" href="mainbookingpage.php">← Change Room</a>
</div>

<div class="steps">
    <div class="step done"><div class="step-dot">✓</div><span>Room</span></div>
    <div class="step-line"></div>
    <div class="step active"><div class="step-dot">2</div><span>Dates</span></div>
    <div class="step-line"></div>
    <div class="step"><div class="step-dot">3</div><span>Your Info</span></div>
    <div class="step-line"></div>
    <div class="step"><div class="step-dot">4</div><span>Confirm</span></div>
</div>

<div class="page-body">

    <div class="page-title">
        <div><span class="room-pill">🏝️ <?= htmlspecialchars($room) ?></span></div>
        <h2>Choose Your Check-in Date</h2>
        <p>Select your arrival date, then set how many nights you'll stay.</p>
    </div>

    <?php if ($fetch_error): ?>
    <div class="error-banner">⚠️ <?= htmlspecialchars($fetch_error) ?></div>
    <?php endif; ?>

    <div class="avail-banner">
        <div class="avail-dot"></div>
        <span>
            <?php
            $booked_count = count($fully_booked_dates);
            echo $total_rooms . ' ' . ($total_rooms === 1 ? 'room' : 'rooms') . ' available';
            if ($booked_count > 0) echo ' &nbsp;·&nbsp; ' . $booked_count . ' date' . ($booked_count !== 1 ? 's' : '') . ' fully booked (shown in red)';
            ?>
        </span>
    </div>

    <div class="legend">
        <div class="legend-item"><div class="legend-swatch ls-avail"></div> Available</div>
        <div class="legend-item"><div class="legend-swatch ls-sel"></div> Selected</div>
        <div class="legend-item"><div class="legend-swatch ls-full"></div> Fully Booked</div>
        <div class="legend-item"><div class="legend-swatch ls-today"></div> Today</div>
    </div>

    <div class="calendar-card">
        <div class="cal-header">
            <button class="cal-nav" id="prevBtn" onclick="changeMonth(-1)">&#8249;</button>
            <div class="cal-month-title" id="monthTitle"></div>
            <button class="cal-nav" onclick="changeMonth(1)">&#8250;</button>
        </div>
        <div class="cal-grid" id="calGrid">
            <div class="cal-dow">Sun</div><div class="cal-dow">Mon</div>
            <div class="cal-dow">Tue</div><div class="cal-dow">Wed</div>
            <div class="cal-dow">Thu</div><div class="cal-dow">Fri</div>
            <div class="cal-dow">Sat</div>
        </div>
    </div>

    <div class="duration-card">
        <div class="duration-label">How many nights?</div>
        <div class="duration-controls">
            <button class="dur-btn" onclick="changeDays(-1)">−</button>
            <div class="dur-display" id="daysDisplay">1</div>
            <div class="dur-unit">night(s)</div>
            <button class="dur-btn" onclick="changeDays(1)">+</button>
        </div>

        <div class="conflict-msg" id="conflictMsg"></div>

        <div class="booking-summary" id="summaryBox">
            <div class="summary-row"><span class="lbl">Room</span><span class="val" id="sumRoom"></span></div>
            <div class="summary-row"><span class="lbl">Check-in</span><span class="val" id="sumCheckin"></span></div>
            <div class="summary-row"><span class="lbl">Check-out</span><span class="val" id="sumCheckout"></span></div>
            <div class="summary-row"><span class="lbl">Duration</span><span class="val" id="sumDays"></span></div>
        </div>
    </div>

    <div class="cta-bar">
        <button class="btn-primary" id="continueBtn" onclick="proceed()" disabled>
            Continue to Your Details &rarr;
        </button>
        <p class="hint" id="hint">Please select a check-in date</p>
    </div>
</div>

<script>
// ── Data injected by PHP ─────────────────────────────────────
const ROOM            = <?= $room_json ?>;
const TOTAL_ROOMS     = <?= $total_rooms_json ?>;
const FULLY_BOOKED    = new Set(<?= $fully_booked_json ?>);   // Set of 'YYYY-MM-DD'

// ── State ────────────────────────────────────────────────────
const today = new Date();
today.setHours(0, 0, 0, 0);

let viewYear        = today.getFullYear();
let viewMonth       = today.getMonth();
let selectedCheckin = null;   // Date object
let numDays         = 1;
let rangeConflict   = false;

const MONTHS = ['January','February','March','April','May','June','July',
                'August','September','October','November','December'];

// ── Helpers ──────────────────────────────────────────────────
function toYMD(d) {
    return d.getFullYear() + '-'
        + String(d.getMonth() + 1).padStart(2, '0') + '-'
        + String(d.getDate()).padStart(2, '0');
}

function fmtLong(d) {
    return d.toLocaleDateString('en-US', { weekday:'short', month:'short', day:'numeric', year:'numeric' });
}
function fmtShort(d) {
    return d.toLocaleDateString('en-US', { month:'short', day:'numeric' });
}

function addDays(d, n) {
    const r = new Date(d);
    r.setDate(r.getDate() + n);
    return r;
}

// ── Calendar rendering ───────────────────────────────────────
function renderCalendar() {
    const grid = document.getElementById('calGrid');
    // Remove previous day cells (keep the 7 DOW headers)
    Array.from(grid.children).forEach(c => { if (c.classList.contains('cal-day')) c.remove(); });

    document.getElementById('monthTitle').textContent = MONTHS[viewMonth] + ' ' + viewYear;

    const firstDOW    = new Date(viewYear, viewMonth, 1).getDay();   // 0=Sun
    const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();

    const checkinDate  = selectedCheckin;
    const checkoutDate = checkinDate ? addDays(checkinDate, numDays) : null;

    // Check if any night in the selected range is fully booked
    rangeConflict = false;
    if (checkinDate && checkoutDate) {
        let cur = new Date(checkinDate);
        while (cur < checkoutDate) {
            if (FULLY_BOOKED.has(toYMD(cur))) { rangeConflict = true; break; }
            cur = addDays(cur, 1);
        }
    }

    // Leading empty cells
    for (let i = 0; i < firstDOW; i++) {
        const el = document.createElement('div');
        el.className = 'cal-day';   // blank spacer
        grid.appendChild(el);
    }

    for (let d = 1; d <= daysInMonth; d++) {
        const date = new Date(viewYear, viewMonth, d);
        date.setHours(0, 0, 0, 0);
        const ds = toYMD(date);

        const el = document.createElement('div');
        el.className = 'cal-day';

        const isPast        = date < today;
        const isToday       = ds === toYMD(today);
        const isFullyBooked = FULLY_BOOKED.has(ds);
        const isStart       = checkinDate  && ds === toYMD(checkinDate);
        const isEnd         = checkoutDate && ds === toYMD(checkoutDate);
        const isInRange     = checkinDate && checkoutDate && date > checkinDate && date < checkoutDate;

        if (isToday) el.classList.add('is-today');

        if (isStart) {
            el.classList.add('selected-start');
            el.onclick = () => selectDate(date);   // allow re-clicking start
        } else if (isEnd) {
            el.classList.add('selected-end');
        } else if (isInRange) {
            el.classList.add(isFullyBooked ? 'range-conflict' : 'in-range');
        } else if (isPast) {
            el.classList.add('past');
        } else if (isFullyBooked) {
            // NOT clickable, NOT selectable
            el.classList.add('fully-booked');
            el.title = 'No rooms available on this date';
        } else {
            // Normal available day
            el.classList.add('available');
            el.onclick = () => selectDate(date);
        }

        el.textContent = d;
        grid.appendChild(el);
    }

    document.getElementById('prevBtn').disabled =
        (viewYear === today.getFullYear() && viewMonth === today.getMonth());

    updateSummary();
    updateCTA();
}

function selectDate(date) {
    // Prevent selecting a fully-booked date as check-in
    if (FULLY_BOOKED.has(toYMD(date))) return;
    selectedCheckin = date;
    renderCalendar();
}

function changeMonth(dir) {
    viewMonth += dir;
    if (viewMonth > 11) { viewMonth = 0; viewYear++; }
    if (viewMonth <  0) { viewMonth = 11; viewYear--; }
    renderCalendar();
}

function changeDays(dir) {
    numDays = Math.max(1, Math.min(30, numDays + dir));
    document.getElementById('daysDisplay').textContent = numDays;
    renderCalendar();
}

function updateSummary() {
    if (!selectedCheckin) {
        document.getElementById('summaryBox').classList.remove('show');
        return;
    }
    const checkout = addDays(selectedCheckin, numDays);
    document.getElementById('sumRoom').textContent     = ROOM;
    document.getElementById('sumCheckin').textContent  = fmtLong(selectedCheckin);
    document.getElementById('sumCheckout').textContent = fmtLong(checkout);
    document.getElementById('sumDays').textContent     = numDays + ' night' + (numDays > 1 ? 's' : '');
    document.getElementById('summaryBox').classList.add('show');
}

function updateCTA() {
    const btn     = document.getElementById('continueBtn');
    const hint    = document.getElementById('hint');
    const conflict= document.getElementById('conflictMsg');

    if (!selectedCheckin) {
        btn.disabled = true;
        hint.textContent  = 'Please select a check-in date';
        hint.style.color  = '#999';
        conflict.classList.remove('show');
        return;
    }

    if (rangeConflict) {
        btn.disabled = true;
        conflict.textContent = '⚠️ One or more nights in your selected range are fully booked. Please pick different dates or shorten your stay.';
        conflict.classList.add('show');
        hint.textContent = '';
    } else {
        btn.disabled = false;
        conflict.classList.remove('show');
        const checkout = addDays(selectedCheckin, numDays);
        hint.textContent = `✓ ${numDays} night${numDays > 1 ? 's' : ''} · ${fmtShort(selectedCheckin)} → ${fmtShort(checkout)}`;
        hint.style.color = '#2d7a8a';
    }
}

function proceed() {
    if (!selectedCheckin || rangeConflict) return;
    const params = new URLSearchParams({
        room:    ROOM,
        checkin: toYMD(selectedCheckin),
        days:    numDays
    });
    window.location.href = 'inputinfopage.php?' + params.toString();
}

// ── Boot ─────────────────────────────────────────────────────
renderCalendar();
</script>
</body>
</html>