<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_ilgili
 *
 * Yer / hükümdar bağlantılı "ilgili içerik" blokları (ADR-010). Yalnız makale sayfasında (com_content, view=article)
 * çalışır; sayfa ilgisizse ya da veri yoksa hiçbir şey basmaz. Hata sayfayı asla düşürmez (günlüğe yazılır).
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\PluginHelper;

require_once __DIR__ . '/helper.php';

$app = Factory::getApplication();

if ($app->input->getCmd('option') !== 'com_content' || $app->input->getCmd('view') !== 'article') {
    return;
}

$makaleId = $app->input->getInt('id', 0);

if ($makaleId <= 0) {
    return;
}

$dil = $app->getLanguage()->getTag();

$cacheparams               = new \stdClass();
$cacheparams->cachemode    = 'safeuri';
$cacheparams->class        = 'ModNumistrIlgiliHelper';
$cacheparams->method       = 'veri';
$secenek = array(
    'bolum'      => (string) $params->get('bolum', 'alt'),
    'blog'       => (string) $params->get('blog_kategorileri', ModNumistrIlgiliHelper::BLOG_KATEGORILERI),
    'seri_limit' => (int) $params->get('seri_limit', 4),
    'yazi_limit' => (int) $params->get('yazi_limit', 6),
    'cta'        => (int) $params->get('cta', 1),
    'okuma_hizi' => (int) $params->get('okuma_hizi', ModNumistrIlgiliHelper::OKUMA_HIZI),
    // 1.6.0: blog yazısında videoyu içerik eklentisi başlığın altında çizer; eklenti kapalıysa video alt bölümde kalır.
    // Eklentinin durumu istekten bağımsızdır (önbellekli sayfada da aynı sonucu verir).
    'video_ustte' => PluginHelper::isEnabled('content', 'numistr') ? 1 : 0,
);

$cacheparams->methodparams = array($makaleId, $dil, (int) $params->get('limit', 8), $secenek);
$cacheparams->modeparams   = array('option' => 'WORD', 'view' => 'WORD', 'id' => 'INT', 'lang' => 'CMD');

try {
    $veri = ModuleHelper::moduleCache($module, $params, $cacheparams);
} catch (\Throwable $e) {
    Log::add('mod_numistr_ilgili: ' . $e->getMessage(), Log::WARNING, 'mod_numistr_ilgili');

    return;
}

if (empty($veri['bloklar'])) {
    return;
}

// Okunabilirlik + blok biçemi yalnız blog yazısında (makale gövdesini de etkilediği için sikke / yerleşim sayfasında yüklenmez).
if (!empty($veri['blog'])) {
    // Sürüm = dosya zamanı: Cloudflare biçemi adresle önbelleğe alıyor; Joomla 'auto' sürümü dosya değişince değişmiyordu (1.2.0'da TR eski CSS)
    $surum = @filemtime(JPATH_ROOT . '/media/mod_numistr_ilgili/css/ilgili.css');
    HTMLHelper::_('stylesheet', 'mod_numistr_ilgili/ilgili.css', array('version' => $surum ? (string) $surum : 'auto', 'relative' => true));
}

// Video bloğu (1.3.0): biçem + oynatma betiği yalnız video olan sayfada; sürüm dosya zamanı (Cloudflare, yukarıdaki not).
if (in_array('video', array_column($veri['bloklar'], 'tur'), true)) {
    foreach (array('css/video.css' => 'stylesheet', 'js/video.js' => 'script') as $dosya => $tur) {
        $surum = @filemtime(JPATH_ROOT . '/media/mod_numistr_ilgili/' . $dosya);
        HTMLHelper::_($tur, 'mod_numistr_ilgili/' . basename($dosya), array('version' => $surum ? (string) $surum : 'auto', 'relative' => true),
            $tur === 'script' ? array('defer' => true) : array());
    }
}

// Paylaş satırı (1.7.0): cihazın paylaşım penceresi ve "bağlantıyı kopyala" için küçük betik; sürüm dosya zamanı.
if (in_array('paylas', array_column($veri['bloklar'], 'tur'), true)) {
    $surum = @filemtime(JPATH_ROOT . '/media/mod_numistr_ilgili/js/paylas.js');
    HTMLHelper::_('script', 'mod_numistr_ilgili/paylas.js', array('version' => $surum ? (string) $surum : 'auto', 'relative' => true),
        array('defer' => true));
}

require ModuleHelper::getLayoutPath('mod_numistr_ilgili', $params->get('layout', 'default'));
