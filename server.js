const path = require('node:path');
const crypto = require('node:crypto');
const { promisify } = require('node:util');
const express = require('express');

try { process.loadEnvFile(path.join(__dirname, '.env')); } catch { /* .env nije obavezan */ }

const scrypt = promisify(crypto.scrypt);

// Za Turso se koristi web klijent (radi preko HTTPS, bez native dodataka).
// Bez Turso podataka koristi se lokalni fajl local.db
const { createClient } = process.env.TURSO_DATABASE_URL
  ? require('@libsql/client/web')
  : require('@libsql/client');
const db = createClient({
  url: process.env.TURSO_DATABASE_URL || `file:${path.join(__dirname, 'local.db')}`,
  authToken: process.env.TURSO_AUTH_TOKEN,
});

const app = express();
app.use(express.json({ limit: '10kb' }));
// Na Render-u je server iza proxy-ja, pa se IP posetioca čita iz zaglavlja
if (process.env.RENDER) app.set('trust proxy', 1);

// Samo ovi fajlovi su javni (server.js, .env i baza se ne smeju videti)
const javniFajlovi = ['index.html', 'registracija.html', 'pocetna.html', 'css.css', 'script.js', 'captcha.js', 'login.js'];
app.get('/', (req, res) => res.sendFile(path.join(__dirname, 'index.html')));
for (const fajl of javniFajlovi) {
  app.get(`/${fajl}`, (req, res) => res.sendFile(path.join(__dirname, fajl)));
}

// Ograničenje pokušaja po IP adresi (protiv pogađanja passworda i spama)
const pokusaji = new Map();
function ogranici(naziv, max, trajanjeMs) {
  return (req, res, next) => {
    const kljuc = `${naziv}:${req.ip}`;
    const sada = Date.now();
    let stavka = pokusaji.get(kljuc);
    if (!stavka || sada > stavka.istice) stavka = { broj: 0, istice: sada + trajanjeMs };
    stavka.broj += 1;
    pokusaji.set(kljuc, stavka);
    if (stavka.broj > max) {
      return res.status(429).json({ greska: 'Previše pokušaja. Sačekajte malo.' });
    }
    next();
  };
}

const tekst = (v) => (typeof v === 'string' ? v.trim() : '');
const nickKljuc = (nick) => nick.normalize('NFC').toLowerCase();

function proveriNick(nick) {
  if (nick.length < 2 || nick.length > 20) return 'Nick mora imati od 2 do 20 znakova.';
  if (/^\d+$/.test(nick)) return 'Nick ne može biti samo broj (brojevi su rezervisani za ID).';
  return null;
}

async function hesiraj(password, salt) {
  return (await scrypt(password, salt, 64)).toString('hex');
}

const meseci = ['Januar', 'Februar', 'Mart', 'April', 'Maj', 'Jun', 'Jul',
  'Avgust', 'Septembar', 'Oktobar', 'Novembar', 'Decembar'];
const drzave = ['Srbija', 'Bosna', 'Crna Gora', 'Hrvatska'];

app.get('/api/nick', ogranici('nick', 60, 60_000), async (req, res) => {
  const nick = tekst(req.query.nick);
  const greska = proveriNick(nick);
  if (greska) return res.json({ slobodan: false, poruka: greska });

  const r = await db.execute({ sql: 'SELECT 1 FROM users WHERE nick_key = ?', args: [nickKljuc(nick)] });
  const slobodan = r.rows.length === 0;
  res.json({ slobodan, poruka: slobodan ? 'Nick je slobodan.' : 'Nick je zauzet.' });
});

app.post('/api/register', ogranici('register', 10, 60 * 60_000), async (req, res) => {
  const b = req.body || {};
  const nick = tekst(b.nick);
  const password = typeof b.password === 'string' ? b.password : '';
  const ime = tekst(b.name);
  const oSebi = tekst(b['o-sebi']);
  const dan = Number(b.dan);
  const mesec = meseci.indexOf(b.mesec);
  const godina = Number(b.godina);
  const odbij = (greska) => res.status(400).json({ greska });

  const greskaNick = proveriNick(nick);
  if (greskaNick) return odbij(greskaNick);
  if (password.length < 6 || password.length > 100) return odbij('Password mora imati od 6 do 100 znakova.');
  if (password !== b['password-again']) return odbij('Passwordi se ne poklapaju.');
  if (!ime || ime.length > 50) return odbij('Upišite ime (najviše 50 znakova).');
  if (!['muski', 'zenski'].includes(b.pol)) return odbij('Izaberite pol.');

  const datum = new Date(Date.UTC(godina, mesec, dan));
  if (mesec < 0 || godina < 1960 || godina > 2014 || datum.getUTCDate() !== dan || datum.getUTCMonth() !== mesec) {
    return odbij('Izaberite ispravan datum rođenja.');
  }
  if (!drzave.includes(b.drzava)) return odbij('Izaberite državu.');
  if (oSebi.length > 500) return odbij('Polje "O sebi" može imati najviše 500 znakova.');

  const salt = crypto.randomBytes(16).toString('hex');
  const hash = await hesiraj(password, salt);

  try {
    const r = await db.execute({
      sql: `INSERT INTO users (nick, nick_key, password_hash, salt, ime, pol, datum_rodjenja, drzava, o_sebi)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) RETURNING id`,
      args: [nick, nickKljuc(nick), hash, salt, ime, b.pol, datum.toISOString().slice(0, 10), b.drzava, oSebi],
    });
    res.status(201).json({ id: Number(r.rows[0].id), nick });
  } catch (err) {
    if (String(err.message).includes('UNIQUE')) return res.status(409).json({ greska: 'Nick je zauzet.' });
    throw err;
  }
});

app.post('/api/login', ogranici('login', 10, 5 * 60_000), async (req, res) => {
  const unos = tekst(req.body?.nickIliId);
  const password = typeof req.body?.password === 'string' ? req.body.password : '';
  if (!unos || !password || password.length > 100) {
    return res.status(400).json({ greska: 'Upišite nick ili ID i password.' });
  }

  // Samo cifre = ID, sve ostalo = nick
  const poId = /^\d+$/.test(unos);
  const r = await db.execute({
    sql: `SELECT id, nick, password_hash, salt FROM users WHERE ${poId ? 'id' : 'nick_key'} = ?`,
    args: [poId ? Number(unos) : nickKljuc(unos)],
  });
  const korisnik = r.rows[0];

  const ispravan = korisnik && crypto.timingSafeEqual(
    Buffer.from(await hesiraj(password, korisnik.salt), 'hex'),
    Buffer.from(korisnik.password_hash, 'hex'),
  );
  if (!ispravan) return res.status(401).json({ greska: 'Pogrešan nick/ID ili password.' });

  res.json({ id: Number(korisnik.id), nick: korisnik.nick });
});

app.use((err, req, res, next) => {
  console.error(err);
  res.status(err.status || 500).json({ greska: 'Greška na serveru. Pokušajte ponovo.' });
});

async function start() {
  await db.execute(`CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nick TEXT NOT NULL,
    nick_key TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    salt TEXT NOT NULL,
    ime TEXT NOT NULL,
    pol TEXT NOT NULL,
    datum_rodjenja TEXT NOT NULL,
    drzava TEXT NOT NULL,
    o_sebi TEXT,
    napravljen TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  )`);
  const port = process.env.PORT || 3000;
  app.listen(port, () => console.log(`Server radi na http://localhost:${port}`));
}

start().catch((err) => { console.error(err); process.exit(1); });