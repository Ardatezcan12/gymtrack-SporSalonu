<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Giriş Kayıtları';
$hatalar = [];
$basari = fn_flashAl();

// EKLE (elle giriş kaydı)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $giris_saat = trim($_POST['giris_saat'] ?? '');
    $cikis_saat = trim($_POST['cikis_saat'] ?? '');

    $uye = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);
    if (!$uye)
        $hatalar[] = 'Listeden bir üye seçin.';
    if (!fn_tarihSaatMi($giris_saat))
        $hatalar[] = 'Giriş saati geçerli bir tarih ve saat olmalıdır.';
    if ($cikis_saat !== '') {
        if (!fn_tarihSaatMi($cikis_saat))
            $hatalar[] = 'Çıkış saati geçerli bir tarih ve saat olmalıdır (çıkmadıysa boş bırakın).';
        elseif ($cikis_saat <= $giris_saat)
            $hatalar[] = 'Çıkış saati, giriş saatinden sonra olmalıdır.';
    }

    if (empty($hatalar)) {
        $giris = fn_mysqlTarihSaat($giris_saat);
        $cikis = $cikis_saat === '' ? null : fn_mysqlTarihSaat($cikis_saat);   // boşsa üye "İçeride" görünür
        fn_sorgu(
            $conn,
            "INSERT INTO giris_kayitlari (UYE_ID, SALON_ID, GIRIS_SAAT, CIKIS_SAAT, GIRIS_KOD, FOTO, GUNLUK_GIRIS_SAYISI, GUNLUK_CIKIS_SAYISI, MISAFIR_GIRIS_SAYISI, MISAFIR_CIKIS_SAYISI) VALUES (?, 1, ?, ?, ?, '', 1, 0, 0, 0)",
            'issi',
            [$uye_id, $giris, $cikis, rand(100000, 999999)]
        );
        fn_basariylaDon($uye['AD'] . ' ' . $uye['SOY_AD'] . ' için giriş kaydı eklendi.');
    }
}

$kayitlar = fn_sorgu($conn, "
    SELECT g.*, u.AD, u.SOY_AD
    FROM giris_kayitlari g
    LEFT JOIN uyeler u ON g.UYE_ID = u.UYE_ID
    ORDER BY g.GIRIS_ID DESC
");
$uyeler = fn_sorgu($conn, "SELECT UYE_ID, AD, SOY_AD FROM uyeler ORDER BY AD");
$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">➕ Giriş Kaydı Ekle</div>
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
                <label for="giris_saat">Giriş Saati</label>
                <input type="datetime-local" id="giris_saat" name="giris_saat" class="form-control" required
                    value="<?php echo e($eski['giris_saat'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="cikis_saat">Çıkış Saati (henüz çıkmadıysa boş bırakın)</label>
            <input type="datetime-local" id="cikis_saat" name="cikis_saat" class="form-control"
                value="<?php echo e($eski['cikis_saat'] ?? ''); ?>">
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Kaydet</button>
    </form>
</div>

<div class="card">
    <div class="card-title">🚪 Giriş Kayıtları</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Üye</th>
                    <th>Giriş</th>
                    <th>Çıkış</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($kayitlar) === 0)
                    fn_bosSatir(4, 'Henüz giriş kaydı eklenmedi.'); ?>
                <?php while ($k = mysqli_fetch_assoc($kayitlar)): ?>
                    <tr>
                        <td><?php echo (int) $k['GIRIS_ID']; ?></td>
                        <td><?php echo e($k['AD'] . ' ' . $k['SOY_AD']); ?></td>
                        <td><?php echo fn_formatTarih($k['GIRIS_SAAT'], 'd.m.Y H:i'); ?></td>
                        <td><?php echo $k['CIKIS_SAAT'] ? fn_formatTarih($k['CIKIS_SAAT'], 'd.m.Y H:i') : '<span class="badge badge-warning">İçeride</span>'; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>