<?php
session_start();
if (empty($_SESSION['mackica_id'])) { header('Location: index.php'); exit; }
if ((int)$_SESSION['mackica_id'] !== 1) { http_response_code(403); echo 'Ova stranica je dostupna samo vlasniku chata.'; exit; }
$razglasId = max(0, (int)($_GET['id'] ?? 0));
if ($razglasId < 1) { http_response_code(400); echo 'Neispravan ID razglasa.'; exit; }
?>
<!DOCTYPE html>
<html lang="sr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mackica Chat - Izmena razglasa</title><link rel="stylesheet" href="css.css?v=5">
</head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script>if (!sessionStorage.getItem('mackicaToken') || Number(sessionStorage.getItem('mackicaId')) !== 1) location.replace('razglasi.php');</script>
<main class="mackica-panel">
<h1>Izmeni razglas #<?php echo $razglasId; ?></h1>
<p style="text-align:center"><button type="button" onclick="location.href='razglasi.php'">← Nazad na razglase</button></p>
<form class="razglas-forma" id="izmena-razglasa">
<strong>Tekst razglasa</strong><br>
<input id="tekst-razglasa" type="text" maxlength="1000" required>
<br><button type="submit">Sačuvaj izmene</button>
<p id="razglas-poruka" class="razglas-poruka" aria-live="polite"></p>
</form></main>
<script>
const id=<?php echo $razglasId; ?>;
const token=sessionStorage.getItem('mackicaToken');
const apiUrl=new URL('api.php',window.location.href).toString();
const input=document.getElementById('tekst-razglasa');
const status=document.getElementById('razglas-poruka');
async function ucitaj() {
 try {
  const r=await fetch(apiUrl+'?action=razglasi',{cache:'no-store'});
  const d=await r.json();
  if(!r.ok) throw new Error(d.greska||'Učitavanje nije uspelo.');
  const item=(d.razglasi||[]).find(x=>Number(x.id)===id);
  if(!item) throw new Error('Razglas nije pronađen.');
  input.value=item.message;
 } catch(e) { status.textContent=e.message; }
}
document.getElementById('izmena-razglasa').addEventListener('submit',async e=>{
 e.preventDefault();
 const dugme=e.currentTarget.querySelector('button[type=submit]');
 dugme.disabled=true; status.textContent='Čuvanje...';
 try {
  const r=await fetch(apiUrl+'?action=razglas_update',{method:'POST',headers:{'Content-Type':'application/json','Authorization':'Bearer '+token},body:JSON.stringify({id,poruka:input.value.trim()})});
  const d=await r.json();
  if(!r.ok) throw new Error(d.greska||'Izmena nije uspela.');
  location.href='razglasi.php';
 } catch(err) { status.textContent=err instanceof TypeError?'Greška veze sa PHP API-jem (NetworkError).':err.message; }
 finally { dugme.disabled=false; }
});
ucitaj();
</script>
</body></html>