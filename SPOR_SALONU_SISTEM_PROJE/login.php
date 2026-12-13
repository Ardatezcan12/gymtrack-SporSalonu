<?php
session_start();
require_once __DIR__ . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'db.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'functions.php';

$hata        = '';
$basarili    = false;
$hedef       = '';
$girilen_ad  = '';

// Zaten giriş yapmış biri bu sayfaya gelirse animasyonsuz paneline gider.
// (Başarılı girişten hemen sonraki gösterim bu kontrolden önce değil, aşağıda olur.)
if (isset($_SESSION['kullanici']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    fn_rolYonlendir($_SESSION['kullanici']['rol']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $girilen_ad    = $_POST['kullanici_adi'] ?? '';
    $kullanici_adi = temizle($girilen_ad);
    $sifre         = $_POST['sifre'] ?? '';

    if (empty($kullanici_adi) || empty($sifre)) {
        $hata = 'Kullanıcı adı ve şifre boş bırakılamaz!';
    } else {
        $sql  = "SELECT * FROM kullanicilar WHERE KULLANICI_ADI = ? AND AKTIF = 1";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 's', $kullanici_adi);
        mysqli_stmt_execute($stmt);
        $result    = mysqli_stmt_get_result($stmt);
        $kullanici = mysqli_fetch_assoc($result);

        if ($kullanici && fn_sifreDogrula($sifre, $kullanici['SIFRE'])) {
            // Oturum sabitleme saldırısına karşı yeni oturum kimliği
            session_regenerate_id(true);
            $_SESSION['kullanici'] = [
                'id'            => $kullanici['KULLANICI_ID'] ?? 0,
                'kullanici_adi' => $kullanici['KULLANICI_ADI'] ?? '',
                'rol'           => $kullanici['ROL'] ?? '',
                'ref_id'        => $kullanici['REF_ID'] ?? 0,
            ];
            // Hemen yönlendirmek yerine kapı açılma animasyonunu göster
            $basarili = true;
            $hedef    = fn_rolPanelUrl($kullanici['ROL']);
        } else {
            $hata = 'Kullanıcı adı veya şifre hatalı!';
        }
    }
}

$durum = $basarili ? 'basarili' : ($hata ? 'hatali' : 'bekliyor');

// Önceki aşamaya dönüş: kayıttan gelindiyse kayıta, paketlerden gelindiyse paketlere, yoksa anasayfaya
$geri = fn_geriHedefi($_GET['kaynak'] ?? '', 'giris');
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giriş | GymTrack</title>
    <?php if ($basarili): ?>
    <!-- JavaScript kapalıysa yine de panele geçilsin -->
    <meta http-equiv="refresh" content="3;url=<?php echo htmlspecialchars($hedef); ?>">
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chakra+Petch:ital,wght@0,600;0,700;1,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/kinetix.css">
    <script src="assets/js/arka-plan.js"></script>
</head>
<body>

<header class="ust-bar">
    <div class="logo-rozet sporcu-yazi">GT</div>
    <div>
        <div class="logo-ad sporcu-yazi">GYM<span>TRACK</span></div>
        <div class="logo-alt">Spor Salonu Yönetim Sistemi</div>
    </div>
</header>

<main class="sayfa">
    <section class="kart cam<?php echo $durum === 'hatali' ? ' sarsil' : ''; ?>" aria-live="polite">
        <?php if ($basarili): ?>
            <div class="hosgeldin">
                <div class="tik" aria-hidden="true">✓</div>
                <p>Hoş geldin, <strong><?php echo htmlspecialchars($_SESSION['kullanici']['kullanici_adi']); ?></strong></p>
                <small>Paneline yönlendiriliyorsun…</small>
            </div>
            <p class="alt-link"><a href="<?php echo htmlspecialchars($hedef); ?>">Beklemeden geç</a></p>
        <?php else: ?>
            <div class="kart-ust">
                <span class="rozet"><i></i> ÜYE GİRİŞİ</span>
                <a href="<?php echo htmlspecialchars($geri['url']); ?>" class="btn-geri">&larr; <?php echo htmlspecialchars($geri['metin']); ?></a>
            </div>
            <h1 class="sporcu-yazi">Antrenmana <br><span>Hazır mısın?</span></h1>
            <p class="aciklama">Derslerin, programın ve ölçümlerin seni bekliyor.</p>

            <?php if ($hata): ?>
                <div class="mesaj hata" role="alert"><?php echo htmlspecialchars($hata); ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="alan">
                    <label for="kullanici_adi">Kullanıcı Adı</label>
                    <input type="text" id="kullanici_adi" name="kullanici_adi" autocomplete="username"
                           value="<?php echo htmlspecialchars($girilen_ad); ?>" required
                           <?php echo $girilen_ad === '' ? 'autofocus' : ''; ?>>
                </div>
                <div class="alan">
                    <label for="sifre">Şifre</label>
                    <input type="password" id="sifre" name="sifre" autocomplete="current-password" required
                           <?php echo $girilen_ad !== '' ? 'autofocus' : ''; ?>>
                </div>
                <button type="submit" class="btn-vurgu sporcu-yazi">Giriş Yap</button>
            </form>

            <p class="alt-link">Üye değil misin? <a href="kayit.php?kaynak=giris">Kayıt Ol</a></p>
        <?php endif; ?>
    </section>
</main>

<?php if ($basarili): ?>
<script>
    // Kısa bir "Hoş geldin" gösterip panele geç
    setTimeout(function () {
        location.href = <?php echo json_encode($hedef); ?>;
    }, 1400);
</script>
<?php endif; ?>
</body>
</html>
