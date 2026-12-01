<?php
require __DIR__ . '/../config.php';
header('Content-Type: application/json; charset=utf-8');

function odgovor($koda, $podatki) { http_response_code($koda); echo json_encode($podatki); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') odgovor(405, ['napaka' => 'Dovoljen je samo POST.']);
if (!prijavljen()) odgovor(401, ['napaka' => 'prijava']);
if (!hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? '')) odgovor(403, ['napaka' => 'Neveljavna seja.']);

$vhod = json_decode(file_get_contents('php://input'), true);
$postavke = $vhod['items'] ?? null;
if (!is_array($postavke) || !$postavke) odgovor(400, ['napaka' => 'Košarica je prazna.']);

$cid = prijavljen();
$a = $pdo->prepare('SELECT address_id FROM address WHERE customer_id = ? ORDER BY is_default DESC, address_id LIMIT 1');
$a->execute([$cid]);
$naslov = $a->fetchColumn();
if (!$naslov) odgovor(400, ['napaka' => 'Dodaj naslov za dostavo.']);

try {
    $pdo->beginTransaction();

    // Cene in zalogo VEDNO beremo iz baze, nikoli iz brskalnika
    $sel = $pdo->prepare(
        'SELECT v.price, v.stock_quantity, p.name
         FROM product_variant v JOIN product p ON p.product_id = v.product_id
         WHERE v.variant_id = ? AND p.is_active = 1 FOR UPDATE'
    );
    $vrstice = [];
    $subtotal = 0.0;
    foreach ($postavke as $p) {
        $vid = (int)($p['variant_id'] ?? 0);
        $kol = (int)($p['quantity'] ?? 0);
        if ($vid < 1 || $kol < 1 || $kol > 99) throw new Exception('Neveljavna postavka v košarici.');
        $sel->execute([$vid]);
        $r = $sel->fetch();
        if (!$r) throw new Exception('Izdelek ne obstaja več.');
        if ($r['stock_quantity'] < $kol) throw new Exception('Ni dovolj zaloge: ' . $r['name']);
        $cena = (float)$r['price'];
        $vrstice[] = [$vid, $r['name'], $cena, $kol, round($cena * $kol, 2)];
        $subtotal += $cena * $kol;
    }
    $subtotal = round($subtotal, 2);
    $dostava  = 0.00; // brezplačna dostava, kot piše na strani
    $skupaj   = round($subtotal + $dostava, 2);

    $pdo->prepare('INSERT INTO customer_order (customer_id, shipping_address_id, status, currency, subtotal, shipping_cost, total) VALUES (?,?,?,?,?,?,?)')
        ->execute([$cid, $naslov, 'PENDING', 'EUR', $subtotal, $dostava, $skupaj]);
    $oid = (int)$pdo->lastInsertId();

    $ins = $pdo->prepare('INSERT INTO order_item (order_id, variant_id, product_name, unit_price, quantity, line_total) VALUES (?,?,?,?,?,?)');
    $zal = $pdo->prepare('UPDATE product_variant SET stock_quantity = stock_quantity - ? WHERE variant_id = ?');
    foreach ($vrstice as [$vid, $ime, $cena, $kol, $linija]) {
        $ins->execute([$oid, $vid, $ime, $cena, $kol, $linija]);
        $zal->execute([$kol, $vid]);
    }

    $pdo->prepare('INSERT INTO payment (order_id, method, amount, status) VALUES (?,?,?,?)')
        ->execute([$oid, 'CASH_ON_DELIVERY', $skupaj, 'PENDING']);

    $pdo->commit();
    odgovor(200, ['ok' => true, 'order_id' => $oid, 'total' => $skupaj]);
} catch (Exception $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    odgovor(400, ['napaka' => $ex->getMessage()]);
}
