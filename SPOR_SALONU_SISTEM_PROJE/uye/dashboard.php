<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

rolKontrol('uye');

$sayfa_basligi = 'Üye Dashboard';
$kullanici = oturumAl();
$uye_id = (int) ($kullanici['ref_id'] ?? 0);

// ---- Üyelik: son üyelik ödemesinden hesaplanır ----
$uyelik = fn_uyelikDurumu($conn, $uye_id);
$uyelik_yuzde = $uyelik ? round($uyelik['kalan'] / $uyelik['toplam'] * 100) : 0;
$aylar = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

// ---- Haftalık antrenman: son 7 günde salona gelinen gün sayısı ----
const HAFTALIK_HEDEF = 5;
$haftalik_gun = (int) fn_tekKayit(
    $conn,
    "SELECT COUNT(DISTINCT DATE(GIRIS_SAAT)) AS s FROM giris_kayitlari WHERE UYE_ID = ? AND GIRIS_SAAT >= ?",
    'is',
    [$uye_id, date('Y-m-d', strtotime('-6 days'))]
)['s'];

// ---- PT seansları ----
$pt = fn_tekKayit($conn, "
    SELECT COUNT(*) AS kalan, MIN(DERS_TARIH) AS siradaki FROM pt_dersleri WHERE UYE_ID = ? AND DERS_TARIH >= NOW()", 'i', [$uye_id]);
$pt_antrenor = $pt['siradaki'] ? fn_tekKayit($conn, "
    SELECT a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD FROM pt_dersleri p JOIN antrenorler a ON a.ANTRENOR_ID = p.ANTRENOR_ID
    WHERE p.UYE_ID = ? AND p.DERS_TARIH = ? LIMIT 1", 'is', [$uye_id, $pt['siradaki']]) : null;
$pt_toplam = (int) fn_tekKayit($conn, "SELECT COUNT(*) AS s FROM pt_dersleri WHERE UYE_ID = ?", 'i', [$uye_id])['s'];

// ---- Ölçümler: son ölçüm ve kilo geçmişi ----
$olcumler = [];
$sonuc = fn_sorgu($conn, "SELECT OLCUM_TARIH, KILO_KG, YAG_ORANI FROM vucut_olcumleri WHERE UYE_ID = ? ORDER BY OLCUM_TARIH DESC, OLCUM_ID DESC LIMIT 8", 'i', [$uye_id]);
while ($o = mysqli_fetch_assoc($sonuc))
    $olcumler[] = $o;
$son_olcum = $olcumler[0] ?? null;
$kilo_gecmisi = array_reverse(array_map(fn($o) => (float) $o['KILO_KG'], $olcumler));

// ---- Grafik: son 14 gün salonda geçen süre (dk); bu ay PT'de yakılan kalori başlıkta ----
$sure = fn_gunlukSayim($conn, "
    SELECT DATE(GIRIS_SAAT) AS gun, SUM(TIMESTAMPDIFF(MINUTE, GIRIS_SAAT, COALESCE(CIKIS_SAAT, LEAST(NOW(), GIRIS_SAAT + INTERVAL 3 HOUR)))) AS sayi
    FROM giris_kayitlari WHERE GIRIS_SAAT >= ? AND UYE_ID = ? GROUP BY gun", 14, 'si', [$uye_id]);
$bu_ay_antrenman = (int) fn_tekKayit($conn, "SELECT COUNT(DISTINCT DATE(GIRIS_SAAT)) AS s FROM giris_kayitlari WHERE UYE_ID = ? AND GIRIS_SAAT >= ?", 'is', [$uye_id, date('Y-m-01')])['s'];
$bu_ay_kalori = (float) fn_tekKayit($conn, "SELECT COALESCE(SUM(YAKILAN_KALORI), 0) AS s FROM pt_dersleri WHERE UYE_ID = ? AND DERS_TARIH >= ? AND DERS_TARIH <= NOW()", 'is', [$uye_id, date('Y-m-01')])['s'];

// ---- Aktif antrenman programı ----
$program = fn_tekKayit($conn, "
    SELECT p.*, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD FROM programlar p LEFT JOIN antrenorler a ON a.ANTRENOR_ID = p.ANTRENOR_ID
    WHERE p.UYE_ID = ? ORDER BY p.BITIS_TARIHI >= NOW() DESC, p.BASLAMA_TARIHI DESC LIMIT 1", 'i', [$uye_id]);

// ---- Kayıtlı olduğum yaklaşan grup dersleri ----
$dersler = fn_sorgu($conn, "
    SELECT g.DERS_ADI, g.DERS_TARIH, g.KONTENJAN, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD,
           (SELECT COUNT(*) FROM grup_ders_katilim x WHERE x.GRUP_DERS_ID = g.GRUP_DERS_ID) AS kayitli
    FROM grup_ders_katilim k
    JOIN grup_dersleri g ON g.GRUP_DERS_ID = k.GRUP_DERS_ID
    LEFT JOIN antrenorler a ON a.ANTRENOR_ID = g.ANTRENOR_ID
    WHERE k.UYE_ID = ? AND g.DERS_TARIH >= CURDATE()
    ORDER BY g.DERS_TARIH LIMIT 4", 'i', [$uye_id]);

// ---- Salonda mıyım? ----
$iceride = fn_tekKayit($conn, "SELECT GIRIS_SAAT FROM giris_kayitlari WHERE UYE_ID = ? AND CIKIS_SAAT IS NULL ORDER BY GIRIS_ID DESC LIMIT 1", 'i', [$uye_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="dash-izgara dash-ust-4">
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Kalan Üyelik</div>
            <?php if ($uyelik): ?>
                <div class="kpi-deger"><?php echo $uyelik['kalan']; ?> <small>Gün</small></div>
                <div class="kpi-alt"><?php echo e($uyelik['tip']); ?> •
                    <?php echo date('j', $uyelik['bitis']) . ' ' . $aylar[(int) date('n', $uyelik['bitis'])] . ' ' . date('Y', $uyelik['bitis']); ?>
                    bitiş</div>
                <div class="ilerleme-hucre" style="margin-top:12px">
                    <div class="kpi-ilerleme"><span style="width:<?php echo $uyelik_yuzde; ?>%"></span></div>
                    <span class="kpi-yuzde">%<?php echo $uyelik_yuzde; ?></span>
                </div>
            <?php else: ?>
                <div class="kpi-deger">— </div>
                <?php $secilen_plan = fn_plan(fn_tekKayit($conn, "SELECT UYELIK_TIPI_ID FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id])['UYELIK_TIPI_ID'] ?? 0); ?>
                <div class="kpi-alt">
                    <?php echo $secilen_plan ? e($secilen_plan['ad']) . ' seçildi, ödeme bekleniyor. ' : 'Üyelik ödemesi yok. '; ?><a
                        href="odemelerim.php" style="color:var(--vurgu)">Ödeme yap</a></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Haftalık Antrenman</div>
            <div class="kpi-deger"><?php echo $haftalik_gun; ?> / <?php echo HAFTALIK_HEDEF; ?> <small>Gün</small></div>
            <div class="kpi-alt">Hedefe %<?php echo min(100, round($haftalik_gun / HAFTALIK_HEDEF * 100)); ?> ulaşıldı
            </div>
            <div class="kpi-bolumlu">
                <?php for ($i = 1; $i <= HAFTALIK_HEDEF; $i++): ?><span
                        class="<?php echo $i <= $haftalik_gun ? 'dolu' : ''; ?>"></span><?php endfor; ?>
            </div>
        </div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Yaklaşan PT Seansı</div>
            <div class="kpi-deger"><?php echo (int) $pt['kalan']; ?> <small>Seans</small></div>
            <div class="kpi-alt">
                <?php if ($pt_antrenor): ?>
                    Sıradaki: <?php echo e(fn_turkceTarih(strtotime($pt['siradaki']), false)); ?> •
                    <?php echo e($pt_antrenor['ANTRENOR_ADI'] . ' ' . mb_substr($pt_antrenor['ANTRENOR_SOY_AD'], 0, 1) . '.'); ?>
                <?php else: ?>
                    Toplam <?php echo $pt_toplam; ?> PT seansı aldın
                <?php endif; ?>
            </div>
        </div>
        <div class="kpi-gorsel"><span class="kpi-ikon"><?php echo fn_ikon('kullanicilar'); ?></span></div>
    </div>
    <div class="kpi">
        <div class="kpi-metin">
            <div class="kpi-etiket">Güncel Kilo & Yağ</div>
            <?php if ($son_olcum): ?>
                <div class="kpi-deger"><?php echo str_replace('.', ',', (float) $son_olcum['KILO_KG']); ?> kg</div>
                <?php $gun_once = (int) floor((strtotime('today') - strtotime($son_olcum['OLCUM_TARIH'])) / 86400); ?>
                <div class="kpi-alt">%<?php echo str_replace('.', ',', (float) $son_olcum['YAG_ORANI']); ?> yağ • son ölçüm
                    <?php echo $gun_once === 0 ? 'bugün' : $gun_once . ' gün önce'; ?></div>
            <?php else: ?>
                <div class="kpi-deger">—</div>
                <div class="kpi-alt">Henüz ölçüm girilmedi</div>
            <?php endif; ?>
        </div>
        <?php if (count($kilo_gecmisi) > 1): ?>
            <div class="kpi-gorsel"><?php echo fn_miniCizgi($kilo_gecmisi); ?></div><?php endif; ?>
    </div>
</div>

<div class="dash-izgara dash-orta-2">
    <div class="card">
        <div class="kart-ust">
            <div class="card-title">Salonda Geçen Süre (dk) & Kalori</div>
            <div class="kart-ust-not">
                <span class="vurgu"><?php echo fn_ikon('yukselis'); ?>Bu ay <?php echo $bu_ay_antrenman; ?>
                    antrenman</span>
                <span
                    class="ikinci"><?php echo fn_ikon('alev'); ?><?php echo number_format($bu_ay_kalori, 0, ',', '.'); ?>
                    kcal</span>
            </div>
        </div>
        <?php echo fn_cizgiGrafik($sure['etiket'], [
            ['ad' => 'Salonda geçen süre (dk)', 'degerler' => $sure['deger'], 'renk' => 'vurgu'],
        ]); ?>
    </div>

    <div class="card">
        <?php if ($program): ?>
            <div class="card-title">Antrenman Programım (<?php echo e($program['PROGRAM_ADI']); ?>)</div>
            <ul class="program-satirlari">
                <li><strong>Program türü</strong><i></i><span><?php echo e($program['PROGRAM_TURU']); ?></span></li>
                <li><strong>Hedef kas grubu</strong><i></i><span><?php echo e($program['HEDEF_KAS_GRUBU'] ?: '—'); ?></span>
                </li>
                <li><strong>Egzersiz</strong><i></i><span><?php echo (int) $program['EGZERSIZ_SAYISI']; ?> hareket •
                        <?php echo (int) $program['SET_SAYISI']; ?> Set x <?php echo (int) $program['TEKRAR_SAYISI']; ?>
                        Tekrar</span></li>
                <li><strong>Dinlenme</strong><i></i><span><?php echo e(substr($program['DINLENME_SURESI'], 3)); ?> dk</span>
                </li>
                <li><strong>Günlük
                        kalori</strong><i></i><span><?php echo (int) $program['GUNLUK_KALORI_IHTIYACI'] ? number_format($program['GUNLUK_KALORI_IHTIYACI'], 0, ',', '.') . ' kcal' : '—'; ?></span>
                </li>
                <li><strong>Süre</strong><i></i><span><?php echo fn_formatTarih($program['BASLAMA_TARIHI'], 'd.m.Y'); ?> –
                        <?php echo fn_formatTarih($program['BITIS_TARIHI'], 'd.m.Y'); ?></span></li>
            </ul>
            <a href="programim.php" class="btn btn-primary"><?php echo fn_ikon('oynat'); ?> Programımı Aç</a>
        <?php else: ?>
            <div class="card-title">Antrenman Programım</div>
            <p class="bos-kutu">Antrenörün henüz sana program yazmadı.</p>
        <?php endif; ?>
    </div>
</div>

<div class="dash-izgara dash-alt">
    <div class="card">
        <div class="card-title">Yaklaşan Grup Derslerim</div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Saat</th>
                        <th>Ders Adı</th>
                        <th>Antrenör</th>
                        <th>Kontenjan</th>
                        <th>Durum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($dersler) === 0)
                        fn_bosSatir(5, 'Kayıtlı olduğun yaklaşan ders yok.'); ?>
                    <?php while ($d = mysqli_fetch_assoc($dersler)):
                        $zaman = strtotime($d['DERS_TARIH']); ?>
                        <tr>
                            <td><strong><?php echo date('H:i', $zaman); ?></strong> <small
                                    style="color:var(--yazi-3)"><?php echo e(fn_turkceTarih($zaman, false)); ?></small></td>
                            <td><?php echo e($d['DERS_ADI']); ?></td>
                            <td><?php echo $d['ANTRENOR_ADI'] ? e($d['ANTRENOR_ADI'] . ' ' . mb_substr($d['ANTRENOR_SOY_AD'], 0, 1) . '.') : '—'; ?>
                            </td>
                            <td><?php echo (int) $d['kayitli']; ?>/<?php echo (int) $d['KONTENJAN']; ?></td>
                            <td><span class="durum-hap">Kayıtlı</span></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Üye Kartım</div>
        <div class="qr-kart">
            <div class="qr-kod"><?php echo fn_uyeKartDeseni($uye_id); ?></div>
            <div>
                <?php if ($iceride): ?>
                    <strong>Salondasın</strong>
                    <small>Giriş: <?php echo date('H:i', strtotime($iceride['GIRIS_SAAT'])); ?></small>
                <?php elseif ($uyelik && $uyelik['kalan'] > 0): ?>
                    <strong>Salon Girişi</strong>
                    <small>Giriş / çıkışını buradan kaydet</small>
                <?php else: ?>
                    <strong>Ödeme Bekleniyor</strong>
                    <small>Salona giriş için önce üyelik ödemeni yap</small>
                <?php endif; ?>
                <div class="qr-no">#<?php echo str_pad($uye_id, 5, '0', STR_PAD_LEFT); ?></div>
            </div>
            <?php if ($iceride || ($uyelik && $uyelik['kalan'] > 0)): ?>
                <a href="giris.php" class="qr-sinyal" title="Salon Giriş / Çıkış"><?php echo fn_ikon('sinyal'); ?></a>
            <?php else: ?>
                <a href="odemelerim.php" class="qr-sinyal" title="Ödeme yap"><?php echo fn_ikon('kart'); ?></a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>