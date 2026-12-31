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
const sesije = new Map();
function korisnikIzZahteva(req) {
  const token = (req.headers.authorization || '').replace(/^Bearer\s+/i, '');
  return token ? sesije.get(token) : null;
}
function traziPrijavu(req, res, next) {
  const korisnik = korisnikIzZahteva(req);
  if (!korisnik) return res.status(401).json({ greska: 'Prijavite se ponovo.' });
  req.korisnik = korisnik;
  next();
}
app.use(express.json({ limit: '10kb' }));
// Na Render-u je server iza proxy-ja, pa se IP posetioca čita iz zaglavlja
if (process.env.RENDER) app.set('trust proxy', 1);

// Samo ovi fajlovi su javni (server.js, .env i baza se ne smeju videti)
const javniFajlovi = ['index.html', 'registracija.html', 'pocetna.html', 'obavestenja.html', 'inbox.html', 'novaporuka.html', 'novoobavestenje.html', 'uspeh.html', 'css.css', 'script.js', 'captcha.js', 'login.js'];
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
    const noviId = Number(r.rows[0].id);
    await db.execute({
      sql: 'INSERT INTO inbox_messages (sender_id, sender_nick, recipient_id, body) VALUES (1, ?, ?, ?)',
      args: ['Stefan', noviId, 'Dobrodosli na www.mackicachat.iz.rs. Uzivajte u chatovima i ostalim igrama. Ukoliko bude nekih nedoumica, slobodno odgovorite na ovu poruku sta imate.'],
    });
    res.status(201).json({ id: noviId, nick });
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

  const token = crypto.randomBytes(32).toString('hex');
  sesije.set(token, { id: Number(korisnik.id), nick: korisnik.nick });
  res.json({ id: Number(korisnik.id), nick: korisnik.nick, token });
});


app.get('/api/obavestenja', traziPrijavu, async (req, res) => {
  const r = await db.execute({ sql: `SELECT a.id, a.title, a.body, a.created_at, a.author_nick,
    CASE WHEN ar.user_id IS NULL THEN 0 ELSE 1 END AS procitano
    FROM announcements a
    LEFT JOIN announcement_reads ar ON ar.announcement_id=a.id AND ar.user_id=?
    WHERE a.audience='all' OR EXISTS (
      SELECT 1 FROM announcement_recipients ap WHERE ap.announcement_id=a.id AND ap.user_id=?
    )
    ORDER BY a.id DESC`, args: [req.korisnik.id, req.korisnik.id] });
  res.json({ obavestenja: r.rows });
});
app.get('/api/obavestenja/korisnici', traziPrijavu, async (req, res) => {
  if (req.korisnik.id !== 1) return res.status(403).json({ greska: 'Nemate dozvolu.' });
  const r = await db.execute({ sql: 'SELECT id, nick FROM users ORDER BY nick COLLATE NOCASE' });
  res.json({ korisnici: r.rows });
});
app.post('/api/obavestenja', traziPrijavu, async (req, res) => {
  if (req.korisnik.id !== 1) return res.status(403).json({ greska: 'Samo vlasnik chata može objavljivati obaveštenja.' });
  const naslov = tekst(req.body?.naslov), sadrzaj = tekst(req.body?.sadrzaj);
  const publika = req.body?.publika === 'izabrani' ? 'izabrani' : 'svi';
  const trazeni = Array.isArray(req.body?.korisnici) ? [...new Set(req.body.korisnici.map(Number).filter(Number.isSafeInteger))] : [];
  if (!naslov || naslov.length > 120 || !sadrzaj || sadrzaj.length > 10000)
    return res.status(400).json({ greska: 'Unesite naslov i tekst obaveštenja.' });
  if (publika === 'izabrani' && !trazeni.length)
    return res.status(400).json({ greska: 'Izaberite bar jednog korisnika.' });
  if (publika === 'izabrani') {
    const provera = await db.execute({ sql: `SELECT id FROM users WHERE id IN (${trazeni.map(() => '?').join(',')})`, args: trazeni });
    if (provera.rows.length !== trazeni.length) return res.status(400).json({ greska: 'Neki izabrani korisnici ne postoje.' });
  }
  const audience = publika === 'svi' ? 'all' : 'selected';
  const r = await db.execute({ sql: 'INSERT INTO announcements (title, body, author_id, author_nick, audience) VALUES (?, ?, ?, ?, ?) RETURNING id', args: [naslov, sadrzaj, req.korisnik.id, req.korisnik.nick, audience] });
  const announcementId = Number(r.rows[0].id);
  if (audience === 'selected') {
    for (const userId of trazeni) {
      await db.execute({ sql: 'INSERT INTO announcement_recipients (announcement_id, user_id) VALUES (?, ?)', args: [announcementId, userId] });
    }
  }
  res.status(201).json({ uspesno: true });
});
app.post('/api/obavestenja/:id/procitano', traziPrijavu, async (req, res) => {
  await db.execute({ sql: 'INSERT OR IGNORE INTO announcement_reads (announcement_id, user_id) VALUES (?, ?)', args: [Number(req.params.id), req.korisnik.id] });
  res.json({ uspesno: true });
});
app.get('/api/inbox', traziPrijavu, async (req, res) => {
  const r = await db.execute({ sql: `SELECT id, sender_id, sender_nick, recipient_id, body, created_at, read_at
    FROM inbox_messages WHERE recipient_id=? OR sender_id=? ORDER BY id DESC`, args: [req.korisnik.id, req.korisnik.id] });
  res.json({ poruke: r.rows });
});
app.post('/api/inbox', traziPrijavu, async (req, res) => {
  const kome = tekst(req.body?.kome), body = tekst(req.body?.poruka);
  if (!kome || !body || body.length > 5000) return res.status(400).json({ greska: 'Unesite primaoca i tekst poruke (najviše 5000 znakova).' });
  if (kome === '@') {
    const korisnici = await db.execute({ sql: 'SELECT id FROM users WHERE id <> ?', args: [req.korisnik.id] });
    for (const korisnik of korisnici.rows) {
      await db.execute({
        sql: 'INSERT INTO inbox_messages (sender_id, sender_nick, recipient_id, body) VALUES (?, ?, ?, ?)',
        args: [req.korisnik.id, req.korisnik.nick, Number(korisnik.id), body],
      });
    }
    return res.status(201).json({ uspesno: true, svima: true, broj: korisnici.rows.length });
  }
  const poId = /^\d+$/.test(kome);
  const r = await db.execute({ sql: `SELECT id, nick FROM users WHERE ${poId ? 'id' : 'nick_key'}=?`, args: [poId ? Number(kome) : nickKljuc(kome)] });
  const primalac = r.rows[0];
  if (!primalac) return res.status(404).json({ greska: 'Korisnik nije pronađen.' });
  await db.execute({ sql: 'INSERT INTO inbox_messages (sender_id, sender_nick, recipient_id, body) VALUES (?, ?, ?, ?)', args: [req.korisnik.id, req.korisnik.nick, Number(primalac.id), body] });
  res.status(201).json({ uspesno: true });
});
app.post('/api/inbox/:id/procitano', traziPrijavu, async (req, res) => {
  await db.execute({ sql: 'UPDATE inbox_messages SET read_at=CURRENT_TIMESTAMP WHERE id=? AND recipient_id=?', args: [Number(req.params.id), req.korisnik.id] });
  res.json({ uspesno: true });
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
  await db.execute(`CREATE TABLE IF NOT EXISTS announcements (
    id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, body TEXT NOT NULL,
    author_id INTEGER NOT NULL, author_nick TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    audience TEXT NOT NULL DEFAULT 'all'
  )`);
  const koloneObavestenja = await db.execute('PRAGMA table_info(announcements)');
  if (!koloneObavestenja.rows.some(k => k.name === 'audience')) {
    await db.execute("ALTER TABLE announcements ADD COLUMN audience TEXT NOT NULL DEFAULT 'all'");
  }
  await db.execute(`CREATE TABLE IF NOT EXISTS announcement_recipients (
    announcement_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
    PRIMARY KEY (announcement_id, user_id)
  )`);
  await db.execute(`CREATE TABLE IF NOT EXISTS announcement_reads (
    announcement_id INTEGER NOT NULL, user_id INTEGER NOT NULL, PRIMARY KEY (announcement_id, user_id)
  )`);
  await db.execute(`CREATE TABLE IF NOT EXISTS inbox_messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT, sender_id INTEGER NOT NULL, sender_nick TEXT NOT NULL,
    recipient_id INTEGER NOT NULL, body TEXT NOT NULL, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at TEXT
  )`);
  const port = process.env.PORT || 3000;
  app.listen(port, () => console.log(`Server radi na http://localhost:${port}`));
}

start().catch((err) => { console.error(err); process.exit(1); });