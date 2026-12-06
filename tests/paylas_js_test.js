// mod_numistr_ilgili paylaş satırı betiği: node Module/tests/paylas_js_test.js
// Tarayıcı yok; betiğin kullandığı kadar sahte `window` / `document` kurulur.
'use strict';
const path = require('path');
const BETIK = path.join(__dirname, '../mod_numistr_ilgili/media/js/paylas.js');

let ok = 0, fail = 0;
function check(name, cond, info) {
  cond ? ok++ : fail++;
  console.log((cond ? '  ok   ' : '  FAIL ') + name + (cond || !info ? '' : ' -- ' + info));
}

/** Sahte öğe: sınıf listesi, öznitelikler, üst öğe; `closest` virgüllü sınıf seçicilerini tanır. */
function oge(siniflar, oz, ust) {
  const o = {
    siniflar, oz: oz || {}, ust: ust || null, hidden: false, textContent: '',
    classList: { contains: s => siniflar.includes(s) },
    getAttribute: a => (a in o.oz ? o.oz[a] : null),
    closest(secici) {
      const istenen = secici.split(',').map(s => s.trim().replace(/^\./, ''));
      for (let e = o; e; e = e.ust) {
        if (istenen.some(s => e.siniflar.includes(s))) return e;
      }
      return null;
    },
    querySelector: s => (o.cocuk && o.cocuk[s]) || null,
  };
  return o;
}

/** Betiği verilen ortamla yükler; { tikla, kutu, cihaz, durum, olaylar, kopyalanan, paylasilan } döner. */
function kur({ share, clipboard, canonical, execCopy }) {
  const dinleyici = {};
  const kutu = oge(['nmi-paylas'], { 'data-nmi-url': 'https://www.numistr.org/tr/sunucu-adresi', 'data-nmi-baslik': 'Yazı başlığı' });
  const cihaz = oge(['nmi-paylas-cihaz'], {}, kutu);
  cihaz.hidden = true;
  const kopya = oge(['nmi-paylas-kopya'], {}, kutu);
  const ag = oge(['nmi-paylas-ag'], { 'data-nmi-ag': 'whatsapp' }, kutu);
  const durum = oge(['nmi-paylas-durum'], { 'data-nmi-tamam': 'Bağlantı kopyalandı.' }, kutu);
  kutu.cocuk = { '.nmi-paylas-durum': durum };
  const sonuc = { kutu, cihaz, kopya, ag, durum, olaylar: [], kopyalanan: [], paylasilan: [], zamanlayici: [], eklenen: 0 };

  const navigator = {};
  if (share) navigator.share = veri => { sonuc.paylasilan.push(veri); return share === 'red' ? Promise.reject(new Error('iptal')) : Promise.resolve(); };
  if (clipboard) navigator.clipboard = { writeText: m => { sonuc.kopyalanan.push(m); return Promise.resolve(); } };

  global.window = {
    navigator,
    location: { href: 'https://www.numistr.org/tr/adres-cubugu?x=1' },
    dataLayer: { push: o => sonuc.olaylar.push(o) },
    setTimeout: f => { sonuc.zamanlayici.push(f); return 1; },
  };
  global.document = {
    readyState: 'complete',
    title: 'Sayfa başlığı',
    addEventListener: (ad, f) => { dinleyici[ad] = f; },
    querySelector: s => (s === 'link[rel="canonical"]' && canonical ? { href: canonical } : null),
    querySelectorAll: s => (s === '.nmi-paylas .nmi-paylas-cihaz' ? [cihaz] : []),
    createElement: () => ({ style: {}, setAttribute() {}, select() {} }),
    body: { appendChild() { sonuc.eklenen++; }, removeChild() {} },
    execCommand: () => { if (execCopy === 'hata') throw new Error('yok'); return !!execCopy; },
  };
  delete require.cache[require.resolve(BETIK)];
  require(BETIK);
  sonuc.tikla = hedef => { let engellendi = false; dinleyici.click({ target: hedef, preventDefault: () => { engellendi = true; } }); return engellendi; };
  return sonuc;
}

const bekle = () => new Promise(r => setImmediate(r));

(async () => {
  // --- cihazın paylaşım penceresi
  let s = kur({ share: true, clipboard: true, canonical: 'https://www.numistr.org/tr/canonical-adres' });
  check('Web Share varsa "Paylaş" düğmesi görünür olur', s.cihaz.hidden === false);
  check('düğmeye basınca sayfanın kendi davranışı engellenir', s.tikla(s.cihaz) === true);
  await bekle();
  check('canonical adres ve başlık paylaşılır', s.paylasilan.length === 1 && s.paylasilan[0].url === 'https://www.numistr.org/tr/canonical-adres'
    && s.paylasilan[0].title === 'Yazı başlığı', JSON.stringify(s.paylasilan));
  check('paylaşım ölçülür (cihaz)', s.olaylar.length === 1 && s.olaylar[0].event === 'paylas' && s.olaylar[0].paylas_ag === 'cihaz');

  s = kur({ share: 'red', clipboard: true });
  s.tikla(s.cihaz);
  await bekle();
  check('pencere kapatılırsa hata yok, ölçüm yok', s.paylasilan.length === 1 && s.olaylar.length === 0);
  check('canonical yoksa sunucunun verdiği adres', s.paylasilan[0].url === 'https://www.numistr.org/tr/sunucu-adresi');

  s = kur({ share: false, clipboard: true });
  check('Web Share yoksa düğme gizli kalır', s.cihaz.hidden === true);

  // --- bağlantıyı kopyala
  s = kur({ share: false, clipboard: true, canonical: 'https://www.numistr.org/tr/canonical-adres' });
  check('kopyala: sayfanın kendi davranışı engellenir', s.tikla(s.kopya) === true);
  await bekle();
  check('kopyala: canonical adres panoya yazılır', s.kopyalanan.length === 1 && s.kopyalanan[0] === 'https://www.numistr.org/tr/canonical-adres');
  check('kopyala: durum satırı metni', s.durum.textContent === 'Bağlantı kopyalandı.');
  check('kopyala: ölçülür', s.olaylar.length === 1 && s.olaylar[0].paylas_ag === 'kopya');
  s.zamanlayici.forEach(f => f());
  check('kopyala: durum satırı sonra temizlenir', s.durum.textContent === '');

  s = kur({ share: false, clipboard: false, execCopy: true });
  s.tikla(s.kopya);
  await bekle();
  check('pano arayüzü yoksa geçici metin alanı kullanılır', s.eklenen === 1 && s.durum.textContent === 'Bağlantı kopyalandı.');

  s = kur({ share: false, clipboard: false, execCopy: 'hata' });
  s.tikla(s.kopya);
  await bekle();
  check('kopyalanamazsa "kopyalandı" yazılmaz', s.durum.textContent === '' && s.olaylar.length === 0);

  // --- ağ bağlantıları
  s = kur({ share: false, clipboard: true });
  check('ağ bağlantısı kendi açılır (engellenmez)', s.tikla(s.ag) === false);
  check('ağ bağlantısı ölçülür', s.olaylar.length === 1 && s.olaylar[0].paylas_ag === 'whatsapp');
  check('ağ bağlantısı panoya yazmaz, paylaşım penceresi açmaz', s.kopyalanan.length === 0 && s.paylasilan.length === 0);

  // --- paylaş satırı dışındaki tıklama
  s = kur({ share: true, clipboard: true });
  check('satır dışındaki tıklamaya dokunulmaz', s.tikla(oge(['baska'])) === false && s.olaylar.length === 0);

  console.log(`\n${ok} passed, ${fail} failed`);
  process.exit(fail ? 1 : 0);
})();
