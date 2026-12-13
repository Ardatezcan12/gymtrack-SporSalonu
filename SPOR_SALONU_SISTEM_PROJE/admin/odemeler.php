<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Ödeme Kayıtları';

$odemeler = mysqli_query($conn, "
    SELECT o.*, u.AD, u.SOY_AD, ot.ODEME_TURU_ADI 
    FROM odeme_kayitlari o
    LEFT JOIN uyeler u ON o.UYE_ID = u.UYE_ID
    LEFT JOIN odeme_turleri ot ON o.ODEME_TURU_ID = ot.ODEME_TURU_ID
    ORDER BY o.ODEME_ID DESC
");

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="card">
    <div class="card-title">💳 Ödeme Kayıtları</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Üye</th>
                    <th>Ödeme Türü</th>
                    <th>Tutar</th>
                    <th>Ödeme Tarihi</th>
                    <th>Ödeme Şekli</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($odemeler) === 0)
                    fn_bosSatir(6, 'Henüz ödeme kaydı eklenmedi.'); ?>
                <?php while ($o = mysqli_fetch_assoc($odemeler)): ?>
                    <tr>
                        <td><?php echo $o['ODEME_ID']; ?></td>
                        <td><?php echo htmlspecialchars($o['AD'] . ' ' . $o['SOY_AD']); ?></td>
                        <td><?php echo htmlspecialchars($o['ODEME_TURU_ADI']); ?></td>
                        <td><?php echo number_format($o['TOPLAM_UCRET'], 2); ?> ₺</td>
                        <td><?php echo fn_formatTarih($o['ODEME_TARIHI']); ?></td>
                        <td><?php echo htmlspecialchars($o['ODEME_SEKLI']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>