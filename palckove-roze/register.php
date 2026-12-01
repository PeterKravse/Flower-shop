<?php
require 'config.php';
$napaka = '';
$v = ['email'=>'','first_name'=>'','last_name'=>'','phone'=>'','street'=>'','city'=>'','postal_code'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) { $v[$k] = trim($_POST[$k] ?? ''); }
    $geslo = $_POST['geslo'] ?? '';

    if (!csrf_ok()) {
        $napaka = 'Neveljavna seja, poskusi znova.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $napaka = 'Vnesi veljaven e-naslov.';
    } elseif (strlen($geslo) < 8) {
        $napaka = 'Geslo mora imeti vsaj 8 znakov.';
    } elseif ($v['first_name'] === '' || $v['last_name'] === '' || $v['street'] === '' || $v['city'] === '' || $v['postal_code'] === '') {
        $napaka = 'Izpolni vsa obvezna polja.';
    } else {
        $obstaja = $pdo->prepare('SELECT 1 FROM customer WHERE email = ?');
        $obstaja->execute([$v['email']]);
        if ($obstaja->fetch()) {
            $napaka = 'Račun s tem e-naslovom že obstaja.';
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO customer (email, password_hash, first_name, last_name, phone) VALUES (?,?,?,?,?)')
                ->execute([$v['email'], password_hash($geslo, PASSWORD_DEFAULT), $v['first_name'], $v['last_name'], $v['phone'] ?: null]);
            $id = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO address (customer_id, label, street, city, postal_code, is_default) VALUES (?,?,?,?,?,1)')
                ->execute([$id, 'Doma', $v['street'], $v['city'], $v['postal_code']]);
            $pdo->commit();

            session_regenerate_id(true);
            $_SESSION['customer_id'] = $id;
            $_SESSION['ime'] = $v['first_name'];
            header('Location: index.php');
            exit;
        }
    }
}
stran_zacetek('Registracija');
?>
<h2>Registracija</h2>
<?php if ($napaka): ?><p class="napaka"><?= e($napaka) ?></p><?php endif; ?>
<form method="post" class="obrazec">
    <?= csrf_polje() ?>
    <label>E-naslov * <input type="email" name="email" value="<?= e($v['email']) ?>" required></label>
    <label>Geslo * (min. 8 znakov) <input type="password" name="geslo" minlength="8" required></label>
    <label>Ime * <input name="first_name" value="<?= e($v['first_name']) ?>" required></label>
    <label>Priimek * <input name="last_name" value="<?= e($v['last_name']) ?>" required></label>
    <label>Telefon <input name="phone" value="<?= e($v['phone']) ?>"></label>
    <label>Ulica in hišna številka * <input name="street" value="<?= e($v['street']) ?>" required></label>
    <label>Mesto * <input name="city" value="<?= e($v['city']) ?>" required></label>
    <label>Poštna številka * <input name="postal_code" value="<?= e($v['postal_code']) ?>" required></label>
    <button type="submit" class="dodaj">Ustvari račun</button>
</form>
<p>Že imaš račun? <a href="login.php">Prijava</a></p>
<?php stran_konec();
