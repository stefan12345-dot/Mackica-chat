<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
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
<div id="razglas-forma"></div>
<div id="razglasi-lista" class="razglasi-lista">Učitavanje razglasa...</div>
</main>
<script>
const token = sessionStorage.getItem('mackicaToken');
const uid = Number(sessionStorage.getItem('mackicaId') || 0);
const forma = document.getElementById('razglas-forma');
const lista = document.getElementById('razglasi-lista');

if (uid === 1) {
  forma.innerHTML = '<form class="razglas-forma" id="novi-razglas"><strong>Objavi novi razglas</strong><br><input id="tekst-razglasa" type="text" maxlength="1000" placeholder="Upiši poruku administracije..." required><br><button type="submit">Sačuvaj razglas</button><p id="razglas-poruka" class="razglas-poruka" aria-live="polite"></p></form>';
  document.getElementById('novi-razglas').addEventListener('submit', async function(e) {
    e.preventDefault();
    const input = document.getElementById('tekst-razglasa');
    const poruka = document.getElementById('razglas-poruka');
    const submit = this.querySelector('button[type="submit"]');
    const value = input.value.trim();
    if (!value) return;
    submit.disabled = true;
    poruka.textContent = 'Čuvanje...';
    try {
      const r = await fetch('/api.php?action=razglas_create', {
        method:'POST',
        headers:{'Content-Type':'application/json','Authorization':'Bearer '+token},
        body:JSON.stringify({poruka:value})
      });
      const d = await r.json();
      if (!r.ok) throw new Error(d.greska || 'Razglas nije sačuvan.');
      input.value = '';
      poruka.textContent = 'Razglas je objavljen.';
      await ucitajRazglase();
    } catch(err) {
      poruka.textContent = err.message;
    } finally {
      submit.disabled = false;
    }
  });
}

function bezbedanTekst(value) {
  return String(value ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
}
async function ucitajRazglase() {
  try {
    const r = await fetch('/api.php?action=razglasi',{cache:'no-store'});
    const d = await r.json();
    if (!r.ok) throw new Error(d.greska || 'Greška pri učitavanju.');
    const items = d.razglasi || [];
    if (!items.length) {
      lista.textContent = 'Trenutno nema objavljenih razglasa.';
      return;
    }
    lista.innerHTML = items.map(x => '<article class="razglas-stavka"><div class="razglas-meta">Razglas #'+Number(x.id)+' • '+bezbedanTekst(x.author_nick)+' • '+bezbedanTekst(x.created_at)+'</div><p>'+bezbedanTekst(x.message)+'</p></article>').join('');
  } catch(err) {
    lista.textContent = err.message;
  }
}
ucitajRazglase();
setInterval(ucitajRazglase,10000);
</script>
</body>
</html>
