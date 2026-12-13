<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Raporlar';

$toplam_uye = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as sayi FROM uyeler"))['sayi'];
$toplam_antrenor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as sayi FROM antrenorler"))['sayi'];
$toplam_ders = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as sayi FROM grup_dersleri"))['sayi'];
$toplam_gelir = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(TOPLAM_UCRET) as toplam FROM odeme_kayitlari"))['toplam'] ?? 0;

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-icon">👥</div>
        <div class="stat-info">
            <h3><?php echo $toplam_uye; ?></h3>
            <p>Toplam Üye</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">🏋️</div>
        <div class="stat-info">
            <h3><?php echo $toplam_antrenor; ?></h3>
            <p>Toplam Antrenör</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">📅</div>
        <div class="stat-info">
            <h3><?php echo $toplam_ders; ?></h3>
            <p>Toplam Ders</p>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">💰</div>
        <div class="stat-info">
            <h3><?php echo number_format($toplam_gelir, 2); ?> ₺</h3>
            <p>Toplam Gelir</p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-title">📊 En Çok Katılım Alan Dersler</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Ders Adı</th>
                    <th>Katılım Sayısı</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $dersler = mysqli_query($conn, "
                    SELECT g.DERS_ADI, COUNT(k.DERS_KATILIM_ID) as katilim
                    FROM grup_dersleri g
                    INNER JOIN grup_ders_katilim k ON g.GRUP_DERS_ID = k.GRUP_DERS_ID
                    GROUP BY g.GRUP_DERS_ID
                    ORDER BY katilim DESC
                    LIMIT 10
                ");
                if (mysqli_num_rows($dersler) === 0)
                    fn_bosSatir(2, 'Henüz katılım kaydı olan ders yok.');
                while ($d = mysqli_fetch_assoc($dersler)):
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($d['DERS_ADI']); ?></td>
                        <td><?php echo $d['katilim']; ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>