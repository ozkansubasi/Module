<?php
/**
 * @package     NumisTR
 * @subpackage  mod_numistr_sikke_bilgi
 *
 * Sikke sayfasının "Sikke Bilgileri" / "Coin Typological Description" listesi (C13, 11 Ara 2026).
 * YOOtheme "Sikke Layout" şablonları bu listeyi alanların ham değeriyle basıyordu: darphane anahtarı ("sardes"),
 * ham malzeme ("gold"), "-546 _-510" biçiminde tarih, boş otorite satırı, ham koordinat satırı.
 *
 * Saf biçimleme işlevleri DB'siz ve Joomla'sız sınanır (Module/tests/sikke_bilgi_test.php). Kurallar sitedeki
 * öteki yerlerle aynı: darphane adı ve tarih biçimi arama modülünün mintLabel / dateLabel kuralı (mod_numistr_arama),
 * malzeme adı uygulamanın material_au… metinleri.
 *
 * İşaretleme sözleşmesi: mod_numistr_harita (sikke haritası, #130) darphane adını, koordinatı ve nomisma bağlantısını
 * bu listeden okur (.el-item › .el-title / .el-content; başlıklar "Darphane" / "Mint", "Darphane Koordinatları" /
 * "Mint Coordinates"). Koordinat satırı bu yüzden sayfada kalır, ama gizlidir (hidden).
 */

defined('_JEXEC') or die;

class ModNumistrSikkeBilgiHelper
{
    /** Okunan alanlar (#__fields.name, com_content.article). */
    public const ALANLAR = array(
        'authority-name', 'authority-uri', 'mint-name', 'mint-uri', 'coordinates', 'material', 'start-date', 'end-date', 'coin-id',
    );

    /** Satır başlıkları: YOOtheme şablonundaki başlıkların aynısı (harita bu metinlerle arar). */
    private const BASLIK = array(
        'tr' => array(
            'ad' => 'Sikke Adı', 'otorite' => 'Otorite', 'darphane' => 'Darphane', 'koordinat' => 'Darphane Koordinatları',
            'malzeme' => 'Materyal', 'tarih' => 'Tarih',
        ),
        'en' => array(
            'ad' => 'Coin Name', 'otorite' => 'Authority', 'darphane' => 'Mint', 'koordinat' => 'Mint Coordinates',
            'malzeme' => 'Material', 'tarih' => 'Date Range',
        ),
    );

    /** Uygulamadaki material_au / material_ar … metinleriyle aynı; simgesi olmayanlar yalnız adla. */
    private const MALZEME = array(
        'gold'       => array('Altın (AU)', 'Gold (AU)'),
        'silver'     => array('Gümüş (AR)', 'Silver (AR)'),
        'bronze'     => array('Bronz (AE)', 'Bronze (AE)'),
        'electrum'   => array('Elektrum (EL)', 'Electrum (EL)'),
        'lead'       => array('Kurşun (PB)', 'Lead (PB)'),
        'billon'     => array('Biyon', 'Billon'),
        'copper'     => array('Bakır', 'Copper'),
        'brass'      => array('Pirinç', 'Brass'),
        'iron'       => array('Demir', 'Iron'),
        'orichalcum' => array('Oreikhalkos', 'Orichalcum'),
        'potin'      => array('Potin', 'Potin'),
    );

    /** Katalogda "değer yok" anlamına gelen yazımlar. */
    private const BOS = array('', 'nan', 'null', 'none', '-');

    /** mintLabel kuralında küçük kalan sözcükler ("Prusa ad Olympum"). */
    private const KUCUK = array('ad' => 1, 'de' => 1, 'et' => 1, 'sub' => 1, 'in' => 1);

    /** Dil etiketi → 'tr' | 'en' (en-GB ve en-* İngilizce, gerisi Türkçe). */
    public static function dil($etiket)
    {
        return stripos((string) $etiket, 'en') === 0 ? 'en' : 'tr';
    }

    public static function baslik($anahtar, $dil)
    {
        return self::BASLIK[$dil][$anahtar] ?? self::BASLIK['tr'][$anahtar];
    }

    public static function bos($deger)
    {
        return in_array(strtolower(trim((string) $deger)), self::BOS, true);
    }

    /**
     * Darphane anahtarı → okunur ad: "sardes" → "Sardes", "prusa_ad_olympum" → "Prusa ad Olympum",
     * "antiocheia_syria" → "Antiocheia Syria". Büyük harfli ve alt çizgisiz ad olduğu gibi kalır.
     */
    public static function darphaneAdi($anahtar)
    {
        $s = trim((string) $anahtar);

        if (self::bos($s)) {
            return '';
        }

        if (preg_match('/[A-ZÇĞİÖŞÜ]/u', $s) && strpos($s, '_') === false) {
            return $s;
        }

        $sozcukler = preg_split('/[\s_-]+/', $s, -1, PREG_SPLIT_NO_EMPTY);
        $cikti     = array();

        foreach ($sozcukler as $i => $w) {
            $k       = strtolower($w);
            $cikti[] = ($i > 0 && isset(self::KUCUK[$k])) ? $k : ucfirst($k);
        }

        return implode(' ', $cikti);
    }

    /** "-0300" → -300, "0153" → 153, "546" → 546; tam sayı değilse null. */
    public static function yil($deger)
    {
        $s = trim((string) $deger);

        if (!preg_match('/^[+-]?\d{1,5}$/', $s)) {
            return null;
        }

        return (int) $s;
    }

    /**
     * Arama modülünün dateLabel kuralı:
     * TR "MÖ 546–510", "MÖ 30 – MS 14", "MS 117–138", "MÖ 546"; EN "546–510 BC", "30 BC – AD 14", "AD 117–138".
     * Yıl sırası değiştirilmez (ters girilmiş kayıt veri hatasıdır, burada düzeltilmez).
     * Yıl okunamıyorsa ham değerler gösterilir; hiç değer yoksa boş döner.
     */
    public static function tarih($bas, $bit, $dil)
    {
        $a = self::yil($bas);
        $b = self::yil($bit);

        if ($a === null && $b === null) {
            $ham = array_values(array_filter(array((string) $bas, (string) $bit), function ($v) {
                return !self::bos($v);
            }));

            return implode(' – ', array_map('trim', $ham));
        }

        if ($a === null) {
            $a = $b;
        }

        if ($b === null) {
            $b = $a;
        }

        $en  = $dil === 'en';
        $mo  = $en ? 'BC' : 'MÖ';
        $ms  = $en ? 'AD' : 'MS';
        $ara = $a === $b ? (string) abs($a) : abs($a) . '–' . abs($b);

        if (($a < 0) === ($b < 0)) {
            if ($en) {
                return $a < 0 ? $ara . ' ' . $mo : $ms . ' ' . $ara;
            }

            return ($a < 0 ? $mo : $ms) . ' ' . $ara;
        }

        $ilk = $a < 0 ? $mo : $ms;
        $son = $b < 0 ? $mo : $ms;

        if ($en) {
            $f = function ($y, $cag) {
                return $cag === 'BC' ? abs($y) . ' BC' : 'AD ' . abs($y);
            };

            return $f($a, $ilk) . ' – ' . $f($b, $son);
        }

        return $ilk . ' ' . abs($a) . ' – ' . $son . ' ' . abs($b);
    }

    /** "gold" / "Gold" → "Altın (AU)" (TR) / "Gold (AU)" (EN); bilinmeyen değer baş harfi büyük; "nan" ve boş → "". */
    public static function malzeme($ham, $dil)
    {
        $s = trim((string) $ham);

        if (self::bos($s)) {
            return '';
        }

        $k = strtolower($s);

        if (isset(self::MALZEME[$k])) {
            return self::MALZEME[$k][$dil === 'en' ? 1 : 0];
        }

        return function_exists('mb_strtoupper')
            ? mb_strtoupper(mb_substr($s, 0, 1)) . mb_substr($s, 1)
            : ucfirst($s);
    }

    /** Yalnız http(s) bağlantıları; öteki her şey bağlantısız gösterilir. */
    public static function bag($url)
    {
        $u = trim((string) $url);

        return preg_match('#^https?://[^\s"<>]+$#i', $u) ? $u : '';
    }

    /**
     * Gösterilecek satırlar, şablondaki sırayla. Boş otorite / malzeme / tarih satırı çıkmaz.
     * Koordinat satırı yalnız harita için: değer varsa gizli olarak eklenir.
     *
     * @param   string  $baslik   makale başlığı (Sikke Adı)
     * @param   array   $alanlar  ad => değer (self::ALANLAR)
     * @param   string  $dil      'tr' | 'en'
     *
     * @return  array  her biri ['anahtar', 'baslik', 'metin', 'bag', 'gizli']
     */
    public static function satirlar($baslik, array $alanlar, $dil)
    {
        $al = function ($ad) use ($alanlar) {
            return trim((string) ($alanlar[$ad] ?? ''));
        };

        $satirlar = array();
        $ekle     = function ($anahtar, $metin, $bag = '', $gizli = false) use (&$satirlar, $dil) {
            if ($metin === '') {
                return;
            }

            $satirlar[] = array(
                'anahtar' => $anahtar,
                'baslik'  => self::baslik($anahtar, $dil),
                'metin'   => $metin,
                'bag'     => $bag,
                'gizli'   => $gizli,
            );
        };

        $ekle('ad', trim((string) $baslik), self::bag($al('coin-id')));

        $otorite = $al('authority-name');
        $ekle('otorite', self::bos($otorite) ? '' : $otorite, self::bag($al('authority-uri')));

        $ekle('darphane', self::darphaneAdi($al('mint-name')), self::bag($al('mint-uri')));

        $koordinat = $al('coordinates');
        $ekle('koordinat', self::bos($koordinat) ? '' : $koordinat, '', true);

        $ekle('malzeme', self::malzeme($al('material'), $dil));
        $ekle('tarih', self::tarih($al('start-date'), $al('end-date'), $dil));

        return $satirlar;
    }

    /**
     * Makalenin başlığı ve alan değerleri (tek sorgu + başlık). Makale yoksa ya da yayında değilse null.
     *
     * @param   int     $makaleId
     * @param   object  $db  Joomla veritabanı sürücüsü (DatabaseInterface)
     */
    public static function veri($makaleId, $db)
    {
        $id = (int) $makaleId;

        if ($id <= 0) {
            return null;
        }

        $q = $db->getQuery(true)
            ->select($db->quoteName(array('id', 'title')))
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('id') . ' = ' . $id)
            ->where($db->quoteName('state') . ' = 1');
        $makale = $db->setQuery($q)->loadObject();

        if (!$makale) {
            return null;
        }

        $adlar = array_map(array($db, 'quote'), self::ALANLAR);
        $q     = $db->getQuery(true)
            ->select(array($db->quoteName('f.name', 'ad'), $db->quoteName('v.value', 'deger')))
            ->from($db->quoteName('#__fields', 'f'))
            ->join('INNER', $db->quoteName('#__fields_values', 'v') . ' ON ' . $db->quoteName('v.field_id') . ' = ' . $db->quoteName('f.id'))
            ->where($db->quoteName('f.context') . ' = ' . $db->quote('com_content.article'))
            ->where($db->quoteName('f.name') . ' IN (' . implode(',', $adlar) . ')')
            ->where($db->quoteName('v.item_id') . ' = ' . $db->quote((string) $id));

        $alanlar = array();

        foreach ((array) $db->setQuery($q)->loadObjectList() as $r) {
            $alanlar[(string) $r->ad] = (string) $r->deger;
        }

        return array('baslik' => (string) $makale->title, 'alanlar' => $alanlar);
    }
}
