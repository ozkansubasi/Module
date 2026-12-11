<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_sikke_bilgi
 *
 * YOOtheme açıklama listesinin (description_list, grid-2, disc, muted, başlık kalın) işaretlemesi birebir:
 * görünüm değişmez, mod_numistr_harita aynı .el-item / .el-title / .el-content yapısını okur.
 *
 * @var array $satirlar  ModNumistrSikkeBilgiHelper::satirlar()
 */

defined('_JEXEC') or die;

$kac = function ($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
};
?>
<ul class="uk-list uk-list-disc uk-list-muted nm-sikke-bilgi">
<?php foreach ($satirlar as $s) : ?>
    <li class="el-item nm-sikke-bilgi-<?php echo $kac($s['anahtar']); ?>"<?php echo $s['gizli'] ? ' hidden' : ''; ?>>
        <div class="uk-child-width-expand uk-grid-small" uk-grid>
            <div class="uk-width-medium uk-text-break">
                <div class="el-title uk-margin-remove uk-text-bold"><?php echo $kac($s['baslik']); ?></div>
            </div>
            <div>
                <div class="el-content uk-panel"><?php if ($s['bag'] !== '') : ?><a class="uk-margin-remove-last-child" href="<?php echo $kac($s['bag']); ?>"><?php echo $kac($s['metin']); ?></a><?php else : ?><?php echo $kac($s['metin']); ?><?php endif; ?></div>
            </div>
        </div>
    </li>
<?php endforeach; ?>
</ul>
