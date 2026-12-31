<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
if ((int)$_SESSION['mackica_id'] !== 1) {
    http_response_code(403);
    echo 'Ova stranica je dostupna samo vlasniku chata.';
    exit;
}
?>
<!DOCTYPE html>
<html lang="sr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mackica Chat - Novi razglas</title>
<link rel="stylesheet" href="css.css?v=4">
</head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script>
if (!sessionStorage.getItem('mackicaToken') || Number(sessionStorage.getItem('mackicaId')) !== 1) location.replace('razglasi.php');
</script>
<main class="mackica-panel">
<h1>Objavi novi razglas</h1>
<p style="text-align:center"><button type="button" onclick="location.href='razglasi.php'">← Nazad na razglase</button></p>
<form class="razglas-forma" id="novi-razglas">
<strong>Tekst razglasa</strong><br>
<input id="tekst-razglasa" type="text" maxlength="1000" placeholder="Upiši poruku administracije..." required>
<br><button type="submit">Sačuvaj razglas</button>
<p id="razglas-poruka" class="razglas-poruka" aria-live="polite"></p>
</form>
</main>
<script>
const token = sessionStorage.getItem('mackicaToken');
const apiUrl = new URL('api.php', window.location.href).toString();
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
    const r = await fetch(apiUrl + '?action=razglas_create', {
      method:'POST',
      headers:{'Content-Type':'application/json','Authorization':'Bearer '+token},
      body:JSON.stringify({poruka:value})
    });
    const d = await r.json();
    if (!r.ok) throw new Error(d.greska || 'Server je vratio HTTP ' + r.status + '.');
    location.href = 'razglasi.php';
  } catch(err) {
    poruka.textContent = err instanceof TypeError
      ? 'Ne mogu da uspostavim vezu sa api.php (NetworkError). Proveri PHP aplikaciju na Wasmeru.'
      : err.message;
  } finally {
    submit.disabled = false;
  }
});
</script>
</body>
</html>