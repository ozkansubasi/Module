<?php
/**
 * mod_numistr_kapsam sınamaları (Joomla'sız, DB'siz): php Module/tests/kapsam_test.php
 * Yardımcı işlevler, TR / EN metin eşliği, betiğin kullandığı metin anahtarları, şablon (misafir / üye / EN / kaçış) ve
 * giriş dosyası (veri yok, misafir, üye, bozuk üye verisi).
 */

namespace Joomla\CMS\Helper {
    class ModuleHelper
    {
        public static function getLayoutPath($modul, $duzen)
        {
            return __DIR__ . '/../' . $modul . '/tmpl/' . $duzen . '.php';
        }
    }
}

namespace Joomla\CMS\Log {
    class Log
    {
        const WARNING = 4;
        public static $kayitlar = array();

        public static function add($mesaj, $seviye, $kategori) { self::$kayitlar[] = $mesaj; }
    }
}

namespace Joomla\CMS\HTML {
    class HTMLHelper
    {
        public static $cagrilar = array();

        public static function _(...$a) { self::$cagrilar[] = $a; }
    }
}

namespace Joomla\CMS\Uri {
    class Uri
    {
        public static function root($yalnizYol = false) { return ''; }
    }
}

namespace Joomla\CMS {
    class Factory
    {
        public static $kim = null;
        public static $dil = 'tr-TR';

        public static function getApplication()
        {
            return new class {
                public function getIdentity() { return \Joomla\CMS\Factory::$kim; }
                public function getLanguage() { return new class { public function getTag() { return \Joomla\CMS\Factory::$dil; } }; }
            };
        }
    }
}

namespace {
    define('_JEXEC', 1);
    define('JPATH_ROOT', sys_get_temp_dir());
    require __DIR__ . '/../mod_numistr_kapsam/helper.php';

    $H = 'ModNumistrKapsamHelper';
    $gecti = $kaldi = 0;

    function check($ad, $kosul, $ayrinti = '')
    {
        global $gecti, $kaldi;
        $kosul ? $gecti++ : $kaldi++;
        echo ($kosul ? '  ok   ' : '  FAIL ') . $ad . ($kosul || $ayrinti === '' ? '' : ' -- ' . $ayrinti) . "\n";
    }

    // ---- yardımcılar
    check('sayi TR / EN', $H::sayi(21081, 'tr') === '21.081' && $H::sayi(21081, 'en') === '21,081' && $H::sayi(7) === '7');
    check('yuzde TR / EN', $H::yuzde(36, 100, 'tr') === '%36' && $H::yuzde(36, 100, 'en') === '36%' && $H::yuzde(21081, 59178, 'tr') === '%36');
    check('yuzde: küçük oran bir ondalık', $H::yuzde(63, 1000, 'tr') === '%6,3' && $H::yuzde(63, 1000, 'en') === '6.3%' && $H::yuzde(5, 100, 'tr') === '%5');
    check('yuzde: %99,9 yüze yuvarlanmaz', $H::yuzde(4716, 4721, 'tr') === '%99,8' && $H::yuzde(9999, 10000, 'tr') === '%99,9');
    check('yuzde: 0, 100, payda 0', $H::yuzde(0, 50) === '%0' && $H::yuzde(50, 50) === '%100' && $H::yuzde(0, 0) === '–');
    check('topla / bilinen / katalog', $H::topla(array(array(1, 2, 3, 4), array(10, 0, 0, 5))) === array(11, 2, 3, 9) && $H::bilinen(array(1, 2, 3, 4)) === 10 && $H::katalog(array(1, 2, 3, 4)) === 6);
    check('parcalar: sıfırlar atlanır, sıra korunur', $H::parcalar(array(5, 0, 2, 9)) === array(array('k', 5), array('r', 2), array('rb', 9)));
    check('tarih TR / EN', $H::tarih('2026-12-04T00:10:00Z', 'tr') === '4 Aralık 2026' && $H::tarih('2026-12-04T00:10:00Z', 'en') === '4 December 2026' && $H::tarih('bozuk') === '' && $H::tarih('2026-13-45') === '');
    check('tarih Türkiye saatiyle (UTC 22:02 → ertesi gün)', $H::tarih('2026-12-03T22:02:22Z', 'tr') === '4 Aralık 2026' && $H::tarih('2026-12-03T20:59:00Z', 'tr') === '3 Aralık 2026');
    $a = $H::girisAdresleri('', '/tr/kapsam');
    check('giriş adresleri (numistrauth, dönüş yolu)', strpos($a['giris'], 'option=com_ajax&plugin=numistrauth') !== false && strpos($a['giris'], 'task=login&return=%2Ftr%2Fkapsam') !== false
        && strpos($a['kayit'], 'task=signup&return=%2Ftr%2Fkapsam') !== false);
    $kotu = $H::girisAdresleri('', 'https://kotu.example/x');
    check('dönüş yolu yalnız site içi', substr($kotu['giris'], -11) === '&return=%2F' && substr($kotu['kayit'], -11) === '&return=%2F', $kotu['giris']);
    check('gom: </script> kaçışlı', strpos($H::gom(array('x' => '</script><b>&"\'')), '</script>') === false && json_decode($H::gom(array('x' => '</script>')), true) === array('x' => '</script>'));
    $td = sys_get_temp_dir() . '/nmk_test_' . getmypid();
    @mkdir($td, 0755, true);
    file_put_contents($td . '/bozuk.json', '{bozuk');
    check('oku: yok / bozuk / geçersiz ad', $H::oku($td, 'yok.json') === null && $H::oku($td, 'bozuk.json') === null && $H::oku($td, '../etc/passwd') === null);

    // ---- metinler
    $tr = $H::metinler('tr');
    $en = $H::metinler('en');
    check('metin anahtarları iki dilde aynı', array_keys($tr) === array_keys($en), implode(',', array_merge(array_diff(array_keys($tr), array_keys($en)), array_diff(array_keys($en), array_keys($tr)))));
    check('boş metin yok', !array_filter(array_merge($tr, $en), function ($v) { return $v === '' || $v === array(); }));
    $yer = function ($v) { return is_string($v) ? preg_match_all('/%(\d\$)?s/', $v) : 0; };
    $fark = array_filter(array_keys($tr), function ($k) use ($tr, $en, $yer) { return $yer($tr[$k]) !== $yer($en[$k]); });
    check('yer tutucu sayıları iki dilde aynı', !$fark, implode(',', $fark));
    check('metal adları 6 (üretici sırası)', count($tr['js_metal']) === 6 && count($en['js_metal']) === 6);
    $bm = $H::betikMetni($tr);
    preg_match_all('/\bT\.([a-z_]+)\b/', (string) file_get_contents(__DIR__ . '/../mod_numistr_kapsam/media/js/kapsam.js'), $m);
    $eksik = array_diff(array_unique($m[1]), array_keys($bm));
    check('betiğin kullandığı bütün metinler geçiyor', !$eksik && count(array_unique($m[1])) > 20, implode(',', $eksik));
    check('durum adları betikte', array_keys($bm['d']) === array('k', 'g', 'r', 'rb'));
    preg_match_all('/\$t\[\'([a-z0-9_]+)\'/', (string) file_get_contents(__DIR__ . '/../mod_numistr_kapsam/tmpl/default.php'), $m2);
    $sabit  = array_filter(array_unique($m2[1]), function ($k) { return substr($k, -1) !== '_'; });      // 'g_' . $g gibi birleşik anahtarlar ayrı denetlenir
    $eksik2 = array_diff($sabit, array_keys($tr));
    check('şablonun kullandığı bütün metinler tanımlı', !$eksik2 && count($sabit) > 30, implode(',', $eksik2));
    $birlesik = array('g_bolge', 'g_donem', 'g_kaynak', 'g_buyume', 'g_bolge_alt', 'g_donem_alt', 'g_kaynak_alt', 'g_buyume_alt', 'r_k', 'r_g', 'r_r', 'r_rb');
    check('şablonun birleşik anahtarları tanımlı', !array_diff($birlesik, array_keys($tr)));
    $nedenler = array('gorselli', 'lisans', 'erisim', 'kapali', 'indirilemedi', 'baglanmadi', 'ornek_yok', 'kayit_yok');
    check('üreticinin bütün neden kodlarının metni var', !array_filter($nedenler, function ($k) use ($tr) { return empty($tr['n_' . $k]); }));

    // ---- örnek veri (üreticinin biçiminde)
    $donem = array();
    foreach (array(array('ark', 'Arkaik', 'Archaic'), array('kla', 'Klasik', 'Classical'), array('hel', 'Helenistik', 'Hellenistic'), array('rom', 'Roma İmparatorluk', 'Roman Imperial'), array('gec', 'Geç Roma', 'Late Roman')) as $d) {
        $donem[] = array('k' => $d[0], 'tr' => $d[1], 'en' => $d[2], 'aralik_tr' => 'aralık', 'aralik_en' => 'range');
    }
    $bos = array_fill(0, 6, array(0, 0, 0, 0));
    $b1  = $bos; $b1[1] = array(4, 0, 0, 0); $b1[3] = array(0, 2, 1, 8);
    $b2  = $bos; $b2[3] = array(5, 0, 0, 7); $b2[4] = array(0, 0, 3, 0); $b2[5] = array(0, 1, 0, 0);
    $ozet = array('surum' => 1, 'olcum' => '2026-12-04T00:10:00Z', 'basvuru' => 't',
        'toplam' => array('tip' => 16, 'k' => 9, 'g' => 3, 'r' => 4, 'rb' => 15, 'darphane' => 3, 'katalogda' => 2, 'rpc_tablo' => 20, 'rpc_cakisma' => 5, 'ada_tip' => 459, 'nomisma_kalan' => 10),
        'donem' => $donem,
        'bolge' => array(array('tr' => 'Aiolis </script><b>', 'en' => 'Aeolis', 'darphane' => 1, 'katalogda' => 1, 'donem' => $b1), array('tr' => 'Bithynia', 'en' => 'Bithynia', 'darphane' => 2, 'katalogda' => 1, 'donem' => $b2)),
        'kaynak' => array(array('k' => 'ocre', 'tr' => 'OCRE', 'en' => 'OCRE', 'sayi' => array(5, 0, 3, 0)), array('k' => 'cn', 'tr' => 'CN', 'en' => 'CN', 'sayi' => array(4, 3, 1, 0)), array('k' => 'rpc', 'tr' => 'RPC', 'en' => 'RPC', 'sayi' => array(0, 0, 0, 15))),
        'basamak' => array(array('tr' => 'önce', 'en' => 'before', 'tip' => 10, 'gorselli' => 6, 'darphane' => 1), array('tr' => 'sonra', 'en' => 'after', 'tip' => 16, 'gorselli' => 9, 'darphane' => 2)),
        'neden' => array(array('durum' => 0, 'kod' => 'gorselli', 'n' => 9), array('durum' => 2, 'kod' => 'kapali', 'n' => 4), array('durum' => 1, 'kod' => 'ornek_yok', 'n' => 3)),
        'disarida' => array('ada' => 459, 'darphane_tabloda_yok' => 0, 'kimliksiz' => 0));
    $uyeVeri0 = array('surum' => 1, 'metal' => array('bronz', 'gumus', 'altin', 'elektron', 'billon', 'bilinmiyor'),
        'darphane' => array(array('ad' => 'Sidegizli', 'b' => 0, 'lat' => 36.7, 'lng' => 31.3, 'kat' => 1, 'tip' => 7, 'rpc' => 10, 'romaK' => 2)),
        'hukumdar' => array(array('en' => '', 'tr' => '', 'n' => 5), array('en' => 'Hadrian', 'tr' => 'Hadrianus', 'n' => 2)),
        'kup' => array(array(0, 1, 0, 0, 1, 0, 4)));
    check('örnek özet geçerli; eksik alanlı özet geçersiz', $H::gecerliOzet($ozet) && !$H::gecerliOzet(array('surum' => 1)) && !$H::gecerliOzet(null) && !$H::gecerliOzet(array_merge($ozet, array('surum' => 2))));
    check('örnek üye verisi geçerli; boş küp geçersiz', $H::gecerliUye($uyeVeri0) && !$H::gecerliUye(array('surum' => 1, 'darphane' => array(1), 'kup' => array(), 'hukumdar' => array(1))));
    check('donemToplam', $H::donemToplam($ozet['bolge'])[3] === array(5, 2, 1, 15));

    // ---- şablon
    $ciz = function ($ozet, $uyeVeri, $dil) use ($H) {
        $uye   = (bool) $uyeVeri;
        $t     = $H::metinler($dil);
        $adres = $H::girisAdresleri('', $dil === 'en' ? '/en/coverage' : '/tr/kapsam');
        ob_start();
        include __DIR__ . '/../mod_numistr_kapsam/tmpl/default.php';

        return ob_get_clean();
    };
    $blob = function ($html, $id) {
        return preg_match('~<script type="application/json" id="' . $id . '">(.*?)</script>~s', $html, $m) ? json_decode($m[1], true) : null;
    };
    $mis = $ciz($ozet, null, 'tr');
    check('misafir: başlık sayıları (31 bilinen, 16 katalogda, %52)', strpos($mis, '<b>31</b>') !== false && strpos($mis, '<b>16</b>') !== false && strpos($mis, '%52') !== false && strpos($mis, '<b>2 / 3</b>') !== false);
    check('misafir: bölge satırları + toplam', substr_count($mis, '<tr class="nmk-bolge') === 3 && strpos($mis, 'nmk-toplam') !== false);
    check('misafir: üyelik kapısı ve adresler', strpos($mis, 'nmk-kapi') !== false && strpos($mis, 'task=signup&amp;return=%2Ftr%2Fkapsam') !== false && strpos($mis, 'task=login&amp;return=%2Ftr%2Fkapsam') !== false);
    check('misafir: üye verisi ve süzgeç yok', strpos($mis, 'nmk-veri-uye') === false && strpos($mis, 'nmk-suzgec') === false && strpos($mis, 'data-uye="0"') !== false);
    check('misafir: bölge adı kaçışlı (tabloda ve gömülü veride)', strpos($mis, '</script><b>') === false && strpos($mis, 'Aiolis &lt;/script&gt;&lt;b&gt;') !== false);
    $bo = $blob($mis, 'nmk-veri-ozet');
    check('gömülü özet okunuyor ve aynı', is_array($bo) && $bo['toplam'] === $ozet['toplam'] && $bo['bolge'][0]['tr'] === 'Aiolis </script><b>');
    check('gömülü metin okunuyor', is_array($blob($mis, 'nmk-veri-metin')) && isset($blob($mis, 'nmk-veri-metin')['d']['rb']));
    check('misafir: hücre verisi (ipucu için)', strpos($mis, 'data-h="0,2,1,8"') !== false && strpos($mis, 'data-h="9,3,4,15"') !== false);
    check('misafir: yöntem tablosu ve RPC satırı', strpos($mis, 'nmk-yontem') !== false && strpos($mis, $H::metinler('tr')['n_kapali']) !== false && strpos($mis, htmlspecialchars($H::metinler('tr')['n_rpc'], ENT_QUOTES)) !== false);
    check('misafir: ölçüm tarihi yazılı', strpos($mis, '4 Aralık 2026') !== false);
    check('misafir: sekmeler betiksiz gizli, tablo ve yöntem görünür', strpos($mis, 'id="nmk-sekmeler" role="tablist" hidden') !== false && strpos($mis, 'id="nmk-s-tablo">') !== false && strpos($mis, 'id="nmk-s-yontem">') !== false);
    $uy = $ciz($ozet, $uyeVeri0, 'tr');
    check('üye: gömülü üye verisi, süzgeçler, kapı yok', $blob($uy, 'nmk-veri-uye') === $uyeVeri0 && strpos($uy, 'id="nmk-f-huk"') !== false && strpos($uy, 'nmk-kapi') === false && strpos($uy, 'data-uye="1"') !== false);
    check('üye: aç / kapat düğmeleri', strpos($uy, 'id="nmk-ac"') !== false && strpos($uy, 'id="nmk-kapat"') !== false);
    check('darphane adı yalnız üyenin sayfasında', strpos($uy, 'Sidegizli') !== false && strpos($mis, 'Sidegizli') === false);
    $ing = $ciz($ozet, null, 'en');
    check('EN: metinler ve sayı biçimi', strpos($ing, 'known types') !== false && strpos($ing, 'Join for free') !== false && strpos($ing, '52%') !== false && strpos($ing, 'Aeolis') !== false
        && strpos($ing, '4 December 2026') !== false && strpos($ing, 'return=%2Fen%2Fcoverage') !== false && strpos($ing, 'bilinen tip') === false);

    // ---- giriş dosyası
    $params = new class {
        public $v = array();
        public function get($k, $d = null) { return $this->v[$k] ?? $d; }
    };
    $module = (object) array('id' => 1);
    $calistir = function () use ($params, $module) {
        \Joomla\CMS\Log\Log::$kayitlar = array();
        \Joomla\CMS\HTML\HTMLHelper::$cagrilar = array();
        ob_start();
        (function () use ($params, $module) { include __DIR__ . '/../mod_numistr_kapsam/mod_numistr_kapsam.php'; })();

        return ob_get_clean();
    };
    $params->v['veri_dizini'] = $td . '/yok';
    $o = $calistir();
    check('veri yok: hiçbir şey basılmaz, günlüğe yazılır', $o === '' && count(\Joomla\CMS\Log\Log::$kayitlar) === 1);
    $params->v['veri_dizini'] = $td;
    file_put_contents($td . '/ozet.json', json_encode($ozet));
    file_put_contents($td . '/uye.json', json_encode($uyeVeri0));
    \Joomla\CMS\Factory::$kim = (object) array('guest' => true);
    $o = $calistir();
    check('misafir oturumu: özet basılır, üye verisi basılmaz', strpos($o, 'id="nmk"') !== false && strpos($o, 'nmk-veri-uye') === false && strpos($o, 'Sidegizli') === false);
    $v = \Joomla\CMS\HTML\HTMLHelper::$cagrilar;
    check('biçem ve betik yükleniyor (göreli, betik ertelenmiş)', count($v) === 2 && $v[0][0] === 'stylesheet' && $v[0][1] === 'mod_numistr_kapsam/kapsam.css' && $v[1][0] === 'script' && $v[1][1] === 'mod_numistr_kapsam/kapsam.js'
        && !empty($v[1][2]['relative']) && !empty($v[1][3]['defer']));
    \Joomla\CMS\Factory::$kim = null;
    check('kimlik yok: misafir gibi', strpos($calistir(), 'nmk-veri-uye') === false);
    \Joomla\CMS\Factory::$kim = (object) array('guest' => false);
    $o = $calistir();
    check('üye oturumu: üye verisi basılır', strpos($o, 'nmk-veri-uye') !== false && strpos($o, 'Sidegizli') !== false && strpos($o, 'nmk-kapi') === false);
    \Joomla\CMS\Factory::$dil = 'en-GB';
    check('EN dil etiketi: İngilizce sayfa', strpos($calistir(), 'known types') !== false);
    \Joomla\CMS\Factory::$dil = 'tr-TR';
    file_put_contents($td . '/uye.json', '{"surum":1}');
    $o = $calistir();
    check('bozuk üye verisi: yalnız özet, günlüğe yazılır', strpos($o, 'id="nmk"') !== false && strpos($o, 'nmk-veri-uye') === false && count(\Joomla\CMS\Log\Log::$kayitlar) === 1);
    file_put_contents($td . '/ozet.json', '{"surum":1}');
    check('bozuk özet: hiçbir şey basılmaz', $calistir() === '');
    array_map('unlink', glob($td . '/*'));
    @rmdir($td);

    // ---- kurulum dosyası
    $xml = simplexml_load_file(__DIR__ . '/../mod_numistr_kapsam/mod_numistr_kapsam.xml');
    $dosyalar = array();
    foreach ($xml->files->children() as $c) { $dosyalar[] = (string) $c; }
    check('kurulum: giriş, yardımcı, tmpl, language listede', $dosyalar === array('mod_numistr_kapsam.php', 'helper.php', 'tmpl', 'language'), implode(',', $dosyalar));
    check('kurulum: medya klasörleri ve önbellek kapalı', (string) $xml->media['destination'] === 'mod_numistr_kapsam' && count($xml->media->folder) === 2
        && (string) $xml->xpath('//field[@name="cache"]')[0]['default'] === '0');
    $dilDosyalari = array();
    foreach ($xml->languages->language as $l) { $dilDosyalari[] = (string) $l; }
    check('kurulum: dil dosyaları var', count($dilDosyalari) === 4 && !array_filter($dilDosyalari, function ($f) { return !is_file(__DIR__ . '/../mod_numistr_kapsam/' . $f); }));
    $ini = function ($d) { return array_keys((array) parse_ini_file(__DIR__ . '/../mod_numistr_kapsam/language/' . $d . '/mod_numistr_kapsam.ini')); };
    check('dil dosyası anahtarları TR = EN', $ini('tr-TR') === $ini('en-GB') && count($ini('tr-TR')) === 7);

    echo "\n{$gecti} passed, {$kaldi} failed\n";
    exit($kaldi ? 1 : 0);
}
