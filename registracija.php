<?php session_start(); ?>
<!doctype html>
<html lang="sr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registracija</title>
    <link rel="stylesheet" href="css.css">
</head>
<?php $mackicaTema = $_SESSION['mackica_theme'] ?? 'klasik'; $mackicaTeme = ['klasik','bombona','menta','lavanda','nebo','zalazak']; if (!in_array($mackicaTema, $mackicaTeme, true)) $mackicaTema = 'klasik'; ?>
<body class="registracija mackica-tema-<?= htmlspecialchars($mackicaTema, ENT_QUOTES, 'UTF-8') ?>">
    <div class="page2">
        <span>Za password možete koristiti sve kombinacije slova, brojeva i znakova.</span>
        <br>
        <span>Za nick možete takođe koristiti sve kombinacije slova i znakova.</span>
        <br>
        <strong>Najpre morate da dole ukucate nick da proverite da li je slobodan.</strong>
    </div>

    <br><br>

    <form id="registration-form">
    <span>#Nick</span>
    <br>
    <input type="text" id="nick" name="nick">
    <p id="nick-message" class="captcha-message" aria-live="polite"></p>

    <br><br>

    <span>#Password</span>
    <br>
    <input type="password" id="password" name="password">

    <br><br>

    <span>#Ponovi password</span>
    <br>
    <input type="password" id="password-again" name="password-again">

    <br><br>

    <span>#Vase ime</span>
    <br>
    <input type="text" id="name" name="name">

    <br><br>

    <span>#Pol</span>
    <br>
    <select class="pol" name="pol">
        <option value="">Izaberi...</option>
        <option value="muski">Muski</option>
        <option value="zenski">Zenski</option>
    </select>

    <br><br>

    <span>#Datum rodjenja</span>
    <br>
    <br> *Dan <select class="dan" name="dan">
        <option value="">Izaberi...</option>
        <option value="1">1</option><option value="2">2</option><option value="3">3</option>
        <option value="4">4</option><option value="5">5</option><option value="6">6</option>
        <option value="7">7</option><option value="8">8</option><option value="9">9</option>
        <option value="10">10</option><option value="11">11</option><option value="12">12</option>
        <option value="13">13</option><option value="14">14</option><option value="15">15</option>
        <option value="16">16</option><option value="17">17</option><option value="18">18</option>
        <option value="19">19</option><option value="20">20</option><option value="21">21</option>
        <option value="22">22</option><option value="23">23</option><option value="24">24</option>
        <option value="25">25</option><option value="26">26</option><option value="27">27</option>
        <option value="28">28</option><option value="29">29</option><option value="30">30</option>
        <option value="31">31</option>
    </select>

    <br> *Mesec <select name="mesec">
        <option value="">Izaberi...</option>
        <option value="Januar">Januar</option><option value="Februar">Februar</option>
        <option value="Mart">Mart</option><option value="April">April</option>
        <option value="Maj">Maj</option><option value="Jun">Jun</option>
        <option value="Jul">Jul</option><option value="Avgust">Avgust</option>
        <option value="Septembar">Septembar</option><option value="Oktobar">Oktobar</option>
        <option value="Novembar">Novembar</option><option value="Decembar">Decembar</option>
    </select>

    <br> *Godina <select name="godina">
        <option value="">Izaberi...</option>
        <option value="2014">2014</option><option value="2013">2013</option>
        <option value="2012">2012</option><option value="2011">2011</option>
        <option value="2010">2010</option><option value="2009">2009</option>
        <option value="2008">2008</option><option value="2007">2007</option>
        <option value="2006">2006</option><option value="2005">2005</option>
        <option value="2004">2004</option><option value="2003">2003</option>
        <option value="2002">2002</option><option value="2001">2001</option>
        <option value="2000">2000</option><option value="1999">1999</option>
        <option value="1998">1998</option><option value="1997">1997</option>
        <option value="1996">1996</option><option value="1995">1995</option>
        <option value="1994">1994</option><option value="1993">1993</option>
        <option value="1992">1992</option><option value="1991">1991</option>
        <option value="1990">1990</option><option value="1989">1989</option>
        <option value="1988">1988</option><option value="1987">1987</option>
        <option value="1986">1986</option><option value="1985">1985</option>
        <option value="1984">1984</option><option value="1983">1983</option>
        <option value="1982">1982</option><option value="1981">1981</option>
        <option value="1980">1980</option><option value="1979">1979</option>
        <option value="1978">1978</option><option value="1977">1977</option>
        <option value="1976">1976</option><option value="1975">1975</option>
        <option value="1974">1974</option><option value="1973">1973</option>
        <option value="1972">1972</option><option value="1971">1971</option>
        <option value="1970">1970</option><option value="1969">1969</option>
        <option value="1968">1968</option><option value="1967">1967</option>
        <option value="1966">1966</option><option value="1965">1965</option>
        <option value="1964">1964</option><option value="1963">1963</option>
        <option value="1962">1962</option><option value="1961">1961</option>
        <option value="1960">1960</option>
    </select>

    <br><br>

    <span>#Drzava</span>
    <br>
    <select name="drzava">
        <option value="Srbija">Srbija</option>
        <option value="Bosna">Bosna</option>
        <option value="Crna Gora">Crna Gora</option>
        <option value="Hrvatska">Hrvatska</option>
    </select>

    <br><br>

    <span>#O sebi</span>
    <br>
    <textarea id="o-sebi" name="o-sebi" placeholder="Ovde upisi..."></textarea>

    <br><br>

    <span>Sigurnosni kod:</span>
    <br>
    <strong id="captcha-code" class="captcha-code" aria-label="Sigurnosni kod"></strong>
    <br>
    <label for="kod">Unesite prikazani kod:</label>
    <br>
    <input type="text" id="kod" inputmode="numeric" autocomplete="off">
    <br><br>
    <button type="submit">Registruj se</button>
    <p id="captcha-message" class="captcha-message" aria-live="polite"></p>
    <button type="button" onclick="location.href='index.php'">Nazad na prijavu</button>
    </form>

    <script src="captcha.js"></script>
<script>
(function(){
 const token=sessionStorage.getItem('mackicaToken');
 if(!token)return;
 const ping=()=>fetch('/api.php?action=presence',{method:'POST',headers:{Authorization:'Bearer '+token}}).catch(()=>{});
 ping();setInterval(ping,15000);
})();
</script>
</body>
</html>