<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

rolKontrol('antrenor');

$sayfa_basligi = 'Katılım Girişi';
$kullanici = oturumAl();
$antrenor_id = (int) $kullanici['ref_id'];
$hatalar = [];
$basari = fn_flashAl();

$ders_id = (int) ($_GET['ders_id'] ?? 0);

// Katılım kaydet
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $ders_id = (int) ($_POST['ders_id'] ?? 0);

    // Ders bu antrenöre ait olmalı; üye gerçekten var olmalı
    $ders = fn_tekKayit($conn, "SELECT DERS_ADI, KONTENJAN FROM grup_dersleri WHERE GRUP_DERS_ID = ? AND ANTRENOR_ID = ?", 'ii', [$ders_id, $antrenor_id]);
    $uye = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);

    if (!$ders)
        $hatalar[] = 'Listeden kendi derslerinizden birini seçin.';
    if (!$uye)
        $hatalar[] = 'Listeden bir üye seçin.';

    if (empty($hatalar)) {
        $zatenVar = fn_tekKayit($conn, "SELECT DERS_KATILIM_ID FROM grup_ders_katilim WHERE GRUP_DERS_ID = ? AND UYE_ID = ?", 'ii', [$ders_id, $uye_id]);
        $mevcut = fn_tekKayit($conn, "SELECT COUNT(*) AS sayi FROM grup_ders_katilim WHERE GRUP_DERS_ID = ?", 'i', [$ders_id])['sayi'];

        $uyelik = fn_uyelikDurumu($conn, $uye_id);

        if ($zatenVar) {
            $hatalar[] = $uye['AD'] . ' ' . $uye['SOY_AD'] . ' bu derse zaten kayıtlı.';
        } elseif (!$uyelik || $uyelik['kalan'] <= 0) {
            $hatalar[] = $uye['AD'] . ' ' . $uye['SOY_AD'] . ' adlı üyenin aktif üyeliği yok; derse eklenemez.';
        } elseif ($mevcut >= $ders['KONTENJAN']) {
            $hatalar[] = 'Kontenjan dolu (' . $mevcut . ' / ' . $ders['KONTENJAN'] . '); yeni katılımcı eklenemez.';
        }
    }

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "INSERT INTO grup_ders_katilim (GRUP_DERS_ID, UYE_ID, KATILIM_TARIHI, DERS_ADI, ANTRENOR_ID, ANTRENOR_ADI, ANTRENOR_SOY_ADI, KATILIMCI_SAYISI, KATILAMAYAN_SAYISI) VALUES (?, ?, NOW(), ?, ?, 'Belirtilmedi', 'Belirtilmedi', 1, 0)",
            'iisi',
            [$ders_id, $uye_id, $ders['DERS_ADI'], $antrenor_id]
        );
        fn_basariylaDon($uye['AD'] . ' ' . $uye['SOY_AD'] . ', "' . $ders['DERS_ADI'] . '" dersine eklendi.', '?ders_id=' . $ders_id);
    }
}

$dersler = fn_sorgu($conn, "SELECT * FROM grup_dersleri WHERE ANTRENOR_ID = ? ORDER BY DERS_TARIH DESC", 'i', [$antrenor_id]);
$uyeler = fn_sorgu($conn, "SELECT UYE_ID, AD, SOY_AD FROM uyeler ORDER BY AD");

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">✅ Katılım Girişi</div>
    <?php if (mysqli_num_rows($dersler) === 0): ?>
        <p class="bos-liste">Size atanmış ders henüz yok; katılım girmek için önce yöneticinin size ders ataması gerekir.
        </p>
    <?php else: ?>
        <form method="POST">
            <div class="form-group">
                <label for="ders_id">Ders Seç</label>
                <select id="ders_id" name="ders_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($d = mysqli_fetch_assoc($dersler)): ?>
                        <option value="<?php echo (int) $d['GRUP_DERS_ID']; ?>" <?php echo (int) $d['GRUP_DERS_ID'] === $ders_id ? 'selected' : ''; ?>>
                            <?php echo e($d['DERS_ADI']); ?> - <?php echo fn_formatTarih($d['DERS_TARIH'], 'd.m.Y H:i'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="uye_id">Üye Seç</label>
                <select id="uye_id" name="uye_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($u = mysqli_fetch_assoc($uyeler)): ?>
                        <option value="<?php echo (int) $u['UYE_ID']; ?>"><?php echo e($u['AD'] . ' ' . $u['SOY_AD']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Katılımı Kaydet</button>
            <?php if ($ders_id): ?>
                <a href="katilimcilar.php?ders_id=<?php echo $ders_id; ?>" class="btn btn-secondary">Katılımcıları Gör</a>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>