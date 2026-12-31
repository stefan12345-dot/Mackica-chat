<?php
session_start();
if (empty($_SESSION['mackica_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!doctype html>
<html lang="sr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Inbox - Mackica Chat</title><link rel="stylesheet" href="css.css"></head>
<body>
<script id="mackica-auth-guard">
if (!sessionStorage.getItem('mackicaToken')) {
  location.replace('index.php');
}
</script><main class="mackica-panel"><div style="text-align:center"><button type="button" onclick="location.href='pocetna.php'">Početna</button> <button type="button" onclick="location.href='obavestenja.php'">Obaveštenja</button></div><h1>Inbox - sanduče</h1><p><button type="button" onclick="location.href='novaporuka.php'">Napiši poruku</button> <button type="button" id="foto-pismo-otvori">Foto pismo</button></p><form id="foto-pismo-form" hidden style="margin:12px 0;padding:10px;border:2px ridge #b69a72;background:#fff8e8"><label for="foto-primaoc">Nick ili ID primaoca</label><input id="foto-primaoc" autocomplete="off" placeholder="Unesi nick ili ID" required><label for="foto-datoteka">Izaberi fotografiju (JPG, PNG, GIF ili WEBP; do 1 MB)</label><input id="foto-datoteka" type="file" accept="image/jpeg,image/png,image/gif,image/webp" required><p id="foto-pregled"></p><button type="submit">Pošalji foto pismo</button> <button type="button" id="foto-pismo-otkazi">Otkaži</button><p id="foto-status" aria-live="polite"></p></form><div id="lista-pisama">Učitavanje sandučeta...</div></main>
<script>
const token=sessionStorage.getItem('mackicaToken'),uid=Number(sessionStorage.getItem('mackicaId')),lista=document.getElementById('lista-pisama');
function datum(v){return v?new Date(String(v).replace(' ','T')+'Z').toLocaleString('sr-RS'):'—'}
const fotoForma=document.getElementById('foto-pismo-form'),fotoStatus=document.getElementById('foto-status'),fotoDatoteka=document.getElementById('foto-datoteka');
document.getElementById('foto-pismo-otvori').addEventListener('click',()=>{fotoForma.hidden=!fotoForma.hidden;});
document.getElementById('foto-pismo-otkazi').addEventListener('click',()=>{fotoForma.reset();fotoStatus.textContent='';document.getElementById('foto-pregled').replaceChildren();fotoForma.hidden=true;});
fotoDatoteka.addEventListener('change',()=>{
 const file=fotoDatoteka.files[0],pregled=document.getElementById('foto-pregled');pregled.replaceChildren();
 if(!file)return;
 if(file.size>1024*1024){fotoStatus.textContent='Slika može imati najviše 1 MB.';fotoDatoteka.value='';return;}
 const img=document.createElement('img');img.alt='Pregled fotografije';img.style.maxWidth='180px';img.style.maxHeight='140px';img.src=URL.createObjectURL(file);pregled.append(img);fotoStatus.textContent='';
});
fotoForma.addEventListener('submit',async e=>{
 e.preventDefault();fotoStatus.textContent='Slanje foto pisma...';
 const file=fotoDatoteka.files[0],to=document.getElementById('foto-primaoc').value.trim(),dugme=fotoForma.querySelector('button[type="submit"]');
 if(!file){fotoStatus.textContent='Izaberite fotografiju.';return;}
 if(file.size>1024*1024){fotoStatus.textContent='Slika može imati najviše 1 MB.';return;}
 dugme.disabled=true;
 try{
  const slika=await new Promise((resolve,reject)=>{const reader=new FileReader();reader.onload=()=>resolve(reader.result);reader.onerror=()=>reject(new Error('Ne mogu da pročitam sliku.'));reader.readAsDataURL(file);});
  const r=await fetch('/api.php?action=inbox_photo_create',{method:'POST',headers:{'Content-Type':'application/json',Authorization:'Bearer '+token},body:JSON.stringify({kome:to,slika})});
  const d=await r.json();if(!r.ok)throw new Error(d.greska||'Greška pri slanju foto pisma.');
  fotoStatus.textContent='Foto pismo je poslato!';fotoForma.reset();document.getElementById('foto-pregled').replaceChildren();
  setTimeout(()=>{fotoForma.hidden=true;fotoStatus.textContent='';},1200);
  await ucitaj();
 }catch(err){fotoStatus.textContent=err.message||'Greška pri slanju.';}
 finally{dugme.disabled=false;}
});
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
  const x=poruke.find(p=>String(p.id)===id && (Number(p.recipient_id)===uid || Number(p.sender_id)===uid));
  if(!x){lista.textContent='Poruka nije pronađena.';return;}
  const dolazna=Number(x.recipient_id)===uid;
  const kome=dolazna?Number(x.sender_id):Number(x.recipient_id);
  if(dolazna&&!x.read_at) await fetch('/api.php?action=inbox_read&id='+encodeURIComponent(id),{method:'POST',headers:{Authorization:'Bearer '+token}});
  const naslov=document.createElement('p');naslov.textContent=(dolazna?'Od: ':'Za: ')+x.sender_nick+(dolazna?' (ID '+x.sender_id+')':'');
  const meta=document.createElement('p');meta.textContent=datum(x.created_at);
  const tekst=document.createElement('div');
  if(typeof x.body==='string' && x.body.startsWith('MACKICA_PHOTO:data:image/')){
   const slika=document.createElement('img');slika.src=x.body.slice('MACKICA_PHOTO:'.length);slika.alt='Foto pismo';slika.style.maxWidth='100%';slika.style.maxHeight='600px';slika.style.height='auto';slika.style.border='1px solid #b69a72';tekst.append(slika);
  }else{tekst.style.whiteSpace='pre-wrap';tekst.textContent=x.body;}
  const nazad=document.createElement('p');const link=document.createElement('button');link.type='button';link.textContent='← Nazad u sanduče';link.onclick=()=>location.href='inbox.php';nazad.append(link);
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
  a.textContent=(dolazna?'Od: '+x.sender_nick:'Za: '+x.sender_nick)+' — '+datum(x.created_at);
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