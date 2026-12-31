<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="sr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Foto pismo - Mackica Chat</title>
<link rel="stylesheet" href="css.css">
</head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script id="mackica-auth-guard">
if (!sessionStorage.getItem('mackicaToken')) location.replace('index.php');
</script>
<main class="mackica-panel">
<div style="text-align:center">
<button type="button" onclick="location.href='pocetna.php'">Početna</button>
<button type="button" onclick="location.href='inbox.php'">Nazad u sanduče</button>
</div>
<h1>Pošalji foto pismo</h1>
<p>Unesi nick ili ID osobe kojoj šalješ fotografiju.</p>
<form id="foto-pismo-form">
<label for="foto-primaoc">Nick ili ID primaoca</label>
<input id="foto-primaoc" type="text" autocomplete="off" placeholder="Unesi nick ili ID" required>
<label for="foto-datoteka">Izaberi fotografiju (JPG, PNG, GIF ili WEBP; do 1 MB)</label>
<input id="foto-datoteka" type="file" accept="image/jpeg,image/png,image/gif,image/webp" required>
<p id="foto-pregled"></p>
<button type="submit">Pošalji foto pismo</button>
<button type="button" onclick="location.href='inbox.php'">Otkaži</button>
<p id="foto-status" aria-live="polite"></p>
</form>
</main>
<script>
const token=sessionStorage.getItem('mackicaToken');
const fotoForma=document.getElementById('foto-pismo-form');
const fotoStatus=document.getElementById('foto-status');
const fotoDatoteka=document.getElementById('foto-datoteka');
fotoDatoteka.addEventListener('change',()=>{
 const file=fotoDatoteka.files[0],pregled=document.getElementById('foto-pregled');
 pregled.replaceChildren();
 if(!file)return;
 if(file.size>1024*1024){fotoStatus.textContent='Slika može imati najviše 1 MB.';fotoDatoteka.value='';return;}
 if(!['image/jpeg','image/png','image/gif','image/webp'].includes(file.type)){fotoStatus.textContent='Izaberite JPG, PNG, GIF ili WEBP sliku.';fotoDatoteka.value='';return;}
 const img=document.createElement('img');img.alt='Pregled fotografije';img.style.maxWidth='220px';img.style.maxHeight='180px';img.src=URL.createObjectURL(file);pregled.append(img);fotoStatus.textContent='';
});
fotoForma.addEventListener('submit',async e=>{
 e.preventDefault();
 const file=fotoDatoteka.files[0],to=document.getElementById('foto-primaoc').value.trim(),dugme=fotoForma.querySelector('button[type="submit"]');
 if(!token){location.replace('index.php');return;}
 if(!file){fotoStatus.textContent='Izaberite fotografiju.';return;}
 if(file.size>1024*1024){fotoStatus.textContent='Slika može imati najviše 1 MB.';return;}
 if(!['image/jpeg','image/png','image/gif','image/webp'].includes(file.type)){fotoStatus.textContent='Izaberite JPG, PNG, GIF ili WEBP sliku.';return;}
 dugme.disabled=true;fotoStatus.textContent='Slanje foto pisma...';
 try{
  const slika=await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=()=>reject(new Error('Ne mogu da pročitam sliku.'));reader.readAsDataURL(file);});
  const r=await fetch('/api.php?action=inbox_photo_create',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({kome:to,slika})});
  const d=await r.json();if(!r.ok)throw new Error(d.greska||'Greška pri slanju foto pisma.');
  fotoStatus.textContent='Foto pismo je uspešno poslato!';
  fotoForma.reset();document.getElementById('foto-pregled').replaceChildren();
 }catch(err){fotoStatus.textContent=err.message||'Greška pri slanju.';}
 finally{dugme.disabled=false;}
});
</script>
<script>
(function(){const t=sessionStorage.getItem('mackicaToken');if(!t)return;const ping=()=>fetch('/api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+t}}).catch(()=>{});ping();setInterval(ping,15000);})();
</script>
</body>
</html>