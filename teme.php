<?php
session_start();
if (empty($_SESSION['mackica_id'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mackica Chat - Teme</title><link rel="stylesheet" href="css.css?v=4"></head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ? class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">"><script>if(!sessionStorage.getItem('mackicaToken'))location.replace('index.php');</script>
<main class="mackica-panel">
<h1>Teme izgleda</h1>
<p>Izaberi svoju omiljenu retro temu. Izbor se čuva na tvom nalogu.</p>
<div class="teme-lista">
<p><a href="#" data-theme="klasik">Krem tema</a></p>
<p><a href="#" data-theme="bombona">Roze tema</a></p>
<p><a href="#" data-theme="menta">Zelena tema</a></p>
<p><a href="#" data-theme="lavanda">Ljubičasta tema</a></p>
<p><a href="#" data-theme="nebo">Plava tema</a></p>
<p><a href="#" data-theme="zalazak">Breskvasta tema</a></p>
</div>
<p id="tema-status" class="razglas-poruka" aria-live="polite"></p>
<div class="pocetna-sadrzaj"><button type="button" onclick="location.href='opcije.php'">Nazad na opcije</button> <button type="button" onclick="location.href='pocetna.php'">Početna</button></div>
</main>
<script>
const token=sessionStorage.getItem('mackicaToken');
document.querySelectorAll('[data-theme]').forEach(link=>link.addEventListener('click',async event=>{
 event.preventDefault();
 const tema=link.dataset.theme;
 const status=document.getElementById('tema-status');
 status.textContent='Čuvam izbor...';
 try{
  const r=await fetch('api.php?action=tema_set',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({tema})});
  const d=await r.json(); if(!r.ok)throw new Error(d.greska||'Greška pri čuvanju.');
  location.reload();
 }catch(e){status.textContent=e.message;}
}));
</script></body></html>