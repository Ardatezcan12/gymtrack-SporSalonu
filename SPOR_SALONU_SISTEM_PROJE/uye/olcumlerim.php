<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('uye');

$sayfa_basligi = 'Vücut Ölçümlerim';
$kullanici = oturumAl();
$uye_id = (int) $kullanici['ref_id'];

$olcumler = fn_sorgu($conn, "
    SELECT * FROM vucut_olcumleri 
    WHERE UYE_ID = ? 
    ORDER BY OLCUM_TARIH DESC
", 'i', [$uye_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-title">📊 Vücut Ölçümlerim</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Tarih</th>
                    <th>Boy (cm)</th>
                    <th>Kilo (kg)</th>
                    <th>Yağ (%)</th>
                    <th>Kas (%)</th>
                    <th>Bel (cm)</th>
                    <th>Göğüs (cm)</th>
                    <th>Kol (cm)</th>
                    <th>Bacak (cm)</th>
                    <th>Omuz (cm)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($olcumler) === 0)
                    fn_bosSatir(10, 'Henüz ölçüm kaydınız eklenmedi.'); ?>
                <?php while ($o = mysqli_fetch_assoc($olcumler)): ?>
                    <tr>
                        <td><?php echo fn_formatTarih($o['OLCUM_TARIH']); ?></td>
                        <td><?php echo $o['BOY_CM']; ?></td>
                        <td><?php echo $o['KILO_KG']; ?></td>
                        <td><?php echo $o['YAG_ORANI']; ?></td>
                        <td><?php echo $o['KAS_ORANI']; ?></td>
                        <td><?php echo $o['BEL_CM']; ?></td>
                        <td><?php echo $o['GOGUS_CM']; ?></td>
                        <td><?php echo $o['KOL_CM']; ?></td>
                        <td><?php echo $o['BACAK_CM']; ?></td>
                        <td><?php echo $o['OMUZ_CM']; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>