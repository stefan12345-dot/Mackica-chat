<?php
session_start();
if (empty($_SESSION['mackica_id'])) { header('Location: index.php'); exit; }
?>
<!DOCTYPE html>
<html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Mackica Chat - Teme</title><link rel="stylesheet" href="css.css?v=4"></head>
<body><script>if(!sessionStorage.getItem('mackicaToken'))location.replace('index.php');</script>
<main class="mackica-panel">
<h1>Teme izgleda</h1>
<p>Izaberi svoju omiljenu retro temu. Izbor se čuva na tvom nalogu.</p>
<div class="teme-lista">
<button class="tema-opcija" type="button" data-theme="klasik">Papirna Mackica<small>Topla krem retro</small></button>
<button class="tema-opcija" type="button" data-theme="bombona">Pink bombona<small>Slatka roze</small></button>
<button class="tema-opcija" type="button" data-theme="menta">Menta klub<small>Sveža zelena</small></button>
<button class="tema-opcija" type="button" data-theme="lavanda">Lavanda snovi<small>Ljubičasta pastelna</small></button>
<button class="tema-opcija" type="button" data-theme="nebo">Plavo nebo<small>Stari web plavi ton</small></button>
<button class="tema-opcija" type="button" data-theme="zalazak">Letnji zalazak<small>Breskvasta retro</small></button>
</div>
<p id="tema-status" class="razglas-poruka" aria-live="polite"></p>
<div class="pocetna-sadrzaj"><button type="button" onclick="location.href='opcije.php'">Nazad na opcije</button> <button type="button" onclick="location.href='pocetna.php'">Početna</button></div>
</main>
<script>
const token=sessionStorage.getItem('mackicaToken');
const nazivi=['klasik','bombona','menta','lavanda','nebo','zalazak'];
function primeni(tema){
 document.body.classList.remove(...nazivi.map(x=>'mackica-tema-'+x));
 document.body.classList.add('mackica-tema-'+tema);
 document.querySelectorAll('.tema-opcija').forEach(b=>b.classList.toggle('izabrana',b.dataset.theme===tema));
}
async function ucitaj(){
 try{const r=await fetch('api.php?action=tema_get',{headers:{Authorization:'Bearer '+token}});const d=await r.json();primeni(nazivi.includes(d.tema)?d.tema:'klasik');}
 catch{primeni('klasik');}
}
document.querySelectorAll('.tema-opcija').forEach(b=>b.addEventListener('click',async()=>{
 const tema=b.dataset.theme; primeni(tema);
 const status=document.getElementById('tema-status'); status.textContent='Čuvam temu...';
 try{
  const r=await fetch('api.php?action=tema_set',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({tema})});
  const d=await r.json(); if(!r.ok)throw new Error(d.greska||'Greška pri čuvanju.');
  status.textContent='Tema je sačuvana!';
 }catch(e){status.textContent=e.message;}
}));
ucitaj();
</script></body></html>