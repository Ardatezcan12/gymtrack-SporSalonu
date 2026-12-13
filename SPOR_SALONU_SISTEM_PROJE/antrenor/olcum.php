<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('antrenor');

$sayfa_basligi = 'Üye Ölçüm Girişi';
$kullanici = oturumAl();
$hatalar = [];
$basari = fn_flashAl();

// Ölçüm alanları: form adı => [etiket, en küçük, en büyük]
$OLCUM_ALANLARI = [
    'boy' => ['Boy (cm)', 50, 250],
    'kilo' => ['Kilo (kg)', 20, 300],
    'yag' => ['Yağ oranı (%)', 0, 100],
    'kas' => ['Kas oranı (%)', 0, 100],
    'bel' => ['Bel (cm)', 20, 250],
    'gogus' => ['Göğüs (cm)', 20, 250],
    'kol' => ['Kol (cm)', 5, 100],
    'bacak' => ['Bacak (cm)', 10, 150],
    'omuz' => ['Omuz (cm)', 20, 250],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $tarih = trim($_POST['tarih'] ?? '');

    $uye = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);
    if (!$uye)
        $hatalar[] = 'Listeden bir üye seçin.';
    if (!fn_tarihMi($tarih))
        $hatalar[] = 'Ölçüm tarihi geçerli bir tarih olmalıdır.';
    elseif ($tarih > date('Y-m-d'))
        $hatalar[] = 'Ölçüm tarihi ileri bir tarih olamaz.';

    // Her ölçüm sayı olmalı ve mantıklı bir aralıkta kalmalı
    $degerler = [];
    foreach ($OLCUM_ALANLARI as $alan => [$etiket, $enAz, $enCok]) {
        $ham = trim($_POST[$alan] ?? '');
        if ($ham === '' || !fn_sayiMi($ham)) {
            $hatalar[] = $etiket . ' bir sayı olmalıdır.';
        } elseif (fn_sayi($ham) < $enAz || fn_sayi($ham) > $enCok) {
            $hatalar[] = $etiket . ' ' . $enAz . ' ile ' . $enCok . ' arasında olmalıdır.';
        }
        $degerler[$alan] = fn_sayi($ham);
    }

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "INSERT INTO vucut_olcumleri (UYE_ID, OLCUM_TARIH, BOY_CM, KILO_KG, YAG_ORANI, KAS_ORANI, BEL_CM, GOGUS_CM, KOL_CM, BACAK_CM, OMUZ_CM) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            'isddddddddd',
            array_merge([$uye_id, $tarih], array_values($degerler))
        );
        fn_basariylaDon($uye['AD'] . ' ' . $uye['SOY_AD'] . ' için ölçüm kaydedildi.');
    }
}

$uyeler = fn_sorgu($conn, "SELECT UYE_ID, AD, SOY_AD FROM uyeler ORDER BY AD");
$eski = $_POST;

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">📏 Üye Ölçüm Girişi</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label for="uye_id">Üye</label>
                <select id="uye_id" name="uye_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($u = mysqli_fetch_assoc($uyeler)): ?>
                        <option value="<?php echo (int) $u['UYE_ID']; ?>" <?php echo (int) ($eski['uye_id'] ?? 0) === (int) $u['UYE_ID'] ? 'selected' : ''; ?>>
                            <?php echo e($u['AD'] . ' ' . $u['SOY_AD']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="tarih">Ölçüm Tarihi</label>
                <input type="date" id="tarih" name="tarih" class="form-control" max="<?php echo date('Y-m-d'); ?>"
                    value="<?php echo e($eski['tarih'] ?? date('Y-m-d')); ?>" required>
            </div>
        </div>
        <div class="form-row">
            <?php foreach ($OLCUM_ALANLARI as $alan => [$etiket, $enAz, $enCok]): ?>
                <div class="form-group">
                    <label for="<?php echo $alan; ?>"><?php echo e($etiket); ?></label>
                    <input type="number" id="<?php echo $alan; ?>" name="<?php echo $alan; ?>" class="form-control"
                        step="0.01" min="<?php echo $enAz; ?>" max="<?php echo $enCok; ?>" required
                        value="<?php echo e($eski[$alan] ?? ''); ?>">
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Ölçümü Kaydet</button>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>