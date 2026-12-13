<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Ders Katılımcıları';
$ders_id = (int)($_GET['ders_id'] ?? 0);

$ders = fn_tekKayit($conn, "
    SELECT g.*, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD
    FROM grup_dersleri g
    LEFT JOIN antrenorler a ON g.ANTRENOR_ID = a.ANTRENOR_ID
    WHERE g.GRUP_DERS_ID = ?
", 'i', [$ders_id]);

$katilimcilar = fn_sorgu($conn, "
    SELECT u.AD, u.SOY_AD, u.TC_NO, k.KATILIM_TARIHI
    FROM grup_ders_katilim k
    JOIN uyeler u ON k.UYE_ID = u.UYE_ID
    WHERE k.GRUP_DERS_ID = ?
    ORDER BY k.KATILIM_TARIHI DESC
", 'i', [$ders_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php if (!$ders): ?>
    <?php fn_mesajGoster('', ['Ders bulunamadı. Ders silinmiş olabilir; lütfen ders listesinden tekrar seçin.']); ?>
    <a href="dersler.php" class="btn btn-secondary">← Derslere Dön</a>
<?php else: ?>

<div class="card">
    <div class="card-title">📅 Ders Bilgisi</div>
    <table>
        <tr>
            <td><strong>Ders Adı:</strong></td>
            <td><?php echo e($ders['DERS_ADI']); ?></td>
        </tr>
        <tr>
            <td><strong>Antrenör:</strong></td>
            <td><?php echo $ders['ANTRENOR_ADI'] ? e($ders['ANTRENOR_ADI'] . ' ' . $ders['ANTRENOR_SOY_AD']) : '-'; ?></td>
        </tr>
        <tr>
            <td><strong>Doluluk:</strong></td>
            <td><?php echo mysqli_num_rows($katilimcilar); ?> / <?php echo (int)$ders['KONTENJAN']; ?></td>
        </tr>
    </table>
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
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($katilimcilar) === 0) fn_bosSatir(4, 'Bu derse henüz katılımcı eklenmedi.'); ?>
                <?php while ($k = mysqli_fetch_assoc($katilimcilar)): ?>
                <tr>
                    <td><?php echo e($k['AD']); ?></td>
                    <td><?php echo e($k['SOY_AD']); ?></td>
                    <td><?php echo e($k['TC_NO']); ?></td>
                    <td><?php echo fn_formatTarih($k['KATILIM_TARIHI']); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <br>
    <a href="dersler.php" class="btn btn-secondary">← Derslere Dön</a>
</div>

<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
