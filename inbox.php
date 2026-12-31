<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inbox - Mackica Chat</title><link rel="stylesheet" href="css.css"></head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
<script id="mackica-auth-guard">
if (!sessionStorage.getItem('mackicaToken')) {
  location.replace('index.php');
}
</script><main class="mackica-panel"><div style="text-align:center"><button type="button" onclick="location.href='pocetna.php'">Početna</button> <button type="button" onclick="location.href='obavestenja.php'">Obaveštenja</button></div><h1>Inbox - sanduče</h1><p><button type="button" onclick="location.href='novaporuka.php'">Napiši poruku</button> <button type="button" onclick="location.href='fotopismo.php'">Foto pismo</button></p><div id="lista-pisama">Učitavanje sandučeta...</div></main>
<script>
const token=sessionStorage.getItem('mackicaToken'),uid=Number(sessionStorage.getItem('mackicaId')),lista=document.getElementById('lista-pisama');
function datum(v){return v?new Date(String(v).replace(' ','T')+'Z').toLocaleString('sr-RS'):'—'}
async function ucitaj(){
 if(!token){lista.textContent='Prijavite se da biste otvorili sanduče.';return;}
 const r=await fetch('/api.php?action=inbox',{headers:{Authorization:'Bearer '+token}}),d=await r.json();
 if(!r.ok){lista.textContent=d.greska||'Greška pri učitavanju.';return;}
 const poruke=d.poruke||[];
 const id=new URLSearchParams(location.search).get('id');
 if(!id){
  const oznacavanje=await fetch('/api.php?action=inbox_read_all',{method:'POST',headers:{Authorization:'Bearer '+token},cache:'no-store'});
  const rezultat=await oznacavanje.json();
  if(!oznacavanje.ok || !rezultat.uspesno) throw new Error(rezultat.greska||'Poruke nisu označene kao pročitane.');
  poruke.forEach(x=>{if(Number(x.recipient_id)===uid)x.read_at=x.read_at||'read';});
 }
 if(!poruke.length){lista.textContent='Sanduče je prazno.';return;}
 if(id){
  const vlasnik=uid===1;
  const x=poruke.find(p=>String(p.id)===id && (vlasnik || Number(p.recipient_id)===uid || Number(p.sender_id)===uid));
  if(!x){lista.textContent='Poruka nije pronađena.';return;}
  const dolazna=Number(x.recipient_id)===uid;
  const kome=dolazna?Number(x.sender_id):Number(x.recipient_id);
  if(dolazna&&!x.read_at) await fetch('/api.php?action=inbox_read&id='+encodeURIComponent(id),{method:'POST',headers:{Authorization:'Bearer '+token}});
  const naslov=document.createElement('p');
  naslov.textContent=vlasnik
   ? 'Od: '+x.sender_nick+' (ID '+x.sender_id+')  →  Za: '+(x.recipient_nick||x.recipient_id)+' (ID '+x.recipient_id+')'
   : (dolazna?'Od: ':'Za: ')+x.sender_nick+(dolazna?' (ID '+x.sender_id+')':'');
  const meta=document.createElement('p');meta.textContent=datum(x.created_at);
  const tekst=document.createElement('div');
  if(typeof x.body==='string' && x.body.startsWith('MACKICA_PHOTO:data:image/')){
   const slika=document.createElement('img');slika.src=x.body.slice('MACKICA_PHOTO:'.length);slika.alt='Foto pismo';slika.style.maxWidth='100%';slika.style.maxHeight='600px';slika.style.height='auto';slika.style.border='1px solid #b69a72';tekst.append(slika);
   if(Number(x.sender_id)===uid){
    const javno=document.createElement('p');
    const oznaka=document.createElement('input');oznaka.type='checkbox';oznaka.checked=Number(x.is_public)===1;oznaka.id='foto-javno';oznaka.style.width='auto';oznaka.style.marginRight='6px';
    const opis=document.createElement('label');opis.htmlFor='foto-javno';opis.textContent='Prikaži ovu fotografiju na početnoj stranici';
    const statusJavno=document.createElement('small');statusJavno.style.display='block';statusJavno.textContent=oznaka.checked?'Fotografija je javna.':'Fotografija je privatna.';
    oznaka.addEventListener('change',async()=>{
     oznaka.disabled=true;
     try{
      const odgovor=await fetch('/api.php?action=photo_visibility',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({id:Number(x.id),javno:oznaka.checked})});
      const podaci=await odgovor.json();if(!odgovor.ok)throw new Error(podaci.greska||'Čuvanje nije uspelo.');
      x.is_public=oznaka.checked?1:0;statusJavno.textContent=oznaka.checked?'Fotografija je javna.':'Fotografija je privatna.';
     }catch(err){oznaka.checked=!oznaka.checked;statusJavno.textContent=err.message||'Greška pri čuvanju.';}
     finally{oznaka.disabled=false;}
    });
    javno.append(oznaka,opis,statusJavno);tekst.append(javno);
   }
  }else{tekst.style.whiteSpace='pre-wrap';tekst.textContent=x.body;}
  const nazad=document.createElement('p');const link=document.createElement('button');link.type='button';link.textContent='← Nazad u sanduče';link.onclick=()=>location.href='inbox.php';nazad.append(link);
  if(vlasnik){
   const obrisi=document.createElement('button');obrisi.type='button';obrisi.textContent='Obriši ovu poruku';obrisi.style.marginLeft='8px';
   obrisi.addEventListener('click',async()=>{
    if(!confirm('Da li sigurno želiš trajno da obrišeš ovu poruku?'))return;
    obrisi.disabled=true;
    try{
     const del=await fetch('/api.php?action=inbox_delete',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({id:Number(x.id)})});
     const podaci=await del.json();if(!del.ok)throw new Error(podaci.greska||'Brisanje nije uspelo.');
     location.href='inbox.php';
    }catch(err){alert(err.message||'Greška pri brisanju.');obrisi.disabled=false;}
   });
   nazad.append(obrisi);
  }
  const forma=document.createElement('form');forma.style.marginTop='18px';
  const label=document.createElement('label');label.phpFor='brzi-odgovor';label.textContent='Brzi odgovor:';
  const input=document.createElement('input');input.id='brzi-odgovor';input.type='text';input.maxLength=5000;input.placeholder='Napiši odgovor...';input.required=true;input.style.width='min(100%,500px)';
  const dugme=document.createElement('button');dugme.type='submit';dugme.textContent='Pošalji odgovor';
  const status=document.createElement('p');status.setAttribute('aria-live','polite');
  forma.append(label,document.createElement('br'),input,dugme,status);
  forma.addEventListener('submit',async e=>{
   e.preventDefault();dugme.disabled=true;status.textContent='Slanje...';
   try{
    const odgovor=await fetch('/api.php?action=inbox_create',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({kome:String(kome),poruka:input.value})});
    const podaci=await odgovor.json();if(!odgovor.ok)throw new Error(podaci.greska||'Greška pri slanju odgovora.');
    location.href='uspeh.php?tip=odgovor';
   }catch(err){status.textContent=err.message||'Greška pri slanju.';dugme.disabled=false;}
  });
  lista.replaceChildren(nazad,naslov,meta,tekst,forma);
  return;
 }
 lista.replaceChildren();
 poruke.forEach(x=>{
  const dolazna=Number(x.recipient_id)===uid;
  const link=document.createElement('p');const a=document.createElement('button');a.type='button';
  a.textContent=d.vlasnik
   ? 'Od: '+x.sender_nick+' (ID '+x.sender_id+') → Za: '+(x.recipient_nick||x.recipient_id)+' (ID '+x.recipient_id+') — '+datum(x.created_at)
   : (dolazna?'Od: '+x.sender_nick:'Za: '+x.sender_nick)+' — '+datum(x.created_at);
  a.onclick=()=>location.href='inbox.php?id='+encodeURIComponent(x.id);
  link.append(a);
  if(dolazna&&!x.read_at){const neu=document.createElement('small');neu.textContent=' NEW';neu.style.color='red';neu.style.fontSize='9px';link.append(neu);}
  lista.append(link);
 });
}
ucitaj().catch(err=>{lista.textContent='Greška: '+(err.message||'Nije moguće označiti poruke kao pročitane.');});
</script><script>
(function(){
 const token=sessionStorage.getItem('mackicaToken');
 if(!token)return;
 const ping=()=>fetch('/api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+token}}).catch(()=>{});
 ping();setInterval(ping,15000);
})();
</script>
</body></html>