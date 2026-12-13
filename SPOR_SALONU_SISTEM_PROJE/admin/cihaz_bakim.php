<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Cihaz Bakım';
$hatalar = [];
$basari = fn_flashAl();

// Tamir tarihi isteğe bağlıdır; doluysa geçerli olmalı ve bozulma tarihinden önce olamaz
function tamirTarihiniDogrula($tamir, $bozulma)
{
    $hatalar = [];
    if ($tamir !== '') {
        if (!fn_tarihMi($tamir)) {
            $hatalar[] = 'Tamir tarihi geçerli bir tarih olmalıdır.';
        } elseif ($bozulma !== '' && $tamir < $bozulma) {
            $hatalar[] = 'Tamir tarihi, bozulma tarihinden (' . fn_formatTarih($bozulma) . ') önce olamaz.';
        }
    }
    return $hatalar;
}

// SİL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $bakim_id = (int) ($_POST['bakim_id'] ?? 0);
    $silinen = fn_sorgu($conn, "DELETE FROM cihaz_bakim WHERE CIHAZ_BAKIM_ID = ?", 'i', [$bakim_id]);

    if ($silinen === 0) {
        $hatalar[] = 'Silinmek istenen bakım kaydı bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        fn_basariylaDon('#' . $bakim_id . ' numaralı bakım kaydı silindi.');
    }
}

// GÜNCELLE (tamir tarihi girilir ya da temizlenir)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $bakim_id = (int) ($_POST['bakim_id'] ?? 0);
    $tamir = temizle($_POST['tamir'] ?? '');
    $bakim = fn_tekKayit($conn, "SELECT BOZULMA_TARIHI FROM cihaz_bakim WHERE CIHAZ_BAKIM_ID = ?", 'i', [$bakim_id]);

    if (!$bakim) {
        $hatalar[] = 'Güncellenmek istenen bakım kaydı bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        $hatalar = tamirTarihiniDogrula($tamir, $bakim['BOZULMA_TARIHI']);
    }

    if (empty($hatalar)) {
        $tamir_degeri = $tamir === '' ? null : $tamir;   // boş bırakılırsa "Tamir Bekliyor"
        fn_sorgu($conn, "UPDATE cihaz_bakim SET TAMIR_TARIHI = ? WHERE CIHAZ_BAKIM_ID = ?", 'si', [$tamir_degeri, $bakim_id]);
        fn_basariylaDon('#' . $bakim_id . ' numaralı bakım kaydı güncellendi.');
    }
}

// EKLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $cihaz_id = (int) ($_POST['cihaz_id'] ?? 0);
    $bozulma = temizle($_POST['bozulma'] ?? '');
    $tamir = temizle($_POST['tamir'] ?? '');

    $cihaz = fn_tekKayit($conn, "SELECT CIHAZ_ADI, CIHAZ_MARKA, CIHAZ_MODEL, SERI_NO, KATEGORI FROM cihazlar WHERE CIHAZ_ID = ?", 'i', [$cihaz_id]);
    if (!$cihaz)
        $hatalar[] = 'Listeden bir cihaz seçin.';
    if (!fn_tarihMi($bozulma))
        $hatalar[] = 'Bozulma tarihi geçerli bir tarih olmalıdır.';
    elseif ($bozulma > date('Y-m-d'))
        $hatalar[] = 'Bozulma tarihi ileri bir tarih olamaz.';
    $hatalar = array_merge($hatalar, tamirTarihiniDogrula($tamir, fn_tarihMi($bozulma) ? $bozulma : ''));

    if (empty($hatalar)) {
        $tamir_degeri = $tamir === '' ? null : $tamir;
        fn_sorgu(
            $conn,
            "INSERT INTO cihaz_bakim (CIHAZ_ID, ARIZALI_CIHAZ_ADI, MARKA, MODEL, SERI_NO, ARIZALI_CIHAZ_ADET, ARIZALI_CIHAZ_KATEGORI, BOZULMA_TARIHI, TAMIR_TARIHI, SERVIS_FIRMA_ADI, SERVIS_NO, SERVIS_TURU, BAKIM_TARIHI, PARCA_DEGISME_DURUMU, DEGISEN_PARCA, DEGISEN_PARCA_FIYATI) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, 'Belirtilmedi', '000', 'Genel', ?, 'Hayır', 'Yok', 0)",
            'issssssss',
            [$cihaz_id, $cihaz['CIHAZ_ADI'], $cihaz['CIHAZ_MARKA'], $cihaz['CIHAZ_MODEL'], $cihaz['SERI_NO'], $cihaz['KATEGORI'], $bozulma, $tamir_degeri, $tamir_degeri]
        );
        fn_basariylaDon('"' . $cihaz['CIHAZ_ADI'] . '" için bakım kaydı eklendi.');
    }
}

$bakimlar = fn_sorgu($conn, "
    SELECT b.*, c.CIHAZ_ADI
    FROM cihaz_bakim b
    LEFT JOIN cihazlar c ON b.CIHAZ_ID = c.CIHAZ_ID
    ORDER BY b.CIHAZ_BAKIM_ID DESC
");
$cihazlar = fn_sorgu($conn, "SELECT CIHAZ_ID, CIHAZ_ADI FROM cihazlar ORDER BY CIHAZ_ADI");
$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">🔧 Yeni Bakım Kaydı</div>
    <?php if (mysqli_num_rows($cihazlar) === 0): ?>
        <p class="bos-liste">Bakım kaydı eklemek için önce <a href="cihazlar.php">Cihazlar</a> sayfasından cihaz ekleyin.
        </p>
    <?php else: ?>
        <form method="POST">
            <div class="form-row">
                <div class="form-group">
                    <label for="cihaz_id">Cihaz</label>
                    <select id="cihaz_id" name="cihaz_id" class="form-control" required>
                        <option value="">Seçiniz</option>
                        <?php while ($c = mysqli_fetch_assoc($cihazlar)): ?>
                            <option value="<?php echo (int) $c['CIHAZ_ID']; ?>" <?php echo (int) ($eski['cihaz_id'] ?? 0) === (int) $c['CIHAZ_ID'] ? 'selected' : ''; ?>><?php echo e($c['CIHAZ_ADI']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="bozulma">Bozulma Tarihi</label>
                    <input type="date" id="bozulma" name="bozulma" class="form-control" max="<?php echo date('Y-m-d'); ?>"
                        required value="<?php echo e($eski['bozulma'] ?? ''); ?>">
                </div>
            </div>
            <div class="form-group">
                <label for="tamir">Tamir Tarihi (tamir edilmediyse boş bırakın)</label>
                <input type="date" id="tamir" name="tamir" class="form-control"
                    value="<?php echo e($eski['tamir'] ?? ''); ?>">
            </div>
            <button type="submit" name="ekle" class="btn btn-primary">Kaydet</button>
        </form>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-title">🔧 Bakım Kayıtları</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Cihaz</th>
                    <th>Bozulma</th>
                    <th>Tamir</th>
                    <th>İşlem</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($bakimlar) === 0)
                    fn_bosSatir(5, 'Henüz bakım kaydı eklenmedi.'); ?>
                <?php while ($b = mysqli_fetch_assoc($bakimlar)): ?>
                    <tr>
                        <td><?php echo (int) $b['CIHAZ_BAKIM_ID']; ?></td>
                        <td><?php echo e($b['CIHAZ_ADI'] ?? $b['ARIZALI_CIHAZ_ADI']); ?></td>
                        <td><?php echo fn_formatTarih($b['BOZULMA_TARIHI']); ?></td>
                        <td><?php echo $b['TAMIR_TARIHI'] ? fn_formatTarih($b['TAMIR_TARIHI']) : '<span class="badge badge-danger">Tamir Bekliyor</span>'; ?>
                        </td>
                        <td class="islemler">
                            <button type="button" class="btn btn-warning btn-sm"
                                onclick="guncellFormu(<?php echo e(json_encode($b)); ?>)">Güncelle</button>
                            <form method="POST" class="satir-form"
                                onsubmit="return confirm('Silmek istediğinizden emin misiniz?')">
                                <input type="hidden" name="bakim_id" value="<?php echo (int) $b['CIHAZ_BAKIM_ID']; ?>">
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
        <div class="modal-title">Bakım Güncelle</div>
        <form method="POST">
            <input type="hidden" name="bakim_id" id="g_id">
            <div class="form-group">
                <label for="g_tamir">Tamir Tarihi (boş bırakılırsa "Tamir Bekliyor")</label>
                <input type="date" name="tamir" id="g_tamir" class="form-control">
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
    function guncellFormu(b) {
        document.getElementById('g_id').value = b.CIHAZ_BAKIM_ID;
        document.getElementById('g_tamir').value = b.TAMIR_TARIHI || '';
        document.getElementById('g_tamir').min = b.BOZULMA_TARIHI;
        document.getElementById('guncelle-modal').style.display = 'flex';
    }
</script>

<?php require_once '../includes/footer.php'; ?>