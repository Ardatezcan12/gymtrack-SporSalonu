<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Ürün Yönetimi';
$hatalar = [];
$basari = fn_flashAl();

$KATEGORILER = ['Protein', 'Vitamin', 'Ekipman', 'Giyim', 'Diğer'];

// Fiyat ve stok ekleme ile güncellemede aynı kurallarla denetlenir
function fiyatStokDogrula($fiyat, $stok)
{
    $hatalar = [];
    if ($fiyat === '' || !fn_sayiMi($fiyat))
        $hatalar[] = 'Birim fiyat bir sayı olmalıdır (örnek: 349,90).';
    elseif (fn_sayi($fiyat) < 0)
        $hatalar[] = 'Birim fiyat negatif olamaz.';
    elseif (fn_sayi($fiyat) > 99999999)
        $hatalar[] = 'Birim fiyat çok büyük.';
    if (filter_var($stok, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $hatalar[] = 'Stok adedi 0 veya daha büyük bir tam sayı olmalıdır.';
    }
    return $hatalar;
}

function urunAdiDogrula($ad)
{
    if ($ad === '')
        return ['Ürün adı boş bırakılamaz.'];
    if (fn_uzunluk($ad) > 100)
        return ['Ürün adı en fazla 100 karakter olabilir.'];
    return [];
}

// SİL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $urun_id = (int) ($_POST['urun_id'] ?? 0);
    $urun = fn_tekKayit($conn, "SELECT AD FROM urunler WHERE URUN_ID = ?", 'i', [$urun_id]);

    if (!$urun) {
        $hatalar[] = 'Silinmek istenen ürün bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        fn_sorgu($conn, "DELETE FROM urunler WHERE URUN_ID = ?", 'i', [$urun_id]);
        fn_basariylaDon('"' . $urun['AD'] . '" ürünü silindi.');
    }
}

// GÜNCELLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $urun_id = (int) ($_POST['urun_id'] ?? 0);
    $ad = temizle($_POST['ad'] ?? '');
    $fiyat = trim($_POST['fiyat'] ?? '');
    $stok = trim($_POST['stok'] ?? '');

    if (!fn_tekKayit($conn, "SELECT URUN_ID FROM urunler WHERE URUN_ID = ?", 'i', [$urun_id])) {
        $hatalar[] = 'Güncellenmek istenen ürün bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        $hatalar = array_merge(urunAdiDogrula($ad), fiyatStokDogrula($fiyat, $stok));
    }

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "UPDATE urunler SET AD = ?, BIRIM_FIYAT = ?, STOK_ADET = ? WHERE URUN_ID = ?",
            'sdii',
            [$ad, fn_sayi($fiyat), (int) $stok, $urun_id]
        );
        fn_basariylaDon('"' . $ad . '" ürünü güncellendi.');
    }
}

// EKLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $ad = temizle($_POST['ad'] ?? '');
    $marka = temizle($_POST['marka'] ?? '');
    $kategori = temizle($_POST['kategori'] ?? '');
    $fiyat = trim($_POST['fiyat'] ?? '');
    $stok = trim($_POST['stok'] ?? '');

    $hatalar = urunAdiDogrula($ad);
    if ($marka === '')
        $hatalar[] = 'Marka boş bırakılamaz.';
    elseif (fn_uzunluk($marka) > 50)
        $hatalar[] = 'Marka en fazla 50 karakter olabilir.';
    if (!in_array($kategori, $KATEGORILER, true))
        $hatalar[] = 'Listeden bir kategori seçin.';
    $hatalar = array_merge($hatalar, fiyatStokDogrula($fiyat, $stok));

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "INSERT INTO urunler (AD, MARKA, KATEGORISI, BIRIM_FIYAT, STOK_ADET, URUN_DURUMU, SON_KULLANIM_TARIHI, AGIRLIK_KG, URETIM_TARIHI, ALIM_TARIHI, BARKOD, ACIKLAMA, FOTO, SIRA_NO, URUN_ADET, BOYUT, URETIM_YERI, URETICI_FIRMA) VALUES (?, ?, ?, ?, ?, 'Aktif', '2030-01-01', 0, NOW(), NOW(), '0000000000000', 'Belirtilmedi', '', 1, ?, 0, 'Türkiye', 'Belirtilmedi')",
            'sssdii',
            [$ad, $marka, $kategori, fn_sayi($fiyat), (int) $stok, (int) $stok]
        );
        fn_basariylaDon('"' . $ad . '" ürünü eklendi.');
    }
}

// LİSTE: kategoriye göre filtrelenebilir
$filtre = temizle($_GET['kategori'] ?? '');
if ($filtre !== '' && in_array($filtre, $KATEGORILER, true)) {
    $urunler = fn_sorgu($conn, "SELECT * FROM urunler WHERE KATEGORISI = ? ORDER BY URUN_ID DESC", 's', [$filtre]);
} else {
    $filtre = '';
    $urunler = fn_sorgu($conn, "SELECT * FROM urunler ORDER BY URUN_ID DESC");
}
$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">➕ Yeni Ürün Ekle</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="ad">Ürün Adı</label>
                <input type="text" id="ad" name="ad" class="form-control" maxlength="100" required
                    value="<?php echo e($eski['ad'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="marka">Marka</label>
                <input type="text" id="marka" name="marka" class="form-control" maxlength="50" required
                    value="<?php echo e($eski['marka'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori" class="form-control" required>
                    <?php foreach ($KATEGORILER as $k): ?>
                        <option value="<?php echo e($k); ?>" <?php echo ($eski['kategori'] ?? '') === $k ? 'selected' : ''; ?>><?php echo e($k); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="fiyat">Birim Fiyat (₺)</label>
                <input type="number" id="fiyat" name="fiyat" class="form-control" step="0.01" min="0" required
                    value="<?php echo e($eski['fiyat'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label for="stok">Stok Adedi</label>
            <input type="number" id="stok" name="stok" class="form-control" step="1" min="0" required
                value="<?php echo e($eski['stok'] ?? ''); ?>">
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Ürün Ekle</button>
    </form>
</div>

<div class="card">
    <div class="card-title">🛒 Ürün Listesi</div>

    <form method="GET" class="filtre-form">
        <div class="form-group">
            <label for="filtre_kategori">Kategoriye göre filtrele</label>
            <select id="filtre_kategori" name="kategori" class="form-control" onchange="this.form.submit()">
                <option value="">Tüm kategoriler</option>
                <?php foreach ($KATEGORILER as $k): ?>
                    <option value="<?php echo e($k); ?>" <?php echo $filtre === $k ? 'selected' : ''; ?>><?php echo e($k); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <noscript><button type="submit" class="btn btn-secondary">Filtrele</button></noscript>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ürün Adı</th>
                    <th>Marka</th>
                    <th>Kategori</th>
                    <th>Fiyat</th>
                    <th>Stok</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($urunler) === 0)
                    fn_bosSatir(7, $filtre !== '' ? 'Uygun kayıt bulunamadı.' : 'Henüz ürün eklenmedi.'); ?>
                <?php while ($u = mysqli_fetch_assoc($urunler)): ?>
                    <tr>
                        <td><?php echo (int) $u['URUN_ID']; ?></td>
                        <td><?php echo e($u['AD']); ?></td>
                        <td><?php echo e($u['MARKA']); ?></td>
                        <td><?php echo e($u['KATEGORISI']); ?></td>
                        <td><?php echo number_format($u['BIRIM_FIYAT'], 2, ',', '.'); ?> ₺</td>
                        <td><?php echo (int) $u['STOK_ADET']; ?></td>
                        <td class="islemler">
                            <button type="button" class="btn btn-warning btn-sm"
                                onclick="guncellFormu(<?php echo e(json_encode($u)); ?>)">Güncelle</button>
                            <form method="POST" class="satir-form"
                                onsubmit="return confirm('Silmek istediğinizden emin misiniz?')">
                                <input type="hidden" name="urun_id" value="<?php echo (int) $u['URUN_ID']; ?>">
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
        <div class="modal-title">Ürün Güncelle</div>
        <form method="POST">
            <input type="hidden" name="urun_id" id="g_id">
            <div class="form-group">
                <label for="g_ad">Ürün Adı</label>
                <input type="text" name="ad" id="g_ad" class="form-control" maxlength="100" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="g_fiyat">Fiyat (₺)</label>
                    <input type="number" name="fiyat" id="g_fiyat" class="form-control" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label for="g_stok">Stok</label>
                    <input type="number" name="stok" id="g_stok" class="form-control" step="1" min="0" required>
                </div>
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
    function guncellFormu(u) {
        document.getElementById('g_id').value = u.URUN_ID;
        document.getElementById('g_ad').value = u.AD;
        document.getElementById('g_fiyat').value = u.BIRIM_FIYAT;
        document.getElementById('g_stok').value = u.STOK_ADET;
        document.getElementById('guncelle-modal').style.display = 'flex';
    }
</script>

<?php require_once '../includes/footer.php'; ?>