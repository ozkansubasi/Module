// mod_numistr_kapsam betiğinin saf çekirdeği (tarayıcı olmadan): node Module/tests/kapsam_js_test.js
// Süzgeç hesabı, RPC kuralı (yalnız darphane toplamı), yüzde biçimi; varsa gerçek veriyle sunucu özetine eşlik.
'use strict';
const fs = require('fs');
const path = require('path');
const vm = require('vm');
const { execFileSync } = require('child_process');

let ok = 0, fail = 0;
function check(name, cond, info) {
  cond ? ok++ : fail++;
  console.log((cond ? '  ok   ' : '  FAIL ') + name + (cond || info === undefined ? '' : ' -- ' + info));
}
const DOSYA = path.join(__dirname, '../mod_numistr_kapsam/media/js/kapsam.js');
try { new vm.Script(fs.readFileSync(DOSYA, 'utf8')); check('betik söz dizimi geçerli', true); } catch (e) { check('betik söz dizimi geçerli', false, e.message); }
const K = require(DOSYA);
check('çekirdek dışa açık', ['toplam', 'katalog', 'yuzdeYaz', 'ozetten', 'hesapla', 'darphaneSay'].every(k => typeof K[k] === 'function'));

// ---- yüzde biçimi
check('yüzde TR', K.yuzdeYaz(36, 100, 'tr') === '%36' && K.yuzdeYaz(21081, 59178, 'tr') === '%36');
check('yüzde EN', K.yuzdeYaz(36, 100, 'en') === '36%');
check('küçük oran bir ondalık', K.yuzdeYaz(63, 1000, 'tr') === '%6,3' && K.yuzdeYaz(63, 1000, 'en') === '6.3%');
check('%99,9 yüze yuvarlanmaz', K.yuzdeYaz(4716, 4721, 'tr') === '%99,8' && K.yuzdeYaz(9999, 10000, 'tr') === '%99,9');
check('tam 0 ve tam 100', K.yuzdeYaz(0, 50, 'tr') === '%0' && K.yuzdeYaz(50, 50, 'tr') === '%100');
check('payda 0', K.yuzdeYaz(0, 0, 'tr') === '–');
check('küçük ama tam ondalıksız', K.yuzdeYaz(5, 100, 'tr') === '%5');

// ---- küçük örnek
const O = {
  donem: [{ k: 'ark' }, { k: 'kla' }, { k: 'hel' }, { k: 'rom' }, { k: 'gec' }],
  kaynak: [{ k: 'ocre' }, { k: 'cn' }, { k: 'rpc' }],
  bolge: [{ tr: 'A', en: 'A' }, { tr: 'B', en: 'B' }],
};
const U = {
  darphane: [{ ad: 'Side', b: 0, kat: 1, rpc: 10, romaK: 2 }, { ad: 'Perge', b: 1, kat: 1, rpc: 3, romaK: 5 }, { ad: 'Boş', b: 1, kat: 0, rpc: 7, romaK: 0 }],
  // [darphane, dönem, hükümdar, metal, kaynak, durum, sayı]
  kup: [[0, 1, 0, 0, 1, 0, 4], [0, 3, 1, 0, 1, 1, 2], [0, 3, 1, 1, 1, 2, 1], [1, 3, 2, 0, 0, 0, 5], [1, 4, 0, 0, 0, 2, 3], [1, 5, 0, 5, 1, 1, 1]],
};
const hepsi = { bolge: -1, donem: -1, huk: -1, metal: -1, kaynak: -1 };
const f = x => Object.assign({}, hepsi, x);
let S = K.hesapla(U, O, hepsi);
check('süzgeçsiz: toplam ve RPC (en az 0; RPC − Roma kent)', JSON.stringify(S.top) === JSON.stringify([9, 3, 4, 8 + 0 + 7]), JSON.stringify(S.top));
check('süzgeçsiz: RPC Roma imparatorluk sütununda', S.hucre[0 * 16 + 3][3] === 8 && S.hucre[2 * 16 + 3][3] === 7 && !S.hucre[1 * 16 + 3][3]);
check('süzgeçsiz: darphane ve bölge toplamları', JSON.stringify(S.dar[0]) === '[4,2,1,8]' && JSON.stringify(S.bol[1][3]) === '[5,0,0,7]' && JSON.stringify(S.don[5]) === '[0,1,0,0]');
check('süzgeçsiz: kaynak toplamları', JSON.stringify(S.kay) === '[[5,0,3,0],[4,3,1,0],[0,0,0,15]]', JSON.stringify(S.kay));
check('süzgeçsiz: uyarı yok', S.uyari === false);
check('süzgeçsiz darphane sayısı: kapsamdaki hepsi', JSON.stringify(K.darphaneSay(U, S, hepsi)) === '[2,3]');
S = K.hesapla(U, O, f({ bolge: 1 }));
check('bölge süzgeci', JSON.stringify(S.top) === '[5,1,3,7]' && JSON.stringify(K.darphaneSay(U, S, f({ bolge: 1 }))) === '[1,2]', JSON.stringify(S.top));
S = K.hesapla(U, O, f({ donem: 3 }));
check('dönem = Roma imparatorluk: RPC görünür', JSON.stringify(S.top) === '[5,2,1,15]');
S = K.hesapla(U, O, f({ donem: 1 }));
check('başka dönem: RPC görünmez, uyarı yok', JSON.stringify(S.top) === '[4,0,0,0]' && S.uyari === false);
S = K.hesapla(U, O, f({ huk: 1 }));
check('hükümdar süzgeci: RPC gösterilmez + uyarı', JSON.stringify(S.top) === '[0,2,1,0]' && S.uyari === true);
check('hükümdar süzgecinde darphane sayısı: yalnız uyanlar', JSON.stringify(K.darphaneSay(U, S, f({ huk: 1 }))) === '[1,1]');
S = K.hesapla(U, O, f({ metal: 1 }));
check('metal süzgeci: RPC gösterilmez + uyarı', JSON.stringify(S.top) === '[0,0,1,0]' && S.uyari === true);
S = K.hesapla(U, O, f({ kaynak: 2 }));
check('kaynak = RPC: yalnız RPC tahmini', JSON.stringify(S.top) === '[0,0,0,15]' && S.uyari === false);
S = K.hesapla(U, O, f({ kaynak: 0 }));
check('kaynak = OCRE: RPC görünmez', JSON.stringify(S.top) === '[5,0,3,0]');
check('toplam / katalog', K.toplam([1, 2, 3, 4]) === 10 && K.katalog([1, 2, 3, 4]) === 6);

// ---- gerçek veri (ana depodaki üretici + Mac'teki döküm varsa): üye hesabı = sunucu özeti
const uretici = path.join(__dirname, '../../scripts/sunucu/kapsam_uret.php');
const dokum = process.env.KAPSAM_DOKUM || path.join(process.env.HOME || '', 'numistr_ai1/veri_kolu/katalog_bilgi_20261203.jsonl');
if (fs.existsSync(uretici) && fs.existsSync(dokum)) {
  const td = fs.mkdtempSync(path.join(require('os').tmpdir(), 'nmk-'));
  execFileSync('php', [uretici, td, '--dokum', dokum]);
  const o = JSON.parse(fs.readFileSync(path.join(td, 'ozet.json'), 'utf8')), u = JSON.parse(fs.readFileSync(path.join(td, 'uye.json'), 'utf8'));
  fs.rmSync(td, { recursive: true });
  const s = K.hesapla(u, o, hepsi), m = K.ozetten(o), T = o.toplam;
  check('gerçek veri: üye hesabı = özet toplamı', JSON.stringify(s.top) === JSON.stringify([T.k, T.g, T.r, T.rb]), JSON.stringify(s.top));
  check('gerçek veri: misafir özeti = özet toplamı', JSON.stringify(m.top) === JSON.stringify([T.k, T.g, T.r, T.rb]));
  check('gerçek veri: bölge × dönem üye = misafir', JSON.stringify(s.bol) === JSON.stringify(m.bol));
  check('gerçek veri: kaynak toplamları üye = misafir', JSON.stringify(s.kay) === JSON.stringify(m.kay));
  check('gerçek veri: darphane 327 / 456', JSON.stringify(K.darphaneSay(u, s, hepsi)) === JSON.stringify([T.katalogda, T.darphane]));
  const pam = o.bolge.findIndex(b => b.tr === 'Pamfilya'), sp = K.hesapla(u, o, f({ bolge: pam }));
  check('gerçek veri: Pamfilya süzgeci 163 · 30 · 24 · 2.166', JSON.stringify(sp.top) === '[163,30,24,2166]', JSON.stringify(sp.top));
  const had = u.hukumdar.findIndex(h => h.en === 'Hadrian'), sh = K.hesapla(u, o, f({ huk: had }));
  check('gerçek veri: Hadrianus süzgeci 32 · 45 · 7, RPC yok + uyarı', JSON.stringify(sh.top) === '[32,45,7,0]' && sh.uyari === true, JSON.stringify(sh.top));
} else {
  console.log('  atlandı: gerçek veri eşliği (üretici ya da döküm yok)');
}

console.log(`\n${ok} passed, ${fail} failed`);
process.exit(fail ? 1 : 0);
