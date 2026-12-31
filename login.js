const loginForm = document.getElementById('login-form');
const loginMessage = document.getElementById('login-message');

loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  loginMessage.className = 'captcha-message';
  loginMessage.textContent = 'Proveravam...';

  try {
    const odgovor = await fetch('/api.php?action=login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        nickIliId: document.getElementById('nick-id').value,
        password: document.getElementById('password').value,
      }),
    });
    const podaci = await odgovor.json();
    if (!odgovor.ok) throw new Error(podaci.greska);

    sessionStorage.setItem('mackicaNick', podaci.nick);
    sessionStorage.setItem('mackicaPol', podaci.pol);
    sessionStorage.setItem('mackicaId', String(podaci.id));
    sessionStorage.setItem('mackicaToken', podaci.token);
    window.location.href = 'pocetna.php';
  } catch (err) {
    loginMessage.textContent = err.message;
    loginMessage.className = 'captcha-message error';
  }
});