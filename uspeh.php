<?php session_start(); ?>
<!doctype html>
<html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Uspešno - Mackica Chat</title><link rel="stylesheet" href="css.css"></head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>"><main class="mackica-panel" style="text-align:center">
<div><button type="button" onclick="location.href='pocetna.php'">Početna</button> <button type="button" onclick="location.href='inbox.php'">Inbox</button> <button type="button" onclick="location.href='obavestenja.php'">Obaveštenja</button></div>
<h1>Uspešno!</h1><p id="poruka">Radnja je uspešno izvršena.</p>
<p><button id="nastavi" type="button">Nastavi</button></p>
</main>
<script>
const tip=new URLSearchParams(location.search).get('tip');
const poruke={
 poruka:['Poruka je uspešno poslata.','inbox.php','Nazad u sanduče'],
 odgovor:['Odgovor je uspešno poslat.','inbox.php','Nazad u sanduče'],
 obavestenje:['Obaveštenje je uspešno objavljeno.','obavestenja.php','Pogledaj obaveštenja'],
 registracija:['Registracija je uspešno završena.','index.php','Idi na prijavu'],
 prijava:['Uspešno ste se prijavili.','pocetna.php','Idi na početnu']
};
const podatak=poruke[tip]||['Radnja je uspešno izvršena.','pocetna.php','Nastavi'];
document.getElementById('poruka').textContent=podatak[0];
document.getElementById('nastavi').onclick=()=>location.href=podatak[1];
document.getElementById('nastavi').textContent=podatak[2];
</script><script>
(function(){
 const token=sessionStorage.getItem('mackicaToken');
 if(!token)return;
 const ping=()=>fetch('/api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+token}}).catch(()=>{});
 ping();setInterval(ping,15000);
})();
</script>
</body></html>