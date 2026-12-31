<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
$isOwner = (int)$_SESSION['mackica_id'] === 1;
?>
<!DOCTYPE html>
<html lang="sr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mackica Chat - Razglasi</title>
<link rel="stylesheet" href="css.css?v=4">
</head>
<body>
<script>
if (!sessionStorage.getItem('mackicaToken')) location.replace('index.php');
</script>
<main class="mackica-panel">
<h1>Razglasi administracije</h1>
<p style="text-align:center"><a href="pocetna.php">← Nazad na početnu</a></p>
<?php if ($isOwner): ?>
<p style="text-align:center"><a href="novirazglas.php">Objavi novi razglas</a></p>
<?php endif; ?>
<div id="razglasi-lista" class="razglasi-lista">Učitavanje razglasa...</div>
</main>
<script>
const lista = document.getElementById('razglasi-lista');
const apiUrl = new URL('api.php', window.location.href).toString();

function bezbedanTekst(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
}
async function ucitajRazglase() {
  try {
    const r = await fetch(apiUrl + '?action=razglasi', {cache:'no-store'});
    if (!r.ok) throw new Error('Server je vratio HTTP ' + r.status + '.');
    const d = await r.json();
    const items = d.razglasi || [];
    if (!items.length) {
      lista.textContent = 'Trenutno nema objavljenih razglasa.';
      return;
    }
    lista.innerHTML = items.map(x => '<article class="razglas-stavka"><div class="razglas-meta">Razglas #'+Number(x.id)+' • '+bezbedanTekst(x.author_nick)+' • '+bezbedanTekst(x.created_at)+'</div><p>'+bezbedanTekst(x.message)+'</p></article>').join('');
  } catch(err) {
    lista.textContent = 'Ne mogu da učitam razglase: ' + (err instanceof TypeError ? 'pregledač ne može da uspostavi vezu sa api.php (NetworkError). Proveri da li je PHP aplikacija redeploy-ovana.' : err.message);
  }
}
ucitajRazglase();
setInterval(ucitajRazglase,10000);
</script>
</body>
</html>