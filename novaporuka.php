<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="sr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nova poruka - Mackica Chat</title><link rel="stylesheet" href="css.css"></head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script id="mackica-auth-guard">
if (!sessionStorage.getItem('mackicaToken')) {
  location.replace('index.php');
}
</script>
<main class="mackica-panel">
  <div style="text-align:center"><button type="button" onclick="location.href='pocetna.php'">Početna</button> <button type="button" onclick="location.href='inbox.php'">Inbox</button></div>
  <h1>Nova poruka</h1>
  <form id="pismo-form">
    <label for="primaoc">Nick ili ID primaoca</label>
    <input id="primaoc" autocomplete="off" placeholder="Nick, ID ili @ za sve korisnike" required>
    <label for="poruka">Tekst poruke</label>
    <input id="poruka" type="text" maxlength="5000" placeholder="Napiši poruku..." required>
    <button type="submit">Pošalji</button>
    <p id="pismo-status" aria-live="polite"></p>
  </form>
</main>
<script>
const token=sessionStorage.getItem('mackicaToken');
const form=document.getElementById('pismo-form');
const status=document.getElementById('pismo-status');
form.addEventListener('submit',async e=>{
 e.preventDefault();
 if(!token){status.textContent='Prijavite se da biste slali poruke.';return;}
 const dugme=form.querySelector('button');dugme.disabled=true;status.textContent='Slanje...';
 try{
  const r=await fetch('/api.php?action=inbox_create',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({kome:document.getElementById('primaoc').value,poruka:document.getElementById('poruka').value})});
  const d=await r.json();
  if(!r.ok)throw new Error(d.greska||'Greška pri slanju.');
  location.href='uspeh.php?tip=poruka';
 }catch(err){status.textContent=err.message||'Greška pri slanju.';}
 finally{dugme.disabled=false;}
});
</script>
<script>
(function(){
 const token=sessionStorage.getItem('mackicaToken');
 if(!token)return;
 const ping=()=>fetch('/api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+token}}).catch(()=>{});
 ping();setInterval(ping,15000);
})();
</script>
</body></html>