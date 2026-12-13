<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

rolKontrol('antrenor');

$sayfa_basligi = 'Antrenör Dashboard';
$kullanici = oturumAl();
$antrenor_id = (int) ($kullanici['ref_id'] ?? 0);

// ---- Üst kartlar (yalnızca bu antrenörün kayıtları) ----
// Öğrenci: grup dersime katılan, PT aldığı veya program yazdığım üye
$ogrenci_sql = "
    SELECT k.UYE_ID FROM grup_ders_katilim k JOIN grup_dersleri g ON g.GRUP_DERS_ID = k.GRUP_DERS_ID WHERE g.ANTRENOR_ID = ?
    UNION SELECT UYE_ID FROM pt_dersleri WHERE ANTRENOR_ID = ?
    UNION SELECT UYE_ID FROM programlar  WHERE ANTRENOR_ID = ?";
$ogrenci_sayisi = (int) fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM ($ogrenci_sql) t", 'iii', [$antrenor_id, $antrenor_id, $antrenor_id])['s'];
$aktif_program = (int) fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM programlar WHERE ANTRENOR_ID = ? AND BITIS_TARIHI >= NOW()", 'i', [$antrenor_id])['s'];

// Bugünkü PT seansları
$bugun_pt = fn_tekKayit($conn, "
    SELECT COUNT(*) AS toplam, COALESCE(SUM(DERS_TARIH < NOW()), 0) AS biten
    FROM pt_dersleri WHERE ANTRENOR_ID = ? AND DATE(DERS_TARIH) = CURDATE()", 'i', [$antrenor_id]);
$pt_toplam = (int) $bugun_pt['toplam'];
$pt_biten = (int) $bugun_pt['biten'];

// Önümüzdeki 7 günün grup dersleri ve doluluğu
$hafta = fn_tekKayit(
    $conn,
    "
    SELECT COUNT(*) AS ders, COALESCE(SUM(g.KONTENJAN), 0) AS kontenjan, COALESCE(SUM(k.sayi), 0) AS kayitli
    FROM grup_dersleri g
    LEFT JOIN (SELECT GRUP_DERS_ID, COUNT(*) AS sayi FROM grup_ders_katilim GROUP BY GRUP_DERS_ID) k ON k.GRUP_DERS_ID = g.GRUP_DERS_ID
    WHERE g.ANTRENOR_ID = ? AND g.DERS_TARIH >= NOW() AND g.DERS_TARIH < ?",
    'is',
    [$antrenor_id, date('Y-m-d', strtotime('+8 days'))]
);
$hafta_doluluk = $hafta['kontenjan'] > 0 ? round($hafta['kayitli'] / $hafta['kontenjan'] * 100) : 0;

// Öğrencilerime son 30 günde girilen ölçüm sayısı
$olcum_sayisi = (int) fn_tekKayit(
    $conn,
    "SELECT COUNT(*) AS s FROM vucut_olcumleri WHERE OLCUM_TARIH >= ? AND UYE_ID IN ($ogrenci_sql)",
    'siii',
    [date('Y-m-d', strtotime('-30 days')), $antrenor_id, $antrenor_id, $antrenor_id]
)['s'];

// PT geliri: bu ay ve son 6 ay eğilimi
$pt_gelir = [];
for ($i = 5; $i >= 0; $i--) {
    $bas = date('Y-m-d', mktime(0, 0, 0, (int) date('n') - $i, 1));
    $son = date('Y-m-d', mktime(0, 0, 0, (int) date('n') - $i + 1, 1));
    $pt_gelir[] = (float) fn_tekKayit($conn, "SELECT COALESCE(SUM(DERS_UCRETI), 0) AS s FROM pt_dersleri WHERE ANTRENOR_ID = ? AND DERS_TARIH >= ? AND DERS_TARIH < ?", 'iss', [$antrenor_id, $bas, $son])['s'];
}
$bu_ay_gelir = end($pt_gelir);
$gelir_degisim = fn_degisim($bu_ay_gelir, $pt_gelir[4]);

// ---- Grafik: son 7 gün PT seansı ve ders katılımı ----
$pt_gunluk = fn_gunlukSayim($conn, "SELECT DATE(DERS_TARIH) AS gun, COUNT(*) AS sayi FROM pt_dersleri WHERE DERS_TARIH >= ? AND ANTRENOR_ID = ? GROUP BY gun", 7, 'si', [$antrenor_id]);
$katilim_gunluk = fn_gunlukSayim($conn, "
    SELECT DATE(k.KATILIM_TARIHI) AS gun, COUNT(*) AS sayi FROM grup_ders_katilim k
    JOIN grup_dersleri g ON g.GRUP_DERS_ID = k.GRUP_DERS_ID
    WHERE k.KATILIM_TARIHI >= ? AND g.ANTRENOR_ID = ? GROUP BY gun", 7, 'si', [$antrenor_id]);

// ---- Günün PT programı: bugün varsa bugünkü, yoksa yaklaşan seanslar ----
$seanslar = fn_sorgu($conn, "
    SELECT p.DERS_TARIH, p.DERS_TURU, p.BASLAMA_SAAT, u.AD, u.SOY_AD
    FROM pt_dersleri p JOIN uyeler u ON u.UYE_ID = p.UYE_ID
    WHERE p.ANTRENOR_ID = ? AND p.DERS_TARIH >= CURDATE()
    ORDER BY p.DERS_TARIH LIMIT 4", 'i', [$antrenor_id]);

// ---- Öğrenci programları ve ilerleme (program süresinin geçen kısmı) ----
$programlar = fn_sorgu($conn, "
    SELECT p.PROGRAM_ID, p.PROGRAM_ADI, p.PROGRAM_TURU, p.BASLAMA_TARIHI, p.BITIS_TARIHI, u.UYE_ID, u.AD, u.SOY_AD
    FROM programlar p JOIN uyeler u ON u.UYE_ID = p.UYE_ID
    WHERE p.ANTRENOR_ID = ? ORDER BY p.BITIS_TARIHI >= NOW() DESC, p.BITIS_TARIHI LIMIT 5", 'i', [$antrenor_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dash-izgara dash-ust-5">
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Öğrencilerim</div>
            <div class="kpi-deger"><?php echo $ogrenci_sayisi; ?> <small>Üye</small></div>
            <div class="kpi-alt"><?php echo $aktif_program; ?> aktif program</div>
        </div>
        <div class="kpi-gorsel">
            <?php echo fn_miniCubuk(array_map(fn($a, $b) => $a + $b, $pt_gunluk['deger'], $katilim_gunluk['deger'])); ?>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Bugünkü PT Seansı</div>
            <div class="kpi-deger"><?php echo $pt_toplam; ?> <small>Seans</small></div>
            <div class="kpi-alt"><?php echo $pt_biten; ?> tamamlandı • <?php echo $pt_toplam - $pt_biten; ?> kalan</div>
            <div class="kpi-ilerleme ikinci"><span
                    style="width:<?php echo $pt_toplam ? round($pt_biten / $pt_toplam * 100) : 0; ?>%"></span></div>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Haftalık Grup Dersi</div>
            <div class="kpi-deger"><?php echo (int) $hafta['ders']; ?> <small>Ders</small></div>
            <div class="kpi-alt">%<?php echo $hafta_doluluk; ?> doluluk</div>
        </div>
        <div class="kpi-gorsel"><?php echo fn_halka($hafta_doluluk, 74); ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Ölçüm Takibi</div>
            <div class="kpi-deger"><?php echo $olcum_sayisi; ?> <small>Ölçüm</small></div>
            <div class="kpi-alt">Son 30 günde girilen</div>
        </div>
        <div class="kpi-gorsel"><span class="kpi-ikon"><?php echo fn_ikon('cetvel'); ?></span></div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Aylık PT Geliri</div>
            <div class="kpi-deger"><?php echo fn_para($bu_ay_gelir); ?></div>
            <div class="kpi-alt">
                <?php if ($gelir_degisim !== null): ?>
                    <span
                        class="artis"><?php echo fn_ikon('yukselis'); ?><?php echo ($gelir_degisim >= 0 ? '+' : '') . str_replace('.', ',', $gelir_degisim); ?>%</span>
                    geçen aya göre
                <?php else: ?>
                    Bu ayki PT seansları
                <?php endif; ?>
            </div>
        </div>
        <div class="kpi-gorsel"><?php echo fn_miniCizgi($pt_gelir); ?></div>
    </div>
</div>

<div class="dash-izgara dash-orta-2">
    <div class="card">
        <div class="kart-ust">
            <div class="card-title">Haftalık Seans & Öğrenci Aktivitesi</div>
            <div class="kart-ust-not">
                <span class="vurgu"><?php echo fn_ikon('yukselis'); ?>PT Seansları</span>
                <span class="ikinci"><?php echo fn_ikon('yukselis'); ?>Ders Katılımı</span>
            </div>
        </div>
        <?php echo fn_cizgiGrafik($pt_gunluk['etiket'], [
            ['ad' => 'PT seansı', 'degerler' => $pt_gunluk['deger'], 'renk' => 'vurgu'],
            ['ad' => 'Ders katılımı', 'degerler' => $katilim_gunluk['deger'], 'renk' => 'ikinci'],
        ]); ?>
    </div>

    <div class="card">
        <div class="card-title">PT Seans Programı</div>
        <?php if (mysqli_num_rows($seanslar) === 0): ?>
            <p class="bos-kutu">Bugün ve sonrasında PT seansın yok. <a href="pt_dersi.php">Seans ekle</a></p>
        <?php else: ?>
            <ul class="seans-liste">
                <?php while ($s = mysqli_fetch_assoc($seanslar)):
                    $zaman = strtotime($s['DERS_TARIH']);
                    $bitti = $zaman < time(); ?>
                    <li class="<?php echo $bitti ? 'bitti' : ''; ?>">
                        <div>
                            <strong><?php echo date('H:i', $zaman); ?> - <?php echo e($s['AD'] . ' ' . $s['SOY_AD']); ?> •
                                <?php echo e($s['DERS_TURU']); ?></strong>
                            <small><?php echo e(fn_turkceTarih($zaman)); ?></small>
                        </div>
                        <span
                            class="durum-hap <?php echo $bitti ? 'ikinci' : 'turuncu'; ?>"><?php echo $bitti ? 'Tamamlandı' : 'Bekliyor'; ?></span>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="dash-izgara dash-alt">
    <div class="card">
        <div class="card-title">Öğrenci İlerleme & Program Takibi</div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Öğrenci Adı</th>
                        <th>Hedef / Program</th>
                        <th>İlerleme</th>
                        <th>Durum</th>
                        <th class="sag">İşlemler</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($programlar) === 0)
                        fn_bosSatir(6, 'Henüz program yazılmadı.'); ?>
                    <?php while ($p = mysqli_fetch_assoc($programlar)):
                        $bas = strtotime($p['BASLAMA_TARIHI']);
                        $bit = strtotime($p['BITIS_TARIHI']);
                        $ilerleme = $bit > $bas ? (int) max(0, min(100, round((time() - $bas) / ($bit - $bas) * 100))) : 100; ?>
                        <tr>
                            <td>#<?php echo str_pad($p['UYE_ID'], 2, '0', STR_PAD_LEFT); ?></td>
                            <td>
                                <div class="kisi-hucre"><span
                                        class="bas-harf"><?php echo e(fn_basHarf($p['AD'], $p['SOY_AD'])); ?></span><?php echo e($p['AD'] . ' ' . $p['SOY_AD']); ?>
                                </div>
                            </td>
                            <td><?php echo e($p['PROGRAM_ADI']); ?> <small style="color:var(--yazi-3)">•
                                    <?php echo e($p['PROGRAM_TURU']); ?></small></td>
                            <td>
                                <div class="ilerleme-hucre">
                                    <div class="kpi-ilerleme <?php echo $ilerleme < 50 ? 'dusuk' : ''; ?>"><span
                                            style="width:<?php echo $ilerleme; ?>%"></span></div>
                                    %<?php echo $ilerleme; ?>
                                </div>
                            </td>
                            <td>
                                <?php if ($bit < time()): ?><span class="durum-hap sonuk">Tamamlandı</span>
                                <?php elseif ($bas > time()): ?><span class="durum-hap turuncu">Başlamadı</span>
                                <?php else: ?><span class="durum-hap yesil">Aktif</span><?php endif; ?>
                            </td>
                            <td class="sag"><a href="program.php" class="btn btn-secondary btn-sm">Programlara Git</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Hızlı İşlemler</div>
        <div class="hizli-izgara">
            <a href="program.php" class="hizli-kutu vurgu"><?php echo fn_ikon('kalem'); ?>Yeni Program Yaz</a>
            <a href="olcum.php" class="hizli-kutu notr"><?php echo fn_ikon('cetvel'); ?>Ölçüm Gir</a>
            <a href="katilim.php" class="hizli-kutu notr"><?php echo fn_ikon('onay_liste'); ?>Ders Yoklaması</a>
            <a href="pt_dersi.php" class="hizli-kutu notr"><?php echo fn_ikon('halter'); ?>PT Seansı Ekle</a>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>