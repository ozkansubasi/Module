<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_sikke_bilgi
 *
 * Sikke sayfasının bilgi listesi (C13). YOOtheme "Sikke Layout" (TR) ve "Sikke Layout EN" şablonlarındaki
 * açıklama listesinin yerine bu modül çağrılır. Yalnız makale sayfasında (com_content, view=article) çalışır;
 * veri yoksa hiçbir şey basmaz. Hata sayfayı asla düşürmez (günlüğe yazılır).
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Log\Log;

require_once __DIR__ . '/helper.php';

$app = Factory::getApplication();

if ($app->input->getCmd('option') !== 'com_content' || $app->input->getCmd('view') !== 'article') {
    return;
}

$makaleId = $app->input->getInt('id', 0);

if ($makaleId <= 0) {
    return;
}

try {
    $veri = ModNumistrSikkeBilgiHelper::veri($makaleId, Factory::getContainer()->get('DatabaseDriver'));
} catch (\Throwable $e) {
    Log::add('mod_numistr_sikke_bilgi: ' . $e->getMessage(), Log::WARNING, 'mod_numistr_sikke_bilgi');

    return;
}

if (!$veri || !$veri['alanlar']) {
    return;
}

$dil      = ModNumistrSikkeBilgiHelper::dil($app->getLanguage()->getTag());
$satirlar = ModNumistrSikkeBilgiHelper::satirlar($veri['baslik'], $veri['alanlar'], $dil);

if (!$satirlar) {
    return;
}

require ModuleHelper::getLayoutPath('mod_numistr_sikke_bilgi', $params->get('layout', 'default'));
