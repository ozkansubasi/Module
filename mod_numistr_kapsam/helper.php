<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_kapsam
 *
 * Kapsam sayfası ("Anadolu sikkeleri matrisi") yardımcıları. Saf işlevler: Joomla'ya bağlı değildir
 * (sınama: php Module/tests/kapsam_test.php). Veriyi sunucudaki üretici yazar (scripts/sunucu/kapsam_uret.php):
 *   ozet.json  herkese açık özet · uye.json  ücretsiz üyeye darphane ayrıntısı ve süzgeç küpü
 */

defined('_JEXEC') or die;

class ModNumistrKapsamHelper
{
    const VERI_DIZINI = '/home/numistro/kapsam/cikti';
    const SURUM       = 1;
    /** Durum sırası: görselli, görselsiz, lisans / erişim engeli, RPC'de kayıtlı (katalogda yok). */
    const DURUM = array('k', 'g', 'r', 'rb');

    /** JSON dosyasını okur; yoksa ya da bozuksa null. */
    public static function oku($dizin, $ad)
    {
        $yol = rtrim((string) $dizin, '/') . '/' . $ad;

        if (!preg_match('/^[a-z]+\.json$/', (string) $ad) || !is_file($yol) || !is_readable($yol)) {
            return null;
        }

        $veri = json_decode((string) file_get_contents($yol), true);

        return is_array($veri) ? $veri : null;
    }

    /** Özet dosyası sayfayı çizmeye yeter mi? */
    public static function gecerliOzet($o)
    {
        return is_array($o) && (int) ($o['surum'] ?? 0) === self::SURUM && !empty($o['toplam']['tip']) && !empty($o['bolge']) && !empty($o['donem'])
            && !empty($o['kaynak']) && isset($o['toplam']['rb'], $o['toplam']['k'], $o['toplam']['g'], $o['toplam']['r']);
    }

    public static function gecerliUye($u)
    {
        return is_array($u) && (int) ($u['surum'] ?? 0) === self::SURUM && !empty($u['darphane']) && !empty($u['kup']) && !empty($u['hukumdar']);
    }

    /** 21081 → "21.081" (tr) / "21,081" (en). */
    public static function sayi($n, $dil = 'tr')
    {
        return number_format((float) $n, 0, '', $dil === 'en' ? ',' : '.');
    }

    /**
     * Oran → "%36" (tr) / "36%" (en). %10'un altı ve %99–100 arası bir ondalıkla (aşağı yuvarlanır: %99,9 "%100" görünmez).
     * Payda 0 ise "–".
     */
    public static function yuzde($a, $b, $dil = 'tr')
    {
        if ($b <= 0) {
            return '–';
        }

        $o    = $a / $b;
        $ince = ($o > 0 && $o < 0.1) || ($o > 0.99 && $o < 1);
        $v    = $ince ? floor(1000 * $o) / 10 : round(100 * $o);
        $s    = $ince && floor($v) != $v ? number_format($v, 1, $dil === 'en' ? '.' : ',', '') : (string) (int) $v;

        return $dil === 'en' ? $s . '%' : '%' . $s;
    }

    /** [k,g,r,rb] hücrelerini toplar. */
    public static function topla(array $hucreler)
    {
        $t = array(0, 0, 0, 0);

        foreach ($hucreler as $h) {
            for ($i = 0; $i < 4; $i++) {
                $t[$i] += (int) ($h[$i] ?? 0);
            }
        }

        return $t;
    }

    public static function bilinen(array $a)
    {
        return (int) $a[0] + (int) $a[1] + (int) $a[2] + (int) $a[3];
    }

    public static function katalog(array $a)
    {
        return (int) $a[0] + (int) $a[1] + (int) $a[2];
    }

    /** Sıfır olmayan parçalar: [[durum kodu, sayı], …]. */
    public static function parcalar(array $a)
    {
        $p = array();

        foreach (self::DURUM as $i => $k) {
            if ((int) ($a[$i] ?? 0) > 0) {
                $p[] = array($k, (int) $a[$i]);
            }
        }

        return $p;
    }

    /** Dönem sütunlarının toplamı: [[k,g,r,rb] × dönem (+ tarihsiz)]. */
    public static function donemToplam(array $bolgeler)
    {
        $t = array();

        foreach ($bolgeler as $b) {
            foreach ($b['donem'] as $p => $h) {
                $t[$p] = self::topla(array($t[$p] ?? array(0, 0, 0, 0), $h));
            }
        }

        return $t;
    }

    /** "2026-12-03T22:02:00Z" → "4 Aralık 2026" / "4 December 2026" (Türkiye saatiyle gün). Bozuksa boş. */
    public static function tarih($iso, $dil = 'tr')
    {
        try {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $iso)) {
                return '';
            }

            $z = (new \DateTime((string) $iso, new \DateTimeZone('UTC')))->setTimezone(new \DateTimeZone('Europe/Istanbul'));
            $m = array(null, $z->format('Y'), $z->format('m'), $z->format('d'));
        } catch (\Throwable $e) {
            return '';
        }

        $ay = $dil === 'en'
            ? array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December')
            : array('Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık');

        return (int) $m[3] . ' ' . $ay[(int) $m[2] - 1] . ' ' . $m[1];
    }

    /** Giriş ve ücretsiz üyelik adresleri (plg_ajax numistrauth; mod_numistr_account ile aynı uç). Dönüş yalnız site içi yol. */
    public static function girisAdresleri($kok, $donus)
    {
        $donus = preg_match('~^/[A-Za-z0-9/_\-]*$~', (string) $donus) ? (string) $donus : '/';
        $taban = rtrim((string) $kok, '/') . '/index.php?option=com_ajax&plugin=numistrauth&format=raw';

        return array(
            'giris' => $taban . '&task=login&return=' . rawurlencode($donus),
            'kayit' => $taban . '&task=signup&return=' . rawurlencode($donus),
        );
    }

    /** JSON'u <script type="application/json"> içine güvenle gömer ("</script>" ve "<!--" kaçışlı). */
    public static function gom($veri)
    {
        return (string) json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    /** Sayfa metinleri. Anahtarlar iki dilde aynıdır (sınama denetler). `js_` ile başlayanlar betiğe de geçer. */
    public static function metinler($dil = 'tr')
    {
        $tr = array(
            'bilinen_tip'      => 'bilinen tip',
            'bilinen_alt'      => 'açık derlemeler + RPC tahmini',
            'bilinen_alt_acik' => 'yalnız açık derlemeler',
            'katalogda_tip'    => 'tip katalogda',
            'gorselli_tip'     => 'tip görseliyle',
            'oran'             => 'bilinen tiplere oranı %s',
            'darphane_kat'     => 'darphane katalogda',
            'darphane_alt'     => 'kapsamdaki darphaneler',
            'darphane_alt_suz' => 'filtreye uyan darphaneler',
            'd_k'              => 'Katalogda, görseliyle',
            'd_g'              => 'Katalogda, görseli henüz yok',
            'd_r'              => 'Katalogda (görseli lisans/erişim kısıtlı)',
            'd_rb'             => "RPC'de kayıtlı, katalog dışı (tahmini)",
            'sekme_tablo'      => 'Tablo',
            'sekme_grafik'     => 'Grafikler',
            'sekme_yontem'     => 'Yöntem ve kaynaklar',
            'kapi_baslik'      => 'Darphane ayrıntısı ve filtreler ücretsiz üyelikle açılır.',
            'kapi_metin'       => 'Üyeler tabloyu darphane darphane açabilir; bölgeye, döneme, hükümdara, metale ve kaynağa göre filtreleyebilir. Aşağıdaki bölge tablosu herkese açıktır.',
            'kapi_kayit'       => 'Ücretsiz üye ol',
            'kapi_giris'       => 'Giriş yap',
            'f_bolge'          => 'Bölge',
            'f_donem'          => 'Dönem',
            'f_huk'            => 'Hükümdar',
            'f_metal'          => 'Metal',
            'f_kaynak'         => 'Kaynak',
            'f_temizle'        => 'Filtreleri temizle',
            'ac'               => 'Bütün bölgeleri aç',
            'kapat'            => 'Kapat',
            'th_bolge'         => 'Bölge',
            'th_bolge_dar'     => 'Bölge ve darphane',
            'th_toplam'        => 'Toplam',
            'th_katalogda'     => 'Katalogda',
            'satir_toplam'     => 'Toplam',
            'tablo_not'        => 'Hücredeki sayı o dönemden bilinen tip sayısıdır; altındaki çizgi bu tiplerin durumunu gösterir.',
            'g_bolge'          => 'Bölgelere göre bilinen tipler',
            'g_bolge_alt'      => 'Çubuk uzunluğu toplam bilinen tip sayısını, renkler ise katalogdaki mevcut durumu gösterir.',
            'g_donem'          => 'Dönemlere göre bilinen tipler',
            'g_donem_alt'      => 'Roma İmparatorluk dönemine ait kayıtların büyük bölümünü kent sikkeleri (RPC) oluşturur.',
            'g_kaynak'         => 'Kaynaklara göre bilinen tipler',
            'g_kaynak_alt'     => 'RPC satırı, kataloğa henüz dâhil edilemeyen tahmini tip sayısını gösterir.',
            'g_buyume'         => 'Katalogdaki tip sayısının büyümesi',
            'g_buyume_alt'     => 'Kataloğa veri ekleme aşamaları (seçili filtrelerden bağımsızdır).',
            'y_renk'           => 'Renkler ne anlatıyor',
            'y_th_renk'        => 'Renk',
            'y_th_durum'       => 'Durum',
            'y_th_tip'         => 'Tip',
            'r_k'              => 'Kahverengi',
            'r_g'              => 'Gri',
            'r_r'              => 'Kırmızı',
            'r_rb'             => 'Kırmızı (içi boş)',
            'n_gorselli'       => 'Görseli sitede gösteriliyor',
            'n_ornek_yok'      => 'Bilinen çevrimiçi örneği yok',
            'n_kapali'         => 'Örneği yalnızca ticari kullanıma kapalı veya lisansı doğrulanmamış kaynaklarda bulunuyor',
            'n_lisans'         => 'Görseli var; lisansı ticari kullanıma izin vermiyor ya da doğrulanmadı',
            'n_kayit_yok'      => 'Görsel kaydı yok',
            'n_baglanmadi'     => 'Açık lisanslı kaynak mevcut; incelemede elendi veya henüz eşleştirilmedi',
            'n_indirilemedi'   => 'İzinli kaynak var; görsel indirilemedi',
            'n_erisim'         => 'Görsel kaydı var ancak kaynak bağlantısına erişilemiyor',
            'n_rpc'            => "RPC'de kayıtlı, katalog dışı (tahmini)",
            'y_bilinen'        => '"Bilinen tip" nasıl sayıldı',
            'y_b1'             => 'İstatistikler tekil sikke örneklerini değil, literatürde tanımlanmış özgün sikke tiplerini esas alır.',
            'y_b2'             => 'Açık derlemeler (OCRE, Corpus Nummorum, IRIS, SCO, PELLA, PCO): %1$s tip katalogda; belirlenen listedeki %2$s tip ayrı kayıt olarak yer almıyor (çoğu başka bir kimlikle katalogda).',
            'y_b3'             => 'RPC (Roma eyalet sikkeleri): kent tablosunda %1$s tip. Bunların tahminen %2$s tanesi katalogdaki Roma dönemi kent tipleriyle aynı; kalan %3$s tip katalogda yok.',
            'y_b4'             => 'RPC ile Corpus Nummorum arasında birebir eşleme yok; bu yüzden RPC sayıları tahmindir.',
            'y_b5'             => 'Güney ve İç Anadolu bölgelerine ait çevrimiçi derlemeler seçici (kısmi) nitelikte olduğundan, bu bölgelerdeki gerçek kayıt açığı daha yüksektir.',
            'y_kapsam'         => 'Kapsam',
            'y_k1'             => 'Kapsam: bugünkü Türkiye sınırları içindeki %1$s antik darphane; %2$s tanesi katalogda.',
            'y_k2'             => 'Katalogda ayrıca Yunan adası darphaneleri var (%s tip); kapsam dışı oldukları için burada sayılmadı.',
            'y_k3'             => 'Roma, Lugdunum, Trier gibi Türkiye dışındaki darphaneler kapsam dışıdır.',
            'y_k4'             => 'Taranan açık veri tabanlarında yer almadıkları için Bizans ve İslami dönem sikkeleri bu istatistiklere dâhil edilmemiştir; bu durum söz konusu dönemlerde sikke basılmadığı anlamına gelmez.',
            'y_kaynak'         => 'Kaynaklar',
            'y_s1'             => 'Katalog: numistr.org veritabanı, %s.',
            'y_s2'             => 'Nomisma.org derlemeleri (ODbL).',
            'y_s3'             => 'RPC Online: yalnız kent başına tip sayısı; RPC içeriği gösterilmez.',
            'js_tum_bolge'     => 'Bütün bölgeler',
            'js_tum_donem'     => 'Bütün dönemler',
            'js_tum_huk'       => 'Bütün hükümdarlar',
            'js_tum_metal'     => 'Bütün metaller',
            'js_tum_kaynak'    => 'Bütün kaynaklar',
            'js_huksuz'        => 'Hükümdarsız (kent sikkesi)',
            'js_darphane'      => 'darphane',
            'js_kat_yok'       => 'katalogda yok',
            'js_pay'           => 'Katalogdaki pay',
            'js_tablo_goster'  => 'Tablo olarak göster',
            'js_tablo_gizle'   => 'Tabloyu gizle',
            'js_uyari_rpc'     => 'Bu filtrede RPC tipleri gösterilmiyor: RPC verisi yalnız darphane toplamı olarak kullanılabildiği için hükümdara ve metale göre ayrılamıyor.',
            'js_basamak'       => 'Basamak',
            'js_tip'           => 'Tip',
            'js_gorselli'      => 'Görselli',
            'js_metal'         => array('Bronz', 'Gümüş', 'Altın', 'Elektron', 'Billon', 'Bilinmiyor'),
        );
        $en = array(
            'bilinen_tip'      => 'known types',
            'bilinen_alt'      => 'open corpora + RPC estimate',
            'bilinen_alt_acik' => 'open corpora only',
            'katalogda_tip'    => 'types in the catalogue',
            'gorselli_tip'     => 'types with an image',
            'oran'             => '%s of known types',
            'darphane_kat'     => 'mints in the catalogue',
            'darphane_alt'     => 'mints in scope',
            'darphane_alt_suz' => 'mints matching the filter',
            'd_k'              => 'In the catalogue, with image',
            'd_g'              => 'In the catalogue, no image yet',
            'd_r'              => 'In the catalogue, image blocked by licence or access',
            'd_rb'             => 'Recorded in RPC, cannot be catalogued (estimate)',
            'sekme_tablo'      => 'Table',
            'sekme_grafik'     => 'Charts',
            'sekme_yontem'     => 'Method and sources',
            'kapi_baslik'      => 'Mint detail and filters open with a free membership.',
            'kapi_metin'       => 'Members can open the table mint by mint and filter by region, period, ruler, metal and source. The region table below is open to everyone.',
            'kapi_kayit'       => 'Join for free',
            'kapi_giris'       => 'Sign in',
            'f_bolge'          => 'Region',
            'f_donem'          => 'Period',
            'f_huk'            => 'Ruler',
            'f_metal'          => 'Metal',
            'f_kaynak'         => 'Source',
            'f_temizle'        => 'Clear filters',
            'ac'               => 'Open all regions',
            'kapat'            => 'Close',
            'th_bolge'         => 'Region',
            'th_bolge_dar'     => 'Region and mint',
            'th_toplam'        => 'Total',
            'th_katalogda'     => 'In catalogue',
            'satir_toplam'     => 'Total',
            'tablo_not'        => 'The number in a cell is the count of types known from that period; the line below it shows their status.',
            'g_bolge'          => 'Known types by region',
            'g_bolge_alt'      => 'Bar length is the number of known types; colours show status.',
            'g_donem'          => 'Known types by period',
            'g_donem_alt'      => 'Most of the Roman Imperial period is provincial city coinage (RPC).',
            'g_kaynak'         => 'Known types by source',
            'g_kaynak_alt'     => 'The RPC row is the estimate of types that cannot be catalogued.',
            'g_buyume'         => 'Growth of the catalogue',
            'g_buyume_alt'     => 'Stages of catalogue entry; independent of the filters.',
            'y_renk'           => 'What the colours mean',
            'y_th_renk'        => 'Colour',
            'y_th_durum'       => 'Status',
            'y_th_tip'         => 'Types',
            'r_k'              => 'Brown',
            'r_g'              => 'Grey',
            'r_r'              => 'Red',
            'r_rb'             => 'Red (hollow)',
            'n_gorselli'       => 'Image shown on the site',
            'n_ornek_yok'      => 'No known specimen online',
            'n_kapali'         => 'Specimens only in sources closed to commercial use or with unverified licence',
            'n_lisans'         => 'Image exists; its licence does not allow commercial use or is unverified',
            'n_kayit_yok'      => 'No image record',
            'n_baglanmadi'     => 'A permitted source seems to exist; it failed review or is not linked yet',
            'n_indirilemedi'   => 'A permitted source exists; the image could not be downloaded',
            'n_erisim'         => 'Image exists; its source cannot be reached',
            'n_rpc'            => 'Recorded in RPC, cannot be catalogued (estimate)',
            'y_bilinen'        => 'How "known types" are counted',
            'y_b1'             => 'What is counted is the type, not the individual coin (specimen).',
            'y_b2'             => 'Open corpora (OCRE, Corpus Nummorum, IRIS, SCO, PELLA, PCO): %1$s types are in the catalogue; %2$s types from the identified list are not separate records (most are in the catalogue under another identifier).',
            'y_b3'             => 'RPC (Roman Provincial Coinage): %1$s types in its city table. An estimated %2$s of them match Roman-period city types already in the catalogue; the remaining %3$s are not in the catalogue.',
            'y_b4'             => 'There is no one-to-one concordance between RPC and Corpus Nummorum, so the RPC figures are estimates.',
            'y_b5'             => 'For the southern and inland regions the online corpora are selective; the real gap there is larger.',
            'y_kapsam'         => 'Scope',
            'y_k1'             => 'Scope: %1$s ancient mints within the borders of present-day Turkey; %2$s of them are in the catalogue.',
            'y_k2'             => 'The catalogue also holds mints on Greek islands (%s types); they are outside the scope and are not counted here.',
            'y_k3'             => 'Mints outside Turkey, such as Rome, Lugdunum and Trier, are outside the scope.',
            'y_k4'             => 'Byzantine and Islamic coinage is not part of this count: it is not recorded in the open corpora we follow. This does not mean no coins were struck in those periods.',
            'y_kaynak'         => 'Sources',
            'y_s1'             => 'Catalogue: numistr.org database, %s.',
            'y_s2'             => 'Nomisma.org corpora (ODbL).',
            'y_s3'             => 'RPC Online: number of types per city only; no RPC content is shown.',
            'js_tum_bolge'     => 'All regions',
            'js_tum_donem'     => 'All periods',
            'js_tum_huk'       => 'All rulers',
            'js_tum_metal'     => 'All metals',
            'js_tum_kaynak'    => 'All sources',
            'js_huksuz'        => 'No ruler (civic coinage)',
            'js_darphane'      => 'mints',
            'js_kat_yok'       => 'not in catalogue',
            'js_pay'           => 'Share in catalogue',
            'js_tablo_goster'  => 'Show as table',
            'js_tablo_gizle'   => 'Hide table',
            'js_uyari_rpc'     => 'RPC types are not shown with this filter: RPC data can only be used as a total per mint, so it cannot be split by ruler or metal.',
            'js_basamak'       => 'Stage',
            'js_tip'           => 'Types',
            'js_gorselli'      => 'With image',
            'js_metal'         => array('Bronze', 'Silver', 'Gold', 'Electrum', 'Billon', 'Unknown'),
        );

        return $dil === 'en' ? $en : $tr;
    }

    /** Betiğe geçen metinler: `js_` anahtarları (öneksiz) + durum adları. */
    public static function betikMetni(array $t)
    {
        $m = array('d' => array('k' => $t['d_k'], 'g' => $t['d_g'], 'r' => $t['d_r'], 'rb' => $t['d_rb']));

        foreach ($t as $k => $v) {
            if (strpos($k, 'js_') === 0) {
                $m[substr($k, 3)] = $v;
            }
        }

        foreach (array('th_bolge_dar', 'th_toplam', 'th_katalogda', 'satir_toplam', 'bilinen_tip', 'bilinen_alt', 'bilinen_alt_acik', 'katalogda_tip', 'gorselli_tip',
                       'oran', 'darphane_kat', 'darphane_alt', 'darphane_alt_suz', 'th_bolge', 'f_donem', 'f_kaynak') as $k) {
            $m[$k] = $t[$k];
        }

        return $m;
    }
}
