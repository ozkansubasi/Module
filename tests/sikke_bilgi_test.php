<?php
/**
 * mod_numistr_sikke_bilgi testleri (DB'siz, Joomla'sız): php Module/tests/sikke_bilgi_test.php
 * Biçimleme (darphane adı, tarih, malzeme), satır seçimi, şablon işaretlemesi ve mod_numistr_harita'nın
 * okuduğu sözleşme (.el-item › .el-title / .el-content; gizli koordinat satırı; nomisma bağlantısı).
 */

define('_JEXEC', 1);
$KOK = __DIR__ . '/../mod_numistr_sikke_bilgi';
require $KOK . '/helper.php';

$H = 'ModNumistrSikkeBilgiHelper';
$gecti = $kaldi = 0;

function check($ad, $kosul, $ayrinti = '')
{
    global $gecti, $kaldi;
    $kosul ? $gecti++ : $kaldi++;
    echo ($kosul ? '  ok   ' : '  FAIL ') . $ad . ($kosul || $ayrinti === '' ? '' : ' -- ' . $ayrinti) . "\n";
}

function esit($ad, $gercek, $beklenen)
{
    check($ad, $gercek === $beklenen, var_export($gercek, true) . ' ≠ ' . var_export($beklenen, true));
}

// ---- dil
esit('dil en-GB', $H::dil('en-GB'), 'en');
esit('dil tr-TR', $H::dil('tr-TR'), 'tr');
esit('dil boş → tr', $H::dil(''), 'tr');

// ---- darphane adı (arama modülünün mintLabel kuralı)
esit('sardes', $H::darphaneAdi('sardes'), 'Sardes');
esit('antiocheia_syria', $H::darphaneAdi('antiocheia_syria'), 'Antiocheia Syria');
esit('prusa_ad_olympum (küçük sözcük)', $H::darphaneAdi('prusa_ad_olympum'), 'Prusa ad Olympum');
esit('magnesia_ad_maeandrum', $H::darphaneAdi('magnesia_ad_maeandrum'), 'Magnesia ad Maeandrum');
esit('tireli anahtar', $H::darphaneAdi('soli-pompeiopolis'), 'Soli Pompeiopolis');
esit('ilk sözcük küçük kalmaz (ad_x)', $H::darphaneAdi('ad_x'), 'Ad X');
esit('büyük harfli ad olduğu gibi', $H::darphaneAdi('Sardes (Sardis)'), 'Sardes (Sardis)');
esit('boş', $H::darphaneAdi('  '), '');
esit('nan', $H::darphaneAdi('nan'), '');

// ---- yıl
esit('-0300', $H::yil('-0300'), -300);
esit('0153', $H::yil('0153'), 153);
esit('546', $H::yil('546'), 546);
esit('boş → null', $H::yil(''), null);
esit('metin → null', $H::yil('c. 300'), null);

// ---- tarih TR
esit('TR iki MÖ', $H::tarih('-546', '-510', 'tr'), 'MÖ 546–510');
esit('TR iki MS', $H::tarih('117', '138', 'tr'), 'MS 117–138');
esit('TR MÖ → MS', $H::tarih('-30', '14', 'tr'), 'MÖ 30 – MS 14');
esit('TR eşit', $H::tarih('-546', '-546', 'tr'), 'MÖ 546');
esit('TR yalnız başlangıç', $H::tarih('-546', '', 'tr'), 'MÖ 546');
esit('TR yalnız bitiş', $H::tarih('', '14', 'tr'), 'MS 14');
esit('TR baştaki sıfır', $H::tarih('-0300', '-0250', 'tr'), 'MÖ 300–250');
esit('TR ters kayıt sırası korunur', $H::tarih('0153', '0143', 'tr'), 'MS 153–143');
esit('TR ters çağ (veri hatası) olduğu gibi', $H::tarih('200', '-100', 'tr'), 'MS 200 – MÖ 100');
esit('TR boş', $H::tarih('', '', 'tr'), '');
esit('TR okunamayan → ham', $H::tarih('c. 300', '', 'tr'), 'c. 300');

// ---- tarih EN
esit('EN iki BC', $H::tarih('-546', '-510', 'en'), '546–510 BC');
esit('EN iki AD', $H::tarih('117', '138', 'en'), 'AD 117–138');
esit('EN BC → AD', $H::tarih('-30', '14', 'en'), '30 BC – AD 14');
esit('EN eşit', $H::tarih('-546', '-546', 'en'), '546 BC');
esit('EN ters çağ', $H::tarih('200', '-100', 'en'), 'AD 200 – 100 BC');

// ---- malzeme (uygulamanın material_au … metinleri)
esit('gold TR', $H::malzeme('gold', 'tr'), 'Altın (AU)');
esit('Gold EN', $H::malzeme('Gold', 'en'), 'Gold (AU)');
esit('Silver TR', $H::malzeme('Silver', 'tr'), 'Gümüş (AR)');
esit('bronze TR', $H::malzeme('bronze', 'tr'), 'Bronz (AE)');
esit('electrum EN', $H::malzeme('electrum', 'en'), 'Electrum (EL)');
esit('Billon TR', $H::malzeme('Billon', 'tr'), 'Biyon');
esit('nan → boş', $H::malzeme('nan', 'tr'), '');
esit('boş → boş', $H::malzeme('', 'en'), '');
esit('bilinmeyen baş harfi büyük', $H::malzeme('çinko', 'tr'), 'Çinko');

// ---- bağlantı
esit('https', $H::bag('https://greekcoinage.org/iris/id/x'), 'https://greekcoinage.org/iris/id/x');
esit('http nomisma', $H::bag('http://nomisma.org/id/sardes'), 'http://nomisma.org/id/sardes');
esit('javascript reddi', $H::bag('javascript:alert(1)'), '');
esit('tırnak reddi', $H::bag('https://x.org/"onmouseover=1'), '');
esit('boş', $H::bag(''), '');

// ---- satırlar: canlı örnek 30671 (12 Kas'ta BACKLOG C13'e yazılan sayfa)
$alan30671 = array(
    'authority-name' => '', 'authority-uri' => '', 'mint-name' => 'sardes', 'mint-uri' => 'http://nomisma.org/id/sardes',
    'coordinates' => '38.4875,28.0393', 'material' => 'gold', 'start-date' => '-546', 'end-date' => '-510',
    'coin-id' => 'https://greekcoinage.org/iris/id/sardes_carradice_1987_croeseid_b_au',
);
$s = $H::satirlar('Sardis Carradice 1987 Croeseid B AU', $alan30671, 'tr');
esit('30671 satır anahtarları (otorite yok)', array_column($s, 'anahtar'), array('ad', 'darphane', 'koordinat', 'malzeme', 'tarih'));
esit('30671 başlıklar', array_column($s, 'baslik'), array('Sikke Adı', 'Darphane', 'Darphane Koordinatları', 'Materyal', 'Tarih'));
esit('30671 metinler', array_column($s, 'metin'), array('Sardis Carradice 1987 Croeseid B AU', 'Sardes', '38.4875,28.0393', 'Altın (AU)', 'MÖ 546–510'));
esit('30671 yalnız koordinat gizli', array_column($s, 'gizli'), array(false, false, true, false, false));
esit('30671 darphane nomisma bağlantısı', $s[1]['bag'], 'http://nomisma.org/id/sardes');
esit('30671 sikke adı bağlantısı', $s[0]['bag'], 'https://greekcoinage.org/iris/id/sardes_carradice_1987_croeseid_b_au');

$alanEn = $alan30671;
$alanEn['authority-name'] = 'Croesus';
$alanEn['authority-uri']  = 'http://nomisma.org/id/croesus';
$alanEn['material']       = 'Gold';
$e = $H::satirlar('Sardis Croeseid', $alanEn, 'en');
esit('EN başlıklar (şablondakilerle aynı)', array_column($e, 'baslik'), array('Coin Name', 'Authority', 'Mint', 'Mint Coordinates', 'Material', 'Date Range'));
esit('EN metinler', array_column($e, 'metin'), array('Sardis Croeseid', 'Croesus', 'Sardes', '38.4875,28.0393', 'Gold (AU)', '546–510 BC'));

$eksik = $H::satirlar('X', array('mint-name' => 'tarsus', 'material' => 'nan', 'coordinates' => ''), 'tr');
esit('malzeme nan, koordinat ve tarih boş → satır yok', array_column($eksik, 'anahtar'), array('ad', 'darphane'));
esit('bağlantısız darphane', $eksik[1]['bag'], '');

// ---- şablon
$satirlar = $s;
ob_start();
include $KOK . '/tmpl/default.php';
$html = ob_get_clean();
check('şablon bir <ul> basar', substr_count($html, '<ul ') === 1 && substr_count($html, '</ul>') === 1);
check('5 el-item', substr_count($html, 'class="el-item') === 5, (string) substr_count($html, 'class="el-item'));
check('YOOtheme sınıfları korunur', strpos($html, 'uk-list uk-list-disc uk-list-muted') !== false && strpos($html, 'el-title uk-margin-remove uk-text-bold') !== false);
check('ham değerler yok', strpos($html, '>sardes<') === false && strpos($html, '>gold<') === false && strpos($html, ' _') === false);
check('koordinat satırı hidden', (bool) preg_match('/nm-sikke-bilgi-koordinat"\s+hidden>/', $html));
check('öteki satırlar görünür', substr_count($html, ' hidden>') === 1);

$satirlar = $H::satirlar('<script>alert(1)</script> & "x"', array('mint-name' => 'sardes'), 'tr');
ob_start();
include $KOK . '/tmpl/default.php';
$kacis = ob_get_clean();
check('başlık kaçışlı', strpos($kacis, '<script>') === false && strpos($kacis, '&lt;script&gt;') !== false && strpos($kacis, '&quot;x&quot;') !== false);

// ---- mod_numistr_harita sözleşmesi: satirOge() algoritması (önce birebir, sonra içerme; .el-item › .el-content)
function haritaSatir($html, array $etiketler, $oge = false)
{
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>');
    libxml_clear_errors();
    $x = new DOMXPath($d);
    $basliklar = $x->query('//*[contains(concat(" ", normalize-space(@class), " "), " el-title ")]');

    for ($j = 0; $j < 2; $j++) {
        foreach ($basliklar as $b) {
            $t = trim($b->textContent);
            foreach ($etiketler as $et) {
                if ($j === 0 ? $t === $et : strpos($t, $et) !== false) {
                    $p = $b;
                    while ($p && !($p instanceof DOMElement && preg_match('/(^|\s)el-item(\s|$)/', $p->getAttribute('class')))) {
                        $p = $p->parentNode;
                    }
                    if (!$p) {
                        continue;
                    }
                    $c = $x->query('.//*[contains(concat(" ", normalize-space(@class), " "), " el-content ")]', $p)->item(0);
                    if ($c) {
                        return $oge ? $c : trim($c->textContent);
                    }
                }
            }
        }
    }

    return $oge ? null : '';
}

esit('harita: darphane adı', haritaSatir($html, array('Darphane', 'Mint')), 'Sardes');
esit('harita: gizli koordinat okunur', haritaSatir($html, array('Darphane Koordinatları', 'Mint Coordinates')), '38.4875,28.0393');
$dOge = haritaSatir($html, array('Darphane', 'Mint'), true);
$a = $dOge ? $dOge->getElementsByTagName('a')->item(0) : null;
esit('harita: darphane satırında nomisma bağlantısı (yaklaşık konum rozeti)', $a ? $a->getAttribute('href') : '', 'http://nomisma.org/id/sardes');

$satirlar = $e;
ob_start();
include $KOK . '/tmpl/default.php';
$htmlEn = ob_get_clean();
esit('harita EN: Mint', haritaSatir($htmlEn, array('Darphane', 'Mint')), 'Sardes');
esit('harita EN: Mint Coordinates', haritaSatir($htmlEn, array('Darphane Koordinatları', 'Mint Coordinates')), '38.4875,28.0393');

// ---- giriş dosyası + kurulum dosyası
$giris = file_get_contents($KOK . '/mod_numistr_sikke_bilgi.php');
check('giriş: yalnız makale sayfası', strpos($giris, "getCmd('view') !== 'article'") !== false);
check('giriş: hata günlüğe, sayfa düşmez', strpos($giris, 'catch (\Throwable $e)') !== false);
$xml = simplexml_load_file($KOK . '/mod_numistr_sikke_bilgi.xml');
esit('xml sürüm', (string) $xml->version, '1.0.0');
$dosyalar = array();
foreach ($xml->files->filename as $f) {
    $dosyalar[] = (string) $f;
}
foreach ($xml->files->folder as $f) {
    $dosyalar[] = (string) $f;
}
check('xml dosyaları diskte', !array_filter($dosyalar, function ($f) use ($KOK) { return !file_exists($KOK . '/' . $f); }), implode(',', $dosyalar));
foreach ($xml->languages->language as $l) {
    check('dil dosyası ' . (string) $l, is_file($KOK . '/' . (string) $l));
}

echo "\n$gecti geçti, $kaldi kaldı\n";
exit($kaldi ? 1 : 0);
