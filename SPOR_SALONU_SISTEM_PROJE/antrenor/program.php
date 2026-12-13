<?php
require_once '../includes/auth.php';
require_once '../config/db.php';
require_once '../includes/functions.php';

rolKontrol('antrenor');

$sayfa_basligi = 'Program Yaz';
$kullanici = oturumAl();
$antrenor_id = (int) ($kullanici['ref_id'] ?? 0);
$hatalar = [];
$basari = fn_flashAl();

$PROGRAM_TURLERI = ['Kilo Verme', 'Kas Kazanma', 'Kondisyon', 'Rehabilitasyon'];

// Tam sayı alanlarının aralık kontrolü: form adı => [etiket, en küçük, en büyük]
$SAYI_ALANLARI = [
    'egzersiz_sayisi' => ['Egzersiz sayısı', 1, 50],
    'set_sayisi' => ['Set sayısı', 1, 20],
    'tekrar_sayisi' => ['Tekrar sayısı', 1, 100],
    'kalori' => ['Günlük kalori ihtiyacı', 800, 8000],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ekle'])) {
    $uye_id = (int) ($_POST['uye_id'] ?? 0);
    $program_adi = temizle($_POST['program_adi'] ?? '');
    $program_turu = temizle($_POST['program_turu'] ?? '');
    $baslama = trim($_POST['baslama'] ?? '');
    $bitis = trim($_POST['bitis'] ?? '');
    $hedef_kilo = trim($_POST['hedef_kilo'] ?? '');
    $hedef_kas = temizle($_POST['hedef_kas'] ?? '');
    $hedef_yag = trim($_POST['hedef_yag'] ?? '');
    $besin = temizle($_POST['besin'] ?? '');

    $uye = fn_tekKayit($conn, "SELECT AD, SOY_AD FROM uyeler WHERE UYE_ID = ?", 'i', [$uye_id]);
    if (!$uye)
        $hatalar[] = 'Listeden bir üye seçin.';
    if ($program_adi === '')
        $hatalar[] = 'Program adı boş bırakılamaz.';
    elseif (fn_uzunluk($program_adi) > 100)
        $hatalar[] = 'Program adı en fazla 100 karakter olabilir.';
    if (!in_array($program_turu, $PROGRAM_TURLERI, true))
        $hatalar[] = 'Listeden bir program türü seçin.';
    if ($hedef_kas === '')
        $hatalar[] = 'Hedef kas grubu boş bırakılamaz.';
    if (!fn_tarihSaatMi($baslama))
        $hatalar[] = 'Başlama tarihi geçerli bir tarih ve saat olmalıdır.';
    if (!fn_tarihSaatMi($bitis))
        $hatalar[] = 'Bitiş tarihi geçerli bir tarih ve saat olmalıdır.';
    elseif (fn_tarihSaatMi($baslama) && $bitis <= $baslama)
        $hatalar[] = 'Bitiş tarihi, başlama tarihinden sonra olmalıdır.';

    $sayilar = [];
    foreach ($SAYI_ALANLARI as $alan => [$etiket, $enAz, $enCok]) {
        $ham = trim($_POST[$alan] ?? '');
        if (filter_var($ham, FILTER_VALIDATE_INT, ['options' => ['min_range' => $enAz, 'max_range' => $enCok]]) === false) {
            $hatalar[] = $etiket . ' ' . $enAz . ' ile ' . $enCok . ' arasında bir tam sayı olmalıdır.';
        }
        $sayilar[$alan] = (int) $ham;
    }
    if (!fn_sayiMi($hedef_kilo) || fn_sayi($hedef_kilo) < 30 || fn_sayi($hedef_kilo) > 250) {
        $hatalar[] = 'Hedef kilo 30 ile 250 kg arasında bir sayı olmalıdır.';
    }
    if (!fn_sayiMi($hedef_yag) || fn_sayi($hedef_yag) < 3 || fn_sayi($hedef_yag) > 60) {
        $hatalar[] = 'Hedef yağ oranı %3 ile %60 arasında bir sayı olmalıdır.';
    }

    if (empty($hatalar)) {
        fn_sorgu(
            $conn,
            "INSERT INTO programlar (UYE_ID, ANTRENOR_ID, PROGRAM_ADI, PROGRAM_TURU, BASLAMA_TARIHI, BITIS_TARIHI, EGZERSIZ_SAYISI, SET_SAYISI, TEKRAR_SAYISI, DINLENME_SURESI, HEDEF_KILO, HEDEF_KAS_GRUBU, HEDEF_YAG_ORANI, HEDEF_KOL_CM, HEDEF_HEDEF_BOY_CM, HEDEF_KAS_KUTLESI, BESIN_TAKVIYESI, GUNLUK_KALORI_IHTIYACI) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, '00:01:00', ?, ?, ?, 0, 0, 0, ?, ?)",
            'iissssiiidsdsi',
            [
                $uye_id,
                $antrenor_id,
                $program_adi,
                $program_turu,
                fn_mysqlTarihSaat($baslama),
                fn_mysqlTarihSaat($bitis),
                $sayilar['egzersiz_sayisi'],
                $sayilar['set_sayisi'],
                $sayilar['tekrar_sayisi'],
                fn_sayi($hedef_kilo),
                $hedef_kas,
                fn_sayi($hedef_yag),
                $besin,
                $sayilar['kalori']
            ]
        );
        fn_basariylaDon($uye['AD'] . ' ' . $uye['SOY_AD'] . ' için "' . $program_adi . '" programı kaydedildi.');
    }
}

$uyeler = fn_sorgu($conn, "SELECT UYE_ID, AD, SOY_AD FROM uyeler ORDER BY AD");
$programlar = fn_sorgu($conn, "
    SELECT p.*, u.AD, u.SOY_AD
    FROM programlar p
    JOIN uyeler u ON p.UYE_ID = u.UYE_ID
    WHERE p.ANTRENOR_ID = ?
    ORDER BY p.PROGRAM_ID DESC
", 'i', [$antrenor_id]);

require_once '../includes/header.php';
require_once '../includes/sidebar.php';
?>

<?php fn_mesajGoster($basari, $hatalar); ?>

<div class="card">
    <div class="card-title">📋 Yeni Program Yaz</div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Üye</label>
                <select name="uye_id" class="form-control" required>
                    <option value="">Seçiniz</option>
                    <?php while ($u = mysqli_fetch_assoc($uyeler)): ?>
                        <option value="<?php echo (int) $u['UYE_ID']; ?>" <?php echo (int) ($_POST['uye_id'] ?? 0) === (int) $u['UYE_ID'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['AD'] . ' ' . $u['SOY_AD']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Program Adı</label>
                <input type="text" name="program_adi" class="form-control" maxlength="100" required
                    value="<?php echo e($_POST['program_adi'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Program Türü</label>
                <select name="program_turu" class="form-control" required>
                    <option value="Kilo Verme">Kilo Verme</option>
                    <option value="Kas Kazanma">Kas Kazanma</option>
                    <option value="Kondisyon">Kondisyon</option>
                    <option value="Rehabilitasyon">Rehabilitasyon</option>
                </select>
            </div>
            <div class="form-group">
                <label>Hedef Kas Grubu</label>
                <input type="text" name="hedef_kas" class="form-control" placeholder="Örn: Göğüs, Sırt" required
                    value="<?php echo e($_POST['hedef_kas'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Başlama Tarihi</label>
                <input type="datetime-local" name="baslama" class="form-control" required
                    value="<?php echo e($_POST['baslama'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Bitiş Tarihi</label>
                <input type="datetime-local" name="bitis" class="form-control" required
                    value="<?php echo e($_POST['bitis'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Egzersiz Sayısı</label>
                <input type="number" name="egzersiz_sayisi" class="form-control" min="1" max="50" required
                    value="<?php echo e($_POST['egzersiz_sayisi'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Set Sayısı</label>
                <input type="number" name="set_sayisi" class="form-control" min="1" max="20" required
                    value="<?php echo e($_POST['set_sayisi'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Tekrar Sayısı</label>
                <input type="number" name="tekrar_sayisi" class="form-control" min="1" max="100" required
                    value="<?php echo e($_POST['tekrar_sayisi'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Günlük Kalori İhtiyacı</label>
                <input type="number" name="kalori" class="form-control" min="800" max="8000" required
                    value="<?php echo e($_POST['kalori'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Hedef Kilo (kg)</label>
                <input type="number" name="hedef_kilo" class="form-control" step="0.01" min="30" max="250" required
                    value="<?php echo e($_POST['hedef_kilo'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label>Hedef Yağ Oranı (%)</label>
                <input type="number" name="hedef_yag" class="form-control" step="0.01" min="3" max="60" required
                    value="<?php echo e($_POST['hedef_yag'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Besin Takviyesi (isteğe bağlı)</label>
            <input type="text" name="besin" class="form-control" placeholder="Örn: Protein tozu, BCAA"
                value="<?php echo e($_POST['besin'] ?? ''); ?>">
        </div>
        <button type="submit" name="ekle" class="btn btn-primary">Programı Kaydet</button>
    </form>
</div>

<div class="card">
    <div class="card-title">📋 Yazdığım Programlar</div>
    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Üye</th>
                    <th>Program Adı</th>
                    <th>Tür</th>
                    <th>Başlama</th>
                    <th>Bitiş</th>
                    <th>Kalori</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($programlar) === 0)
                    fn_bosSatir(6, 'Henüz program yazmadınız.'); ?>
                <?php while ($p = mysqli_fetch_assoc($programlar)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p['AD'] . ' ' . $p['SOY_AD']); ?></td>
                        <td><?php echo htmlspecialchars($p['PROGRAM_ADI']); ?></td>
                        <td><?php echo htmlspecialchars($p['PROGRAM_TURU']); ?></td>
                        <td><?php echo fn_formatTarih($p['BASLAMA_TARIHI'], 'd.m.Y'); ?></td>
                        <td><?php echo fn_formatTarih($p['BITIS_TARIHI'], 'd.m.Y'); ?></td>
                        <td><?php echo $p['GUNLUK_KALORI_IHTIYACI']; ?> kcal</td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>