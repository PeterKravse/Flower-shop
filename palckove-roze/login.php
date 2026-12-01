<?php
require 'config.php';
$napaka = '';
$naprej = in_array($_GET['next'] ?? '', ['index.php', 'account.php'], true) ? $_GET['next'] : 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $napaka = 'Neveljavna seja, poskusi znova.';
    } else {
        $st = $pdo->prepare('SELECT customer_id, password_hash, first_name FROM customer WHERE email = ? AND is_active = 1');
        $st->execute([trim($_POST['email'] ?? '')]);
        $k = $st->fetch();
        if ($k && password_verify($_POST['geslo'] ?? '', $k['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['customer_id'] = $k['customer_id'];
            $_SESSION['ime'] = $k['first_name'];
            $pdo->prepare('UPDATE customer SET last_login_at = NOW() WHERE customer_id = ?')->execute([$k['customer_id']]);
            header('Location: ' . $naprej);
            exit;
        }
        $napaka = 'Napačen e-naslov ali geslo.';
    }
}
stran_zacetek('Prijava');
?>
<h2>Prijava</h2>
<?php if ($napaka): ?><p class="napaka"><?= e($napaka) ?></p><?php endif; ?>
<form method="post" class="obrazec">
    <?= csrf_polje() ?>
    <label>E-naslov <input type="email" name="email" required></label>
    <label>Geslo <input type="password" name="geslo" required></label>
    <button type="submit" class="dodaj">Prijava</button>
</form>
<p>Še nimaš računa? <a href="register.php">Registracija</a></p>
<?php stran_konec();
