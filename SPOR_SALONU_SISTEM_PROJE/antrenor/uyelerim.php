<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

rolKontrol('antrenor');

$sayfa_basligi = 'Öğrencilerim';
$kullanici = oturumAl();
$antrenor_id = (int) $kullanici['ref_id'];

// Öğrencim: grup dersime katılan, benden PT alan veya programını yazdığım üye
// (menüdeki sayaç ve dashboard da aynı tanımı kullanır)
$uyeler = fn_sorgu($conn, "
    SELECT u.* FROM uyeler u
    WHERE u.UYE_ID IN (
        SELECT k.UYE_ID FROM grup_ders_katilim k JOIN grup_dersleri g ON g.GRUP_DERS_ID = k.GRUP_DERS_ID WHERE g.ANTRENOR_ID = ?
        UNION SELECT UYE_ID FROM pt_dersleri WHERE ANTRENOR_ID = ?
        UNION SELECT UYE_ID FROM programlar  WHERE ANTRENOR_ID = ?
    )
    ORDER BY u.AD
", 'iii', [$antrenor_id, $antrenor_id, $antrenor_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-title">👥 Öğrencilerim</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ad</th>
                    <th>Soyad</th>
                    <th>TC No</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($uyeler) === 0)
                    fn_bosSatir(4, 'Henüz öğrenciniz yok (grup dersi, PT veya program kaydı olan üye).'); ?>
                <?php while ($u = mysqli_fetch_assoc($uyeler)): ?>
                    <tr>
                        <td><?php echo $u['UYE_ID']; ?></td>
                        <td><?php echo htmlspecialchars($u['AD']); ?></td>
                        <td><?php echo htmlspecialchars($u['SOY_AD']); ?></td>
                        <td><?php echo e(fn_tcMaske($u['TC_NO'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>