<?php
/**
 * mod_numistr_kapsam önizlemesi (geliştirme aracı; Joomla'sız): şablonu verilen veriyle tek dosyalık HTML olarak basar.
 *   php Module/tests/kapsam_onizleme.php <veri_dizini> <misafir|uye> <tr|en> > onizleme.html
 * veri_dizini: kapsam_uret.php çıktısı (ozet.json, uye.json). Biçem ve betik dosyaya gömülür; site teması yoktur.
 */
define('_JEXEC', 1);
require __DIR__ . '/../mod_numistr_kapsam/helper.php';

[$dizin, $kim, $dil] = array($argv[1] ?? '', $argv[2] ?? 'misafir', ($argv[3] ?? 'tr') === 'en' ? 'en' : 'tr');
$H    = 'ModNumistrKapsamHelper';
$ozet = $H::oku($dizin, 'ozet.json');

if (!$H::gecerliOzet($ozet)) {
    fwrite(STDERR, "ozet.json okunamadı: $dizin\n");
    exit(2);
}

$uyeVeri = $kim === 'uye' ? $H::oku($dizin, 'uye.json') : null;
$uye     = (bool) $uyeVeri;
$t       = $H::metinler($dil);
$adres   = $H::girisAdresleri('', $dil === 'en' ? '/en/coverage' : '/tr/kapsam');
$medya   = __DIR__ . '/../mod_numistr_kapsam/media/';
echo '<!doctype html><html lang="' . $dil . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
    . '<title>Kapsam önizleme</title><style>body{margin:0;font-family:Nunito,system-ui,sans-serif;background:#fff}'
    . '.kap{max-width:1180px;margin:0 auto;padding:28px 16px 60px}h1{font-weight:300;color:#4a2560;font-size:34px;margin:0 0 18px}'
    . file_get_contents($medya . 'css/kapsam.css') . '</style></head><body><div class="kap"><h1>'
    . ($dil === 'en' ? 'Matrix of Anatolian coins' : 'Anadolu sikkeleri matrisi') . '</h1>';
include __DIR__ . '/../mod_numistr_kapsam/tmpl/default.php';
echo '</div><script>' . file_get_contents($medya . 'js/kapsam.js') . '</script></body></html>';
