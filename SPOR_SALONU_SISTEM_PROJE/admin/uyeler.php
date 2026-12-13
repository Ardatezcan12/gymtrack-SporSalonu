<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';
require_once '../includes/bilesenler.php';

// Sayfa ve aşağıdaki tüm veri değiştiren işlemler yalnızca admin içindir
rolKontrol('admin');

$sayfa_basligi = 'Üye Yönetimi';
$hatalar = [];
$basari = fn_flashAl();

// Ekleme ve güncelleme formlarının ortak doğrulaması
function uyeFormunuDogrula($ad, $soyad, $tc, $kullanici_adi, $plan_id)
{
    $hatalar = [];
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
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $kullanici_adi)) {
        $hatalar[] = 'Kullanıcı adı 3–30 karakter olmalı; yalnızca harf, rakam, nokta ve alt çizgi içerebilir.';
    }
    if (!fn_plan($plan_id))
        $hatalar[] = 'Üyelik planı Aylık, 3 Aylık veya Yıllık olmalıdır.';
    return $hatalar;
}

// ------------------------------------------------------------------
// SİL
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $uye = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);

    if (!$uye) {
        $hatalar[] = 'Silinmek istenen üye bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            fn_sorgu($conn, "DELETE FROM kullanicilar WHERE REF_ID = ? AND ROL = 'uye'", 'i', [$uye_id]);
            fn_sorgu($conn, "DELETE FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);
            mysqli_commit($conn);
            fn_basariylaDon($uye['AD'] . ' ' . $uye['SOY_AD'] . ' adlı üye silindi.');
        } catch (mysqli_sql_exception $h) {
            mysqli_rollback($conn);
            $hatalar[] = 'Üye silinemedi: bu üyeye bağlı başka kayıtlar var.';
        }
    }
}

// ------------------------------------------------------------------
// GÜNCELLE
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $ad = temizle($_POST['ad'] ?? '');
    $soyad = temizle($_POST['soyad'] ?? '');
    $tc = temizle($_POST['tc'] ?? '');
    $kullanici_adi = temizle($_POST['kullanici_adi'] ?? '');
    $plan_id = (int) ($_POST['plan_id'] ?? 0);
    $yeni_sifre = $_POST['yeni_sifre'] ?? '';

    if (!fn_tekKayit($conn, "SELECT UYE_ID FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id])) {
        $hatalar[] = 'Güncellenmek istenen üye bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        $hatalar = uyeFormunuDogrula($ad, $soyad, $tc, $kullanici_adi, $plan_id);
        if ($yeni_sifre !== '' && ($h = fn_sifreKuraliHatasi($yeni_sifre, 'Yeni şifre'))) {
            $hatalar[] = $h . ' (Değiştirmeyecekseniz boş bırakın.)';
        }
        // Kullanıcı adı başka bir hesapta kullanılıyor mu? (kendi hesabı hariç)
        $baskasi = fn_tekKayit(
            $conn,
            "SELECT KULLANICI_ID FROM kullanicilar WHERE KULLANICI_ADI = ? AND NOT (REF_ID = ? AND ROL = 'uye')",
            'si',
            [$kullanici_adi, $uye_id]
        );
        if ($baskasi)
            $hatalar[] = 'Bu kullanıcı adı başka bir hesapta kullanılıyor.';
        if (fn_tekKayit($conn, "SELECT UYE_ID FROM uyeler WHERE TC_NO = ? AND UYE_ID <> ?", 'si', [$tc, $uye_id])) {
            $hatalar[] = 'Bu TC Kimlik No başka bir üyede kayıtlı.';
        }
    }

    if (empty($hatalar)) {
        // Üye bilgisi ve giriş hesabı birlikte güncellenir; biri başarısız olursa ikisi de geri alınır
        mysqli_begin_transaction($conn);
        try {
            fn_sorgu(
                $conn,
                "UPDATE uyeler SET AD = ?, SOY_AD = ?, TC_NO = ?, UYELIK_TIPI_ID = ? WHERE UYE_ID = ?",
                'sssii',
                [$ad, $soyad, $tc, $plan_id, $uye_id]
            );

            if ($yeni_sifre !== '') {
                // Yeni şifre girildiyse yalnızca hash'i kaydedilir
                fn_sorgu(
                    $conn,
                    "UPDATE kullanicilar SET KULLANICI_ADI = ?, SIFRE = ? WHERE REF_ID = ? AND ROL = 'uye'",
                    'ssi',
                    [$kullanici_adi, fn_sifrele($yeni_sifre), $uye_id]
                );
            } else {
                // Şifre alanı boşsa mevcut şifre korunur
                fn_sorgu(
                    $conn,
                    "UPDATE kullanicilar SET KULLANICI_ADI = ? WHERE REF_ID = ? AND ROL = 'uye'",
                    'si',
                    [$kullanici_adi, $uye_id]
                );
            }
            mysqli_commit($conn);
            fn_basariylaDon($ad . ' ' . $soyad . ' adlı üyenin bilgileri güncellendi.');
        } catch (mysqli_sql_exception $hataNesnesi) {
            mysqli_rollback($conn);
            $hatalar[] = fn_tekrarKayitHatasi($hataNesnesi) ?? 'Güncelleme sırasında bir veritabanı hatası oluştu; hiçbir kayıt değiştirilmedi.';
        }
    }
}

// ------------------------------------------------------------------
// EKLE
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $ad = temizle($_POST['ad'] ?? '');
    $soyad = temizle($_POST['soyad'] ?? '');
    $tc = temizle($_POST['tc'] ?? '');
    $kullanici_adi = temizle($_POST['kullanici_adi'] ?? '');
    $plan_id = (int) ($_POST['plan_id'] ?? 0);
    $sifre = $_POST['sifre'] ?? '';

    $hatalar = uyeFormunuDogrula($ad, $soyad, $tc, $kullanici_adi, $plan_id);
    if ($h = fn_sifreKuraliHatasi($sifre))
        $hatalar[] = $h;

    if (empty($hatalar) && fn_tekKayit($conn, "SELECT KULLANICI_ID FROM kullanicilar WHERE KULLANICI_ADI = ?", 's', [$kullanici_adi])) {
        $hatalar[] = 'Bu kullanıcı adı zaten kullanılıyor, başka bir kullanıcı adı seçin.';
    }
    if (empty($hatalar) && fn_tekKayit($conn, "SELECT UYE_ID FROM uyeler WHERE TC_NO = ?", 's', [$tc])) {
        $hatalar[] = 'Bu TC Kimlik No ile kayıtlı bir üye zaten var.';
    }

    if (empty($hatalar)) {
        // Üye kaydı ve giriş hesabı birlikte oluşur; biri başarısız olursa ikisi de geri alınır
        mysqli_begin_transaction($conn);
        try {
            fn_sorgu(
                $conn,
                "INSERT INTO uyeler (AD, SOY_AD, TC_NO, SALON_ID, UYELIK_TIPI_ID, BOY, KILO) VALUES (?, ?, ?, 1, ?, 0, 0)",
                'sssi',
                [$ad, $soyad, $tc, $plan_id]
            );
            $uye_id = mysqli_insert_id($conn);
            fn_sorgu(
                $conn,
                "INSERT INTO kullanicilar (KULLANICI_ADI, SIFRE, ROL, REF_ID) VALUES (?, ?, 'uye', ?)",
                'ssi',
                [$kullanici_adi, fn_sifrele($sifre), $uye_id]
            );
            mysqli_commit($conn);
            fn_basariylaDon($ad . ' ' . $soyad . ' adlı üye eklendi.');
        } catch (mysqli_sql_exception $hataNesnesi) {
            mysqli_rollback($conn);
            $hatalar[] = fn_tekrarKayitHatasi($hataNesnesi) ?? 'Üye eklenirken bir veritabanı hatası oluştu; hiçbir kayıt eklenmedi.';
        }
    }
}

// ------------------------------------------------------------------
// LİSTE (isteğe bağlı arama filtresiyle)
// ------------------------------------------------------------------
$ara = temizle($_GET['ara'] ?? '');
$sql = "SELECT u.*, k.KULLANICI_ADI
        FROM uyeler u
        LEFT JOIN kullanicilar k ON u.UYE_ID = k.REF_ID AND k.ROL = 'uye'";
if ($ara !== '') {
    $aranan = '%' . $ara . '%';
    $uyeler = fn_sorgu(
        $conn,
        $sql . " WHERE CONCAT(u.AD, ' ', u.SOY_AD) LIKE ? OR k.KULLANICI_ADI LIKE ? ORDER BY u.UYE_ID DESC",
        'ss',
        [$aranan, $aranan]
    );
} else {
    $uyeler = fn_sorgu($conn, $sql . " ORDER BY u.UYE_ID DESC");
}

// Ekleme hatalıysa girilen değerler formda kalsın
$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<!-- Üye Ekle Formu -->
<div class="card" id="ekle">
    <div class="card-title">➕ Yeni Üye Ekle</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="ad">Ad</label>
                <input type="text" id="ad" name="ad" class="form-control" maxlength="50" required
                    value="<?php echo e($eski['ad'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="soyad">Soyad</label>
                <input type="text" id="soyad" name="soyad" class="form-control" maxlength="50" required
                    value="<?php echo e($eski['soyad'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="tc">TC Kimlik No</label>
                <input type="text" id="tc" name="tc" class="form-control" maxlength="11" inputmode="numeric" required
                    value="<?php echo e($eski['tc'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="kullanici_adi">Kullanıcı Adı</label>
                <input type="text" id="kullanici_adi" name="kullanici_adi" class="form-control" maxlength="30" required
                    value="<?php echo e($eski['kullanici_adi'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="sifre">Şifre (en az 8 karakter, harf ve rakam)</label>
                <input type="password" id="sifre" name="sifre" class="form-control" minlength="8" required
                    autocomplete="new-password">
            </div>
            <div class="form-group">
                <label for="plan_id">Üyelik Planı</label>
                <select id="plan_id" name="plan_id" class="form-control" required>
                    <?php foreach (UYELIK_PLANLARI as $no => $p): ?>
                        <option value="<?php echo $no; ?>" <?php echo (int) ($eski['plan_id'] ?? 2) === $no ? 'selected' : ''; ?>><?php echo e($p['ad'] . ' — ' . fn_para($p['ucret'])); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Üye Ekle</button>
    </form>
</div>

<!-- Üye Listesi -->
<div class="card">
    <div class="card-title">👥 Üye Listesi</div>

    <form method="GET" class="filtre-form">
        <div class="form-group">
            <label for="ara">Ad, soyad veya kullanıcı adına göre ara</label>
            <input type="text" id="ara" name="ara" class="form-control" value="<?php echo e($ara); ?>">
        </div>
        <button type="submit" class="btn btn-secondary">Ara</button>
        <?php if ($ara !== ''): ?><a href="uyeler.php" class="btn btn-secondary">Temizle</a><?php endif; ?>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ad</th>
                    <th>Soyad</th>
                    <th>TC No</th>
                    <th>Kullanıcı Adı</th>
                    <th>Plan</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($uyeler) === 0): ?>
                    <?php fn_bosSatir(7, $ara !== '' ? 'Uygun kayıt bulunamadı.' : 'Henüz üye eklenmedi.'); ?>
                <?php endif; ?>
                <?php while ($uye = mysqli_fetch_assoc($uyeler)): ?>
                    <tr>
                        <td><?php echo (int) $uye['UYE_ID']; ?></td>
                        <td><?php echo e($uye['AD']); ?></td>
                        <td><?php echo e($uye['SOY_AD']); ?></td>
                        <td><?php echo e($uye['TC_NO']); ?></td>
                        <td><?php echo e($uye['KULLANICI_ADI'] ?? '-'); ?></td>
                        <td><?php $p = fn_plan($uye['UYELIK_TIPI_ID']);
                        echo $p ? e($p['ad']) : '-'; ?></td>
                        <td class="islemler">
                            <button type="button" class="btn btn-warning btn-sm"
                                onclick="guncellFormu(<?php echo e(json_encode($uye)); ?>)">Güncelle</button>
                            <form method="POST" class="satir-form"
                                onsubmit="return confirm('Bu üyeyi silmek istediğinizden emin misiniz?')">
                                <input type="hidden" name="uye_id" value="<?php echo (int) $uye['UYE_ID']; ?>">
                                <button type="submit" name="sil" class="btn btn-danger btn-sm">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Güncelle Modal -->
<div id="guncelle-modal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-title">Üye Güncelle</div>
        <form method="POST">
            <input type="hidden" name="uye_id" id="g_uye_id">
            <div class="form-row">
                <div class="form-group">
                    <label for="g_ad">Ad</label>
                    <input type="text" name="ad" id="g_ad" class="form-control" maxlength="50" required>
                </div>
                <div class="form-group">
                    <label for="g_soyad">Soyad</label>
                    <input type="text" name="soyad" id="g_soyad" class="form-control" maxlength="50" required>
                </div>
            </div>
            <div class="form-group">
                <label for="g_tc">TC Kimlik No</label>
                <input type="text" name="tc" id="g_tc" class="form-control" maxlength="11" inputmode="numeric" required>
            </div>
            <div class="form-group">
                <label for="g_kullanici_adi">Kullanıcı Adı</label>
                <input type="text" name="kullanici_adi" id="g_kullanici_adi" class="form-control" maxlength="30"
                    required>
            </div>
            <div class="form-group">
                <label for="g_plan_id">Üyelik Planı</label>
                <select name="plan_id" id="g_plan_id" class="form-control" required>
                    <?php foreach (UYELIK_PLANLARI as $no => $p): ?>
                        <option value="<?php echo $no; ?>"><?php echo e($p['ad'] . ' — ' . fn_para($p['ucret'])); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="g_sifre">Yeni Şifre (değiştirmeyecekseniz boş bırakın)</label>
                <input type="password" name="yeni_sifre" id="g_sifre" class="form-control" autocomplete="new-password">
            </div>
            <div style="display:flex; gap:10px; margin-top:10px;">
                <button type="submit" name="guncelle" class="btn btn-primary">Güncelle</button>
                <button type="button" onclick="modalKapat()" class="btn btn-secondary">İptal</button>
            </div>
        </form>
    </div>
</div>

<script>
    function guncellFormu(uye) {
        document.getElementById('g_uye_id').value = uye.UYE_ID;
        document.getElementById('g_ad').value = uye.AD;
        document.getElementById('g_soyad').value = uye.SOY_AD;
        document.getElementById('g_tc').value = uye.TC_NO;
        document.getElementById('g_kullanici_adi').value = uye.KULLANICI_ADI || '';
        document.getElementById('g_plan_id').value = uye.UYELIK_TIPI_ID;
        document.getElementById('g_sifre').value = '';
        document.getElementById('guncelle-modal').style.display = 'flex';
    }

    function modalKapat() {
        document.getElementById('guncelle-modal').style.display = 'none';
    }
</script>

<?php require_once '../includes/footer.php'; ?>