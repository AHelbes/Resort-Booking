<!-- mainbookingpage.php -->
<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paraiso Resort — Book Your Stay</title>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" type="text/css" href="mainbookingpage.css">
</head>
<body>

<div class="hero">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <p class="hero-eyebrow">✦ Welcome to Paraiso Resort ✦</p>
    <h1 class="hero-title">Your <em>perfect</em> escape<br>awaits</h1>
    <p class="hero-sub">Secluded shores · Lush gardens · Unforgettable memories</p>
    <svg class="wave-svg" viewBox="0 0 1440 60" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
        <path d="M0,30 C240,60 480,0 720,30 C960,60 1200,0 1440,30 L1440,60 L0,60 Z" fill="#f5ede0"/>
    </svg>
</div>

<!-- Steps -->
<div class="steps">
    <div class="step active">
        <div class="step-dot">1</div>
        <span>Room</span>
    </div>
    <div class="step-line"></div>
    <div class="step">
        <div class="step-dot">2</div>
        <span>Dates</span>
    </div>
    <div class="step-line"></div>
    <div class="step">
        <div class="step-dot">3</div>
        <span>Your Info</span>
    </div>
    <div class="step-line"></div>
    <div class="step">
        <div class="step-dot">4</div>
        <span>Confirm</span>
    </div>
</div>

<div class="section-header">
    <h2>Choose Your Accommodation</h2>
    <p>Each space has been crafted to bring you closer to nature while surrounding you in comfort.</p>
</div>

<div class="rooms-grid" id="roomsGrid">

    <?php
    $rooms = [
        [
            'key'   => 'Family Room',
            'icon'  => '🏡',
            'bg'    => 'bg-family',
            'name'  => 'Family Room',
            'desc'  => 'Spacious suite designed for families, with multiple sleeping areas and a warm, homey atmosphere.',
            'tags'  => ['Up to 6 guests', 'Garden view', 'Family-friendly']
        ],
        [
            'key'   => 'Kubo House',
            'icon'  => '🛖',
            'bg'    => 'bg-kubo',
            'name'  => 'Kubo House',
            'desc'  => 'Traditional Filipino native-style cottage nestled among tropical gardens for an authentic island experience.',
            'tags'  => ['Up to 4 guests', 'Garden setting', 'Native design']
        ],
        [
            'key'   => 'Standard Room with Bunk Bed',
            'icon'  => '🛏️',
            'bg'    => 'bg-bunk',
            'name'  => 'Standard Room — Bunk Bed',
            'desc'  => 'Comfortable standard room with bunk beds, ideal for friends or small groups looking for a great deal.',
            'tags'  => ['Up to 3 guests', 'Air-conditioned', 'Budget-friendly']
        ],
        [
            'key'   => 'Standard Room with 1 Bed',
            'icon'  => '🛌',
            'bg'    => 'bg-one',
            'name'  => 'Standard Room — 1 Bed',
            'desc'  => 'A cozy retreat with a plush queen bed, perfect for couples or solo travelers seeking comfort.',
            'tags'  => ['Up to 2 guests', 'Air-conditioned', 'Queen bed']
        ],
        [
            'key'   => 'Triangle House',
            'icon'  => '⛺',
            'bg'    => 'bg-triangle',
            'name'  => 'Triangle House',
            'desc'  => 'Our iconic A-frame structure offering a truly unique stay with dramatic ceilings and a cozy interior.',
            'tags'  => ['Up to 3 guests', 'Unique design', 'Instagrammable']
        ],
        [
            'key'   => 'Poolside Kubo',
            'icon'  => '🏊',
            'bg'    => 'bg-poolside',
            'name'  => 'Poolside Kubo',
            'desc'  => 'Wake up steps away from the shimmering pool in this native-style cottage with direct pool access.',
            'tags'  => ['Up to 4 guests', 'Pool access', 'Prime location']
        ],
        [
            'key'   => 'Beach Side Kubo',
            'icon'  => '🌊',
            'bg'    => 'bg-beach',
            'name'  => 'Beach Side Kubo',
            'desc'  => 'Drift to sleep to the sound of waves in this beachfront native cottage with breathtaking ocean views.',
            'tags'  => ['Up to 4 guests', 'Beachfront', 'Ocean views']
        ],
    ];

    foreach ($rooms as $room): ?>
    <div class="room-card" onclick="selectRoom(this, '<?= htmlspecialchars($room['key']) ?>')" data-room="<?= htmlspecialchars($room['key']) ?>">
        <div class="room-icon-wrap <?= $room['bg'] ?>">
            <span><?= $room['icon'] ?></span>
            <div class="selected-badge">✓</div>
        </div>
        <div class="room-body">
            <div class="room-name"><?= htmlspecialchars($room['name']) ?></div>
            <p class="room-desc"><?= htmlspecialchars($room['desc']) ?></p>
            <div class="room-tags">
                <?php foreach ($room['tags'] as $tag): ?>
                <span class="tag"><?= htmlspecialchars($tag) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

</div>

<div class="cta-bar">
    <button class="btn-primary" id="continueBtn" onclick="proceed()" disabled>
        Continue to Select Dates &rarr;
    </button>
    <p class="selection-hint" id="hint">Please select a room to continue</p>
</div>

<footer>
    &copy; <?= date('Y') ?> Paraiso Resort. All rights reserved.
</footer>

<script>
    let selectedRoom = null;

    function selectRoom(card, roomKey) {
        document.querySelectorAll('.room-card').forEach(c => c.classList.remove('selected'));
        card.classList.add('selected');
        selectedRoom = roomKey;
        document.getElementById('continueBtn').disabled = false;
        document.getElementById('hint').textContent = `✓ Selected: ${roomKey}`;
        document.getElementById('hint').style.color = '#2d7a8a';
    }

    function proceed() {
        if (!selectedRoom) return;
        // Store in sessionStorage for next page
        sessionStorage.setItem('selectedRoom', selectedRoom);
        window.location.href = 'calendarpage.php?room=' + encodeURIComponent(selectedRoom);
    }
</script>

</body>
</html>