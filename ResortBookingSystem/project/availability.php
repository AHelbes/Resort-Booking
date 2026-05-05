<?php
/**
 * availability.php
 * Returns JSON with:
 *   - fully_booked_dates: array of YYYY-MM-DD strings where ALL rooms of this type are taken
 *   - available_room_ids: array of free room IDs for a specific checkin+days (optional)
 *
 * GET params:
 *   room_type  (required) - e.g. "Family Room"
 *   checkin    (optional) - YYYY-MM-DD, for specific availability check
 *   days       (optional) - integer, for specific range check
 */

require_once 'config.php';
header('Content-Type: application/json');

// ── ROOM INVENTORY ───────────────────────────────────────────
// Maps the room_type string to its list of room IDs
function get_room_inventory(): array {
    return [
        'Family Room'                       => ['famroom1','famroom2','famroom3','famroom4'],
        'Kubo House'                        => ['kubohouse1'],
        'Standard Room with Bunk Bed'       => ['bunkroom1','bunkroom2','bunkroom3'],
        'Standard Room with 1 Bed'          => ['singleroom1'],
        'Triangle House'                    => ['trianglehouse1'],
        'Poolside Kubo'                     => ['poolsidekubo1','poolsidekubo2','poolsidekubo3','poolsidekubo4'],
        'Beach Side Kubo'                   => ['beachsidekubo1','beachsidekubo2'],
    ];
}

// ── HELPERS ──────────────────────────────────────────────────

/**
 * Returns all active (non-rejected) bookings for a room type as [{room_id, check_in_date, check_out_date}]
 */
function fetch_bookings_for_type(string $room_type): array {
    $encoded = urlencode($room_type);
    // Fetch all non-rejected bookings for this room type
    $result = supabase_request(
        'bookings?select=room_id,check_in_date,check_out_date&room_type=eq.' . $encoded . '&status=neq.rejected',
        'GET', null, false   // anon key is fine — SELECT policy allows it
    );
    if ($result['status'] !== 200 || !is_array($result['data'])) {
        return [];
    }
    return $result['data'];
}

/**
 * Given a list of existing bookings and the full inventory,
 * find the first room_id that is free for [checkin, checkout).
 * Returns null if all rooms are taken.
 */
function find_available_room_id(array $inventory_ids, array $bookings, string $checkin, string $checkout): ?string {
    $ci = new DateTime($checkin);
    $co = new DateTime($checkout);

    foreach ($inventory_ids as $rid) {
        $occupied = false;
        foreach ($bookings as $b) {
            if ($b['room_id'] !== $rid) continue;
            $bci = new DateTime($b['check_in_date']);
            $bco = new DateTime($b['check_out_date']);
            // Overlap: bci < co AND bco > ci
            if ($bci < $co && $bco > $ci) {
                $occupied = true;
                break;
            }
        }
        if (!$occupied) return $rid;
    }
    return null;
}

/**
 * For a given room type, calculate which calendar dates have ALL rooms booked.
 * Returns array of 'YYYY-MM-DD' strings for the next 365 days.
 */
function get_fully_booked_dates(string $room_type, array $inventory_ids, array $bookings): array {
    $fully_booked = [];
    $today = new DateTime('today');
    $limit = (new DateTime('today'))->modify('+365 days');

    $cur = clone $today;
    while ($cur <= $limit) {
        $checkin_str  = $cur->format('Y-m-d');
        $checkout_str = (clone $cur)->modify('+1 day')->format('Y-m-d');

        // Count how many room IDs are booked on this date
        $booked_ids = [];
        foreach ($bookings as $b) {
            if (!$b['room_id']) continue;
            $bci = new DateTime($b['check_in_date']);
            $bco = new DateTime($b['check_out_date']);
            $ci  = new DateTime($checkin_str);
            $co  = new DateTime($checkout_str);
            if ($bci < $co && $bco > $ci) {
                $booked_ids[] = $b['room_id'];
            }
        }

        $booked_count = count(array_unique($booked_ids));
        if ($booked_count >= count($inventory_ids)) {
            $fully_booked[] = $checkin_str;
        }

        $cur->modify('+1 day');
    }

    return $fully_booked;
}

// ── MAIN ─────────────────────────────────────────────────────

$room_type = trim($_GET['room_type'] ?? '');
$checkin   = trim($_GET['checkin']   ?? '');
$days      = intval($_GET['days']    ?? 1);

if (empty($room_type)) {
    echo json_encode(['error' => 'room_type required']);
    exit;
}

$inventory = get_room_inventory();
if (!isset($inventory[$room_type])) {
    echo json_encode(['error' => 'Unknown room type', 'fully_booked_dates' => [], 'available_room_id' => null]);
    exit;
}

$inventory_ids = $inventory[$room_type];
$bookings      = fetch_bookings_for_type($room_type);

$response = [
    'room_type'          => $room_type,
    'total_rooms'        => count($inventory_ids),
    'fully_booked_dates' => get_fully_booked_dates($room_type, $inventory_ids, $bookings),
    'available_room_id'  => null,
];

// If a specific date range is provided, also return which room ID is free
if (!empty($checkin) && $days > 0) {
    $checkin_dt  = new DateTime($checkin);
    $checkout_str = (clone $checkin_dt)->modify("+{$days} days")->format('Y-m-d');

    $avail = find_available_room_id($inventory_ids, $bookings, $checkin, $checkout_str);
    $response['available_room_id'] = $avail;
    $response['checkout']          = $checkout_str;
}

echo json_encode($response);