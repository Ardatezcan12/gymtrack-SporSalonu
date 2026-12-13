<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('uye');

$sayfa_basligi = 'Derslerim';
$kullanici = oturumAl();
$uye_id = (int) $kullanici['ref_id'];

$dersler = fn_sorgu($conn, "
    SELECT g.DERS_ADI, g.DERS_TARIH, g.KONTENJAN, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD, k.KATILIM_TARIHI
    FROM grup_ders_katilim k
    JOIN grup_dersleri g ON k.GRUP_DERS_ID = g.GRUP_DERS_ID
    LEFT JOIN antrenorler a ON g.ANTRENOR_ID = a.ANTRENOR_ID
    WHERE k.UYE_ID = ?
    ORDER BY k.KATILIM_TARIHI DESC
", 'i', [$uye_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-title">📅 Kayıtlı Olduğum Dersler</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Ders Adı</th>
                    <th>Antrenör</th>
                    <th>Ders Tarihi</th>
                    <th>Katılım Tarihi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($dersler) === 0)
                    fn_bosSatir(4, 'Henüz bir derse kayıtlı değilsiniz.'); ?>
                <?php while ($d = mysqli_fetch_assoc($dersler)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($d['DERS_ADI']); ?></td>
                        <td><?php echo htmlspecialchars($d['ANTRENOR_ADI'] . ' ' . $d['ANTRENOR_SOY_AD']); ?></td>
                        <td><?php echo fn_formatTarih($d['DERS_TARIH'], 'd.m.Y H:i'); ?></td>
                        <td><?php echo fn_formatTarih($d['KATILIM_TARIHI']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>