<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_kapsam
 *
 * Kapsam sayfası. Özet (başlık sayıları, dağılım çubuğu, bölge tablosu, yöntem) sunucuda basılır ve herkese açıktır;
 * betik olmadan da okunur. Süzgeçler ve darphane ayrıntısı yalnız oturum açmış üyeye basılır ($uyeVeri).
 * Değişkenler: $ozet, $uyeVeri (dizi | null), $uye (bool), $dil ('tr' | 'en'), $t (metinler), $adres (giris, kayit).
 */

defined('_JEXEC') or die;

$H   = 'ModNumistrKapsamHelper';
$h   = static function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$N   = static function ($n) use ($H, $dil) { return $H::sayi($n, $dil); };
$Y   = static function ($a, $b) use ($H, $dil) { return $H::yuzde($a, $b, $dil); };
$top = $ozet['toplam'];
$dort = array((int) $top['k'], (int) $top['g'], (int) $top['r'], (int) $top['rb']);
$bil  = $H::bilinen($dort);
$durumAd = array('k' => $t['d_k'], 'g' => $t['d_g'], 'r' => $t['d_r'], 'rb' => $t['d_rb']);
$donemler = $ozet['donem'];
$nD       = count($donemler);

$ince = static function (array $a) use ($H) {
    $o = '<span class="nmk-ince">';

    foreach ($H::parcalar($a) as $p) {
        $o .= '<i class="nmk-d-' . $p[0] . '" style="flex:' . $p[1] . ' 1 0"></i>';
    }

    return $o . '</span>';
};
$hucre = static function (array $a, $ad) use ($H, $h, $N, $ince) {
    $tt = $H::bilinen($a);

    if ($tt <= 0) {
        return '<td class="nmk-bos">–</td>';
    }

    return '<td data-h="' . implode(',', array_map('intval', array_slice($a, 0, 4))) . '" data-ad="' . $h($ad) . '" tabindex="0"><span class="nmk-hucre"><span>'
        . $N($tt) . '</span>' . $ince($a) . '</span></td>';
};
?>
<div class="nmk" id="nmk" data-dil="<?php echo $h($dil); ?>" data-uye="<?php echo $uyeVeri ? 1 : 0; ?>">

    <div class="nmk-sayilar" id="nmk-sayilar">
        <div class="nmk-sayi"><b><?php echo $N($bil); ?></b><span><?php echo $h($t['bilinen_tip']); ?></span><em><?php echo $h($t['bilinen_alt']); ?></em></div>
        <div class="nmk-sayi"><b><?php echo $N($top['tip']); ?></b><span><?php echo $h($t['katalogda_tip']); ?></span><em><?php echo $h(sprintf($t['oran'], $Y($top['tip'], $bil))); ?></em></div>
        <div class="nmk-sayi"><b><?php echo $N($top['k']); ?></b><span><?php echo $h($t['gorselli_tip']); ?></span><em><?php echo $h(sprintf($t['oran'], $Y($top['k'], $bil))); ?></em></div>
        <div class="nmk-sayi"><b><?php echo $N($top['katalogda']) . ' / ' . $N($top['darphane']); ?></b><span><?php echo $h($t['darphane_kat']); ?></span><em><?php echo $h($t['darphane_alt']); ?></em></div>
    </div>

    <div class="nmk-butun">
        <div class="nmk-yuksek" id="nmk-yuksek" role="img" aria-label="<?php echo $h(implode(', ', array_map(function ($p) use ($durumAd, $N) { return $durumAd[$p[0]] . ' ' . $N($p[1]); }, $H::parcalar($dort)))); ?>">
            <?php foreach ($H::parcalar($dort) as $p) : ?>
                <i class="nmk-d-<?php echo $p[0]; ?>" style="flex:<?php echo $p[1]; ?> 1 0"><?php echo $p[1] / $bil > 0.07 ? $h($Y($p[1], $bil)) : ''; ?></i>
            <?php endforeach; ?>
        </div>
        <div class="nmk-aciklama" id="nmk-aciklama">
            <?php foreach (ModNumistrKapsamHelper::DURUM as $i => $k) : ?>
                <span><i class="nmk-kutu nmk-d-<?php echo $k; ?>"></i><?php echo $h($durumAd[$k]); ?> · <b><?php echo $N($dort[$i]); ?></b></span>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($uyeVeri) : ?>
        <div class="nmk-suzgec" id="nmk-suzgec">
            <label><?php echo $h($t['f_bolge']); ?><select id="nmk-f-bolge" class="uk-select uk-form-small"></select></label>
            <label><?php echo $h($t['f_donem']); ?><select id="nmk-f-donem" class="uk-select uk-form-small"></select></label>
            <label><?php echo $h($t['f_huk']); ?><select id="nmk-f-huk" class="uk-select uk-form-small"></select></label>
            <label><?php echo $h($t['f_metal']); ?><select id="nmk-f-metal" class="uk-select uk-form-small"></select></label>
            <label><?php echo $h($t['f_kaynak']); ?><select id="nmk-f-kaynak" class="uk-select uk-form-small"></select></label>
            <button class="nmk-duz" id="nmk-temizle" type="button"><?php echo $h($t['f_temizle']); ?></button>
        </div>
        <p class="nmk-uyari" id="nmk-uyari" hidden></p>
    <?php endif; ?>

    <div class="nmk-sekmeler" id="nmk-sekmeler" role="tablist" hidden>
        <button type="button" role="tab" data-s="tablo" aria-selected="true"><?php echo $h($t['sekme_tablo']); ?></button>
        <button type="button" role="tab" data-s="grafik" aria-selected="false"><?php echo $h($t['sekme_grafik']); ?></button>
        <button type="button" role="tab" data-s="yontem" aria-selected="false"><?php echo $h($t['sekme_yontem']); ?></button>
    </div>

    <section class="nmk-bolum" id="nmk-s-tablo">
        <?php if (!$uyeVeri) : ?>
            <div class="nmk-kapi">
                <b><?php echo $h($t['kapi_baslik']); ?></b>
                <span><?php echo $h($t['kapi_metin']); ?></span>
                <span class="nmk-kapi-dugme">
                    <a class="uk-button uk-button-primary uk-button-small nmk-dugme" href="<?php echo $h($adres['kayit']); ?>" rel="nofollow"><?php echo $h($t['kapi_kayit']); ?></a>
                    <a class="uk-button uk-button-default uk-button-small nmk-dugme" href="<?php echo $h($adres['giris']); ?>" rel="nofollow"><?php echo $h($t['kapi_giris']); ?></a>
                </span>
            </div>
        <?php else : ?>
            <div class="nmk-dugmeler">
                <button class="nmk-duz" id="nmk-ac" type="button"><?php echo $h($t['ac']); ?></button>
                <button class="nmk-duz" id="nmk-kapat" type="button"><?php echo $h($t['kapat']); ?></button>
            </div>
        <?php endif; ?>
        <div class="nmk-tasiyici">
            <table class="nmk-matris" id="nmk-matris">
                <thead>
                    <tr>
                        <th><?php echo $h($t[$uyeVeri ? 'th_bolge_dar' : 'th_bolge']); ?></th>
                        <?php foreach ($donemler as $d) : ?>
                            <th><?php echo $h($d[$dil]); ?><small><?php echo $h($d['aralik_' . $dil]); ?></small></th>
                        <?php endforeach; ?>
                        <th><?php echo $h($t['th_toplam']); ?></th>
                        <th><?php echo $h($t['th_katalogda']); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ozet['bolge'] as $b) : $bt = $H::topla($b['donem']); ?>
                        <tr class="nmk-bolge">
                            <td><?php echo $h($b[$dil]); ?> <span class="nmk-yok"><?php echo (int) $b['katalogda'] . ' / ' . (int) $b['darphane'] . ' ' . $h($t['js_darphane']); ?></span></td>
                            <?php for ($p = 0; $p < $nD; $p++) : echo $hucre($b['donem'][$p], $b[$dil] . ' · ' . $donemler[$p][$dil]); endfor; ?>
                            <?php echo $hucre($bt, $b[$dil] . ' · ' . $t['th_toplam']); ?>
                            <td><?php echo $h($Y($H::katalog($bt), $H::bilinen($bt))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php $dt = $H::donemToplam($ozet['bolge']); ?>
                    <tr class="nmk-bolge nmk-toplam">
                        <td><?php echo $h($t['satir_toplam']); ?></td>
                        <?php for ($p = 0; $p < $nD; $p++) : echo $hucre($dt[$p], $t['satir_toplam'] . ' · ' . $donemler[$p][$dil]); endfor; ?>
                        <?php echo $hucre($dort, $t['satir_toplam']); ?>
                        <td><?php echo $h($Y($top['tip'], $bil)); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="nmk-yok"><?php echo $h($t['tablo_not']); ?></p>
    </section>

    <section class="nmk-bolum" id="nmk-s-grafik" hidden>
        <div class="nmk-grafikler">
            <?php foreach (array('bolge', 'donem', 'kaynak', 'buyume') as $g) : ?>
                <figure>
                    <figcaption><h3><?php echo $h($t['g_' . $g]); ?></h3><small><?php echo $h($t['g_' . $g . '_alt']); ?></small></figcaption>
                    <div id="nmk-g-<?php echo $g; ?>"></div>
                    <button class="nmk-baglanti" data-tablo="nmk-g-<?php echo $g; ?>" type="button"><?php echo $h($t['js_tablo_goster']); ?></button>
                    <div class="nmk-gizli-tablo nmk-tasiyici" id="nmk-g-<?php echo $g; ?>-t" hidden></div>
                </figure>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="nmk-bolum" id="nmk-s-yontem">
        <div class="nmk-yontem">
            <section>
                <h3><?php echo $h($t['y_renk']); ?></h3>
                <div class="nmk-tasiyici">
                    <table>
                        <thead><tr><th><?php echo $h($t['y_th_renk']); ?></th><th><?php echo $h($t['y_th_durum']); ?></th><th><?php echo $h($t['y_th_tip']); ?></th></tr></thead>
                        <tbody>
                            <?php foreach ($ozet['neden'] as $n) : $k = ModNumistrKapsamHelper::DURUM[(int) $n['durum']] ?? 'g'; ?>
                                <tr><td><i class="nmk-kutu nmk-d-<?php echo $k; ?>"></i> <?php echo $h($t['r_' . $k]); ?></td><td><?php echo $h($t['n_' . $n['kod']] ?? $n['kod']); ?></td><td><?php echo $N($n['n']); ?></td></tr>
                            <?php endforeach; ?>
                            <tr><td><i class="nmk-kutu nmk-d-rb"></i> <?php echo $h($t['r_rb']); ?></td><td><?php echo $h($t['n_rpc']); ?></td><td><?php echo $N($top['rb']); ?></td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
            <section>
                <h3><?php echo $h($t['y_bilinen']); ?></h3>
                <ul>
                    <li><?php echo $h($t['y_b1']); ?></li>
                    <li><?php echo $h(sprintf($t['y_b2'], $N($top['tip']), $N($top['nomisma_kalan'] ?? 0))); ?></li>
                    <li><?php echo $h(sprintf($t['y_b3'], $N($top['rpc_tablo']), $N($top['rpc_cakisma']), $N($top['rb']))); ?></li>
                    <li><?php echo $h($t['y_b4']); ?></li>
                    <li><?php echo $h($t['y_b5']); ?></li>
                </ul>
            </section>
            <section>
                <h3><?php echo $h($t['y_kapsam']); ?></h3>
                <ul>
                    <li><?php echo $h(sprintf($t['y_k1'], $N($top['darphane']), $N($top['katalogda']))); ?></li>
                    <?php if (!empty($top['ada_tip'])) : ?><li><?php echo $h(sprintf($t['y_k2'], $N($top['ada_tip']))); ?></li><?php endif; ?>
                    <li><?php echo $h($t['y_k3']); ?></li>
                    <li><?php echo $h($t['y_k4']); ?></li>
                </ul>
            </section>
            <section>
                <h3><?php echo $h($t['y_kaynak']); ?></h3>
                <ul>
                    <li><?php echo $h(sprintf($t['y_s1'], $H::tarih($ozet['olcum'] ?? '', $dil))); ?></li>
                    <li><?php echo $h($t['y_s2']); ?></li>
                    <li><?php echo $h($t['y_s3']); ?></li>
                </ul>
            </section>
        </div>
    </section>

    <script type="application/json" id="nmk-veri-ozet"><?php echo $H::gom($ozet); ?></script>
    <?php if ($uyeVeri) : ?><script type="application/json" id="nmk-veri-uye"><?php echo $H::gom($uyeVeri); ?></script><?php endif; ?>
    <script type="application/json" id="nmk-veri-metin"><?php echo $H::gom($H::betikMetni($t)); ?></script>
    <div class="nmk-ipucu" id="nmk-ipucu" hidden></div>
</div>
