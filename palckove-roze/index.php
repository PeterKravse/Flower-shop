<?php
require 'config.php';

$kategorije = $pdo->query('SELECT slug, name FROM category ORDER BY category_id')->fetchAll();

$izdelki = $pdo->query(
    "SELECT p.product_id, p.name, p.emoji, p.image_url, p.badge,
        (SELECT GROUP_CONCAT(c.slug SEPARATOR ' ') FROM product_category pc
            JOIN category c ON c.category_id = pc.category_id WHERE pc.product_id = p.product_id) AS kat
     FROM product p WHERE p.is_active = 1 ORDER BY p.product_id"
)->fetchAll();

$variante = [];
foreach ($pdo->query('SELECT variant_id, product_id, variant_name, price FROM product_variant WHERE stock_quantity > 0 ORDER BY product_id, price') as $v) {
    $variante[$v['product_id']][] = $v;
}

$zaJs = [];
foreach ($izdelki as $i) {
    foreach ($variante[$i['product_id']] ?? [] as $v) {
        $zaJs[$v['variant_id']] = ['ime' => $i['name'] . ' – ' . $v['variant_name'], 'cena' => (float)$v['price']];
    }
}
function evro($n) { return number_format($n, 2, ',', '.') . ' €'; }
?>
<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= e($_SESSION['csrf']) ?>">
    <title>PALČKOVE ROŽE</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="zgornji">🎁 Velika razprodaja + BREZPLAČNA dostava isti dan</div>

    <header>
        <h1>🌸 PALČKOVE ROŽE</h1>
        <div>
            <input type="search" id="iskanje" placeholder="Izberi svoje cvetje..." aria-label="Iskanje">
            <button type="button" id="isciGumb">IŠČI</button>
        </div>
        <p>🚚 Brezplačna dostava isti dan</p>
        <p>☎ (844)-709-2247</p>
        <div class="racun">
            <?php if (prijavljen()): ?>
                <a href="account.php">👤 <?= e($_SESSION['ime'] ?? 'Račun') ?></a> · <a href="logout.php">Odjava</a>
            <?php else: ?>
                <a href="login.php">👤 Prijava</a> · <a href="register.php">Registracija</a>
            <?php endif; ?>
            <button type="button" id="odpriKosarico" class="kosarica-gumb" aria-label="Odpri košarico">🛒 <span id="stevecKosarice">0</span></button>
        </div>
    </header>

    <nav>
        <a href="#izdelki" data-kat="vse">VSE</a>
        <?php foreach ($kategorije as $k): ?>
            <a href="#izdelki" data-kat="<?= e($k['slug']) ?>"><?= e(mb_strtoupper($k['name'])) ?></a>
        <?php endforeach; ?>
    </nav>

    <main>
        <section class="glavno" id="priloznosti">
            <h2>Služimo naši skupnosti že več kot štiri desetletja</h2>
            <h3>Ročno aranžirane sveže rože, ki so vedno osebno dostavljene.</h3>
            <br><br>
            <p><b>DELOVNI ČAS:</b></p>
            <p>Ponedeljek–petek: 8.00–20.00</p>
            <p>Sobota: 8.00–17.00</p>
            <p>Nedelja: zaprto</p>
            <br>
            <a class="gumb" href="#izdelki">NAROČITE PREKO SPLETA</a>
        </section>

        <section class="desno">
            <a class="kartica" id="vrtnice" href="#izdelki" data-kat="vrtnice"><span>Najboljše izbire</span></a>
            <a class="kartica" id="rojstni" href="#izdelki" data-kat="rojstni"><span>Rojstni dan</span></a>
            <a class="kartica" id="rastline" href="#izdelki" data-kat="rastline"><span>Naša cvetličarna</span></a>
        </section>
    </main>

    <section class="trgovina" id="izdelki">
        <h2>Naše cvetje</h2>
        <div class="izdelki">
            <?php foreach ($izdelki as $i): $vs = $variante[$i['product_id']] ?? []; if (!$vs) continue; ?>
            <article class="izdelek" data-ime="<?= e($i['name']) ?>" data-kat="<?= e($i['kat']) ?>">
                <?php if ($i['badge']): ?><span class="oznaka <?= $i['badge'] === 'SALE' ? 'sale' : '' ?>"><?= $i['badge'] === 'SALE' ? 'AKCIJA' : 'NOVO' ?></span><?php endif; ?>
                <?php if ($i['image_url']): ?>
                    <img class="slika" src="<?= e($i['image_url']) ?>" alt="<?= e($i['name']) ?>">
                <?php else: ?>
                    <div class="slika" aria-hidden="true"><?= e($i['emoji']) ?></div>
                <?php endif; ?>
                <h4><?= e($i['name']) ?></h4>
                <select class="varianta" aria-label="Velikost">
                    <?php foreach ($vs as $v): ?>
                        <option value="<?= (int)$v['variant_id'] ?>"><?= e($v['variant_name']) ?> – <?= evro($v['price']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="dodaj">Dodaj v košarico</button>
            </article>
            <?php endforeach; ?>
        </div>
        <p class="ni-rezultatov" id="niRezultatov" hidden>Ni zadetkov. Poskusi drug iskalni niz ali kategorijo.</p>
    </section>

    <footer id="socutje">
        <h2>🌷 PALČKOVE ROŽE 🌷</h2>
        <p>Rože za posebne trenutke.</p>
    </footer>

    <div class="zastor" id="zastor" hidden></div>
    <aside class="predal" id="predal" aria-label="Košarica" aria-hidden="true">
        <div class="predal-glava">
            <h2>Košarica</h2>
            <button type="button" id="zapriKosarico" aria-label="Zapri košarico">✕</button>
        </div>
        <ul class="predal-seznam" id="seznamKosarice"></ul>
        <p class="predal-prazno" id="praznaKosarica">Košarica je prazna.</p>
        <div class="predal-noga">
            <div class="skupaj"><span>Skupaj</span><strong id="skupaj">0,00 €</strong></div>
            <button type="button" class="dodaj" id="blagajna">Na blagajno</button>
            <p class="sporocilo" id="sporociloKosarice" role="status"></p>
            <button type="button" class="dodaj sekundarni" id="izprazni">Izprazni košarico</button>
        </div>
    </aside>

    <script>window.VARIANTE = <?= json_encode($zaJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;</script>
    <script src="script.js" defer></script>
</body>
</html>
