<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('uye');

$sayfa_basligi = 'Programım';
$kullanici = oturumAl();
$uye_id = (int) $kullanici['ref_id'];

$programlar = fn_sorgu($conn, "
    SELECT p.*, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD
    FROM programlar p
    LEFT JOIN antrenorler a ON p.ANTRENOR_ID = a.ANTRENOR_ID
    WHERE p.UYE_ID = ?
    ORDER BY p.PROGRAM_ID DESC
", 'i', [$uye_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-title">📋 Antrenman Programım</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Program Adı</th>
                    <th>Antrenör</th>
                    <th>Program Türü</th>
                    <th>Başlama</th>
                    <th>Bitiş</th>
                    <th>Hedef Kilo</th>
                    <th>Hedef Yağ %</th>
                    <th>Hedef Kas</th>
                    <th>Kalori</th>
                    <th>Besin Takviyesi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($programlar) === 0)
                    fn_bosSatir(10, 'Henüz size yazılmış bir program yok.'); ?>
                <?php while ($p = mysqli_fetch_assoc($programlar)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['PROGRAM_ADI']); ?></td>
                        <td><?php echo htmlspecialchars($p['ANTRENOR_ADI'] . ' ' . $p['ANTRENOR_SOY_AD']); ?></td>
                        <td><?php echo htmlspecialchars($p['PROGRAM_TURU']); ?></td>
                        <td><?php echo fn_formatTarih($p['BASLAMA_TARIHI'], 'd.m.Y'); ?></td>
                        <td><?php echo fn_formatTarih($p['BITIS_TARIHI'], 'd.m.Y'); ?></td>
                        <td><?php echo $p['HEDEF_KILO']; ?> kg</td>
                        <td><?php echo $p['HEDEF_YAG_ORANI']; ?> %</td>
                        <td><?php echo htmlspecialchars($p['HEDEF_KAS_GRUBU']); ?></td>
                        <td><?php echo $p['GUNLUK_KALORI_IHTIYACI']; ?> kcal</td>
                        <td><?php echo htmlspecialchars($p['BESIN_TAKVIYESI']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>