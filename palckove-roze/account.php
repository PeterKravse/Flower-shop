<?php
require 'config.php';
if (!prijavljen()) { header('Location: login.php?next=account.php'); exit; }
$cid = prijavljen();

$st = $pdo->prepare('SELECT * FROM customer_order WHERE customer_id = ? ORDER BY placed_at DESC');
$st->execute([$cid]);
$narocila = $st->fetchAll();

$pos = $pdo->prepare('SELECT product_name, unit_price, quantity, line_total FROM order_item WHERE order_id = ?');

stran_zacetek('Moj račun');
?>
<h2>Moja naročila</h2>
<p>Prijavljen kot <strong><?= e($_SESSION['ime'] ?? '') ?></strong> &middot; <a href="logout.php">Odjava</a></p>

<?php if (!$narocila): ?>
    <p>Še nimaš naročil.</p>
<?php endif; ?>

<?php foreach ($narocila as $n): $pos->execute([$n['order_id']]); ?>
    <section class="narocilo">
        <h3>Naročilo #<?= (int)$n['order_id'] ?> &middot; <?= e($n['status']) ?> &middot; <?= e($n['placed_at']) ?></h3>
        <ul>
        <?php foreach ($pos->fetchAll() as $p): ?>
            <li><?= (int)$p['quantity'] ?> &times; <?= e($p['product_name']) ?> &mdash; <?= number_format($p['line_total'], 2, ',', '.') ?> €</li>
        <?php endforeach; ?>
        </ul>
        <p>Dostava: <?= number_format($n['shipping_cost'], 2, ',', '.') ?> € &middot; <strong>Skupaj: <?= number_format($n['total'], 2, ',', '.') ?> €</strong></p>
    </section>
<?php endforeach; ?>
<?php stran_konec();
