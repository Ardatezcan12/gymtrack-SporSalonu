<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('antrenor');

$sayfa_basligi = 'Derslerim';
$kullanici = oturumAl();
$antrenor_id = (int) $kullanici['ref_id'];

$dersler = fn_sorgu($conn, "SELECT * FROM grup_dersleri WHERE ANTRENOR_ID = ? ORDER BY DERS_TARIH DESC", 'i', [$antrenor_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-title">📅 Derslerim</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ders Adı</th>
                    <th>Tarih</th>
                    <th>Kontenjan</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($dersler) === 0)
                    fn_bosSatir(5, 'Size atanmış ders henüz yok.'); ?>
                <?php while ($d = mysqli_fetch_assoc($dersler)): ?>
                    <tr>
                        <td><?php echo $d['GRUP_DERS_ID']; ?></td>
                        <td><?php echo htmlspecialchars($d['DERS_ADI']); ?></td>
                        <td><?php echo fn_formatTarih($d['DERS_TARIH'], 'd.m.Y H:i'); ?></td>
                        <td><?php echo $d['KONTENJAN']; ?></td>
                        <td>
                            <a href="katilim.php?ders_id=<?php echo $d['GRUP_DERS_ID']; ?>"
                                class="btn btn-primary btn-sm">Katılım</a>
                            <a href="katilimcilar.php?ders_id=<?php echo $d['GRUP_DERS_ID']; ?>"
                                class="btn btn-info btn-sm">Katılımcılar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>