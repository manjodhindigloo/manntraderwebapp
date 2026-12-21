<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/catalog.php';

// Cart lines built from the session cart (ids + quantities only). Prices always come from the catalog.
function cart_lines(): array {
    session_boot();
    $lines = [];
    foreach ($_SESSION['cart'] ?? [] as $id => $qty) {
        $p = find_product((int)$id);
        if (!$p) { unset($_SESSION['cart'][$id]); continue; }
        $qty = max(1, min(10, (int)$qty));
        $lines[] = ['product' => $p, 'qty' => $qty, 'total' => $p['price'] * $qty];
    }
    return $lines;
}

function shipping_fee(float $subtotal, bool $pickup): int {
    if ($pickup) return 0;
    return $subtotal >= (int)cfg('FREE_DELIVERY_MIN', 10000) ? 0 : (int)cfg('DELIVERY_FEE', 499);
}

// Delivery options. Keys are what the form posts; labels are stored on the order.
function delivery_options(): array {
    $tom = new DateTime('tomorrow'); $d = $tom->format('j M Y');
    $pickup = (int)date('G') < 14 ? 'Today after 4:00 PM' : 'Tomorrow after 11:00 AM';
    return [
        'home_am' => ['method' => 'home',   'title' => 'Tomorrow, ' . $tom->format('j M'), 'time' => '10:00 AM – 2:00 PM', 'tag' => 'Fast slot', 'stored' => "$d, 10:00 AM – 2:00 PM"],
        'home_pm' => ['method' => 'home',   'title' => 'Tomorrow, ' . $tom->format('j M'), 'time' => '3:00 PM – 7:00 PM',  'tag' => '',          'stored' => "$d, 3:00 PM – 7:00 PM"],
        'pickup'  => ['method' => 'pickup', 'title' => 'Store Pickup',                     'time' => $pickup,             'tag' => 'Mann Traders Showroom', 'stored' => 'Store pickup: ' . $pickup],
    ];
}
