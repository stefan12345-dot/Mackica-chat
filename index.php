<!DOCTYPE html>
<html lang="sr">
  <head>
    <meta charset="utf-8">
    <title>/www.mackica-chat.iz.rs/</title>
    <link rel="stylesheet" href="css.css" />
  </head>
  <body>

    <br>

    <div class="page">

      www.mackica-chat.iz.rs

      
<br>

      <div class="naslov">

        <span>Zabava 24/7. Upadajte svi</span>

      </div>

     <div class="datum-i-vreme" id="currentTime">

     </div>

     <br>

<img class="linija" src="https://divljakusica.in/line1.gif">

     <br>
     
     <img class="welcome" src="https://i8.glitter-graphics.org/pub/947/947588nhoc9uceak.gif">

   <br><br>

     <img class="linija" src="https://divljakusica.in/line1.gif">

     <br><br>


     <img class="purple-smile" src="https://rajchat.org/smile/raz.gif" alt="bilbord administracije">


<br><br>

<div class="razglas" id="mackica-razglas" aria-live="polite">
  <span id="mackica-razglas-tekst">Dobro došli na Mackica Chat!</span>
</div>

<br><br>



<div class="login">

<form id="login-form">

<span>Nick ili ID: </span>

<br>

<input type="text" id="nick-id" autocomplete="username" required>

<br>

<span>Password:</span>

<br>

<input type="password" id="password" autocomplete="current-password" required>

<br><br>

<button type="submit" class="login-btn">Udji</button> <button type="button" onclick="location.href='registracija.php'">Registracija</button>

<p id="login-message" class="captcha-message" aria-live="polite"></p>
</form>

<br><br>






</div>

<br>
<div id="mackica-statistika" class="mackica-statistika">
  <strong>Članovi chata:</strong> <span id="stat-ukupno">...</span><br>
  <strong>Trenutno aktivnih:</strong> <span id="stat-aktivni">...</span><br>
  <span class="mackica-pol-stat"><img class="mackica-pol-ikona muski" src="https://rajchat.org/smile/pol_m.gif" alt=""> Muškaraca: <span id="stat-muski">...</span></span>
  &nbsp;&nbsp;
  <span class="mackica-pol-stat"><img class="mackica-pol-ikona zenski" src="https://rajchat.org/smile/pol_j.gif" alt=""> Žena: <span id="stat-zenski">...</span></span>
</div>
<br>

     </div>





  

    <script src="script.js"></script>
    <script src="login.js"></script>
  <script>
(function(){
 const token=sessionStorage.getItem('mackicaToken');
 if(!token)return;
 const ping=()=>fetch('api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+token}}).catch(()=>{});
 ping();setInterval(ping,15000);
})();
</script>
<script>
async function osveziRazglas(){
 try{
  const r=await fetch('api.php?action=razglasi',{cache:'no-store'});
  const d=await r.json();
  const tekst=document.getElementById('mackica-razglas-tekst');
  if(!r.ok || !tekst)return;
  const najnoviji=(d.razglasi||[])[0];
  tekst.textContent=najnoviji ? najnoviji.message : 'Dobro došli na Mackica Chat!';
 }catch{}
}
osveziRazglas();
setInterval(osveziRazglas,30000);
</script>
<script>
async function osveziStatistiku(){
 try{
  const r=await fetch('api.php?action=stats',{cache:'no-store'});
  const d=await r.json();if(!r.ok)return;
  document.getElementById('stat-ukupno').textContent=d.ukupno;
  document.getElementById('stat-aktivni').textContent=d.aktivni;
  document.getElementById('stat-muski').textContent=d.muski;
  document.getElementById('stat-zenski').textContent=d.zenski;
 }catch{}
}
fetch('api.php?action=setup').finally(()=>{osveziStatistiku();setInterval(osveziStatistiku,10000);});
</script>
</body>
</html>