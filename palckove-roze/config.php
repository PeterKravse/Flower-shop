<?php
// Laragon privzeto: uporabnik root, brez gesla, MySQL na portu 3306
session_start();

$pdo = new PDO(
    'mysql:host=127.0.0.1;dbname=palckove_roze;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]
);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function prijavljen() { return $_SESSION['customer_id'] ?? null; }
function csrf_polje() { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function csrf_ok() { return hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? ''); }

function stran_zacetek($naslov) {
    echo '<!DOCTYPE html><html lang="sl"><head><meta charset="UTF-8">'
       . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
       . '<title>' . e($naslov) . '</title><link rel="stylesheet" href="style.css"></head><body>'
       . '<header><h1>🌸 PALČKOVE ROŽE</h1></header>'
       . '<main class="vsebina-obrazca"><p><a href="index.php">&larr; Nazaj v trgovino</a></p>';
}
function stran_konec() { echo '</main></body></html>'; }
