<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Cihaz Yönetimi';
$hatalar = [];
$basari = fn_flashAl();

// Formda seçilebilen durumlar; başka bir değer kabul edilmez
$DURUMLAR = ['Çalışıyor', 'Arızalı'];

function cihazFormunuDogrula($cihaz_adi, $kategori, $durum, $durumlar)
{
    $hatalar = [];
    if ($cihaz_adi === '')
        $hatalar[] = 'Cihaz adı boş bırakılamaz.';
    elseif (fn_uzunluk($cihaz_adi) > 100)
        $hatalar[] = 'Cihaz adı en fazla 100 karakter olabilir.';
    if ($kategori === '')
        $hatalar[] = 'Kategori boş bırakılamaz.';
    elseif (fn_uzunluk($kategori) > 50)
        $hatalar[] = 'Kategori en fazla 50 karakter olabilir.';
    if (!in_array($durum, $durumlar, true))
        $hatalar[] = 'Durum yalnızca "Çalışıyor" veya "Arızalı" olabilir.';
    return $hatalar;
}

// SİL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $cihaz_id = (int) ($_POST['cihaz_id'] ?? 0);
    $cihaz = fn_tekKayit($conn, "SELECT CIHAZ_ADI FROM cihazlar WHERE CIHAZ_ID = ?", 'i', [$cihaz_id]);

    if (!$cihaz) {
        $hatalar[] = 'Silinmek istenen cihaz bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        try {
            fn_sorgu($conn, "DELETE FROM cihazlar WHERE CIHAZ_ID = ?", 'i', [$cihaz_id]);
            fn_basariylaDon('"' . $cihaz['CIHAZ_ADI'] . '" cihazı silindi.');
        } catch (mysqli_sql_exception $h) {
            $hatalar[] = 'Cihaz silinemedi: bu cihaza bağlı başka kayıtlar var.';
        }
    }
}

// GÜNCELLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $cihaz_id = (int) ($_POST['cihaz_id'] ?? 0);
    $cihaz_adi = temizle($_POST['cihaz_adi'] ?? '');
    $kategori = temizle($_POST['kategori'] ?? '');
    $durum = temizle($_POST['durum'] ?? '');

    if (!fn_tekKayit($conn, "SELECT CIHAZ_ID FROM cihazlar WHERE CIHAZ_ID = ?", 'i', [$cihaz_id])) {
        $hatalar[] = 'Güncellenmek istenen cihaz bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        $hatalar = cihazFormunuDogrula($cihaz_adi, $kategori, $durum, $DURUMLAR);
    }

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "UPDATE cihazlar SET CIHAZ_ADI = ?, KATEGORI = ?, CIHAZ_DURUMU = ? WHERE CIHAZ_ID = ?",
            'sssi',
            [$cihaz_adi, $kategori, $durum, $cihaz_id]
        );
        fn_basariylaDon('"' . $cihaz_adi . '" cihazı güncellendi.');
    }
}

// EKLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $cihaz_adi = temizle($_POST['cihaz_adi'] ?? '');
    $kategori = temizle($_POST['kategori'] ?? '');
    $durum = temizle($_POST['durum'] ?? '');

    $hatalar = cihazFormunuDogrula($cihaz_adi, $kategori, $durum, $DURUMLAR);

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "INSERT INTO cihazlar (CIHAZ_ADI, KATEGORI, SALON_ID, PERSONEL_ID, SERI_NO, CIHAZ_DURUMU, CIHAZ_ADETI, CIHAZ_STOKU, CIHAZ_MARKA, CIHAZ_MODEL, CIHAZ_FIRMASI, ALIM_TARIHI, GARANTI_BASLANGIC_TARIHI, GARANTI_BITIS_TARIHI, CIHAZ_ALIM_FIYATI, CIHAZ_ARIZA_SEBEBI, CIHAZ_TAMIR_FIYATI, BOZUK_CIHAZ_ADETI) VALUES (?, ?, 1, 1, '000', ?, 1, 1, 'Belirtilmedi', 'Belirtilmedi', 'Belirtilmedi', NOW(), NOW(), NOW(), 0, 'Yok', 0, 0)",
            'sss',
            [$cihaz_adi, $kategori, $durum]
        );
        fn_basariylaDon('"' . $cihaz_adi . '" cihazı eklendi.');
    }
}

$cihazlar = fn_sorgu($conn, "SELECT * FROM cihazlar ORDER BY CIHAZ_ID DESC");
$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">➕ Yeni Cihaz Ekle</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="cihaz_adi">Cihaz Adı</label>
                <input type="text" id="cihaz_adi" name="cihaz_adi" class="form-control" maxlength="100" required
                    value="<?php echo e($eski['cihaz_adi'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="kategori">Kategori</label>
                <input type="text" id="kategori" name="kategori" class="form-control" maxlength="50" required
                    value="<?php echo e($eski['kategori'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="durum">Durum</label>
            <select id="durum" name="durum" class="form-control">
                <?php foreach ($DURUMLAR as $d): ?>
                    <option value="<?php echo e($d); ?>" <?php echo ($eski['durum'] ?? '') === $d ? 'selected' : ''; ?>>
                        <?php echo e($d); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Cihaz Ekle</button>
    </form>
</div>

<div class="card">
    <div class="card-title">⚙️ Cihaz Listesi</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cihaz Adı</th>
                    <th>Kategori</th>
                    <th>Durum</th>
                    <th>Garanti Bitiş</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($cihazlar) === 0)
                    fn_bosSatir(6, 'Henüz cihaz eklenmedi.'); ?>
                <?php while ($c = mysqli_fetch_assoc($cihazlar)): ?>
                    <tr>
                        <td><?php echo (int) $c['CIHAZ_ID']; ?></td>
                        <td><?php echo e($c['CIHAZ_ADI']); ?></td>
                        <td><?php echo e($c['KATEGORI']); ?></td>
                        <td>
                            <span
                                class="badge <?php echo $c['CIHAZ_DURUMU'] === 'Çalışıyor' ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo e($c['CIHAZ_DURUMU']); ?>
                            </span>
                        </td>
                        <td><?php echo fn_formatTarih($c['GARANTI_BITIS_TARIHI']); ?></td>
                        <td class="islemler">
                            <button type="button" class="btn btn-warning btn-sm"
                                onclick="guncellFormu(<?php echo e(json_encode($c)); ?>)">Güncelle</button>
                            <form method="POST" class="satir-form"
                                onsubmit="return confirm('Bu cihazı silmek istediğinizden emin misiniz?')">
                                <input type="hidden" name="cihaz_id" value="<?php echo (int) $c['CIHAZ_ID']; ?>">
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
        <div class="modal-title">Cihaz Güncelle</div>
        <form method="POST">
            <input type="hidden" name="cihaz_id" id="g_id">
            <div class="form-group">
                <label for="g_cihaz_adi">Cihaz Adı</label>
                <input type="text" name="cihaz_adi" id="g_cihaz_adi" class="form-control" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="g_kategori">Kategori</label>
                <input type="text" name="kategori" id="g_kategori" class="form-control" maxlength="50" required>
            </div>
            <div class="form-group">
                <label for="g_durum">Durum</label>
                <select name="durum" id="g_durum" class="form-control">
                    <?php foreach ($DURUMLAR as $d): ?>
                        <option value="<?php echo e($d); ?>"><?php echo e($d); ?></option>
                    <?php endforeach; ?>
                </select>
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
    function guncellFormu(c) {
        document.getElementById('g_id').value = c.CIHAZ_ID;
        document.getElementById('g_cihaz_adi').value = c.CIHAZ_ADI;
        document.getElementById('g_kategori').value = c.KATEGORI;
        document.getElementById('g_durum').value = c.CIHAZ_DURUMU;
        document.getElementById('guncelle-modal').style.display = 'flex';
    }
</script>

<?php require_once '../includes/footer.php'; ?>