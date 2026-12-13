<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('uye');

$sayfa_basligi = 'Profilim';
$kullanici = oturumAl();
$uye_id = (int) $kullanici['ref_id'];
$hatalar = [];
$basari = fn_flashAl();

$uye = fn_tekKayit($conn, "SELECT * FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad = temizle($_POST['ad'] ?? '');
    $soyad = temizle($_POST['soyad'] ?? '');

    if (!$uye)
        $hatalar[] = 'Üye kaydınız bulunamadı; hiçbir kayıt değiştirilmedi.';
    if ($ad === '')
        $hatalar[] = 'Ad boş bırakılamaz.';
    elseif (fn_uzunluk($ad) > 50)
        $hatalar[] = 'Ad en fazla 50 karakter olabilir.';
    if ($soyad === '')
        $hatalar[] = 'Soyad boş bırakılamaz.';
    elseif (fn_uzunluk($soyad) > 50)
        $hatalar[] = 'Soyad en fazla 50 karakter olabilir.';

    if (empty($hatalar)) {
        // Üye yalnızca kendi kaydını güncelleyebilir (kimlik oturumdan gelir, formdan değil)
        fn_sorgu($conn, "UPDATE uyeler SET AD = ?, SOY_AD = ? WHERE UYE_ID = ?", 'ssi', [$ad, $soyad, $uye_id]);
        fn_basariylaDon('Profil bilgileriniz güncellendi.');
    }
}

$form = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ['AD' => $_POST['ad'] ?? '', 'SOY_AD' => $_POST['soyad'] ?? '']
    : ($uye ?? []);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">👤 Profil Bilgilerim</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="ad">Ad</label>
                <input type="text" id="ad" name="ad" class="form-control" maxlength="50"
                    value="<?php echo e($form['AD'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="soyad">Soyad</label>
                <input type="text" id="soyad" name="soyad" class="form-control" maxlength="50"
                    value="<?php echo e($form['SOY_AD'] ?? ''); ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label for="tc">TC Kimlik No (değiştirilemez)</label>
            <input type="text" id="tc" class="form-control" value="<?php echo e($uye['TC_NO'] ?? ''); ?>" readonly>
        </div>
        <button type="submit" class="btn btn-primary">Güncelle</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>