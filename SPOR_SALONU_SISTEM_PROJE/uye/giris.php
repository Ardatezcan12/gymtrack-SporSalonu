<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

rolKontrol('uye');

$sayfa_basligi = 'Salon Giriş/Çıkış';
$kullanici = oturumAl();
$uye_id = (int) $kullanici['ref_id'];
$hatalar = [];
$basari = fn_flashAl();

// Üyenin henüz çıkış yapılmamış (açık) giriş kaydı
function acikGirisKaydi($conn, $uye_id)
{
    return fn_tekKayit($conn, "SELECT * FROM giris_kayitlari WHERE UYE_ID = ? AND CIKIS_SAAT IS NULL ORDER BY GIRIS_ID DESC LIMIT 1", 'i', [$uye_id]);
}

// Giriş yap
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['giris'])) {
    $uyelik = fn_uyelikDurumu($conn, $uye_id);
    if (!$uyelik || $uyelik['kalan'] <= 0) {
        // Salona yalnızca ödemesi yapılmış, süresi dolmamış üye girebilir
        $hatalar[] = $uyelik
            ? 'Üyeliğinin süresi ' . date('d.m.Y', $uyelik['bitis']) . ' tarihinde doldu; giriş için "Ödemelerim" sayfasından üyeliğini yenile.'
            : 'Aktif üyeliğin yok; giriş için önce "Ödemelerim" sayfasından plan ödemeni yap.';
    } elseif (acikGirisKaydi($conn, $uye_id)) {
        $hatalar[] = 'Zaten salondasınız; yeni giriş için önce çıkış yapın.';
    } else {
        fn_sorgu(
            $conn,
            "INSERT INTO giris_kayitlari (UYE_ID, SALON_ID, GIRIS_SAAT, GIRIS_KOD, FOTO, GUNLUK_GIRIS_SAYISI, GUNLUK_CIKIS_SAYISI, MISAFIR_GIRIS_SAYISI, MISAFIR_CIKIS_SAYISI) VALUES (?, 1, NOW(), ?, '', 1, 0, 0, 0)",
            'ii',
            [$uye_id, rand(100000, 999999)]
        );
        fn_basariylaDon('Salona giriş yapıldı! Hoş geldiniz 💪');
    }
}

// Çıkış yap
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cikis'])) {
    $acik = acikGirisKaydi($conn, $uye_id);
    if (!$acik) {
        $hatalar[] = 'Açık bir giriş kaydınız bulunamadı; çıkış yapılmadı.';
    } else {
        fn_sorgu($conn, "UPDATE giris_kayitlari SET CIKIS_SAAT = NOW() WHERE GIRIS_ID = ? AND UYE_ID = ?", 'ii', [$acik['GIRIS_ID'], $uye_id]);
        fn_basariylaDon('Salondan çıkış yapıldı! Güle güle 👋');
    }
}

// Mevcut durum ve geçmiş
$durum = acikGirisKaydi($conn, $uye_id);
$uyelik_aktif = ($u = fn_uyelikDurumu($conn, $uye_id)) && $u['kalan'] > 0;
$kayitlar = fn_sorgu($conn, "SELECT * FROM giris_kayitlari WHERE UYE_ID = ? ORDER BY GIRIS_ID DESC LIMIT 10", 'i', [$uye_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">🏋️ Salon Durumu</div>
    <?php if ($durum): ?>
        <p style="color:var(--basari); font-size:16px; margin-bottom:20px;">✅ Şu an salondasınız! Giriş:
            <?php echo fn_formatTarih($durum['GIRIS_SAAT'], 'd.m.Y H:i'); ?></p>
        <form method="POST">
            <button type="submit" name="cikis" class="btn btn-danger">🚪 Salondan Çıkış Yap</button>
        </form>
    <?php else: ?>
        <p style="color:var(--yazi-2); font-size:16px; margin-bottom:20px;">❌ Şu an salonda değilsiniz.</p>
        <?php if ($uyelik_aktif): ?>
            <form method="POST">
                <button type="submit" name="giris" class="btn btn-primary">💪 Salona Giriş Yap</button>
            </form>
        <?php else: ?>
            <div class="alert alert-warning">Salona giriş için aktif üyelik gerekir. <a href="odemelerim.php"
                    style="color:inherit;font-weight:700">Ödemelerim</a> sayfasından plan ödemeni yaptıktan sonra giriş
                yapabilirsin.</div>
            <button type="button" class="btn btn-primary" disabled title="Önce üyelik ödemesi yapmalısın">💪 Salona Giriş
                Yap</button>
            <a href="odemelerim.php" class="btn btn-secondary">💳 Ödeme Yap</a>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-title">📋 Giriş Geçmişim</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Giriş</th>
                    <th>Çıkış</th>
                    <th>Durum</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($kayitlar) === 0)
                    fn_bosSatir(3, 'Henüz salon giriş kaydınız yok.'); ?>
                <?php while ($k = mysqli_fetch_assoc($kayitlar)): ?>
                    <tr>
                        <td><?php echo fn_formatTarih($k['GIRIS_SAAT'], 'd.m.Y H:i'); ?></td>
                        <td><?php echo $k['CIKIS_SAAT'] ? fn_formatTarih($k['CIKIS_SAAT'], 'd.m.Y H:i') : '-'; ?></td>
                        <td>
                            <?php if ($k['CIKIS_SAAT']): ?>
                                <span class="badge badge-success">Tamamlandı</span>
                            <?php else: ?>
                                <span class="badge badge-warning">İçeride</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>