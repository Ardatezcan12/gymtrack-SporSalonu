<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

// Yetki kontrolü her şeyden önce: silme işlemi de bu kontrolden sonra çalışır
rolKontrol('antrenor');

$sayfa_basligi = 'Ders Katılımcıları';
$kullanici = oturumAl();
$antrenor_id = (int) $kullanici['ref_id'];
$ders_id = (int) ($_GET['ders_id'] ?? 0);
$hatalar = [];
$basari = fn_flashAl();

// Ders bu antrenöre mi ait? Başka antrenörün dersi görüntülenemez ve değiştirilemez.
$ders = fn_tekKayit($conn, "SELECT * FROM grup_dersleri WHERE GRUP_DERS_ID = ? AND ANTRENOR_ID = ?", 'ii', [$ders_id, $antrenor_id]);

// SİL (katılımcıyı dersten çıkar)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $katilim_id = (int) ($_POST['katilim_id'] ?? 0);

    if (!$ders) {
        $hatalar[] = 'Ders bulunamadı veya size ait değil; hiçbir kayıt değiştirilmedi.';
    } else {
        $silinen = fn_sorgu($conn, "DELETE FROM grup_ders_katilim WHERE DERS_KATILIM_ID = ? AND GRUP_DERS_ID = ?", 'ii', [$katilim_id, $ders_id]);
        if ($silinen === 0) {
            $hatalar[] = 'Silinmek istenen katılım kaydı bulunamadı; hiçbir kayıt değiştirilmedi.';
        } else {
            fn_basariylaDon('Katılımcı dersten çıkarıldı.', '?ders_id=' . $ders_id);
        }
    }
}

$katilimcilar = fn_sorgu($conn, "
    SELECT u.AD, u.SOY_AD, u.TC_NO, k.KATILIM_TARIHI, k.DERS_KATILIM_ID
    FROM grup_ders_katilim k
    JOIN uyeler u ON k.UYE_ID = u.UYE_ID
    WHERE k.GRUP_DERS_ID = ?
    ORDER BY k.KATILIM_TARIHI DESC
", 'i', [$ders ? $ders_id : 0]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<?php if (!$ders): ?>
    <?php if (empty($hatalar))
        fn_mesajGoster('', ['Ders bulunamadı veya size ait değil. Lütfen "Derslerim" listesinden seçin.']); ?>
    <a href="derslerim.php" class="btn btn-secondary">← Derslerime Dön</a>
<?php else: ?>

    <div class="card">
        <div class="card-title">📅 Ders Bilgisi</div>
        <div class="form-row">
            <div class="form-group">
                <label>Ders Adı</label>
                <p style="color:white; font-size:15px;"><?php echo e($ders['DERS_ADI']); ?></p>
            </div>
            <div class="form-group">
                <label>Doluluk</label>
                <p style="color:white; font-size:15px;"><?php echo mysqli_num_rows($katilimcilar); ?> /
                    <?php echo (int) $ders['KONTENJAN']; ?></p>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">👥 Katılımcı Listesi</div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Ad</th>
                        <th>Soyad</th>
                        <th>TC No</th>
                        <th>Katılım Tarihi</th>
                        <th>İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($katilimcilar) === 0)
                        fn_bosSatir(5, 'Bu derse henüz katılımcı eklenmedi.'); ?>
                    <?php while ($k = mysqli_fetch_assoc($katilimcilar)): ?>
                        <tr>
                            <td><?php echo e($k['AD']); ?></td>
                            <td><?php echo e($k['SOY_AD']); ?></td>
                            <td><?php echo e($k['TC_NO']); ?></td>
                            <td><?php echo fn_formatTarih($k['KATILIM_TARIHI']); ?></td>
                            <td>
                                <form method="POST" action="?ders_id=<?php echo $ders_id; ?>" class="satir-form"
                                    onsubmit="return confirm('Katılımcıyı silmek istediğinizden emin misiniz?')">
                                    <input type="hidden" name="katilim_id" value="<?php echo (int) $k['DERS_KATILIM_ID']; ?>">
                                    <button type="submit" name="sil" class="btn btn-danger btn-sm">Sil</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <br>
        <a href="katilim.php?ders_id=<?php echo $ders_id; ?>" class="btn btn-primary">➕ Katılımcı Ekle</a>
        <a href="derslerim.php" class="btn btn-secondary">← Derslerime Dön</a>
    </div>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>