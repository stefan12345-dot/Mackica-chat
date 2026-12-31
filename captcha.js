const captchaCode = document.getElementById('captcha-code');
const captchaInput = document.getElementById('kod');
const captchaMessage = document.getElementById('captcha-message');
const form = document.getElementById('registration-form');
const nickInput = document.getElementById('nick');
const nickMessage = document.getElementById('nick-message');

function prikazi(element, poruka, uspeh) {
  element.textContent = poruka;
  element.className = `captcha-message ${uspeh ? 'success' : 'error'}`;
}

function createCaptchaCode() {
  captchaCode.textContent = String(Math.floor(10000 + Math.random() * 90000));
  captchaInput.value = '';
}

async function checkNick() {
  const nick = nickInput.value.trim();
  if (!nick) { nickMessage.textContent = ''; return; }
  try {
    const odgovor = await fetch(`/api/nick?nick=${encodeURIComponent(nick)}`);
    const podaci = await odgovor.json();
    if (nick !== nickInput.value.trim()) return;
    prikazi(nickMessage, podaci.poruka || podaci.greska, podaci.slobodan);
  } catch {
    prikazi(nickMessage, 'Server nije dostupan.', false);
  }
}

async function register(event) {
  event.preventDefault();

  if (captchaInput.value.trim() !== captchaCode.textContent) {
    prikazi(captchaMessage, 'Kod nije tačan. Pokušajte ponovo.', false);
    createCaptchaCode();
    captchaInput.focus();
    return;
  }

  const dugme = form.querySelector('button[type="submit"]');
  dugme.disabled = true;
  try {
    const odgovor = await fetch('/api/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.fromEntries(new FormData(form))),
    });
    const podaci = await odgovor.json();
    if (!odgovor.ok) throw new Error(podaci.greska);

    form.reset();
    nickMessage.textContent = '';
    prikazi(captchaMessage, `Uspešna registracija, ${podaci.nick}! Vaš ID je ${podaci.id}. Zapamtite ga, možete se prijaviti i sa njim.`, true);
  } catch (err) {
    prikazi(captchaMessage, err.message, false);
  } finally {
    dugme.disabled = false;
    createCaptchaCode();
  }
}

createCaptchaCode();
nickInput.addEventListener('change', checkNick);
form.addEventListener('submit', register);