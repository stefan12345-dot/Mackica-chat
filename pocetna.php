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
<title>Mackica Chat - Početna</title>
<link rel="stylesheet" href="css.css?v=3">
</head>
<body>
<script id="mackica-auth-guard">
if (!sessionStorage.getItem('mackicaToken')) {
  location.replace('index.php');
}
</script>
<main class="pocetna-page">
<div class="pocetna-top">www.mackicachat.iz.rs</div>

<div class="pocetna-datum" id="pocetna-datum"></div>
<div class="pocetna-praznik" id="pocetna-praznik"></div>
<img class="pocetna-linija" src="https://divljakusica.in/line1.gif" alt="">
<div class="pocetna-razglas"><marquee>Dobro došli na Mackica Chat! Lepo se provedite i upoznajte nove prijatelje.</marquee></div>
<img class="pocetna-welcome" src="https://i8.glitter-graphics.org/pub/947/947588nhoc9uceak.gif" alt="Welcome">
<div class="pocetna-pozdrav">Dobro došao/la, <span id="korisnik-nick">gost</span>!<div class="pocetna-mali-tekst">Tvoj ID: <span id="korisnik-id">—</span></div></div>

<img class="pocetna-linija" src="https://divljakusica.in/line1.gif" alt="">

<nav class="mackica-nav"><button type="button" onclick="location.href='obavestenja.php'">Obaveštenja <span class="mackica-alert" id="badge-obavestenja" hidden><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 2v10M10 16v.5" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/></svg></span></button><button type="button" onclick="location.href='inbox.php'">Inbox <span class="mackica-alert" id="badge-inbox" hidden><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M10 2v10M10 16v.5" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round"/></svg></span></button><button type="button" onclick="location.href='razglasi.php'">Razglasi</button></nav>

<img class="pocetna-linija" src="https://divljakusica.in/line1.gif" alt="">
<div class="pocetna-naslov-trake">Chat sobe</div>

<div class="pocetna-naslov-trake">Dodatne opcije</div>
<div class="pocetna-sadrzaj"><button type="button" onclick="location.href='opcije.php'">Otvori opcije</button></div>

<img class="pocetna-linija" src="https://divljakusica.in/line1.gif" alt="">
<div class="pocetna-mali-tekst">Mackica Chat</div>
</main>
<script>
const nick = sessionStorage.getItem('mackicaNick');
const id = sessionStorage.getItem('mackicaId');
if (nick) document.getElementById('korisnik-nick').textContent = nick;
if (id) document.getElementById('korisnik-id').textContent = id;

async function osveziOznake() {
  const token = sessionStorage.getItem('mackicaToken');
  if (!token) return;
  try {
    const [a, m] = await Promise.all([
      fetch('api.php?action=obavestenja', { headers: { Authorization: 'Bearer ' + token } }).then(r => r.json()),
      fetch('api.php?action=inbox', { headers: { Authorization: 'Bearer ' + token } }).then(r => r.json())
    ]);
    document.getElementById('badge-obavestenja').hidden = !(a.obavestenja || []).some(x => !Number(x.procitano));
    document.getElementById('badge-inbox').hidden = !(m.poruke || []).some(x => Number(x.recipient_id) === Number(id) && !x.read_at);
  } catch {}
}
// Oznake se osvežavaju i dok je početna otvorena, da se uklone čim se poruke pročitaju.
osveziOznake();
setInterval(osveziOznake, 5000);
window.addEventListener('pageshow', osveziOznake);

// Datum i vreme po vremenskoj zoni Srbije.
const datumElement = document.getElementById('pocetna-datum');
const praznikElement = document.getElementById('pocetna-praznik');
const formatter = new Intl.DateTimeFormat('sr-Latn-RS', {
  timeZone: 'Europe/Belgrade',
  weekday: 'long',
  day: 'numeric',
  month: 'long',
  year: 'numeric'
});
const vremeFormatter = new Intl.DateTimeFormat('sr-Latn-RS', {
  timeZone: 'Europe/Belgrade',
  hour: '2-digit',
  minute: '2-digit',
  second: '2-digit',
  hour12: false
});

function datumUSrbiji() {
  const delovi = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Europe/Belgrade',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit'
  }).formatToParts(new Date());
  const uzmi = tip => Number(delovi.find(x => x.type === tip).value);
  return { godina: uzmi('year'), mesec: uzmi('month'), dan: uzmi('day') };
}

// Računanje datuma pravoslavnog Uskrsa.
function pravoslavniUskrs(godina) {
  const a = godina % 4;
  const b = godina % 7;
  const c = godina % 19;
  const d = (19 * c + 15) % 30;
  const e = (2 * a + 4 * b - d + 34) % 7;
  const mesecJul = Math.floor((d + e + 114) / 31);
  const danJul = ((d + e + 114) % 31) + 1;
  const datum = new Date(Date.UTC(godina, mesecJul - 1, danJul));
  datum.setUTCDate(datum.getUTCDate() + (godina >= 2100 ? 14 : 13));
  return { mesec: datum.getUTCMonth() + 1, dan: datum.getUTCDate() };
}

function osveziDatumIVreme() {
  const sada = new Date();
  datumElement.textContent = formatter.format(sada) + ' • ' + vremeFormatter.format(sada);
  const { godina, mesec, dan } = datumUSrbiji();
  const uskrs = pravoslavniUskrs(godina);
  const velikiPetak = new Date(Date.UTC(godina, uskrs.mesec - 1, uskrs.dan - 2));
  const badnjiDan = new Date(Date.UTC(godina, 0, 6));
  const danPreUskrsa = new Date(Date.UTC(godina, uskrs.mesec - 1, uskrs.dan - 1));
  const velikiPetakMesec = velikiPetak.getUTCMonth() + 1;
  const velikiPetakDan = velikiPetak.getUTCDate();
  const badnjiDanMesec = badnjiDan.getUTCMonth() + 1;
  const badnjiDanBroj = badnjiDan.getUTCDate();
  const subotaUskrsMesec = danPreUskrsa.getUTCMonth() + 1;
  const subotaUskrsDan = danPreUskrsa.getUTCDate();

  let cestitka = '';
  if (mesec === 1 && dan === 1) cestitka = '🎉 Srećna Nova godina!';
  else if (mesec === 1 && dan === 6) cestitka = '🕯️ Srećno Badnje veče!';
  else if (mesec === 1 && dan === 7) cestitka = '🎄 Srećan Božić! Hristos se rodi!';
  else if (mesec === 2 && (dan === 15 || dan === 16)) cestitka = '🇷🇸 Srećan Dan državnosti Srbije!';
  else if (mesec === 3 && dan === 8) cestitka = '🌷 Srećan 8. mart!';
  else if (mesec === 5 && dan === 1) cestitka = '🌼 Srećan Praznik rada!';
  else if (mesec === velikiPetakMesec && dan === velikiPetakDan) cestitka = '🕯️ Miran i blagosloven Veliki petak.';
  else if (mesec === subotaUskrsMesec && dan === subotaUskrsDan) cestitka = '🐣 Srećnu Vaskršnju subotu!';
  else if (mesec === uskrs.mesec && dan === uskrs.dan) cestitka = '🐣 Hristos vaskrse! Srećan Uskrs!';
  else if (mesec === uskrs.mesec && dan === uskrs.dan + 1) cestitka = '🐣 Srećan drugi dan Uskrsa!';
  praznikElement.textContent = cestitka;
}
osveziDatumIVreme();
setInterval(osveziDatumIVreme, 1000);

// Učitaj sačuvanu temu za prijavljenog korisnika.
const tokenTeme = sessionStorage.getItem('mackicaToken');
const dostupneTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak'];
function primeniTemu(tema) {
  document.body.classList.remove(...dostupneTeme.map(x => 'mackica-tema-' + x));
  document.body.classList.add('mackica-tema-' + (dostupneTeme.includes(tema) ? tema : 'klasik'));
}
if (tokenTeme) {
  fetch('api.php?action=tema_get', {headers:{Authorization:'Bearer '+tokenTeme}})
    .then(r=>r.json()).then(d=>primeniTemu(d.tema)).catch(()=>primeniTemu('klasik'));
}
</script>
<script>
(function(){
 const token=sessionStorage.getItem('mackicaToken');
 if(!token)return;
 const ping=()=>fetch('api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+token}}).catch(()=>{});
 ping();setInterval(ping,15000);
})();
</script>
</body>
</html>