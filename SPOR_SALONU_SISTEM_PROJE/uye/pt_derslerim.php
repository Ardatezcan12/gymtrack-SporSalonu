<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('uye');

$sayfa_basligi = 'PT Derslerim';
$kullanici = oturumAl();
$uye_id = (int) $kullanici['ref_id'];

$pt_dersler = fn_sorgu($conn, "
    SELECT p.*, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD
    FROM pt_dersleri p
    LEFT JOIN antrenorler a ON p.ANTRENOR_ID = a.ANTRENOR_ID
    WHERE p.UYE_ID = ?
    ORDER BY p.DERS_TARIH DESC
", 'i', [$uye_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-title">🏃 PT Derslerim</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Ders Türü</th>
                    <th>Antrenör</th>
                    <th>Tarih</th>
                    <th>Ücret</th>
                    <th>Hedef Kalori</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($pt_dersler) === 0)
                    fn_bosSatir(5, 'Henüz PT dersiniz eklenmedi.'); ?>
                <?php while ($p = mysqli_fetch_assoc($pt_dersler)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['DERS_TURU'] ?? 'PT Dersi'); ?></td>
                        <td><?php echo htmlspecialchars($p['ANTRENOR_ADI'] . ' ' . $p['ANTRENOR_SOY_AD']); ?></td>
                        <td><?php echo fn_formatTarih($p['DERS_TARIH'], 'd.m.Y H:i'); ?></td>
                        <td><?php echo number_format($p['DERS_UCRETI'], 2); ?> ₺</td>
                        <td><?php echo $p['YAKILAN_KALORI']; ?> kcal</td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>