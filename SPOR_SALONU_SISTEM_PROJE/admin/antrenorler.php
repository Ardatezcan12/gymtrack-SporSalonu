<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Antrenör Yönetimi';
$hatalar = [];
$basari = fn_flashAl();

// Ekleme ve güncelleme formlarının ortak doğrulaması
function antrenorFormunuDogrula($ad, $soyad, $uzmanlik, $kullanici_adi)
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
    if ($uzmanlik === '')
        $hatalar[] = 'Uzmanlık alanı boş bırakılamaz.';
    elseif (fn_uzunluk($uzmanlik) > 100)
        $hatalar[] = 'Uzmanlık alanı en fazla 100 karakter olabilir.';
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $kullanici_adi)) {
        $hatalar[] = 'Kullanıcı adı 3–30 karakter olmalı; yalnızca harf, rakam, nokta ve alt çizgi içerebilir.';
    }
    return $hatalar;
}

// ------------------------------------------------------------------
// SİL
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $antrenor_id = (int) ($_POST['antrenor_id'] ?? 0);
    $antrenor = fn_tekKayit($conn, "SELECT ANTRENOR_ADI, ANTRENOR_SOY_AD FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$antrenor_id]);

    if (!$antrenor) {
        $hatalar[] = 'Silinmek istenen antrenör bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        mysqli_begin_transaction($conn);
        try {
            fn_sorgu($conn, "DELETE FROM kullanicilar WHERE REF_ID = ? AND ROL = 'antrenor'", 'i', [$antrenor_id]);
            fn_sorgu($conn, "DELETE FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$antrenor_id]);
            mysqli_commit($conn);
            fn_basariylaDon($antrenor['ANTRENOR_ADI'] . ' ' . $antrenor['ANTRENOR_SOY_AD'] . ' adlı antrenör silindi.');
        } catch (mysqli_sql_exception $h) {
            mysqli_rollback($conn);
            $hatalar[] = 'Antrenör silinemedi: bu antrenöre bağlı başka kayıtlar var.';
        }
    }
}

// ------------------------------------------------------------------
// GÜNCELLE
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $antrenor_id = (int) ($_POST['antrenor_id'] ?? 0);
    $ad = temizle($_POST['ad'] ?? '');
    $soyad = temizle($_POST['soyad'] ?? '');
    $uzmanlik = temizle($_POST['uzmanlik'] ?? '');
    $kullanici_adi = temizle($_POST['kullanici_adi'] ?? '');
    $yeni_sifre = $_POST['yeni_sifre'] ?? '';

    if (!fn_tekKayit($conn, "SELECT ANTRENOR_ID FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$antrenor_id])) {
        $hatalar[] = 'Güncellenmek istenen antrenör bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        $hatalar = antrenorFormunuDogrula($ad, $soyad, $uzmanlik, $kullanici_adi);
        if ($yeni_sifre !== '' && ($h = fn_sifreKuraliHatasi($yeni_sifre, 'Yeni şifre'))) {
            $hatalar[] = $h . ' (Değiştirmeyecekseniz boş bırakın.)';
        }
        $baskasi = fn_tekKayit(
            $conn,
            "SELECT KULLANICI_ID FROM kullanicilar WHERE KULLANICI_ADI = ? AND NOT (REF_ID = ? AND ROL = 'antrenor')",
            'si',
            [$kullanici_adi, $antrenor_id]
        );
        if ($baskasi)
            $hatalar[] = 'Bu kullanıcı adı başka bir hesapta kullanılıyor.';
    }

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "UPDATE antrenorler SET ANTRENOR_ADI = ?, ANTRENOR_SOY_AD = ?, UZMANLIK_ALANI = ? WHERE ANTRENOR_ID = ?",
            'sssi',
            [$ad, $soyad, $uzmanlik, $antrenor_id]
        );

        if ($yeni_sifre !== '') {
            // Yeni şifre girildiyse yalnızca hash'i kaydedilir
            fn_sorgu(
                $conn,
                "UPDATE kullanicilar SET KULLANICI_ADI = ?, SIFRE = ? WHERE REF_ID = ? AND ROL = 'antrenor'",
                'ssi',
                [$kullanici_adi, fn_sifrele($yeni_sifre), $antrenor_id]
            );
        } else {
            fn_sorgu(
                $conn,
                "UPDATE kullanicilar SET KULLANICI_ADI = ? WHERE REF_ID = ? AND ROL = 'antrenor'",
                'si',
                [$kullanici_adi, $antrenor_id]
            );
        }
        fn_basariylaDon($ad . ' ' . $soyad . ' adlı antrenörün bilgileri güncellendi.');
    }
}

// ------------------------------------------------------------------
// EKLE
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $ad = temizle($_POST['ad'] ?? '');
    $soyad = temizle($_POST['soyad'] ?? '');
    $uzmanlik = temizle($_POST['uzmanlik'] ?? '');
    $kullanici_adi = temizle($_POST['kullanici_adi'] ?? '');
    $sifre = $_POST['sifre'] ?? '';

    $hatalar = antrenorFormunuDogrula($ad, $soyad, $uzmanlik, $kullanici_adi);
    if ($h = fn_sifreKuraliHatasi($sifre))
        $hatalar[] = $h;

    if (empty($hatalar) && fn_tekKayit($conn, "SELECT KULLANICI_ID FROM kullanicilar WHERE KULLANICI_ADI = ?", 's', [$kullanici_adi])) {
        $hatalar[] = 'Bu kullanıcı adı zaten kullanılıyor, başka bir kullanıcı adı seçin.';
    }

    if (empty($hatalar)) {
        $sertifika = 'SERT-' . time() . rand(100, 999);
        mysqli_begin_transaction($conn);
        fn_sorgu(
            $conn,
            "INSERT INTO antrenorler (ANTRENOR_ADI, ANTRENOR_SOY_AD, UZMANLIK_ALANI, SALON_ID, TELEFON, EGITIM_SEVIYESI, SERTIFIKA_NO, MAAS) VALUES (?, ?, ?, 1, '0000000000', 'Belirtilmedi', ?, 0)",
            'ssss',
            [$ad, $soyad, $uzmanlik, $sertifika]
        );
        $antrenor_id = mysqli_insert_id($conn);
        fn_sorgu(
            $conn,
            "INSERT INTO kullanicilar (KULLANICI_ADI, SIFRE, ROL, REF_ID) VALUES (?, ?, 'antrenor', ?)",
            'ssi',
            [$kullanici_adi, fn_sifrele($sifre), $antrenor_id]
        );
        mysqli_commit($conn);
        fn_basariylaDon($ad . ' ' . $soyad . ' adlı antrenör eklendi.');
    }
}

$antrenorler = fn_sorgu($conn, "
    SELECT a.*, k.KULLANICI_ADI
    FROM antrenorler a
    LEFT JOIN kullanicilar k ON a.ANTRENOR_ID = k.REF_ID AND k.ROL = 'antrenor'
    ORDER BY a.ANTRENOR_ID DESC
");

$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">➕ Yeni Antrenör Ekle</div>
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
                <label for="uzmanlik">Uzmanlık Alanı</label>
                <input type="text" id="uzmanlik" name="uzmanlik" class="form-control" maxlength="100" required
                    value="<?php echo e($eski['uzmanlik'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="kullanici_adi">Kullanıcı Adı</label>
                <input type="text" id="kullanici_adi" name="kullanici_adi" class="form-control" maxlength="30" required
                    value="<?php echo e($eski['kullanici_adi'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="sifre">Şifre (en az 8 karakter, harf ve rakam)</label>
            <input type="password" id="sifre" name="sifre" class="form-control" minlength="8" required
                autocomplete="new-password">
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Antrenör Ekle</button>
    </form>
</div>

<div class="card">
    <div class="card-title">🏋️ Antrenör Listesi</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ad</th>
                    <th>Soyad</th>
                    <th>Uzmanlık</th>
                    <th>Kullanıcı Adı</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($antrenorler) === 0)
                    fn_bosSatir(6, 'Henüz antrenör eklenmedi.'); ?>
                <?php while ($a = mysqli_fetch_assoc($antrenorler)): ?>
                    <tr>
                        <td><?php echo (int) $a['ANTRENOR_ID']; ?></td>
                        <td><?php echo e($a['ANTRENOR_ADI']); ?></td>
                        <td><?php echo e($a['ANTRENOR_SOY_AD']); ?></td>
                        <td><?php echo e($a['UZMANLIK_ALANI']); ?></td>
                        <td><?php echo e($a['KULLANICI_ADI'] ?? '-'); ?></td>
                        <td class="islemler">
                            <button type="button" class="btn btn-warning btn-sm"
                                onclick="guncellFormu(<?php echo e(json_encode($a)); ?>)">Güncelle</button>
                            <form method="POST" class="satir-form"
                                onsubmit="return confirm('Bu antrenörü silmek istediğinizden emin misiniz?')">
                                <input type="hidden" name="antrenor_id" value="<?php echo (int) $a['ANTRENOR_ID']; ?>">
                                <button type="submit" name="sil" class="btn btn-danger btn-sm">Sil</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="guncelle-modal" class="modal-overlay">
    <div class="modal-box">
        <div class="modal-title">Antrenör Güncelle</div>
        <form method="POST">
            <input type="hidden" name="antrenor_id" id="g_id">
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
                <label for="g_uzmanlik">Uzmanlık Alanı</label>
                <input type="text" name="uzmanlik" id="g_uzmanlik" class="form-control" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="g_kullanici_adi">Kullanıcı Adı</label>
                <input type="text" name="kullanici_adi" id="g_kullanici_adi" class="form-control" maxlength="30"
                    required>
            </div>
            <div class="form-group">
                <label for="g_sifre">Yeni Şifre (değiştirmeyecekseniz boş bırakın)</label>
                <input type="password" name="yeni_sifre" id="g_sifre" class="form-control" autocomplete="new-password">
            </div>
            <div style="display:flex; gap:10px; margin-top:10px;">
                <button type="submit" name="guncelle" class="btn btn-primary">Güncelle</button>
                <button type="button" onclick="document.getElementById('guncelle-modal').style.display='none'"
                    class="btn btn-secondary">İptal</button>
            </div>
        </form>
    </div>
</div>

<script>
    function guncellFormu(a) {
        document.getElementById('g_id').value = a.ANTRENOR_ID;
        document.getElementById('g_ad').value = a.ANTRENOR_ADI;
        document.getElementById('g_soyad').value = a.ANTRENOR_SOY_AD;
        document.getElementById('g_uzmanlik').value = a.UZMANLIK_ALANI;
        document.getElementById('g_kullanici_adi').value = a.KULLANICI_ADI || '';
        document.getElementById('g_sifre').value = '';
        document.getElementById('guncelle-modal').style.display = 'flex';
    }
</script>

<?php require_once '../includes/footer.php'; ?>