<?php
session_start();
require_once 'config/db.php';
require_once 'includes/functions.php';

// Zaten giriş yapmışsa yönlendir
if (isset($_SESSION['kullanici'])) {
    fn_rolYonlendir($_SESSION['kullanici']['rol']);
}

$hatalar = [];
$basari = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ad = temizle($_POST['ad'] ?? '');
    $soyad = temizle($_POST['soyad'] ?? '');
    $tc = temizle($_POST['tc'] ?? '');
    $email = temizle($_POST['email'] ?? '');
    $kullanici_adi = temizle($_POST['kullanici_adi'] ?? '');
    $sifre = $_POST['sifre'] ?? '';
    $sifre2 = $_POST['sifre2'] ?? '';
    $plan_id = (int) ($_POST['plan_id'] ?? 0);

    // PHP tarafı doğrulama: her hata hangi alanın düzeltileceğini söyler
    if ($ad === '')
        $hatalar[] = 'Ad boş bırakılamaz.';
    elseif (fn_uzunluk($ad) > 50)
        $hatalar[] = 'Ad en fazla 50 karakter olabilir.';
    if ($soyad === '')
        $hatalar[] = 'Soyad boş bırakılamaz.';
    elseif (fn_uzunluk($soyad) > 50)
        $hatalar[] = 'Soyad en fazla 50 karakter olabilir.';
    if (!preg_match('/^[0-9]{11}$/', $tc))
        $hatalar[] = 'TC Kimlik No 11 haneli ve yalnızca rakamlardan oluşmalıdır.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $hatalar[] = 'E-posta adresi geçerli biçimde olmalıdır (örnek@mail.com).';
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $kullanici_adi)) {
        $hatalar[] = 'Kullanıcı adı 3–30 karakter olmalı; yalnızca harf, rakam, nokta ve alt çizgi içerebilir.';
    }
    if ($h = fn_sifreKuraliHatasi($sifre))
        $hatalar[] = $h;
    elseif ($sifre !== $sifre2)
        $hatalar[] = 'Şifre tekrarı, şifre ile aynı olmalıdır.';
    if (!fn_plan($plan_id))
        $hatalar[] = 'Üyelik planı seçin (Aylık, 3 Aylık veya Yıllık).';

    if (empty($hatalar)) {
        $varMi = fn_tekKayit($conn, "SELECT KULLANICI_ID FROM kullanicilar WHERE KULLANICI_ADI = ?", 's', [$kullanici_adi]);
        if ($varMi) {
            $hatalar[] = 'Bu kullanıcı adı zaten kullanılıyor, başka bir kullanıcı adı seçin.';
        }
        if (fn_tekKayit($conn, "SELECT UYE_ID FROM uyeler WHERE TC_NO = ?", 's', [$tc])) {
            $hatalar[] = 'Bu TC Kimlik No ile kayıtlı bir üye zaten var.';
        }
    }

    if (empty($hatalar)) {
        // Üye kaydı ve giriş hesabı birlikte oluşur; biri başarısız olursa ikisi de geri alınır
        mysqli_begin_transaction($conn);
        try {
            fn_sorgu(
                $conn,
                "INSERT INTO uyeler (AD, SOY_AD, TC_NO, E_MAIL, SALON_ID, UYELIK_TIPI_ID, BOY, KILO) VALUES (?, ?, ?, ?, 1, ?, 0, 0)",
                'ssssi',
                [$ad, $soyad, $tc, $email, $plan_id]
            );
            $uye_id = mysqli_insert_id($conn);

            // Parola yalnızca password_hash ile saklanır
            fn_sorgu(
                $conn,
                "INSERT INTO kullanicilar (KULLANICI_ADI, SIFRE, ROL, REF_ID) VALUES (?, ?, 'uye', ?)",
                'ssi',
                [$kullanici_adi, fn_sifrele($sifre), $uye_id]
            );

            mysqli_commit($conn);
            $plan = fn_plan($plan_id);
            $basari = 'Kayıt başarılı! ' . $plan['ad'] . ' planını seçtin. Giriş yapıp "Ödemelerim" sayfasından '
                . number_format($plan['ucret'], 0, ',', '.') . ' ₺ ödemeyi yaptığında üyeliğin başlar.';
            $_POST = []; // form alanları boşalsın
        } catch (mysqli_sql_exception $hataNesnesi) {
            mysqli_rollback($conn);
            $hatalar[] = fn_tekrarKayitHatasi($hataNesnesi)
                ?? 'Kayıt sırasında bir veritabanı hatası oluştu, lütfen tekrar deneyin.';
        }
    }
}
$hata = !empty($hatalar);

// Seçili plan: hatalı gönderimde formdaki seçim, ilk açılışta adresteki ?plan= (yoksa 3 Aylık)
$secili_plan = (int) ($_POST['plan_id'] ?? ($_GET['plan'] ?? 2));

// Önceki aşamaya dönüş: paketlerden gelindiyse paketlere, girişten gelindiyse girişe, yoksa anasayfaya.
// Form aynı adrese gönderildiği için ?kaynak= hatalı gönderimden sonra da korunur.
$geri = fn_geriHedefi($_GET['kaynak'] ?? '', 'kayit');
?>
<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol | GymTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Chakra+Petch:ital,wght@0,600;0,700;1,700&family=Inter:wght@400;500;600;700&display=swap"
        rel="stylesheet">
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
        <section class="kart genis cam<?php echo $hata ? ' sarsil' : ''; ?>">
            <div class="kart-ust">
                <span class="rozet"><i></i> YENİ ÜYE KAYDI</span>
                <a href="<?php echo e($geri['url']); ?>" class="btn-geri">&larr; <?php echo e($geri['metin']); ?></a>
            </div>
            <h1 class="sporcu-yazi">Aramıza <span>Katıl.</span></h1>
            <p class="aciklama">Birkaç bilgiyle hesabını oluştur, hemen antrenmana başla.</p>

            <?php if ($hata): ?>
                <div class="mesaj hata" role="alert">
                    <strong>Lütfen şunları düzeltin:</strong>
                    <ul>
                        <?php foreach ($hatalar as $h): ?>
                            <li><?php echo e($h); ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($basari): ?>
                <div class="mesaj basari" role="status"><?php echo htmlspecialchars($basari); ?> <a href="login.php?kaynak=kayit">Giriş
                        Yap</a></div>
            <?php endif; ?>

            <form method="POST">
                <div class="alan-satir">
                    <div class="alan">
                        <label for="ad">Ad</label>
                        <input type="text" id="ad" name="ad" placeholder="Adınız" autocomplete="given-name"
                            value="<?php echo e($_POST['ad'] ?? ''); ?>">
                    </div>
                    <div class="alan">
                        <label for="soyad">Soyad</label>
                        <input type="text" id="soyad" name="soyad" placeholder="Soyadınız" autocomplete="family-name"
                            value="<?php echo e($_POST['soyad'] ?? ''); ?>">
                    </div>
                </div>

                <div class="alan">
                    <label for="tc">TC Kimlik No</label>
                    <input type="text" id="tc" name="tc" placeholder="11 haneli TC No" maxlength="11"
                        inputmode="numeric" value="<?php echo e($_POST['tc'] ?? ''); ?>">
                </div>

                <div class="alan">
                    <label for="email">E-posta</label>
                    <input type="email" id="email" name="email" placeholder="ornek@mail.com" autocomplete="email"
                        value="<?php echo e($_POST['email'] ?? ''); ?>">
                </div>

                <div class="alan">
                    <label for="kullanici_adi">Kullanıcı Adı</label>
                    <input type="text" id="kullanici_adi" name="kullanici_adi" placeholder="Kullanıcı adı belirleyin"
                        autocomplete="username" value="<?php echo e($_POST['kullanici_adi'] ?? ''); ?>">
                </div>

                <div class="alan-satir">
                    <div class="alan">
                        <label for="sifre">Şifre</label>
                        <input type="password" id="sifre" name="sifre" placeholder="En az 8 karakter, harf ve rakam"
                            autocomplete="new-password">
                    </div>
                    <div class="alan">
                        <label for="sifre2">Şifre Tekrar</label>
                        <input type="password" id="sifre2" name="sifre2" placeholder="Şifreyi tekrar girin"
                            autocomplete="new-password">
                    </div>
                </div>

                <fieldset class="plan-secim">
                    <legend>Üyelik Planı</legend>
                    <?php foreach (UYELIK_PLANLARI as $no => $p): ?>
                        <label class="plan-kart">
                            <input type="radio" name="plan_id" value="<?php echo $no; ?>" <?php echo $secili_plan === $no ? 'checked' : ''; ?>>
                            <span class="plan-ad"><?php echo e($p['ad']); ?></span>
                            <span class="plan-fiyat sporcu-yazi"><?php echo number_format($p['ucret'], 0, ',', '.'); ?>
                                ₺</span>
                            <span class="plan-not"><?php echo e($p['aciklama']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <button type="submit" class="btn-vurgu sporcu-yazi">Kayıt Ol</button>
            </form>

            <p class="alt-link">Zaten hesabın var mı?</p>
            <a href="login.php?kaynak=kayit" class="btn-ikincil sporcu-yazi">Giriş Yap</a>
        </section>
    </main>

</body>

</html>