<?php
/* ------------------------------------------------------------------
   PANEL GÖRSEL BİLEŞENLERİ
   Dashboard'lardaki ikonlar ve grafikler. Grafikler veritabanından gelen
   sayılarla PHP tarafında SVG olarak çizilir; dış kütüphane kullanılmaz.
------------------------------------------------------------------- */

// Çizgi ikonlar (24x24, stroke ile çizilir; renk CSS'ten gelir)
function fn_ikon($ad, $sinif = '')
{
    $yollar = [
        'ev' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
        'kullanicilar' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/><path d="M18.5 14.4c1.8.8 3 2.6 3 5.6"/>',
        'kullanici_ekle' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M19 7v6M16 10h6"/>',
        'kisi' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/>',
        'antrenor' => '<circle cx="12" cy="4.5" r="2"/><path d="M5 8.5l7 2 7-2"/><path d="M12 10.5v4.5l-3 6M12 15l3 6"/>',
        'takvim' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'kart' => '<rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M2.5 10h19"/>',
        'sepet' => '<circle cx="9" cy="20" r="1.3"/><circle cx="18" cy="20" r="1.3"/><path d="M2.5 3.5h2.6l2.4 11.5h11l2-8H6.2"/>',
        'halter' => '<path d="M3 9.5v5M6.5 6.5v11M17.5 6.5v11M21 9.5v5M6.5 12h11"/>',
        'nabiz' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'anahtar' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/>',
        'cihaz' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.9 4.9 7 7M17 17l2.1 2.1M2 12h3M19 12h3M4.9 19.1 7 17M17 7l2.1-2.1"/>',
        'pano' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2.5h6V4M9 10h6M9 14h6M9 18h3.5"/>',
        'grafik' => '<path d="M4 20V11M10 20V4M16 20v-8M21 20H3"/>',
        'kapi' => '<path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/><path d="M3 12h12M11 8l4 4-4 4"/>',
        'cikis' => '<path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"/><path d="M21 12H9M17 8l4 4-4 4"/>',
        'cetvel' => '<path d="M3 16.5 16.5 3 21 7.5 7.5 21z"/><path d="M7 13l2 2M10 10l2 2M13 7l2 2"/>',
        'gecmis' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
        'arama' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'arti' => '<path d="M12 5v14M5 12h14"/>',
        'yukselis' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'alev' => '<path d="M12 3c1 3.5 5 5.5 5 10a5 5 0 0 1-10 0c0-2.4 1.3-3.6 2.4-4.8C10.4 7 11.6 5.4 12 3z"/>',
        'kalem' => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',
        'tik' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'saat' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'para' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v5M18 9.5v5"/>',
        'onay_liste' => '<path d="M4 6.5l1.5 1.5L8.5 5M4 12.5l1.5 1.5 3-3M4 18.5l1.5 1.5 3-3M11.5 6.5H20M11.5 12.5H20M11.5 18.5H20"/>',
        'oynat' => '<path d="M7 4.5v15l12-7.5z"/>',
        'sinyal' => '<path d="M5 5a10 10 0 0 0 0 14M19 5a10 10 0 0 1 0 14M8.5 8.5a5 5 0 0 0 0 7M15.5 8.5a5 5 0 0 1 0 7"/><circle cx="12" cy="12" r="1.5"/>',
        'uyari' => '<path d="M12 3 2 20h20z"/><path d="M12 10v4M12 17h.01"/>',
    ];
    $yol = $yollar[$ad] ?? $yollar['nabiz'];
    return '<svg class="ikon ' . e($sinif) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $yol . '</svg>';
}

// Her SVG'deki gradyan kimliği benzersiz olsun
function fn_svgKimlik($onEk)
{
    static $sayac = 0;
    return $onEk . '-' . (++$sayac);
}

// Catmull-Rom → kübik Bezier: noktalar arasından yumuşak eğri geçirir
function fn_yumusakYol($noktalar)
{
    $n = count($noktalar);
    if ($n === 0)
        return '';
    $yol = 'M' . round($noktalar[0][0], 1) . ' ' . round($noktalar[0][1], 1);
    for ($i = 0; $i < $n - 1; $i++) {
        $p0 = $noktalar[max(0, $i - 1)];
        $p1 = $noktalar[$i];
        $p2 = $noktalar[$i + 1];
        $p3 = $noktalar[min($n - 1, $i + 2)];
        $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6;
        $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
        $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6;
        $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
        $altY = min($p1[1], $p2[1]);
        $ustY = max($p1[1], $p2[1]);
        $c1y = max($altY, min($ustY, $c1y));
        $c2y = max($altY, min($ustY, $c2y));
        $yol .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $c1x, $c1y, $c2x, $c2y, $p2[0], $p2[1]);
    }
    return $yol;
}

/**
 * Alan dolgulu çizgi grafiği.
 * $etiketler: x ekseni yazıları
 * $seriler:   [['ad' => 'Giriş', 'degerler' => [..], 'renk' => 'vurgu'|'ikinci'], ...]
 */
function fn_cizgiGrafik($etiketler, $seriler, $birim = '')
{
    $gen = 640;
    $yuk = 230;
    $sol = 40;
    $sag = 26;
    $ust = 14;
    $alt = 30;
    $cizimGen = $gen - $sol - $sag;
    $cizimYuk = $yuk - $ust - $alt;
    $adet = max(1, count($etiketler));

    // Y ekseninin üst sınırı: en büyük değeri kapsayan "yuvarlak" bir sayı
    $enBuyuk = 0;
    foreach ($seriler as $s)
        $enBuyuk = max($enBuyuk, max($s['degerler'] ?: [0]));
    $adim = max(1, (int) ceil($enBuyuk / 4));
    $basamak = pow(10, max(0, strlen((string) $adim) - 1));
    $adim = (int) (ceil($adim / $basamak) * $basamak);
    $tavan = $adim * 4;

    $x = function ($i) use ($sol, $cizimGen, $adet) {
        return $sol + ($adet === 1 ? $cizimGen / 2 : $i * $cizimGen / ($adet - 1)); };
    $y = function ($v) use ($ust, $cizimYuk, $tavan) {
        return $ust + $cizimYuk - ($v / $tavan) * $cizimYuk; };

    $svg = '<svg class="cizgi-grafik" viewBox="0 0 ' . $gen . ' ' . $yuk . '" role="img" aria-label="' . e(implode(', ', array_column($seriler, 'ad'))) . ' grafiği">';

    // Yatay kılavuz çizgileri ve y ekseni sayıları
    for ($k = 0; $k <= 4; $k++) {
        $deger = $adim * $k;
        $yy = $y($deger);
        $svg .= '<line class="kilavuz" x1="' . $sol . '" x2="' . ($gen - $sag) . '" y1="' . $yy . '" y2="' . $yy . '"/>';
        $svg .= '<text class="eksen" x="' . ($sol - 8) . '" y="' . ($yy + 4) . '" text-anchor="end">' . $deger . '</text>';
    }
    // X ekseni yazıları
    foreach ($etiketler as $i => $etiket) {
        $svg .= '<text class="eksen" x="' . $x($i) . '" y="' . ($yuk - 8) . '" text-anchor="middle">' . e($etiket) . '</text>';
    }

    foreach ($seriler as $s) {
        $renk = $s['renk'] === 'ikinci' ? 'var(--ikinci)' : 'var(--vurgu)';
        $kimlik = fn_svgKimlik('dolgu');
        $noktalar = [];
        foreach ($s['degerler'] as $i => $v)
            $noktalar[] = [$x($i), $y($v)];
        $cizgi = fn_yumusakYol($noktalar);
        $tabanY = $ust + $cizimYuk;
        $alan = $cizgi . ' L' . end($noktalar)[0] . ' ' . $tabanY . ' L' . $noktalar[0][0] . ' ' . $tabanY . ' Z';

        $svg .= '<defs><linearGradient id="' . $kimlik . '" x1="0" y1="0" x2="0" y2="1">'
            . '<stop offset="0" style="stop-color:' . $renk . ';stop-opacity:.28"/>'
            . '<stop offset="1" style="stop-color:' . $renk . ';stop-opacity:0"/></linearGradient></defs>';
        $svg .= '<path d="' . $alan . '" fill="url(#' . $kimlik . ')"/>';
        $svg .= '<path d="' . $cizgi . '" fill="none" style="stroke:' . $renk . '" stroke-width="2.5" stroke-linecap="round"/>';
        // Noktalar: üzerine gelince değeri gösterir
        foreach ($noktalar as $i => $n) {
            $svg .= '<circle class="nokta" cx="' . $n[0] . '" cy="' . $n[1] . '" r="4" style="--renk:' . $renk . '">'
                . '<title>' . e($etiketler[$i] . ' • ' . $s['ad'] . ': ' . $s['degerler'][$i] . $birim) . '</title></circle>';
        }
    }
    return $svg . '</svg>';
}

// Halka (donut) grafik: yüzde 0–100
function fn_halka($yuzde, $boyut = 76, $icMetin = '', $kalinlik = 8)
{
    $yuzde = max(0, min(100, $yuzde));
    $r = ($boyut - $kalinlik) / 2;
    $cevre = 2 * M_PI * $r;
    $dolu = $cevre * $yuzde / 100;
    $merkez = $boyut / 2;
    $svg = '<svg class="halka" width="' . $boyut . '" height="' . $boyut . '" viewBox="0 0 ' . $boyut . ' ' . $boyut . '" role="img" aria-label="%' . round($yuzde) . '">';
    $svg .= '<circle cx="' . $merkez . '" cy="' . $merkez . '" r="' . $r . '" fill="none" stroke="rgba(255,255,255,.07)" stroke-width="' . $kalinlik . '"/>';
    if ($yuzde > 0)
        $svg .= '<circle cx="' . $merkez . '" cy="' . $merkez . '" r="' . $r . '" fill="none" style="stroke:var(--vurgu)" stroke-width="' . $kalinlik . '" stroke-linecap="round"'
            . ' stroke-dasharray="' . round($dolu, 2) . ' ' . round($cevre, 2) . '" transform="rotate(-90 ' . $merkez . ' ' . $merkez . ')"/>';
    if ($icMetin !== '') {
        $svg .= '<text x="50%" y="50%" dominant-baseline="central" text-anchor="middle" class="halka-metin">' . e($icMetin) . '</text>';
    }
    return $svg . '</svg>';
}

// Küçük dikey çubuklar (istatistik kartları için)
function fn_miniCubuk($degerler)
{
    $enBuyuk = max(1, max($degerler ?: [0]));
    $html = '<div class="mini-cubuk" aria-hidden="true">';
    foreach ($degerler as $v) {
        $html .= '<span style="height:' . (12 + round(88 * $v / $enBuyuk)) . '%"></span>';
    }
    return $html . '</div>';
}

// Küçük eğilim çizgisi (sparkline)
function fn_miniCizgi($degerler)
{
    $gen = 110;
    $yuk = 46;
    $adet = count($degerler);
    if ($adet < 2)
        return '';
    $min = min($degerler);
    $max = max($degerler);
    $aralik = ($max - $min) ?: 1;
    $noktalar = [];
    foreach ($degerler as $i => $v) {
        $noktalar[] = [4 + $i * ($gen - 8) / ($adet - 1), $yuk - 6 - (($v - $min) / $aralik) * ($yuk - 14)];
    }
    $kimlik = fn_svgKimlik('mini');
    $cizgi = fn_yumusakYol($noktalar);
    $son = end($noktalar);
    return '<svg class="mini-cizgi" viewBox="0 0 ' . $gen . ' ' . $yuk . '" aria-hidden="true">'
        . '<defs><linearGradient id="' . $kimlik . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--vurgu);stop-opacity:.3"/><stop offset="1" style="stop-color:var(--vurgu);stop-opacity:0"/></linearGradient></defs>'
        . '<path d="' . $cizgi . ' L' . $son[0] . ' ' . $yuk . ' L4 ' . $yuk . ' Z" fill="url(#' . $kimlik . ')"/>'
        . '<path d="' . $cizgi . '" fill="none" style="stroke:var(--vurgu)" stroke-width="2.2" stroke-linecap="round"/>'
        . '<circle cx="' . $son[0] . '" cy="' . $son[1] . '" r="3.5" style="fill:var(--vurgu)"/></svg>';
}

// Ad ve soyadın baş harfleri (avatar yerine)
function fn_basHarf($ad, $soyad = '')
{
    return mb_strtoupper(mb_substr(trim($ad), 0, 1) . mb_substr(trim($soyad), 0, 1));
}

// TC Kimlik No'yu listede maskeli göster: 000******00
function fn_tcMaske($tc)
{
    return strlen($tc) === 11 ? substr($tc, 0, 3) . '******' . substr($tc, -2) : '-';
}

// Türkçe gün ve ay adlarıyla tarih: "Cumartesi, 12 Aralık"
function fn_turkceTarih($zaman = null, $gunAdiyla = true)
{
    $zaman = $zaman ?? time();
    $gunler = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
    $aylar = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $metin = date('j', $zaman) . ' ' . $aylar[(int) date('n', $zaman)];
    return $gunAdiyla ? $gunler[(int) date('w', $zaman)] . ', ' . $metin : $metin;
}

// Kısa gün adı (grafik ekseni için)
function fn_kisaGun($zaman)
{
    return ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'][(int) date('w', $zaman)];
}

/**
 * Son $gunSayisi günün her biri için sayım döndürür (eksik günler 0).
 * $sql bir tarih sütununu "gun" ve sayıyı "sayi" adıyla döndürmeli; ilk ? başlangıç tarihidir.
 */
function fn_gunlukSayim($conn, $sql, $gunSayisi, $tipler = 's', $ekDegerler = [])
{
    $baslangic = date('Y-m-d', strtotime('-' . ($gunSayisi - 1) . ' days'));
    $sonuc = fn_sorgu($conn, $sql, $tipler, array_merge([$baslangic], $ekDegerler));
    $sayimlar = [];
    while ($satir = mysqli_fetch_assoc($sonuc))
        $sayimlar[$satir['gun']] = (float) $satir['sayi'];

    $diziler = ['etiket' => [], 'deger' => []];
    for ($i = $gunSayisi - 1; $i >= 0; $i--) {
        $gun = strtotime('-' . $i . ' days');
        $diziler['etiket'][] = $i === 0 ? 'Bugün' : fn_kisaGun($gun);
        $diziler['deger'][] = $sayimlar[date('Y-m-d', $gun)] ?? 0;
    }
    return $diziler;
}

/**
 * Üyelik durumu, üyenin üyelik ödemelerinden (ODEME_TURU_ID 1, 2, 3) hesaplanır.
 * Ödemeler tarih sırasıyla gezilir: üyelik bitmeden yapılan ödeme, yeni süreyi
 * eski bitiş tarihinin üstüne ekler (erken yenileyen gün kaybetmez).
 * Döner: ['tip' => son ödenen plan adı, 'bitis' => zaman damgası, 'kalan' => gün, 'toplam' => gün]
 *        veya hiç üyelik ödemesi yoksa null.
 */
function fn_uyelikDurumu($conn, $uye_id)
{
    $odemeler = fn_sorgu($conn, "
        SELECT ODEME_TURU_ID, ODEME_TARIHI FROM odeme_kayitlari
        WHERE UYE_ID = ? AND ODEME_TURU_ID IN (1, 2, 3)
        ORDER BY ODEME_TARIHI, ODEME_ID", 'i', [$uye_id]);

    $bitis = null;
    $plan = null;
    while ($o = mysqli_fetch_assoc($odemeler)) {
        $plan = fn_plan($o['ODEME_TURU_ID']);
        $baslangic = strtotime($o['ODEME_TARIHI']);
        if ($bitis !== null && $bitis > $baslangic)
            $baslangic = $bitis;   // bitmemiş üyeliğin üstüne ekle
        $bitis = strtotime('+' . $plan['gun'] . ' days', $baslangic);
    }
    if ($plan === null)
        return null;

    $kalan = max(0, (int) ceil(($bitis - strtotime('today')) / 86400));
    return ['tip' => $plan['ad'], 'bitis' => $bitis, 'kalan' => $kalan, 'toplam' => max($kalan, $plan['gun'])];
}

// Para biçimi: 184.250 ₺
function fn_para($tutar)
{
    return number_format((float) $tutar, 0, ',', '.') . ' ₺';
}

// Önceki döneme göre değişim yüzdesi (önceki 0 ise null)
function fn_degisim($simdi, $onceki)
{
    return $onceki > 0 ? round(($simdi - $onceki) / $onceki * 100, 1) : null;
}

/**
 * Üye kartı için QR görünümlü desen (süs amaçlı, okutulamaz).
 * Desen üye numarasından türetilir; aynı üye her zaman aynı deseni görür.
 */
function fn_uyeKartDeseni($uye_id)
{
    $n = 21;
    $tohum = crc32('gymtrack-' . $uye_id);
    $kareler = '';
    for ($y = 0; $y < $n; $y++) {
        for ($x = 0; $x < $n; $x++) {
            // Üç köşedeki bulucu kareler
            $koseler = [[0, 0], [$n - 7, 0], [0, $n - 7]];
            $kosede = false;
            foreach ($koseler as [$kx, $ky]) {
                if ($x >= $kx && $x < $kx + 7 && $y >= $ky && $y < $ky + 7) {
                    $dx = $x - $kx;
                    $dy = $y - $ky;
                    $dolu = ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6) || ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4);
                    $kosede = true;
                    break;
                }
            }
            if (!$kosede) {
                $tohum = ($tohum * 1103515245 + 12345) & 0x7fffffff;
                $dolu = ($tohum >> 16) % 2 === 0;
            }
            if ($dolu)
                $kareler .= '<rect x="' . $x . '" y="' . $y . '" width="1" height="1"/>';
        }
    }
    return '<svg viewBox="0 0 ' . $n . ' ' . $n . '" shape-rendering="crispEdges" style="fill:var(--vurgu)" aria-hidden="true">' . $kareler . '</svg>';
}
