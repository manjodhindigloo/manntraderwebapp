<?php
// Places a Cash on Delivery order inside one transaction.
// Prices and stock are re-read from the database with row locks, so nothing the browser sent can change them.
// Returns ['ok'=>true,'order_number'=>..] or ['ok'=>false,'error'=>..].
function place_order(PDO $pdo, array $cust, array $cart, array $delivery, string $paymentMethod): array {
    if (!$cart) return ['ok' => false, 'error' => 'Your cart is empty.'];
    try {
        $pdo->beginTransaction();
        $ids = array_keys($cart);
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = $pdo->prepare("SELECT id, name, model_number, mrp, selling_price, stock_qty FROM products WHERE id IN ($in) AND is_active=1 FOR UPDATE");
        $st->execute($ids);
        $rows = [];
        foreach ($st->fetchAll() as $r) $rows[$r['id']] = $r;

        $subtotal = 0; $items = [];
        foreach ($cart as $id => $qty) {
            $r = $rows[$id] ?? null;
            if (!$r) throw new RuntimeException('One of the products in your cart is no longer available.');
            if ($r['stock_qty'] < $qty) throw new RuntimeException($r['name'] . ' has only ' . max(0, (int)$r['stock_qty']) . ' left in stock. Please reduce the quantity.');
            $line = $r['selling_price'] * $qty; $subtotal += $line;
            $items[] = [$r, $qty, $line];
        }
        $shipping = shipping_fee($subtotal, $delivery['method'] === 'pickup');
        $total = $subtotal + $shipping;

        $pdo->prepare("INSERT INTO orders (order_number, user_id, customer_name, customer_mobile, customer_email, ship_address, ship_city, ship_state, ship_pincode,
                        delivery_method, delivery_slot, subtotal, discount_amount, shipping_amount, total_amount, payment_method, payment_status, status)
                       VALUES (?,?,?,?,?,?,?,?,?,?,?,?,0,?,?,?, 'pending', 'pending')")
            ->execute([bin2hex(random_bytes(8)), $_SESSION['user_id'] ?? null, $cust['name'], $cust['mobile'], $cust['email'], $cust['address'], $cust['city'], $cust['state'], $cust['pincode'],
                       $delivery['method'], $delivery['stored'], $subtotal, $shipping, $total, $paymentMethod]);
        $orderId = (int)$pdo->lastInsertId();
        $number = 'MT-' . date('Ymd') . '-' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE orders SET order_number=? WHERE id=?')->execute([$number, $orderId]);

        $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, model_number, unit_price, mrp, quantity, line_total) VALUES (?,?,?,?,?,?,?,?)');
        $dec = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');
        foreach ($items as [$r, $qty, $line]) {
            $ins->execute([$orderId, $r['id'], $r['name'], $r['model_number'], $r['selling_price'], $r['mrp'], $qty, $line]);
            $dec->execute([$qty, $r['id']]);
        }
        $pdo->prepare('INSERT INTO payments (order_id, method, amount, status) VALUES (?,?,?,?)')->execute([$orderId, $paymentMethod, $total, 'pending']);
        $pdo->prepare("INSERT INTO order_status_history (order_id, status, note) VALUES (?, 'pending', 'Order placed')")->execute([$orderId]);
        $pdo->commit();
        return ['ok' => true, 'order_number' => $number];
    } catch (RuntimeException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return ['ok' => false, 'error' => $e->getMessage()];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('place_order failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'We could not place your order. Please try again.'];
    }
}
