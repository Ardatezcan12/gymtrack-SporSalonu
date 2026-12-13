<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('admin');

$sayfa_basligi = 'Ders Yönetimi';
$hatalar = [];
$basari  = fn_flashAl();

function dersAdiniDogrula($ders_adi) {
    if ($ders_adi === '')                return ['Ders adı boş bırakılamaz.'];
    if (fn_uzunluk($ders_adi) > 100)     return ['Ders adı en fazla 100 karakter olabilir.'];
    return [];
}

function kontenjaniDogrula($kontenjan) {
    if (!fn_pozitifTamSayiMi($kontenjan) || (int)$kontenjan > 500) {
        return ['Kontenjan 1 ile 500 arasında bir tam sayı olmalıdır.'];
    }
    return [];
}

// GÜNCELLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guncelle'])) {
    $ders_id   = (int)($_POST['ders_id'] ?? 0);
    $ders_adi  = temizle($_POST['ders_adi'] ?? '');
    $kontenjan = trim($_POST['kontenjan'] ?? '');

    if (!fn_tekKayit($conn, "SELECT GRUP_DERS_ID FROM grup_dersleri WHERE GRUP_DERS_ID = ?", 'i', [$ders_id])) {
        $hatalar[] = 'Güncellenmek istenen ders bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        $hatalar = array_merge(dersAdiniDogrula($ders_adi), kontenjaniDogrula($kontenjan));
        if (empty($hatalar)) {
            // Kontenjan, derse zaten kayıtlı kişi sayısının altına indirilemez
            $kayitli = fn_tekKayit($conn, "SELECT COUNT(*) AS sayi FROM grup_ders_katilim WHERE GRUP_DERS_ID = ?", 'i', [$ders_id])['sayi'];
            if ((int)$kontenjan < $kayitli) {
                $hatalar[] = 'Kontenjan, derse kayıtlı ' . $kayitli . ' kişiden az olamaz.';
            }
        }
    }

    if (empty($hatalar)) {
        fn_sorgu($conn, "UPDATE grup_dersleri SET DERS_ADI = ?, KONTENJAN = ? WHERE GRUP_DERS_ID = ?",
            'sii', [$ders_adi, (int)$kontenjan, $ders_id]);
        fn_basariylaDon('"' . $ders_adi . '" dersi güncellendi.');
    }
}

// SİL
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sil'])) {
    $ders_id = (int)($_POST['ders_id'] ?? 0);
    $ders    = fn_tekKayit($conn, "SELECT DERS_ADI FROM grup_dersleri WHERE GRUP_DERS_ID = ?", 'i', [$ders_id]);

    if (!$ders) {
        $hatalar[] = 'Silinmek istenen ders bulunamadı; hiçbir kayıt değiştirilmedi.';
    } else {
        try {
            fn_sorgu($conn, "DELETE FROM grup_dersleri WHERE GRUP_DERS_ID = ?", 'i', [$ders_id]);
            fn_basariylaDon('"' . $ders['DERS_ADI'] . '" dersi silindi.');
        } catch (mysqli_sql_exception $h) {
            $hatalar[] = 'Ders silinemedi: bu derse bağlı başka kayıtlar var.';
        }
    }
}

// EKLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $ders_adi    = temizle($_POST['ders_adi'] ?? '');
    $antrenor_id = (int)($_POST['antrenor_id'] ?? 0);
    $kontenjan   = trim($_POST['kontenjan'] ?? '');
    $ders_tarih  = trim($_POST['ders_tarih'] ?? '');

    $hatalar = array_merge(dersAdiniDogrula($ders_adi), kontenjaniDogrula($kontenjan));
    if (!fn_tekKayit($conn, "SELECT ANTRENOR_ID FROM antrenorler WHERE ANTRENOR_ID = ?", 'i', [$antrenor_id])) {
        $hatalar[] = 'Listeden bir antrenör seçin.';
    }
    if (!fn_tarihSaatMi($ders_tarih)) {
        $hatalar[] = 'Ders tarihi ve saati geçerli olmalıdır (gün.ay.yıl saat:dakika).';
    }

    if (empty($hatalar)) {
        fn_sorgu($conn, "INSERT INTO grup_dersleri (DERS_ADI, ANTRENOR_ID, KONTENJAN, DERS_TARIH, SALON_ID, KATEGORISI, DERS_GUNU, BASLAMA_SAATI, BITIS_SAATI, DERS_SURESI, DERS_UCRETI) VALUES (?, ?, ?, ?, 1, 'Genel', 'Pazartesi', '09:00:00', '10:00:00', '01:00:00', 0)",
            'siis', [$ders_adi, $antrenor_id, (int)$kontenjan, fn_mysqlTarihSaat($ders_tarih)]);
        fn_basariylaDon('"' . $ders_adi . '" dersi eklendi.');
    }
}

$dersler = fn_sorgu($conn, "
    SELECT g.*, a.ANTRENOR_ADI, a.ANTRENOR_SOY_AD,
           (SELECT COUNT(*) FROM grup_ders_katilim k WHERE k.GRUP_DERS_ID = g.GRUP_DERS_ID) AS KAYITLI
    FROM grup_dersleri g
    LEFT JOIN antrenorler a ON g.ANTRENOR_ID = a.ANTRENOR_ID
    ORDER BY g.GRUP_DERS_ID DESC
");
$antrenorler = fn_sorgu($conn, "SELECT ANTRENOR_ID, ANTRENOR_ADI, ANTRENOR_SOY_AD FROM antrenorler ORDER BY ANTRENOR_ADI");
$eski = isset($_POST['ekle']) ? $_POST : [];

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">➕ Yeni Ders Ekle</div>
    <?php if (mysqli_num_rows($antrenorler) === 0): ?>
        <p class="bos-liste">Ders eklemek için önce <a href="antrenorler.php">Antrenörler</a> sayfasından antrenör ekleyin.</p>
    <?php else: ?>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="ders_adi">Ders Adı</label>
                <input type="text" id="ders_adi" name="ders_adi" class="form-control" maxlength="100" required value="<?php echo e($eski['ders_adi'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="antrenor_id">Antrenör</label>
                <select id="antrenor_id" name="antrenor_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($a = mysqli_fetch_assoc($antrenorler)): ?>
                        <option value="<?php echo (int)$a['ANTRENOR_ID']; ?>" <?php echo (int)($eski['antrenor_id'] ?? 0) === (int)$a['ANTRENOR_ID'] ? 'selected' : ''; ?>>
                            <?php echo e($a['ANTRENOR_ADI'] . ' ' . $a['ANTRENOR_SOY_AD']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="kontenjan">Kontenjan (1–500)</label>
                <input type="number" id="kontenjan" name="kontenjan" class="form-control" min="1" max="500" step="1" required value="<?php echo e($eski['kontenjan'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="ders_tarih">Ders Tarihi</label>
                <input type="datetime-local" id="ders_tarih" name="ders_tarih" class="form-control" required value="<?php echo e($eski['ders_tarih'] ?? ''); ?>">
            </div>
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Ders Ekle</button>
    </form>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-title">📅 Ders Listesi</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Ders Adı</th>
                    <th>Antrenör</th>
                    <th>Doluluk</th>
                    <th>Tarih</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($dersler) === 0) fn_bosSatir(6, 'Henüz ders eklenmedi.'); ?>
                <?php while ($d = mysqli_fetch_assoc($dersler)): ?>
                <tr>
                    <td><?php echo (int)$d['GRUP_DERS_ID']; ?></td>
                    <td><?php echo e($d['DERS_ADI']); ?></td>
                    <td><?php echo $d['ANTRENOR_ADI'] ? e($d['ANTRENOR_ADI'] . ' ' . $d['ANTRENOR_SOY_AD']) : '-'; ?></td>
                    <td><?php echo (int)$d['KAYITLI']; ?> / <?php echo (int)$d['KONTENJAN']; ?></td>
                    <td><?php echo fn_formatTarih($d['DERS_TARIH'], 'd.m.Y H:i'); ?></td>
                    <td class="islemler">
                        <button type="button" class="btn btn-warning btn-sm" onclick="guncellFormu(<?php echo e(json_encode($d)); ?>)">Güncelle</button>
                        <a href="katilimcilar.php?ders_id=<?php echo (int)$d['GRUP_DERS_ID']; ?>" class="btn btn-info btn-sm">👥 Katılımcılar</a>
                        <form method="POST" class="satir-form" onsubmit="return confirm('Bu dersi silmek istediğinizden emin misiniz? Katılım kayıtları da silinir.')">
                            <input type="hidden" name="ders_id" value="<?php echo (int)$d['GRUP_DERS_ID']; ?>">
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
        <div class="modal-title">Ders Güncelle</div>
        <form method="POST">
            <input type="hidden" name="ders_id" id="g_id">
            <div class="form-group">
                <label for="g_ders_adi">Ders Adı</label>
                <input type="text" name="ders_adi" id="g_ders_adi" class="form-control" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="g_kontenjan">Kontenjan (1–500)</label>
                <input type="number" name="kontenjan" id="g_kontenjan" class="form-control" min="1" max="500" step="1" required>
            </div>
            <div style="display:flex; gap:10px; margin-top:10px;">
                <button type="submit" name="guncelle" class="btn btn-primary">Güncelle</button>
                <button type="button" onclick="document.getElementById('guncelle-modal').style.display='none'" class="btn btn-secondary">İptal</button>
            </div>
        </form>
    </div>
</div>

<script>
function guncellFormu(d) {
    document.getElementById('g_id').value        = d.GRUP_DERS_ID;
    document.getElementById('g_ders_adi').value  = d.DERS_ADI;
    document.getElementById('g_kontenjan').value = d.KONTENJAN;
    document.getElementById('guncelle-modal').style.display = 'flex';
}
</script>

<?php require_once '../includes/footer.php'; ?>
