<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('antrenor');

$sayfa_basligi = 'Profilim';
$kullanici = oturumAl();
$antrenor_id = (int) ($kullanici['ref_id'] ?? 0);
$hatalar = [];
$basari = fn_flashAl();

$antrenor = fn_tekKayit($conn, "SELECT * FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$antrenor_id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad = temizle($_POST['ad'] ?? '');
    $soyad = temizle($_POST['soyad'] ?? '');
    $uzmanlik = temizle($_POST['uzmanlik'] ?? '');

    if (!$antrenor)
        $hatalar[] = 'Profil kaydınız bulunamadı; hiçbir kayıt değiştirilmedi.';
    if ($ad === '')
        $hatalar[] = 'Ad boş bırakılamaz.';
    elseif (fn_uzunluk($ad) > 50)
        $hatalar[] = 'Ad en fazla 50 karakter olabilir.';
    if ($soyad === '')
        $hatalar[] = 'Soyad boş bırakılamaz.';
    elseif (fn_uzunluk($soyad) > 50)
        $hatalar[] = 'Soyad en fazla 50 karakter olabilir.';
    if ($uzmanlik === '')
        $hatalar[] = 'Uzmanlık alanı boş bırakılamaz.';
    elseif (fn_uzunluk($uzmanlik) > 100)
        $hatalar[] = 'Uzmanlık alanı en fazla 100 karakter olabilir.';

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "UPDATE antrenorler SET ANTRENOR_ADI = ?, ANTRENOR_SOY_AD = ?, UZMANLIK_ALANI = ? WHERE ANTRENOR_ID = ?",
            'sssi',
            [$ad, $soyad, $uzmanlik, $antrenor_id]
        );
        fn_basariylaDon('Profil bilgileriniz güncellendi.');
    }
}

// Hata varsa formda kullanıcının girdiği değerler kalsın
$form = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? ['ANTRENOR_ADI' => $_POST['ad'] ?? '', 'ANTRENOR_SOY_AD' => $_POST['soyad'] ?? '', 'UZMANLIK_ALANI' => $_POST['uzmanlik'] ?? '']
    : ($antrenor ?? []);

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
                    value="<?php echo e($form['ANTRENOR_ADI'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="soyad">Soyad</label>
                <input type="text" id="soyad" name="soyad" class="form-control" maxlength="50"
                    value="<?php echo e($form['ANTRENOR_SOY_AD'] ?? ''); ?>" required>
            </div>
        </div>
        <div class="form-group">
            <label for="uzmanlik">Uzmanlık Alanı</label>
            <input type="text" id="uzmanlik" name="uzmanlik" class="form-control" maxlength="100"
                value="<?php echo e($form['UZMANLIK_ALANI'] ?? ''); ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Güncelle</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>