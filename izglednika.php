<?php
session_start();
if (empty($_SESSION['mackica_id'])) { header('Location: index.php'); exit; }
$mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik';
$mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak'];
if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik';
?>
<!DOCTYPE html>
<html lang="sr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mackica Chat - Izgled nicka</title>
<link rel="stylesheet" href="css.css?v=5">
</head>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script>if(!sessionStorage.getItem('mackicaToken'))location.replace('index.php');</script>
<main class="mackica-panel">
<h1>Izgled nicka</h1>
<p>Izaberi boju svog nicka. Izbor će se prikazivati uz tvoje ime u razglasima.</p>
<div class="izgled-nicka-primer">Primer: <strong id="nick-primer" class="nick-stil-default"><?= htmlspecialchars($_SESSION['mackica_nick'] ?? 'Tvoj nick', ENT_QUOTES, 'UTF-8') ?></strong></div>
<div class="izgled-nicka-lista">
<p><a href="#" data-style="default">Podrazumevana boja</a></p>
<p><a href="#" data-style="crvena">Crvena</a></p>
<p><a href="#" data-style="plava">Plava</a></p>
<p><a href="#" data-style="zelena">Zelena</a></p>
<p><a href="#" data-style="ljubicasta">Ljubičasta</a></p>
<p><a href="#" data-style="roze">Roze</a></p>
<p><a href="#" data-style="narandzasta">Narandžasta</a></p>
<p><a href="#" data-style="tirkizna">Tirkizna</a></p>
<p><a href="#" data-style="zlatna">Zlatna</a></p>
<p><a href="#" data-style="gradient">Gradient (prelivanje boja)</a></p>
</div>
<p id="nick-status" class="razglas-poruka" aria-live="polite"></p>
<div class="pocetna-sadrzaj"><button type="button" onclick="location.href='opcije.php'">Nazad na opcije</button> <button type="button" onclick="location.href='pocetna.php'">Početna</button></div>
</main>
<script>
const token=sessionStorage.getItem('mackicaToken');
const primer=document.getElementById('nick-primer');
const status=document.getElementById('nick-status');
const dozvoljeni=['default','crvena','plava','zelena','ljubicasta','roze','narandzasta','tirkizna','zlatna','gradient'];
function prikaziStil(stil){ primer.className='nick-stil-'+(dozvoljeni.includes(stil)?stil:'default'); }
fetch('api.php?action=nick_style_get',{headers:{Authorization:'Bearer '+token},cache:'no-store'})
 .then(r=>r.json()).then(d=>{if(d.stil)prikaziStil(d.stil);}).catch(()=>{});
document.querySelectorAll('[data-style]').forEach(link=>link.addEventListener('click',async e=>{
 e.preventDefault();
 const stil=link.dataset.style;
 status.textContent='Čuvam izbor...';
 try{
  const r=await fetch('api.php?action=nick_style_set',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({stil})});
  const d=await r.json();if(!r.ok)throw new Error(d.greska||'Greška pri čuvanju.');
  prikaziStil(stil);status.textContent='Izgled nicka je sačuvan.';
 }catch(err){status.textContent=err.message;}
}));
</script>
</body>
</html>
