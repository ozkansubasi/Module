<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_kapsam
 *
 * Kapsam sayfası ("Anadolu sikkeleri matrisi"): kapsamdaki darphanelerden bilinen sikke tipleri ve kataloğun bunların ne
 * kadarını içerdiği. Kararlar (kullanıcı, 3–4 Ara 2026): özet herkese açık; süzgeçler ve darphane ayrıntısı ücretsiz üyeye;
 * RPC yalnız darphane başına tahmin olarak; kırmızının iki türü ayrı gösterilir.
 * Veri sunucudaki üreticiden gelir (scripts/sunucu/kapsam_uret.php → ozet.json, uye.json; web kökü dışında). Veri yoksa ya da
 * bozuksa modül hiçbir şey basmaz; hata sayfayı düşürmez (günlüğe yazılır). Çıktı kullanıcıya göre değiştiği için modül
 * önbelleği kapalıdır (misafir sayfası Joomla sayfa önbelleğinden gelir).
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Uri\Uri;

require_once __DIR__ . '/helper.php';

try {
    $dizin = (string) $params->get('veri_dizini', ModNumistrKapsamHelper::VERI_DIZINI);
    $ozet  = ModNumistrKapsamHelper::oku($dizin, 'ozet.json');

    if (!ModNumistrKapsamHelper::gecerliOzet($ozet)) {
        Log::add('mod_numistr_kapsam: ozet.json yok ya da geçersiz (' . $dizin . ')', Log::WARNING, 'mod_numistr_kapsam');

        return;
    }

    $app = Factory::getApplication();
    $dil = strpos(strtolower((string) $app->getLanguage()->getTag()), 'en') === 0 ? 'en' : 'tr';
    $kim = $app->getIdentity();
    $uye = $kim && !$kim->guest;

    // Darphane ayrıntısı yalnız oturum açmış üyenin sayfasına basılır (misafirin HTML'inde hiç yer almaz).
    $uyeVeri = $uye ? ModNumistrKapsamHelper::oku($dizin, 'uye.json') : null;

    if ($uyeVeri !== null && !ModNumistrKapsamHelper::gecerliUye($uyeVeri)) {
        Log::add('mod_numistr_kapsam: uye.json geçersiz; yalnız özet basıldı', Log::WARNING, 'mod_numistr_kapsam');
        $uyeVeri = null;
    }

    $donus = (string) $params->get($dil === 'en' ? 'sayfa_en' : 'sayfa_tr', $dil === 'en' ? '/en/coverage' : '/tr/kapsam');
    $adres = ModNumistrKapsamHelper::girisAdresleri(Uri::root(true), $donus);
    $t     = ModNumistrKapsamHelper::metinler($dil);

    // Sürüm = dosya zamanı: Cloudflare biçemi ve betiği adresle önbelleğe alıyor (mod_numistr_ilgili ile aynı yöntem).
    foreach (array('css/kapsam.css' => 'stylesheet', 'js/kapsam.js' => 'script') as $dosya => $tur) {
        $surum = @filemtime(JPATH_ROOT . '/media/mod_numistr_kapsam/' . $dosya);
        HTMLHelper::_($tur, 'mod_numistr_kapsam/' . basename($dosya), array('version' => $surum ? (string) $surum : 'auto', 'relative' => true),
            $tur === 'script' ? array('defer' => true) : array());
    }

    require ModuleHelper::getLayoutPath('mod_numistr_kapsam', $params->get('layout', 'default'));
} catch (\Throwable $e) {
    Log::add('mod_numistr_kapsam: ' . $e->getMessage(), Log::WARNING, 'mod_numistr_kapsam');
}
