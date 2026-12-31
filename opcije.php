<?php
session_start();
if (empty($_SESSION['mackica_id'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mackica Chat - Opcije</title><link rel="stylesheet" href="css.css?v=4"></head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>"><script>if(!sessionStorage.getItem('mackicaToken'))location.replace('index.php');</script>
<main class="mackica-panel">
<h1>Opcije</h1>
<p>Izaberi kako želiš da izgleda tvoja Mackica početna.</p>
<div class="pocetna-sadrzaj"><button type="button" onclick="location.href='teme.php'">Teme izgleda</button> <button type="button" onclick="location.href='izglednika.php'">Izgled nicka</button> <button type="button" onclick="location.href='pocetna.php'">Nazad na početnu</button></div>
</main></body></html>