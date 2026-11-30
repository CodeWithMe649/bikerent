<?php
define('BIKE_SVG', '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5.5" cy="17" r="3.5"/><circle cx="18.5" cy="17" r="3.5"/><path d="M5.5 17 9 8h5l4.5 9M9 8 12 17M8 5h3"/></svg>');

function page_open(string $title, string $class = ''): void {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . h($title) . ' · BikeRent</title><meta name="server-now" content="' . time() . '">'
       . '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
       . '<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">'
       . '<link rel="stylesheet" href="' . BASE . '/assets/css/app.css"></head><body class="' . h($class) . '">';
}
function page_close(): void {
    $f = flash();
    if ($f) echo '<div class="toast ' . h($f[1]) . '" role="status">' . h($f[0]) . '</div>';
    echo '<script src="' . BASE . '/assets/js/app.js"></script></body></html>';
}
function brand(string $sub): string {
    return '<div class="brand"><span class="logo">' . BIKE_SVG . '</span><span><b>BikeRent</b><small class="mono">' . h($sub) . '</small></span></div>';
}

function admin_open(string $active, string $title): void {
    $u = current_user();
    page_open($title, 'shell');
    $items = ['index.php' => 'Dashboard', 'bicycles.php' => 'Bicycles', 'users.php' => 'Users', 'transactions.php' => 'Transactions', 'issues.php' => 'Issues'];
    echo '<div class="layout"><aside class="side">' . brand('STATION OS') . '<div class="side-label mono">OPERATIONS</div><nav aria-label="Admin">';
    foreach ($items as $f => $label) echo '<a href="' . BASE . '/admin/' . $f . '"' . ($active === $f ? ' class="on" aria-current="page"' : '') . '>' . h($label) . '</a>';
    echo '</nav><a class="signout" href="' . BASE . '/logout.php">Sign Out</a></aside><div class="main"><div class="topbar"><span class="mono">ACCESS: <em class="pill">Admin</em></span>'
       . '<span class="chip"><i>' . h(strtoupper(substr($u['full_name'], 0, 1))) . '</i>' . h($u['full_name']) . '</span></div><div class="wrap">';
}
function admin_close(): void { echo '</div></div></div>'; page_close(); }

function rider_open(string $active, string $title): void {
    $u = current_user();
    page_open($title, 'rider');
    $items = ['index.php' => 'Fleet Catalog', 'ride.php' => 'Active Ride', 'log.php' => 'Ride Log'];
    echo '<header class="rtop"><div class="rin">' . brand('RIDER PASS') . '<nav aria-label="Rider">';
    foreach ($items as $f => $label) echo '<a href="' . BASE . '/rider/' . $f . '"' . ($active === $f ? ' class="on" aria-current="page"' : '') . '>' . h($label) . '</a>';
    echo '</nav><div class="row"><span class="chip"><i>' . h(strtoupper(substr($u['full_name'], 0, 1))) . '</i>' . h($u['full_name']) . '</span>'
       . '<a class="btn ghost sm" href="' . BASE . '/logout.php">Sign Out</a></div></div></header><main class="wrap rw">';
}
function rider_close(): void { echo '</main>'; page_close(); }
