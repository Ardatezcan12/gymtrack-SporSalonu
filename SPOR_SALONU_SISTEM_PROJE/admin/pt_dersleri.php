<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'PT Dersleri';
$hatalar = [];
$basari = fn_flashAl();

// SİL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $pt_id = (int) ($_POST['pt_ders_id'] ?? 0);
    $silinen = fn_sorgu($conn, "DELETE FROM pt_dersleri WHERE PT_DERS_ID = ?", 'i', [$pt_id]);

    if ($silinen === 0) {
        $hatalar[] = 'Silinmek istenen PT dersi bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        fn_basariylaDon('#' . $pt_id . ' numaralı PT dersi silindi.');
    }
}

// EKLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $antrenor_id = (int) ($_POST['antrenor_id'] ?? 0);
    $ders_tarih = trim($_POST['ders_tarih'] ?? '');
    $ders_ucreti = trim($_POST['ders_ucreti'] ?? '');
    $kalori = trim($_POST['kalori'] ?? '');

    $uye = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);
    $antrenor = fn_tekKayit($conn, "SELECT ANTRENOR_ADI, ANTRENOR_SOY_AD FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$antrenor_id]);

    if (!$uye)
        $hatalar[] = 'Listeden bir üye seçin.';
    if (!$antrenor)
        $hatalar[] = 'Listeden bir antrenör seçin.';
    if (!fn_tarihSaatMi($ders_tarih))
        $hatalar[] = 'Ders tarihi ve saati geçerli olmalıdır.';
    if (!fn_sayiMi($ders_ucreti))
        $hatalar[] = 'Ders ücreti bir sayı olmalıdır.';
    elseif (fn_sayi($ders_ucreti) < 0)
        $hatalar[] = 'Ders ücreti negatif olamaz.';
    if (!fn_sayiMi($kalori))
        $hatalar[] = 'Hedef kalori bir sayı olmalıdır.';
    elseif (fn_sayi($kalori) < 0 || fn_sayi($kalori) > 5000)
        $hatalar[] = 'Hedef kalori 0 ile 5000 arasında olmalıdır.';

    if (empty($hatalar)) {
        $uye_adi = $uye['AD'] . ' ' . $uye['SOY_AD'];
        $antrenor_adi = $antrenor['ANTRENOR_ADI'] . ' ' . $antrenor['ANTRENOR_SOY_AD'];
        fn_sorgu(
            $conn,
            "INSERT INTO pt_dersleri (UYE_ID, ANTRENOR_ID, UYE_ADI, ANTRENOR_ADI, DERS_TARIH, DERS_UCRETI, YAKILAN_KALORI, YAKILAN_KILO, BASLAMA_SAAT, BITIS_SAAT, DERS_IPTAL_SEBEP, SET_SAYISI, DERS_SURESI) VALUES (?, ?, ?, ?, ?, ?, ?, 0, TIME(?), ADDTIME(TIME(?), '01:00:00'), 'Yok', 1, '01:00:00')",
            'iisssddss',
            [$uye_id, $antrenor_id, $uye_adi, $antrenor_adi, fn_mysqlTarihSaat($ders_tarih), fn_sayi($ders_ucreti), fn_sayi($kalori), fn_mysqlTarihSaat($ders_tarih), fn_mysqlTarihSaat($ders_tarih)]
        );
        fn_basariylaDon($uye_adi . ' için PT dersi eklendi.');
    }
}

$pt_dersleri = fn_sorgu($conn, "
    SELECT p.*, u.AD, u.SOY_AD, a.ANTRENOR_ADI AS A_AD, a.ANTRENOR_SOY_AD AS A_SOYAD
    FROM pt_dersleri p
    LEFT JOIN uyeler u ON p.UYE_ID = u.UYE_ID
    LEFT JOIN antrenorler a ON p.ANTRENOR_ID = a.ANTRENOR_ID
    ORDER BY p.PT_DERS_ID DESC
");
$uyeler = fn_sorgu($conn, "SELECT UYE_ID, AD, SOY_AD FROM uyeler ORDER BY AD");
$antrenorler = fn_sorgu($conn, "SELECT ANTRENOR_ID, ANTRENOR_ADI, ANTRENOR_SOY_AD FROM antrenorler ORDER BY ANTRENOR_ADI");
$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">➕ Yeni PT Dersi Ekle</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="uye_id">Üye</label>
                <select id="uye_id" name="uye_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($u = mysqli_fetch_assoc($uyeler)): ?>
                        <option value="<?php echo (int) $u['UYE_ID']; ?>" <?php echo (int) ($eski['uye_id'] ?? 0) === (int) $u['UYE_ID'] ? 'selected' : ''; ?>><?php echo e($u['AD'] . ' ' . $u['SOY_AD']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="antrenor_id">Antrenör</label>
                <select id="antrenor_id" name="antrenor_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($a = mysqli_fetch_assoc($antrenorler)): ?>
                        <option value="<?php echo (int) $a['ANTRENOR_ID']; ?>" <?php echo (int) ($eski['antrenor_id'] ?? 0) === (int) $a['ANTRENOR_ID'] ? 'selected' : ''; ?>>
                            <?php echo e($a['ANTRENOR_ADI'] . ' ' . $a['ANTRENOR_SOY_AD']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="ders_tarih">Ders Tarihi</label>
                <input type="datetime-local" id="ders_tarih" name="ders_tarih" class="form-control" required
                    value="<?php echo e($eski['ders_tarih'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="ders_ucreti">Ders Ücreti (₺)</label>
                <input type="number" id="ders_ucreti" name="ders_ucreti" class="form-control" step="0.01" min="0"
                    required value="<?php echo e($eski['ders_ucreti'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="kalori">Hedef Kalori (kcal)</label>
            <input type="number" id="kalori" name="kalori" class="form-control" min="0" max="5000" required
                value="<?php echo e($eski['kalori'] ?? ''); ?>">
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">PT Dersi Ekle</button>
    </form>
</div>

<div class="card">
    <div class="card-title">🏃 PT Ders Listesi</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Üye</th>
                    <th>Ders Türü</th>
                    <th>Antrenör</th>
                    <th>Tarih</th>
                    <th>Ücret</th>
                    <th>Kalori</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($pt_dersleri) === 0)
                    fn_bosSatir(8, 'Henüz PT dersi eklenmedi.'); ?>
                <?php while ($d = mysqli_fetch_assoc($pt_dersleri)): ?>
                    <tr>
                        <td><?php echo (int) $d['PT_DERS_ID']; ?></td>
                        <td><?php echo e($d['AD'] ? $d['AD'] . ' ' . $d['SOY_AD'] : $d['UYE_ADI']); ?></td>
                        <td><?php echo e($d['DERS_TURU'] ?? 'PT Dersi'); ?></td>
                        <td><?php echo e($d['A_AD'] ? $d['A_AD'] . ' ' . $d['A_SOYAD'] : $d['ANTRENOR_ADI']); ?></td>
                        <td><?php echo fn_formatTarih($d['DERS_TARIH'], 'd.m.Y H:i'); ?></td>
                        <td><?php echo number_format($d['DERS_UCRETI'], 2, ',', '.'); ?> ₺</td>
                        <td><?php echo e($d['YAKILAN_KALORI']); ?> kcal</td>
                        <td>
                            <form method="POST" class="satir-form"
                                onsubmit="return confirm('Silmek istediğinizden emin misiniz?')">
                                <input type="hidden" name="pt_ders_id" value="<?php echo (int) $d['PT_DERS_ID']; ?>">
                                <button type="submit" name="sil" class="btn btn-danger btn-sm">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>