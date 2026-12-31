<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Obaveštenja - Mackica Chat</title><link rel="stylesheet" href="css.css"></head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script id="mackica-auth-guard">
if (!sessionStorage.getItem('mackicaToken')) {
  location.replace('index.php');
}
</script><main class="mackica-panel"><div style="text-align:center"><button type="button" onclick="location.href='pocetna.php'">Početna</button> <button type="button" onclick="location.href='inbox.php'">Inbox</button></div><h1>Obaveštenja chata</h1><div id="lista-obavestenja">Učitavanje...</div>
<p id="owner-form" hidden><button type="button" onclick="location.href='novoobavestenje.php'">Napiši novo obaveštenje</button></p></main>
<script>
const token=sessionStorage.getItem('mackicaToken'),uid=Number(sessionStorage.getItem('mackicaId'));
const lista=document.getElementById('lista-obavestenja');
function datum(v){return v?new Date(String(v).replace(' ','T')+'Z').toLocaleString('sr-RS'):'—'}
async function ucitaj(){
 if(!token){lista.textContent='Prijavite se da biste videli obaveštenja.';return;}
 const r=await fetch('/api.php?action=obavestenja',{headers:{Authorization:'Bearer '+token}});const d=await r.json();
 if(!r.ok){lista.textContent=d.greska||'Greška pri učitavanju.';return;}
 const id=new URLSearchParams(location.search).get('id'),stavke=d.obavestenja||[];
 if(!id){
  const oznacavanje=await fetch('/api.php?action=obavestenja_read_all',{method:'POST',headers:{Authorization:'Bearer '+token},cache:'no-store'});
  const rezultat=await oznacavanje.json();
  if(!oznacavanje.ok || !rezultat.uspesno) throw new Error(rezultat.greska||'Obaveštenja nisu označena kao pročitana.');
  stavke.forEach(x=>x.procitano=1);
 }
 if(id){
  const x=stavke.find(o=>String(o.id)===id);
  if(!x){lista.textContent='Obaveštenje nije pronađeno.';return;}
  await fetch('/api.php?action=obavestenja_read&id='+encodeURIComponent(id),{method:'POST',headers:{Authorization:'Bearer '+token}});
  const nazad=document.createElement('p'),a=document.createElement('button');a.type='button';a.textContent='← Nazad na obaveštenja';a.onclick=()=>location.href='obavestenja.php';nazad.append(a);
  const h=document.createElement('h2');h.textContent=x.title;
  const meta=document.createElement('p');meta.textContent='Objavio/la: '+x.author_nick+' • '+datum(x.created_at);
  const body=document.createElement('p');body.style.whiteSpace='pre-wrap';body.textContent=x.body;
  lista.replaceChildren(nazad,h,meta,body);
 }else if(!stavke.length){lista.textContent='Trenutno nema objavljenih obaveštenja.';}
 else{lista.replaceChildren();stavke.forEach(x=>{const p=document.createElement('p'),a=document.createElement('button');a.type='button';a.onclick=()=>location.href='obavestenja.php?id='+encodeURIComponent(x.id);a.textContent=x.title;p.append(a);if(!Number(x.procitano)){const neu=document.createElement('small');neu.textContent=' NEW';neu.style.color='red';neu.style.fontSize='9px';p.append(neu);}lista.append(p);});}
}
if(uid===1)document.getElementById('owner-form').hidden=false;
ucitaj().catch(err=>{lista.textContent='Greška: '+(err.message||'Nije moguće označiti obaveštenja kao pročitana.');});
</script><script>
(function(){
 const token=sessionStorage.getItem('mackicaToken');
 if(!token)return;
 const ping=()=>fetch('/api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+token}}).catch(()=>{});
 ping();setInterval(ping,15000);
})();
</script>
</body></html>