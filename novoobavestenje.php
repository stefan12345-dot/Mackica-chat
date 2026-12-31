<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="sr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Novo obaveštenje - Mackica Chat</title><link rel="stylesheet" href="css.css"></head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script id="mackica-auth-guard">
if (!sessionStorage.getItem('mackicaToken')) {
  location.replace('index.php');
}
</script>
<main class="mackica-panel">
  <div style="text-align:center"><button type="button" onclick="location.href='pocetna.php'">Početna</button> <button type="button" onclick="location.href='obavestenja.php'">Obaveštenja</button></div>
  <h1>Novo obaveštenje</h1>
  <form id="objava-form" hidden>
    <label for="naslov">Naslov obaveštenja</label>
    <input id="naslov" maxlength="120" required>
    <label for="sadrzaj">Tekst obaveštenja</label>
    <input id="sadrzaj" type="text" maxlength="10000" required>
    <p>Ko treba da dobije obaveštenje?</p>
    <label><input type="radio" name="publika" value="svi" checked> Svi korisnici</label>
    <label><input type="radio" name="publika" value="izabrani"> Samo izabrani korisnici</label>
    <div id="izbor-korisnika" hidden>
      <p>Izaberi korisnike:</p>
      <div id="lista-korisnika">Učitavanje korisnika...</div>
    </div>
    <button type="submit">Objavi obaveštenje</button>
    <p id="objava-status" aria-live="polite"></p>
  </form>
  <p id="pristup-status">Provera pristupa...</p>
</main>
<script>
const token=sessionStorage.getItem('mackicaToken');
const uid=Number(sessionStorage.getItem('mackicaId'));
const form=document.getElementById('objava-form');
const status=document.getElementById('pristup-status');
const izbor=document.getElementById('izbor-korisnika');
const lista=document.getElementById('lista-korisnika');
if(!token){status.textContent='Prijavite se da biste objavili obaveštenje.';}
else if(uid!==1){status.textContent='Samo vlasnik chata može objavljivati obaveštenja.';}
else{
  form.hidden=false;
  status.textContent='';
  ucitajKorisnike();
}
document.querySelectorAll('input[name="publika"]').forEach(radio=>{
  radio.addEventListener('change',()=>{
    izbor.hidden=document.querySelector('input[name="publika"]:checked').value!=='izabrani';
  });
});
async function ucitajKorisnike(){
  try{
    const r=await fetch('/api.php?action=obavestenja_korisnici',{headers:{Authorization:'Bearer '+token}});
    const d=await r.json();
    if(!r.ok)throw new Error(d.greska||'Ne mogu da učitam korisnike.');
    lista.replaceChildren();
    d.korisnici.forEach(k=>{
      const label=document.createElement('label');
      const check=document.createElement('input');
      check.type='checkbox';check.name='korisnici';check.value=k.id;
      label.append(check,document.createTextNode(' '+k.nick+' (ID: '+k.id+')'));
      lista.append(label,document.createElement('br'));
    });
    if(!d.korisnici.length)lista.textContent='Nema registrovanih korisnika.';
  }catch(err){lista.textContent=err.message;}
}
form.addEventListener('submit',async e=>{
 e.preventDefault();
 const poruka=document.getElementById('objava-status');
 const dugme=form.querySelector('button[type="submit"]');dugme.disabled=true;poruka.textContent='Objavljivanje...';
 const publika=document.querySelector('input[name="publika"]:checked').value;
 const korisnici=[...form.querySelectorAll('input[name="korisnici"]:checked')].map(x=>Number(x.value));
 try{
  const r=await fetch('/api.php?action=obavestenja_create',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({naslov:document.getElementById('naslov').value,sadrzaj:document.getElementById('sadrzaj').value,publika,korisnici})});
  const d=await r.json();if(!r.ok)throw new Error(d.greska||'Greška pri objavljivanju.');
  location.href='uspeh.php?tip=obavestenje';
 }catch(err){poruka.textContent=err.message||'Greška.';}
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