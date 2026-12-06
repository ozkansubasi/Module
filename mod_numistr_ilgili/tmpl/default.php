<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_ilgili
 *
 * $veri['bloklar']: tur =
 *   sikke    (görselli sikke kartı ızgarası) | liste (yazı bağlantıları) | baglanti (yerleşim sayfası) |
 *   hukumdar (hükümdar + sikke sayısı) |
 *   kart     (aynı serinin yazıları: giriş görselli kart; görsel yoksa seri adıyla yer tutucu) |
 *   cta      (uygulama kartı: fotoğrafla tanıma) |
 *   video    (1.3.0: YouTube; tıklayana dek YouTube'a istek yok — küçük resim sitede, oynatıcı tıklayınca nocookie;
 *             1.5.2: ortalı düzen — başlık üstte, künye altta, bölüm başlığı ve YouTube uyarısı yok) |
 *   atif     (1.5.0: alıntı ve kaynak gösterme kutusu + önerilen atıf; blog yazısı ve yerleşim sayfasının sonunda) |
 *   paylas   (1.7.0: paylaş satırı — cihazın paylaşım penceresi + WhatsApp, Facebook, X, Telegram, e-posta, bağlantıyı kopyala;
 *             yalnız bağlantı, harici betik yok) |
 *   ust      (bolum=ust: seri rozeti, tarih, okuma süresi, dönem; bölge / yer / hükümdar çipleri; başlığın üstünde).
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
$tarihYaz = function ($t) {
    return $t ? HTMLHelper::_('date', $t, Text::_('DATE_FORMAT_LC3')) : '';
};

if (($veri['bloklar'][0]['tur'] ?? '') === 'ust') :
    $u = $veri['bloklar'][0];
    ?>
<div class="nmi-ust">
    <?php if (!empty($u['seri']['baslik'])) : ?>
        <a class="nmi-ust-seri" href="<?php echo $h($u['seri']['url']); ?>"><?php echo $h($u['seri']['baslik']); ?></a>
    <?php endif; ?>
    <p class="nmi-ust-meta">
        <?php if ($u['tarih']) : ?><time datetime="<?php echo $h(substr((string) $u['tarih'], 0, 10)); ?>"><?php echo $h($tarihYaz($u['tarih'])); ?></time><?php endif; ?>
        <span aria-hidden="true">·</span>
        <span><?php echo $h(Text::sprintf('MOD_NUMISTR_ILGILI_OKUMA_SURESI', (int) $u['dakika'])); ?></span>
        <?php if (!empty($u['donem'])) : ?>
            <span aria-hidden="true">·</span>
            <span class="nmi-ust-donem"><?php echo $h(Text::sprintf(count($u['donem']) > 1 ? 'MOD_NUMISTR_ILGILI_DONEM_COK' : 'MOD_NUMISTR_ILGILI_DONEM_TEK',
                implode(Text::_('MOD_NUMISTR_ILGILI_VE'), $u['donem']))); ?></span>
        <?php endif; ?>
    </p>
    <?php if (!empty($u['cipler'])) : ?>
        <ul class="nmi-ust-cipler" aria-label="<?php echo $h(Text::_('MOD_NUMISTR_ILGILI_ETIKETLER')); ?>">
            <?php foreach ($u['cipler'] as $c) : ?>
                <li><a class="nmi-cip nmi-cip-<?php echo $h($c['tur']); ?>" href="<?php echo $h($c['url']); ?>"><?php echo $h($c['ad']); ?></a></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
    return;
endif;
?>
<div class="numistr-ilgili<?php echo ($veri['bolum'] ?? '') === 'video' ? ' numistr-ilgili-ustvideo' : ''; ?>">
<?php foreach ($veri['bloklar'] as $blok) :
    list($anahtar, $arg) = $blok['baslik'];
    $baslik = $arg !== '' ? Text::sprintf($anahtar, $arg) : Text::_($anahtar);
    ?>
    <section class="numistr-ilgili-blok numistr-ilgili-<?php echo $h($blok['tur']); ?> uk-margin-medium-top">
        <?php // 1.5.2: video bloğunda bölüm başlığı yok; videonun kendi başlığı videonun üstünde yazar. ?>
        <?php if ($blok['tur'] !== 'cta' && $blok['tur'] !== 'video') : ?>
            <h3 class="uk-h4 uk-margin-small-bottom"><?php echo $h($baslik); ?></h3>
        <?php endif; ?>

        <?php if ($blok['tur'] === 'kart') : ?>
            <div class="uk-grid-small uk-child-width-1-2 uk-child-width-1-4@m" uk-grid>
                <?php foreach ($blok['ogeler'] as $o) : ?>
                    <div>
                        <a class="nmi-kart uk-card uk-card-default uk-card-small uk-display-block uk-link-reset" href="<?php echo $h($o['url']); ?>">
                            <div class="nmi-kart-gorsel uk-background-muted">
                                <?php if (!empty($o['gorsel'])) : ?>
                                    <img src="<?php echo $h($o['gorsel']); ?>" alt="" loading="lazy">
                                <?php else : ?>
                                    <span class="nmi-kart-yer"><?php echo $h($arg); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="uk-card-body uk-padding-small">
                                <span class="nmi-kart-baslik"><?php echo $h($o['baslik']); ?></span>
                                <?php if (!empty($o['tarih'])) : ?>
                                    <span class="nmi-kart-tarih uk-text-meta"><?php echo $h($tarihYaz($o['tarih'])); ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($blok['tur'] === 'video') : ?>
            <div class="nmi-video-liste">
                <?php foreach ($blok['ogeler'] as $o) :
                    $ad = $o['baslik'] !== '' ? $o['baslik'] : 'YouTube';
                    $ld = ModNumistrIlgiliHelper::videoJsonLd($o);
                    ?>
                    <figure class="nmi-video nmi-video-<?php echo $h($o['bicim']); ?>">
                        <?php // Üst yerleşimde (bolum=video) yazının başlığıyla aynı olan video başlığı yinelenmez. ?>
                        <?php if ($o['baslik'] !== '' && ($o['baslik_goster'] ?? true)) : ?>
                            <figcaption class="nmi-video-ust"><h3 class="uk-h4 nmi-video-baslik"><?php echo $h($o['baslik']); ?></h3></figcaption>
                        <?php endif; ?>
                        <div class="nmi-video-cerceve">
                            <button type="button" class="nmi-video-oynat" data-nmi-yt="<?php echo $h($o['yt']); ?>" data-nmi-baslik="<?php echo $h($ad); ?>"
                                    aria-label="<?php echo $h(Text::sprintf('MOD_NUMISTR_ILGILI_VIDEO_OYNAT', $ad)); ?>">
                                <?php if ($o['resim'] !== '') : ?>
                                    <img src="<?php echo $h($o['resim']); ?>" alt="" loading="lazy" decoding="async">
                                <?php else : ?>
                                    <span class="nmi-video-yer"><?php echo $h($ad); ?></span>
                                <?php endif; ?>
                                <span class="nmi-video-simge" aria-hidden="true"><svg viewBox="0 0 64 64" width="64" height="64" focusable="false"><circle cx="32" cy="32" r="31" fill="rgba(43,36,24,.82)" stroke="#fff" stroke-width="2"/><path d="M26 20 46 32 26 44Z" fill="#fff"/></svg></span>
                                <?php if ($o['sure'] !== '') : ?>
                                    <span class="nmi-video-sure"><?php echo $h($o['sure']); ?></span>
                                <?php endif; ?>
                            </button>
                        </div>
                        <div class="nmi-video-alt">
                            <a class="nmi-video-izle" href="<?php echo $h($o['izle']); ?>" target="_blank" rel="noopener"><?php echo $h(Text::_('MOD_NUMISTR_ILGILI_VIDEO_IZLE')); ?> ↗</a>
                            <?php if ($o['kunye'] !== '') : ?>
                                <details class="nmi-video-kunye">
                                    <summary><?php echo $h(Text::_('MOD_NUMISTR_ILGILI_VIDEO_KUNYE')); ?></summary>
                                    <p><?php echo $h($o['kunye']); ?></p>
                                </details>
                            <?php endif; ?>
                        </div>
                    </figure>
                    <?php if ($ld) : ?>
                        <script type="application/ld+json"><?php echo json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>

        <?php elseif ($blok['tur'] === 'atif') :
            $o = $blok['ogeler'][0];
            ?>
            <div class="nmi-atif uk-text-small" style="border-left:3px solid #b8955a;padding:10px 14px;background:rgba(184,149,90,.07)">
                <p class="uk-margin-remove"><?php echo $h(Text::_('MOD_NUMISTR_ILGILI_ATIF_METIN')); ?></p>
                <p class="uk-margin-small-top uk-margin-remove-bottom"><strong><?php echo $h(Text::_('MOD_NUMISTR_ILGILI_ATIF_ONERILEN')); ?>:</strong>
                    <?php echo $h($o['metin']); ?> (<?php echo $h(Text::_('MOD_NUMISTR_ILGILI_ATIF_ERISIM')); ?>)</p>
                <p class="uk-margin-small-top uk-margin-remove-bottom"><a href="<?php echo $h($o['kosul']); ?>"><?php echo $h(Text::_('MOD_NUMISTR_ILGILI_ATIF_AYRINTI')); ?></a></p>
            </div>

        <?php elseif ($blok['tur'] === 'paylas') :
            $o = $blok['ogeler'][0];
            ?>
            <div class="nmi-paylas uk-flex uk-flex-middle uk-flex-wrap" style="gap:10px"
                 data-nmi-url="<?php echo $h($o['url']); ?>" data-nmi-baslik="<?php echo $h($o['baslik']); ?>">
                <?php // Cihazın kendi paylaşım penceresi: tarayıcı destekliyorsa betik görünür yapar (telefonlarda). ?>
                <button type="button" class="uk-button uk-button-default uk-button-small nmi-paylas-cihaz" hidden>
                    <span uk-icon="icon: social; ratio: .8" aria-hidden="true"></span> <?php echo $h(Text::_('MOD_NUMISTR_ILGILI_PAYLAS_DUGME')); ?>
                </button>
                <?php foreach ($o['aglar'] as $a) :
                    $ad = $a['ad'] !== '' ? Text::sprintf('MOD_NUMISTR_ILGILI_PAYLAS_AG', $a['ad']) : Text::_('MOD_NUMISTR_ILGILI_PAYLAS_EPOSTA');
                    ?>
                    <a class="uk-icon-button nmi-paylas-ag" uk-icon="<?php echo $h($a['ag']); ?>" href="<?php echo $h($a['url']); ?>"
                       data-nmi-ag="<?php echo $h($a['ag']); ?>" aria-label="<?php echo $h($ad); ?>" title="<?php echo $h($ad); ?>"
                       <?php if ($a['ag'] !== 'mail') : ?>target="_blank" rel="noopener noreferrer nofollow"<?php endif; ?>></a>
                <?php endforeach; ?>
                <button type="button" class="uk-icon-button nmi-paylas-kopya" uk-icon="link"
                        aria-label="<?php echo $h(Text::_('MOD_NUMISTR_ILGILI_PAYLAS_KOPYA')); ?>" title="<?php echo $h(Text::_('MOD_NUMISTR_ILGILI_PAYLAS_KOPYA')); ?>"></button>
                <span class="nmi-paylas-durum uk-text-small uk-text-muted" role="status" aria-live="polite"
                      data-nmi-tamam="<?php echo $h(Text::_('MOD_NUMISTR_ILGILI_PAYLAS_KOPYALANDI')); ?>"></span>
            </div>

        <?php elseif ($blok['tur'] === 'cta') : ?>
            <div class="nmi-cta">
                <div class="nmi-cta-metin">
                    <h3 class="uk-h4 uk-margin-remove"><?php echo $h($baslik); ?></h3>
                    <p class="uk-margin-small-top uk-margin-remove-bottom"><?php echo $h(Text::_('MOD_NUMISTR_ILGILI_UYGULAMA_METIN')); ?></p>
                </div>
                <a class="nmi-cta-dugme" href="<?php echo $h($blok['ogeler'][0]['url']); ?>"><?php echo $h(Text::_('MOD_NUMISTR_ILGILI_UYGULAMA_DUGME')); ?></a>
            </div>

        <?php elseif ($blok['tur'] === 'sikke') : ?>
            <div class="uk-grid-small uk-child-width-1-2 uk-child-width-1-4@m" uk-grid>
                <?php foreach ($blok['ogeler'] as $o) : ?>
                    <div>
                        <a class="uk-card uk-card-default uk-card-small uk-display-block uk-link-reset" href="<?php echo $h($o['url']); ?>">
                            <div class="uk-card-media-top uk-background-muted uk-flex uk-flex-center uk-flex-middle" style="aspect-ratio:1/1;overflow:hidden">
                                <?php if (!empty($o['gorsel'])) : ?>
                                    <img src="<?php echo $h($o['gorsel']); ?>" alt="<?php echo $h($o['baslik']); ?>" loading="lazy"
                                         style="width:100%;height:100%;object-fit:contain">
                                <?php else : ?>
                                    <span class="uk-text-muted" uk-icon="icon: image; ratio: 2"></span>
                                <?php endif; ?>
                            </div>
                            <div class="uk-card-body uk-padding-small uk-text-small"><?php echo $h($o['baslik']); ?></div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

        <?php elseif ($blok['tur'] === 'hukumdar') : ?>
            <ul class="uk-subnav uk-subnav-divider uk-margin-remove-bottom">
                <?php foreach ($blok['ogeler'] as $o) : ?>
                    <li><span><?php echo $h($o['ad']); ?> <span class="uk-text-muted">(<?php echo (int) $o['n']; ?>)</span></span></li>
                <?php endforeach; ?>
            </ul>

        <?php elseif ($blok['tur'] === 'baglanti') : ?>
            <ul class="uk-list">
                <?php foreach ($blok['ogeler'] as $o) : ?>
                    <li><a class="uk-button uk-button-default uk-button-small" href="<?php echo $h($o['url']); ?>"><?php echo $h($o['baslik']); ?> →</a></li>
                <?php endforeach; ?>
            </ul>

        <?php else : ?>
            <ul class="uk-list uk-list-bullet">
                <?php foreach ($blok['ogeler'] as $o) : ?>
                    <li><a href="<?php echo $h($o['url']); ?>"><?php echo $h($o['baslik']); ?></a></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
<?php endforeach; ?>
</div>
