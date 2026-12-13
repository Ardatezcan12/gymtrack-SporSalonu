<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('antrenor');

$sayfa_basligi = 'PT Dersleri';
$kullanici = oturumAl();
$antrenor_id = (int) ($kullanici['ref_id'] ?? 0);
$hatalar = [];
$basari = fn_flashAl();

$DERS_TURLERI = ['Kilo Verme', 'Kas Kazanma', 'Kondisyon', 'Esneklik', 'Rehabilitasyon'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $ders_tarih = trim($_POST['ders_tarih'] ?? '');
    $ders_ucreti = trim($_POST['ders_ucreti'] ?? '');
    $kalori = trim($_POST['kalori'] ?? '');
    $ders_turu = temizle($_POST['ders_turu'] ?? '');

    $uye = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);
    $antrenor = fn_tekKayit($conn, "SELECT ANTRENOR_ADI, ANTRENOR_SOY_AD FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$antrenor_id]);

    if (!$uye)
        $hatalar[] = 'Listeden bir üye seçin.';
    if (!$antrenor)
        $hatalar[] = 'Antrenör kaydınız bulunamadı.';
    if (!in_array($ders_turu, $DERS_TURLERI, true))
        $hatalar[] = 'Listeden bir ders türü seçin.';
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
            "INSERT INTO pt_dersleri (UYE_ID, ANTRENOR_ID, UYE_ADI, ANTRENOR_ADI, DERS_TARIH, DERS_UCRETI, YAKILAN_KALORI, DERS_TURU, YAKILAN_KILO, BASLAMA_SAAT, BITIS_SAAT, DERS_IPTAL_SEBEP, SET_SAYISI, DERS_SURESI) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, TIME(?), ADDTIME(TIME(?), '01:00:00'), 'Yok', 1, '01:00:00')",
            'iisssddsss',
            [$uye_id, $antrenor_id, $uye_adi, $antrenor_adi, fn_mysqlTarihSaat($ders_tarih), fn_sayi($ders_ucreti), fn_sayi($kalori), $ders_turu, fn_mysqlTarihSaat($ders_tarih), fn_mysqlTarihSaat($ders_tarih)]
        );
        fn_basariylaDon($uye_adi . ' için PT dersi eklendi.');
    }
}

$pt_dersler = fn_sorgu($conn, "
    SELECT p.*, u.AD, u.SOY_AD
    FROM pt_dersleri p
    LEFT JOIN uyeler u ON p.UYE_ID = u.UYE_ID
    WHERE p.ANTRENOR_ID = ?
    ORDER BY p.DERS_TARIH DESC
", 'i', [$antrenor_id]);
$uyeler = fn_sorgu($conn, "SELECT UYE_ID, AD, SOY_AD FROM uyeler ORDER BY AD");

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">➕ Yeni PT Dersi Ekle</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Üye</label>
                <select name="uye_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($u = mysqli_fetch_assoc($uyeler)): ?>
                        <option value="<?php echo (int) $u['UYE_ID']; ?>" <?php echo (int) ($_POST['uye_id'] ?? 0) === (int) $u['UYE_ID'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['AD'] . ' ' . $u['SOY_AD']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Ders Türü</label>
                <select name="ders_turu" class="form-control" required>
                    <option value="Kilo Verme">Kilo Verme</option>
                    <option value="Kas Kazanma">Kas Kazanma</option>
                    <option value="Kondisyon">Kondisyon</option>
                    <option value="Esneklik">Esneklik</option>
                    <option value="Rehabilitasyon">Rehabilitasyon</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="ders_tarih">Ders Tarihi ve Saati</label>
                <input type="datetime-local" id="ders_tarih" name="ders_tarih" class="form-control" required
                    value="<?php echo e($_POST['ders_tarih'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Ders Ücreti (₺)</label>
                <input type="number" name="ders_ucreti" class="form-control" step="0.01" min="0" required
                    value="<?php echo e($_POST['ders_ucreti'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Hedef Kalori</label>
            <input type="number" name="kalori" class="form-control" min="0" max="5000" required
                value="<?php echo e($_POST['kalori'] ?? ''); ?>">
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
                    <th>Üye</th>
                    <th>Ders Türü</th>
                    <th>Tarih</th>
                    <th>Ücret</th>
                    <th>Kalori</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($pt_dersler) === 0)
                    fn_bosSatir(5, 'Henüz PT dersi eklemediniz.'); ?>
                <?php while ($d = mysqli_fetch_assoc($pt_dersler)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($d['AD'] . ' ' . $d['SOY_AD']); ?></td>
                        <td><?php echo htmlspecialchars($d['DERS_TURU'] ?? 'PT Dersi'); ?></td>
                        <td><?php echo fn_formatTarih($d['DERS_TARIH'], 'd.m.Y H:i'); ?></td>
                        <td><?php echo number_format($d['DERS_UCRETI'], 2); ?> ₺</td>
                        <td><?php echo $d['YAKILAN_KALORI']; ?> kcal</td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>