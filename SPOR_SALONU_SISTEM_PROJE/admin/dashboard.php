<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

rolKontrol('admin');

$sayfa_basligi = 'Admin Dashboard';

// ---- Üst kartlar: hepsi veritabanından ----
$toplam_uye      = (int)fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM uyeler")['s'];
$toplam_antrenor = (int)fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM antrenorler")['s'];

// Aktif üye: son 30 günde salona en az bir kez gelen üye
$aktif_uye = (int)fn_tekKayit($conn, "SELECT COUNT(DISTINCT UYE_ID) AS s FROM giris_kayitlari WHERE GIRIS_SAAT >= ?", 's',
    [date('Y-m-d', strtotime('-30 days'))])['s'];

// Ders doluluğu: yaklaşan derslerde kayıtlı kişi / kontenjan
$doluluk = fn_tekKayit($conn, "
    SELECT COUNT(*) AS ders, COALESCE(SUM(g.KONTENJAN), 0) AS kontenjan, COALESCE(SUM(k.sayi), 0) AS kayitli
    FROM grup_dersleri g
    LEFT JOIN (SELECT GRUP_DERS_ID, COUNT(*) AS sayi FROM grup_ders_katilim GROUP BY GRUP_DERS_ID) k ON k.GRUP_DERS_ID = g.GRUP_DERS_ID
    WHERE g.DERS_TARIH >= NOW()");
$ders_doluluk = $doluluk['kontenjan'] > 0 ? round($doluluk['kayitli'] / $doluluk['kontenjan'] * 100, 1) : 0;

// Aylık gelir ve son 6 ayın eğilimi
$ay_basi       = date('Y-m-01');
$bu_ay_gelir   = (float)fn_tekKayit($conn, "SELECT COALESCE(SUM(TOPLAM_UCRET), 0) AS s FROM odeme_kayitlari WHERE ODEME_TARIHI >= ?", 's', [$ay_basi])['s'];
$gecen_ay_gelir = (float)fn_tekKayit($conn, "SELECT COALESCE(SUM(TOPLAM_UCRET), 0) AS s FROM odeme_kayitlari WHERE ODEME_TARIHI >= ? AND ODEME_TARIHI < ?", 'ss',
    [date('Y-m-d', mktime(0, 0, 0, (int)date('n') - 1, 1)), $ay_basi])['s'];
$gelir_degisim = fn_degisim($bu_ay_gelir, $gecen_ay_gelir);
$gelir_egilim = [];
for ($i = 5; $i >= 0; $i--) {
    $bas = date('Y-m-d', mktime(0, 0, 0, (int)date('n') - $i, 1));
    $son = date('Y-m-d', mktime(0, 0, 0, (int)date('n') - $i + 1, 1));
    $gelir_egilim[] = (float)fn_tekKayit($conn, "SELECT COALESCE(SUM(TOPLAM_UCRET), 0) AS s FROM odeme_kayitlari WHERE ODEME_TARIHI >= ? AND ODEME_TARIHI < ?", 'ss', [$bas, $son])['s'];
}

// Anlık salon trafiği: bugün girip henüz çıkış yapmayanlar
$iceride   = (int)fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM giris_kayitlari WHERE CIKIS_SAAT IS NULL AND DATE(GIRIS_SAAT) = CURDATE()")['s'];
$anlik_yuzde = SALON_KAPASITESI > 0 ? min(100, round($iceride / SALON_KAPASITESI * 100)) : 0;

// ---- Grafik: son 7 günün girişleri ve ödemeleri ----
$girisler = fn_gunlukSayim($conn, "SELECT DATE(GIRIS_SAAT) AS gun, COUNT(*) AS sayi FROM giris_kayitlari WHERE GIRIS_SAAT >= ? GROUP BY gun", 7);
$odemeler = fn_gunlukSayim($conn, "SELECT ODEME_TARIHI AS gun, COUNT(*) AS sayi FROM odeme_kayitlari WHERE ODEME_TARIHI >= ? GROUP BY gun", 7);
$bugun_giris = (int)end($girisler['deger']);

// ---- Salon durumu ----
$yaklasan_ders = (int)$doluluk['ders'];
$bozuk_cihaz   = (int)fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM cihazlar WHERE CIHAZ_DURUMU <> 'Çalışıyor'")['s'];
$toplam_cihaz  = (int)fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM cihazlar")['s'];

// ---- Listeler ----
$son_uyeler = fn_sorgu($conn, "SELECT UYE_ID, AD, SOY_AD, TC_NO, UYELIK_TIPI_ID FROM uyeler ORDER BY UYE_ID DESC LIMIT 5");
$antrenorler = fn_sorgu($conn, "SELECT ANTRENOR_ADI, ANTRENOR_SOY_AD FROM antrenorler ORDER BY ANTRENOR_ID LIMIT 4");
$dersler = fn_sorgu($conn, "
    SELECT g.DERS_ADI, g.DERS_TARIH, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD
    FROM grup_dersleri g LEFT JOIN antrenorler a ON a.ANTRENOR_ID = g.ANTRENOR_ID
    WHERE g.DERS_TARIH >= CURDATE() ORDER BY g.DERS_TARIH LIMIT 4");

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<!-- Üst istatistik kartları -->
<div class="dash-izgara dash-ust-5">
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Toplam Üye</div>
            <div class="kpi-deger"><?php echo number_format($toplam_uye, 0, ',', '.'); ?></div>
            <div class="kpi-alt"><?php echo $aktif_uye; ?> aktif <small>(son 30 gün)</small></div>
        </div>
        <div class="kpi-gorsel"><?php echo fn_miniCubuk($girisler['deger']); ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Toplam Antrenör</div>
            <div class="kpi-deger"><?php echo $toplam_antrenor; ?></div>
            <div class="kpi-alt"><?php echo $yaklasan_ders; ?> yaklaşan ders</div>
        </div>
        <div class="kpi-gorsel avatar-grup">
            <?php while ($a = mysqli_fetch_assoc($antrenorler)): ?>
                <span title="<?php echo e($a['ANTRENOR_ADI'] . ' ' . $a['ANTRENOR_SOY_AD']); ?>"><?php echo e(fn_basHarf($a['ANTRENOR_ADI'], $a['ANTRENOR_SOY_AD'])); ?></span>
            <?php endwhile; ?>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Ders Doluluk</div>
            <div class="kpi-deger">%<?php echo str_replace('.', ',', $ders_doluluk); ?></div>
            <div class="kpi-alt"><?php echo (int)$doluluk['kayitli']; ?> / <?php echo (int)$doluluk['kontenjan']; ?> kontenjan</div>
        </div>
        <div class="kpi-gorsel"><?php echo fn_halka($ders_doluluk, 74); ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Aylık Gelir</div>
            <div class="kpi-deger"><?php echo fn_para($bu_ay_gelir); ?></div>
            <div class="kpi-alt">
                <?php if ($gelir_degisim !== null): ?>
                    <span class="artis"><?php echo fn_ikon('yukselis'); ?><?php echo ($gelir_degisim >= 0 ? '+' : '') . str_replace('.', ',', $gelir_degisim); ?>%</span> geçen aya göre
                <?php else: ?>
                    Bu ayın ödemeleri
                <?php endif; ?>
            </div>
        </div>
        <div class="kpi-gorsel"><?php echo fn_miniCizgi($gelir_egilim); ?></div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Anlık Salon Trafiği</div>
            <div class="kpi-deger"><?php echo $iceride; ?> <small>Kişi</small></div>
            <div class="kpi-alt">Anlık doluluk %<?php echo $anlik_yuzde; ?></div>
        </div>
        <div class="kpi-gorsel"><span class="nabiz-nokta"></span></div>
    </div>
</div>

<!-- Grafik, doluluk, hızlı işlemler -->
<div class="dash-izgara dash-orta-3">
    <div class="card">
        <div class="kart-ust">
            <div class="card-title">Haftalık Giriş ve Ödemeler</div>
            <div class="kart-ust-not">
                <span class="vurgu"><?php echo fn_ikon('yukselis'); ?><?php echo array_sum($girisler['deger']); ?> Giriş</span>
                <span class="ikinci"><?php echo fn_ikon('yukselis'); ?><?php echo array_sum($odemeler['deger']); ?> Ödeme</span>
            </div>
        </div>
        <?php echo fn_cizgiGrafik($girisler['etiket'], [
            ['ad' => 'Giriş',  'degerler' => $girisler['deger'], 'renk' => 'vurgu'],
            ['ad' => 'Ödeme', 'degerler' => $odemeler['deger'], 'renk' => 'ikinci'],
        ]); ?>
    </div>

    <div class="card">
        <div class="card-title">Salon Doluluk & Seanslar</div>
        <div class="halka-blok">
            <?php echo fn_halka($anlik_yuzde, 160, '%' . $anlik_yuzde, 14); ?>
            <ul class="lejant">
                <li>Bugünkü giriş<small><?php echo $bugun_giris; ?> kişi • kapasite <?php echo SALON_KAPASITESI; ?></small></li>
                <li class="ikinci">Yaklaşan ders<small><?php echo $yaklasan_ders; ?> seans</small></li>
                <li class="sonuk">Cihaz durumu<small><?php echo $toplam_cihaz - $bozuk_cihaz; ?> / <?php echo $toplam_cihaz; ?> çalışıyor</small></li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Hızlı İşlemler</div>
        <div class="hizli-izgara">
            <a href="uyeler.php#ekle" class="hizli-kutu vurgu"><?php echo fn_ikon('kullanici_ekle'); ?>Yeni Üye Kaydı</a>
            <a href="odemeler.php" class="hizli-kutu ikinci"><?php echo fn_ikon('kart'); ?>Ödemeler</a>
            <a href="giris_kayitlari.php" class="hizli-kutu mavi"><?php echo fn_ikon('kapi'); ?>Giriş Kaydı</a>
            <a href="cihaz_bakim.php" class="hizli-kutu turuncu"><?php echo fn_ikon('anahtar'); ?>Bakım Kaydı</a>
        </div>
    </div>
</div>

<!-- Son üyeler ve ders programı -->
<div class="dash-izgara dash-alt">
    <div class="card">
        <div class="card-title">Son Kayıt Olan Üyeler</div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr><th>ID</th><th>Üye Adı</th><th>TC No</th><th>Üyelik Tipi</th><th>Durum</th><th class="sag">İşlemler</th></tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($son_uyeler) === 0) fn_bosSatir(6, 'Henüz üye eklenmedi.'); ?>
                    <?php while ($uye = mysqli_fetch_assoc($son_uyeler)):
                        $uyelik = fn_uyelikDurumu($conn, (int)$uye['UYE_ID']); ?>
                        <tr>
                            <td>#<?php echo str_pad($uye['UYE_ID'], 2, '0', STR_PAD_LEFT); ?></td>
                            <td><div class="kisi-hucre"><span class="bas-harf"><?php echo e(fn_basHarf($uye['AD'], $uye['SOY_AD'])); ?></span><?php echo e($uye['AD'] . ' ' . $uye['SOY_AD']); ?></div></td>
                            <td><?php echo e(fn_tcMaske($uye['TC_NO'])); ?></td>
                            <td><?php $plan = fn_plan($uye['UYELIK_TIPI_ID']); echo $plan ? e($plan['ad']) : '—'; ?></td>
                            <td>
                                <?php if ($uyelik && $uyelik['kalan'] > 0): ?>
                                    <span class="durum-hap yesil">Aktif</span>
                                <?php elseif ($uyelik): ?>
                                    <span class="durum-hap turuncu">Süresi Doldu</span>
                                <?php else: ?>
                                    <span class="durum-hap turuncu">Ödeme Bekliyor</span>
                                <?php endif; ?>
                            </td>
                            <td class="sag"><a href="uyeler.php?ara=<?php echo urlencode($uye['AD'] . ' ' . $uye['SOY_AD']); ?>" class="btn btn-secondary btn-sm">Detay</a></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Yaklaşan Ders Programı</div>
        <?php if (mysqli_num_rows($dersler) === 0): ?>
            <p class="bos-kutu">Yaklaşan ders yok. <a href="dersler.php">Ders ekle</a></p>
        <?php else: ?>
            <ul class="zaman-cizelgesi">
                <?php $ilk = true; while ($d = mysqli_fetch_assoc($dersler)): $zaman = strtotime($d['DERS_TARIH']); ?>
                    <li class="<?php echo $ilk ? 'simdi' : ''; $ilk = false; ?>">
                        <span class="zaman-saat"><?php echo date('H:i', $zaman); ?></span>
                        <div class="zaman-kutu">
                            <strong><?php echo e($d['DERS_ADI']); ?></strong>
                            <small><?php echo e(fn_turkceTarih($zaman, false)); ?> • <?php echo $d['ANTRENOR_ADI'] ? e($d['ANTRENOR_ADI'] . ' ' . mb_substr($d['ANTRENOR_SOY_AD'], 0, 1) . '.') : 'Antrenör yok'; ?></small>
                        </div>
                    </li>
                <?php endwhile; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
